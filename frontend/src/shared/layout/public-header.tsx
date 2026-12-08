"use client";

import Link from "next/link";
import { useEu } from "@/modules/identidade/api";
import { inicioDoPapel } from "@/shared/auth/portals";
import { Logo } from "@/shared/components/logo";
import { Button } from "@/shared/ui/button";

/** Cabeçalho das páginas públicas: entrar/criar conta, ou ir para o portal quando já há sessão. */
export function PublicHeader() {
  const { data: eu } = useEu();

  return (
    <header className="border-b bg-card">
      <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
        <Link href="/">
          <Logo />
        </Link>
        <nav className="flex items-center gap-2">
          <Button variant="ghost" asChild className="hidden sm:inline-flex">
            <Link href="/pesquisa">Encontrar médicos</Link>
          </Button>
          {eu ? (
            <Button asChild>
              <Link href={inicioDoPapel(eu.papel)}>O meu portal</Link>
            </Button>
          ) : (
            <>
              <Button variant="ghost" asChild>
                <Link href="/entrar">Entrar</Link>
              </Button>
              <Button asChild>
                <Link href="/registo">Criar conta</Link>
              </Button>
            </>
          )}
        </nav>
      </div>
    </header>
  );
}
