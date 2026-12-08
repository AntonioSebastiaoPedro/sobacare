import { cn } from "@/shared/lib/utils";

type Tom = "success" | "warning" | "danger" | "info" | "neutral" | "primary";

const tons: Record<Tom, string> = {
  success: "bg-emerald-50 text-emerald-700 ring-emerald-600/20",
  warning: "bg-amber-50 text-amber-700 ring-amber-600/20",
  danger: "bg-red-50 text-red-700 ring-red-600/20",
  info: "bg-blue-50 text-blue-700 ring-blue-600/20",
  neutral: "bg-slate-100 text-slate-600 ring-slate-500/20",
  primary: "bg-accent text-accent-foreground ring-primary/20",
};

/** Etiqueta de estado das tabelas (confirmada, pendente, activa…), como nas maquetas. */
export function StatusBadge({ tom = "neutral", children, className }: { tom?: Tom; children: React.ReactNode; className?: string }) {
  return (
    <span className={cn("inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset", tons[tom], className)}>
      {children}
    </span>
  );
}
