import { HeartPulse } from "lucide-react";
import { cn } from "@/shared/lib/utils";

export function Logo({ className, tag }: { className?: string; tag?: string }) {
  return (
    <div className={cn("flex items-center gap-2.5", className)}>
      <span className="flex size-9 items-center justify-center rounded-xl bg-primary text-primary-foreground">
        <HeartPulse className="size-5" />
      </span>
      <div className="leading-tight">
        <span className="block text-lg font-bold tracking-tight">SobaCare</span>
        {tag ? <span className="block text-[10px] font-semibold uppercase tracking-widest text-primary">{tag}</span> : null}
      </div>
    </div>
  );
}
