import type { Metadata } from "next";
import { PainelInstituicaoPage } from "@/modules/marcacoes/pages/painel-instituicao-page";

export const metadata: Metadata = { title: "Painel de Controlo" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <PainelInstituicaoPage />;
}
