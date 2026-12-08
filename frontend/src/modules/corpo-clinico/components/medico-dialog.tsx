"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useForm, useWatch } from "react-hook-form";
import { toast } from "sonner";
import { useUnidades } from "@/modules/instituicoes/api";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { Button } from "@/shared/ui/button";
import { Checkbox } from "@/shared/ui/checkbox";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { Switch } from "@/shared/ui/switch";
import { Textarea } from "@/shared/ui/textarea";
import { useGuardarMedico, useOfertas } from "../api";
import { medicoSchema, type MedicoInput } from "../schemas";
import type { Medico } from "../types";

export function MedicoDialog({ medico, open, onOpenChange }: { medico?: Medico; open: boolean; onOpenChange: (o: boolean) => void }) {
  const guardar = useGuardarMedico();
  const { data: ofertas = [] } = useOfertas();
  const { data: unidades = [] } = useUnidades();
  const form = useForm<MedicoInput>({
    resolver: zodResolver(medicoSchema),
    values: {
      nome: medico?.nome ?? "",
      numero_ordem: medico?.numero_ordem ?? "",
      vinculo: medico?.vinculo ?? "efectivo",
      email: medico?.email ?? "",
      telefone: medico?.telefone ?? "",
      unidade_id: medico?.unidade_id ?? unidades[0]?.id ?? "",
      apresentacao: medico?.apresentacao ?? "",
      aceita_teleconsulta: medico?.aceita_teleconsulta ?? false,
      activo: medico?.activo ?? true,
      especialidade_ids: medico?.especialidades.map((e) => e.id) ?? [],
    },
  });
  const { errors } = form.formState;
  const [escolhidas, tele, activo] = useWatch({ control: form.control, name: ["especialidade_ids", "aceita_teleconsulta", "activo"] });

  const alternar = (id: string, marcado: boolean) =>
    form.setValue("especialidade_ids", marcado ? [...escolhidas, id] : escolhidas.filter((e) => e !== id), { shouldValidate: true });

  const onSubmit = form.handleSubmit((v) =>
    guardar.mutate(
      { ...v, id: medico?.id },
      {
        onSuccess: () => {
          toast.success(medico ? "Ficha do médico actualizada." : "Médico registado. Defina agora o horário de atendimento.");
          onOpenChange(false);
        },
        onError: (e) => applyApiErrors(e, form.setError),
      },
    ),
  );

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>{medico ? "Editar médico" : "Registar médico"}</DialogTitle>
        </DialogHeader>
        <form id="medico-form" onSubmit={onSubmit} className="space-y-4" noValidate>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Nome" htmlFor="md-nome" error={errors.nome?.message}>
              <Input id="md-nome" placeholder="Dr. Mateus Ndongala" {...form.register("nome")} />
            </Field>
            <Field label="N.º de ordem" htmlFor="md-ordem" error={errors.numero_ordem?.message}>
              <Input id="md-ordem" placeholder="MINSA-9421" {...form.register("numero_ordem")} />
            </Field>
            <Field label="Vínculo" htmlFor="md-vinc" error={errors.vinculo?.message}>
              <NativeSelect id="md-vinc" {...form.register("vinculo")}>
                <option value="efectivo">Efectivo</option>
                <option value="prestador">Prestador</option>
              </NativeSelect>
            </Field>
            <Field label="Unidade principal" htmlFor="md-unid" error={errors.unidade_id?.message}>
              <NativeSelect id="md-unid" {...form.register("unidade_id")}>
                <option value="">—</option>
                {unidades.map((u) => (
                  <option key={u.id} value={u.id}>
                    {u.nome}
                  </option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="E-mail" htmlFor="md-email" error={errors.email?.message}>
              <Input id="md-email" type="email" {...form.register("email")} />
            </Field>
            <Field label="Telefone" htmlFor="md-tel" error={errors.telefone?.message}>
              <Input id="md-tel" {...form.register("telefone")} />
            </Field>
          </div>
          <div className="space-y-2">
            <p className="text-sm font-medium">Especialidades</p>
            {ofertas.length === 0 ? (
              <p className="text-sm text-muted-foreground">Active primeiro as especialidades da instituição.</p>
            ) : (
              <div className="grid gap-2 sm:grid-cols-2">
                {ofertas.map((o) => (
                  <label key={o.especialidade.id} className="flex items-center gap-2 rounded-md border px-3 py-2 text-sm">
                    <Checkbox checked={escolhidas.includes(o.especialidade.id)} onCheckedChange={(v) => alternar(o.especialidade.id, v === true)} />
                    {o.especialidade.nome}
                  </label>
                ))}
              </div>
            )}
            {errors.especialidade_ids ? <p className="text-xs text-destructive">{errors.especialidade_ids.message}</p> : null}
          </div>
          <Field label="Apresentação (visível aos utentes)" htmlFor="md-apr" error={errors.apresentacao?.message}>
            <Textarea id="md-apr" rows={3} {...form.register("apresentacao")} />
          </Field>
          <div className="flex flex-wrap gap-6">
            <label className="flex items-center gap-2 text-sm">
              <Switch checked={tele} onCheckedChange={(v) => form.setValue("aceita_teleconsulta", v)} /> Faz teleconsultas
            </label>
            <label className="flex items-center gap-2 text-sm">
              <Switch checked={activo} onCheckedChange={(v) => form.setValue("activo", v)} /> Activo
            </label>
          </div>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            Cancelar
          </Button>
          <Button type="submit" form="medico-form" disabled={guardar.isPending}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
