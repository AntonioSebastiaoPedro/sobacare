export type Papel = "utente" | "staff" | "super_admin";

export interface User {
  id: string;
  nome: string;
  email: string;
  telefone: string | null;
  papel: Papel;
  activo: boolean;
  idioma: string;
  preferencias_notificacao: Partial<Record<"whatsapp" | "sms" | "email", boolean>>;
  consentimento_em: string | null;
  ultimo_acesso_em: string | null;
  criado_em: string | null;
}
