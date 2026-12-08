import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, type Paginated } from "@/shared/api/client";
import { semVazios } from "@/modules/instituicoes/schemas";
import type { EspecialidadeInput, MedicoInput, OfertaInput } from "./schemas";
import type { Especialidade, Medico, MedicoPublico, Oferta } from "./types";

type Data<T> = { data: T };

/** Catálogo global (público). */
export function useCatalogoEspecialidades() {
  return useQuery({
    queryKey: ["especialidades"],
    queryFn: async () => (await api.get<Data<Especialidade[]>>("especialidades")).data,
    staleTime: 10 * 60_000,
  });
}

// ---------- Portal da instituição ----------

export function useOfertas() {
  return useQuery({ queryKey: ["instituicao", "especialidades"], queryFn: async () => (await api.get<Data<Oferta[]>>("instituicao/especialidades")).data });
}

export function useGuardarOferta() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: OfertaInput & { id?: string }) => {
      const body = semVazios(input);
      return (id ? await api.put<Data<Oferta>>(`instituicao/especialidades/${id}`, { ...body, especialidade_id: undefined }) : await api.post<Data<Oferta>>("instituicao/especialidades", body)).data;
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "especialidades"] }),
  });
}

export interface FiltroMedicos {
  pesquisa?: string;
  especialidade_id?: string;
  activo?: boolean;
  page?: number;
  per_page?: number;
}

export function useMedicos(filtro: FiltroMedicos = {}) {
  return useQuery({
    queryKey: ["instituicao", "medicos", filtro],
    queryFn: () => api.get<Paginated<Medico>>("instituicao/medicos", { per_page: 100, ...filtro }),
    placeholderData: keepPreviousData,
  });
}

export function useMedico(id: string) {
  return useQuery({ queryKey: ["instituicao", "medicos", id], queryFn: async () => (await api.get<Data<Medico>>(`instituicao/medicos/${id}`)).data });
}

export function useGuardarMedico() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: MedicoInput & { id?: string }) =>
      (id ? await api.put<Data<Medico>>(`instituicao/medicos/${id}`, semVazios(input)) : await api.post<Data<Medico>>("instituicao/medicos", semVazios(input))).data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["instituicao", "medicos"] });
      qc.invalidateQueries({ queryKey: ["instituicao", "especialidades"] });
    },
  });
}

/** Conta do médico no portal da instituição (vê a sua agenda e as suas consultas). */
export function useDarAcessoMedico() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, email }: { id: string; email: string }) => (await api.post<Data<Medico>>(`instituicao/medicos/${id}/acesso`, { email })).data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["instituicao", "medicos"] });
      qc.invalidateQueries({ queryKey: ["instituicao", "equipa"] });
    },
  });
}

// ---------- Super-admin ----------

export function useEspecialidadesAdmin(pesquisa?: string) {
  return useQuery({
    queryKey: ["admin", "especialidades", pesquisa],
    queryFn: async () => (await api.get<Data<Especialidade[]>>("admin/especialidades", { pesquisa })).data,
    placeholderData: keepPreviousData,
  });
}

export function useGuardarEspecialidade() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: EspecialidadeInput & { id?: string }) =>
      (id ? await api.put<Data<Especialidade>>(`admin/especialidades/${id}`, semVazios(input)) : await api.post<Data<Especialidade>>("admin/especialidades", semVazios(input))).data,
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["admin", "especialidades"] });
      qc.invalidateQueries({ queryKey: ["especialidades"] });
    },
  });
}

export function useMedicosGlobais(filtro: { pesquisa?: string; especialidade_id?: string; page?: number }) {
  return useQuery({
    queryKey: ["admin", "medicos", filtro],
    queryFn: () => api.get<Paginated<MedicoPublico>>("admin/medicos", { ...filtro }),
    placeholderData: keepPreviousData,
  });
}

/** Pesquisa pública de médicos (portal do utente). */
export function usePesquisaMedicos(filtro: { especialidade_id?: string; pesquisa?: string; provincia?: string; teleconsulta?: boolean; instituicao_id?: string }, enabled = true) {
  return useQuery({
    queryKey: ["medicos-publicos", filtro],
    queryFn: () => api.get<Paginated<MedicoPublico>>("medicos", { ...filtro, per_page: 30 }),
    enabled,
    placeholderData: keepPreviousData,
  });
}

/** Ficha pública de um médico. */
export function useMedicoPublico(id: string | null | undefined) {
  return useQuery({
    queryKey: ["medicos-publicos", "um", id],
    queryFn: async () => (await api.get<Data<MedicoPublico>>(`medicos/${id}`)).data,
    enabled: !!id,
  });
}
