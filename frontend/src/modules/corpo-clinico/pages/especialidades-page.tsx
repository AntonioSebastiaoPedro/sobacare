"use client";

import { BookOpen, Plus, Search } from "lucide-react";
import { useState } from "react";
import { useTenant } from "@/modules/instituicoes/components/tenant-provider";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { useOfertas } from "../api";
import { OfertaDialog } from "../components/oferta-dialog";
import { formatarKz, type Oferta } from "../types";

export function EspecialidadesPage() {
  const { isAdmin } = useTenant();
  const { data: ofertas, isPending } = useOfertas();
  const [pesquisa, setPesquisa] = useState("");
  const [editar, setEditar] = useState<Oferta | undefined>();
  const [aberto, setAberto] = useState(false);

  const termo = pesquisa.trim().toLowerCase();
  const visiveis = (ofertas ?? []).filter(
    (o) => !termo || o.especialidade.nome.toLowerCase().includes(termo) || o.especialidade.codigo.toLowerCase().includes(termo),
  );

  const abrir = (o?: Oferta) => {
    setEditar(o);
    setAberto(true);
  };

  return (
    <>
      <PageHeader
        eyebrow="Consola SobaCare › Serviços clínicos"
        title="Especialidades Médicas"
        description="Especialidades disponíveis para marcação, local de atendimento, duração das consultas e preçário em Kwanzas (AOA)."
        actions={
          isAdmin ? (
            <Button onClick={() => abrir()}>
              <Plus className="size-4" /> Nova especialidade
            </Button>
          ) : null
        }
      />
      <Card className="mb-6 py-0">
        <CardContent className="p-4">
          <div className="relative max-w-md">
            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input className="pl-9" placeholder="Filtrar por nome da especialidade ou código…" value={pesquisa} onChange={(e) => setPesquisa(e.target.value)} />
          </div>
        </CardContent>
      </Card>
      {isPending ? (
        <TableSkeleton />
      ) : !visiveis.length ? (
        <Card>
          <EmptyState icon={BookOpen} titulo="Sem especialidades" descricao="Active as especialidades que a instituição oferece para poder associar médicos e horários." />
        </Card>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {visiveis.map((o) => (
            <Card key={o.id} className="gap-0 py-0">
              <CardContent className="space-y-4 p-5">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <p className="text-lg font-semibold">{o.especialidade.nome}</p>
                    <p className="text-xs text-muted-foreground">{o.especialidade.codigo}</p>
                  </div>
                  <StatusBadge tom={o.activa ? "success" : "neutral"}>{o.activa ? "Activa" : "Suspensa"}</StatusBadge>
                </div>
                <dl className="grid grid-cols-2 gap-y-1.5 text-sm">
                  <dt className="text-muted-foreground">Médicos activos:</dt>
                  <dd className="text-right font-semibold">
                    {o.medicos_activos} {o.medicos_activos === 1 ? "especialista" : "especialistas"}
                  </dd>
                  <dt className="text-muted-foreground">Duração da consulta:</dt>
                  <dd className="text-right font-semibold">{o.duracao_consulta_min} min</dd>
                  <dt className="text-muted-foreground">Preço:</dt>
                  <dd className="text-right font-semibold">{formatarKz(o.preco)}</dd>
                  <dt className="text-muted-foreground">Local de atendimento:</dt>
                  <dd className="text-right font-semibold text-primary">{o.gabinete ?? "—"}</dd>
                </dl>
                {isAdmin ? (
                  <Button variant="outline" size="sm" className="w-full" onClick={() => abrir(o)}>
                    Editar
                  </Button>
                ) : null}
              </CardContent>
            </Card>
          ))}
        </div>
      )}
      <OfertaDialog oferta={editar} jaOferecidas={(ofertas ?? []).map((o) => o.especialidade.id)} open={aberto} onOpenChange={setAberto} />
    </>
  );
}
