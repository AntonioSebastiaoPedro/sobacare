"use client";

import { format } from "date-fns";
import { CalendarCheck, CircleX, ClipboardList, Clock } from "lucide-react";
import Link from "next/link";
import { useTenant } from "@/modules/instituicoes/components/tenant-provider";
import { EmptyState } from "@/shared/components/empty-state";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { useMarcacoesInstituicao, useResumoDia } from "../api";
import { ESTADOS_MARCACAO } from "../types";

export function PainelInstituicaoPage() {
  const { pertenca } = useTenant();
  const hoje = format(new Date(), "yyyy-MM-dd");
  const { data: resumo } = useResumoDia(hoje);
  const { data: pendentes } = useMarcacoesInstituicao({ estado: "pendente" });
  const { data: doDia } = useMarcacoesInstituicao({ data: hoje });

  return (
    <>
      <PageHeader eyebrow="Principal" title="Painel de Controlo" description={`${pertenca.instituicao.nome} — resumo das marcações de hoje.`} />
      <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Consultas para hoje" value={resumo?.total ?? "—"} icon={ClipboardList} />
        <StatCard label="Confirmadas" value={resumo?.confirmada ?? "—"} icon={CalendarCheck} />
        <StatCard label="Em espera" value={resumo?.pendente ?? "—"} icon={Clock} />
        <StatCard label="Canceladas" value={resumo?.cancelada ?? "—"} icon={CircleX} />
      </div>
      <div className="grid gap-6 xl:grid-cols-2">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Pedidos por confirmar</CardTitle>
            <Button asChild variant="outline" size="sm">
              <Link href="/instituicao/consultas">Ver consultas</Link>
            </Button>
          </CardHeader>
          <CardContent className="space-y-2">
            {!pendentes?.data.length ? (
              <EmptyState icon={Clock} titulo="Nenhum pedido pendente" />
            ) : (
              pendentes.data.slice(0, 6).map((m) => (
                <div key={m.id} className="flex items-center justify-between rounded-lg border p-3 text-sm">
                  <div>
                    <p className="font-medium">{m.paciente.nome}</p>
                    <p className="text-muted-foreground">
                      {new Date(m.inicio).toLocaleString("pt-AO", { timeZone: "Africa/Luanda", dateStyle: "short", timeStyle: "short" })} · {m.medico.nome}
                    </p>
                    {m.confirmar_ate ? (
                      <p className="text-xs text-amber-700">
                        Confirma sozinha a {new Date(m.confirmar_ate).toLocaleString("pt-AO", { timeZone: "Africa/Luanda", dateStyle: "short", timeStyle: "short" })}
                      </p>
                    ) : null}
                  </div>
                  <StatusBadge tom="warning">Pendente</StatusBadge>
                </div>
              ))
            )}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>Hoje</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            {!doDia?.data.length ? (
              <EmptyState icon={ClipboardList} titulo="Sem consultas hoje" />
            ) : (
              doDia.data.slice(0, 8).map((m) => (
                <div key={m.id} className="flex items-center justify-between gap-3 rounded-lg border p-3 text-sm">
                  <span className="font-semibold text-primary">{m.inicio.slice(11, 16)}</span>
                  <span className="flex-1">
                    {m.paciente.nome} · <span className="text-muted-foreground">{m.medico.nome}</span>
                  </span>
                  <StatusBadge tom={ESTADOS_MARCACAO[m.estado].tom}>{ESTADOS_MARCACAO[m.estado].label}</StatusBadge>
                </div>
              ))
            )}
          </CardContent>
        </Card>
      </div>
    </>
  );
}
