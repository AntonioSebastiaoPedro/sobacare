import type { Metadata } from "next";
import { AdminNovaInstituicaoPage } from "@/modules/instituicoes/pages/admin-nova-instituicao-page";

export const metadata: Metadata = { title: "Registar instituição" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminNovaInstituicaoPage />;
}
