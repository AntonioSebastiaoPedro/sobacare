import type { Metadata } from "next";
import { Suspense } from "react";
import { UtenteShell } from "@/shared/layout/portals/utente-shell";

// Dados de saúde: as áreas privadas nunca entram nos motores de busca.
export const metadata: Metadata = { robots: { index: false, follow: false } };

export default function Layout({ children }: LayoutProps<"/utente">) {
  // O caminho (usePathname) das rotas catch-all só é conhecido no pedido: precisa de uma fronteira Suspense.
  return (
    <Suspense>
      <UtenteShell>{children}</UtenteShell>
    </Suspense>
  );
}
