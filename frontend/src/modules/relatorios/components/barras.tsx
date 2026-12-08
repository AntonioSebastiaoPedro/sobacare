import { cn } from "@/shared/lib/utils";

/** Barras horizontais simples (nome → total), sem dependências de gráficos. */
export function BarrasHorizontais({ itens, vazio = "Sem dados no período." }: { itens: { nome: string; total: number }[]; vazio?: string }) {
  const max = Math.max(1, ...itens.map((i) => i.total));
  if (itens.length === 0) return <p className="text-sm text-muted-foreground">{vazio}</p>;
  return (
    <ul className="space-y-2">
      {itens.map((i) => (
        <li key={i.nome} className="text-sm">
          <div className="mb-1 flex justify-between gap-2">
            <span className="truncate">{i.nome}</span>
            <span className="font-semibold">{i.total}</span>
          </div>
          <div className="h-2 rounded-full bg-muted">
            <div className="h-2 rounded-full bg-primary" style={{ width: `${(i.total / max) * 100}%` }} />
          </div>
        </li>
      ))}
    </ul>
  );
}

/** Colunas por dia (série temporal curta). */
export function ColunasPorDia({ serie, className }: { serie: { dia: string; total: number }[]; className?: string }) {
  const max = Math.max(1, ...serie.map((s) => s.total));
  return (
    <div className={cn("flex h-40 items-end gap-1", className)} role="img" aria-label="Consultas por dia">
      {serie.map((s) => (
        <div key={s.dia} className="group relative flex-1" title={`${s.dia}: ${s.total}`}>
          <div className="rounded-t bg-primary/80 transition-colors group-hover:bg-primary" style={{ height: `${Math.max(2, (s.total / max) * 150)}px` }} />
        </div>
      ))}
    </div>
  );
}
