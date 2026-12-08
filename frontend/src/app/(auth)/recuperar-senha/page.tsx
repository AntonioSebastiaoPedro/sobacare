import type { Metadata } from "next";
import Link from "next/link";
import { RecuperarForm } from "@/modules/identidade/components/recuperar-form";

export const metadata: Metadata = { title: "Recuperar palavra-passe" };

export default function RecuperarPage() {
  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-2xl font-bold">Recuperar palavra-passe</h1>
        <p className="text-sm text-muted-foreground">Enviamos um link para definir uma nova palavra-passe.</p>
      </div>
      <RecuperarForm />
      <Link href="/entrar" className="block text-center text-sm font-medium text-primary hover:underline">
        Voltar a entrar
      </Link>
    </div>
  );
}
