import type { Metadata } from "next";
import { DefinicoesPage } from "@/modules/instituicoes/pages/definicoes-page";

export const metadata: Metadata = { title: "Definições" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <DefinicoesPage />;
}
