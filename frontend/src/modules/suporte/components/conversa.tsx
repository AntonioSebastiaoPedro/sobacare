"use client";

import { useState } from "react";
import { formatarData } from "@/shared/lib/angola";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Textarea } from "@/shared/ui/textarea";
import type { TicketDetalhe } from "../api";

/** Fio de mensagens de um ticket e caixa de resposta. */
export function Conversa({ ticket, ladoSuporte, pendente, onResponder, extra }: { ticket: TicketDetalhe; ladoSuporte: boolean; pendente: boolean; onResponder?: (mensagem: string, limpar: () => void) => void; extra?: React.ReactNode }) {
  const [mensagem, setMensagem] = useState("");

  return (
    <div className="space-y-4">
      <ol className="max-h-[420px] space-y-3 overflow-y-auto pr-1">
        {ticket.mensagens.map((m) => {
          const minha = m.do_suporte === ladoSuporte;
          return (
            <li key={m.id} className={cn("flex", minha ? "justify-end" : "justify-start")}>
              <div className={cn("max-w-[85%] rounded-xl px-4 py-2 text-sm", minha ? "bg-primary text-primary-foreground" : "bg-muted")}>
                <p className={cn("mb-1 text-xs font-semibold", minha ? "text-primary-foreground/80" : "text-muted-foreground")}>
                  {m.autor} · {formatarData(m.em, { dateStyle: "short", timeStyle: "short" })}
                </p>
                <p className="whitespace-pre-line">{m.corpo}</p>
              </div>
            </li>
          );
        })}
      </ol>
      {onResponder && ticket.estado !== "fechado" ? (
        <div className="space-y-2">
          <Textarea rows={3} placeholder="Escreva a sua mensagem…" value={mensagem} onChange={(e) => setMensagem(e.target.value)} />
          <div className="flex flex-wrap items-center justify-between gap-2">
            {extra ?? <span />}
            <Button disabled={pendente || mensagem.trim().length < 2} onClick={() => onResponder(mensagem.trim(), () => setMensagem(""))}>
              Enviar mensagem
            </Button>
          </div>
        </div>
      ) : ticket.estado === "fechado" ? (
        <p className="text-sm text-muted-foreground">Este pedido está fechado.</p>
      ) : null}
    </div>
  );
}
