"use client";

import { Check, Minus } from "lucide-react";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { Card } from "@/shared/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/shared/ui/table";
import { useDashboardGlobal } from "../api";

const PLANOS = ["start", "essential", "professional", "enterprise"] as const;

/** Tabela comercial (secção 10 do modelo de negócio). */
const FUNCIONALIDADES: [string, (boolean | string)[]][] = [
  ["Perfil institucional, médicos, especialidades e agenda electrónica", [true, true, true, true]],
  ["Marcação, cancelamento e reagendamento", [true, true, true, true]],
  ["Integração via API e sincronização em tempo real", [true, true, true, true]],
  ["Modo Standalone (sem API)", [true, true, false, false]],
  ["Gestão de recepcionistas e departamentos", [false, true, true, true]],
  ["Dashboard operacional", ["Básico", "Intermédio", "Avançado", "Executivo"]],
  ["Relatórios", ["Básicos", "Operacionais", "Avançados", "Personalizados"]],
  ["Exportação de relatórios", [false, true, true, true]],
  ["Auditoria de operações e controlo de permissões", [false, false, true, true]],
  ["Gestão multiunidade, administração corporativa, API dedicada, sandbox, gestor de conta", [false, false, false, true]],
];

export function AdminPlanosPage() {
  const { data } = useDashboardGlobal();

  return (
    <>
      <PageHeader
        eyebrow="Plataforma"
        title="Planos SaaS"
        description="No lançamento, START e ESSENTIAL são comercializados directamente; PROFESSIONAL e ENTERPRISE por negociação. Preços a definir após o programa de parceiros pioneiros."
      />
      <Card className="gap-0 py-0">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Funcionalidade</TableHead>
              {PLANOS.map((p) => (
                <TableHead key={p} className="text-center">
                  <span className="block font-bold uppercase">{p}</span>
                  <span className="text-xs font-normal text-muted-foreground">{data ? `${data.activas_por_plano[p] ?? 0} activas` : ""}</span>
                </TableHead>
              ))}
            </TableRow>
          </TableHeader>
          <TableBody>
            {FUNCIONALIDADES.map(([nome, valores]) => (
              <TableRow key={nome}>
                <TableCell className="text-sm">{nome}</TableCell>
                {valores.map((v, i) => (
                  <TableCell key={i} className="text-center">
                    {v === true ? <Check className="mx-auto size-4 text-success" /> : v === false ? <Minus className="mx-auto size-4 text-muted-foreground" /> : <StatusBadge tom="primary">{v}</StatusBadge>}
                  </TableCell>
                ))}
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </Card>
    </>
  );
}
