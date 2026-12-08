import type { Metadata } from "next";
import { Banknote, Building2, Stethoscope, Users } from "lucide-react";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";

export const metadata: Metadata = { title: "Dashboard Global" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function AdminDashboardPage() {
  return (
    <>
      <PageHeader
        eyebrow="Principal › Dashboard Global"
        title="Dashboard Global Super-Admin"
        description="Visão executiva agregada de instituições, utentes, corpo clínico e receita da rede SobaCare em Angola."
      />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Hospitais & clínicas credenciadas" value="—" icon={Building2} />
        <StatCard label="Utentes totais na rede" value="—" icon={Users} />
        <StatCard label="Corpo clínico activo" value="—" icon={Stethoscope} />
        <StatCard label="MRR recorrente (AOA)" value="—" icon={Banknote} />
      </div>
    </>
  );
}
