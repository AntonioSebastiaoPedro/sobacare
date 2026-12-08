import type { Metadata } from "next";
import { AdminShell } from "@/shared/layout/portals/admin-shell";

// Dados de saúde: as áreas privadas nunca entram nos motores de busca.
export const metadata: Metadata = { robots: { index: false, follow: false } };

export default function Layout({ children }: LayoutProps<"/admin">) {
  return <AdminShell>{children}</AdminShell>;
}
