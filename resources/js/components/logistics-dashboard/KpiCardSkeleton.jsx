import Skeleton from "../ui/Skeleton";

/**
 * Same box as a KpiCard cell: 16px label line, 32px value line, 18px delta
 * line, two 18px note lines (fixed 36px).
 */
export default function KpiCardSkeleton() {
  return (
    <div aria-hidden="true" className="flex flex-col bg-surface p-4">
      <div className="flex h-4 items-center">
        <Skeleton className="h-3 w-24" />
      </div>
      <div className="mt-2 flex h-8 items-center">
        <Skeleton className="h-6 w-20" />
      </div>
      <div className="mt-1 flex h-4.5 items-center">
        <Skeleton className="h-3 w-12" />
      </div>
      <div className="mt-1 h-9 space-y-2 pt-1">
        <Skeleton className="h-3 w-full" />
        <Skeleton className="h-3 w-2/3" />
      </div>
    </div>
  );
}
