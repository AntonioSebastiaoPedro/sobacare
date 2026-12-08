"use client";

import {
  Activity,
  BookOpen,
  CalendarDays,
  CreditCard,
  FileText,
  Heart,
  Layers,
  LayoutDashboard,
  LifeBuoy,
  MapPin,
  Plug,
  Settings,
  Stethoscope,
  UserCog,
  Users,
} from "lucide-react";
import type { ReactNode } from "react";
import { AvisosInstituicao } from "@/modules/marcacoes/components/avisos-tempo-real";
import { InstituicaoSelector } from "@/modules/instituicoes/components/instituicao-selector";
import { TenantProvider, useTenantOptional } from "@/modules/instituicoes/components/tenant-provider";
import { PortalGuard } from "@/shared/auth/portal-guard";
import type { NavSection } from "../nav";
import { PortalShell } from "../portal-shell";

const nav: NavSection[] = [
  {
    title: "Principal",
    items: [
      { label: "Painel de Controlo", href: "/instituicao/painel", icon: LayoutDashboard },
      { label: "Agenda e Calendário", href: "/instituicao/agenda", icon: CalendarDays },
      { label: "Triagem e Admissão", href: "/instituicao/triagem", icon: Activity, emBreve: true },
    ],
  },
  {
    title: "Serviços clínicos",
    items: [
      { label: "Consultas Médicas", href: "/instituicao/consultas", icon: Stethoscope },
      { label: "Especialidades", href: "/instituicao/especialidades", icon: BookOpen },
      { label: "Departamentos", href: "/instituicao/departamentos", icon: Layers },
      { label: "Receitas e Resultados", href: "/instituicao/receitas", icon: FileText, emBreve: true },
    ],
  },
  {
    title: "Gestão hospitalar",
    items: [
      { label: "Médicos e Escalas", href: "/instituicao/medicos", icon: Users },
      { label: "Pacientes", href: "/instituicao/pacientes", icon: Heart },
      { label: "Unidades e Sedes", href: "/instituicao/unidades", icon: MapPin },
      { label: "Equipa", href: "/instituicao/equipa", icon: UserCog },
      { label: "Faturação e Caixa", href: "/instituicao/faturacao", icon: CreditCard, emBreve: true },
      { label: "Integrações HIS", href: "/instituicao/integracoes", icon: Plug, emBreve: true },
      { label: "Definições", href: "/instituicao/definicoes", icon: Settings },
    ],
  },
  { title: "Suporte", items: [{ label: "Suporte", href: "/instituicao/suporte", icon: LifeBuoy }] },
];

function PapelLabel() {
  return useTenantOptional()?.pertenca.papel_label ?? null;
}

export function InstituicaoShell({ children }: { children: ReactNode }) {
  return (
    <PortalGuard portal="instituicao">
      <TenantProvider
        shell={(conteudo) => (
          <PortalShell portal="instituicao" tag="Standalone" nav={nav} topbarStart={<InstituicaoSelector />} papelLabel={<PapelLabel />}>
            {conteudo}
          </PortalShell>
        )}
      >
        <AvisosInstituicao />
        {children}
      </TenantProvider>
    </PortalGuard>
  );
}
