import type { Metadata } from "next";
import { AdminRelatoriosPage } from "@/modules/relatorios/pages/admin-relatorios-page";

export const metadata: Metadata = { title: "Relatórios" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminRelatoriosPage />;
}
