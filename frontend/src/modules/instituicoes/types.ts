export type EstadoInstituicao = "pendente" | "activa" | "suspensa" | "rejeitada";
export type Plano = "start" | "essential" | "professional" | "enterprise";
export type ModoConectividade = "standalone" | "api" | "hibrido";
export type TipoInstituicao = "consultorio" | "clinica" | "centro_medico" | "hospital";
export type PapelMembro = "admin_instituicao" | "recepcionista" | "medico";

export interface Instituicao {
  id: string;
  nome: string;
  slug: string;
  tipo: TipoInstituicao;
  tipo_label: string;
  nif: string | null;
  email: string | null;
  telefone: string | null;
  provincia: string;
  municipio: string | null;
  endereco: string | null;
  descricao: string | null;
  plano: Plano;
  modo_conectividade: ModoConectividade;
  modo_conectividade_label: string;
  estado: EstadoInstituicao;
  motivo_estado: string | null;
  aprovada_em: string | null;
  /** Marcações do portal ficam logo confirmadas. */
  confirmacao_automatica: boolean;
  /** Horas para confirmar uma marcação do portal antes de ficar confirmada sozinha. */
  prazo_confirmacao_horas: number;
  unidades_count?: number;
  criada_em: string | null;
}

export interface Unidade {
  id: string;
  nome: string;
  provincia: string;
  municipio: string | null;
  endereco: string | null;
  telefone: string | null;
  principal: boolean;
  activa: boolean;
}

export interface Departamento {
  id: string;
  nome: string;
  categoria: string | null;
  responsavel: string | null;
  descricao: string | null;
  activo: boolean;
  unidade: { id: string; nome: string } | null;
}

export interface Membro {
  id: string;
  user_id: string;
  nome: string | null;
  email: string | null;
  telefone: string | null;
  papel: PapelMembro;
  papel_label: string;
  activo: boolean;
  unidade: { id: string; nome: string } | null;
}

export interface Pertenca {
  papel: PapelMembro;
  papel_label: string;
  unidade: { id: string; nome: string } | null;
  instituicao: Pick<Instituicao, "id" | "nome" | "slug" | "estado" | "motivo_estado" | "plano" | "modo_conectividade">;
}

export const TIPOS: Record<TipoInstituicao, string> = {
  consultorio: "Consultório",
  clinica: "Clínica",
  centro_medico: "Centro médico",
  hospital: "Hospital",
};

export const PLANOS: Record<Plano, string> = {
  start: "START",
  essential: "ESSENTIAL",
  professional: "PROFESSIONAL",
  enterprise: "ENTERPRISE",
};

export const MODOS: Record<ModoConectividade, string> = {
  standalone: "Standalone",
  api: "Integração API",
  hibrido: "Modo híbrido",
};

export const PAPEIS: Record<PapelMembro, string> = {
  admin_instituicao: "Administrador",
  recepcionista: "Recepção",
  medico: "Médico",
};

export const ESTADOS: Record<EstadoInstituicao, { label: string; tom: "success" | "warning" | "danger" | "neutral" }> = {
  activa: { label: "Activa", tom: "success" },
  pendente: { label: "Pendente", tom: "warning" },
  suspensa: { label: "Suspensa", tom: "danger" },
  rejeitada: { label: "Rejeitada", tom: "neutral" },
};
