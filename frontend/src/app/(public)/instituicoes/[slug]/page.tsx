import type { Metadata } from "next";
import { Suspense } from "react";
import { InstituicaoPublicaPage } from "@/modules/pesquisa/pages/instituicao-publica-page";
import { PublicHeader } from "@/shared/layout/public-header";

export const metadata: Metadata = { title: "Instituição" };

export default function Page() {
  return (
    <div className="min-h-screen bg-background">
      <PublicHeader />
      <Suspense>
        <InstituicaoPublicaPage />
      </Suspense>
    </div>
  );
}
