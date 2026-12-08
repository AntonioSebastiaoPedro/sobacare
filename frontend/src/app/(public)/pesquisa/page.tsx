import type { Metadata } from "next";
import { Suspense } from "react";
import { PesquisaPage } from "@/modules/pesquisa/pages/pesquisa-page";
import { PublicHeader } from "@/shared/layout/public-header";

export const metadata: Metadata = { title: "Encontrar médicos" };

export default function Page() {
  return (
    <div className="min-h-screen bg-background">
      <PublicHeader />
      <Suspense>
        <PesquisaPage />
      </Suspense>
    </div>
  );
}
