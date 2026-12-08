"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { CheckCircle2 } from "lucide-react";
import Link from "next/link";
import { useForm, useWatch, type UseFormReturn } from "react-hook-form";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { Logo } from "@/shared/components/logo";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { Checkbox } from "@/shared/ui/checkbox";
import { Input } from "@/shared/ui/input";
import { useAdesao } from "../api";
import { InstituicaoFields, instituicaoDefaults } from "../components/instituicao-fields";
import { adesaoSchema, type AdesaoInput, type InstituicaoInput } from "../schemas";

export function AdesaoPage() {
  const adesao = useAdesao();
  const form = useForm<AdesaoInput>({
    resolver: zodResolver(adesaoSchema),
    defaultValues: { ...instituicaoDefaults, plano: "start", password: "", password_confirmation: "" },
  });
  const { errors } = form.formState;
  const aceita = useWatch({ control: form.control, name: "aceita_termos" });

  const onSubmit = form.handleSubmit((v) => adesao.mutate(v, { onError: (e) => applyApiErrors(e, form.setError) }));

  return (
    <div className="min-h-screen bg-background">
      <header className="border-b bg-card">
        <div className="mx-auto flex h-16 max-w-4xl items-center px-4">
          <Link href="/">
            <Logo />
          </Link>
        </div>
      </header>
      <main className="mx-auto max-w-4xl px-4 py-10">
        {adesao.isSuccess ? (
          <Card>
            <CardContent className="flex flex-col items-center gap-3 py-16 text-center">
              <CheckCircle2 className="size-12 text-success" />
              <h1 className="text-2xl font-bold">Pedido de adesão recebido</h1>
              <p className="max-w-lg text-muted-foreground">{adesao.data.message}</p>
              <Button asChild className="mt-2">
                <Link href="/entrar">Ir para a entrada</Link>
              </Button>
            </CardContent>
          </Card>
        ) : (
          <>
            <div className="mb-8 space-y-2">
              <p className="text-sm font-semibold uppercase tracking-wider text-primary">Programa de parceiros pioneiros</p>
              <h1 className="text-3xl font-bold">Adesão de instituição de saúde</h1>
              <p className="text-muted-foreground">
                Consultórios, clínicas, centros médicos e hospitais. Depois da aprovação, o responsável entra no portal da instituição com o e-mail e a
                palavra-passe definidos aqui.
              </p>
            </div>
            <Card>
              <CardContent className="p-6">
                <form onSubmit={onSubmit} className="space-y-6" noValidate>
                  <InstituicaoFields form={form as unknown as UseFormReturn<InstituicaoInput>} planos={["start", "essential"]} />
                  <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Palavra-passe do responsável" htmlFor="a-pass" error={errors.password?.message}>
                      <Input id="a-pass" type="password" autoComplete="new-password" {...form.register("password")} />
                    </Field>
                    <Field label="Confirmar palavra-passe" htmlFor="a-pass2" error={errors.password_confirmation?.message}>
                      <Input id="a-pass2" type="password" autoComplete="new-password" {...form.register("password_confirmation")} />
                    </Field>
                  </div>
                  <div>
                    <label className="flex items-start gap-2 text-sm">
                      <Checkbox
                        className="mt-0.5"
                        checked={aceita === true}
                        onCheckedChange={(v) => form.setValue("aceita_termos", (v === true) as true, { shouldValidate: true })}
                      />
                      Aceito os termos de parceria e a política de privacidade. A SobaCare actua como subcontratante dos dados dos utentes (Lei n.º
                      22/11).
                    </label>
                    {errors.aceita_termos ? <p className="mt-1 text-xs text-destructive">{errors.aceita_termos.message}</p> : null}
                  </div>
                  <Button type="submit" size="lg" disabled={adesao.isPending}>
                    {adesao.isPending ? "A enviar…" : "Enviar pedido de adesão"}
                  </Button>
                </form>
              </CardContent>
            </Card>
          </>
        )}
      </main>
    </div>
  );
}
