// Extracts every user-facing string of the authenticated app so the redesign
// can prove it preserved them.
//
//   node audit/scripts/extract-strings.mjs --label before
//   node audit/scripts/extract-strings.mjs --label after
//
// Writes, under audit/:
//   keys-<label>.txt          every dictionary entry: dictId | path | lang | value
//   keys-used-<label>.txt     every static translation access: key | file | count
//   literals-<label>.txt      hardcoded copy: kind | file | "value" | count
//   dynamic-keys-<label>.md   translation accesses that cannot be resolved statically
//
// How translation works in this codebase (there is no t('key') function):
//   const t = useT(stockDict)   ->  t is stockDict[lang]; copy is read as t.title,
//   const t = useSiteT()        ->  t is translations[lang] (i18n/translations.js)
//   tr(t, text)                 ->  t.data[text] ?? text  (dashboardDict.js)
// So a "call site" is a property read on a variable bound to useT()/useSiteT().
// Bindings are resolved with Babel scope analysis, so `.map((c) => ...)`
// callbacks that shadow `c` are not mistaken for a dictionary.
//
// Diff before/after while ignoring the "#" header lines, e.g. in PowerShell:
//   Compare-Object (gc audit/keys-used-before.txt | ? {$_ -notmatch '^#'}) `
//                  (gc audit/keys-used-after.txt  | ? {$_ -notmatch '^#'})

import { readFileSync, writeFileSync } from "node:fs";
import { join, posix } from "node:path";
import { parse } from "@babel/parser";
import _traverse from "@babel/traverse";
import { REPO_ROOT, headerLines, isExcluded, listSourceFiles } from "./scope.mjs";

const traverse = _traverse.default ?? _traverse;

const labelIdx = process.argv.indexOf("--label");
const label = labelIdx > -1 ? process.argv[labelIdx + 1] : "before";
if (!/^[a-z0-9-]+$/.test(label ?? "")) throw new Error("--label must be [a-z0-9-]+");
const COMMAND = `node audit/scripts/extract-strings.mjs --label ${label}`;

const LANGS = new Set(["fr", "en", "ar"]);
// Array / string members read after a translation value (not part of its key).
const METHODS = new Set([
  "map", "forEach", "filter", "find", "some", "every", "reduce", "slice", "join", "includes",
  "length", "replace", "split", "toUpperCase", "toLowerCase", "trim", "concat", "at",
]);
const COPY_ATTRS = new Set(["aria-label", "title", "placeholder", "alt"]);
const STYLE_ATTRS = new Set(["className", "style"]);

const files = listSourceFiles().filter((f) => !isExcluded(f.category));
const fileByRel = new Map(files.map((f) => [f.rel, f]));

// ---------------------------------------------------------------- helpers ---

const cache = new Map();
function load(rel) {
  if (!cache.has(rel)) {
    const code = readFileSync(fileByRel.get(rel).abs, "utf8");
    const ast = parse(code, { sourceType: "module", plugins: ["jsx"] });
    cache.set(rel, { code, ast });
  }
  return cache.get(rel);
}

const norm = (s) => s.replace(/\s+/g, " ").trim();
const q = (s) => JSON.stringify(s);
const srcOf = (code, node) => norm(code.slice(node.start, node.end));

function resolveImport(fromRel, source) {
  if (!source.startsWith(".")) return null;
  const base = posix.normalize(posix.join(posix.dirname(fromRel), source));
  for (const cand of [base, `${base}.js`, `${base}.jsx`, `${base}/index.js`]) {
    if (fileByRel.has(cand)) return cand;
  }
  return null;
}

function propKey(prop, code) {
  if (prop.computed) return `[${srcOf(code, prop.key)}]`;
  if (prop.key.type === "Identifier") return prop.key.name;
  if (prop.key.type === "StringLiteral") {
    return /^[A-Za-z_$][\w$]*$/.test(prop.key.value) ? prop.key.value : `[${q(prop.key.value)}]`;
  }
  return `[${srcOf(code, prop.key)}]`;
}

const joinPath = (path, key) => (key.startsWith("[") ? `${path}${key}` : path ? `${path}.${key}` : key);

