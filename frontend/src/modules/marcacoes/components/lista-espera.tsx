"use client";

import { BellRing, X } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { Field } from "@/shared/components/field";
import { formatarData } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { useInscreverListaEspera, useListaEspera, useSairListaEspera } from "../api";
import type { Modalidade } from "../types";

const hojeIso = () => new Intl.DateTimeFormat("en-CA", { timeZone: "Africa/Luanda" }).format(new Date());
const somarDias = (iso: string, dias: number) => {
  const d = new Date(`${iso}T12:00:00`);
  d.setDate(d.getDate() + dias);
  return d.toISOString().slice(0, 10);
};

/** No passo "Data e hora": nenhum horário serve → aviso quando vagar um com este médico. */
export function InscreverListaEspera({ pacienteId, medicoId, especialidadeId, modalidade }: { pacienteId: string; medicoId: string; especialidadeId: string; modalidade: Modalidade }) {
  const inscrever = useInscreverListaEspera();
  const hoje = hojeIso();
  const [aberto, setAberto] = useState(false);
  const [periodo, setPeriodo] = useState({ de: hoje, ate: somarDias(hoje, 30) });

  if (!aberto) {
    return (
      <Button variant="link" className="h-auto p-0" onClick={() => setAberto(true)}>
        <BellRing className="size-4" /> Nenhum horário lhe serve? Avise-me quando vagar um.
      </Button>
    );
  }

  return (
    <div className="space-y-3 rounded-lg border border-dashed p-4">
      <p className="text-sm text-muted-foreground">
        Avisamos por WhatsApp, SMS ou e-mail quando uma consulta deste médico for cancelada no período escolhido. Quem marcar primeiro fica com a vaga.
      </p>
      <div className="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        <Field label="De" htmlFor="le-de">
          <Input id="le-de" type="date" min={hoje} value={periodo.de} onChange={(e) => setPeriodo((p) => ({ ...p, de: e.target.value }))} />
        </Field>
        <Field label="Até" htmlFor="le-ate">
          <Input id="le-ate" type="date" min={periodo.de} max={somarDias(periodo.de, 62)} value={periodo.ate} onChange={(e) => setPeriodo((p) => ({ ...p, ate: e.target.value }))} />
        </Field>
        <Button
          disabled={inscrever.isPending}
          onClick={() =>
            inscrever.mutate(
              { paciente_id: pacienteId, medico_id: medicoId, especialidade_id: especialidadeId, modalidade, ...periodo },
              {
                onSuccess: () => {
                  toast.success("Está na lista de espera. Avisamos se vagar um horário.");
                  setAberto(false);
                },
                onError: (e) => toast.error(e.message),
              },
            )
          }
        >
          Entrar na lista de espera
        </Button>
      </div>
    </div>
  );
}

/** Inscrições do utente (e da família) na lista de espera. */
export function MinhaListaEspera() {
  const { data: entradas = [] } = useListaEspera();
  const sair = useSairListaEspera();
  if (entradas.length === 0) return null;

  return (
    <Card className="mt-6">
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <BellRing className="size-4" /> Lista de espera
        </CardTitle>
      </CardHeader>
      <CardContent className="divide-y">
        {entradas.map((e) => (
          <div key={e.id} className="flex items-center justify-between gap-3 py-3 text-sm">
            <div>
              <p className="font-medium">
                {e.especialidade.nome} com {e.medico.nome}
              </p>
              <p className="text-muted-foreground">
                {e.paciente.nome} · {e.instituicao.nome} · de {formatarData(`${e.de}T12:00:00`)} a {formatarData(`${e.ate}T12:00:00`)}
              </p>
              {e.ultimo_aviso_em ? <p className="text-xs text-primary">Último aviso de vaga: {formatarData(e.ultimo_aviso_em, { dateStyle: "short", timeStyle: "short" })}</p> : null}
            </div>
            <Button variant="ghost" size="sm" disabled={sair.isPending} onClick={() => sair.mutate(e.id, { onSuccess: () => toast.success("Saiu da lista de espera."), onError: (err) => toast.error(err.message) })}>
              <X className="size-4" /> Sair
            </Button>
          </div>
        ))}
      </CardContent>
    </Card>
  );
}
