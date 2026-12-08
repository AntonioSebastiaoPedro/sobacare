"use client";

import { CalendarDays, FileText, History, LayoutDashboard, LifeBuoy, Settings, Users } from "lucide-react";
import type { ReactNode } from "react";
import { AvisosUtente } from "@/modules/marcacoes/components/avisos-tempo-real";
import { PortalGuard } from "@/shared/auth/portal-guard";
import type { NavSection } from "../nav";
import { PortalShell } from "../portal-shell";

const nav: NavSection[] = [
  { title: "Principal", items: [{ label: "Dashboard", href: "/utente/dashboard", icon: LayoutDashboard }] },
  {
    title: "Serviços de saúde",
    items: [
      { label: "Consultas", href: "/utente/consultas", icon: CalendarDays },
      { label: "Histórico", href: "/utente/historico", icon: History },
      { label: "Receitas e Resultados", href: "/utente/receitas", icon: FileText, emBreve: true },
      { label: "Família", href: "/utente/familia", icon: Users },
    ],
  },
  { title: "Suporte & ajuda", items: [{ label: "Suporte", href: "/utente/suporte", icon: LifeBuoy }] },
  { title: "Conta", items: [{ label: "Definições", href: "/utente/definicoes", icon: Settings }] },
];

export function UtenteShell({ children }: { children: ReactNode }) {
  return (
    <PortalGuard portal="utente">
      <PortalShell portal="utente" tag="Utente" nav={nav} papelLabel="Utente SobaCare">
        <AvisosUtente />
        {children}
      </PortalShell>
    </PortalGuard>
  );
}
