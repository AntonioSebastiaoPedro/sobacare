"use client";

import { addDays, format, startOfWeek } from "date-fns";
import { pt } from "date-fns/locale";
import { CalendarDays, ChevronLeft, ChevronRight, Video } from "lucide-react";
import { useState } from "react";
import { useMedicos } from "@/modules/corpo-clinico/api";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { useVagasInstituicao } from "../api";

const iso = (d: Date) => format(d, "yyyy-MM-dd");

/** Agenda da recepção: vagas livres de um médico na semana (as marcações entram na Fase 3). */
export function AgendaPage() {
  const { data: medicos } = useMedicos({ activo: true });
  const [medicoEscolhido, setMedicoId] = useState<string>("");
  const [semana, setSemana] = useState(() => startOfWeek(new Date(), { weekStartsOn: 1 }));
  const medicoId = medicoEscolhido || medicos?.data[0]?.id || "";
  const dias = Array.from({ length: 7 }, (_, i) => addDays(semana, i));
  const { data: vagas, isFetching } = useVagasInstituicao(medicoId || undefined, iso(dias[0]), iso(dias[6]));

  return (
    <>
      <PageHeader eyebrow="Principal" title="Agenda e Calendário" description="Vagas livres de cada médico, calculadas a partir das escalas e ausências." />
      <Card className="mb-6 py-0">
        <CardContent className="flex flex-col gap-3 p-4 md:flex-row md:items-center md:justify-between">
          <NativeSelect className="md:w-80" value={medicoId} onChange={(e) => setMedicoId(e.target.value)}>
            {(medicos?.data ?? []).map((m) => (
              <option key={m.id} value={m.id}>
                {m.nome} — {m.especialidades.map((e) => e.nome).join(", ")}
              </option>
            ))}
          </NativeSelect>
          <div className="flex items-center gap-2">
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

      {!medicoId ? (
        <Card>
          <EmptyState icon={CalendarDays} titulo="Sem médicos activos" descricao="Registe médicos e defina os horários em Médicos e Escalas." />
        </Card>
      ) : !vagas ? (
        <TableSkeleton />
      ) : (
        <div className={cn("grid gap-3 md:grid-cols-4 xl:grid-cols-7", isFetching && "opacity-60")}>
          {dias.map((dia) => {
            const doDia = vagas.filter((v) => v.inicio.slice(0, 10) === iso(dia));
            return (
              <Card key={iso(dia)} className="gap-0 py-0">
                <div className="border-b px-3 py-2">
                  <p className="text-xs font-semibold uppercase text-muted-foreground">{format(dia, "EEEE", { locale: pt })}</p>
                  <p className="text-lg font-bold">{format(dia, "d MMM", { locale: pt })}</p>
                </div>
                <CardContent className="space-y-1.5 p-3">
                  {doDia.length === 0 ? (
                    <p className="text-xs text-muted-foreground">Sem vagas</p>
                  ) : (
                    doDia.map((v) => (
                      <div key={v.inicio} className="flex items-center justify-between rounded-md bg-accent px-2 py-1 text-xs font-medium text-accent-foreground">
                        {v.inicio.slice(11, 16)}
                        {v.modalidades.includes("teleconsulta") ? <Video className="size-3" /> : null}
                      </div>
                    ))
                  )}
                </CardContent>
              </Card>
            );
          })}
        </div>
      )}
    </>
  );
}
