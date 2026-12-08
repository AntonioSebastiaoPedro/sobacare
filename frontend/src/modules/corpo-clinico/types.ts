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
  /** A conta com sessão é a deste médico. */
  sou_eu: boolean;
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
  /** Com o preço (Kz) e a duração que a instituição definiu para a especialidade. */
  especialidades: (Especialidade & { preco: string | null; duracao_consulta_min: number | null })[];
  instituicao: { id: string; nome: string; slug: string; provincia: string; municipio: string | null } | null;
  unidade: { id: string; nome: string; endereco: string | null; municipio: string | null } | null;
}

export const DURACOES = [10, 15, 20, 30, 40, 45, 60, 90] as const;

export function formatarKz(valor: string | number | null | undefined) {
  if (valor === null || valor === undefined || valor === "") return "—";
  return `${new Intl.NumberFormat("pt-AO", { maximumFractionDigits: 0 }).format(Number(valor))} Kz`;
}

/**
 * Preço da consulta para o utente: o da especialidade escolhida ou, sem escolha, o mais baixo ("desde").
 * null quando a instituição não o indicou.
 */
export function precoConsulta(medico: MedicoPublico, especialidadeId?: string | null): string | null {
  if (especialidadeId) {
    const preco = medico.especialidades.find((e) => e.id === especialidadeId)?.preco;
    return preco ? formatarKz(preco) : null;
  }
  const precos = medico.especialidades.map((e) => e.preco).filter((p): p is string => !!p).map(Number);
  if (precos.length === 0) return null;
  const minimo = Math.min(...precos);
  return precos.length > 1 && precos.some((p) => p !== minimo) ? `desde ${formatarKz(minimo)}` : formatarKz(minimo);
}
