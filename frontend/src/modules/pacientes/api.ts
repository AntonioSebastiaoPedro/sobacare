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