function isDictObject(node) {
  if (node?.type !== "ObjectExpression") return false;
  const keys = new Set(
    node.properties
      .filter((p) => p.type === "ObjectProperty" && !p.computed)
      .map((p) => p.key.name ?? p.key.value)
  );
  return keys.has("fr") && (keys.has("en") || keys.has("ar"));
}

/** Top-level `const X = {...}` / `export const X = {...}` declarators. */
function topLevelDeclarators(ast) {
  const out = [];
  for (const stmt of ast.program.body) {
    const decl = stmt.type === "ExportNamedDeclaration" ? stmt.declaration : stmt;
    if (decl?.type !== "VariableDeclaration") continue;
    for (const d of decl.declarations) if (d.id.type === "Identifier") out.push(d);
  }
  return out;
}

/** Resolves an identifier to the object literal it names (local or imported). */
function resolveObject(rel, name) {
  const { ast } = load(rel);
  for (const d of topLevelDeclarators(ast)) {
    if (d.id.name === name && d.init?.type === "ObjectExpression") return { rel, node: d.init };
  }
  for (const stmt of ast.program.body) {
    if (stmt.type !== "ImportDeclaration") continue;
    for (const s of stmt.specifiers) {
      if (s.local.name !== name || s.type !== "ImportSpecifier") continue;
      const target = resolveImport(rel, stmt.source.value);
      if (target) return resolveObject(target, s.imported.name ?? s.imported.value);
    }
  }
  return null;
}

/** Root identifier + segments of a member chain like a.b[c].d */
function memberChain(node, code) {
  const segs = [];
  let cur = node;
  while (cur.type === "MemberExpression" || cur.type === "OptionalMemberExpression") {
    if (!cur.computed) segs.unshift(cur.property.name);
    else if (cur.property.type === "StringLiteral" || cur.property.type === "NumericLiteral") {
      segs.unshift(String(cur.property.value));
    } else segs.unshift(`[${srcOf(code, cur.property)}]`);
    cur = cur.object;
  }
  return { root: cur.type === "Identifier" ? cur.name : null, segs };
}

// --------------------------------------------------- 1. dictionary entries ---

const keyLines = [];
const definedPaths = new Map(); // dictId -> Set(path and every prefix of it)
const dictRanges = new Map(); // rel -> [[start, end]] of dictionary literals

function define(dictId, lang, path, value) {
  keyLines.push(`${dictId} | ${path || "(root)"} | ${lang} | ${value}`);
  if (!definedPaths.has(dictId)) definedPaths.set(dictId, new Set());
  const set = definedPaths.get(dictId);
  const parts = path.split(".");
  for (let i = 1; i <= parts.length; i++) {
    const prefix = parts.slice(0, i).join(".");
    set.add(prefix);
    set.add(prefix.replace(/\[\d+\]$/, "")); // `items[0]` also defines `items`
  }
}

function flatten(node, code, path, emit) {
  switch (node.type) {
    case "ObjectExpression": {
      let spread = 0;
      for (const prop of node.properties) {
        if (prop.type === "ObjectProperty") flatten(prop.value, code, joinPath(path, propKey(prop, code)), emit);
        else if (prop.type === "ObjectMethod") emit(joinPath(path, propKey(prop, code)), `~ ${srcOf(code, prop)}`);
        else emit(joinPath(path, `...#${spread++}`), `~ ${srcOf(code, prop)}`);
      }
      return;
    }
    case "ArrayExpression":
      node.elements.forEach((el, i) => el && flatten(el, code, `${path}[${i}]`, emit));
      return;
    case "StringLiteral":
      return emit(path, q(node.value));
    case "TemplateLiteral":
      return emit(path, node.expressions.length ? `~ ${srcOf(code, node)}` : q(node.quasis[0].value.cooked));
    default:
      return emit(path, `~ ${srcOf(code, node)}`);
  }
}

