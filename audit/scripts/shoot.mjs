// Visual and behaviour probe: drives headless Chrome over the DevTools
// protocol (Node's built-in WebSocket; no dependency).
//
//   $env:SHOOT_EMAIL="..."; $env:SHOOT_PASSWORD="..."
//   node audit/scripts/shoot.mjs --label <name> --plan audit/scripts/shoot-plan.json [--base http://127.0.0.1:8123]
//
// Needs a running app (php artisan serve) on built assets (npm run build, no
// public/hot). Credentials come from the environment only, never from a file.
//
// For every shot in the plan × language × theme × viewport it records:
//   - a JPEG screenshot under audit/screens/<label>/
//   - cumulative layout shift (CLS) measured from first paint until the page
//     has been idle for 1.5 s (covers Inertia deferred props)
//   - console errors and uncaught exceptions
//   - horizontal overflow (document wider than the viewport)
// Optional checks per plan: "scrollRestore", "sidebarCollapse", "printPdf".
// Writes audit/screens/<label>/report.json and prints a summary.

import { spawn } from "node:child_process";
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { REPO_ROOT } from "./scope.mjs";

const arg = (name, def) => {
  const i = process.argv.indexOf(`--${name}`);
  return i > -1 ? process.argv[i + 1] : def;
};
const label = arg("label", "probe");
const base = arg("base", "http://127.0.0.1:8123");
const plan = JSON.parse(readFileSync(join(REPO_ROOT, arg("plan", "audit/scripts/shoot-plan.json")), "utf8"));
const outDir = join(REPO_ROOT, "audit", "screens", label);
mkdirSync(outDir, { recursive: true });

const CHROME = [
  "C:/Program Files/Google/Chrome/Application/chrome.exe",
  "C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe",
].find((p) => {
  try {
    readFileSync(p);
    return true;
  } catch {
    return false;
  }
});
if (!CHROME) throw new Error("No Chrome/Edge found");

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const PORT = 9333;
const profile = mkdtempSync(join(tmpdir(), "shoot-"));
const browser = spawn(CHROME, [
  "--headless=new",
  `--remote-debugging-port=${PORT}`,
  `--user-data-dir=${profile}`,
  "--hide-scrollbars",
  "--no-first-run",
  "--disable-gpu",
  "about:blank",
]);

async function json(path) {
  for (let i = 0; i < 50; i++) {
    try {
      return await (await fetch(`http://127.0.0.1:${PORT}${path}`)).json();
    } catch {
      await sleep(200);
    }
  }
  throw new Error("Chrome did not start");
}

// ------------------------------------------------------------- CDP client
const targets = await json("/json/list");
const page = targets.find((t) => t.type === "page");
const ws = new WebSocket(page.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener("open", r, { once: true }));
let seq = 0;
const pending = new Map();
const listeners = new Map();
ws.addEventListener("message", (ev) => {
  const msg = JSON.parse(ev.data);
  if (msg.id && pending.has(msg.id)) {
    const { resolve, reject } = pending.get(msg.id);
    pending.delete(msg.id);
    msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
  } else if (msg.method) {
    for (const fn of listeners.get(msg.method) ?? []) fn(msg.params);
  }
});
const send = (method, params = {}) =>
  new Promise((resolve, reject) => {
    const id = ++seq;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
  });
const on = (method, fn) => listeners.set(method, [...(listeners.get(method) ?? []), fn]);
const evaluate = async (expression) => {
  const r = await send("Runtime.evaluate", { expression, awaitPromise: true, returnByValue: true });
  if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description ?? r.exceptionDetails.text);
  return r.result.value;
};

await send("Page.enable");
await send("Runtime.enable");
await send("Network.enable");
await send("Page.addScriptToEvaluateOnNewDocument", {
  source: `window.__cls = 0; window.__shifts = [];
    try { new PerformanceObserver((l) => { for (const e of l.getEntries()) if (!e.hadRecentInput) {
      window.__cls += e.value;
      window.__shifts.push({ v: +e.value.toFixed(4), t: Math.round(e.startTime),
        nodes: (e.sources || []).map((s) => s.node && s.node.nodeName + (s.node.className && typeof s.node.className === 'string' ? '.' + s.node.className.split(' ').slice(0, 3).join('.') : '')).slice(0, 3) });
    } }).observe({ type: 'layout-shift', buffered: true }); } catch (e) {}`,
});

