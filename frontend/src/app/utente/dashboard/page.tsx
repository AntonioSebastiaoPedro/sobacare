import type { Metadata } from "next";
import { UtenteDashboardPage } from "@/modules/marcacoes/pages/utente-dashboard-page";

export const metadata: Metadata = { title: "Dashboard" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <UtenteDashboardPage />;
}
