import type { Metadata } from "next";
import { RelatoriosInstituicaoPage } from "@/modules/relatorios/pages/relatorios-instituicao-page";

export const metadata: Metadata = { title: "Relatórios" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <RelatoriosInstituicaoPage />;
}
