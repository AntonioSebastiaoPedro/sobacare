import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { api, type Paginated } from "@/shared/api/client";

export interface RegistoAuditoria {
  id: string;
  accao: string;
  modulo: "identidade" | "instituicoes" | "marcacoes";
  actor: { id: string; nome: string | null } | null;
  instituicao_id: string | null;
  alvo: { tipo: string; id: string } | null;
  descricao: string;
  dados: Record<string, unknown> | null;
  ip: string | null;
  em: string;
}

export function useAuditoria(filtro: { modulo?: string; pesquisa?: string; de?: string; ate?: string; page?: number }) {
  return useQuery({
    queryKey: ["admin", "auditoria", filtro],
    queryFn: () => api.get<Paginated<RegistoAuditoria>>("admin/auditoria", { ...filtro }),
    placeholderData: keepPreviousData,
  });
}
