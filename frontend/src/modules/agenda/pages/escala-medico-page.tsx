"use client";

import { ArrowLeft, CalendarOff, KeyRound, Pencil, Plus, Trash2, Video } from "lucide-react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useState } from "react";
import { toast } from "sonner";
import { useDarAcessoMedico, useMedico, useOfertas } from "@/modules/corpo-clinico/api";
import { ConfirmDialog } from "@/shared/components/confirm-dialog";
import { Input } from "@/shared/ui/input";
import { MedicoDialog } from "@/modules/corpo-clinico/components/medico-dialog";
import { useUnidades } from "@/modules/instituicoes/api";
import { useTenant } from "@/modules/instituicoes/components/tenant-provider";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { useBloqueios, useHorarios, useRemoverBloqueio, useRemoverHorario } from "../api";
import { BloqueioDialog } from "../components/bloqueio-dialog";
import { HorarioDialog } from "../components/horario-dialog";
import { DIAS_SEMANA, type Horario } from "../types";

export function EscalaMedicoPage() {
  const { id } = useParams<{ id: string }>();
  const { isAdmin } = useTenant();
  const { data: medico, isPending } = useMedico(id);
  const { data: horarios = [] } = useHorarios(id);
  const { data: bloqueios = [] } = useBloqueios(id);
  const { data: unidades = [] } = useUnidades();
  const { data: ofertas = [] } = useOfertas();
  const removerHorario = useRemoverHorario();
  const removerBloqueio = useRemoverBloqueio();
  const [fichaAberta, setFichaAberta] = useState(false);
  const [turno, setTurno] = useState<{ horario?: Horario; dia?: number } | null>(null);
  const [ausencia, setAusencia] = useState(false);
  const [acesso, setAcesso] = useState<string | null>(null);
  const darAcesso = useDarAcessoMedico();

  if (isPending || !medico) return <TableSkeleton />;

  // A duração da consulta vem da especialidade do médico (a primeira, se tiver várias).
  const ofertaDoMedico = medico.especialidades.map((e) => ofertas.find((o) => o.especialidade.id === e.id)).find((o) => o !== undefined);
  const duracaoSugerida = ofertaDoMedico ? { minutos: ofertaDoMedico.duracao_consulta_min, especialidade: ofertaDoMedico.especialidade.nome } : null;

  const nomeUnidade = (uid: string | null) => (uid ? (unidades.find((u) => u.id === uid)?.nome ?? "—") : "Remoto");

  return (
    <>
      <Link href="/instituicao/medicos" className="mb-4 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
        <ArrowLeft className="size-4" /> Corpo clínico
      </Link>
      <PageHeader
        eyebrow={medico.especialidades.map((e) => e.nome).join(" · ")}
        title={medico.nome}
        description={[medico.numero_ordem, medico.vinculo_label, medico.aceita_teleconsulta ? "Faz teleconsultas" : null].filter(Boolean).join(" · ")}
        actions={
          isAdmin ? (
            <>
              {medico.tem_acesso ? (
                <StatusBadge tom="success">Com acesso ao portal</StatusBadge>
              ) : (
                <Button variant="outline" onClick={() => setAcesso(medico.email ?? "")}>
                  <KeyRound className="size-4" /> Dar acesso ao portal
                </Button>
              )}
              <Button variant="outline" onClick={() => setFichaAberta(true)}>
                <Pencil className="size-4" /> Editar ficha
              </Button>
            </>
          ) : null
        }
      />

      <div className="grid gap-6 xl:grid-cols-3">
        <Card className="xl:col-span-2">
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Horário semanal de atendimento</CardTitle>
            {isAdmin ? (
              <Button size="sm" onClick={() => setTurno({})}>
                <Plus className="size-4" /> Turno
              </Button>
            ) : null}
          </CardHeader>
          <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {Object.entries(DIAS_SEMANA).map(([dia, nome]) => {
              const doDia = horarios.filter((h) => h.dia_semana === Number(dia));
              return (
                <div key={dia} className="rounded-lg border p-3">
                  <div className="mb-2 flex items-center justify-between">
                    <p className="text-sm font-semibold">{nome}</p>
                    {isAdmin ? (
                      <button className="text-xs text-primary hover:underline" onClick={() => setTurno({ dia: Number(dia) })}>
                        + adicionar
                      </button>
                    ) : null}
                  </div>
                  {doDia.length === 0 ? (
                    <p className="text-xs text-muted-foreground">Sem atendimento</p>
                  ) : (
                    <ul className="space-y-2">
                      {doDia.map((h) => (
                        <li key={h.id} className="rounded-md bg-accent/60 px-2 py-1.5 text-xs">
                          <div className="flex items-center justify-between gap-2">
                            <span className="font-semibold">
                              {h.hora_inicio}–{h.hora_fim}
                            </span>
                            {isAdmin ? (
                              <span className="flex gap-1">
                                <button aria-label="Editar turno" onClick={() => setTurno({ horario: h })}>
                                  <Pencil className="size-3" />
                                </button>
                                <button
                                  aria-label="Remover turno"
                                  className="text-destructive"
                                  onClick={() => removerHorario.mutate(h.id, { onSuccess: () => toast.success("Turno removido.") })}
                                >
                                  <Trash2 className="size-3" />
                                </button>
                              </span>
                            ) : null}
                          </div>
                          <div className="flex items-center gap-1 text-muted-foreground">
                            {h.modalidade === "teleconsulta" ? <Video className="size-3" /> : null}
                            {nomeUnidade(h.unidade_id)} · {h.duracao_slot_min} min
                          </div>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              );
            })}
          </CardContent>
        </Card>

        <Card className="h-fit">
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Ausências</CardTitle>
            <Button size="sm" variant="outline" onClick={() => setAusencia(true)}>
              <CalendarOff className="size-4" /> Registar
            </Button>
          </CardHeader>
          <CardContent className="space-y-2">
            {bloqueios.length === 0 ? (
              <p className="text-sm text-muted-foreground">Sem ausências previstas.</p>
            ) : (
              bloqueios.map((b) => (
                <div key={b.id} className="flex items-start justify-between gap-2 rounded-md border p-2 text-sm">
                  <div>
                    <StatusBadge tom="warning">{b.motivo ?? "Ausência"}</StatusBadge>
                    <p className="mt-1 text-xs text-muted-foreground">
                      {formatarData(b.inicio, { dateStyle: "short", timeStyle: "short" })} → {formatarData(b.fim, { dateStyle: "short", timeStyle: "short" })}
                    </p>
                  </div>
                  {isAdmin ? (
                    <button aria-label="Remover ausência" className="text-destructive" onClick={() => removerBloqueio.mutate(b.id)}>
                      <Trash2 className="size-4" />
                    </button>
                  ) : null}
                </div>
              ))
            )}
          </CardContent>
        </Card>
      </div>

      <MedicoDialog medico={medico} open={fichaAberta} onOpenChange={setFichaAberta} />
      {turno ? (
        <HorarioDialog
          key={turno.horario?.id ?? `novo-${turno.dia}`}
          medicoId={medico.id}
          unidadePadrao={medico.unidade_id}
          aceitaTeleconsulta={medico.aceita_teleconsulta}
          horario={turno.horario}
          diaInicial={turno.dia}
          duracaoSugerida={duracaoSugerida}
          open
          onOpenChange={(o) => !o && setTurno(null)}
        />
      ) : null}
      <ConfirmDialog
        open={acesso !== null}
        onOpenChange={(o) => !o && setAcesso(null)}
        titulo={`Dar acesso ao portal a ${medico.nome}`}
        descricao="O médico recebe um e-mail para definir a palavra-passe e passa a ver a sua agenda e as suas consultas."
        confirmar="Dar acesso"
        pendente={darAcesso.isPending}
        onConfirm={() =>
          acesso &&
          darAcesso.mutate(
            { id: medico.id, email: acesso },
            {
              onSuccess: () => {
                toast.success("Acesso criado. O médico vai receber o e-mail.");
                setAcesso(null);
              },
              onError: (e) => toast.error(e.message),
            },
          )
        }
      >
        <Input type="email" placeholder="e-mail profissional do médico" value={acesso ?? ""} onChange={(e) => setAcesso(e.target.value)} />
      </ConfirmDialog>
      {ausencia ? <BloqueioDialog medicoId={medico.id} open onOpenChange={setAusencia} /> : null}
    </>
  );
}
