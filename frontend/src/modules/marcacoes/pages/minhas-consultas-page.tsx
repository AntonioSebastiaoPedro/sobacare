"use client";

import { CalendarCheck, CalendarClock, CalendarX } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { toast } from "sonner";
import { ConfirmDialog } from "@/shared/components/confirm-dialog";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { PageHeader } from "@/shared/components/page-header";
import { Pagination } from "@/shared/components/pagination";
import { StatCard } from "@/shared/components/stat-card";
import { StatusBadge } from "@/shared/components/status-badge";
import { Button } from "@/shared/ui/button";
import { Card } from "@/shared/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { Tabs, TabsList, TabsTrigger } from "@/shared/ui/tabs";
import { Textarea } from "@/shared/ui/textarea";
import { useCancelarMinha, useMinhasMarcacoes, useReagendarMinha, useResumoUtente, type TipoLista } from "../api";
import { MinhaListaEspera } from "../components/lista-espera";
import { MarcacaoDetalhes } from "../components/marcacao-detalhes";
import { ReagendarDialog } from "../components/reagendar-dialog";
import { formatarConsulta } from "../components/vaga-picker";
import { ESTADOS_MARCACAO, MODALIDADES_CONSULTA, type Marcacao } from "../types";

export function MinhasConsultasPage() {
  const [tipo, setTipo] = useState<TipoLista>("proximas");
  const [page, setPage] = useState(1);
  const { data, isPending } = useMinhasMarcacoes(tipo, page);
  const { data: resumo } = useResumoUtente();
  const cancelar = useCancelarMinha();
  const reagendar = useReagendarMinha();
  const [detalhe, setDetalhe] = useState<Marcacao | null>(null);
  const [aCancelar, setACancelar] = useState<Marcacao | null>(null);
  const [aRemarcar, setARemarcar] = useState<Marcacao | null>(null);
  const [motivo, setMotivo] = useState("");

  return (
    <>
      <PageHeader
        eyebrow="Consultas / Agenda de cuidados"
        title="As Minhas Consultas"
        actions={
          <Button asChild>
            <Link href="/utente/consultas/nova">+ Nova Marcação</Link>
          </Button>
        }
      />
      <div className="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard label="Total de consultas" value={resumo?.total ?? "—"} hint="Histórico acumulado no portal" icon={CalendarCheck} />
        <StatCard label="Próximas consultas" value={resumo?.proximas ?? "—"} hint="Consultas activas para os próximos dias" icon={CalendarClock} />
        <StatCard label="Canceladas" value={resumo?.canceladas ?? "—"} icon={CalendarX} />
      </div>
      <Card className="gap-0 py-0">
        <div className="border-b p-4">
          <Tabs
            value={tipo}
            onValueChange={(v) => {
              setTipo(v as TipoLista);
              setPage(1);
            }}
          >
            <TabsList>
              <TabsTrigger value="proximas">Próximas Consultas</TabsTrigger>
              <TabsTrigger value="passadas">Consultas Passadas</TabsTrigger>
              <TabsTrigger value="canceladas">Canceladas</TabsTrigger>
            </TabsList>
          </Tabs>
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : !data?.data.length ? (
          <EmptyState icon={CalendarClock} titulo="Sem consultas nesta lista" accao={tipo === "proximas" ? <Button asChild size="sm"><Link href="/utente/consultas/nova">Marcar consulta</Link></Button> : undefined} />
        ) : (
          <>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Data / hora</TableHead>
                  <TableHead>Especialidade</TableHead>
                  <TableHead>Médico</TableHead>
                  <TableHead>Clínica / posto</TableHead>
                  <TableHead>Modalidade</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead className="text-right">Acções</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.data.map((m) => (
                  <TableRow key={m.id}>
                    <TableCell className="font-medium">{formatarConsulta(m.inicio)}</TableCell>
                    <TableCell>{m.especialidade.nome}</TableCell>
                    <TableCell>{m.medico.nome}</TableCell>
                    <TableCell className="text-sm">
                      {m.instituicao.nome}
                      {m.unidade?.nome ? <span className="block text-xs text-muted-foreground">{m.unidade.nome}</span> : null}
                    </TableCell>
                    <TableCell className="text-sm">{MODALIDADES_CONSULTA[m.modalidade]}</TableCell>
                    <TableCell>
                      <StatusBadge tom={ESTADOS_MARCACAO[m.estado].tom}>{ESTADOS_MARCACAO[m.estado].label}</StatusBadge>
                      {m.confirmar_ate ? (
                        <span className="mt-1 block text-xs text-muted-foreground">
                          Resposta até {new Date(m.confirmar_ate).toLocaleString("pt-AO", { timeZone: "Africa/Luanda", dateStyle: "short", timeStyle: "short" })}
                        </span>
                      ) : null}
                    </TableCell>
                    <TableCell className="space-x-1 text-right whitespace-nowrap">
                      <Button variant="ghost" size="sm" onClick={() => setDetalhe(m)}>
                        Detalhes
                      </Button>
                      {tipo === "proximas" ? (
                        <>
                          <Button variant="ghost" size="sm" onClick={() => setARemarcar(m)}>
                            Remarcar
                          </Button>
                          <Button variant="ghost" size="sm" className="text-destructive" onClick={() => setACancelar(m)}>
                            Cancelar
                          </Button>
                        </>
                      ) : null}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
            <Pagination meta={data.meta} onPage={setPage} nome="consultas" />
          </>
        )}
      </Card>

      {detalhe ? <MarcacaoDetalhes marcacao={detalhe} onClose={() => setDetalhe(null)} /> : null}
      {aRemarcar ? (
        <ReagendarDialog
          marcacao={aRemarcar}
          pendente={reagendar.isPending}
          onClose={() => setARemarcar(null)}
          onReagendar={(inicio, feito) => reagendar.mutate({ id: aRemarcar.id, inicio }, { onSuccess: feito, onError: (e) => toast.error(e.message) })}
        />
      ) : null}
      <MinhaListaEspera />
      <ConfirmDialog
        open={aCancelar !== null}
        onOpenChange={(o) => !o && setACancelar(null)}
        titulo="Cancelar esta consulta?"
        descricao={aCancelar ? `${aCancelar.especialidade.nome} com ${aCancelar.medico.nome}, ${formatarConsulta(aCancelar.inicio)}.` : undefined}
        confirmar="Cancelar consulta"
        destrutivo
        pendente={cancelar.isPending}
        onConfirm={() =>
          aCancelar &&
          cancelar.mutate(
            { id: aCancelar.id, motivo: motivo || undefined },
            {
              onSuccess: () => {
                toast.success("Consulta cancelada.");
                setACancelar(null);
                setMotivo("");
              },
              onError: (e) => toast.error(e.message),
            },
          )
        }
      >
        <Textarea placeholder="Motivo (opcional)" rows={2} value={motivo} onChange={(e) => setMotivo(e.target.value)} />
      </ConfirmDialog>
    </>
  );
}
