import { z } from "zod";

const telefoneAO = /^\+?244\s?9\d{2}\s?\d{3}\s?\d{3}$/;
const senha = z
  .string()
  .min(8, "Mínimo de 8 caracteres.")
  .regex(/[A-Za-z]/, "Inclua pelo menos uma letra.")
  .regex(/\d/, "Inclua pelo menos um algarismo.");

export const entrarSchema = z.object({
  email: z.email("Indique um e-mail válido."),
  password: z.string().min(1, "Indique a palavra-passe."),
  lembrar: z.boolean().optional(),
});
export type EntrarInput = z.infer<typeof entrarSchema>;

export const registoSchema = z
  .object({
    nome: z.string().trim().min(3, "Indique o nome completo."),
    email: z.email("Indique um e-mail válido."),
    telefone: z.string().regex(telefoneAO, "Indique um telemóvel angolano (ex.: +244 923 000 000)."),
    bi: z.string().optional(),
    data_nascimento: z.string().optional(),
    sexo: z.enum(["M", "F"]).optional(),
    password: senha,
    password_confirmation: z.string(),
    aceita_termos: z.literal(true, { error: "Tem de aceitar os termos e a política de privacidade." }),
  })
  .refine((d) => d.password === d.password_confirmation, {
    path: ["password_confirmation"],
    message: "As palavras-passe não coincidem.",
  });
export type RegistoInput = z.infer<typeof registoSchema>;

export const recuperarSchema = z.object({ email: z.email("Indique um e-mail válido.") });
export type RecuperarInput = z.infer<typeof recuperarSchema>;

export const redefinirSchema = z
  .object({
    email: z.email(),
    token: z.string().min(1),
    password: senha,
    password_confirmation: z.string(),
  })
  .refine((d) => d.password === d.password_confirmation, {
    path: ["password_confirmation"],
    message: "As palavras-passe não coincidem.",
  });
export type RedefinirInput = z.infer<typeof redefinirSchema>;
