import { Skeleton } from "@/shared/ui/skeleton";

export function TableSkeleton({ linhas = 5 }: { linhas?: number }) {
  return (
    <div className="space-y-2 p-4">
      {Array.from({ length: linhas }, (_, i) => (
        <Skeleton key={i} className="h-10 w-full" />
      ))}
    </div>
  );
}
