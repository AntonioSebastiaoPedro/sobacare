import type { Metadata } from "next";
import { HistoricoPage } from "@/modules/marcacoes/pages/historico-page";

export const metadata: Metadata = { title: "Histórico" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <HistoricoPage />;
}
