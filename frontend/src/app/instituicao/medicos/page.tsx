import type { Metadata } from "next";
import { MedicosPage } from "@/modules/corpo-clinico/pages/medicos-page";

export const metadata: Metadata = { title: "Médicos e Escalas" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <MedicosPage />;
}