let errors = [];
on("Runtime.exceptionThrown", (p) => errors.push(`exception: ${p.exceptionDetails.exception?.description?.split("\n")[0] ?? p.exceptionDetails.text}`));
on("Runtime.consoleAPICalled", (p) => {
  if (p.type === "error") errors.push(`console.error: ${p.args.map((a) => a.value ?? a.description ?? "").join(" ").slice(0, 300)}`);
});
const inflight = new Set();
on("Network.requestWillBeSent", (p) => {
  if (!p.request.url.startsWith("data:")) inflight.add(p.requestId);
});
on("Network.loadingFinished", (p) => inflight.delete(p.requestId));
on("Network.loadingFailed", (p) => inflight.delete(p.requestId));

async function idle(quietMs = 1200, maxMs = 8000) {
  const start = Date.now();
  let quietSince = Date.now();
  while (Date.now() - start < maxMs) {
    await sleep(100);
    if (inflight.size > 0) quietSince = Date.now();
    else if (Date.now() - quietSince >= quietMs) return;
  }
  inflight.clear();
}

let loadWaiter = null;
on("Page.loadEventFired", () => loadWaiter?.());
async function goto(url) {
  const loaded = new Promise((r) => (loadWaiter = r));
  await send("Page.navigate", { url });
  await Promise.race([loaded, sleep(10000)]);
  loadWaiter = null;
  await idle();
}

async function viewport(w, h) {
  await send("Emulation.setDeviceMetricsOverride", { width: w, height: h, deviceScaleFactor: 1, mobile: w < 768 });
}

async function prefs(lang, theme) {
  // localStorage is per origin: open an app page first when still on about:blank.
  if ((await evaluate("location.protocol")) === "about:") await goto(`${base}/login`);
  await evaluate(`localStorage.setItem('il-lang', ${JSON.stringify(lang)}); localStorage.setItem('il-theme', ${JSON.stringify(theme)}); true`);
}

// ------------------------------------------------------------------ login
async function login() {
  const email = process.env.SHOOT_EMAIL;
  const password = process.env.SHOOT_PASSWORD;
  if (!email || !password) throw new Error("Set SHOOT_EMAIL and SHOOT_PASSWORD");
  await viewport(1440, 900);
  await goto(`${base}/login`);
  await evaluate(`(async () => {
    const set = (el, v) => { Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(el, v); el.dispatchEvent(new Event('input', { bubbles: true })); };
    set(document.querySelector('input[type=text], input[type=email]'), ${JSON.stringify(email)});
    set(document.querySelector('input[type=password]'), ${JSON.stringify(password)});
    document.querySelector('form').requestSubmit();
    return true; })()`);
  // Wait for the post-login redirect (slow responses happen while assets rebuild).
  let path = "/login";
  for (let i = 0; i < 20 && path === "/login"; i++) {
    await sleep(500);
    path = await evaluate("location.pathname");
  }
  await idle();
  if (path === "/login") throw new Error("Login failed");
}

// ------------------------------------------------------------------- shots
const report = { label, base, shots: [], checks: {} };
const langs = plan.langs ?? ["fr"];
const themes = plan.themes ?? ["dark"];
const viewports = plan.viewports ?? [[1440, 900]];

if (plan.auth !== false) await login();

for (const shot of plan.shots) {
  for (const [w, h] of shot.viewports ?? viewports) {
    for (const lang of shot.langs ?? langs) {
      for (const theme of shot.themes ?? themes) {
        await viewport(w, h);
        await prefs(lang, theme);
        errors = [];
        await goto(`${base}${shot.path}`);
        await sleep(300);
        const m = await evaluate(`({
          cls: +window.__cls.toFixed(4),
          shifts: window.__shifts,
          overflowX: document.documentElement.scrollWidth > window.innerWidth + 1,
          scrollWidth: document.documentElement.scrollWidth,
          dir: document.documentElement.dir,
          lang: document.documentElement.lang,
          dark: document.documentElement.classList.contains('dark'),
          title: document.title,
          path: location.pathname,
          font: getComputedStyle(document.body).fontFamily.split(',')[0],
        })`);
        const file = `${shot.name}-${lang}-${theme}-${w}.jpg`;
        if (shot.full) {
          // Grow the viewport to the scroll region's content so the whole page is captured.
          const contentHeight = await evaluate(
            "(() => { const m = document.querySelector('main[scroll-region]'); return m ? m.scrollHeight + (window.innerHeight - m.clientHeight) : document.documentElement.scrollHeight; })()"
          );
          await viewport(w, Math.min(Math.max(h, contentHeight), 8000));
          await sleep(400);
        }
        const shotData = await send("Page.captureScreenshot", { format: "jpeg", quality: 70 });
        writeFileSync(join(outDir, file), Buffer.from(shotData.data, "base64"));
        report.shots.push({ name: shot.name, path: shot.path, lang, theme, viewport: `${w}x${h}`, file, ...m, errors: [...errors] });
        console.log(`  shot ${file} cls=${m.cls}${errors.length ? ` errors=${errors.length}` : ""}`);
      }
    }
  }
}

