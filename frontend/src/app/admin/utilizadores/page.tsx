import type { Metadata } from "next";
import { AdminUtilizadoresPage } from "@/modules/identidade/pages/admin-utilizadores-page";

export const metadata: Metadata = { title: "Utilizadores" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminUtilizadoresPage />;
}
