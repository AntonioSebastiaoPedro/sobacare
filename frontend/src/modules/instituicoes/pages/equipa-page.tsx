"use client";

import { Plus, UserCog } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { Button } from "@/shared/ui/button";
import { Card } from "@/shared/ui/card";
import { Switch } from "@/shared/ui/switch";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useActualizarMembro, useEquipa, useUnidades } from "../api";
import { MembroDialog } from "../components/membro-dialog";
import { useTenant } from "../components/tenant-provider";
import { PAPEIS, type Membro, type PapelMembro } from "../types";
import { EmBreve } from "@/shared/components/em-breve";

export function EquipaPage() {
  const { isAdmin } = useTenant();
  if (!isAdmin) return <EmBreve titulo="Acesso reservado" descricao="Só os administradores da instituição gerem a equipa." />;
  return <EquipaGestao />;
}

function EquipaGestao() {
  const { data: equipa, isPending } = useEquipa();
  const { data: unidades = [] } = useUnidades();
  const actualizar = useActualizarMembro();
  const [aberto, setAberto] = useState(false);

  const alterar = (m: Membro, mudancas: Partial<{ papel: PapelMembro; unidade_id: string | null; activo: boolean }>) =>
    actualizar.mutate(
      { id: m.id, papel: m.papel, unidade_id: m.unidade?.id ?? null, activo: m.activo, ...mudancas },
      { onSuccess: () => toast.success("Equipa actualizada."), onError: (e) => toast.error(e.message) },
    );

  return (
    <>
      <PageHeader
        eyebrow="Gestão hospitalar"
        title="Equipa da instituição"
        description="Contas da administração e da recepção. Cada pessoa entra com o seu próprio e-mail."
        actions={
          <Button onClick={() => setAberto(true)}>
            <Plus className="size-4" /> Adicionar membro
          </Button>
        }
      />
      <Card className="py-0">
        {isPending ? (
          <TableSkeleton />
        ) : !equipa?.length ? (
          <EmptyState icon={UserCog} titulo="Sem membros" />
        ) : (
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Nome</TableHead>
                <TableHead>Contacto</TableHead>
                <TableHead>Papel</TableHead>
                <TableHead>Unidade</TableHead>
                <TableHead className="text-right">Activo</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {equipa.map((m) => (
                <TableRow key={m.id} className={m.activo ? "" : "opacity-60"}>
                  <TableCell className="font-medium">{m.nome ?? "—"}</TableCell>
                  <TableCell>
                    <div className="text-sm">{m.email}</div>
                    <div className="text-xs text-muted-foreground">{m.telefone}</div>
                  </TableCell>
                  <TableCell>
                    <NativeSelect className="h-8 w-40" value={m.papel} onChange={(e) => alterar(m, { papel: e.target.value as PapelMembro })}>
                      {Object.entries(PAPEIS).map(([value, label]) => (
                        <option key={value} value={value}>
                          {label}
                        </option>
                      ))}
                    </NativeSelect>
                  </TableCell>
                  <TableCell>
                    <NativeSelect className="h-8 w-44" value={m.unidade?.id ?? ""} onChange={(e) => alterar(m, { unidade_id: e.target.value || null })}>
                      <option value="">Todas</option>
                      {unidades.map((u) => (
                        <option key={u.id} value={u.id}>
                          {u.nome}
                        </option>
                      ))}
                    </NativeSelect>
                  </TableCell>
                  <TableCell className="text-right">
                    <Switch checked={m.activo} onCheckedChange={(v) => alterar(m, { activo: v })} aria-label="Activo" />
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        )}
      </Card>
      <MembroDialog open={aberto} onOpenChange={setAberto} />
    </>
  );
}