for (const { rel } of files) {
  const { code, ast } = load(rel);
  const dictNames = new Set();

  for (const d of topLevelDeclarators(ast)) {
    if (!isDictObject(d.init)) continue;
    const dictId = `${rel}#${d.id.name}`;
    dictNames.add(d.id.name);
    if (!dictRanges.has(rel)) dictRanges.set(rel, []);
    dictRanges.get(rel).push([d.init.start, d.init.end]);

    for (const prop of d.init.properties) {
      if (prop.type !== "ObjectProperty") {
        define(dictId, "*", "", `~ ${srcOf(code, prop)}`);
        continue;
      }
      const lang = propKey(prop, code);
      let target = { rel, node: prop.value };
      if (prop.value.type === "Identifier") target = resolveObject(rel, prop.value.name) ?? target;
      const tcode = load(target.rel).code;
      flatten(target.node, tcode, "", (path, value) => define(dictId, lang, path, value));
    }
  }
  if (!dictNames.size) continue;

  // Entries added after the literal: `dict.en.x = ...`, `dict[code].data = ...`,
  // `dict.en.list.push(...)`.
  const pushCount = new Map();
  traverse(ast, {
    AssignmentExpression(p) {
      const left = p.node.left;
      if (left.type !== "MemberExpression") return;
      const { root, segs } = memberChain(left, code);
      if (!dictNames.has(root)) return;
      const lang = LANGS.has(segs[0]) ? segs[0] : "*";
      const path = (lang === "*" ? segs : segs.slice(1)).reduce(joinPath, "");
      flatten(p.node.right, code, path, (pp, value) => define(`${rel}#${root}`, lang, pp, value));
    },
    CallExpression(p) {
      const callee = p.node.callee;
      if (callee.type !== "MemberExpression" || callee.computed || callee.property.name !== "push") return;
      const { root, segs } = memberChain(callee.object, code);
      if (!dictNames.has(root)) return;
      const lang = LANGS.has(segs[0]) ? segs[0] : "*";
      const base = (lang === "*" ? segs : segs.slice(1)).reduce(joinPath, "");
      for (const arg of p.node.arguments) {
        const k = `${root}|${lang}|${base}`;
        const n = pushCount.get(k) ?? 0;
        pushCount.set(k, n + 1);
        flatten(arg, code, `${base}.push[${n}]`, (pp, value) => define(`${rel}#${root}`, lang, pp, value));
      }
    },
  });
}

// ------------------------------------------------- 2. translation call sites ---

const usedCounts = new Map(); // "key | file" -> count
const dynamics = [];
const unresolved = [];

const bump = (map, k) => map.set(k, (map.get(k) ?? 0) + 1);

function dictIdForCall(path, rel) {
  const call = path.node.init;
  if (call.callee.name === "useSiteT") return "i18n/translations.js#translations";
  const arg = call.arguments[0];
  if (arg?.type !== "Identifier") return null;
  const binding = path.scope.getBinding(arg.name);
  if (!binding) return null;
  if (binding.kind === "module") {
    const imp = binding.path.parentPath.node;
    const target = resolveImport(rel, imp.source.value);
    const name = binding.path.node.imported?.name ?? "default";
    return target ? `${target}#${name}` : null;
  }
  return `${rel}#${arg.name}`;
}

