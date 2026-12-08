"use client";

import { Search, Stethoscope } from "lucide-react";
import { useDeferredValue, useState } from "react";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { Pagination } from "@/shared/components/pagination";
import { StatusBadge } from "@/shared/components/status-badge";
import { Card } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useCatalogoEspecialidades, useMedicosGlobais } from "../api";

export function AdminMedicosPage() {
  const [pesquisa, setPesquisa] = useState("");
  const [especialidade, setEspecialidade] = useState("");
  const [page, setPage] = useState(1);
  const { data, isPending } = useMedicosGlobais({ pesquisa: useDeferredValue(pesquisa) || undefined, especialidade_id: especialidade || undefined, page });
  const { data: catalogo = [] } = useCatalogoEspecialidades();

  return (
    <>
      <PageHeader eyebrow="Gestão de utilizadores" title="Médicos Globais" description="Corpo clínico de todas as instituições da rede SobaCare." />
      <Card className="gap-0 py-0">
        <div className="grid gap-3 border-b p-4 md:grid-cols-[1fr_260px]">
          <div className="relative">
            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input
              className="pl-9"
              placeholder="Nome ou n.º de ordem…"
              value={pesquisa}
              onChange={(e) => {
                setPesquisa(e.target.value);
                setPage(1);
              }}
            />
          </div>
          <NativeSelect
            value={especialidade}
            onChange={(e) => {
              setEspecialidade(e.target.value);
              setPage(1);
            }}
          >
            <option value="">Todas as especialidades</option>
            {catalogo.map((e) => (
              <option key={e.id} value={e.id}>
                {e.nome}
              </option>
            ))}
          </NativeSelect>
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : !data?.data.length ? (
          <EmptyState icon={Stethoscope} titulo="Nenhum médico encontrado" />
        ) : (
          <>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Médico</TableHead>
                  <TableHead>Especialidades</TableHead>
                  <TableHead>Instituição</TableHead>
                  <TableHead>Unidade</TableHead>
                  <TableHead>Estado</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.data.map((m) => (
                  <TableRow key={m.id}>
                    <TableCell>
                      <p className="font-medium">{m.nome}</p>
                      <p className="text-xs text-muted-foreground">{m.numero_ordem ?? "—"}</p>
                    </TableCell>
                    <TableCell className="text-sm">{m.especialidades.map((e) => e.nome).join(", ")}</TableCell>
                    <TableCell className="text-sm">{m.instituicao?.nome ?? "—"}</TableCell>
                    <TableCell className="text-sm text-muted-foreground">{m.unidade?.nome ?? "—"}</TableCell>
                    <TableCell>
                      <StatusBadge tom={m.activo ? "success" : "neutral"}>{m.activo ? "Activo" : "Inactivo"}</StatusBadge>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
            <Pagination meta={data.meta} onPage={setPage} nome="médicos" />
          </>
        )}
      </Card>
    </>
  );
}
