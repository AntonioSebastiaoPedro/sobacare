"use client";

import { ChevronDown, LifeBuoy, MessageCircle, Plus } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { ApiError } from "@/shared/api/client";
import { EmptyState } from "@/shared/components/empty-state";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { StatusBadge } from "@/shared/components/status-badge";
import { formatarData } from "@/shared/lib/angola";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Textarea } from "@/shared/ui/textarea";
import { CATEGORIAS, ESTADOS_TICKET, useAbrirTicket, useFaqs, useMeusTickets, useMeuTicket, useResponderTicket, type CategoriaTicket } from "../api";
import { Conversa } from "../components/conversa";

/** Centro de Ajuda & Suporte (utente e equipas das instituições). */
export function SuportePage({ publico }: { publico: "utente" | "instituicao" }) {
  const { data: faqs = [] } = useFaqs(publico);
  const { data: tickets } = useMeusTickets();
  const [aberta, setAberta] = useState<number | null>(0);
  const [ticketId, setTicketId] = useState<string | null>(null);
  const { data: ticket } = useMeuTicket(ticketId);
  const responder = useResponderTicket();

  return (
    <>
      <PageHeader eyebrow="Suporte & ajuda › Suporte" title="Centro de Ajuda & Suporte" description="Respostas às dúvidas mais comuns e contacto com a equipa SobaCare." />
      <div className="grid gap-6 xl:grid-cols-2">
        <Card className="h-fit">
          <CardHeader>
            <CardTitle>Perguntas frequentes</CardTitle>
          </CardHeader>
          <CardContent className="divide-y">
            {faqs.map((f, i) => (
              <div key={f.pergunta} className="py-3">
                <button className="flex w-full items-center justify-between gap-2 text-left font-medium" onClick={() => setAberta(aberta === i ? null : i)}>
                  {f.pergunta}
                  <ChevronDown className={cn("size-4 shrink-0 transition-transform", aberta === i && "rotate-180")} />
                </button>
                {aberta === i ? <p className="mt-2 text-sm text-muted-foreground">{f.resposta}</p> : null}
              </div>
            ))}
          </CardContent>
        </Card>

        <NovoPedido onCriado={setTicketId} />
      </div>

      <Card className="mt-6">
        <CardHeader>
          <CardTitle>Os meus pedidos</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-6 lg:grid-cols-[320px_1fr]">
          <div className="space-y-2">
            {!tickets?.data.length ? (
              <EmptyState icon={LifeBuoy} titulo="Ainda não abriu pedidos de suporte" />
            ) : (
              tickets.data.map((t) => (
                <button
                  key={t.id}
                  onClick={() => setTicketId(t.id)}
                  className={cn("w-full rounded-lg border p-3 text-left text-sm transition-colors hover:border-primary", ticketId === t.id && "border-primary bg-accent")}
                >
                  <div className="flex items-center justify-between gap-2">
                    <span className="font-mono text-xs text-muted-foreground">#{t.codigo}</span>
                    <StatusBadge tom={ESTADOS_TICKET[t.estado].tom}>{ESTADOS_TICKET[t.estado].label}</StatusBadge>
                  </div>
                  <p className="mt-1 font-medium">{t.assunto}</p>
                  <p className="text-xs text-muted-foreground">{formatarData(t.ultima_mensagem_em, { dateStyle: "short", timeStyle: "short" })}</p>
                </button>
              ))
            )}
          </div>
          <div>
            {ticket ? (
              <Conversa
                ticket={ticket}
                ladoSuporte={false}
                pendente={responder.isPending}
                onResponder={(mensagem, limpar) => responder.mutate({ id: ticket.id, mensagem }, { onSuccess: limpar, onError: (e) => toast.error(e.message) })}
              />
            ) : (
              <EmptyState icon={MessageCircle} titulo="Seleccione um pedido para ver a conversa" />
            )}
          </div>
        </CardContent>
      </Card>
    </>
  );
}

function NovoPedido({ onCriado }: { onCriado: (id: string) => void }) {
  const abrir = useAbrirTicket();
  const [dados, setDados] = useState<{ assunto: string; categoria: CategoriaTicket; mensagem: string }>({ assunto: "", categoria: "marcacao", mensagem: "" });
  const [erros, setErros] = useState<Record<string, string>>({});

  const enviar = () =>
    abrir.mutate(dados, {
      onSuccess: (t) => {
        toast.success(`Pedido ${t.codigo} enviado. A equipa SobaCare responde por aqui e por e-mail.`);
        setDados({ assunto: "", categoria: "marcacao", mensagem: "" });
        setErros({});
        onCriado(t.id);
      },
      onError: (e) => {
        if (e instanceof ApiError && e.isValidation) setErros(Object.fromEntries(Object.entries(e.errors).map(([k, v]) => [k, v[0]])));
        else toast.error(e.message);
      },
    });

  return (
    <Card className="h-fit">
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <Plus className="size-4" /> Enviar mensagem de suporte
        </CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Assunto do pedido" htmlFor="t-assunto" error={erros.assunto}>
            <Input id="t-assunto" value={dados.assunto} onChange={(e) => setDados({ ...dados, assunto: e.target.value })} />
          </Field>
          <Field label="Tópico" htmlFor="t-cat" error={erros.categoria}>
            <NativeSelect id="t-cat" value={dados.categoria} onChange={(e) => setDados({ ...dados, categoria: e.target.value as CategoriaTicket })}>
              {Object.entries(CATEGORIAS).map(([v, l]) => (
                <option key={v} value={v}>
                  {l}
                </option>
              ))}
            </NativeSelect>
          </Field>
        </div>
        <Field label="Mensagem" htmlFor="t-msg" error={erros.mensagem}>
          <Textarea id="t-msg" rows={5} placeholder="Escreva aqui as suas dúvidas ou os detalhes do erro…" value={dados.mensagem} onChange={(e) => setDados({ ...dados, mensagem: e.target.value })} />
        </Field>
        <Button onClick={enviar} disabled={abrir.isPending}>
          Enviar mensagem
        </Button>
      </CardContent>
    </Card>
  );
}
