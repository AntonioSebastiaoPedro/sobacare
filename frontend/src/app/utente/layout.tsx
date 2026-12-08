import type { Metadata } from "next";
import { UtenteShell } from "@/shared/layout/portals/utente-shell";

// Dados de saúde: as áreas privadas nunca entram nos motores de busca.
export const metadata: Metadata = { robots: { index: false, follow: false } };

export default function Layout({ children }: LayoutProps<"/utente">) {
  return <UtenteShell>{children}</UtenteShell>;
}
