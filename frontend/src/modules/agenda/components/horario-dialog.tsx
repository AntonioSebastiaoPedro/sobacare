"use client";

import { useState } from "react";
import { toast } from "sonner";
import { DURACOES } from "@/modules/corpo-clinico/types";
import { useUnidades } from "@/modules/instituicoes/api";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { useGuardarHorario } from "../api";
import { DIAS_SEMANA, MODALIDADES, type Horario, type ModalidadeHorario } from "../types";

interface Props {
  medicoId: string;
  unidadePadrao: string | null;
  aceitaTeleconsulta: boolean;
  horario?: Horario;
  diaInicial?: number;
  /** Duração definida na especialidade do médico: pré-preenche um turno novo (pode ser alterada). */
  duracaoSugerida?: { minutos: number; especialidade: string } | null;
  open: boolean;
  onOpenChange: (o: boolean) => void;
}

/** Turno semanal de atendimento (ex.: segunda 08:00–12:00, consultas de 30 min, presencial). */
export function HorarioDialog({ medicoId, unidadePadrao, aceitaTeleconsulta, horario, diaInicial = 1, duracaoSugerida, open, onOpenChange }: Props) {
  const guardar = useGuardarHorario();
  const { data: unidades = [] } = useUnidades();
  const [dados, setDados] = useState(() => ({
    dia_semana: horario?.dia_semana ?? diaInicial,
    hora_inicio: horario?.hora_inicio ?? "08:00",
    hora_fim: horario?.hora_fim ?? "12:00",
    duracao_slot_min: horario?.duracao_slot_min ?? duracaoSugerida?.minutos ?? 30,
    modalidade: horario?.modalidade ?? ("presencial" as ModalidadeHorario),
    unidade_id: horario?.unidade_id ?? unidadePadrao ?? "",
  }));
  const [erros, setErros] = useState<Record<string, string>>({});
  const mudar = <K extends keyof typeof dados>(k: K, v: (typeof dados)[K]) => setDados((d) => ({ ...d, [k]: v }));

  const submeter = () =>
    guardar.mutate(
      { ...dados, id: horario?.id, medico_id: medicoId, unidade_id: dados.modalidade === "teleconsulta" ? null : dados.unidade_id || null },
      {
        onSuccess: () => {
          toast.success("Horário guardado.");
          onOpenChange(false);
        },
        onError: (e) => {
          const lista = (e as { errors?: Record<string, string[]> }).errors ?? {};
          setErros(Object.fromEntries(Object.entries(lista).map(([k, v]) => [k, v[0]])));
          if (!Object.keys(lista).length) toast.error(e.message);
        },
      },
    );

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{horario ? "Editar turno" : "Novo turno de atendimento"}</DialogTitle>
        </DialogHeader>
        <div className="space-y-4">
          <div className="grid gap-4 sm:grid-cols-3">
            <Field label="Dia" htmlFor="h-dia" error={erros.dia_semana}>
              <NativeSelect id="h-dia" value={dados.dia_semana} onChange={(e) => mudar("dia_semana", Number(e.target.value))}>
                {Object.entries(DIAS_SEMANA).map(([v, l]) => (
                  <option key={v} value={v}>
                    {l}
                  </option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Início" htmlFor="h-ini" error={erros.hora_inicio}>
              <Input id="h-ini" type="time" step={300} value={dados.hora_inicio} onChange={(e) => mudar("hora_inicio", e.target.value)} />
            </Field>
            <Field label="Fim" htmlFor="h-fim" error={erros.hora_fim}>
              <Input id="h-fim" type="time" step={300} value={dados.hora_fim} onChange={(e) => mudar("hora_fim", e.target.value)} />
            </Field>
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field
              label="Duração de cada consulta"
              htmlFor="h-dur"
              error={erros.duracao_slot_min}
              hint={duracaoSugerida ? `${duracaoSugerida.especialidade}: ${duracaoSugerida.minutos} min (definida em Especialidades).` : undefined}
            >
              <NativeSelect id="h-dur" value={dados.duracao_slot_min} onChange={(e) => mudar("duracao_slot_min", Number(e.target.value))}>
                {DURACOES.map((d) => (
                  <option key={d} value={d}>
                    {d} minutos
                  </option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Modalidade" htmlFor="h-mod" error={erros.modalidade}>
              <NativeSelect id="h-mod" value={dados.modalidade} onChange={(e) => mudar("modalidade", e.target.value as ModalidadeHorario)}>
                {(Object.keys(MODALIDADES) as ModalidadeHorario[])
                  .filter((m) => aceitaTeleconsulta || m === "presencial")
                  .map((m) => (
                    <option key={m} value={m}>
                      {MODALIDADES[m]}
                    </option>
                  ))}
              </NativeSelect>
            </Field>
          </div>
          {dados.modalidade !== "teleconsulta" ? (
            <Field label="Unidade" htmlFor="h-unid" error={erros.unidade_id}>
              <NativeSelect id="h-unid" value={dados.unidade_id} onChange={(e) => mudar("unidade_id", e.target.value)}>
                {unidades.map((u) => (
                  <option key={u.id} value={u.id}>
                    {u.nome}
                  </option>
                ))}
              </NativeSelect>
            </Field>
          ) : null}
        </div>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            Cancelar
          </Button>
          <Button onClick={submeter} disabled={guardar.isPending}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
