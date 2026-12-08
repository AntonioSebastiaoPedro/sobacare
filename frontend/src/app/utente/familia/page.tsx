import type { Metadata } from "next";
import { FamiliaPage } from "@/modules/pacientes/pages/familia-page";

export const metadata: Metadata = { title: "Família" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <FamiliaPage />;
}
