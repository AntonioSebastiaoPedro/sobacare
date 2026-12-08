import type { Metadata } from "next";
import { AdminPlanosPage } from "@/modules/relatorios/pages/admin-planos-page";

export const metadata: Metadata = { title: "Planos SaaS" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminPlanosPage />;
}
