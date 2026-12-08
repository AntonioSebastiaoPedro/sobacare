import type { Metadata } from "next";
import { Suspense } from "react";
import { MedicoPublicoPage } from "@/modules/pesquisa/pages/medico-publico-page";
import { PublicHeader } from "@/shared/layout/public-header";

export const metadata: Metadata = { title: "Médico" };

export default function Page() {
  return (
    <div className="min-h-screen bg-background">
      <PublicHeader />
      <Suspense>
        <MedicoPublicoPage />
      </Suspense>
    </div>
  );
}
