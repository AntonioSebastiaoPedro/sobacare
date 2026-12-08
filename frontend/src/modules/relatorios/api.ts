import { useQuery } from "@tanstack/react-query";
import { api } from "@/shared/api/client";

export interface DashboardGlobal {
  cartoes: {
    instituicoes_activas: number;
    instituicoes_pendentes: number;
    instituicoes_novas_30d: number;
    utentes: number;
    utentes_novos_30d: number;
    medicos_activos: number;
    especialidades: number;
    consultas_30d: number;
    consultas_30d_anteriores: number;
  };
  kpis: { taxa_cancelamento: number; horas_ate_confirmacao: number | null; teleconsultas: number; pelo_portal: number };
  consultas_por_dia: { dia: string; total: number }[];
  activas_por_plano: Record<string, number>;
  activas_por_modo: Record<string, number>;
  top_instituicoes: { id: string; nome: string; provincia: string | null; plano: string | null; modo: string | null; consultas: number }[];
  alertas: { tipo: "ok" | "aviso" | "critico"; titulo: string; texto: string }[];
}

export interface RelatorioInstituicao {
  periodo: { de: string; ate: string };
  total: number;
  por_estado: Record<string, number>;
  por_canal: Record<string, number>;
  por_modalidade: Record<string, number>;
  por_dia: Record<string, number>;
  por_especialidade: { nome: string; total: number }[];
  por_medico: { nome: string; total: number }[];
  taxa_cancelamento: number;
  horas_ate_confirmacao: number | null;
  exportacao_disponivel: boolean;
}

export function useDashboardGlobal() {
  return useQuery({ queryKey: ["admin", "dashboard"], queryFn: async () => (await api.get<{ data: DashboardGlobal }>("admin/dashboard")).data, refetchInterval: 60_000 });
}

export function useRelatorioInstituicao(de: string, ate: string) {
  return useQuery({
    queryKey: ["instituicao", "relatorios", de, ate],
    queryFn: async () => (await api.get<{ data: RelatorioInstituicao }>("instituicao/relatorios/resumo", { de, ate })).data,
  });
}
