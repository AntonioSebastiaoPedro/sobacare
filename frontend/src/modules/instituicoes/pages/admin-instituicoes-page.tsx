"use client";

import { Building2, MapPin, MoreHorizontal, Plus, Search } from "lucide-react";
import Link from "next/link";
import { useDeferredValue, useState } from "react";
import { toast } from "sonner";
import { iniciais } from "@/shared/layout/portal-shell";
import { ConfirmDialog } from "@/shared/components/confirm-dialog";
import { EmptyState } from "@/shared/components/empty-state";
import { Field } from "@/shared/components/field";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { Pagination } from "@/shared/components/pagination";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Card } from "@/shared/ui/card";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from "@/shared/ui/dropdown-menu";
import { Input } from "@/shared/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { Textarea } from "@/shared/ui/textarea";
import { useAlterarEstadoInstituicao, useAlterarPlano, useContagensInstituicoes, useInstituicoesAdmin, type FiltroInstituicoes } from "../api";
import { ESTADOS, MODOS, PLANOS, type EstadoInstituicao, type Instituicao, type ModoConectividade, type Plano } from "../types";

const SEPARADORES: { label: string; estado?: EstadoInstituicao; chave: "todas" | EstadoInstituicao }[] = [
  { label: "Todas", chave: "todas" },
  { label: "Pendentes", estado: "pendente", chave: "pendente" },
  { label: "Activas", estado: "activa", chave: "activa" },
  { label: "Suspensas", estado: "suspensa", chave: "suspensa" },
];

const ACCOES: Record<EstadoInstituicao, { para: EstadoInstituicao; label: string; motivo?: boolean; destrutivo?: boolean }[]> = {
  pendente: [
    { para: "activa", label: "Aprovar adesão" },
    { para: "rejeitada", label: "Rejeitar adesão", motivo: true, destrutivo: true },
  ],
  activa: [{ para: "suspensa", label: "Suspender", motivo: true, destrutivo: true }],
  suspensa: [{ para: "activa", label: "Reactivar" }],
  rejeitada: [{ para: "pendente", label: "Reabrir pedido" }],
};

type Accao = { instituicao: Instituicao; para: EstadoInstituicao; label: string; motivo?: boolean; destrutivo?: boolean };

