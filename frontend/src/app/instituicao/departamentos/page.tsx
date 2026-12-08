import type { Metadata } from "next";
import { DepartamentosPage } from "@/modules/instituicoes/pages/departamentos-page";

export const metadata: Metadata = { title: "Departamentos" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <DepartamentosPage />;
}
