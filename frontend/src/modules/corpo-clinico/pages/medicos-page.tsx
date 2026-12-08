"use client";

import { Plus, Search, Stethoscope, UserCheck, Users, Video } from "lucide-react";
import Link from "next/link";
import { useDeferredValue, useState } from "react";
import { useHorarios } from "@/modules/agenda/api";
import { diaIso } from "@/modules/agenda/types";
import { useUnidades } from "@/modules/instituicoes/api";
import { useTenant } from "@/modules/instituicoes/components/tenant-provider";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useMedicos, useOfertas } from "../api";
import { MedicoDialog } from "../components/medico-dialog";

export function MedicosPage() {
  const { isAdmin } = useTenant();
  const [pesquisa, setPesquisa] = useState("");
  const [especialidade, setEspecialidade] = useState("");
  const pesquisaAdiada = useDeferredValue(pesquisa);
  const { data, isPending } = useMedicos({ pesquisa: pesquisaAdiada || undefined, especialidade_id: especialidade || undefined });
  const { data: todos } = useMedicos();
  const { data: ofertas = [] } = useOfertas();
  const { data: unidades = [] } = useUnidades();
  const { data: horarios = [] } = useHorarios();
  const [aberto, setAberto] = useState(false);

  const hoje = diaIso(new Date());
  const turnosHoje = new Map<string, string[]>();
  for (const h of horarios.filter((h) => h.activo && h.dia_semana === hoje)) {
    turnosHoje.set(h.medico_id, [...(turnosHoje.get(h.medico_id) ?? []), `${h.hora_inicio}–${h.hora_fim}`]);
  }
  const lista = todos?.data ?? [];
  const activos = lista.filter((m) => m.activo);
  const emServico = activos.filter((m) => turnosHoje.has(m.id)).length;
  const nomeUnidade = (id: string | null) => unidades.find((u) => u.id === id)?.nome ?? "—";

  return (
    <>
      <PageHeader
        eyebrow="Gestão hospitalar / Médicos & escalas"
        title="Gestão de Médicos e Agenda de Serviço"
        description="Corpo clínico credenciado, especialidades, vínculo e escalas de atendimento."
        actions={
          isAdmin ? (
            <Button onClick={() => setAberto(true)}>
              <Plus className="size-4" /> Registar médico
            </Button>
          ) : null
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Corpo clínico activo" value={activos.length} hint="Médicos registados e activos" icon={Users} />
        <StatCard
          label="Em serviço hoje"
          value={emServico}
          hint={<span className="text-primary">{activos.length ? Math.round((emServico / activos.length) * 100) : 0}% com turno hoje</span>}
          icon={UserCheck}
        />
        <StatCard label="Teleconsulta" value={activos.filter((m) => m.aceita_teleconsulta).length} hint="Médicos com atendimento remoto" icon={Video} />
      </div>
      <Card className="gap-0 py-0">
        <div className="flex flex-col gap-3 border-b p-4 md:flex-row md:items-center md:justify-between">
          <h2 className="font-semibold">Corpo Clínico & Escalas Activas</h2>
          <div className="flex flex-col gap-2 sm:flex-row">
            <div className="relative">
              <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
              <Input className="pl-9 sm:w-64" placeholder="Nome ou n.º de ordem…" value={pesquisa} onChange={(e) => setPesquisa(e.target.value)} />
            </div>
            <NativeSelect className="sm:w-56" value={especialidade} onChange={(e) => setEspecialidade(e.target.value)}>
              <option value="">Todas as especialidades</option>
              {ofertas.map((o) => (
                <option key={o.especialidade.id} value={o.especialidade.id}>
                  {o.especialidade.nome}
                </option>
              ))}
            </NativeSelect>
          </div>
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : !data?.data.length ? (
          <EmptyState icon={Stethoscope} titulo="Nenhum médico encontrado" />
        ) : (
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Nome</TableHead>
                <TableHead>N.º ordem</TableHead>
                <TableHead>Especialidade</TableHead>
                <TableHead>Vínculo</TableHead>
                <TableHead>Unidade</TableHead>
                <TableHead>Turno hoje</TableHead>
                <TableHead>Estado</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.data.map((m) => (
                <TableRow key={m.id}>
                  <TableCell>
                    <Link href={`/instituicao/medicos/${m.id}`} className="font-semibold hover:text-primary hover:underline">
                      {m.nome}
                    </Link>
                  </TableCell>
                  <TableCell className="text-sm text-muted-foreground">{m.numero_ordem ?? "—"}</TableCell>
                  <TableCell className="text-sm">{m.especialidades.map((e) => e.nome).join(", ")}</TableCell>
                  <TableCell className="text-sm text-muted-foreground">{m.vinculo_label}</TableCell>
                  <TableCell className="text-sm">{nomeUnidade(m.unidade_id)}</TableCell>
                  <TableCell className="text-sm">{turnosHoje.get(m.id)?.join(", ") ?? <span className="text-muted-foreground">Folga</span>}</TableCell>
                  <TableCell>
                    <StatusBadge tom={m.activo ? "success" : "neutral"}>{m.activo ? "Activo" : "Inactivo"}</StatusBadge>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        )}
      </Card>
      <MedicoDialog open={aberto} onOpenChange={setAberto} />
    </>
  );
}
