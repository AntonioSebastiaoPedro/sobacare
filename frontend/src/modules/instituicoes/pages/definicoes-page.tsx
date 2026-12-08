"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { applyApiErrors } from "@/shared/api/forms";
import { Field } from "@/shared/components/field";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { PROVINCIAS, formatarData } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Switch } from "@/shared/ui/switch";
import { Textarea } from "@/shared/ui/textarea";
import { useActualizarPerfil, useActualizarRegrasMarcacao, usePerfilInstituicao } from "../api";
import { useTenant } from "../components/tenant-provider";
import { perfilSchema, type PerfilInput } from "../schemas";
import { PLANOS, type Instituicao } from "../types";

export function DefinicoesPage() {
  const { data: perfil, isPending } = usePerfilInstituicao();

  return (
    <>
      <PageHeader eyebrow="Gestão hospitalar" title="Definições da instituição" description="Perfil institucional mostrado aos utentes e dados do contrato SobaCare." />
      {isPending || !perfil ? <TableSkeleton /> : <Conteudo perfil={perfil} />}
    </>
  );
}

function Conteudo({ perfil }: { perfil: Instituicao }) {
  const { isAdmin } = useTenant();
  const actualizar = useActualizarPerfil();
  const form = useForm<PerfilInput>({
    resolver: zodResolver(perfilSchema),
    defaultValues: {
      nome: perfil.nome,
      nif: perfil.nif ?? "",
      email: perfil.email ?? "",
      telefone: perfil.telefone ?? "",
      provincia: perfil.provincia,
      municipio: perfil.municipio ?? "",
      endereco: perfil.endereco ?? "",
      descricao: perfil.descricao ?? "",
    },
  });
  const { errors } = form.formState;

  const onSubmit = form.handleSubmit((v) =>
    actualizar.mutate(v, { onSuccess: () => toast.success("Perfil actualizado."), onError: (e) => applyApiErrors(e, form.setError) }),
  );

  return (
    <div className="grid gap-6 lg:grid-cols-3">
      <Card className="lg:col-span-2">
        <CardHeader>
          <CardTitle>Perfil institucional</CardTitle>
        </CardHeader>
        <CardContent>
          <form onSubmit={onSubmit} className="space-y-4" noValidate>
            <fieldset disabled={!isAdmin} className="space-y-4">
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Nome" htmlFor="p-nome" error={errors.nome?.message}>
                  <Input id="p-nome" {...form.register("nome")} />
                </Field>
                <Field label="NIF" htmlFor="p-nif" error={errors.nif?.message}>
                  <Input id="p-nif" {...form.register("nif")} />
                </Field>
                <Field label="E-mail" htmlFor="p-email" error={errors.email?.message}>
                  <Input id="p-email" type="email" {...form.register("email")} />
                </Field>
                <Field label="Telefone" htmlFor="p-tel" error={errors.telefone?.message}>
                  <Input id="p-tel" {...form.register("telefone")} />
                </Field>
                <Field label="Província" htmlFor="p-prov" error={errors.provincia?.message}>
                  <NativeSelect id="p-prov" {...form.register("provincia")}>
                    {PROVINCIAS.map((p) => (
                      <option key={p}>{p}</option>
                    ))}
                  </NativeSelect>
                </Field>
                <Field label="Município" htmlFor="p-mun" error={errors.municipio?.message}>
                  <Input id="p-mun" {...form.register("municipio")} />
                </Field>
              </div>
              <Field label="Endereço" htmlFor="p-end" error={errors.endereco?.message}>
                <Input id="p-end" {...form.register("endereco")} />
              </Field>
              <Field label="Apresentação (visível aos utentes)" htmlFor="p-desc" error={errors.descricao?.message}>
                <Textarea id="p-desc" rows={4} {...form.register("descricao")} />
              </Field>
            </fieldset>
            {isAdmin ? (
              <Button type="submit" disabled={actualizar.isPending}>
                Guardar alterações
              </Button>
            ) : (
              <p className="text-sm text-muted-foreground">Só os administradores podem alterar o perfil.</p>
            )}
          </form>
        </CardContent>
      </Card>
      <div className="space-y-6">
      <RegrasMarcacao perfil={perfil} podeAlterar={isAdmin} />
      <Card className="h-fit">
        <CardHeader>
          <CardTitle>Contrato SobaCare</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="space-y-3 text-sm">
            <div className="flex justify-between">
              <dt className="text-muted-foreground">Plano</dt>
              <dd>
                <StatusBadge tom="primary">{PLANOS[perfil.plano]}</StatusBadge>
              </dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-muted-foreground">Conectividade</dt>
              <dd className="font-medium">{perfil.modo_conectividade_label}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-muted-foreground">Parceiro desde</dt>
              <dd className="font-medium">{formatarData(perfil.aprovada_em)}</dd>
            </div>
          </dl>
          <p className="mt-4 text-xs text-muted-foreground">Para mudar de plano ou de modo de conectividade, contacte o seu gestor SobaCare.</p>
        </CardContent>
      </Card>
      </div>
    </div>
  );
}

const PRAZOS = [2, 4, 8, 12, 24, 48];

/** Como tratar as marcações que os utentes fazem no portal: confirmação automática ou prazo para confirmar. */
function RegrasMarcacao({ perfil, podeAlterar }: { perfil: Instituicao; podeAlterar: boolean }) {
  const guardar = useActualizarRegrasMarcacao();
  const [automatica, setAutomatica] = useState(perfil.confirmacao_automatica);
  const [prazo, setPrazo] = useState(perfil.prazo_confirmacao_horas);
  const alterado = automatica !== perfil.confirmacao_automatica || prazo !== perfil.prazo_confirmacao_horas;

  return (
    <Card className="h-fit">
      <CardHeader>
        <CardTitle>Marcações do portal</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <label className="flex items-start gap-3 text-sm">
          <Switch checked={automatica} disabled={!podeAlterar} onCheckedChange={setAutomatica} className="mt-0.5" />
          <span>
            <span className="font-medium">Confirmar automaticamente</span>
            <span className="block text-muted-foreground">As consultas marcadas pelos utentes ficam logo confirmadas, sem passar pela recepção.</span>
          </span>
        </label>
        {!automatica ? (
          <Field
            label="Prazo para confirmar"
            htmlFor="r-prazo"
            hint="Se a recepção não confirmar a tempo, a consulta fica confirmada sozinha e o paciente é avisado. O prazo acaba sempre antes da consulta."
          >
            <NativeSelect id="r-prazo" value={prazo} disabled={!podeAlterar} onChange={(e) => setPrazo(Number(e.target.value))}>
              {PRAZOS.map((h) => (
                <option key={h} value={h}>
                  {h} horas
                </option>
              ))}
            </NativeSelect>
          </Field>
        ) : null}
        {podeAlterar ? (
          <Button
            size="sm"
            disabled={!alterado || guardar.isPending}
            onClick={() =>
              guardar.mutate(
                { confirmacao_automatica: automatica, prazo_confirmacao_horas: prazo },
                { onSuccess: () => toast.success("Regras de marcação guardadas."), onError: (e) => toast.error(e.message) },
              )
            }
          >
            Guardar
          </Button>
        ) : null}
      </CardContent>
    </Card>
  );
}
