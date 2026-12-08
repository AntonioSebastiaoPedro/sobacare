"use client";

import { Pencil, Plus, Trash2, Users } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { toast } from "sonner";
import { useMinhasMarcacoes } from "@/modules/marcacoes/api";
import { formatarConsulta } from "@/modules/marcacoes/components/vaga-picker";
import { iniciais } from "@/shared/layout/portal-shell";
import { ConfirmDialog } from "@/shared/components/confirm-dialog";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { Avatar, AvatarFallback } from "@/shared/ui/avatar";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { useMeusPacientes, useRemoverDependente, type Paciente } from "../api";
import { DependenteDialog } from "../components/dependente-dialog";

export function FamiliaPage() {
  const { data: pacientes, isPending } = useMeusPacientes();
  const { data: proximas } = useMinhasMarcacoes("proximas");
  const { data: passadas } = useMinhasMarcacoes("passadas");
  const remover = useRemoverDependente();
  const [editar, setEditar] = useState<Paciente | null | undefined>(undefined);
  const [aRemover, setARemover] = useState<Paciente | null>(null);

  const dependentes = (pacientes ?? []).filter((p) => !p.titular);
  const ultimaConsulta = (id: string) => (passadas?.data ?? []).find((m) => m.paciente.id === id);
  const proximasFamilia = (proximas?.data ?? []).filter((m) => dependentes.some((d) => d.id === m.paciente.id));

  return (
    <>
      <PageHeader
        eyebrow="Serviços de saúde › Família"
        title="Núcleo Familiar"
        description="Marque e acompanhe as consultas dos seus dependentes a partir da sua conta."
        actions={
          <Button onClick={() => setEditar(null)}>
            <Plus className="size-4" /> Adicionar Dependente
          </Button>
        }
      />
      <Card className="mb-6 py-0">
        <CardContent className="flex items-center gap-4 p-5">
          <Users className="size-6 text-primary" />
          <div>
            <p className="text-sm text-muted-foreground">Dependentes vinculados</p>
            <p className="text-2xl font-bold">
              {dependentes.length} {dependentes.length === 1 ? "membro activo" : "membros activos"}
            </p>
          </div>
        </CardContent>
      </Card>

      {isPending ? (
        <TableSkeleton />
      ) : dependentes.length === 0 ? (
        <Card>
          <EmptyState icon={Users} titulo="Ainda não tem dependentes" descricao="Adicione o cônjuge, filhos ou pais para marcar consultas em nome deles." />
        </Card>
      ) : (
        <div className="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {dependentes.map((d) => {
            const ultima = ultimaConsulta(d.id);
            return (
              <Card key={d.id} className="gap-0 py-0">
                <CardContent className="space-y-4 p-5">
                  <div className="flex items-start gap-3">
                    <Avatar className="size-12">
                      <AvatarFallback className="bg-accent font-semibold text-accent-foreground">{iniciais(d.nome)}</AvatarFallback>
                    </Avatar>
                    <div className="flex-1">
                      <p className="font-semibold">{d.nome}</p>
                      <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <StatusBadge tom="primary">{d.parentesco}</StatusBadge>
                        {d.idade !== null ? `${d.idade} anos` : null}
                      </p>
                    </div>
                    <button aria-label="Editar" className="text-muted-foreground hover:text-foreground" onClick={() => setEditar(d)}>
                      <Pencil className="size-4" />
                    </button>
                  </div>
                  <dl className="grid grid-cols-2 gap-y-1 border-t pt-3 text-sm">
                    <dt className="text-muted-foreground">B.I. Número</dt>
                    <dd className="text-right font-medium">{d.bi ?? "—"}</dd>
                    <dt className="text-muted-foreground">Processo</dt>
                    <dd className="text-right font-medium">{d.processo}</dd>
                    <dt className="text-muted-foreground">Última consulta</dt>
                    <dd className="text-right font-medium">{ultima ? formatarData(ultima.inicio) : "—"}</dd>
                  </dl>
                  <div className="grid grid-cols-[1fr_1fr_auto] gap-2">
                    <Button variant="outline" size="sm" onClick={() => setEditar(d)}>
                      Ver perfil
                    </Button>
                    <Button size="sm" asChild>
                      <Link href={`/utente/consultas/nova?paciente=${d.id}`}>Marcar consulta</Link>
                    </Button>
                    <Button variant="ghost" size="icon" aria-label="Remover da família" className="text-destructive" onClick={() => setARemover(d)}>
                      <Trash2 className="size-4" />
                    </Button>
                  </div>
                </CardContent>
              </Card>
            );
          })}
        </div>
      )}

      <Card>
        <CardHeader>
          <CardTitle>Próximas consultas do núcleo familiar</CardTitle>
        </CardHeader>
        <CardContent className="space-y-2">
          {proximasFamilia.length === 0 ? (
            <p className="text-sm text-muted-foreground">Os seus dependentes não têm consultas marcadas.</p>
          ) : (
            proximasFamilia.map((m) => (
              <div key={m.id} className="flex items-center justify-between gap-3 rounded-lg border p-3 text-sm">
                <div>
                  <p className="font-semibold">{m.paciente.nome}</p>
                  <p className="text-muted-foreground">
                    {m.especialidade.nome} · {m.medico.nome}
                  </p>
                </div>
                <span className="text-right">
                  {m.modalidade === "teleconsulta" ? "Teleconsulta" : "Presencial"}
                  <span className="block text-muted-foreground">{formatarConsulta(m.inicio)}</span>
                </span>
              </div>
            ))
          )}
        </CardContent>
      </Card>

      {editar !== undefined ? <DependenteDialog dependente={editar ?? undefined} onClose={() => setEditar(undefined)} /> : null}
      <ConfirmDialog
        open={aRemover !== null}
        onOpenChange={(o) => !o && setARemover(null)}
        titulo={`Remover ${aRemover?.nome ?? ""} da família?`}
        descricao="Deixa de poder marcar consultas em nome desta pessoa. O histórico fica guardado e incluído na exportação dos seus dados."
        confirmar="Remover"
        destrutivo
        pendente={remover.isPending}
        onConfirm={() =>
          aRemover &&
          remover.mutate(aRemover.id, {
            onSuccess: () => {
              toast.success("Dependente removido.");
              setARemover(null);
            },
            onError: (e) => toast.error(e.message),
          })
        }
      />
    </>
  );
}
