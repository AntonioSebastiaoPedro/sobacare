import type { Metadata } from "next";
import { DefinicoesUtentePage } from "@/modules/identidade/pages/definicoes-utente-page";

export const metadata: Metadata = { title: "Definições" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <DefinicoesUtentePage />;
}
