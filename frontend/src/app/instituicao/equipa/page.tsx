import type { Metadata } from "next";
import { EquipaPage } from "@/modules/instituicoes/pages/equipa-page";

export const metadata: Metadata = { title: "Equipa" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <EquipaPage />;
}
