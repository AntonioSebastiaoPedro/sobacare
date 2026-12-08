import type { Metadata } from "next";
import { AdminDashboardPage } from "@/modules/relatorios/pages/admin-dashboard-page";

export const metadata: Metadata = { title: "Dashboard Global" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminDashboardPage />;
}
