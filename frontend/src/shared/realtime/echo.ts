"use client";

import Echo from "laravel-echo";
import Pusher from "pusher-js";
import { request } from "@/shared/api/client";

/**
 * Ligação única ao Reverb. A autorização dos canais privados vai a /broadcasting/auth pela mesma origem
 * (rewrite do Next), com o cookie de sessão e o X-XSRF-TOKEN do cliente da API.
 */
let echo: Echo<"reverb"> | null = null;

export function getEcho(): Echo<"reverb"> | null {
  if (typeof window === "undefined") return null;
  if (echo) return echo;

  const key = process.env.NEXT_PUBLIC_REVERB_APP_KEY;
  if (!key) return null;

  const scheme = process.env.NEXT_PUBLIC_REVERB_SCHEME ?? "http";
  (window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

  echo = new Echo({
    broadcaster: "reverb",
    key,
    wsHost: process.env.NEXT_PUBLIC_REVERB_HOST ?? window.location.hostname,
    wsPort: Number(process.env.NEXT_PUBLIC_REVERB_PORT ?? 80),
    wssPort: Number(process.env.NEXT_PUBLIC_REVERB_PORT ?? 443),
    forceTLS: scheme === "https",
    enabledTransports: ["ws", "wss"],
    authorizer: (channel: { name: string }) => ({
      authorize: (socketId: string, callback: (error: Error | null, data: { auth: string } | null) => void) => {
        request<{ auth: string }>("POST", "/broadcasting/auth", { body: { socket_id: socketId, channel_name: channel.name } })
          .then((data) => callback(null, data))
          .catch((error: Error) => callback(error, null));
      },
    }),
  });

  return echo;
}

export function desligarEcho() {
  echo?.disconnect();
  echo = null;
}
