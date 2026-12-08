import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api, type Paginated } from "@/shared/api/client";

export type EstadoTicket = "aberto" | "em_analise" | "resolvido" | "fechado";
export type CategoriaTicket = "marcacao" | "conta" | "instituicao" | "notificacoes" | "outro";

export interface Ticket {
  id: string;
  codigo: string;
  assunto: string;
  categoria: CategoriaTicket;
  categoria_label: string;
  estado: EstadoTicket;
  origem: "utente" | "instituicao";
  ultima_mensagem_em: string | null;
  criado_em: string | null;
}

export interface TicketDetalhe extends Ticket {
  autor: { id: string; nome: string; email: string; papel: string } | null;
  mensagens: { id: string; do_suporte: boolean; autor: string; corpo: string; em: string }[];
}

export const ESTADOS_TICKET: Record<EstadoTicket, { label: string; tom: "warning" | "info" | "success" | "neutral" }> = {
  aberto: { label: "Aberto", tom: "warning" },
  em_analise: { label: "Em análise", tom: "info" },
  resolvido: { label: "Resolvido", tom: "success" },
  fechado: { label: "Fechado", tom: "neutral" },
};

export const CATEGORIAS: Record<CategoriaTicket, string> = {
  marcacao: "Marcação de consultas",
  conta: "Conta e acesso",
  instituicao: "Instituição / parceria",
  notificacoes: "Notificações",
  outro: "Outro assunto",
};

export function useFaqs(publico: "utente" | "instituicao") {
  return useQuery({
    queryKey: ["faqs", publico],
    queryFn: async () => (await api.get<{ data: { pergunta: string; resposta: string }[] }>("suporte/faqs", { publico })).data,
    staleTime: 60 * 60_000,
  });
}

export function useMeusTickets() {
  return useQuery({ queryKey: ["suporte", "meus"], queryFn: () => api.get<Paginated<Ticket>>("suporte/tickets", { per_page: 50 }) });
}

export function useMeuTicket(id: string | null) {
  return useQuery({
    queryKey: ["suporte", "ticket", id],
    queryFn: async () => (await api.get<{ data: TicketDetalhe }>(`suporte/tickets/${id}`)).data,
    enabled: !!id,
  });
}

export function useAbrirTicket() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: { assunto: string; categoria: CategoriaTicket; mensagem: string }) => (await api.post<{ data: TicketDetalhe }>("suporte/tickets", input)).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["suporte"] }),
  });
}

export function useResponderTicket() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, mensagem }: { id: string; mensagem: string }) => (await api.post<{ data: TicketDetalhe }>(`suporte/tickets/${id}/mensagens`, { mensagem })).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["suporte"] }),
  });
}

// ---------- Equipa SobaCare ----------

export function useTicketsAdmin(filtro: { estado?: EstadoTicket; pesquisa?: string; page?: number }) {
  return useQuery({ queryKey: ["admin", "tickets", filtro], queryFn: () => api.get<Paginated<Ticket>>("admin/tickets", { ...filtro }), placeholderData: keepPreviousData });
}

export function useContagensTickets() {
  return useQuery({ queryKey: ["admin", "tickets", "contagens"], queryFn: async () => (await api.get<{ data: Record<string, number> }>("admin/tickets/contagens")).data });
}

export function useTicketAdmin(id: string | null) {
  return useQuery({ queryKey: ["admin", "tickets", "um", id], queryFn: async () => (await api.get<{ data: TicketDetalhe }>(`admin/tickets/${id}`)).data, enabled: !!id });
}

export function useResponderComoSuporte() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, mensagem, estado }: { id: string; mensagem?: string; estado?: EstadoTicket }) =>
      (mensagem
        ? await api.post<{ data: TicketDetalhe }>(`admin/tickets/${id}/mensagens`, { mensagem, estado })
        : await api.patch<{ data: TicketDetalhe }>(`admin/tickets/${id}/estado`, { estado })
      ).data,
    onSuccess: () => qc.invalidateQueries({ queryKey: ["admin", "tickets"] }),
  });
}
