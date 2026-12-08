"use client";

import { addDays, format, startOfWeek } from "date-fns";
import { pt } from "date-fns/locale";
import { CalendarDays, ChevronLeft, ChevronRight, Video } from "lucide-react";
import { useState } from "react";
import { useMedicos } from "@/modules/corpo-clinico/api";
import { useTenant } from "@/modules/instituicoes/components/tenant-provider";
import { useMarcacoesInstituicao } from "@/modules/marcacoes/api";
import { MarcacaoDetalhes } from "@/modules/marcacoes/components/marcacao-detalhes";
import { MarcacaoRecepcaoDialog } from "@/modules/marcacoes/components/marcacao-recepcao-dialog";
import { ESTADOS_MARCACAO, type Marcacao } from "@/modules/marcacoes/types";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { useVagasInstituicao } from "../api";
import type { Vaga } from "../types";

const iso = (d: Date) => format(d, "yyyy-MM-dd");

type Item = { tipo: "vaga"; hora: string; vaga: Vaga } | { tipo: "consulta"; hora: string; marcacao: Marcacao };

const tonsConsulta: Record<string, string> = {
  pendente: "border-amber-300 bg-amber-50 text-amber-800",
  confirmada: "border-emerald-300 bg-emerald-50 text-emerald-800",
  concluida: "border-blue-200 bg-blue-50 text-blue-800",
  faltou: "border-slate-200 bg-slate-50 text-slate-600",
};

