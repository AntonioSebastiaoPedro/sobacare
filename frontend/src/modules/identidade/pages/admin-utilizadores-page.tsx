"use client";

import { Search, Users } from "lucide-react";
import { useDeferredValue, useState } from "react";
import { toast } from "sonner";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { Pagination } from "@/shared/components/pagination";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { Card } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Switch } from "@/shared/ui/switch";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useAlterarEstadoUtilizador, useEu, useUtilizadores, type FiltroUtilizadores } from "../api";
import type { Papel } from "../types";

const PAPEIS: Record<Papel, string> = { utente: "Utente", staff: "Equipa de instituição", super_admin: "Super-admin" };

export function AdminUtilizadoresPage({ papelFixo, titulo = "Utilizadores", descricao = "Todas as contas da plataforma: utentes, equipas das instituições e administração." }: { papelFixo?: Papel; titulo?: string; descricao?: string } = {}) {
  const { data: eu } = useEu();
  const [filtro, setFiltro] = useState<FiltroUtilizadores>({ page: 1, papel: papelFixo });
  const [pesquisa, setPesquisa] = useState("");
  const pesquisaAdiada = useDeferredValue(pesquisa);
  const { data, isPending } = useUtilizadores({ ...filtro, pesquisa: pesquisaAdiada || undefined });
  const alterar = useAlterarEstadoUtilizador();

  return (
    <>
      <PageHeader eyebrow="Gestão de utilizadores" title={titulo} description={descricao} />
      <Card className="gap-0 py-0">
        <div className="grid gap-3 border-b p-4 md:grid-cols-[1fr_220px]">
          <div className="relative">
            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input className="pl-9" placeholder="Pesquisar por nome, e-mail ou telefone…" value={pesquisa} onChange={(e) => setPesquisa(e.target.value)} />
          </div>
          <NativeSelect disabled={!!papelFixo} value={filtro.papel ?? ""} onChange={(e) => setFiltro({ page: 1, papel: (e.target.value || undefined) as Papel | undefined })}>
            <option value="">Todos os papéis</option>
            {Object.entries(PAPEIS).map(([v, l]) => (
              <option key={v} value={v}>
                {l}
              </option>
            ))}
          </NativeSelect>
        </div>
        {isPending ? (
          <TableSkeleton />
        ) : !data?.data.length ? (
          <EmptyState icon={Users} titulo="Nenhum utilizador encontrado" />
        ) : (
          <>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Utilizador</TableHead>
                  <TableHead>Telefone</TableHead>
                  <TableHead>Papel</TableHead>
                  <TableHead>Último acesso</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead className="text-right">Activo</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.data.map((u) => (
                  <TableRow key={u.id}>
                    <TableCell>
                      <p className="font-medium">{u.nome}</p>
                      <p className="text-xs text-muted-foreground">{u.email}</p>
                    </TableCell>
                    <TableCell className="font-mono text-sm">{u.telefone ?? "—"}</TableCell>
                    <TableCell className="text-sm">{PAPEIS[u.papel]}</TableCell>
                    <TableCell className="text-sm text-muted-foreground">{formatarData(u.ultimo_acesso_em, { dateStyle: "medium", timeStyle: "short" })}</TableCell>
                    <TableCell>
                      <StatusBadge tom={u.activo ? "success" : "danger"}>{u.activo ? "Activa" : "Desactivada"}</StatusBadge>
                    </TableCell>
                    <TableCell className="text-right">
                      <Switch
                        checked={u.activo}
                        disabled={u.id === eu?.id}
                        aria-label="Conta activa"
                        onCheckedChange={(activo) =>
                          alterar.mutate({ id: u.id, activo }, { onSuccess: () => toast.success("Conta actualizada."), onError: (e) => toast.error(e.message) })
                        }
                      />
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
            <Pagination meta={data.meta} onPage={(page) => setFiltro((f) => ({ ...f, page }))} nome="utilizadores" />
          </>
        )}
      </Card>
    </>
  );
}
