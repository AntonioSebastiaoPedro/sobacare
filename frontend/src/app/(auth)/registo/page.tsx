import type { Metadata } from "next";
import Link from "next/link";
import { Suspense } from "react";
import { RegistoForm } from "@/modules/identidade/components/registo-form";

export const metadata: Metadata = { title: "Criar conta" };

export default function RegistoPage() {
  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-2xl font-bold">Criar conta de utente</h1>
        <p className="text-sm text-muted-foreground">Gratuito. Marque consultas para si e para a sua família.</p>
      </div>
      <Suspense>
        <RegistoForm />
      </Suspense>
      <p className="text-center text-sm text-muted-foreground">
        Já tem conta?{" "}
        <Link href="/entrar" className="font-medium text-primary hover:underline">
          Entrar
        </Link>
      </p>
    </div>
  );
}