export function AdminInstituicoesPage() {
  const [filtro, setFiltro] = useState<FiltroInstituicoes>({ page: 1 });
  const [pesquisa, setPesquisa] = useState("");
  const pesquisaAdiada = useDeferredValue(pesquisa);
  const { data, isPending } = useInstituicoesAdmin({ ...filtro, pesquisa: pesquisaAdiada || undefined });
  const { data: contagens } = useContagensInstituicoes();
  const alterarEstado = useAlterarEstadoInstituicao();
  const [accao, setAccao] = useState<Accao | null>(null);
  const [motivo, setMotivo] = useState("");
  const [planoDe, setPlanoDe] = useState<Instituicao | null>(null);

  const mudar = (parcial: Partial<FiltroInstituicoes>) => setFiltro((f) => ({ ...f, ...parcial, page: 1 }));

  const confirmarAccao = () => {
    if (!accao) return;
    alterarEstado.mutate(
      { id: accao.instituicao.id, estado: accao.para, motivo },
      {
        onSuccess: () => {
          toast.success(`${accao.instituicao.nome}: ${ESTADOS[accao.para].label.toLowerCase()}.`);
          setAccao(null);
          setMotivo("");
        },
        onError: (e) => toast.error(e.message),
      },
    );
  };

  return (
    <>
      <PageHeader
        eyebrow="Gestão de utilizadores › Hospitais & Redes"
        title="Hospitais & Redes"
        description="Instituições da rede SobaCare: pedidos de adesão, planos, conectividade e estado."
        actions={
          <Button asChild>
            <Link href="/admin/instituicoes/nova">
              <Plus className="size-4" /> Registar Nova Instituição
            </Link>
          </Button>
        }
      />

      <Card className="gap-0 py-0">
        <div className="flex flex-wrap gap-2 border-b p-4">
          {SEPARADORES.map((s) => {
            const activo = filtro.estado === s.estado;
            return (
              <button
                key={s.chave}
                onClick={() => mudar({ estado: s.estado })}
                className={cn(
                  "flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm transition-colors",
                  activo ? "border-primary bg-accent font-semibold text-accent-foreground" : "hover:bg-muted",
                )}
              >
                {s.label}
                <span className="rounded bg-muted px-1.5 text-xs">{contagens?.[s.chave] ?? "·"}</span>
              </button>
            );
          })}
        </div>
        <div className="grid gap-3 border-b p-4 md:grid-cols-[1fr_200px_200px]">
          <div className="relative">
            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input className="pl-9" placeholder="Pesquisar instituição ou município…" value={pesquisa} onChange={(e) => setPesquisa(e.target.value)} />
          </div>
          <NativeSelect value={filtro.plano ?? ""} onChange={(e) => mudar({ plano: (e.target.value || undefined) as Plano | undefined })}>
            <option value="">Todos os planos</option>
            {Object.entries(PLANOS).map(([v, l]) => (
              <option key={v} value={v}>
                {l}
              </option>
            ))}
          </NativeSelect>
          <NativeSelect value={filtro.modo ?? ""} onChange={(e) => mudar({ modo: (e.target.value || undefined) as ModoConectividade | undefined })}>
            <option value="">Toda a conectividade</option>
            {Object.entries(MODOS).map(([v, l]) => (
              <option key={v} value={v}>
                {l}
              </option>
            ))}
          </NativeSelect>
        </div>

        {isPending ? (
          <TableSkeleton />
        ) : !data?.data.length ? (
          <EmptyState icon={Building2} titulo="Nenhuma instituição encontrada" />
        ) : (
          <>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Instituição & província</TableHead>
                  <TableHead>Plano SaaS</TableHead>
                  <TableHead>Conectividade</TableHead>
                  <TableHead className="text-center">Unidades</TableHead>
                  <TableHead>Registo</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead className="w-10" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.data.map((i) => (
                  <TableRow key={i.id}>
                    <TableCell>
                      <div className="flex items-center gap-3">
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sidebar text-xs font-bold text-white">{iniciais(i.nome)}</span>
                        <div className="min-w-0">
                          <p className="truncate font-semibold">{i.nome}</p>
                          <p className="flex items-center gap-1 text-xs text-muted-foreground">
                            <MapPin className="size-3" /> {[i.municipio, i.provincia].filter(Boolean).join(", ")}
                          </p>
                        </div>
                      </div>
                    </TableCell>
                    <TableCell>
                      <StatusBadge tom="primary">{PLANOS[i.plano]}</StatusBadge>
                    </TableCell>
                    <TableCell className="text-sm">{i.modo_conectividade_label}</TableCell>
                    <TableCell className="text-center">{i.unidades_count ?? "—"}</TableCell>
                    <TableCell className="text-sm text-muted-foreground">{formatarData(i.criada_em)}</TableCell>
                    <TableCell>
                      <StatusBadge tom={ESTADOS[i.estado].tom}>{ESTADOS[i.estado].label}</StatusBadge>
                    </TableCell>
                    <TableCell>
                      <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                          <Button variant="ghost" size="icon" aria-label="Acções">
                            <MoreHorizontal className="size-4" />
                          </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                          {ACCOES[i.estado].map((a) => (
                            <DropdownMenuItem key={a.para} onSelect={() => setAccao({ instituicao: i, ...a })} className={a.destrutivo ? "text-destructive" : ""}>
                              {a.label}
                            </DropdownMenuItem>
                          ))}
                          <DropdownMenuSeparator />
                          <DropdownMenuItem onSelect={() => setPlanoDe(i)}>Alterar plano / conectividade</DropdownMenuItem>
                        </DropdownMenuContent>
                      </DropdownMenu>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
            <Pagination meta={data.meta} onPage={(page) => setFiltro((f) => ({ ...f, page }))} nome="instituições" />
          </>
        )}
      </Card>

      <ConfirmDialog
        open={accao !== null}
        onOpenChange={(o) => !o && setAccao(null)}
        titulo={`${accao?.label ?? ""}: ${accao?.instituicao.nome ?? ""}`}
        descricao={accao?.motivo ? "O motivo é comunicado ao responsável da instituição." : undefined}
        confirmar={accao?.label}
        destrutivo={accao?.destrutivo}
        pendente={alterarEstado.isPending}
        onConfirm={confirmarAccao}
      >
        {accao?.motivo ? <Textarea placeholder="Motivo" value={motivo} onChange={(e) => setMotivo(e.target.value)} rows={3} /> : null}
      </ConfirmDialog>
      {planoDe ? <PlanoDialog instituicao={planoDe} onClose={() => setPlanoDe(null)} /> : null}
    </>
  );
}

function PlanoDialog({ instituicao, onClose }: { instituicao: Instituicao; onClose: () => void }) {
  const alterar = useAlterarPlano();
  const [plano, setPlano] = useState<Plano>(instituicao.plano);
  const [modo, setModo] = useState<ModoConectividade>(instituicao.modo_conectividade);

  return (
    <ConfirmDialog
      open
      onOpenChange={(o) => !o && onClose()}
      titulo={`Plano de ${instituicao.nome}`}
      descricao="O Modo Standalone só está disponível nos planos START e ESSENTIAL."
      confirmar="Guardar"
      pendente={alterar.isPending}
      onConfirm={() =>
        alterar.mutate(
          { id: instituicao.id, plano, modo_conectividade: modo },
          {
            onSuccess: () => {
              toast.success("Plano actualizado.");
              onClose();
            },
            onError: (e) => toast.error(e.message),
          },
        )
      }
    >
      <div className="grid gap-4 sm:grid-cols-2">
        <Field label="Plano" htmlFor="pl-plano">
          <NativeSelect id="pl-plano" value={plano} onChange={(e) => setPlano(e.target.value as Plano)}>
            {Object.entries(PLANOS).map(([v, l]) => (
              <option key={v} value={v}>
                {l}
              </option>
            ))}
          </NativeSelect>
        </Field>
        <Field label="Conectividade" htmlFor="pl-modo">
          <NativeSelect id="pl-modo" value={modo} onChange={(e) => setModo(e.target.value as ModoConectividade)}>
            {Object.entries(MODOS).map(([v, l]) => (
              <option key={v} value={v}>
                {l}
              </option>
            ))}
          </NativeSelect>
        </Field>
      </div>
    </ConfirmDialog>
  );
}
