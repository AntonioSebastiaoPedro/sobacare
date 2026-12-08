import type { Paginated } from "@/shared/api/client";
import { Button } from "@/shared/ui/button";

export function Pagination({ meta, onPage, nome = "registos" }: { meta: Paginated<unknown>["meta"]; onPage: (page: number) => void; nome?: string }) {
  if (meta.total === 0) return null;
  return (
    <div className="flex items-center justify-between gap-4 border-t px-4 py-3 text-sm text-muted-foreground">
      <span>
        A mostrar <strong className="text-foreground">{meta.from}</strong> a <strong className="text-foreground">{meta.to}</strong> de{" "}
        <strong className="text-foreground">{meta.total}</strong> {nome}
      </span>
      <div className="flex gap-2">
        <Button variant="outline" size="sm" disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}>
          Anterior
        </Button>
        <Button variant="outline" size="sm" disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}>
          Seguinte
        </Button>
      </div>
    </div>
  );
}
