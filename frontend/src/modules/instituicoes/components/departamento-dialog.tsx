"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm, useWatch } from "react-hook-form";
import { toast } from "sonner";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { Switch } from "@/shared/ui/switch";
import { Textarea } from "@/shared/ui/textarea";
import { useGuardarDepartamento, useUnidades } from "../api";
import { departamentoSchema, type DepartamentoInput } from "../schemas";
import type { Departamento } from "../types";

export const CATEGORIAS_DEPARTAMENTO = ["Apoio Crítico & Internamento", "Diagnóstico & Exames", "Ambulatório & Logística", "Administrativo"];

export function DepartamentoDialog({ departamento, open, onOpenChange }: { departamento?: Departamento; open: boolean; onOpenChange: (o: boolean) => void }) {
  const guardar = useGuardarDepartamento();
  const { data: unidades = [] } = useUnidades();
  const form = useForm<DepartamentoInput>({
    resolver: zodResolver(departamentoSchema),
    values: {
      nome: departamento?.nome ?? "",
      unidade_id: departamento?.unidade?.id ?? "",
      categoria: departamento?.categoria ?? CATEGORIAS_DEPARTAMENTO[0],
      responsavel: departamento?.responsavel ?? "",
      descricao: departamento?.descricao ?? "",
      activo: departamento?.activo ?? true,
    },
  });
  const { errors } = form.formState;
  const activo = useWatch({ control: form.control, name: "activo" });

  const onSubmit = form.handleSubmit((values) =>
    guardar.mutate(
      { ...values, id: departamento?.id },
      {
        onSuccess: () => {
          toast.success(departamento ? "Departamento actualizado." : "Departamento criado.");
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
          <DialogTitle>{departamento ? "Editar departamento" : "Adicionar departamento"}</DialogTitle>
        </DialogHeader>
        <form id="departamento-form" onSubmit={onSubmit} className="space-y-4" noValidate>
          <Field label="Nome" htmlFor="d-nome" error={errors.nome?.message}>
            <Input id="d-nome" placeholder="Serviço de Urgência" {...form.register("nome")} />
          </Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Área" htmlFor="d-categoria" error={errors.categoria?.message}>
              <NativeSelect id="d-categoria" {...form.register("categoria")}>
                {CATEGORIAS_DEPARTAMENTO.map((c) => (
                  <option key={c}>{c}</option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Unidade" htmlFor="d-unidade" error={errors.unidade_id?.message}>
              <NativeSelect id="d-unidade" {...form.register("unidade_id")}>
                <option value="">Todas as unidades</option>
                {unidades.map((u) => (
                  <option key={u.id} value={u.id}>
                    {u.nome}
                  </option>
                ))}
              </NativeSelect>
            </Field>
          </div>
          <Field label="Director(a) do serviço" htmlFor="d-resp" error={errors.responsavel?.message}>
            <Input id="d-resp" placeholder="Dr. Arnaldo Cassoma" {...form.register("responsavel")} />
          </Field>
          <Field label="Descrição" htmlFor="d-desc" error={errors.descricao?.message}>
            <Textarea id="d-desc" rows={3} {...form.register("descricao")} />
          </Field>
          <label className="flex items-center gap-2 text-sm">
            <Switch checked={activo} onCheckedChange={(v) => form.setValue("activo", v)} /> Activo
          </label>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            Cancelar
          </Button>
          <Button type="submit" form="departamento-form" disabled={guardar.isPending}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
