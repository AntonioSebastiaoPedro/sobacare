import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, request, type Paginated } from "@/shared/api/client";
import type { Vaga } from "@/modules/agenda/types";
import type { EntradaEspera, Marcacao, Modalidade } from "./types";

type Data<T> = { data: T };

export interface NovaMarcacaoInput {
  paciente_id: string;
  medico_id: string;
  especialidade_id: string;
  inicio: string;
  modalidade: Modalidade;
  observacoes?: string;
}

/** Vagas públicas de um médico (portal do utente). */
export function useVagasMedico(medicoId: string | undefined, de: string, ate: string, modalidade?: Modalidade) {
  return useQuery({
    queryKey: ["vagas", medicoId, de, ate, modalidade],
    queryFn: async () => (await api.get<Data<Vaga[]>>(`medicos/${medicoId}/vagas`, { de, ate, modalidade })).data,
    enabled: !!medicoId,
    placeholderData: keepPreviousData,
  });
}

// ---------- Utente ----------

export type TipoLista = "proximas" | "passadas" | "canceladas";

export function useMinhasMarcacoes(tipo: TipoLista, page = 1) {
  return useQuery({
    queryKey: ["utente", "marcacoes", tipo, page],
    queryFn: () => api.get<Paginated<Marcacao>>("utente/marcacoes", { tipo, page, per_page: 15 }),
    placeholderData: keepPreviousData,
  });
}

export function useResumoUtente() {
  return useQuery({
    queryKey: ["utente", "marcacoes", "resumo"],
    queryFn: async () => (await api.get<Data<{ proximas: number; total: number; canceladas: number }>>("utente/marcacoes/resumo")).data,
  });
}

export function useMarcar() {
  const qc = useQueryClient();
  return useMutation({
    // A chave de idempotência protege contra duplo clique e repetições de rede.
    mutationFn: async ({ chave, ...input }: NovaMarcacaoInput & { chave: string }) =>
      (await request<Data<Marcacao>>("POST", "utente/marcacoes", { body: input, headers: { "Idempotency-Key": chave } })).data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["utente", "marcacoes"] });
      qc.invalidateQueries({ queryKey: ["vagas"] });
    },
  });
}

export function useCancelarMinha() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, motivo }: { id: string; motivo?: string }) => (await api.patch<Data<Marcacao>>(`utente/marcacoes/${id}/cancelar`, { motivo })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["utente", "marcacoes"] }),
  });
}

export function useReagendarMinha() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, inicio }: { id: string; inicio: string }) => (await api.patch<Data<Marcacao>>(`utente/marcacoes/${id}/reagendar`, { inicio })).data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["utente", "marcacoes"] });
      qc.invalidateQueries({ queryKey: ["vagas"] });
    },
  });
}

// ---------- Instituição ----------

export interface FiltroMarcacoesInstituicao {
  data?: string;
  de?: string;
  ate?: string;
  medico_id?: string;
  paciente_id?: string;
  estado?: string;
}

/** Última consulta de cada paciente (coluna do registo central). */
export function useUltimasConsultas(pacienteIds: string[]) {
  return useQuery({
    queryKey: ["instituicao", "marcacoes", "ultimas", pacienteIds],
    queryFn: async () => {
      const qs = new URLSearchParams(pacienteIds.map((id) => ["pacientes[]", id]));
      return (await api.get<{ data: Record<string, Marcacao> }>(`/api/v1/instituicao/marcacoes/ultimas?${qs.toString()}`)).data;
    },
    enabled: pacienteIds.length > 0,
  });
}

export function useMarcacoesInstituicao(filtro: FiltroMarcacoesInstituicao, enabled = true) {
  return useQuery({
    enabled,
    queryKey: ["instituicao", "marcacoes", filtro],
    queryFn: () => api.get<Paginated<Marcacao>>("instituicao/marcacoes", { per_page: 100, ...filtro }),
    placeholderData: keepPreviousData,
  });
}

export function useResumoDia(data: string) {
  return useQuery({
    queryKey: ["instituicao", "marcacoes", "resumo", data],
    queryFn: async () => (await api.get<Data<Record<string, number>>>("instituicao/marcacoes/resumo", { data })).data,
  });
}

export function useMarcarNaRecepcao() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: NovaMarcacaoInput) => (await api.post<Data<Marcacao>>("instituicao/marcacoes", input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao"] }),
  });
}

export function useAccaoMarcacao() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, accao, ...body }: { id: string; accao: "confirmar" | "cancelar" | "fechar" | "reagendar"; motivo?: string; resultado?: string; inicio?: string }) =>
      (await api.patch<Data<Marcacao>>(`instituicao/marcacoes/${id}/${accao}`, body)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao"] }),
  });
}

// ---------- Lista de espera (utente) ----------

export function useListaEspera() {
  return useQuery({
    queryKey: ["utente", "lista-espera"],
    queryFn: async () => (await api.get<Data<EntradaEspera[]>>("utente/lista-espera")).data,
  });
}

export function useInscreverListaEspera() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { paciente_id: string; medico_id: string; especialidade_id: string; modalidade: Modalidade; de: string; ate: string }) =>
      (await api.post<Data<EntradaEspera>>("utente/lista-espera", input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["utente", "lista-espera"] }),
  });
}

export function useSairListaEspera() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.delete<void>(`utente/lista-espera/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ["utente", "lista-espera"] }),
  });
}
