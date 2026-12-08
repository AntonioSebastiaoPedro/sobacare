import type { Metadata } from "next";
import { AdminAuditoriaPage } from "@/modules/auditoria/pages/admin-auditoria-page";

export const metadata: Metadata = { title: "Logs & Auditoria" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminAuditoriaPage />;
}