/** Agenda da recepção: consultas marcadas e vagas livres do médico, semana a semana. */
export function AgendaPage() {
  const { papel } = useTenant();
  const { data: medicos } = useMedicos({ activo: true });
  const [medicoEscolhido, setMedicoId] = useState<string>("");
  const [semana, setSemana] = useState(() => startOfWeek(new Date(), { weekStartsOn: 1 }));
  const medicoId = medicoEscolhido || medicos?.data[0]?.id || "";
  const dias = Array.from({ length: 7 }, (_, i) => addDays(semana, i));
  const { data: vagas, isFetching } = useVagasInstituicao(medicoId || undefined, iso(dias[0]), iso(dias[6]));
  const { data: marcacoes } = useMarcacoesInstituicao({ medico_id: medicoId || undefined, de: iso(dias[0]), ate: iso(dias[6]) }, !!medicoId);
  const [marcar, setMarcar] = useState<Vaga | null>(null);
  const [detalhe, setDetalhe] = useState<Marcacao | null>(null);
  const podeMarcar = papel !== "medico";

  const itensDoDia = (dia: Date): Item[] =>
    [
      ...(vagas ?? []).filter((v) => v.inicio.slice(0, 10) === iso(dia)).map((v): Item => ({ tipo: "vaga", hora: v.inicio.slice(11, 16), vaga: v })),
      ...(marcacoes?.data ?? [])
        .filter((m) => m.inicio.slice(0, 10) === iso(dia) && m.estado !== "cancelada")
        .map((m): Item => ({ tipo: "consulta", hora: m.inicio.slice(11, 16), marcacao: m })),
    ].sort((a, b) => a.hora.localeCompare(b.hora));

  return (
    <>
      <PageHeader eyebrow="Principal" title="Agenda e Calendário" description="Consultas marcadas e vagas livres de cada médico. Clique numa vaga para marcar." />
      <Card className="mb-6 py-0">
        <CardContent className="flex flex-col gap-3 p-4 md:flex-row md:items-center md:justify-between">
          <NativeSelect className="md:w-80" value={medicoId} onChange={(e) => setMedicoId(e.target.value)}>
            {(medicos?.data ?? []).map((m) => (
              <option key={m.id} value={m.id}>
                {m.nome} — {m.especialidades.map((e) => e.nome).join(", ")}
              </option>
            ))}
          </NativeSelect>
          <div className="flex flex-wrap items-center gap-2">
            <Button variant="outline" size="icon" aria-label="Semana anterior" onClick={() => setSemana((s) => addDays(s, -7))}>
              <ChevronLeft className="size-4" />
            </Button>
            <span className="min-w-56 text-center text-sm font-medium">
              {format(dias[0], "d MMM", { locale: pt })} – {format(dias[6], "d MMM yyyy", { locale: pt })}
            </span>
            <Button variant="outline" size="icon" aria-label="Semana seguinte" onClick={() => setSemana((s) => addDays(s, 7))}>
              <ChevronRight className="size-4" />
            </Button>
            <Button variant="ghost" size="sm" onClick={() => setSemana(startOfWeek(new Date(), { weekStartsOn: 1 }))}>
              Hoje
            </Button>
          </div>
        </CardContent>
      </Card>
      <div className="mb-3 flex flex-wrap gap-4 text-xs text-muted-foreground">
        <span className="flex items-center gap-1"><span className="size-3 rounded border border-dashed border-primary" /> Vaga livre</span>
        <span className="flex items-center gap-1"><span className="size-3 rounded bg-amber-200" /> Pendente</span>
        <span className="flex items-center gap-1"><span className="size-3 rounded bg-emerald-200" /> Confirmada</span>
        <span className="flex items-center gap-1"><span className="size-3 rounded bg-blue-200" /> Realizada</span>
      </div>

      {!medicoId ? (
        <Card>
          <EmptyState icon={CalendarDays} titulo="Sem médicos activos" descricao="Registe médicos e defina os horários em Médicos e Escalas." />
        </Card>
      ) : !vagas ? (
        <TableSkeleton />
      ) : (
        <div className={cn("grid gap-3 md:grid-cols-4 xl:grid-cols-7", isFetching && "opacity-60")}>
          {dias.map((dia) => {
            const itens = itensDoDia(dia);
            return (
              <Card key={iso(dia)} className="gap-0 py-0">
                <div className="border-b px-3 py-2">
                  <p className="text-xs font-semibold uppercase text-muted-foreground">{format(dia, "EEEE", { locale: pt })}</p>
                  <p className="text-lg font-bold">{format(dia, "d MMM", { locale: pt })}</p>
                </div>
                <CardContent className="space-y-1.5 p-3">
                  {itens.length === 0 ? (
                    <p className="text-xs text-muted-foreground">Sem atendimento</p>
                  ) : (
                    itens.map((item) =>
                      item.tipo === "vaga" ? (
                        <button
                          key={`v-${item.vaga.inicio}`}
                          type="button"
                          disabled={!podeMarcar}
                          onClick={() => setMarcar(item.vaga)}
                          className="flex w-full items-center justify-between rounded-md border border-dashed border-primary/50 px-2 py-1 text-xs font-medium text-primary hover:bg-accent disabled:cursor-default"
                        >
                          {item.hora} <span className="flex items-center gap-1">{item.vaga.modalidades.includes("teleconsulta") ? <Video className="size-3" /> : null}livre</span>
                        </button>
                      ) : (
                        <button
                          key={`m-${item.marcacao.id}`}
                          type="button"
                          onClick={() => setDetalhe(item.marcacao)}
                          className={cn("w-full rounded-md border px-2 py-1 text-left text-xs", tonsConsulta[item.marcacao.estado])}
                          title={ESTADOS_MARCACAO[item.marcacao.estado].label}
                        >
                          <span className="font-semibold">{item.hora}</span> {item.marcacao.paciente.nome}
                        </button>
                      ),
                    )
                  )}
                </CardContent>
              </Card>
            );
          })}
        </div>
      )}
      {marcar ? (
        <MarcacaoRecepcaoDialog
          inicial={{ medicoId, inicio: marcar.inicio, modalidade: marcar.modalidades.includes("presencial") ? "presencial" : "teleconsulta" }}
          onClose={() => setMarcar(null)}
        />
      ) : null}
      {detalhe ? <MarcacaoDetalhes marcacao={detalhe} onClose={() => setDetalhe(null)} /> : null}
    </>
  );
}
