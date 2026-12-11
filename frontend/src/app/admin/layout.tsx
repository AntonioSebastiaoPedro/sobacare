import type { Metadata } from "next";
import { Suspense } from "react";
import { AdminShell } from "@/shared/layout/portals/admin-shell";

// Dados de saúde: as áreas privadas nunca entram nos motores de busca.
export const metadata: Metadata = { robots: { index: false, follow: false } };

export default function Layout({ children }: LayoutProps<"/admin">) {
  // O caminho (usePathname) das rotas catch-all só é conhecido no pedido: precisa de uma fronteira Suspense.
  return (
    <Suspense>
      <AdminShell>{children}</AdminShell>
    </Suspense>
  );
}
