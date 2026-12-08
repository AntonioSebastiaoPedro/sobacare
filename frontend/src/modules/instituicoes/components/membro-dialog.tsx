"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { useAdicionarMembro, useUnidades } from "../api";
import { membroSchema, type MembroInput } from "../schemas";
import { PAPEIS } from "../types";

export function MembroDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (o: boolean) => void }) {
  const adicionar = useAdicionarMembro();
  const { data: unidades = [] } = useUnidades();
  const form = useForm<MembroInput>({
    resolver: zodResolver(membroSchema),
    defaultValues: { nome: "", email: "", telefone: "", papel: "recepcionista", unidade_id: "" },
  });
  const { errors } = form.formState;

  const onSubmit = form.handleSubmit((values) =>
    adicionar.mutate(values, {
      onSuccess: () => {
        toast.success("Membro adicionado. Se for uma conta nova, recebe um e-mail para definir a palavra-passe.");
        form.reset();
        onOpenChange(false);
      },
      onError: (e) => applyApiErrors(e, form.setError),
    }),
  );

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Adicionar membro da equipa</DialogTitle>
          <DialogDescription>Administradores gerem a instituição; a recepção gere marcações e pacientes.</DialogDescription>
        </DialogHeader>
        <form id="membro-form" onSubmit={onSubmit} className="space-y-4" noValidate>
          <Field label="Nome completo" htmlFor="m-nome" error={errors.nome?.message}>
            <Input id="m-nome" {...form.register("nome")} />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="E-mail profissional" htmlFor="m-email" error={errors.email?.message}>
              <Input id="m-email" type="email" {...form.register("email")} />
            </Field>
            <Field label="Telemóvel" htmlFor="m-tel" error={errors.telefone?.message}>
              <Input id="m-tel" placeholder="+244 923 000 000" {...form.register("telefone")} />
            </Field>
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Papel" htmlFor="m-papel" error={errors.papel?.message}>
              <NativeSelect id="m-papel" {...form.register("papel")}>
                {Object.entries(PAPEIS).map(([value, label]) => (
                  <option key={value} value={value}>
                    {label}
                  </option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Unidade" htmlFor="m-unidade" error={errors.unidade_id?.message} hint="Vazio = todas as unidades">
              <NativeSelect id="m-unidade" {...form.register("unidade_id")}>
                <option value="">Todas</option>
                {unidades.map((u) => (
                  <option key={u.id} value={u.id}>
                    {u.nome}
                  </option>
                ))}
              </NativeSelect>
            </Field>
          </div>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            Cancelar
          </Button>
          <Button type="submit" form="membro-form" disabled={adicionar.isPending}>
            Adicionar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
