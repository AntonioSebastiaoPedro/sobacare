"use client";

import {
  Activity,
  BarChart3,
  BookOpen,
  Box,
  CreditCard,
  Cpu,
  FileText,
  Hospital,
  LayoutDashboard,
  MessageSquare,
  Settings,
  ShieldCheck,
  Stethoscope,
  User,
  Users,
} from "lucide-react";
import type { ReactNode } from "react";
import { PortalGuard } from "@/shared/auth/portal-guard";
import type { NavSection } from "../nav";
import { PortalShell } from "../portal-shell";

const nav: NavSection[] = [
  {
    title: "Principal",
    items: [
      { label: "Dashboard Global", href: "/admin/dashboard", icon: LayoutDashboard },
      { label: "Actividade", href: "/admin/actividade", icon: Activity },
    ],
  },
  {
    title: "Gestão de utilizadores",
    items: [
      { label: "Hospitais & Redes", href: "/admin/instituicoes", icon: Hospital },
      { label: "Médicos Globais", href: "/admin/medicos", icon: Stethoscope },
      { label: "Pacientes Globais", href: "/admin/pacientes", icon: User },
      { label: "Utilizadores", href: "/admin/utilizadores", icon: Users },
    ],
  },
  {
    title: "Plataforma",
    items: [
      { label: "Especialidades", href: "/admin/especialidades", icon: BookOpen },
      { label: "Planos SaaS", href: "/admin/planos", icon: CreditCard },
      { label: "Subscrições", href: "/admin/subscricoes", icon: Box, emBreve: true },
      { label: "Faturação Global", href: "/admin/faturacao", icon: FileText, emBreve: true },
      { label: "Integrações & API Keys", href: "/admin/integracoes", icon: Cpu, emBreve: true },
    ],
  },
  {
    title: "Relatórios & auditoria",
    items: [
      { label: "Relatórios", href: "/admin/relatorios", icon: BarChart3 },
      { label: "Logs & Auditoria", href: "/admin/auditoria", icon: ShieldCheck },
    ],
  },
  {
    title: "Suporte & sistema",
    items: [
      { label: "Tickets Suporte", href: "/admin/tickets", icon: MessageSquare },
      { label: "Configurações Globais", href: "/admin/definicoes", icon: Settings },
    ],
  },
];

export function AdminShell({ children }: { children: ReactNode }) {
  return (
    <PortalGuard portal="admin">
      <PortalShell portal="admin" tag="Super-admin" nav={nav} papelLabel="Super-administrador">
        {children}
      </PortalShell>
    </PortalGuard>
  );
}
