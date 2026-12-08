import type { Metadata } from "next";
import { AdminEspecialidadesPage } from "@/modules/corpo-clinico/pages/admin-especialidades-page";

export const metadata: Metadata = { title: "Catálogo de especialidades" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminEspecialidadesPage />;
}
