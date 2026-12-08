import type { Metadata } from "next";
import { CalendarCheck, CircleX, Clock, ClipboardList } from "lucide-react";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";

export const metadata: Metadata = { title: "Painel de Controlo" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function InstituicaoPainelPage() {
  return (
    <>
      <PageHeader eyebrow="Principal" title="Painel de Controlo" description="Resumo das marcações do dia na unidade." />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Consultas para hoje" value="—" icon={ClipboardList} />
        <StatCard label="Confirmadas" value="—" icon={CalendarCheck} />
        <StatCard label="Em espera" value="—" icon={Clock} />
        <StatCard label="Canceladas" value="—" icon={CircleX} />
      </div>
    </>
  );
}
