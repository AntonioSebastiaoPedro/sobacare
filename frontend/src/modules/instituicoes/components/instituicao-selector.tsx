"use client";

import { Building2, Check, ChevronDown } from "lucide-react";
import { Badge } from "@/shared/ui/badge";
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from "@/shared/ui/dropdown-menu";
import { useTenantOptional } from "./tenant-provider";

/** Instituição actual na topbar ("Clínica Sagrada Esperança – Unidade Talatona"); troca quando há várias. */
export function InstituicaoSelector() {
  const tenant = useTenantOptional();
  if (!tenant) return null;
  const { pertenca, pertencas, trocar } = tenant;
  const titulo = pertenca.unidade ? `${pertenca.instituicao.nome} – ${pertenca.unidade.nome}` : pertenca.instituicao.nome;
  const standalone = pertenca.instituicao.modo_conectividade === "standalone";

  const chip = (
    <span className="flex min-w-0 items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-medium">
      <Building2 className="size-4 shrink-0 text-primary" />
      <span className="truncate">{titulo}</span>
      {pertencas.length > 1 ? <ChevronDown className="size-4 shrink-0 text-muted-foreground" /> : null}
    </span>
  );

  return (
    <div className="flex min-w-0 items-center gap-3">
      {pertencas.length > 1 ? (
        <DropdownMenu>
          <DropdownMenuTrigger className="min-w-0 text-left">{chip}</DropdownMenuTrigger>
          <DropdownMenuContent align="start" className="w-72">
            <DropdownMenuLabel>As minhas instituições</DropdownMenuLabel>
            <DropdownMenuSeparator />
            {pertencas.map((p) => (
              <DropdownMenuItem key={p.instituicao.id} onSelect={() => trocar(p.instituicao.id)}>
                <span className="flex-1 truncate">{p.instituicao.nome}</span>
                {p.instituicao.id === pertenca.instituicao.id ? <Check className="size-4" /> : null}
              </DropdownMenuItem>
            ))}
          </DropdownMenuContent>
        </DropdownMenu>
      ) : (
        chip
      )}
      {standalone ? (
        <Badge className="hidden bg-sidebar text-white md:inline-flex">Modo Standalone (Nativo)</Badge>
      ) : null}
    </div>
  );
}
