"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { toast } from "sonner";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { Button } from "@/shared/ui/button";
import { Input } from "@/shared/ui/input";
import { useRedefinirSenha } from "../api";
import { redefinirSchema, type RedefinirInput } from "../schemas";

export function RedefinirForm() {
  const params = useSearchParams();
  const router = useRouter();
  const redefinir = useRedefinirSenha();
  const form = useForm<RedefinirInput>({
    resolver: zodResolver(redefinirSchema),
    defaultValues: { email: params.get("email") ?? "", token: params.get("token") ?? "", password: "", password_confirmation: "" },
  });
  const { errors } = form.formState;

  const onSubmit = form.handleSubmit((v) =>
    redefinir.mutate(v, {
      onSuccess: (r) => {
        toast.success(r.message);
        router.replace("/entrar");
      },
      onError: (e) => applyApiErrors(e, form.setError),
    }),
  );

  return (
    <form onSubmit={onSubmit} className="space-y-4" noValidate>
      <Field label="E-mail" htmlFor="email" error={errors.email?.message}>
        <Input id="email" type="email" readOnly {...form.register("email")} />
      </Field>
      <Field label="Nova palavra-passe" htmlFor="password" error={errors.password?.message}>
        <Input id="password" type="password" autoComplete="new-password" {...form.register("password")} />
      </Field>
      <Field label="Confirmar palavra-passe" htmlFor="password_confirmation" error={errors.password_confirmation?.message}>
        <Input id="password_confirmation" type="password" autoComplete="new-password" {...form.register("password_confirmation")} />
      </Field>
      <Button type="submit" className="w-full" disabled={redefinir.isPending}>
        Guardar nova palavra-passe
      </Button>
    </form>
  );
}
