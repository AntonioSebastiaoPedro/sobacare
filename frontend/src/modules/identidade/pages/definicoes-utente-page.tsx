"use client";

import { Download, Lock, Mail, MessageSquare, ShieldCheck, Smartphone } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { useActualizarFicha, useFicha } from "@/modules/pacientes/api";
import { ApiError } from "@/shared/api/client";
import { Field } from "@/shared/components/field";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { formatarData } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Switch } from "@/shared/ui/switch";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/shared/ui/tabs";
import { descarregarDadosPessoais, useActualizarPerfil, useAlterarSenha, useEu, usePreferenciasNotificacao } from "../api";
import type { User } from "../types";

function errosDe(e: unknown): Record<string, string> {
  return e instanceof ApiError && e.isValidation ? Object.fromEntries(Object.entries(e.errors).map(([k, v]) => [k, v[0]])) : {};
}

export function DefinicoesUtentePage() {
  const { data: eu } = useEu();

  return (
    <>
      <PageHeader eyebrow="Conta › Definições" title="Definições da Conta" />
      {!eu ? (
        <TableSkeleton />
      ) : (
        <Tabs defaultValue="dados" className="space-y-4">
          <TabsList>
            <TabsTrigger value="dados">Dados Pessoais</TabsTrigger>
            <TabsTrigger value="seguranca">Segurança</TabsTrigger>
            <TabsTrigger value="notificacoes">Notificações</TabsTrigger>
            <TabsTrigger value="privacidade">Privacidade</TabsTrigger>
          </TabsList>
          <TabsContent value="dados">
            <DadosPessoais eu={eu} />
          </TabsContent>
          <TabsContent value="seguranca">
            <Seguranca />
          </TabsContent>
          <TabsContent value="notificacoes">
            <Notificacoes eu={eu} />
          </TabsContent>
          <TabsContent value="privacidade">
            <Privacidade eu={eu} />
          </TabsContent>
        </Tabs>
      )}
    </>
  );
}

function DadosPessoais({ eu }: { eu: User }) {
  const { data: ficha } = useFicha();
  const perfil = useActualizarPerfil();
  const actualizarFicha = useActualizarFicha();
  const [conta, setConta] = useState({ nome: eu.nome, email: eu.email, telefone: eu.telefone ?? "" });
  const [dados, setDados] = useState<{ bi?: string; data_nascimento?: string; sexo?: string; convenio?: string } | null>(null);
  const [erros, setErros] = useState<Record<string, string>>({});
  const f = dados ?? { bi: ficha?.bi ?? "", data_nascimento: ficha?.data_nascimento ?? "", sexo: ficha?.sexo ?? "", convenio: ficha?.convenio ?? "" };

  const guardar = async () => {
    setErros({});
    try {
      await perfil.mutateAsync({ ...conta, telefone: conta.telefone || null });
      await actualizarFicha.mutateAsync(f);
      toast.success("Dados guardados.");
    } catch (e) {
      setErros(errosDe(e));
      if (!(e instanceof ApiError && e.isValidation)) toast.error((e as Error).message);
    }
  };

  return (
    <Card>
      <CardHeader>
        <CardTitle>Dados pessoais</CardTitle>
        <CardDescription>Usados pelas instituições para o identificar na consulta.</CardDescription>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="grid gap-4 md:grid-cols-2">
          <Field label="Nome completo" htmlFor="d-nome" error={erros.nome}>
            <Input id="d-nome" value={conta.nome} onChange={(e) => setConta({ ...conta, nome: e.target.value })} />
          </Field>
          <Field label="Telemóvel (Angola)" htmlFor="d-tel" error={erros.telefone}>
            <Input id="d-tel" value={conta.telefone} onChange={(e) => setConta({ ...conta, telefone: e.target.value })} />
          </Field>
          <Field label="Endereço de e-mail" htmlFor="d-email" error={erros.email}>
            <Input id="d-email" type="email" value={conta.email} onChange={(e) => setConta({ ...conta, email: e.target.value })} />
          </Field>
          <Field label="Número do B.I." htmlFor="d-bi" error={erros.bi}>
            <Input id="d-bi" value={f.bi} onChange={(e) => setDados({ ...f, bi: e.target.value })} />
          </Field>
          <Field label="Data de nascimento" htmlFor="d-nasc" error={erros.data_nascimento}>
            <Input id="d-nasc" type="date" value={f.data_nascimento} onChange={(e) => setDados({ ...f, data_nascimento: e.target.value })} />
          </Field>
          <Field label="Sexo" htmlFor="d-sexo" error={erros.sexo}>
            <NativeSelect id="d-sexo" value={f.sexo} onChange={(e) => setDados({ ...f, sexo: e.target.value })}>
              <option value="">—</option>
              <option value="F">Feminino</option>
              <option value="M">Masculino</option>
            </NativeSelect>
          </Field>
          <Field label="Convénio / seguro" htmlFor="d-conv" error={erros.convenio}>
            <Input id="d-conv" placeholder="ENSA, Saham, Unitel…" value={f.convenio} onChange={(e) => setDados({ ...f, convenio: e.target.value })} />
          </Field>
          <Field label="N.º de processo SobaCare" htmlFor="d-proc">
            <Input id="d-proc" value={ficha?.processo ?? ""} readOnly disabled />
          </Field>
        </div>
        <Button onClick={guardar} disabled={perfil.isPending || actualizarFicha.isPending}>
          Guardar alterações
        </Button>
      </CardContent>
    </Card>
  );
}

