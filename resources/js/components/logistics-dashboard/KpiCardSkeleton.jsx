export default function KpiCardSkeleton() {
  return (
    <div className="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03] animate-pulse">
      <div className="flex items-start justify-between">
        <div className="h-10 w-10 rounded-xl bg-slate-200 dark:bg-white/10" />
        <div className="h-3.5 w-10 rounded bg-slate-200 dark:bg-white/10" />
      </div>

      <div className="mt-3 h-7 w-20 rounded bg-slate-200 dark:bg-white/10" />
      <div className="mt-2 h-3.5 w-28 rounded bg-slate-200 dark:bg-white/10" />
      <div className="mt-1.5 h-2.5 w-16 rounded bg-slate-200 dark:bg-white/10" />
    </div>
  );
}
