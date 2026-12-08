import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, ApiError, type Paginated } from "@/shared/api/client";
import { desligarEcho } from "@/shared/realtime/echo";
import type { EntrarInput, RecuperarInput, RedefinirInput, RegistoInput } from "./schemas";
import type { Papel, User } from "./types";

export const identidadeKeys = {
  eu: ["identidade", "eu"] as const,
};

/** Utilizador da sessão actual; null quando não há sessão. */
export function useEu() {
  return useQuery({
    queryKey: identidadeKeys.eu,
    queryFn: async () => {
      try {
        return (await api.get<{ data: User }>("auth/eu")).data;
      } catch (error) {
        if (error instanceof ApiError && (error.status === 401 || error.status === 403)) return null;
        throw error;
      }
    },
    staleTime: 5 * 60_000,
  });
}

export function useEntrar() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: EntrarInput) => (await api.post<{ data: User }>("auth/entrar", input)).data,
    onSuccess: (user) => qc.setQueryData(identidadeKeys.eu, user),
  });
}

export function useRegisto() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: RegistoInput) => (await api.post<{ data: User }>("auth/registo", input)).data,
    onSuccess: (user) => qc.setQueryData(identidadeKeys.eu, user),
  });
}

export function useSair() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: () => api.post<void>("auth/sair"),
    onSettled: () => {
      desligarEcho();
      qc.clear();
      qc.setQueryData(identidadeKeys.eu, null);
    },
  });
}

export function useRecuperarSenha() {
  return useMutation({
    mutationFn: (input: RecuperarInput) => api.post<{ message: string }>("auth/recuperar-senha", input),
  });
}

export function useRedefinirSenha() {
  return useMutation({
    mutationFn: (input: RedefinirInput) => api.post<{ message: string }>("auth/redefinir-senha", input),
  });
}

// ---------- Super-admin ----------

export interface FiltroUtilizadores {
  pesquisa?: string;
  papel?: Papel;
  activo?: boolean;
  page?: number;
}

export function useUtilizadores(filtro: FiltroUtilizadores) {
  return useQuery({
    queryKey: ["admin", "utilizadores", filtro],
    queryFn: () => api.get<Paginated<User>>("admin/utilizadores", { ...filtro }),
    placeholderData: keepPreviousData,
  });
}

export function useAlterarEstadoUtilizador() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, activo }: { id: string; activo: boolean }) =>
      (await api.patch<{ data: User }>(`admin/utilizadores/${id}/estado`, { activo })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["admin", "utilizadores"] }),
  });
}

// ---------- Conta (definições) ----------

export function useActualizarPerfil() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { nome: string; email: string; telefone?: string | null }) => (await api.put<{ data: User }>("conta/perfil", input)).data,
    onSuccess: (user) => {
      qc.setQueryData(identidadeKeys.eu, user);
      qc.invalidateQueries({ queryKey: ["utente"] });
    },
  });
}

export function useAlterarSenha() {
  return useMutation({
    mutationFn: (input: { senha_actual: string; password: string; password_confirmation: string }) => api.put<void>("conta/senha", input),
  });
}

export function usePreferenciasNotificacao() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: Partial<Record<"whatsapp" | "sms" | "email", boolean>>) => (await api.put<{ data: User }>("conta/notificacoes", input)).data,
    onSuccess: (user) => qc.setQueryData(identidadeKeys.eu, user),
  });
}

/** Descarrega a exportação dos dados pessoais (JSON) como ficheiro. */
export async function descarregarDadosPessoais() {
  const dados = await api.get<unknown>("conta/exportar");
  const blob = new Blob([JSON.stringify(dados, null, 2)], { type: "application/json" });
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = `sobacare-dados-pessoais-${new Date().toISOString().slice(0, 10)}.json`;
  a.click();
  URL.revokeObjectURL(url);
}
