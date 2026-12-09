"use client";

import { History, Printer } from "lucide-react";
import { useState } from "react";
import { useMeusPacientes } from "@/modules/pacientes/api";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { Pagination } from "@/shared/components/pagination";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { useMinhasMarcacoes } from "../api";
import { ESTADOS_MARCACAO } from "../types";

/** Histórico clínico integrado (consultas passadas da família). Exames e receitas chegam em fases seguintes. */
export function HistoricoPage() {
  const [page, setPage] = useState(1);
  const [pacienteId, setPacienteId] = useState("");
  const { data, isPending } = useMinhasMarcacoes("passadas", page);
  const { data: pacientes } = useMeusPacientes();
  const lista = (data?.data ?? []).filter((m) => !pacienteId || m.paciente.id === pacienteId);
  // A família actual mais quem já saiu dela (dependentes arquivados continuam com o seu histórico).
  const pessoas = [
    ...(pacientes ?? []).map((p) => ({ id: p.id, nome: p.nome })),
    ...(data?.data ?? [])
      .map((m) => m.paciente)
      .filter((p, i, todos) => !(pacientes ?? []).some((a) => a.id === p.id) && todos.findIndex((o) => o.id === p.id) === i)
      .map((p) => ({ id: p.id, nome: `${p.nome} (já não faz parte da família)` })),
  ];
  const ultima = data?.data[0];

  return (
    <>
      <PageHeader
        eyebrow="Histórico / Saúde do paciente"
        title="Histórico Clínico Integrado"
        description="Consultas realizadas por si e pelos seus dependentes na rede SobaCare."
        actions={
          <Button variant="outline" onClick={() => window.print()}>
            <Printer className="size-4" /> Imprimir histórico
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 md:grid-cols-2">
        <StatCard label="Total de registos" value={data?.meta.total ?? "—"} hint="Consultas no histórico" icon={History} />
        <StatCard label="Último registo" value={ultima ? formatarData(ultima.inicio) : "—"} hint={ultima ? `${ultima.medico.nome} · ${ultima.especialidade.nome}` : undefined} />
      </div>
      <Card className="gap-0 py-0">
        <div className="flex items-center justify-between gap-3 border-b p-4 print:hidden">
          <p className="text-sm text-muted-foreground">Receitas, exames e internamentos ficam disponíveis numa próxima fase.</p>
          <NativeSelect className="w-56" value={pacienteId} onChange={(e) => setPacienteId(e.target.value)}>
            <option value="">Toda a família</option>
            {pessoas.map((p) => (
              <option key={p.id} value={p.id}>
                {p.nome}
              </option>
            ))}
          </NativeSelect>
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : lista.length === 0 ? (
          <EmptyState icon={History} titulo="Sem registos no histórico" />
        ) : (
          <CardContent className="p-4">
            <ol className="relative space-y-6 border-l pl-6">
              {lista.map((m) => (
                <li key={m.id}>
                  <span className="absolute -left-1.5 mt-1.5 size-3 rounded-full border-2 border-background bg-primary" />
                  <div className="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                      <p className="text-xs font-semibold uppercase text-primary">{formatarData(m.inicio)} · Consulta</p>
                      <p className="font-semibold">
                        {m.especialidade.nome} — {m.medico.nome}
                        {m.paciente.id !== pacientes?.find((p) => p.titular)?.id ? <span className="font-normal text-muted-foreground"> ({m.paciente.nome})</span> : null}
                      </p>
                      <p className="text-sm text-muted-foreground">
                        {m.instituicao.nome}
                        {m.unidade?.nome ? ` – ${m.unidade.nome}` : ""}
                      </p>
                      {m.observacoes ? <p className="mt-1 text-sm">{m.observacoes}</p> : null}
                    </div>
                    <StatusBadge tom={ESTADOS_MARCACAO[m.estado].tom}>{ESTADOS_MARCACAO[m.estado].label}</StatusBadge>
                  </div>
                </li>
              ))}
            </ol>
          </CardContent>
        )}
        {data ? <Pagination meta={data.meta} onPage={setPage} nome="registos" /> : null}
      </Card>
    </>
  );
}
