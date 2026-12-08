import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, ApiError } from "@/shared/api/client";
import type { EntrarInput, RecuperarInput, RedefinirInput, RegistoInput } from "./schemas";
import type { User } from "./types";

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