function Seguranca() {
  const alterar = useAlterarSenha();
  const [dados, setDados] = useState({ senha_actual: "", password: "", password_confirmation: "" });
  const [erros, setErros] = useState<Record<string, string>>({});

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <Lock className="size-4" /> Segurança e autenticação
        </CardTitle>
      </CardHeader>
      <CardContent className="max-w-md space-y-4">
        <Field label="Palavra-passe actual" htmlFor="s-act" error={erros.senha_actual}>
          <Input id="s-act" type="password" autoComplete="current-password" value={dados.senha_actual} onChange={(e) => setDados({ ...dados, senha_actual: e.target.value })} />
        </Field>
        <Field label="Nova palavra-passe" htmlFor="s-nova" error={erros.password} hint="Mínimo de 8 caracteres, com letras e algarismos.">
          <Input id="s-nova" type="password" autoComplete="new-password" value={dados.password} onChange={(e) => setDados({ ...dados, password: e.target.value })} />
        </Field>
        <Field label="Confirmar nova palavra-passe" htmlFor="s-conf" error={erros.password_confirmation}>
          <Input id="s-conf" type="password" autoComplete="new-password" value={dados.password_confirmation} onChange={(e) => setDados({ ...dados, password_confirmation: e.target.value })} />
        </Field>
        <Button
          disabled={alterar.isPending}
          onClick={() =>
            alterar.mutate(dados, {
              onSuccess: () => {
                toast.success("Palavra-passe alterada.");
                setDados({ senha_actual: "", password: "", password_confirmation: "" });
                setErros({});
              },
              onError: (e) => setErros(errosDe(e)),
            })
          }
        >
          Alterar palavra-passe
        </Button>
        <p className="text-xs text-muted-foreground">A autenticação em dois factores (2FA por SMS) fica disponível numa próxima versão.</p>
      </CardContent>
    </Card>
  );
}

function Notificacoes({ eu }: { eu: User }) {
  const guardar = usePreferenciasNotificacao();
  const canais = [
    { chave: "whatsapp" as const, nome: "WhatsApp", texto: "Canal principal para confirmações e lembretes.", icon: MessageSquare },
    { chave: "sms" as const, nome: "SMS", texto: "Usado quando o WhatsApp está desligado.", icon: Smartphone },
    { chave: "email" as const, nome: "E-mail", texto: "Confirmações formais e detalhes da consulta.", icon: Mail },
  ];

  return (
    <Card>
      <CardHeader>
        <CardTitle>Preferências de notificações</CardTitle>
        <CardDescription>Alertas de marcações, confirmações, cancelamentos e lembretes 24 horas antes.</CardDescription>
      </CardHeader>
      <CardContent className="divide-y">
        {canais.map(({ chave, nome, texto, icon: Icon }) => (
          <div key={chave} className="flex items-center justify-between gap-4 py-3">
            <div className="flex items-center gap-3">
              <Icon className="size-5 text-primary" />
              <div>
                <p className="font-medium">{nome}</p>
                <p className="text-sm text-muted-foreground">{texto}</p>
              </div>
            </div>
            <Switch
              checked={eu.preferencias_notificacao[chave] ?? true}
              disabled={guardar.isPending}
              onCheckedChange={(v) => guardar.mutate({ [chave]: v }, { onSuccess: () => toast.success("Preferências guardadas.") })}
              aria-label={nome}
            />
          </div>
        ))}
      </CardContent>
    </Card>
  );
}

function Privacidade({ eu }: { eu: User }) {
  const [aExportar, setAExportar] = useState(false);

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <ShieldCheck className="size-4 text-success" /> Privacidade e protecção de dados
        </CardTitle>
        <CardDescription>Tratamento conforme a Lei n.º 22/11 — Lei de Protecção de Dados Pessoais.</CardDescription>
      </CardHeader>
      <CardContent className="space-y-4 text-sm">
        <p>
          Consentimento dado em <strong>{formatarData(eu.consentimento_em, { dateStyle: "long" })}</strong>. A SobaCare trata os seus dados para a marcação de
          consultas; as instituições de saúde são responsáveis pelos dados clínicos.
        </p>
        <div className="flex items-center justify-between gap-4 rounded-lg border p-4">
          <div>
            <p className="font-medium">Deseja uma cópia dos seus dados?</p>
            <p className="text-muted-foreground">Conta, fichas da família e consultas, num ficheiro JSON.</p>
          </div>
          <Button
            variant="outline"
            disabled={aExportar}
            onClick={async () => {
              setAExportar(true);
              try {
                await descarregarDadosPessoais();
              } catch (e) {
                toast.error((e as Error).message);
              } finally {
                setAExportar(false);
              }
            }}
          >
            <Download className="size-4" /> Exportar dados pessoais
          </Button>
        </div>
        <p className="text-muted-foreground">Para rectificar ou eliminar a conta, contacte o suporte SobaCare (Suporte & Ajuda).</p>
      </CardContent>
    </Card>
  );
}
