"use client";

import { useQueryClient } from "@tanstack/react-query";
import { Building2, Clock, Loader2, ShieldAlert } from "lucide-react";
import { createContext, useContext, useState, type ReactNode } from "react";
import { setContextHeaders } from "@/shared/api/client";
import { Card, CardContent } from "@/shared/ui/card";
import { useMinhasInstituicoes } from "../api";
import type { PapelMembro, Pertenca } from "../types";

const STORAGE_KEY = "sobacare.instituicao";

interface TenantValue {
  pertenca: Pertenca;
  pertencas: Pertenca[];
  papel: PapelMembro;
  isAdmin: boolean;
  trocar: (instituicaoId: string) => void;
  /** Unidade escolhida (null = todas). Um membro fixo numa unidade não pode trocar. */
  unidadeId: string | null;
  unidadeFixa: boolean;
  trocarUnidade: (unidadeId: string | null) => void;
}

const TenantContext = createContext<TenantValue | null>(null);

export function useTenant(): TenantValue {
  const value = useContext(TenantContext);
  if (!value) throw new Error("useTenant fora do TenantProvider");
  return value;
}

/** Igual a useTenant mas devolve null fora do provider (topbar mostrada antes de haver instituição). */
export function useTenantOptional(): TenantValue | null {
  return useContext(TenantContext);
}

function lerEscolha(chave = STORAGE_KEY): string | null {
  return typeof window === "undefined" ? null : window.localStorage.getItem(chave);
}

/**
 * Escolhe a instituição do portal (a guardada, senão a primeira activa) e envia-a à API em cada pedido
 * (X-Instituicao). Instituições pendentes/suspensas mostram o estado em vez do portal.
 */
export function TenantProvider({ children, shell }: { children: ReactNode; shell: (conteudo: ReactNode) => ReactNode }) {
  const { data: pertencas, isPending, isError } = useMinhasInstituicoes();
  const [escolhida, setEscolhida] = useState<string | null>(() => lerEscolha());
  const [unidadeEscolhida, setUnidadeEscolhida] = useState<string | null>(() => lerEscolha(`${STORAGE_KEY}.unidade`));
  const qc = useQueryClient();

  if (isPending) {
    return (
      <div className="flex min-h-screen items-center justify-center text-muted-foreground">
        <Loader2 className="size-6 animate-spin" />
      </div>
    );
  }

  if (isError || !pertencas?.length) {
    return shell(<Bloqueio icon={ShieldAlert} titulo="Sem instituição" texto="A sua conta não está associada a nenhuma instituição activa. Contacte o administrador da sua instituição." />);
  }

  const pertenca =
    pertencas.find((p) => p.instituicao.id === escolhida) ?? pertencas.find((p) => p.instituicao.estado === "activa") ?? pertencas[0];

  const unidadeFixa = pertenca.unidade !== null;
  // A unidade guardada só vale se for desta instituição (o backend valida; aqui evita-se enviar lixo ao trocar).
  const unidadeId = unidadeFixa ? (pertenca.unidade?.id ?? null) : unidadeEscolhida?.startsWith(`${pertenca.instituicao.id}:`) ? unidadeEscolhida.split(":")[1] : null;

  // Antes de renderizar os filhos: todos os pedidos deste portal levam a instituição (e a unidade) escolhida.
  setContextHeaders({ "X-Instituicao": pertenca.instituicao.id, ...(unidadeId && !unidadeFixa ? { "X-Unidade": unidadeId } : {}) });

  const limparDadosDaInstituicao = () => qc.removeQueries({ queryKey: ["instituicao"] });

  const trocar = (instituicaoId: string) => {
    window.localStorage.setItem(STORAGE_KEY, instituicaoId);
    setContextHeaders({ "X-Instituicao": instituicaoId });
    limparDadosDaInstituicao();
    setEscolhida(instituicaoId);
  };

  const trocarUnidade = (novaUnidade: string | null) => {
    const valor = novaUnidade ? `${pertenca.instituicao.id}:${novaUnidade}` : null;
    if (valor) window.localStorage.setItem(`${STORAGE_KEY}.unidade`, valor);
    else window.localStorage.removeItem(`${STORAGE_KEY}.unidade`);
    setContextHeaders({ "X-Instituicao": pertenca.instituicao.id, ...(novaUnidade ? { "X-Unidade": novaUnidade } : {}) });
    limparDadosDaInstituicao();
    setUnidadeEscolhida(valor);
  };

  const value: TenantValue = {
    pertenca,
    pertencas,
    papel: pertenca.papel,
    isAdmin: pertenca.papel === "admin_instituicao",
    trocar,
    unidadeId,
    unidadeFixa,
    trocarUnidade,
  };

  const { estado, motivo_estado, nome } = pertenca.instituicao;
  const conteudo =
    estado === "activa" ? (
      children
    ) : estado === "pendente" ? (
      <Bloqueio icon={Clock} titulo="Adesão em análise" texto={`O pedido de adesão de ${nome} está a ser analisado pela equipa SobaCare. Receberá um e-mail quando for aprovado.`} />
    ) : (
      <Bloqueio
        icon={ShieldAlert}
        titulo={estado === "suspensa" ? "Instituição suspensa" : "Adesão recusada"}
        texto={motivo_estado ?? "Contacte o suporte SobaCare para mais informações."}
      />
    );

  return <TenantContext.Provider value={value}>{shell(conteudo)}</TenantContext.Provider>;
}

function Bloqueio({ icon: Icon, titulo, texto }: { icon: typeof Building2; titulo: string; texto: string }) {
  return (
    <Card className="mx-auto max-w-xl">
      <CardContent className="flex flex-col items-center gap-3 py-14 text-center">
        <span className="flex size-12 items-center justify-center rounded-full bg-accent text-accent-foreground">
          <Icon className="size-6" />
        </span>
        <h1 className="text-lg font-semibold">{titulo}</h1>
        <p className="text-sm text-muted-foreground">{texto}</p>
      </CardContent>
    </Card>
  );
}
