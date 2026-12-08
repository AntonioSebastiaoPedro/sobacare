"use client";

import { format, subDays } from "date-fns";
import { CalendarCheck, Clock, Download, Percent, Video } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { ESTADOS_MARCACAO, type EstadoMarcacao } from "@/modules/marcacoes/types";
import { descarregarFicheiro } from "@/shared/api/download";
import { Field } from "@/shared/components/field";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { useRelatorioInstituicao } from "../api";
import { BarrasHorizontais, ColunasPorDia } from "../components/barras";

export function RelatoriosInstituicaoPage() {
  const [de, setDe] = useState(() => format(subDays(new Date(), 29), "yyyy-MM-dd"));
  const [ate, setAte] = useState(() => format(new Date(), "yyyy-MM-dd"));
  const { data } = useRelatorioInstituicao(de, ate);
  const [aExportar, setAExportar] = useState(false);

  const exportar = async () => {
    setAExportar(true);
    try {
      await descarregarFicheiro("instituicao/relatorios/consultas.csv", `consultas-${de}-a-${ate}.csv`, { de, ate });
    } catch (e) {
      toast.error((e as Error).message);
    } finally {
      setAExportar(false);
    }
  };

  return (
    <>
      <PageHeader
        eyebrow="Gestão hospitalar"
        title="Relatórios"
        description="Indicadores de marcações da instituição no período (pela data da consulta)."
        actions={
          <Button variant="outline" onClick={exportar} disabled={aExportar || !data?.exportacao_disponivel} title={data && !data.exportacao_disponivel ? "Disponível a partir do plano ESSENTIAL" : undefined}>
            <Download className="size-4" /> {data && !data.exportacao_disponivel ? "Exportar (plano ESSENTIAL)" : "Exportar CSV"}
          </Button>
        }
      />
      <Card className="mb-6 py-0">
        <CardContent className="flex flex-wrap items-end gap-4 p-4">
          <Field label="De" htmlFor="ri-de">
            <Input id="ri-de" type="date" value={de} onChange={(e) => setDe(e.target.value)} />
          </Field>
          <Field label="Até" htmlFor="ri-ate">
            <Input id="ri-ate" type="date" value={ate} onChange={(e) => setAte(e.target.value)} />
          </Field>
        </CardContent>
      </Card>
      {!data ? (
        <TableSkeleton />
      ) : (
        <>
          <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Consultas no período" value={data.total} icon={CalendarCheck} />
            <StatCard label="Taxa de cancelamento" value={`${data.taxa_cancelamento}%`} hint="meta < 15%" icon={Percent} />
            <StatCard label="Tempo até confirmação" value={data.horas_ate_confirmacao === null ? "—" : `${data.horas_ate_confirmacao} h`} hint="pedidos do portal · meta < 24 h" icon={Clock} />
            <StatCard label="Teleconsultas" value={data.por_modalidade.teleconsulta ?? 0} hint={`${data.por_canal.portal_utente ?? 0} marcadas pelo portal`} icon={Video} />
          </div>
          <div className="grid gap-6 xl:grid-cols-3">
            <Card className="xl:col-span-2">
              <CardHeader>
                <CardTitle>Consultas por dia</CardTitle>
              </CardHeader>
              <CardContent>
                <ColunasPorDia serie={Object.entries(data.por_dia).map(([dia, total]) => ({ dia, total }))} />
              </CardContent>
            </Card>
            <Card>
              <CardHeader>
                <CardTitle>Por estado</CardTitle>
              </CardHeader>
              <CardContent>
                <BarrasHorizontais itens={Object.entries(data.por_estado).map(([e, total]) => ({ nome: ESTADOS_MARCACAO[e as EstadoMarcacao]?.label ?? e, total }))} />
              </CardContent>
            </Card>
            <Card>
              <CardHeader>
                <CardTitle>Por especialidade</CardTitle>
              </CardHeader>
              <CardContent>
                <BarrasHorizontais itens={data.por_especialidade} />
              </CardContent>
            </Card>
            <Card className="xl:col-span-2">
              <CardHeader>
                <CardTitle>Por médico</CardTitle>
              </CardHeader>
              <CardContent>
                <BarrasHorizontais itens={data.por_medico} />
              </CardContent>
            </Card>
          </div>
        </>
      )}
    </>
  );
}
