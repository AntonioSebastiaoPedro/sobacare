"use client";

import { Building, MapPin, Pencil, Phone, Plus, Trash2 } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/shared/components/confirm-dialog";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { useRemoverUnidade, useUnidades } from "../api";
import { UnidadeDialog } from "../components/unidade-dialog";
import { useTenant } from "../components/tenant-provider";
import type { Unidade } from "../types";

export function UnidadesPage() {
  const { isAdmin } = useTenant();
  const { data: unidades, isPending } = useUnidades();
  const remover = useRemoverUnidade();
  const [editar, setEditar] = useState<Unidade | undefined>();
  const [aberto, setAberto] = useState(false);
  const [aRemover, setARemover] = useState<Unidade | null>(null);

  const abrir = (unidade?: Unidade) => {
    setEditar(unidade);
    setAberto(true);
  };

  return (
    <>
      <PageHeader
        eyebrow="Estrutura física / polos e unidades"
        title="Gestão de Unidades e Polos"
        description="Controlo das sedes e polos da instituição onde as consultas são realizadas."
        actions={
          isAdmin ? (
            <Button onClick={() => abrir()}>
              <Plus className="size-4" /> Nova unidade
            </Button>
          ) : null
        }
      />
      {isPending ? (
        <TableSkeleton linhas={3} />
      ) : !unidades?.length ? (
        <Card>
          <EmptyState icon={Building} titulo="Sem unidades" />
        </Card>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {unidades.map((u) => (
            <Card key={u.id} className="gap-0 py-0">
              <CardContent className="space-y-4 p-5">
                <div className="flex items-start gap-3">
                  <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                    <Building className="size-5" />
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="truncate font-semibold">{u.nome}</p>
                    <p className="flex items-center gap-1 text-sm text-muted-foreground">
                      <MapPin className="size-3.5" /> {[u.endereco, u.municipio, u.provincia].filter(Boolean).join(", ")}
                    </p>
                  </div>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  {u.principal ? <StatusBadge tom="primary">Sede principal</StatusBadge> : null}
                  <StatusBadge tom={u.activa ? "success" : "neutral"}>{u.activa ? "Activa" : "Inactiva"}</StatusBadge>
                  {u.telefone ? (
                    <span className="flex items-center gap-1 text-xs text-muted-foreground">
                      <Phone className="size-3" /> {u.telefone}
                    </span>
                  ) : null}
                </div>
                {isAdmin ? (
                  <div className="flex gap-2">
                    <Button variant="outline" size="sm" onClick={() => abrir(u)}>
                      <Pencil className="size-3.5" /> Editar
                    </Button>
                    {!u.principal ? (
                      <Button variant="ghost" size="sm" className="text-destructive" onClick={() => setARemover(u)}>
                        <Trash2 className="size-3.5" /> Remover
                      </Button>
                    ) : null}
                  </div>
                ) : null}
              </CardContent>
            </Card>
          ))}
        </div>
      )}
      <UnidadeDialog unidade={editar} open={aberto} onOpenChange={setAberto} />
      <ConfirmDialog
        open={aRemover !== null}
        onOpenChange={(o) => !o && setARemover(null)}
        titulo={`Remover ${aRemover?.nome ?? ""}?`}
        descricao="A unidade deixa de aparecer nas marcações. Esta acção não pode ser anulada."
        confirmar="Remover"
        destrutivo
        pendente={remover.isPending}
        onConfirm={() =>
          aRemover &&
          remover.mutate(aRemover.id, {
            onSuccess: () => {
              toast.success("Unidade removida.");
              setARemover(null);
            },
            onError: (e) => toast.error(e.message),
          })
        }
      />
    </>
  );
}
