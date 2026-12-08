import { z } from "zod";

const telefone = z
  .string()
  .regex(/^\+?244\s?\d{3}\s?\d{3}\s?\d{3}$/, "Indique um número angolano (ex.: +244 923 000 000).");
const opcional = z.string().optional().or(z.literal(""));

export const instituicaoSchema = z.object({
  nome: z.string().trim().min(3, "Indique o nome da instituição."),
  tipo: z.enum(["consultorio", "clinica", "centro_medico", "hospital"]),
  nif: opcional,
  email: z.email("Indique um e-mail válido."),
  telefone,
  provincia: z.string().min(1, "Escolha a província."),
  municipio: z.string().trim().min(2, "Indique o município."),
  endereco: z.string().trim().min(5, "Indique o endereço."),
  descricao: opcional,
  plano: z.enum(["start", "essential", "professional", "enterprise"]),
  modo_conectividade: z.enum(["standalone", "api", "hibrido"]),
  responsavel_nome: z.string().trim().min(3, "Indique o nome do responsável."),
  responsavel_email: z.email("Indique um e-mail válido."),
  responsavel_telefone: z.union([telefone, z.literal("")]).optional(),
});
export type InstituicaoInput = z.infer<typeof instituicaoSchema>;

export const adesaoSchema = instituicaoSchema
  .extend({
    plano: z.enum(["start", "essential"]),
    password: z.string().min(8, "Mínimo de 8 caracteres.").regex(/[A-Za-z]/, "Inclua uma letra.").regex(/\d/, "Inclua um algarismo."),
    password_confirmation: z.string(),
    aceita_termos: z.literal(true, { error: "Tem de aceitar os termos de parceria." }),
  })
  .refine((d) => d.password === d.password_confirmation, { path: ["password_confirmation"], message: "As palavras-passe não coincidem." });
export type AdesaoInput = z.infer<typeof adesaoSchema>;

export const perfilSchema = z.object({
  nome: z.string().trim().min(3, "Indique o nome."),
  nif: opcional,
  email: z.union([z.email("E-mail inválido."), z.literal("")]).optional(),
  telefone: z.union([telefone, z.literal("")]).optional(),
  provincia: z.string().min(1),
  municipio: opcional,
  endereco: opcional,
  descricao: opcional,
});
export type PerfilInput = z.infer<typeof perfilSchema>;

export const unidadeSchema = z.object({
  nome: z.string().trim().min(2, "Indique o nome."),
  provincia: z.string().min(1, "Escolha a província."),
  municipio: opcional,
  endereco: opcional,
  telefone: z.union([telefone, z.literal("")]).optional(),
  principal: z.boolean(),
  activa: z.boolean(),
});
export type UnidadeInput = z.infer<typeof unidadeSchema>;

export const departamentoSchema = z.object({
  nome: z.string().trim().min(2, "Indique o nome."),
  unidade_id: opcional,
  categoria: opcional,
  responsavel: opcional,
  descricao: opcional,
  activo: z.boolean(),
});
export type DepartamentoInput = z.infer<typeof departamentoSchema>;

export const membroSchema = z.object({
  nome: z.string().trim().min(3, "Indique o nome."),
  email: z.email("Indique um e-mail válido."),
  telefone: z.union([telefone, z.literal("")]).optional(),
  papel: z.enum(["admin_instituicao", "recepcionista", "medico"]),
  unidade_id: opcional,
});
export type MembroInput = z.infer<typeof membroSchema>;

/** "" → null para a API (campos opcionais dos formulários). */
export function semVazios<T extends Record<string, unknown>>(dados: T): T {
  return Object.fromEntries(Object.entries(dados).map(([k, v]) => [k, v === "" ? null : v])) as T;
}
