"use client";

import { FileUp, GitMerge, HeartPulse, Pencil, Plus, Search, ShieldCheck, UserPlus, Users } from "lucide-react";
import { useDeferredValue, useState } from "react";
import { useMarcacoesInstituicao, useUltimasConsultas } from "@/modules/marcacoes/api";
import { ESTADOS_MARCACAO } from "@/modules/marcacoes/types";
import { useTenant } from "@/modules/instituicoes/components/tenant-provider";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { Pagination } from "@/shared/components/pagination";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useEstatisticasPacientes, usePacienteInstituicao, usePacientesInstituicao, type Paciente } from "../api";
import { DuplicadosDialog } from "../components/duplicados-dialog";
import { ImportarCsvDialog } from "../components/importar-csv-dialog";
import { PacienteRecepcaoDialog } from "../components/paciente-recepcao-dialog";

export function RegistoCentralPage() {
  const { papel, isAdmin } = useTenant();
  const [pesquisa, setPesquisa] = useState("");
  const [page, setPage] = useState(1);
  const { data, isPending } = usePacientesInstituicao(useDeferredValue(pesquisa), page);
  const { data: estatisticas } = useEstatisticasPacientes();
  const { data: ultimas } = useUltimasConsultas((data?.data ?? []).map((p) => p.id));
  const [activoId, setActivoId] = useState<string | null>(null);
  const [dialogo, setDialogo] = useState<{ paciente?: Paciente } | null>(null);
  const [importar, setImportar] = useState(false);
  const [duplicados, setDuplicados] = useState(false);
  const podeRegistar = papel !== "medico";
  const activo = activoId ?? data?.data[0]?.id ?? null;

  return (
    <>
      <PageHeader
        eyebrow="Recepção / Registo central"
        title="Registo Central de Pacientes"
        description="Pacientes atendidos ou registados na instituição. As fichas de utentes com conta são mantidas pelo próprio utente."
        actions={
          <>
            {isAdmin ? (
              <>
                <Button variant="outline" onClick={() => setDuplicados(true)}>
                  <GitMerge className="size-4" /> Duplicados
                </Button>
                <Button variant="outline" onClick={() => setImportar(true)}>
                  <FileUp className="size-4" /> Importar Base CSV
                </Button>
              </>
            ) : null}
            {podeRegistar ? (
              <Button onClick={() => setDialogo({})}>
                <Plus className="size-4" /> Registar Novo Paciente
              </Button>
            ) : null}
          </>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Total cadastrados" value={estatisticas?.total ?? "—"} hint="Fichas activas na instituição" icon={Users} />
        <StatCard label="Novas admissões" value={estatisticas?.novos_24h ?? "—"} hint={<span className="text-primary">Nas últimas 24 horas</span>} icon={UserPlus} />
        <StatCard label="Cobertura convénios" value={estatisticas ? `${estatisticas.cobertura_convenios}%` : "—"} hint="ENSA, Saham, Unitel e outros" icon={ShieldCheck} />
      </div>
      <div className="grid gap-6 xl:grid-cols-[1fr_380px]">
        <Card className="gap-0 py-0">
          <div className="border-b p-4">
            <div className="relative max-w-md">
              <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
              <Input
                className="pl-9"
                placeholder="Pesquisar por B.I., nome, processo ou telefone…"
                value={pesquisa}
                onChange={(e) => {
                  setPesquisa(e.target.value);
                  setPage(1);
                }}
              />
            </div>
          </div>
          {isPending ? (
            <TableSkeleton />
          ) : !data?.data.length ? (
            <EmptyState icon={Users} titulo="Nenhum paciente encontrado" />
          ) : (
            <>
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Processo</TableHead>
                    <TableHead>Nome do utente</TableHead>
                    <TableHead>N.º B.I.</TableHead>
                    <TableHead>Idade/Sexo</TableHead>
                    <TableHead>Convénio</TableHead>
                    <TableHead>Últ. consulta</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {data.data.map((p) => {
                    const ultima = ultimas?.[p.id];
                    return (
                      <TableRow key={p.id} onClick={() => setActivoId(p.id)} className={cn("cursor-pointer", activo === p.id && "bg-accent/60")}>
                        <TableCell className="font-semibold">{p.processo}</TableCell>
                        <TableCell className="font-medium">{p.nome}</TableCell>
                        <TableCell className="text-sm text-muted-foreground">{p.bi ?? "—"}</TableCell>
                        <TableCell className="text-sm">{[p.idade, p.sexo].filter((v) => v !== null).join(" / ") || "—"}</TableCell>
                        <TableCell className="text-sm">{p.convenio ?? "Particular"}</TableCell>
                        <TableCell className="text-sm text-muted-foreground">{ultima ? `${formatarData(ultima.inicio)} • ${ultima.especialidade.nome}` : "—"}</TableCell>
                      </TableRow>
                    );
                  })}
                </TableBody>
              </Table>
              <Pagination meta={data.meta} onPage={setPage} nome="pacientes" />
            </>
          )}
        </Card>
        <FichaActiva pacienteId={activo} onEditar={(p) => setDialogo({ paciente: p })} podeEditar={podeRegistar} />
      </div>
      {importar ? <ImportarCsvDialog onClose={() => setImportar(false)} /> : null}
      {duplicados ? <DuplicadosDialog onClose={() => setDuplicados(false)} /> : null}
      {dialogo ? <PacienteRecepcaoDialog paciente={dialogo.paciente} onClose={() => setDialogo(null)} onGuardado={(p) => setActivoId(p.id)} /> : null}
    </>
  );
}

function FichaActiva({ pacienteId, onEditar, podeEditar }: { pacienteId: string | null; onEditar: (p: Paciente) => void; podeEditar: boolean }) {
  const { data: paciente } = usePacienteInstituicao(pacienteId);
  const { data: historico } = useMarcacoesInstituicao({ paciente_id: pacienteId ?? undefined }, !!pacienteId);

  return (
    <Card className="h-fit">
      <CardHeader>
        <CardTitle>Ficha Activa de Utente</CardTitle>
        <p className="text-sm text-muted-foreground">Último processo seleccionado</p>
      </CardHeader>
      <CardContent className="space-y-5">
        {!paciente ? (
          <EmptyState icon={HeartPulse} titulo="Seleccione um paciente" />
        ) : (
          <>
            <div className="space-y-1 rounded-lg bg-muted p-4 text-sm">
              <div className="flex items-start justify-between">
                <p className="text-base font-semibold">{paciente.nome}</p>
                {podeEditar && !paciente.gerida_pelo_utente ? (
                  <button aria-label="Corrigir ficha" onClick={() => onEditar(paciente)} className="text-muted-foreground hover:text-foreground">
                    <Pencil className="size-4" />
                  </button>
                ) : null}
              </div>
              <p className="text-muted-foreground">
                {paciente.processo} · B.I.: {paciente.bi ?? "—"}
              </p>
              <p className="text-muted-foreground">Contacto: {paciente.telefone ?? "—"}</p>
              {paciente.titular_nome ? <p className="text-muted-foreground">Dependente de {paciente.titular_nome}</p> : null}
              {paciente.gerida_pelo_utente ? <StatusBadge tom="info">Utente com conta SobaCare</StatusBadge> : null}
            </div>
            <div>
              <p className="mb-2 text-xs font-semibold uppercase text-muted-foreground">Histórico na instituição</p>
              {!historico?.data.length ? (
                <p className="text-sm text-muted-foreground">Sem consultas registadas.</p>
              ) : (
                <ul className="space-y-3">
                  {historico.data.slice(0, 6).map((m) => (
                    <li key={m.id} className="text-sm">
                      <p className="text-xs font-semibold text-primary">{formatarData(m.inicio)}</p>
                      <p className="font-medium">
                        {m.especialidade.nome} · {m.medico.nome}
                      </p>
                      <StatusBadge tom={ESTADOS_MARCACAO[m.estado].tom}>{ESTADOS_MARCACAO[m.estado].label}</StatusBadge>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </>
        )}
      </CardContent>
    </Card>
  );
}
