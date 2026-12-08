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
import { useCatalogoEspecialidades, useGuardarOferta } from "../api";
import { ofertaSchema, type OfertaInput } from "../schemas";
import { DURACOES, type Oferta } from "../types";

export function OfertaDialog({ oferta, jaOferecidas, open, onOpenChange }: { oferta?: Oferta; jaOferecidas: string[]; open: boolean; onOpenChange: (o: boolean) => void }) {
  const guardar = useGuardarOferta();
  const { data: catalogo = [] } = useCatalogoEspecialidades();
  const disponiveis = catalogo.filter((e) => !jaOferecidas.includes(e.id));
  const form = useForm<OfertaInput>({
    resolver: zodResolver(ofertaSchema),
    values: {
      especialidade_id: oferta?.especialidade.id ?? disponiveis[0]?.id ?? "",
      gabinete: oferta?.gabinete ?? "",
      duracao_consulta_min: oferta?.duracao_consulta_min ?? 30,
      preco: oferta?.preco ? String(Math.round(Number(oferta.preco))) : "",
      activa: oferta?.activa ?? true,
    },
  });
  const { errors } = form.formState;
  const activa = useWatch({ control: form.control, name: "activa" });

  const onSubmit = form.handleSubmit((v) =>
    guardar.mutate(
      { ...v, id: oferta?.id },
      {
        onSuccess: () => {
          toast.success(oferta ? "Especialidade actualizada." : "Especialidade activada.");
          onOpenChange(false);
        },
        onError: (e) => applyApiErrors(e, form.setError),
      },
    ),
  );

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{oferta ? `Editar ${oferta.especialidade.nome}` : "Nova especialidade"}</DialogTitle>
        </DialogHeader>
        <form id="oferta-form" onSubmit={onSubmit} className="space-y-4" noValidate>
          {!oferta ? (
            <Field label="Especialidade (catálogo SobaCare)" htmlFor="o-esp" error={errors.especialidade_id?.message}>
              <NativeSelect id="o-esp" {...form.register("especialidade_id")}>
                {disponiveis.map((e) => (
                  <option key={e.id} value={e.id}>
                    {e.nome} ({e.codigo})
                  </option>
                ))}
              </NativeSelect>
            </Field>
          ) : null}
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Local de atendimento" htmlFor="o-gab" error={errors.gabinete?.message}>
              <Input id="o-gab" placeholder="Gabinete 102" {...form.register("gabinete")} />
            </Field>
            <Field label="Duração da consulta" htmlFor="o-dur" error={errors.duracao_consulta_min?.message}>
              <NativeSelect id="o-dur" {...form.register("duracao_consulta_min", { valueAsNumber: true })}>
                {DURACOES.map((d) => (
                  <option key={d} value={d}>
                    {d} minutos
                  </option>
                ))}
              </NativeSelect>
            </Field>
          </div>
          <Field label="Preço da consulta (Kz)" htmlFor="o-preco" error={errors.preco?.message} hint="Informativo para o utente (o pagamento não passa pela SobaCare).">
            <Input id="o-preco" inputMode="numeric" placeholder="25000" {...form.register("preco")} />
          </Field>
          <label className="flex items-center gap-2 text-sm">
            <Switch checked={activa} onCheckedChange={(v) => form.setValue("activa", v)} /> Disponível para marcações
          </label>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            Cancelar
          </Button>
          <Button type="submit" form="oferta-form" disabled={guardar.isPending || (!oferta && disponiveis.length === 0)}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
