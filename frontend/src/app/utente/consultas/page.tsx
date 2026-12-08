import type { Metadata } from "next";
import { MinhasConsultasPage } from "@/modules/marcacoes/pages/minhas-consultas-page";

export const metadata: Metadata = { title: "As minhas consultas" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <MinhasConsultasPage />;
}
