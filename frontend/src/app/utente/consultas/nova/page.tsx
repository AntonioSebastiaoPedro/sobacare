import type { Metadata } from "next";
import { Suspense } from "react";
import { NovaMarcacaoPage } from "@/modules/marcacoes/pages/nova-marcacao-page";

export const metadata: Metadata = { title: "Nova marcação" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return (
    <Suspense>
      <NovaMarcacaoPage />
    </Suspense>
  );
}
