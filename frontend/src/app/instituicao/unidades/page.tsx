import type { Metadata } from "next";
import { UnidadesPage } from "@/modules/instituicoes/pages/unidades-page";

export const metadata: Metadata = { title: "Unidades e Sedes" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <UnidadesPage />;
}
