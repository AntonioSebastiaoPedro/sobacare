"use client";

import { ArrowLeft, Mail, MapPin, Phone } from "lucide-react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { usePesquisaMedicos } from "@/modules/corpo-clinico/api";
import { precoConsulta } from "@/modules/corpo-clinico/types";
import { useInstituicaoPublica } from "@/modules/instituicoes/api";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { linkMarcar } from "../marcar-link";

export function InstituicaoPublicaPage() {
  const { slug } = useParams<{ slug: string }>();
  const { data: instituicao, isPending, isError } = useInstituicaoPublica(slug);
  const { data: medicos } = usePesquisaMedicos({ instituicao_id: instituicao?.id }, !!instituicao);

  if (isPending) return <main className="mx-auto max-w-5xl px-4 py-10"><TableSkeleton /></main>;
  if (isError || !instituicao) return <main className="mx-auto max-w-5xl px-4 py-10"><Card><EmptyState titulo="Instituição não encontrada" /></Card></main>;

  return (
    <main className="mx-auto max-w-5xl space-y-6 px-4 py-10">
      <Link href="/pesquisa" className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
        <ArrowLeft className="size-4" /> Voltar à pesquisa
      </Link>
      <Card>
        <CardContent className="space-y-2 p-6">
          <p className="text-sm font-semibold uppercase text-primary">{instituicao.tipo_label}</p>
          <h1 className="text-3xl font-bold">{instituicao.nome}</h1>
          <div className="flex flex-wrap gap-4 text-sm text-muted-foreground">
            <span className="flex items-center gap-1">
              <MapPin className="size-4" /> {[instituicao.endereco, instituicao.municipio, instituicao.provincia].filter(Boolean).join(", ")}
            </span>
            {instituicao.telefone ? (
              <span className="flex items-center gap-1">
                <Phone className="size-4" /> {instituicao.telefone}
              </span>
            ) : null}
            {instituicao.email ? (
              <span className="flex items-center gap-1">
                <Mail className="size-4" /> {instituicao.email}
              </span>
            ) : null}
          </div>
          {instituicao.descricao ? <p className="pt-2">{instituicao.descricao}</p> : null}
        </CardContent>
      </Card>
      <div className="grid gap-6 md:grid-cols-3">
        <Card className="h-fit">
          <CardHeader>
            <CardTitle>Unidades</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm">
            {(instituicao.unidades ?? []).map((u) => (
              <div key={u.id}>
                <p className="font-medium">{u.nome}</p>
                <p className="text-muted-foreground">{[u.endereco, u.municipio].filter(Boolean).join(", ")}</p>
              </div>
            ))}
          </CardContent>
        </Card>
        <Card className="md:col-span-2">
          <CardHeader>
            <CardTitle>Corpo clínico</CardTitle>
          </CardHeader>
          <CardContent className="divide-y">
            {(medicos?.data ?? []).map((m) => (
              <div key={m.id} className="flex items-center justify-between gap-3 py-3">
                <div>
                  <Link href={`/medicos/${m.id}`} className="font-medium hover:text-primary">
                    {m.nome}
                  </Link>
                  <p className="text-sm text-muted-foreground">
                    {m.especialidades.map((e) => e.nome).join(", ")}
                    {precoConsulta(m) ? ` · ${precoConsulta(m)}` : ""}
                  </p>
                </div>
                <Button size="sm" asChild>
                  <Link href={linkMarcar({ medico: m.id, especialidade: m.especialidades[0]?.id })}>Marcar</Link>
                </Button>
              </div>
            ))}
            {medicos && medicos.data.length === 0 ? <p className="py-3 text-sm text-muted-foreground">Sem médicos disponíveis de momento.</p> : null}
          </CardContent>
        </Card>
      </div>
    </main>
  );
}
