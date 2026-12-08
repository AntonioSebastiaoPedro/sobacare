"use client";

import { Search, ShieldCheck } from "lucide-react";
import { useDeferredValue, useState } from "react";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { Pagination } from "@/shared/components/pagination";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { Card } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useAuditoria } from "../api";

const MODULOS = { identidade: "Contas", instituicoes: "Instituições", marcacoes: "Marcações" } as const;

/** Trilha de auditoria (secção 15.2): acções sensíveis com autor, data e IP. Só de leitura. */
export function AdminAuditoriaPage() {
  const [modulo, setModulo] = useState("");
  const [pesquisa, setPesquisa] = useState("");
  const [de, setDe] = useState("");
  const [ate, setAte] = useState("");
  const [page, setPage] = useState(1);
  const { data, isPending } = useAuditoria({ modulo: modulo || undefined, pesquisa: useDeferredValue(pesquisa) || undefined, de: de || undefined, ate: ate || undefined, page });

  return (
    <>
      <PageHeader eyebrow="Relatórios & auditoria" title="Logs & Auditoria" description="Registo das acções sensíveis na plataforma: aprovações, suspensões, contas, equipas, cancelamentos e entradas." />
      <Card className="gap-0 py-0">
        <div className="grid gap-3 border-b p-4 md:grid-cols-[1fr_180px_160px_160px]">
          <div className="relative">
            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input className="pl-9" placeholder="Descrição ou autor…" value={pesquisa} onChange={(e) => (setPesquisa(e.target.value), setPage(1))} />
          </div>
          <NativeSelect value={modulo} onChange={(e) => (setModulo(e.target.value), setPage(1))}>
            <option value="">Todos os módulos</option>
            {Object.entries(MODULOS).map(([v, l]) => (
              <option key={v} value={v}>
                {l}
              </option>
            ))}
          </NativeSelect>
          <Input type="date" aria-label="De" value={de} onChange={(e) => (setDe(e.target.value), setPage(1))} />
          <Input type="date" aria-label="Até" value={ate} onChange={(e) => (setAte(e.target.value), setPage(1))} />
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : !data?.data.length ? (
          <EmptyState icon={ShieldCheck} titulo="Sem registos" />
        ) : (
          <>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Quando</TableHead>
                  <TableHead>Módulo</TableHead>
                  <TableHead>Acção</TableHead>
                  <TableHead>Autor</TableHead>
                  <TableHead>IP</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.data.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell className="text-sm whitespace-nowrap text-muted-foreground">{formatarData(r.em, { dateStyle: "short", timeStyle: "medium" })}</TableCell>
                    <TableCell>
                      <StatusBadge tom="neutral">{MODULOS[r.modulo] ?? r.modulo}</StatusBadge>
                    </TableCell>
                    <TableCell>
                      <p className="font-medium">{r.descricao}</p>
                      <p className="font-mono text-xs text-muted-foreground">
                        {r.accao}
                        {r.dados?.motivo ? ` · motivo: ${String(r.dados.motivo)}` : ""}
                      </p>
                    </TableCell>
                    <TableCell className="text-sm">{r.actor?.nome ?? "Sistema"}</TableCell>
                    <TableCell className="font-mono text-xs text-muted-foreground">{r.ip ?? "—"}</TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
            <Pagination meta={data.meta} onPage={setPage} nome="registos" />
          </>
        )}
      </Card>
    </>
  );
}
