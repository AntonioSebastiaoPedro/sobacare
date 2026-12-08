"use client";

import { usePathname, useRouter } from "next/navigation";
import { useEffect, type ReactNode } from "react";
import { Loader2 } from "lucide-react";
import { useEu } from "@/modules/identidade/api";
import { inicioDoPapel, portalDoPapel, type Portal } from "./portals";

/**
 * O proxy.ts só garante que existe um cookie de sessão; aqui confirma-se a sessão na API
 * e que o papel do utilizador corresponde ao portal (a API volta a verificar em cada pedido).
 */
export function PortalGuard({ portal, children }: { portal: Portal; children: ReactNode }) {
  const { data: user, isPending } = useEu();
  const router = useRouter();
  const pathname = usePathname();

  const permitido = !!user && portalDoPapel[user.papel] === portal;

  useEffect(() => {
    if (isPending) return;
    if (!user) router.replace(`/entrar?next=${encodeURIComponent(pathname)}`);
    else if (!permitido) router.replace(inicioDoPapel(user.papel));
  }, [isPending, user, permitido, router, pathname]);

  if (!permitido) {
    return (
      <div className="flex min-h-screen items-center justify-center text-muted-foreground">
        <Loader2 className="size-6 animate-spin" />
      </div>
    );
  }
  return <>{children}</>;
}