// ------------------------------------------------------------------ checks
if (plan.scrollRestore) {
  const { from, to } = plan.scrollRestore;
  await viewport(1440, 900);
  await prefs("fr", "dark");
  await goto(`${base}${from}`);
  const before = await evaluate(`(() => { const el = document.querySelector('[scroll-region]'); if (!el) return null; el.scrollTop = 400; return el.scrollTop; })()`);
  await evaluate(`(() => { const a = [...document.querySelectorAll('a[href]')].find((x) => x.getAttribute('href').endsWith(${JSON.stringify(to)})); a.click(); return true; })()`);
  await sleep(800);
  await idle();
  await evaluate("history.back(); true");
  await sleep(1200);
  await idle();
  const after = await evaluate(`(() => { const el = document.querySelector('[scroll-region]'); return el ? el.scrollTop : null; })()`);
  report.checks.scrollRestore = { from, to, scrolledTo: before, restoredTo: after, ok: before !== null && before > 0 && Math.abs(after - before) <= 2 };
}

if (plan.sidebarCollapse) {
  await viewport(1440, 900);
  await prefs("fr", "dark");
  await goto(`${base}${plan.sidebarCollapse.path}`);
  const result = await evaluate(`(async () => {
    const nav = document.querySelector('[data-sidebar]') || document.querySelector('aside, nav');
    const w0 = nav.getBoundingClientRect().width;
    const btn = document.querySelector('[data-sidebar-toggle]') || [...nav.querySelectorAll('button')].find((b) => /menu/i.test(b.getAttribute('aria-label') || b.title || ''));
    if (!btn) return { error: 'toggle not found', w0 };
    btn.click();
    const samples = [];
    for (let i = 0; i < 12; i++) { await new Promise((r) => setTimeout(r, 40)); samples.push(Math.round(nav.getBoundingClientRect().width)); }
    const w1 = nav.getBoundingClientRect().width;
    btn.click();
    await new Promise((r) => setTimeout(r, 600));
    const w2 = nav.getBoundingClientRect().width;
    return { expanded: Math.round(w0), collapsed: Math.round(w1), reExpanded: Math.round(w2), samples };
  })()`);
  const animated = (result.samples ?? []).some((s) => s < result.expanded && s > result.collapsed);
  report.checks.sidebarCollapse = { ...result, animated, ok: !result.error && result.collapsed < result.expanded && result.reExpanded === result.expanded };
}

if (plan.mobileDrawer) {
  await viewport(390, 844);
  await prefs("fr", "dark");
  await goto(`${base}${plan.mobileDrawer.path}`);
  const opened = await evaluate(`(async () => {
    const btn = document.querySelector('header button');
    btn.click();
    await new Promise((r) => setTimeout(r, 400));
    const dialog = document.querySelector('[role=dialog]');
    return {
      open: Boolean(dialog && dialog.querySelector('[data-sidebar]')),
      focusInside: Boolean(dialog && dialog.contains(document.activeElement)),
      links: dialog ? dialog.querySelectorAll('a[href]').length : 0,
    };
  })()`);
  await send("Input.dispatchKeyEvent", { type: "keyDown", key: "Escape", code: "Escape", windowsVirtualKeyCode: 27 });
  await send("Input.dispatchKeyEvent", { type: "keyUp", key: "Escape", code: "Escape", windowsVirtualKeyCode: 27 });
  await sleep(400);
  const closed = await evaluate("!document.querySelector('[role=dialog]')");
  report.checks.mobileDrawer = { ...opened, closedOnEscape: closed, ok: opened.open && opened.focusInside && closed };
}

