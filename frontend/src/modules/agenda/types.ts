export type ModalidadeHorario = "presencial" | "teleconsulta" | "ambas";

export interface Horario {
  id: string;
  medico_id: string;
  unidade_id: string | null;
  dia_semana: number;
  hora_inicio: string;
  hora_fim: string;
  duracao_slot_min: number;
  modalidade: ModalidadeHorario;
  valido_de: string | null;
  valido_ate: string | null;
  activo: boolean;
}

export interface Bloqueio {
  id: string;
  medico_id: string;
  inicio: string;
  fim: string;
  motivo: string | null;
}

export interface Vaga {
  inicio: string;
  fim: string;
  unidade_id: string | null;
  modalidades: ("presencial" | "teleconsulta")[];
}

export const DIAS_SEMANA: Record<number, string> = {
  1: "Segunda",
  2: "Terça",
  3: "Quarta",
  4: "Quinta",
  5: "Sexta",
  6: "Sábado",
  7: "Domingo",
};

export const MODALIDADES: Record<ModalidadeHorario, string> = {
  presencial: "Presencial",
  teleconsulta: "Teleconsulta",
  ambas: "Presencial e teleconsulta",
};

/** Dia da semana ISO (1 = segunda) de uma data. */
export function diaIso(data: Date) {
  return ((data.getDay() + 6) % 7) + 1;
}

/** Dia fora do normal no calendário da instituição (feriado nacional ou excepção). */
export interface DiaCalendario {
  dia: string;
  /** Nome do feriado nacional, se for um. */
  feriado: string | null;
  /** fecha = a instituição fecha num dia útil; abre = abre num feriado. */
  excepcao: "fecha" | "abre" | null;
  motivo: string | null;
  /** Sem vagas neste dia. */
  fechado: boolean;
}
