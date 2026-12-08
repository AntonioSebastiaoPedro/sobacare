import { z } from "zod";

const opcional = z.string().optional().or(z.literal(""));

export const ofertaSchema = z.object({
  especialidade_id: z.string().optional(),
  gabinete: opcional,
  duracao_consulta_min: z.number().int(),
  preco: opcional,
  activa: z.boolean(),
});
export type OfertaInput = z.infer<typeof ofertaSchema>;

export const medicoSchema = z.object({
  nome: z.string().trim().min(3, "Indique o nome."),
  numero_ordem: opcional,
  vinculo: z.enum(["efectivo", "prestador"]),
  email: z.union([z.email("E-mail inválido."), z.literal("")]).optional(),
  telefone: z.union([z.string().regex(/^\+?244\s?\d{3}\s?\d{3}\s?\d{3}$/, "Número angolano inválido."), z.literal("")]).optional(),
  unidade_id: opcional,
  apresentacao: opcional,
  aceita_teleconsulta: z.boolean(),
  activo: z.boolean(),
  especialidade_ids: z.array(z.string()).min(1, "Escolha pelo menos uma especialidade."),
});
export type MedicoInput = z.infer<typeof medicoSchema>;

export const especialidadeSchema = z.object({
  nome: z.string().trim().min(3, "Indique o nome."),
  codigo: z.string().trim().min(2, "Indique o código.").regex(/^[A-Za-z0-9-]+$/, "Só letras, algarismos e hífen."),
  descricao: opcional,
  activa: z.boolean(),
});
export type EspecialidadeInput = z.infer<typeof especialidadeSchema>;
