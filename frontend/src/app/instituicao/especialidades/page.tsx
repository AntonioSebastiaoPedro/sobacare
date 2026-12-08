import type { Metadata } from "next";
import { EspecialidadesPage } from "@/modules/corpo-clinico/pages/especialidades-page";

export const metadata: Metadata = { title: "Especialidades" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <EspecialidadesPage />;
}
