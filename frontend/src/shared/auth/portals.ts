import type { Papel } from "@/modules/identidade/types";

export type Portal = "utente" | "instituicao" | "admin";

/** Portal de entrada de cada papel global. */
export const portalDoPapel: Record<Papel, Portal> = {
  utente: "utente",
  staff: "instituicao",
  super_admin: "admin",
};

export const inicioDoPortal: Record<Portal, string> = {
  utente: "/utente/dashboard",
  instituicao: "/instituicao/painel",
  admin: "/admin/dashboard",
};

export function inicioDoPapel(papel: Papel): string {
  return inicioDoPortal[portalDoPapel[papel]];
}
