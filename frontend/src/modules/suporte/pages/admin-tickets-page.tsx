"use client";

import { MessageSquare, Search } from "lucide-react";
import { useDeferredValue, useState } from "react";
import { toast } from "sonner";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { cn } from "@/shared/lib/utils";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { ESTADOS_TICKET, useContagensTickets, useResponderComoSuporte, useTicketAdmin, useTicketsAdmin, type EstadoTicket } from "../api";
import { Conversa } from "../components/conversa";

export function AdminTicketsPage() {
  const [estado, setEstado] = useState<EstadoTicket | undefined>("aberto");
  const [pesquisa, setPesquisa] = useState("");
  const { data, isPending } = useTicketsAdmin({ estado, pesquisa: useDeferredValue(pesquisa) || undefined });
  const { data: contagens } = useContagensTickets();
  const [ticketId, setTicketId] = useState<string | null>(null);
  const { data: ticket } = useTicketAdmin(ticketId);
  const responder = useResponderComoSuporte();
  const [estadoResposta, setEstadoResposta] = useState<EstadoTicket>("em_analise");

  const separadores: { label: string; valor?: EstadoTicket; chave: string }[] = [
    { label: "Abertos", valor: "aberto", chave: "aberto" },
    { label: "Em análise", valor: "em_analise", chave: "em_analise" },
    { label: "Resolvidos", valor: "resolvido", chave: "resolvido" },
    { label: "Fechados", valor: "fechado", chave: "fechado" },
    { label: "Todos", chave: "todos" },
  ];

  return (
    <>
      <PageHeader eyebrow="Suporte & sistema" title="Tickets Suporte" description="Pedidos de ajuda de utentes e instituições. A resposta chega ao autor no portal e por e-mail." />
      <div className="grid gap-6 xl:grid-cols-[420px_1fr]">
        <Card className="gap-0 py-0">
          <div className="flex flex-wrap gap-2 border-b p-3">
            {separadores.map((s) => (
              <button
                key={s.chave}
                onClick={() => setEstado(s.valor)}
                className={cn("rounded-lg border px-2.5 py-1 text-xs", estado === s.valor ? "border-primary bg-accent font-semibold text-accent-foreground" : "hover:bg-muted")}
              >
                {s.label} <span className="ml-1 rounded bg-muted px-1">{contagens?.[s.chave] ?? "·"}</span>
              </button>
            ))}
          </div>
          <div className="border-b p-3">
            <div className="relative">
              <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
              <Input className="pl-9" placeholder="Assunto ou código…" value={pesquisa} onChange={(e) => setPesquisa(e.target.value)} />
            </div>
          </div>
          <div className="max-h-[600px] divide-y overflow-y-auto">
            {isPending ? (
              <TableSkeleton />
            ) : !data?.data.length ? (
              <EmptyState icon={MessageSquare} titulo="Sem tickets" />
            ) : (
              data.data.map((t) => (
                <button key={t.id} onClick={() => setTicketId(t.id)} className={cn("w-full p-3 text-left text-sm hover:bg-muted", ticketId === t.id && "bg-accent")}>
                  <div className="flex items-center justify-between gap-2">
                    <span className="font-mono text-xs text-muted-foreground">#{t.codigo}</span>
                    <StatusBadge tom={ESTADOS_TICKET[t.estado].tom}>{ESTADOS_TICKET[t.estado].label}</StatusBadge>
                  </div>
                  <p className="mt-1 font-medium">{t.assunto}</p>
                  <p className="text-xs text-muted-foreground">
                    {t.categoria_label} · {t.origem === "utente" ? "Utente" : "Instituição"} · {formatarData(t.ultima_mensagem_em, { dateStyle: "short", timeStyle: "short" })}
                  </p>
                </button>
              ))
            )}
          </div>
        </Card>
        <Card>
          {!ticket ? (
            <EmptyState icon={MessageSquare} titulo="Seleccione um ticket" />
          ) : (
            <>
              <CardHeader>
                <CardTitle>
                  #{ticket.codigo} — {ticket.assunto}
                </CardTitle>
                <p className="text-sm text-muted-foreground">
                  {ticket.autor?.nome} ({ticket.autor?.email}) · {ticket.categoria_label}
                </p>
              </CardHeader>
              <CardContent>
                <Conversa
                  ticket={ticket}
                  ladoSuporte
                  pendente={responder.isPending}
                  onResponder={(mensagem, limpar) =>
                    responder.mutate(
                      { id: ticket.id, mensagem, estado: estadoResposta },
                      {
                        onSuccess: () => {
                          limpar();
                          toast.success("Resposta enviada ao autor.");
                        },
                        onError: (e) => toast.error(e.message),
                      },
                    )
                  }
                  extra={
                    <label className="flex items-center gap-2 text-sm">
                      Depois de responder:
                      <NativeSelect className="h-8 w-40" value={estadoResposta} onChange={(e) => setEstadoResposta(e.target.value as EstadoTicket)}>
                        <option value="em_analise">Em análise</option>
                        <option value="resolvido">Resolvido</option>
                        <option value="fechado">Fechado</option>
                      </NativeSelect>
                    </label>
                  }
                />
              </CardContent>
            </>
          )}
        </Card>
      </div>
    </>
  );
}
