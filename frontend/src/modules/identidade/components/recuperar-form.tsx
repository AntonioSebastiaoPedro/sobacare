"use client";

import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { Alert, AlertDescription } from "@/shared/ui/alert";
import { Button } from "@/shared/ui/button";
import { Input } from "@/shared/ui/input";
import { useRecuperarSenha } from "../api";
import { recuperarSchema, type RecuperarInput } from "../schemas";

export function RecuperarForm() {
  const recuperar = useRecuperarSenha();
  const form = useForm<RecuperarInput>({ resolver: zodResolver(recuperarSchema), defaultValues: { email: "" } });

  if (recuperar.isSuccess) {
    return (
      <Alert>
        <AlertDescription>{recuperar.data.message}</AlertDescription>
      </Alert>
    );
  }

  return (
    <form
      onSubmit={form.handleSubmit((v) => recuperar.mutate(v, { onError: (e) => applyApiErrors(e, form.setError) }))}
      className="space-y-4"
      noValidate
    >
      <Field label="E-mail da conta" htmlFor="email" error={form.formState.errors.email?.message}>
        <Input id="email" type="email" autoComplete="email" {...form.register("email")} />
      </Field>
      <Button type="submit" className="w-full" disabled={recuperar.isPending}>
        Enviar link
      </Button>
    </form>
  );
}
