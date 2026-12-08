import type { Metadata } from "next";
import { EscalaMedicoPage } from "@/modules/agenda/pages/escala-medico-page";

export const metadata: Metadata = { title: "Médico" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <EscalaMedicoPage />;
}
