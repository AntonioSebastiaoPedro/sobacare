import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, type Paginated } from "@/shared/api/client";
import { semVazios, type AdesaoInput, type DepartamentoInput, type InstituicaoInput, type MembroInput, type PerfilInput, type UnidadeInput } from "./schemas";
import type { Departamento, EstadoInstituicao, Instituicao, Membro, ModoConectividade, Pertenca, Plano, Unidade } from "./types";

type Data<T> = { data: T };

/** Tudo o que depende da instituição do contexto começa por "instituicao" (limpo ao trocar de instituição). */
export const tenantKeys = {
  all: ["instituicao"] as const,
  perfil: ["instituicao", "perfil"] as const,
  unidades: ["instituicao", "unidades"] as const,
  departamentos: (unidadeId?: string) => ["instituicao", "departamentos", unidadeId ?? "todas"] as const,
  equipa: ["instituicao", "equipa"] as const,
};

// ---------- Público ----------

export function useAdesao() {
  return useMutation({
    mutationFn: (input: AdesaoInput) => api.post<Data<Instituicao> & { message: string }>("instituicoes/adesao", semVazios(input)),
  });
}

export function useMinhasInstituicoes(enabled = true) {
  return useQuery({
    queryKey: ["minhas-instituicoes"],
    queryFn: async () => (await api.get<Data<Pertenca[]>>("minhas-instituicoes")).data,
    enabled,
  });
}

// ---------- Portal da instituição ----------

export function usePerfilInstituicao() {
  return useQuery({ queryKey: tenantKeys.perfil, queryFn: async () => (await api.get<Data<Instituicao>>("instituicao/perfil")).data });
}

export function useActualizarPerfil() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: PerfilInput) => (await api.put<Data<Instituicao>>("instituicao/perfil", semVazios(input))).data,
    onSuccess: (data) => {
      qc.setQueryData(tenantKeys.perfil, data);
      qc.invalidateQueries({ queryKey: ["minhas-instituicoes"] });
    },
  });
}

export function useActualizarRegrasMarcacao() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { confirmacao_automatica: boolean; prazo_confirmacao_horas: number }) =>
      (await api.put<Data<Instituicao>>("instituicao/perfil/marcacoes", input)).data,
    onSuccess: (data) => qc.setQueryData(tenantKeys.perfil, data),
  });
}

export function useUnidades(enabled = true) {
  return useQuery({ queryKey: tenantKeys.unidades, queryFn: async () => (await api.get<Data<Unidade[]>>("instituicao/unidades")).data, enabled });
}

export function useGuardarUnidade() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: UnidadeInput & { id?: string }) =>
      (id ? await api.put<Data<Unidade>>(`instituicao/unidades/${id}`, semVazios(input)) : await api.post<Data<Unidade>>("instituicao/unidades", semVazios(input))).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: tenantKeys.unidades }),
  });
}

export function useRemoverUnidade() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.delete<void>(`instituicao/unidades/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: tenantKeys.unidades }),
  });
}

export function useDepartamentos(unidadeId?: string) {
  return useQuery({
    queryKey: tenantKeys.departamentos(unidadeId),
    queryFn: async () => (await api.get<Data<Departamento[]>>("instituicao/departamentos", { unidade_id: unidadeId })).data,
  });
}

export function useGuardarDepartamento() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: DepartamentoInput & { id?: string }) =>
      (id
        ? await api.put<Data<Departamento>>(`instituicao/departamentos/${id}`, semVazios(input))
        : await api.post<Data<Departamento>>("instituicao/departamentos", semVazios(input))
      ).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "departamentos"] }),
  });
}

export function useRemoverDepartamento() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.delete<void>(`instituicao/departamentos/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ["instituicao", "departamentos"] }),
  });
}

export function useEquipa() {
  return useQuery({ queryKey: tenantKeys.equipa, queryFn: async () => (await api.get<Data<Membro[]>>("instituicao/equipa")).data });
}

export function useAdicionarMembro() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: MembroInput) => (await api.post<Data<Membro>>("instituicao/equipa", semVazios(input))).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: tenantKeys.equipa }),
  });
}

export function useActualizarMembro() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: { id: string; papel: string; unidade_id: string | null; activo: boolean }) =>
      (await api.put<Data<Membro>>(`instituicao/equipa/${id}`, input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: tenantKeys.equipa }),
  });
}

// ---------- Super-admin ----------

export interface FiltroInstituicoes {
  pesquisa?: string;
  estado?: EstadoInstituicao;
  plano?: Plano;
  modo?: ModoConectividade;
  page?: number;
}

export function useInstituicoesAdmin(filtro: FiltroInstituicoes) {
  return useQuery({
    queryKey: ["admin", "instituicoes", filtro],
    queryFn: () => api.get<Paginated<Instituicao>>("admin/instituicoes", { ...filtro }),
    placeholderData: keepPreviousData,
  });
}

export function useContagensInstituicoes() {
  return useQuery({
    queryKey: ["admin", "instituicoes", "contagens"],
    queryFn: async () => (await api.get<Data<Record<"todas" | EstadoInstituicao, number>>>("admin/instituicoes/contagens")).data,
  });
}

export function useAlterarEstadoInstituicao() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, estado, motivo }: { id: string; estado: EstadoInstituicao; motivo?: string }) =>
      (await api.patch<Data<Instituicao>>(`admin/instituicoes/${id}/estado`, { estado, motivo: motivo || null })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["admin", "instituicoes"] }),
  });
}

export function useAlterarPlano() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: { id: string; plano: Plano; modo_conectividade: ModoConectividade }) =>
      (await api.patch<Data<Instituicao>>(`admin/instituicoes/${id}/plano`, input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["admin", "instituicoes"] }),
  });
}

export function useRegistarInstituicao() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: InstituicaoInput) => (await api.post<Data<Instituicao>>("admin/instituicoes", semVazios(input))).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["admin", "instituicoes"] }),
  });
}

// ---------- Público ----------

export interface InstituicaoPublica {
  id: string;
  nome: string;
  slug: string;
  tipo: string;
  tipo_label: string;
  telefone: string | null;
  email: string | null;
  provincia: string;
  municipio: string | null;
  endereco: string | null;
  descricao: string | null;
  unidades?: Unidade[];
}

export function useInstituicoesPublicas(filtro: { pesquisa?: string; provincia?: string; tipo?: string; page?: number }) {
  return useQuery({
    queryKey: ["instituicoes-publicas", filtro],
    queryFn: () => api.get<Paginated<InstituicaoPublica>>("instituicoes", { ...filtro }),
    placeholderData: keepPreviousData,
  });
}

export function useInstituicaoPublica(slug: string) {
  return useQuery({
    queryKey: ["instituicoes-publicas", "uma", slug],
    queryFn: async () => (await api.get<Data<InstituicaoPublica>>(`instituicoes/${slug}`)).data,
  });
}
