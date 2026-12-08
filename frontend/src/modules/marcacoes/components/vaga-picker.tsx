"use client";

import { addDays, format } from "date-fns";
import { pt } from "date-fns/locale";
import { ChevronLeft, ChevronRight, Loader2 } from "lucide-react";
import { useState } from "react";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { useVagasMedico } from "../api";
import type { Modalidade } from "../types";

const iso = (d: Date) => format(d, "yyyy-MM-dd");

/** Escolha de vaga: 7 dias de cada vez, com os horários livres de cada dia. */
export function VagaPicker({ medicoId, modalidade, value, onChange }: { medicoId: string; modalidade: Modalidade; value: string | null; onChange: (inicio: string) => void }) {
  const [inicioJanela, setInicioJanela] = useState(() => new Date());
  const dias = Array.from({ length: 7 }, (_, i) => addDays(inicioJanela, i));
  const { data: vagas, isFetching } = useVagasMedico(medicoId, iso(dias[0]), iso(dias[6]), modalidade);
  const hoje = iso(new Date());

  return (
    <div className="space-y-3">
      <div className="flex items-center justify-between">
        <Button variant="outline" size="icon" aria-label="Dias anteriores" disabled={iso(dias[0]) <= hoje} onClick={() => setInicioJanela((d) => addDays(d, -7))}>
          <ChevronLeft className="size-4" />
        </Button>
        <span className="flex items-center gap-2 text-sm font-medium">
          {format(dias[0], "d MMM", { locale: pt })} – {format(dias[6], "d MMM", { locale: pt })}
          {isFetching ? <Loader2 className="size-3 animate-spin" /> : null}
        </span>
        <Button variant="outline" size="icon" aria-label="Dias seguintes" onClick={() => setInicioJanela((d) => addDays(d, 7))}>
          <ChevronRight className="size-4" />
        </Button>
      </div>
      <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
        {dias.map((dia) => {
          const doDia = (vagas ?? []).filter((v) => v.inicio.slice(0, 10) === iso(dia));
          return (
            <div key={iso(dia)} className="rounded-lg border p-2">
              <p className="text-xs font-semibold uppercase text-muted-foreground">{format(dia, "EEE", { locale: pt })}</p>
              <p className="mb-2 text-sm font-bold">{format(dia, "d MMM", { locale: pt })}</p>
              <div className="flex flex-col gap-1">
                {doDia.length === 0 ? (
                  <span className="text-xs text-muted-foreground">—</span>
                ) : (
                  doDia.map((v) => (
                    <button
                      key={v.inicio}
                      type="button"
                      onClick={() => onChange(v.inicio)}
                      className={cn(
                        "rounded-md border px-2 py-1 text-xs font-medium transition-colors hover:border-primary hover:bg-accent",
                        value === v.inicio && "border-primary bg-primary text-primary-foreground hover:bg-primary",
                      )}
                    >
                      {v.inicio.slice(11, 16)}
                    </button>
                  ))
                )}
              </div>
            </div>
          );
        })}
      </div>
      {vagas && vagas.length === 0 ? <p className="text-sm text-muted-foreground">Sem vagas nestes dias. Veja os dias seguintes.</p> : null}
    </div>
  );
}

export function formatarConsulta(iso: string) {
  return new Intl.DateTimeFormat("pt-AO", { timeZone: "Africa/Luanda", weekday: "short", day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" }).format(new Date(iso));
}
