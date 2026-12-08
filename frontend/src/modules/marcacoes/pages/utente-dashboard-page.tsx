"use client";

import { CalendarCheck, CalendarClock, CalendarX } from "lucide-react";
import Link from "next/link";
import { useEu } from "@/modules/identidade/api";
import { EmptyState } from "@/shared/components/empty-state";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { useMinhasMarcacoes, useResumoUtente } from "../api";
import { formatarConsulta } from "../components/vaga-picker";
import { ESTADOS_MARCACAO } from "../types";

export function UtenteDashboardPage() {
  const { data: eu } = useEu();
  const { data: resumo } = useResumoUtente();
  const { data: proximas } = useMinhasMarcacoes("proximas");

  return (
    <>
      <PageHeader
        eyebrow="Principal"
        title={`Olá, ${eu?.nome.split(" ")[0] ?? ""}`}
        description="As suas consultas, a sua família e os seus lembretes num só lugar."
        actions={
          <Button asChild>
            <Link href="/utente/consultas/nova">+ Nova Marcação</Link>
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 md:grid-cols-3">
        <StatCard label="Próximas consultas" value={resumo?.proximas ?? "—"} hint="Consultas activas" icon={CalendarClock} />
        <StatCard label="Total de consultas" value={resumo?.total ?? "—"} hint="Histórico acumulado no portal" icon={CalendarCheck} />
        <StatCard label="Canceladas" value={resumo?.canceladas ?? "—"} icon={CalendarX} />
      </div>
      <Card>
        <CardHeader>
          <CardTitle>Próximas consultas</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3">
          {!proximas?.data.length ? (
            <EmptyState icon={CalendarClock} titulo="Não tem consultas marcadas" accao={<Button asChild size="sm"><Link href="/utente/consultas/nova">Marcar agora</Link></Button>} />
          ) : (
            proximas.data.slice(0, 4).map((m) => (
              <div key={m.id} className="flex items-center justify-between gap-4 rounded-lg border p-3">
                <div>
                  <p className="font-semibold">
                    {m.especialidade.nome} · {m.medico.nome}
                  </p>
                  <p className="text-sm text-muted-foreground">
                    {formatarConsulta(m.inicio)} · {m.instituicao.nome}
                  </p>
                </div>
                <StatusBadge tom={ESTADOS_MARCACAO[m.estado].tom}>{ESTADOS_MARCACAO[m.estado].label}</StatusBadge>
              </div>
            ))
          )}
        </CardContent>
      </Card>
    </>
  );
}
