import type { ComponentProps } from "react";
import { cn } from "@/shared/lib/utils";

/**
 * Select nativo com o estilo dos inputs: funciona directamente com register() do react-hook-form
 * e é mais acessível no telemóvel do que um select personalizado.
 */
export function NativeSelect({ className, ...props }: ComponentProps<"select">) {
  return (
    <select
      className={cn(
        "h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50",
        className,
      )}
      {...props}
    />
  );
}
