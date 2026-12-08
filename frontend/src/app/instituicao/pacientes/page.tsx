import type { Metadata } from "next";
import { RegistoCentralPage } from "@/modules/pacientes/pages/registo-central-page";

export const metadata: Metadata = { title: "Pacientes" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <RegistoCentralPage />;
}
