import type { Metadata } from "next";
import { AdminMedicosPage } from "@/modules/corpo-clinico/pages/admin-medicos-page";

export const metadata: Metadata = { title: "Médicos Globais" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminMedicosPage />;
}