for (const { rel } of files) {
  const { code, ast } = load(rel);

  const use = (dictId, keyPath, node) => {
    bump(usedCounts, `${dictId}.${keyPath} | ${rel}`);
    const top = keyPath.startsWith("tr(") ? null : keyPath;
    if (top && !definedPaths.get(dictId)?.has(top)) {
      unresolved.push({ rel, line: node.loc.start.line, key: `${dictId}.${keyPath}` });
    }
  };
  const dynamic = (dictId, binding, node, kind, expr) =>
    dynamics.push({ rel, line: node.loc.start.line, binding, dictId, kind, expr });

  const fromPattern = (dictId, pattern, prefix, node, binding) => {
    for (const prop of pattern.properties) {
      if (prop.type === "RestElement") {
        dynamic(dictId, binding, node, "rest-destructure", srcOf(code, pattern));
        continue;
      }
      if (prop.computed) {
        dynamic(dictId, binding, node, "computed-destructure", srcOf(code, pattern));
        continue;
      }
      const key = joinPath(prefix, prop.key.name ?? prop.key.value);
      if (prop.value.type === "ObjectPattern") fromPattern(dictId, prop.value, key, node, binding);
      else use(dictId, key, node);
    }
  };

  traverse(ast, {
    VariableDeclarator(path) {
      const init = path.node.init;
      if (init?.type !== "CallExpression" || init.callee.type !== "Identifier") return;
      if (init.callee.name !== "useT" && init.callee.name !== "useSiteT") return;

      const dictId = dictIdForCall(path, rel);
      if (!dictId) {
        dynamic("?", "?", path.node, "unresolved-dictionary", srcOf(code, init));
        return;
      }
      if (path.node.id.type === "ObjectPattern") {
        fromPattern(dictId, path.node.id, "", path.node, "(destructured)");
        return;
      }
      if (path.node.id.type !== "Identifier") return;
      const name = path.node.id.name;
      const binding = path.scope.getBinding(name);

      for (const ref of binding.referencePaths) {
        let cur = ref;
        const segs = [];
        let isDynamic = false;
        for (;;) {
          const parent = cur.parentPath;
          const isMember =
            (parent.isMemberExpression() || parent.isOptionalMemberExpression()) && parent.node.object === cur.node;
          if (!isMember) break;
          const prop = parent.node.property;
          // `t.items.map(...)`, `t.text.replace(...)`, `t.list.length`: the key is
          // the value being read; the method or length after it is code.
          if (!parent.node.computed && segs.length && METHODS.has(prop.name)) break;
          if (!parent.node.computed) segs.push(prop.name);
          else if (prop.type === "StringLiteral" || prop.type === "NumericLiteral") segs.push(String(prop.value));
          else {
            dynamic(dictId, name, ref.node, "computed", srcOf(code, parent.node));
            isDynamic = true;
            break;
          }
          cur = parent;
        }
        if (isDynamic) continue;

        const parent = cur.parentPath;
        if (parent.isVariableDeclarator() && parent.node.init === cur.node && parent.node.id.type === "ObjectPattern") {
          fromPattern(dictId, parent.node.id, segs.join("."), ref.node, name);
          continue;
        }
        if (segs.length) {
          use(dictId, segs.join("."), ref.node);
          continue;
        }
        if (
          parent.isCallExpression() &&
          parent.node.callee.type === "Identifier" &&
          parent.node.callee.name === "tr" &&
          parent.node.arguments[0] === cur.node
        ) {
          const text = parent.node.arguments[1];
          if (text?.type === "StringLiteral") use(dictId, `tr(${q(text.value)})`, ref.node);
          else dynamic(dictId, name, ref.node, "tr", srcOf(code, parent.node));
          continue;
        }
        dynamic(dictId, name, ref.node, "whole-dictionary-escapes", srcOf(code, parent.node).slice(0, 160));
      }
    },
  });
}

// ------------------------------------------------------ 3. hardcoded literals ---

const literalCounts = new Map();

