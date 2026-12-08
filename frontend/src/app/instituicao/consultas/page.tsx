import type { Metadata } from "next";
import { ConsultasDiaPage } from "@/modules/marcacoes/pages/consultas-dia-page";

export const metadata: Metadata = { title: "Consultas Médicas" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <ConsultasDiaPage />;
}
