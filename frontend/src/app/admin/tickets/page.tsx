import type { Metadata } from "next";
import { AdminTicketsPage } from "@/modules/suporte/pages/admin-tickets-page";

export const metadata: Metadata = { title: "Tickets Suporte" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminTicketsPage />;
}
