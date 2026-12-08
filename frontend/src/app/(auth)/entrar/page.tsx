import type { Metadata } from "next";
import Link from "next/link";
import { Suspense } from "react";
import { EntrarForm, LinkRegisto } from "@/modules/identidade/components/entrar-form";

export const metadata: Metadata = { title: "Entrar" };

export default function EntrarPage() {
  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-2xl font-bold">Entrar na SobaCare</h1>
        <p className="text-sm text-muted-foreground">Utentes, equipas das instituições e administração.</p>
      </div>
      <Suspense>
        <EntrarForm />
      </Suspense>
      <p className="text-center text-sm text-muted-foreground">
        Ainda não tem conta?{" "}
        <Suspense fallback={<Link href="/registo" className="font-medium text-primary hover:underline">Criar conta de utente</Link>}>
          <LinkRegisto />
        </Suspense>
      </p>
    </div>
  );
}
