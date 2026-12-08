"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useForm, useWatch } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { Button } from "@/shared/ui/button";
import { Checkbox } from "@/shared/ui/checkbox";
import { Input } from "@/shared/ui/input";
import { useRegisto } from "../api";
import { registoSchema, type RegistoInput } from "../schemas";

export function RegistoForm() {
  const router = useRouter();
  const next = useSearchParams().get("next");
  const registo = useRegisto();
  const form = useForm<RegistoInput>({
    resolver: zodResolver(registoSchema),
    defaultValues: { nome: "", email: "", telefone: "", bi: "", password: "", password_confirmation: "" },
  });
  const { errors } = form.formState;
  const aceita_termos = useWatch({ control: form.control, name: "aceita_termos" });

  const onSubmit = form.handleSubmit((values) =>
    registo.mutate(values, {
      // Quem veio do "Marcar" da pesquisa pública volta ao assistente já preenchido.
      onSuccess: () => router.replace(next?.startsWith("/utente/") ? next : "/utente/dashboard"),
      onError: (error) => applyApiErrors(error, form.setError),
    }),
  );

  return (
    <form onSubmit={onSubmit} className="space-y-4" noValidate>
      <Field label="Nome completo" htmlFor="nome" error={errors.nome?.message}>
        <Input id="nome" autoComplete="name" {...form.register("nome")} />
      </Field>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="E-mail" htmlFor="email" error={errors.email?.message}>
          <Input id="email" type="email" autoComplete="email" {...form.register("email")} />
        </Field>
        <Field label="Telemóvel" htmlFor="telefone" error={errors.telefone?.message}>
          <Input id="telefone" type="tel" placeholder="+244 923 000 000" autoComplete="tel" {...form.register("telefone")} />
        </Field>
      </div>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="N.º do B.I. (opcional)" htmlFor="bi" error={errors.bi?.message}>
          <Input id="bi" placeholder="0029314LA032" {...form.register("bi")} />
        </Field>
        <Field label="Data de nascimento (opcional)" htmlFor="data_nascimento" error={errors.data_nascimento?.message}>
          <Input id="data_nascimento" type="date" {...form.register("data_nascimento")} />
        </Field>
      </div>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="Palavra-passe" htmlFor="password" error={errors.password?.message}>
          <Input id="password" type="password" autoComplete="new-password" {...form.register("password")} />
        </Field>
        <Field label="Confirmar palavra-passe" htmlFor="password_confirmation" error={errors.password_confirmation?.message}>
          <Input id="password_confirmation" type="password" autoComplete="new-password" {...form.register("password_confirmation")} />
        </Field>
      </div>
      <div className="space-y-1">
        <label className="flex items-start gap-2 text-sm">
          <Checkbox
            className="mt-0.5"
            checked={aceita_termos === true}
            onCheckedChange={(v) => form.setValue("aceita_termos", (v === true) as true, { shouldValidate: true })}
          />
          <span>
            Aceito os <Link href="/termos" className="text-primary underline">termos de uso</Link> e a{" "}
            <Link href="/privacidade" className="text-primary underline">política de privacidade</Link>, incluindo o tratamento dos meus dados de
            saúde para a marcação de consultas.
          </span>
        </label>
        {errors.aceita_termos ? <p className="text-xs text-destructive">{errors.aceita_termos.message}</p> : null}
      </div>
      <Button type="submit" className="w-full" disabled={registo.isPending}>
        {registo.isPending ? "A criar conta…" : "Criar conta"}
      </Button>
    </form>
  );
}
