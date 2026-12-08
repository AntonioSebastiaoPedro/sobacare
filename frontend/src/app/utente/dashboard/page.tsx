import type { Metadata } from "next";
import { CalendarCheck, CalendarClock, Video } from "lucide-react";
import Link from "next/link";
import { PageHeader } from "@/shared/components/page-header";
import { StatCard } from "@/shared/components/stat-card";
import { Button } from "@/shared/ui/button";

export const metadata: Metadata = { title: "Dashboard" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function UtenteDashboardPage() {
  return (
    <>
      <PageHeader
        eyebrow="Principal"
        title="Olá! Bem-vindo à SobaCare"
        description="As suas consultas, a sua família e os seus lembretes num só lugar."
        actions={
          <Button asChild>
            <Link href="/utente/consultas/nova">+ Nova Marcação</Link>
          </Button>
        }
      />
      <div className="grid gap-4 md:grid-cols-3">
        <StatCard label="Próximas consultas" value="—" hint="Consultas activas para os próximos dias" icon={CalendarClock} />
        <StatCard label="Total de consultas" value="—" hint="Histórico acumulado no portal" icon={CalendarCheck} />
        <StatCard label="Teleconsultas" value="—" hint="Acesso remoto por videochamada" icon={Video} />
      </div>
    </>
  );
}
