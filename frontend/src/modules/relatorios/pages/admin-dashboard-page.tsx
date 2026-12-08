"use client";

import { AlertTriangle, Building2, CalendarCheck, CheckCircle2, Download, Plus, Stethoscope, Users } from "lucide-react";
import Link from "next/link";
import { toast } from "sonner";
import { PLANOS } from "@/modules/instituicoes/types";
import { descarregarFicheiro } from "@/shared/api/download";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useDashboardGlobal } from "../api";
import { BarrasHorizontais, ColunasPorDia } from "../components/barras";

const MODOS: Record<string, string> = { standalone: "Standalone", api: "Integração API", hibrido: "Híbrido" };

function variacao(actual: number, anterior: number) {
  if (anterior === 0) return actual > 0 ? "novo período" : "—";
  const v = Math.round(((actual - anterior) / anterior) * 100);
  return `${v >= 0 ? "+" : ""}${v}% vs 30 dias anteriores`;
}

export function AdminDashboardPage() {
  const { data } = useDashboardGlobal();

  return (
    <>
      <PageHeader
        eyebrow="Principal › Dashboard global"
        title="Dashboard Global Super-Admin"
        description="Visão executiva agregada de instituições, utentes, corpo clínico e consultas da rede SobaCare em Angola."
        actions={
          <>
            <Button
              variant="outline"
              onClick={() => descarregarFicheiro("admin/relatorios/instituicoes.csv", "sobacare-instituicoes.csv").catch((e) => toast.error(e.message))}
            >
              <Download className="size-4" /> Exportar relatório geral (CSV)
            </Button>
            <Button asChild>
              <Link href="/admin/instituicoes/nova">
                <Plus className="size-4" /> Registar Nova Instituição
              </Link>
            </Button>
          </>
        }
      />
      {!data ? (
        <TableSkeleton />
      ) : (
        <>
          <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Hospitais & clínicas credenciadas" value={data.cartoes.instituicoes_activas} hint={<>+{data.cartoes.instituicoes_novas_30d} nos últimos 30 dias · {data.cartoes.instituicoes_pendentes} pendentes</>} icon={Building2} />
            <StatCard label="Utentes na rede" value={data.cartoes.utentes.toLocaleString("pt-AO")} hint={`+${data.cartoes.utentes_novos_30d} nos últimos 30 dias`} icon={Users} />
            <StatCard label="Corpo clínico activo" value={`${data.cartoes.medicos_activos} médicos`} hint={`${data.cartoes.especialidades} especialidades no catálogo`} icon={Stethoscope} />
            <StatCard label="Consultas marcadas (30 dias)" value={data.cartoes.consultas_30d} hint={variacao(data.cartoes.consultas_30d, data.cartoes.consultas_30d_anteriores)} icon={CalendarCheck} />
          </div>

          <div className="mb-6 grid gap-6 xl:grid-cols-[1fr_360px]">
            <Card>
              <CardHeader className="flex flex-row items-center justify-between">
                <CardTitle>Consultas marcadas por dia</CardTitle>
                <span className="text-xs text-muted-foreground">últimos 30 dias</span>
              </CardHeader>
              <CardContent>
                <ColunasPorDia serie={data.consultas_por_dia} />
                <div className="mt-4 grid grid-cols-2 gap-4 border-t pt-4 text-sm md:grid-cols-4">
                  <div>
                    <p className="text-muted-foreground">Taxa de cancelamento</p>
                    <p className={cn("text-xl font-bold", data.kpis.taxa_cancelamento > 15 && "text-destructive")}>{data.kpis.taxa_cancelamento}%</p>
                    <p className="text-xs text-muted-foreground">meta &lt; 15%</p>
                  </div>
                  <div>
                    <p className="text-muted-foreground">Tempo até confirmação</p>
                    <p className={cn("text-xl font-bold", (data.kpis.horas_ate_confirmacao ?? 0) > 24 && "text-destructive")}>
                      {data.kpis.horas_ate_confirmacao === null ? "—" : `${data.kpis.horas_ate_confirmacao} h`}
                    </p>
                    <p className="text-xs text-muted-foreground">meta &lt; 24 h</p>
                  </div>
                  <div>
                    <p className="text-muted-foreground">Pelo portal do utente</p>
                    <p className="text-xl font-bold">{data.kpis.pelo_portal}</p>
                  </div>
                  <div>
                    <p className="text-muted-foreground">Teleconsultas</p>
                    <p className="text-xl font-bold">{data.kpis.teleconsultas}</p>
                  </div>
                </div>
              </CardContent>
            </Card>
            <Card className="h-fit">
              <CardHeader>
                <CardTitle className="flex items-center justify-between">
                  Alertas <StatusBadge tom={data.alertas.some((a) => a.tipo === "critico") ? "danger" : "neutral"}>Prioritário</StatusBadge>
                </CardTitle>
              </CardHeader>
              <CardContent className="space-y-3">
                {data.alertas.map((a) => (
                  <div
                    key={a.titulo}
                    className={cn(
                      "rounded-lg border p-3 text-sm",
                      a.tipo === "critico" && "border-red-200 bg-red-50 text-red-800",
                      a.tipo === "aviso" && "border-amber-200 bg-amber-50 text-amber-800",
                      a.tipo === "ok" && "border-emerald-200 bg-emerald-50 text-emerald-800",
                    )}
                  >
                    <p className="flex items-center gap-2 font-semibold">
                      {a.tipo === "ok" ? <CheckCircle2 className="size-4" /> : <AlertTriangle className="size-4" />} {a.titulo}
                    </p>
                    <p className="mt-1">{a.texto}</p>
                  </div>
                ))}
                <Button variant="outline" className="w-full" asChild>
                  <Link href="/admin/instituicoes">Gerir instituições</Link>
                </Button>
              </CardContent>
            </Card>
          </div>

          <div className="grid gap-6 xl:grid-cols-[1fr_360px]">
            <Card className="gap-0 py-0">
              <CardHeader className="py-4">
                <CardTitle>Distribuição e desempenho da rede hospitalar</CardTitle>
              </CardHeader>
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Instituição & província</TableHead>
                    <TableHead>Plano SaaS</TableHead>
                    <TableHead>Conectividade</TableHead>
                    <TableHead className="text-right">Consultas (30 dias)</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {data.top_instituicoes.length === 0 ? (
                    <TableRow>
                      <TableCell colSpan={4} className="text-center text-sm text-muted-foreground">
                        Ainda sem consultas nos últimos 30 dias.
                      </TableCell>
                    </TableRow>
                  ) : (
                    data.top_instituicoes.map((i) => (
                      <TableRow key={i.id}>
                        <TableCell>
                          <p className="font-semibold">{i.nome}</p>
                          <p className="text-xs text-muted-foreground">{i.provincia}</p>
                        </TableCell>
                        <TableCell>{i.plano ? <StatusBadge tom="primary">{PLANOS[i.plano as keyof typeof PLANOS]}</StatusBadge> : "—"}</TableCell>
                        <TableCell className="text-sm">{i.modo ? MODOS[i.modo] : "—"}</TableCell>
                        <TableCell className="text-right font-semibold">{i.consultas}</TableCell>
                      </TableRow>
                    ))
                  )}
                </TableBody>
              </Table>
            </Card>
            <Card className="h-fit">
              <CardHeader>
                <CardTitle>Instituições activas por plano</CardTitle>
              </CardHeader>
              <CardContent className="space-y-6">
                <BarrasHorizontais itens={Object.entries(data.activas_por_plano).map(([p, total]) => ({ nome: PLANOS[p as keyof typeof PLANOS] ?? p, total }))} />
                <div>
                  <p className="mb-2 text-sm font-semibold">Por conectividade</p>
                  <BarrasHorizontais itens={Object.entries(data.activas_por_modo).map(([m, total]) => ({ nome: MODOS[m] ?? m, total }))} />
                </div>
              </CardContent>
            </Card>
          </div>
        </>
      )}
    </>
  );
}
