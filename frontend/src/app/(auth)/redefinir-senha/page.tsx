import type { Metadata } from "next";
import { Suspense } from "react";
import { RedefinirForm } from "@/modules/identidade/components/redefinir-form";

export const metadata: Metadata = { title: "Nova palavra-passe" };

export default function RedefinirPage() {
  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-2xl font-bold">Definir nova palavra-passe</h1>
      </div>
      <Suspense>
        <RedefinirForm />
      </Suspense>
    </div>
  );
}
