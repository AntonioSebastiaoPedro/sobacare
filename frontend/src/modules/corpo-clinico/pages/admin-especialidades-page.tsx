"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { BookOpen, Plus, Search } from "lucide-react";
import { useDeferredValue, useState } from "react";
import { useForm, useWatch } from "react-hook-form";
import { toast } from "sonner";
import { applyApiErrors } from "@/shared/api/forms";
import { EmptyState } from "@/shared/components/empty-state";
import { Field } from "@/shared/components/field";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card } from "@/shared/ui/card";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { Switch } from "@/shared/ui/switch";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { Textarea } from "@/shared/ui/textarea";
import { useEspecialidadesAdmin, useGuardarEspecialidade } from "../api";
import { especialidadeSchema, type EspecialidadeInput } from "../schemas";
import type { Especialidade } from "../types";

export function AdminEspecialidadesPage() {
  const [pesquisa, setPesquisa] = useState("");
  const { data, isPending } = useEspecialidadesAdmin(useDeferredValue(pesquisa) || undefined);
  const [editar, setEditar] = useState<Especialidade | null | undefined>(undefined);

  return (
    <>
      <PageHeader
        eyebrow="Plataforma"
        title="Catálogo de especialidades"
        description="Lista única de especialidades da rede: as instituições escolhem daqui as que oferecem."
        actions={
          <Button onClick={() => setEditar(null)}>
            <Plus className="size-4" /> Nova especialidade
          </Button>
        }
      />
      <Card className="gap-0 py-0">
        <div className="border-b p-4">
          <div className="relative max-w-md">
            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input className="pl-9" placeholder="Nome ou código…" value={pesquisa} onChange={(e) => setPesquisa(e.target.value)} />
          </div>
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : !data?.length ? (
          <EmptyState icon={BookOpen} titulo="Sem especialidades" />
        ) : (
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Especialidade</TableHead>
                <TableHead>Código</TableHead>
                <TableHead>Estado</TableHead>
                <TableHead />
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.map((e) => (
                <TableRow key={e.id}>
                  <TableCell>
                    <p className="font-medium">{e.nome}</p>
                    {e.descricao ? <p className="text-xs text-muted-foreground">{e.descricao}</p> : null}
                  </TableCell>
                  <TableCell className="font-mono text-sm">{e.codigo}</TableCell>
                  <TableCell>
                    <StatusBadge tom={e.activa ? "success" : "neutral"}>{e.activa ? "Activa" : "Inactiva"}</StatusBadge>
                  </TableCell>
                  <TableCell className="text-right">
                    <Button variant="ghost" size="sm" onClick={() => setEditar(e)}>
                      Editar
                    </Button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        )}
      </Card>
      {editar !== undefined ? <EspecialidadeDialog especialidade={editar ?? undefined} onClose={() => setEditar(undefined)} /> : null}
    </>
  );
}

function EspecialidadeDialog({ especialidade, onClose }: { especialidade?: Especialidade; onClose: () => void }) {
  const guardar = useGuardarEspecialidade();
  const form = useForm<EspecialidadeInput>({
    resolver: zodResolver(especialidadeSchema),
    defaultValues: { nome: especialidade?.nome ?? "", codigo: especialidade?.codigo ?? "COD-", descricao: especialidade?.descricao ?? "", activa: especialidade?.activa ?? true },
  });
  const { errors } = form.formState;
  const activa = useWatch({ control: form.control, name: "activa" });

  const onSubmit = form.handleSubmit((v) =>
    guardar.mutate(
      { ...v, id: especialidade?.id },
      {
        onSuccess: () => {
          toast.success("Catálogo actualizado.");
          onClose();
        },
        onError: (e) => applyApiErrors(e, form.setError),
      },
    ),
  );

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{especialidade ? "Editar especialidade" : "Nova especialidade"}</DialogTitle>
        </DialogHeader>
        <form id="esp-form" onSubmit={onSubmit} className="space-y-4" noValidate>
          <div className="grid gap-4 sm:grid-cols-[1fr_160px]">
            <Field label="Nome" htmlFor="e-nome" error={errors.nome?.message}>
              <Input id="e-nome" {...form.register("nome")} />
            </Field>
            <Field label="Código" htmlFor="e-cod" error={errors.codigo?.message}>
              <Input id="e-cod" className="uppercase" {...form.register("codigo")} />
            </Field>
          </div>
          <Field label="Descrição" htmlFor="e-desc" error={errors.descricao?.message}>
            <Textarea id="e-desc" rows={3} {...form.register("descricao")} />
          </Field>
          <label className="flex items-center gap-2 text-sm">
            <Switch checked={activa} onCheckedChange={(v) => form.setValue("activa", v)} /> Disponível para as instituições
          </label>
        </form>
        <DialogFooter>
          <Button variant="outline" onClick={onClose}>
            Cancelar
          </Button>
          <Button type="submit" form="esp-form" disabled={guardar.isPending}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
