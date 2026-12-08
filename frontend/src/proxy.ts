import { NextResponse, type NextRequest } from "next/server";

// Nome do cookie de sessão do Laravel (SESSION_COOKIE no .env).
const SESSION_COOKIE = "sobacare_session";

/** Áreas privadas: sem cookie de sessão nem vale a pena renderizar, vai directo para /entrar. */
export function proxy(request: NextRequest) {
  if (!request.cookies.has(SESSION_COOKIE)) {
    const url = new URL("/entrar", request.url);
    url.searchParams.set("next", request.nextUrl.pathname + request.nextUrl.search);
    return NextResponse.redirect(url);
  }
  return NextResponse.next();
}

export const config = {
  matcher: ["/utente/:path*", "/instituicao/:path*", "/admin/:path*"],
};
