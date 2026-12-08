import type { Metadata } from "next";
import { InstituicaoShell } from "@/shared/layout/portals/instituicao-shell";

// Dados de saúde: as áreas privadas nunca entram nos motores de busca.
export const metadata: Metadata = { robots: { index: false, follow: false } };

export default function Layout({ children }: LayoutProps<"/instituicao">) {
  return <InstituicaoShell>{children}</InstituicaoShell>;
}
