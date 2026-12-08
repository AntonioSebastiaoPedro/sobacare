"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { LogOut, Menu, ShieldCheck } from "lucide-react";
import { useState, type ReactNode } from "react";
import { useEu, useSair } from "@/modules/identidade/api";
import type { Portal } from "@/shared/auth/portals";
import { Logo } from "@/shared/components/logo";
import { cn } from "@/shared/lib/utils";
import { Avatar, AvatarFallback } from "@/shared/ui/avatar";
import { Badge } from "@/shared/ui/badge";
import { Button } from "@/shared/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/shared/ui/dropdown-menu";
import { Sheet, SheetContent, SheetTitle } from "@/shared/ui/sheet";
import type { NavSection } from "./nav";

export function iniciais(nome: string) {
  return nome
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase())
    .join("");
}

interface PortalShellProps {
  portal: Portal;
  tag: string;
  nav: NavSection[];
  /** Conteúdo à esquerda da topbar (ex.: selector de unidade). */
  topbarStart?: ReactNode;
  /** Subtítulo do utilizador (ex.: "Recepção", "Utente SobaCare"). */
  papelLabel?: ReactNode;
  sidebarFooter?: ReactNode;
  children: ReactNode;
}

function Sidebar({ tag, nav, footer, onNavigate }: { tag: string; nav: NavSection[]; footer?: ReactNode; onNavigate?: () => void }) {
  const pathname = usePathname();

  return (
    <div className="flex h-full flex-col bg-sidebar text-sidebar-foreground">
      <div className="flex h-16 items-center justify-between gap-2 border-b border-sidebar-border px-5">
        <Logo className="text-white" />
        <Badge variant="outline" className="border-primary/60 text-[10px] uppercase tracking-wider text-primary-foreground/90">
          {tag}
        </Badge>
      </div>
      <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-5">
        {nav.map((section) => (
          <div key={section.title}>
            <p className="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-sidebar-muted">{section.title}</p>
            <ul className="space-y-0.5">
              {section.items.map((item) => {
                const active = pathname === item.href || pathname.startsWith(`${item.href}/`);
                const Icon = item.icon;
                if (item.emBreve) {
                  return (
                    <li key={item.href}>
                      <span className="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm text-sidebar-muted/70">
                        <Icon className="size-4" />
                        <span className="flex-1">{item.label}</span>
                        <span className="rounded bg-sidebar-accent px-1.5 py-0.5 text-[9px] font-semibold uppercase">Em breve</span>
                      </span>
                    </li>
                  );
                }
                return (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      onClick={onNavigate}
                      className={cn(
                        "flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors hover:bg-sidebar-accent hover:text-white",
                        active && "bg-sidebar-primary font-medium text-sidebar-primary-foreground hover:bg-sidebar-primary",
                      )}
                    >
                      <Icon className="size-4" />
                      {item.label}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>
      <div className="border-t border-sidebar-border p-4 text-xs">
        {footer ?? (
          <span className="flex items-center gap-2 text-emerald-400">
            <ShieldCheck className="size-4" /> Dados Médicos Protegidos
          </span>
        )}
      </div>
    </div>
  );
}

export function PortalShell({ portal, tag, nav, topbarStart, papelLabel, sidebarFooter, children }: PortalShellProps) {
  const { data: user } = useEu();
  const sair = useSair();
  const router = useRouter();
  const [open, setOpen] = useState(false);

  const terminarSessao = () => sair.mutate(undefined, { onSettled: () => router.replace("/entrar") });

  return (
    <div data-portal={portal} className="flex min-h-screen bg-background">
      <aside className="sticky top-0 hidden h-screen w-64 shrink-0 lg:block">
        <Sidebar tag={tag} nav={nav} footer={sidebarFooter} />
      </aside>
      <Sheet open={open} onOpenChange={setOpen}>
        <SheetContent side="left" className="w-64 border-0 p-0" data-portal={portal}>
          <SheetTitle className="sr-only">Menu</SheetTitle>
          <Sidebar tag={tag} nav={nav} footer={sidebarFooter} onNavigate={() => setOpen(false)} />
        </SheetContent>
      </Sheet>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="sticky top-0 z-20 flex h-16 items-center gap-3 border-b bg-card px-4 lg:px-8">
          <Button variant="ghost" size="icon" className="lg:hidden" onClick={() => setOpen(true)} aria-label="Abrir menu">
            <Menu className="size-5" />
          </Button>
          <div className="flex min-w-0 flex-1 items-center gap-3">{topbarStart}</div>
          {user ? (
            <DropdownMenu>
              <DropdownMenuTrigger className="flex items-center gap-3 rounded-lg px-2 py-1 text-left hover:bg-muted">
                <div className="hidden text-right sm:block">
                  <p className="text-sm font-semibold leading-tight">{user.nome}</p>
                  <p className="text-xs text-muted-foreground">{papelLabel ?? user.email}</p>
                </div>
                <Avatar className="size-9">
                  <AvatarFallback className="bg-primary text-xs font-semibold text-primary-foreground">{iniciais(user.nome)}</AvatarFallback>
                </Avatar>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end" className="w-56">
                <DropdownMenuLabel className="truncate">{user.email}</DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem onSelect={terminarSessao}>
                  <LogOut className="size-4" /> Terminar sessão
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          ) : null}
        </header>
        <main className="flex-1 px-4 py-6 lg:px-8 lg:py-8">{children}</main>
      </div>
    </div>
  );
}
