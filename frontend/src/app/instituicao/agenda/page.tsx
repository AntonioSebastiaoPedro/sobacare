import type { Metadata } from "next";
import { AgendaPage } from "@/modules/agenda/pages/agenda-page";

export const metadata: Metadata = { title: "Agenda e Calendário" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AgendaPage />;
}
