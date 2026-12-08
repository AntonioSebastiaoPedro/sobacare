import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, type Paginated } from "@/shared/api/client";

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
}

/** O utente e os dependentes (para quem pode marcar). */
export function useMeusPacientes() {
  return useQuery({ queryKey: ["utente", "pacientes"], queryFn: async () => (await api.get<{ data: Paciente[] }>("utente/pacientes")).data });
}

export function usePacientesInstituicao(pesquisa: string) {
  return useQuery({
    queryKey: ["instituicao", "pacientes", pesquisa],
    queryFn: () => api.get<Paginated<Paciente>>("instituicao/pacientes", { pesquisa: pesquisa || undefined, per_page: 20 }),
    placeholderData: keepPreviousData,
  });
}

export function useRegistarPaciente() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { nome: string; telefone: string; bi?: string; email?: string }) =>
      (await api.post<{ data: Paciente }>("instituicao/pacientes", input)).data,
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

const limpar = <T extends object>(dados: T) => Object.fromEntries(Object.entries(dados).map(([k, v]) => [k, v === "" ? null : v]));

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
