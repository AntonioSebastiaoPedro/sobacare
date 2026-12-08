import type { Metadata } from "next";
import { AdminInstituicoesPage } from "@/modules/instituicoes/pages/admin-instituicoes-page";

export const metadata: Metadata = { title: "Hospitais & Redes" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminInstituicoesPage />;
}
