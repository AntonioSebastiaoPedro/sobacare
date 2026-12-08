"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useForm, useWatch } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { applyApiErrors } from "@/shared/api/forms";
import { inicioDoPapel, portalDoPapel } from "@/shared/auth/portals";
import { Field } from "@/shared/components/field";
import { Button } from "@/shared/ui/button";
import { Checkbox } from "@/shared/ui/checkbox";
import { Input } from "@/shared/ui/input";
import { useEntrar } from "../api";
import { entrarSchema, type EntrarInput } from "../schemas";

export function EntrarForm() {
  const router = useRouter();
  const next = useSearchParams().get("next");
  const entrar = useEntrar();
  const form = useForm<EntrarInput>({ resolver: zodResolver(entrarSchema), defaultValues: { email: "", password: "", lembrar: false } });
  const { errors } = form.formState;
  const lembrar = useWatch({ control: form.control, name: "lembrar" });

  const onSubmit = form.handleSubmit((values) =>
    entrar.mutate(values, {
      onSuccess: (user) => {
        // Só segue o "next" se for do portal deste utilizador (evita redireccionamentos abertos).
        const destino = next && next.startsWith(`/${portalDoPapel[user.papel]}/`) ? next : inicioDoPapel(user.papel);
        router.replace(destino);
      },
      onError: (error) => applyApiErrors(error, form.setError),
    }),
  );

  return (
    <form onSubmit={onSubmit} className="space-y-4" noValidate>
      <Field label="E-mail" htmlFor="email" error={errors.email?.message}>
        <Input id="email" type="email" autoComplete="email" {...form.register("email")} />
      </Field>
      <Field label="Palavra-passe" htmlFor="password" error={errors.password?.message}>
        <Input id="password" type="password" autoComplete="current-password" {...form.register("password")} />
      </Field>
      <div className="flex items-center justify-between text-sm">
        <label className="flex items-center gap-2">
          <Checkbox checked={lembrar} onCheckedChange={(v) => form.setValue("lembrar", v === true)} />
          Manter sessão iniciada
        </label>
        <Link href="/recuperar-senha" className="font-medium text-primary hover:underline">
          Esqueceu-se?
        </Link>
      </div>
      <Button type="submit" className="w-full" disabled={entrar.isPending}>
        {entrar.isPending ? "A entrar…" : "Entrar"}
      </Button>
    </form>
  );
}

/** "Criar conta" a partir da entrada mantém o destino (ex.: marcação iniciada na pesquisa pública). */
export function LinkRegisto() {
  const next = useSearchParams().get("next");
  return (
    <Link href={next ? `/registo?next=${encodeURIComponent(next)}` : "/registo"} className="font-medium text-primary hover:underline">
      Criar conta de utente
    </Link>
  );
}
