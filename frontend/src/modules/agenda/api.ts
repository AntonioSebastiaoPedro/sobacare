import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api } from "@/shared/api/client";
import type { Bloqueio, DiaCalendario, Horario, ModalidadeHorario, Vaga } from "./types";

type Data<T> = { data: T };

export interface HorarioInput {
  medico_id: string;
  unidade_id?: string | null;
  dia_semana: number;
  hora_inicio: string;
  hora_fim: string;
  duracao_slot_min: number;
  modalidade: ModalidadeHorario;
  activo?: boolean;
}

export function useHorarios(medicoId?: string) {
  return useQuery({
    queryKey: ["instituicao", "agenda", "horarios", medicoId ?? "todos"],
    queryFn: async () => (await api.get<Data<Horario[]>>("instituicao/agenda/horarios", { medico_id: medicoId })).data,
  });
}

export function useGuardarHorario() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: HorarioInput & { id?: string }) =>
      (id ? await api.put<Data<Horario>>(`instituicao/agenda/horarios/${id}`, input) : await api.post<Data<Horario>>("instituicao/agenda/horarios", input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "agenda"] }),
  });
}

export function useRemoverHorario() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.delete<void>(`instituicao/agenda/horarios/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "agenda"] }),
  });
}

export function useBloqueios(medicoId?: string) {
  return useQuery({
    queryKey: ["instituicao", "agenda", "bloqueios", medicoId ?? "todos"],
    queryFn: async () => (await api.get<Data<Bloqueio[]>>("instituicao/agenda/bloqueios", { medico_id: medicoId })).data,
  });
}

export function useCriarBloqueio() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { medico_id: string; inicio: string; fim: string; motivo?: string }) =>
      (await api.post<Data<Bloqueio>>("instituicao/agenda/bloqueios", input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "agenda"] }),
  });
}

export function useRemoverBloqueio() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.delete<void>(`instituicao/agenda/bloqueios/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "agenda"] }),
  });
}

/** Vagas vistas pela recepção. */
export function useVagasInstituicao(medicoId: string | undefined, de: string, ate: string) {
  return useQuery({
    queryKey: ["instituicao", "agenda", "vagas", medicoId, de, ate],
    queryFn: async () => (await api.get<Data<Vaga[]>>("instituicao/agenda/vagas", { medico_id: medicoId, de, ate })).data,
    enabled: !!medicoId,
    placeholderData: keepPreviousData,
  });
}

/** Feriados nacionais e excepções da instituição num ano. */
export function useCalendario(ano: number) {
  return useQuery({
    queryKey: ["instituicao", "agenda", "calendario", ano],
    queryFn: async () => (await api.get<Data<DiaCalendario[]>>("instituicao/agenda/calendario", { ano })).data,
  });
}

export function useMarcarDia() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ dia, ...input }: { dia: string; tipo: "fecha" | "abre"; motivo?: string }) =>
      (await api.put<Data<DiaCalendario>>(`instituicao/agenda/calendario/${dia}`, input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "agenda"] }),
  });
}

export function useReporDia() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (dia: string) => api.delete<Data<DiaCalendario>>(`instituicao/agenda/calendario/${dia}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "agenda"] }),
  });
}
