"use client";

import { Layers, Plus } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/shared/components/confirm-dialog";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { useDepartamentos, useRemoverDepartamento } from "../api";
import { DepartamentoDialog } from "../components/departamento-dialog";
import { useTenant } from "../components/tenant-provider";
import type { Departamento } from "../types";

export function DepartamentosPage() {
  const { isAdmin } = useTenant();
  const { data: departamentos, isPending } = useDepartamentos();
  const remover = useRemoverDepartamento();
  const [editar, setEditar] = useState<Departamento | undefined>();
  const [aberto, setAberto] = useState(false);
  const [aRemover, setARemover] = useState<Departamento | null>(null);

  const grupos = Object.entries(
    (departamentos ?? []).reduce<Record<string, Departamento[]>>((acc, d) => {
      (acc[d.categoria ?? "Outros"] ??= []).push(d);
      return acc;
    }, {}),
  );

  const abrir = (d?: Departamento) => {
    setEditar(d);
    setAberto(true);
  };

  return (
    <>
      <PageHeader
        eyebrow="Consola SobaCare › Serviços clínicos"
        title="Departamentos Hospitalares"
        description="Visão estruturada dos departamentos clínicos e operacionais da instituição."
        actions={
          isAdmin ? (
            <Button onClick={() => abrir()}>
              <Plus className="size-4" /> Adicionar departamento
            </Button>
          ) : null
        }
      />
      {isPending ? (
        <TableSkeleton />
      ) : grupos.length === 0 ? (
        <Card>
          <EmptyState icon={Layers} titulo="Sem departamentos" descricao="Organize a instituição por serviços (urgência, imagiologia, ambulatório…)." />
        </Card>
      ) : (
        <div className="grid gap-6 xl:grid-cols-3">
          {grupos.map(([categoria, itens]) => (
            <section key={categoria} className="space-y-3">
              <div className="flex items-center justify-between rounded-lg border bg-accent/50 px-4 py-2.5">
                <h2 className="font-semibold text-accent-foreground">{categoria}</h2>
                <span className="text-xs text-muted-foreground">{itens.length} áreas</span>
              </div>
              {itens.map((d) => (
                <Card key={d.id} className="gap-0 py-0">
                  <CardContent className="space-y-3 p-4">
                    <div className="flex items-start justify-between gap-2">
                      <p className="font-semibold">{d.nome}</p>
                      <StatusBadge tom={d.activo ? "success" : "neutral"}>{d.activo ? "Activo" : "Inactivo"}</StatusBadge>
                    </div>
                    <dl className="grid grid-cols-2 gap-y-1 text-sm">
                      <dt className="text-muted-foreground">Director do serviço:</dt>
                      <dd className="text-right font-medium">{d.responsavel ?? "—"}</dd>
                      <dt className="text-muted-foreground">Unidade:</dt>
                      <dd className="text-right font-medium">{d.unidade?.nome ?? "Todas"}</dd>
                    </dl>
                    {isAdmin ? (
                      <div className="grid grid-cols-2 gap-2">
                        <Button variant="outline" size="sm" onClick={() => abrir(d)}>
                          Editar
                        </Button>
                        <Button variant="ghost" size="sm" className="text-destructive" onClick={() => setARemover(d)}>
                          Remover
                        </Button>
                      </div>
                    ) : null}
                  </CardContent>
                </Card>
              ))}
            </section>
          ))}
        </div>
      )}
      <DepartamentoDialog departamento={editar} open={aberto} onOpenChange={setAberto} />
      <ConfirmDialog
        open={aRemover !== null}
        onOpenChange={(o) => !o && setARemover(null)}
        titulo={`Remover ${aRemover?.nome ?? ""}?`}
        confirmar="Remover"
        destrutivo
        pendente={remover.isPending}
        onConfirm={() =>
          aRemover &&
          remover.mutate(aRemover.id, {
            onSuccess: () => {
              toast.success("Departamento removido.");
              setARemover(null);
            },
            onError: (e) => toast.error(e.message),
          })
        }
      />
    </>
  );
}
