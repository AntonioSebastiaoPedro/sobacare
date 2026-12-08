export interface Especialidade {
  id: string;
  nome: string;
  codigo: string;
  descricao: string | null;
  activa: boolean;
}

/** Especialidade tal como a instituição a oferece. */
export interface Oferta {
  id: string;
  especialidade: Especialidade;
  gabinete: string | null;
  duracao_consulta_min: number;
  preco: string | null;
  activa: boolean;
  medicos_activos: number;
}

export type Vinculo = "efectivo" | "prestador";

export interface Medico {
  id: string;
  nome: string;
  numero_ordem: string | null;
  vinculo: Vinculo;
  vinculo_label: string;
  email: string | null;
  telefone: string | null;
  unidade_id: string | null;
  apresentacao: string | null;
  aceita_teleconsulta: boolean;
  activo: boolean;
  tem_acesso: boolean;
  especialidades: Especialidade[];
}

/** Médico visto de fora da instituição (pesquisa pública e admin). */
export interface MedicoPublico {
  id: string;
  nome: string;
  numero_ordem: string | null;
  apresentacao: string | null;
  aceita_teleconsulta: boolean;
  activo: boolean;
  especialidades: Especialidade[];
  instituicao: { id: string; nome: string; slug: string; provincia: string; municipio: string | null } | null;
  unidade: { id: string; nome: string; endereco: string | null; municipio: string | null } | null;
}

export const DURACOES = [10, 15, 20, 30, 40, 45, 60, 90] as const;

export function formatarKz(valor: string | number | null | undefined) {
  if (valor === null || valor === undefined || valor === "") return "—";
  return `${new Intl.NumberFormat("pt-AO", { maximumFractionDigits: 0 }).format(Number(valor))} Kz`;
}