if (plan.navAll) {
  // Click every sidebar link (Inertia navigation) and record where it lands.
  await viewport(1440, 900);
  await prefs("fr", "dark");
  await goto(`${base}${plan.navAll.path}`);
  const hrefs = await evaluate("[...document.querySelectorAll('[data-sidebar] nav a[href]')].map((a) => a.getAttribute('href'))");
  const visits = [];
  for (const href of hrefs) {
    errors = [];
    await evaluate(`(() => { const a = [...document.querySelectorAll('[data-sidebar] nav a[href]')].find((x) => x.getAttribute('href') === ${JSON.stringify(href)}); a.click(); return true; })()`);
    await sleep(600);
    await idle();
    const path = await evaluate("location.pathname");
    const active = await evaluate("document.querySelector('[data-sidebar] nav a[aria-current=page]')?.getAttribute('href') ?? null");
    visits.push({ href, landed: path, activeMarked: active === href, errors: [...errors] });
  }
  report.checks.navAll = { links: visits.length, ok: visits.every((v) => href2path(v.href) === v.landed && v.activeMarked && !v.errors.length), visits };
}

function href2path(href) {
  try {
    return new URL(href, base).pathname;
  } catch {
    return href;
  }
}

if (plan.focusRing) {
  // Tab through the first N focusable elements and read the focus style actually drawn.
  await viewport(1440, 900);
  for (const theme of ["dark", "light"]) {
    await prefs("fr", theme);
    await goto(`${base}${plan.focusRing.path}`);
    await evaluate("document.activeElement && document.activeElement.blur(); true");
    const stops = [];
    for (let i = 0; i < (plan.focusRing.count ?? 25); i++) {
      await send("Input.dispatchKeyEvent", { type: "keyDown", key: "Tab", code: "Tab", windowsVirtualKeyCode: 9 });
      await send("Input.dispatchKeyEvent", { type: "keyUp", key: "Tab", code: "Tab", windowsVirtualKeyCode: 9 });
      await sleep(60);
      stops.push(
        await evaluate(`(() => { const el = document.activeElement; if (!el || el === document.body) return null;
          const s = getComputedStyle(el);
          const ring = (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || (s.boxShadow && s.boxShadow !== 'none');
          return { tag: el.tagName.toLowerCase(), name: (el.getAttribute('aria-label') || el.textContent || '').trim().slice(0, 40), outline: s.outlineStyle + ' ' + s.outlineWidth, visible: ring }; })()`)
      );
    }
    const real = stops.filter(Boolean);
    report.checks[`focusRing-${theme}`] = { path: plan.focusRing.path, tabbed: real.length, withVisibleRing: real.filter((s) => s.visible).length, ok: real.length > 0 && real.every((s) => s.visible), stops: real };
  }
}

if (plan.printPdf) {
  await viewport(1440, 900);
  for (const theme of ["light", "dark"]) {
    await prefs("fr", theme);
    await goto(`${base}${plan.printPdf.path}`);
    const pdf = await send("Page.printToPDF", { printBackground: true, preferCSSPageSize: true });
    const file = `print-${theme}.pdf`;
    writeFileSync(join(outDir, file), Buffer.from(pdf.data, "base64"));
    report.checks[`print-${theme}`] = { file };
  }
}

writeFileSync(join(outDir, "report.json"), JSON.stringify(report, null, 2));
ws.close();
browser.kill();
await sleep(300);
try {
  rmSync(profile, { recursive: true, force: true });
} catch {}

let problems = 0;
for (const s of report.shots) {
  const flags = [];
  if (s.cls > 0.001) flags.push(`CLS ${s.cls}`);
  if (s.errors.length) flags.push(`${s.errors.length} error(s): ${s.errors[0]}`);
  if (s.overflowX) flags.push(`overflow-x (${s.scrollWidth}px)`);
  if (s.path === "/login" && !/^\/login/.test(plan.shots.find((x) => x.name === s.name).path)) flags.push("redirected to login");
  if (flags.length) problems++;
  console.log(`${flags.length ? "!!" : "ok"} ${s.name} ${s.lang}/${s.theme}/${s.viewport} dir=${s.dir} font=${s.font}${flags.length ? " — " + flags.join("; ") : ""}`);
}
for (const [k, v] of Object.entries(report.checks)) console.log(`check ${k}: ${JSON.stringify(v)}`);
console.log(`${report.shots.length} shots, ${problems} with problems -> ${outDir}`);
