"use client";

import type { UseFormReturn } from "react-hook-form";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { PROVINCIAS } from "@/shared/lib/angola";
import { Input } from "@/shared/ui/input";
import { Textarea } from "@/shared/ui/textarea";
import type { InstituicaoInput } from "../schemas";
import { MODOS, PLANOS, TIPOS, type Plano } from "../types";

/** Campos da instituição e do responsável (adesão pública e registo pelo super-admin). */
export function InstituicaoFields({ form, planos = Object.keys(PLANOS) as Plano[] }: { form: UseFormReturn<InstituicaoInput>; planos?: Plano[] }) {
  const { register, formState } = form;
  const e = formState.errors;

  return (
    <div className="space-y-6">
      <fieldset className="space-y-4">
        <legend className="mb-2 text-sm font-semibold uppercase tracking-wider text-muted-foreground">Instituição</legend>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Nome da instituição" htmlFor="i-nome" error={e.nome?.message}>
            <Input id="i-nome" {...register("nome")} />
          </Field>
          <Field label="Tipo" htmlFor="i-tipo" error={e.tipo?.message}>
            <NativeSelect id="i-tipo" {...register("tipo")}>
              {Object.entries(TIPOS).map(([v, l]) => (
                <option key={v} value={v}>
                  {l}
                </option>
              ))}
            </NativeSelect>
          </Field>
          <Field label="E-mail geral" htmlFor="i-email" error={e.email?.message}>
            <Input id="i-email" type="email" {...register("email")} />
          </Field>
          <Field label="Telefone" htmlFor="i-tel" error={e.telefone?.message}>
            <Input id="i-tel" placeholder="+244 222 000 000" {...register("telefone")} />
          </Field>
          <Field label="NIF (opcional)" htmlFor="i-nif" error={e.nif?.message}>
            <Input id="i-nif" {...register("nif")} />
          </Field>
          <Field label="Província" htmlFor="i-prov" error={e.provincia?.message}>
            <NativeSelect id="i-prov" {...register("provincia")}>
              {PROVINCIAS.map((p) => (
                <option key={p}>{p}</option>
              ))}
            </NativeSelect>
          </Field>
          <Field label="Município" htmlFor="i-mun" error={e.municipio?.message}>
            <Input id="i-mun" {...register("municipio")} />
          </Field>
          <Field label="Endereço" htmlFor="i-end" error={e.endereco?.message}>
            <Input id="i-end" {...register("endereco")} />
          </Field>
        </div>
        <Field label="Apresentação (opcional)" htmlFor="i-desc" error={e.descricao?.message}>
          <Textarea id="i-desc" rows={3} {...register("descricao")} />
        </Field>
      </fieldset>

      <fieldset className="space-y-4">
        <legend className="mb-2 text-sm font-semibold uppercase tracking-wider text-muted-foreground">Plano</legend>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Plano" htmlFor="i-plano" error={e.plano?.message}>
            <NativeSelect id="i-plano" {...register("plano")}>
              {planos.map((p) => (
                <option key={p} value={p}>
                  {PLANOS[p]}
                </option>
              ))}
            </NativeSelect>
          </Field>
          <Field
            label="Conectividade"
            htmlFor="i-modo"
            error={e.modo_conectividade?.message}
            hint="Standalone: a SobaCare é a vossa agenda. API: integra com o vosso sistema."
          >
            <NativeSelect id="i-modo" {...register("modo_conectividade")}>
              {Object.entries(MODOS).map(([v, l]) => (
                <option key={v} value={v}>
                  {l}
                </option>
              ))}
            </NativeSelect>
          </Field>
        </div>
      </fieldset>

      <fieldset className="space-y-4">
        <legend className="mb-2 text-sm font-semibold uppercase tracking-wider text-muted-foreground">Responsável (administrador da conta)</legend>
        <div className="grid gap-4 sm:grid-cols-3">
          <Field label="Nome" htmlFor="r-nome" error={e.responsavel_nome?.message}>
            <Input id="r-nome" {...register("responsavel_nome")} />
          </Field>
          <Field label="E-mail" htmlFor="r-email" error={e.responsavel_email?.message}>
            <Input id="r-email" type="email" {...register("responsavel_email")} />
          </Field>
          <Field label="Telemóvel" htmlFor="r-tel" error={e.responsavel_telefone?.message}>
            <Input id="r-tel" placeholder="+244 923 000 000" {...register("responsavel_telefone")} />
          </Field>
        </div>
      </fieldset>
    </div>
  );
}

export const instituicaoDefaults: InstituicaoInput = {
  nome: "",
  tipo: "clinica",
  nif: "",
  email: "",
  telefone: "",
  provincia: "Luanda",
  municipio: "",
  endereco: "",
  descricao: "",
  plano: "start",
  modo_conectividade: "standalone",
  responsavel_nome: "",
  responsavel_email: "",
  responsavel_telefone: "",
};
