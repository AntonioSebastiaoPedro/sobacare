"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm, useWatch } from "react-hook-form";
import { toast } from "sonner";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { PROVINCIAS } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { Switch } from "@/shared/ui/switch";
import { useGuardarUnidade } from "../api";
import { unidadeSchema, type UnidadeInput } from "../schemas";
import type { Unidade } from "../types";

export function UnidadeDialog({ unidade, open, onOpenChange }: { unidade?: Unidade; open: boolean; onOpenChange: (o: boolean) => void }) {
  const guardar = useGuardarUnidade();
  const form = useForm<UnidadeInput>({
    resolver: zodResolver(unidadeSchema),
    values: {
      nome: unidade?.nome ?? "",
      provincia: unidade?.provincia ?? "Luanda",
      municipio: unidade?.municipio ?? "",
      endereco: unidade?.endereco ?? "",
      telefone: unidade?.telefone ?? "",
      principal: unidade?.principal ?? false,
      activa: unidade?.activa ?? true,
    },
  });
  const { errors } = form.formState;
  const [principal, activa] = useWatch({ control: form.control, name: ["principal", "activa"] });

  const onSubmit = form.handleSubmit((values) =>
    guardar.mutate(
      { ...values, id: unidade?.id },
      {
        onSuccess: () => {
          toast.success(unidade ? "Unidade actualizada." : "Unidade criada.");
          onOpenChange(false);
        },
        onError: (e) => applyApiErrors(e, form.setError),
      },
    ),
  );

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>{unidade ? "Editar unidade" : "Nova unidade"}</DialogTitle>
        </DialogHeader>
        <form id="unidade-form" onSubmit={onSubmit} className="space-y-4" noValidate>
          <Field label="Nome" htmlFor="u-nome" error={errors.nome?.message}>
            <Input id="u-nome" placeholder="Polo Talatona (Sede)" {...form.register("nome")} />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Província" htmlFor="u-provincia" error={errors.provincia?.message}>
              <NativeSelect id="u-provincia" {...form.register("provincia")}>
                {PROVINCIAS.map((p) => (
                  <option key={p}>{p}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Município" htmlFor="u-municipio" error={errors.municipio?.message}>
              <Input id="u-municipio" {...form.register("municipio")} />
            </Field>
          </div>
          <Field label="Endereço" htmlFor="u-endereco" error={errors.endereco?.message}>
            <Input id="u-endereco" {...form.register("endereco")} />
          </Field>
          <Field label="Telefone" htmlFor="u-telefone" error={errors.telefone?.message}>
            <Input id="u-telefone" placeholder="+244 222 000 000" {...form.register("telefone")} />
          </Field>
          <div className="flex flex-wrap gap-6">
            <label className="flex items-center gap-2 text-sm">
              <Switch checked={principal} onCheckedChange={(v) => form.setValue("principal", v)} /> Unidade principal
            </label>
            <label className="flex items-center gap-2 text-sm">
              <Switch checked={activa} onCheckedChange={(v) => form.setValue("activa", v)} /> Activa
            </label>
          </div>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            Cancelar
          </Button>
          <Button type="submit" form="unidade-form" disabled={guardar.isPending}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
