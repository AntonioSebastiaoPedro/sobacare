"use client";

import { useEffect, useRef } from "react";
import { getEcho } from "./echo";

/** Subscreve um canal privado e um evento (ex.: "instituicao.<id>", ".marcacao.actualizada"). */
export function useCanalPrivado<T>(canal: string | null, evento: string, handler: (dados: T) => void) {
  const ref = useRef(handler);

  useEffect(() => {
    ref.current = handler;
  });

  useEffect(() => {
    const echo = getEcho();
    if (!echo || !canal) return;
    const subscricao = echo.private(canal);
    subscricao.listen(evento, (dados: T) => ref.current(dados));

    return () => {
      subscricao.stopListening(evento);
      echo.leave(canal);
    };
  }, [canal, evento]);
}
