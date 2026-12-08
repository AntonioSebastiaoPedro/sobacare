export type EstadoMarcacao = "pendente" | "confirmada" | "cancelada" | "concluida" | "faltou";
export type Modalidade = "presencial" | "teleconsulta";

export interface Marcacao {
  id: string;
  codigo: string;
  estado: EstadoMarcacao;
  canal: "portal_utente" | "recepcao";
  modalidade: Modalidade;
  inicio: string;
  fim: string;
  observacoes: string | null;
  motivo_cancelamento: string | null;
  cancelada_por: "utente" | "instituicao" | null;
  reagendada_de_id: string | null;
  instituicao: { id: string; nome: string };
  unidade: { id: string; nome: string | null; endereco: string | null } | null;
  medico: { id: string; nome: string };
  especialidade: { id: string; nome: string; gabinete: string | null };
  paciente: { id: string; nome: string; processo: string | null; telefone: string | null };
  criada_em: string;
  /** Pendente: até quando a instituição pode confirmar (depois fica confirmada sozinha). */
  confirmar_ate: string | null;
}

/** Aviso de tempo real (Reverb) enviado pelo backend. */
export interface AvisoMarcacao {
  accao: "criada" | "confirmada" | "cancelada" | "reagendada" | "fechada";
  id: string;
  codigo: string;
  estado: EstadoMarcacao;
  inicio: string;
  medico: string;
  paciente: string;
}

export const ESTADOS_MARCACAO: Record<EstadoMarcacao, { label: string; tom: "success" | "warning" | "danger" | "neutral" | "info" }> = {
  pendente: { label: "Pendente", tom: "warning" },
  confirmada: { label: "Confirmada", tom: "success" },
  cancelada: { label: "Cancelada", tom: "danger" },
  concluida: { label: "Concluída", tom: "info" },
  faltou: { label: "Faltou", tom: "neutral" },
};

export const MODALIDADES_CONSULTA: Record<Modalidade, string> = {
  presencial: "Presencial",
  teleconsulta: "Teleconsulta",
};

/** Inscrição na lista de espera de um médico (aviso quando vaga um horário). */
export interface EntradaEspera {
  id: string;
  paciente: { id: string; nome: string };
  medico: { id: string; nome: string };
  especialidade: { id: string; nome: string };
  instituicao: { nome: string };
  modalidade: Modalidade;
  de: string;
  ate: string;
  ultimo_aviso_em: string | null;
}
