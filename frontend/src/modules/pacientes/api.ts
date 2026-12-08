import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, type Paginated } from "@/shared/api/client";

const limpar = <T extends object>(dados: T) => Object.fromEntries(Object.entries(dados).map(([k, v]) => [k, v === "" ? null : v]));

export interface Paciente {
  id: string;
  processo: string;
  nome: string;
  bi: string | null;
  data_nascimento: string | null;
  idade: number | null;
  sexo: "M" | "F" | null;
  telefone: string | null;
  email: string | null;
  convenio: string | null;
  titular: boolean;
  parentesco: string | null;
  gerida_pelo_utente?: boolean;
  titular_nome?: string | null;
  registado_em?: string | null;
}

/** O utente e os dependentes (para quem pode marcar). */
export function useMeusPacientes() {
  return useQuery({ queryKey: ["utente", "pacientes"], queryFn: async () => (await api.get<{ data: Paciente[] }>("utente/pacientes")).data });
}

export function usePacientesInstituicao(pesquisa: string, page = 1) {
  return useQuery({
    queryKey: ["instituicao", "pacientes", pesquisa, page],
    queryFn: () => api.get<Paginated<Paciente>>("instituicao/pacientes", { pesquisa: pesquisa || undefined, per_page: 20, page }),
    placeholderData: keepPreviousData,
  });
}

export function useEstatisticasPacientes() {
  return useQuery({
    queryKey: ["instituicao", "pacientes", "estatisticas"],
    queryFn: async () => (await api.get<{ data: { total: number; novos_24h: number; cobertura_convenios: number } }>("instituicao/pacientes/estatisticas")).data,
  });
}

export function usePacienteInstituicao(id: string | null) {
  return useQuery({
    queryKey: ["instituicao", "pacientes", "um", id],
    queryFn: async () => (await api.get<{ data: Paciente }>(`instituicao/pacientes/${id}`)).data,
    enabled: !!id,
  });
}

export function useCorrigirPaciente() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: { id: string; nome: string; telefone: string; email?: string; bi?: string; data_nascimento?: string; sexo?: string; convenio?: string }) =>
      (await api.put<{ data: Paciente }>(`instituicao/pacientes/${id}`, limpar(input))).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "pacientes"] }),
  });
}

export function useRegistarPaciente() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { nome: string; telefone: string; bi?: string; email?: string; data_nascimento?: string; sexo?: string; convenio?: string }) =>
      (await api.post<{ data: Paciente }>("instituicao/pacientes", limpar(input))).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "pacientes"] }),
  });
}

export interface DependenteInput {
  nome: string;
  parentesco: string;
  bi?: string;
  data_nascimento: string;
  sexo?: "M" | "F" | "";
  convenio?: string;
}

export const PARENTESCOS = ["Cônjuge", "Filho", "Filha", "Pai", "Mãe", "Irmão", "Irmã", "Avô", "Avó", "Neto", "Neta", "Outro"];


export function useFicha() {
  return useQuery({ queryKey: ["utente", "ficha"], queryFn: async () => (await api.get<{ data: Paciente }>("utente/ficha")).data });
}

export function useActualizarFicha() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { bi?: string; data_nascimento?: string; sexo?: string; convenio?: string }) =>
      (await api.put<{ data: Paciente }>("utente/ficha", limpar(input))).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["utente"] }),
  });
}

export function useGuardarDependente() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: DependenteInput & { id?: string }) =>
      (id ? await api.put<{ data: Paciente }>(`utente/dependentes/${id}`, limpar(input)) : await api.post<{ data: Paciente }>("utente/dependentes", limpar(input))).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["utente", "pacientes"] }),
  });
}

export function useRemoverDependente() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.delete<void>(`utente/dependentes/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ["utente", "pacientes"] }),
  });
}
