"use client";

import { format } from "date-fns";
import { CalendarCheck, ClipboardList, Clock, MoreHorizontal, Plus, XCircle } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { useMedicos } from "@/modules/corpo-clinico/api";
import { ConfirmDialog } from "@/shared/components/confirm-dialog";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card } from "@/shared/ui/card";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from "@/shared/ui/dropdown-menu";
import { Input } from "@/shared/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { Textarea } from "@/shared/ui/textarea";
import { useAccaoMarcacao, useMarcacoesInstituicao, useResumoDia } from "../api";
import { MarcacaoDetalhes } from "../components/marcacao-detalhes";
import { MarcacaoRecepcaoDialog } from "../components/marcacao-recepcao-dialog";
import { ReagendarDialog } from "../components/reagendar-dialog";
import { ESTADOS_MARCACAO, MODALIDADES_CONSULTA, type Marcacao } from "../types";

/** Lista de Consultas do Dia (recepção): confirmar pedidos, cancelar, remarcar, registar presença/falta. */
export function ConsultasDiaPage() {
  const [data, setData] = useState(() => format(new Date(), "yyyy-MM-dd"));
  const [medicoId, setMedicoId] = useState("");
  const [estado, setEstado] = useState("");
  const { data: lista, isPending } = useMarcacoesInstituicao({ data, medico_id: medicoId || undefined, estado: estado || undefined });
  const { data: resumo } = useResumoDia(data);
  const { data: medicos } = useMedicos({ activo: true });
  const accao = useAccaoMarcacao();
  const [nova, setNova] = useState(false);
  const [detalhe, setDetalhe] = useState<Marcacao | null>(null);
  const [aCancelar, setACancelar] = useState<Marcacao | null>(null);
  const [aRemarcar, setARemarcar] = useState<Marcacao | null>(null);
  const [motivo, setMotivo] = useState("");

  const executar = (m: Marcacao, tipo: "confirmar" | "fechar", resultado?: string) =>
    accao.mutate(
      { id: m.id, accao: tipo, resultado },
      { onSuccess: (r) => toast.success(`${r.codigo}: ${ESTADOS_MARCACAO[r.estado].label.toLowerCase()}.`), onError: (e) => toast.error(e.message) },
    );

  return (
    <>
      <PageHeader
        eyebrow="Serviços clínicos"
        title="Consultas Médicas"
        description="Marcações do dia: confirme os pedidos do portal, registe presenças e faça marcações ao balcão."
        actions={
          <Button onClick={() => setNova(true)}>
            <Plus className="size-4" /> Nova Marcação
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Consultas para o dia" value={resumo?.total ?? "—"} icon={ClipboardList} />
        <StatCard label="Confirmadas" value={resumo?.confirmada ?? "—"} icon={CalendarCheck} />
        <StatCard label="Em espera (por confirmar)" value={resumo?.pendente ?? "—"} icon={Clock} />
        <StatCard label="Canceladas" value={resumo?.cancelada ?? "—"} icon={XCircle} />
      </div>
      <Card className="gap-0 py-0">
        <div className="flex flex-col gap-3 border-b p-4 md:flex-row md:items-center md:justify-between">
          <h2 className="font-semibold">Lista de Consultas do Dia</h2>
          <div className="flex flex-col gap-2 sm:flex-row">
            <Input type="date" className="sm:w-44" value={data} onChange={(e) => setData(e.target.value)} />
            <NativeSelect className="sm:w-56" value={medicoId} onChange={(e) => setMedicoId(e.target.value)}>
              <option value="">Todos os médicos</option>
              {(medicos?.data ?? []).map((m) => (
                <option key={m.id} value={m.id}>
                  {m.nome}
                </option>
              ))}
            </NativeSelect>
            <NativeSelect className="sm:w-44" value={estado} onChange={(e) => setEstado(e.target.value)}>
              <option value="">Todos os estados</option>
              {Object.entries(ESTADOS_MARCACAO).map(([v, e]) => (
                <option key={v} value={v}>
                  {e.label}
                </option>
              ))}
            </NativeSelect>
          </div>
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : !lista?.data.length ? (
          <EmptyState icon={ClipboardList} titulo="Sem consultas neste dia" />
        ) : (
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Hora</TableHead>
                <TableHead>Paciente</TableHead>
                <TableHead>Médico</TableHead>
                <TableHead>Especialidade</TableHead>
                <TableHead>Tipo</TableHead>
                <TableHead>Estado</TableHead>
                <TableHead className="w-10" />
              </TableRow>
            </TableHeader>
            <TableBody>
              {lista.data.map((m) => {
                const passou = new Date(m.inicio) <= new Date();
                const activa = m.estado === "pendente" || m.estado === "confirmada";
                return (
                  <TableRow key={m.id}>
                    <TableCell className="font-semibold text-primary">{m.inicio.slice(11, 16)}</TableCell>
                    <TableCell>
                      <p className="font-medium">{m.paciente.nome}</p>
                      <p className="text-xs text-muted-foreground">
                        {m.paciente.processo} · {m.paciente.telefone}
                      </p>
                    </TableCell>
                    <TableCell>{m.medico.nome}</TableCell>
                    <TableCell>{m.especialidade.nome}</TableCell>
                    <TableCell className="text-sm">
                      {MODALIDADES_CONSULTA[m.modalidade]}
                      <span className="block text-xs text-muted-foreground">{m.canal === "portal_utente" ? "Portal" : "Balcão"}</span>
                    </TableCell>
                    <TableCell>
                      <StatusBadge tom={ESTADOS_MARCACAO[m.estado].tom}>{ESTADOS_MARCACAO[m.estado].label}</StatusBadge>
                    </TableCell>
                    <TableCell>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="ghost" size="icon" aria-label="Acções">
                            <MoreHorizontal className="size-4" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                          <DropdownMenuItem onSelect={() => setDetalhe(m)}>Detalhes</DropdownMenuItem>
                          {m.estado === "pendente" ? <DropdownMenuItem onSelect={() => executar(m, "confirmar")}>Confirmar</DropdownMenuItem> : null}
                          {activa && passou ? (
                            <>
                              <DropdownMenuItem onSelect={() => executar(m, "fechar", "concluida")}>Consulta realizada</DropdownMenuItem>
                              <DropdownMenuItem onSelect={() => executar(m, "fechar", "faltou")}>Paciente faltou</DropdownMenuItem>
                            </>
                          ) : null}
                          {activa && !passou ? <DropdownMenuItem onSelect={() => setARemarcar(m)}>Remarcar</DropdownMenuItem> : null}
                          {activa ? (
                            <>
                              <DropdownMenuSeparator />
                              <DropdownMenuItem className="text-destructive" onSelect={() => setACancelar(m)}>
                                Cancelar
                              </DropdownMenuItem>
                            </>
                          ) : null}
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </TableCell>
                  </TableRow>
                );
              })}
            </TableBody>
          </Table>
        )}
      </Card>

      {nova ? <MarcacaoRecepcaoDialog onClose={() => setNova(false)} /> : null}
      {detalhe ? <MarcacaoDetalhes marcacao={detalhe} onClose={() => setDetalhe(null)} /> : null}
      {aRemarcar ? (
        <ReagendarDialog
          marcacao={aRemarcar}
          pendente={accao.isPending}
          onClose={() => setARemarcar(null)}
          onReagendar={(inicio, feito) => accao.mutate({ id: aRemarcar.id, accao: "reagendar", inicio }, { onSuccess: feito, onError: (e) => toast.error(e.message) })}
        />
      ) : null}
      <ConfirmDialog
        open={aCancelar !== null}
        onOpenChange={(o) => !o && setACancelar(null)}
        titulo={`Cancelar ${aCancelar?.codigo ?? ""}?`}
        descricao="O motivo é enviado ao paciente."
        confirmar="Cancelar consulta"
        destrutivo
        pendente={accao.isPending}
        onConfirm={() =>
          aCancelar &&
          accao.mutate(
            { id: aCancelar.id, accao: "cancelar", motivo },
            {
              onSuccess: () => {
                toast.success("Consulta cancelada; o paciente foi notificado.");
                setACancelar(null);
                setMotivo("");
              },
              onError: (e) => toast.error(e.message),
            },
          )
        }
      >
        <Textarea placeholder="Motivo (obrigatório)" rows={2} value={motivo} onChange={(e) => setMotivo(e.target.value)} />
      </ConfirmDialog>
    </>
  );
}