// Strings that are code, not copy:
//  - TOKEN_LIKE: every token carries - _ . : / or [ (routes, enum values, locales)
//  - CLASS_LIST: whitespace-separated lowercase class tokens, at least one with - : or /
//  - IDENTIFIER: a single camelCase / PascalCase identifier (prop names, icon names, dataKeys)
const TOKEN_LIKE = /^(?:[^\s]*[-_.:/[][^\s]*)(?:\s+[^\s]*[-_.:/[][^\s]*)*$/;
const CLASS_TOKEN = /^!?(?:[a-z0-9-]+(?:-\[[^\]\s]+\])?:)*-?[a-z0-9][a-z0-9]*(?:-[a-z0-9.%]+|-\[[^\]\s]+\]|\/[\d.]+|\/\[[^\]\s]+\])*$/;
const isClassList = (s) => {
  const tokens = s.split(/\s+/);
  return tokens.every((t) => CLASS_TOKEN.test(t)) && tokens.some((t) => /[-:/]/.test(t));
};
const isIdentifier = (s) => /^[A-Za-z_$][\w$]*$/.test(s) && /[a-z][A-Z]|^[A-Z][a-z]+[A-Z]/.test(s);
const isColor = (s) => /^#[0-9a-f]{3,8}$/i.test(s) || /^url\(#[\w-]+\)$/.test(s);
// Floating/Headless UI placement values ("bottom end", "top start").
const isPlacement = (s) => /^(top|bottom|left|right|start|end)( (start|end|left|right|top|bottom|center))?$/.test(s);
// CSS media queries passed to matchMedia ("(prefers-color-scheme: dark)").
const isMediaQuery = (s) => /^\((?:min-|max-|prefers-)[a-z-]+:\s*[\w.-]+\)$/.test(s);
// CSS values (shadows, colours, lengths): "0 0 40px rgba(59,125,250,0.5)".
const isCssValue = (s) => /^[-\d\s.,%()#a-f]*(?:\d(?:px|rem|em|%)|rgba?\(|hsla?\()[-\d\s.,%()a-z#]*$/i.test(s) && !/[A-Z]{2}|[^\x00-\x7F]/.test(s);
const isCode = (s) =>
  TOKEN_LIKE.test(s) ||
  isClassList(s) ||
  isIdentifier(s) ||
  isColor(s) ||
  isPlacement(s) ||
  isMediaQuery(s) ||
  isCssValue(s);
const isProseStrict = (s) => /\s|[A-Z]|[^\x00-\x7F]/.test(s) && !isCode(s);
const isProseLenient = (s) => !isCode(s);

function inRanges(rel, node) {
  return (dictRanges.get(rel) ?? []).some(([a, b]) => node.start >= a && node.end <= b);
}

/** Nearest deciding JSX ancestor: { kind: "attr", name } | { kind: "child" } | null */
function jsxContext(path) {
  let cur = path;
  while (cur.parentPath) {
    const parent = cur.parentPath;
    if (parent.isJSXAttribute()) {
      const n = parent.node.name;
      return { kind: "attr", name: n.type === "JSXNamespacedName" ? `${n.namespace.name}:${n.name.name}` : n.name };
    }
    if (cur.isJSXExpressionContainer() && (parent.isJSXElement() || parent.isJSXFragment())) return { kind: "child" };
    cur = parent;
  }
  return null;
}

function isStructural(path) {
  const parent = path.parentPath;
  if (parent.isImportDeclaration() || parent.isExportNamedDeclaration() || parent.isExportAllDeclaration()) return true;
  if (parent.isImportExpression?.() || (parent.isCallExpression() && parent.node.callee.type === "Import")) return true;
  if ((parent.isObjectProperty() || parent.isObjectMethod()) && parent.node.key === path.node && !parent.node.computed) return true;
  if (parent.isJSXAttribute() && parent.node.name === path.node) return true;
  // Operands of an equality test (`status === "brouillon"`, `e.key === "Escape"`,
  // `typeof x === "function"`) are compared, never rendered.
  if (parent.isBinaryExpression() && ["===", "!==", "==", "!="].includes(parent.node.operator)) return true;
  return false;
}

for (const { rel, category } of files) {
  const { ast } = load(rel);
  const add = (kind, value) => {
    const v = norm(value);
    if (v) bump(literalCounts, `${kind} | ${rel} | ${q(v)}`);
  };

  const classify = (path, value) => {
    const v = norm(value);
    if (!v) return;
    if (category === "data") return add("data", v);
    const ctx = jsxContext(path);
    if (ctx?.kind === "attr") {
      if (STYLE_ATTRS.has(ctx.name)) return;
      if (COPY_ATTRS.has(ctx.name)) return add(`attr:${ctx.name}`, v);
      // Other props can still carry visible copy (Recharts `name`, a "K" axis
      // suffix in tickFormatter), so keep anything that is not plainly code.
      if (isProseLenient(v) && /[^\x00-\x7F]|[A-Za-z]/.test(v) && !/^[a-z]+$/.test(v)) add(`attr:${ctx.name}`, v);
      return;
    }
    if (ctx?.kind === "child") {
      if (isProseLenient(v)) add("expr", v);
      return;
    }
    if (isProseStrict(v)) add("code", v);
  };

  traverse(ast, {
    JSXText(path) {
      add("text", path.node.value);
    },
    StringLiteral(path) {
      if (category === "i18n" || inRanges(rel, path.node) || isStructural(path)) return;
      classify(path, path.node.value);
    },
    TemplateLiteral(path) {
      if (category === "i18n" || inRanges(rel, path.node)) return;
      for (const quasi of path.node.quasis) classify(path, quasi.value.cooked ?? quasi.value.raw);
    },
  });
}

// ------------------------------------------------------------------ output ---

const write = (name, lines, header) => {
  writeFileSync(join(REPO_ROOT, "audit", name), [...header, ...lines].join("\n") + "\n", "utf8");
  return lines.length;
};
const sortUnique = (arr) => [...new Set(arr)].sort();
const counted = (map) => [...map].map(([k, n]) => `${k} | ${n}`).sort();

const hdr = (what) => [...headerLines(label, COMMAND), `# contents: ${what}`];

const nKeys = write(`keys-${label}.txt`, sortUnique(keyLines), hdr("dictId | path | lang | value  (\"...\" = literal string, ~ = source expression)"));
const nUsed = write(`keys-used-${label}.txt`, counted(usedCounts), hdr("key | file | occurrences  (key = dictId.path; tr(\"x\") = static tr() lookup)"));
const nLit = write(`literals-${label}.txt`, counted(literalCounts), hdr("kind | file | \"value\" | occurrences  (kinds: text, attr:<name>, expr, code, data)"));

const esc = (s) => s.replace(/\|/g, "\\|");
const byKind = dynamics.reduce((m, d) => m.set(d.kind, (m.get(d.kind) ?? 0) + 1), new Map());
const md = [
  `# Dynamic translation accesses (${label})`,
  "",
  ...headerLines(label, COMMAND, "-"),
  "",
  "These accesses cannot be resolved statically and are **not** in",
  `\`keys-used-${label}.txt\`. They are checked by hand at verification: each one`,
  "must still exist after the redesign, reading the same dictionary with the",
  "same expression (line numbers will move; match on file + expression).",
  "",
  "Kinds:",
  "",
  "- `tr` — `tr(dict, value)`: server or mock-data string translated through `dict.data`, falling back to the string itself.",
  "- `computed` — `dict[expr]` or `dict.a[expr]`.",
  "- `whole-dictionary-escapes` — the dictionary object is passed on as a value, so reads happen elsewhere.",
  "- `rest-destructure` / `computed-destructure` / `unresolved-dictionary` — as named.",
  "",
  "## Summary",
  "",
  "| Kind | Count |",
  "|---|---|",
  ...[...byKind].sort().map(([k, n]) => `| ${k} | ${n} |`),
  `| **total** | **${dynamics.length}** |`,
  "",
  "## Sites",
  "",
  "| File:line | Binding | Dictionary | Kind | Expression |",
  "|---|---|---|---|---|",
  ...dynamics
    .sort((a, b) => a.rel.localeCompare(b.rel) || a.line - b.line)
    .map((d) => `| ${d.rel}:${d.line} | \`${d.binding}\` | ${d.dictId} | ${d.kind} | \`${esc(d.expr)}\` |`),
  "",
  "## Static keys used but not found in any dictionary",
  "",
  "A non-empty list means either a real missing key (renders `undefined`) or a",
  "dictionary shape this script does not model. Reviewed at baseline; see",
  "audit/known-debt.md for any that are real.",
  "",
  ...(unresolved.length
    ? ["| File:line | Key |", "|---|---|", ...unresolved.map((u) => `| ${u.rel}:${u.line} | \`${esc(u.key)}\` |`)]
    : ["None."]),
  "",
];
writeFileSync(join(REPO_ROOT, "audit", `dynamic-keys-${label}.md`), md.join("\n"), "utf8");

console.log(
  `keys: ${nKeys}  keys-used: ${nUsed}  literals: ${nLit}  dynamic: ${dynamics.length}  unresolved static keys: ${unresolved.length}`
);
