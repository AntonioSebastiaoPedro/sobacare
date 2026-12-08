import type { Metadata } from "next";
import { SuportePage } from "@/modules/suporte/pages/suporte-page";

export const metadata: Metadata = { title: "Suporte" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <SuportePage publico="instituicao" />;
}
