"use client";

import { CalendarOff, RotateCcw } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { Field } from "@/shared/components/field";
import { TableSkeleton } from "@/shared/components/loading";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { useCalendario, useMarcarDia, useReporDia } from "../api";
import type { DiaCalendario } from "../types";

const hojeIso = () => new Intl.DateTimeFormat("en-CA", { timeZone: "Africa/Luanda" }).format(new Date());

/**
 * Feriados nacionais (sem vagas, salvo se a instituição abrir) e dias em que a instituição fecha.
 * Os pacientes com consultas num dia que passa a estar fechado são avisados.
 */
export function CalendarioDialog({ podeAlterar, open, onOpenChange }: { podeAlterar: boolean; open: boolean; onOpenChange: (o: boolean) => void }) {
  const [ano, setAno] = useState(() => new Date().getFullYear());
  const { data: dias, isPending } = useCalendario(ano);
  const marcar = useMarcarDia();
  const repor = useReporDia();
  const [novo, setNovo] = useState({ dia: "", motivo: "" });
  const hoje = hojeIso();

  const erro = (e: Error) => toast.error(e.message);
  const fechar = () =>
    marcar.mutate(
      { dia: novo.dia, tipo: "fecha", motivo: novo.motivo || undefined },
      {
        onSuccess: () => {
          toast.success("Dia encerrado. Os pacientes com consultas nesse dia vão ser avisados.");
          setNovo({ dia: "", motivo: "" });
        },
        onError: erro,
      },
    );

  const accao = (d: DiaCalendario) => {
    if (!podeAlterar || d.dia < hoje) return null;
    if (d.excepcao) {
      return (
        <Button variant="ghost" size="sm" disabled={repor.isPending} onClick={() => repor.mutate(d.dia, { onError: erro })}>
          <RotateCcw className="size-3.5" /> {d.excepcao === "abre" ? "Fechar" : "Reabrir"}
        </Button>
      );
    }
    return (
      <Button variant="ghost" size="sm" disabled={marcar.isPending} onClick={() => marcar.mutate({ dia: d.dia, tipo: "abre" }, { onError: erro })}>
        Abrir neste dia
      </Button>
    );
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>Feriados e encerramentos</DialogTitle>
          <DialogDescription>Nos feriados nacionais não há vagas, salvo se a instituição abrir. Também pode fechar dias úteis.</DialogDescription>
        </DialogHeader>
        {podeAlterar ? (
          <div className="grid gap-3 rounded-lg border p-3 sm:grid-cols-[10rem_1fr_auto] sm:items-end">
            <Field label="Fechar no dia" htmlFor="c-dia">
              <Input id="c-dia" type="date" min={hoje} value={novo.dia} onChange={(e) => setNovo((n) => ({ ...n, dia: e.target.value }))} />
            </Field>
            <Field label="Motivo" htmlFor="c-mot">
              <Input id="c-mot" placeholder="Feriado municipal, inventário…" maxLength={160} value={novo.motivo} onChange={(e) => setNovo((n) => ({ ...n, motivo: e.target.value }))} />
            </Field>
            <Button onClick={fechar} disabled={!novo.dia || marcar.isPending}>
              <CalendarOff className="size-4" /> Fechar
            </Button>
          </div>
        ) : null}
        <div className="flex items-center justify-between">
          <Button variant="outline" size="sm" onClick={() => setAno((a) => a - 1)}>
            {ano - 1}
          </Button>
          <span className="font-semibold">{ano}</span>
          <Button variant="outline" size="sm" onClick={() => setAno((a) => a + 1)}>
            {ano + 1}
          </Button>
        </div>
        {isPending || !dias ? (
          <TableSkeleton linhas={5} />
        ) : (
          <ul className="max-h-96 divide-y overflow-y-auto">
            {dias.map((d) => (
              <li key={d.dia} className={d.dia < hoje ? "flex items-center justify-between gap-3 py-2 opacity-50" : "flex items-center justify-between gap-3 py-2"}>
                <div className="min-w-0">
                  <p className="text-sm font-medium">{formatarData(`${d.dia}T12:00:00`, { weekday: "short", day: "numeric", month: "long" })}</p>
                  <p className="truncate text-xs text-muted-foreground">{d.feriado ?? d.motivo ?? "Encerramento"}</p>
                </div>
                <div className="flex shrink-0 items-center gap-2">
                  <StatusBadge tom={d.fechado ? "warning" : "success"}>{d.fechado ? "Fechado" : "Aberto"}</StatusBadge>
                  {accao(d)}
                </div>
              </li>
            ))}
          </ul>
        )}
      </DialogContent>
    </Dialog>
  );
}
