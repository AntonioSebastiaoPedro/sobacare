"use client";

import { useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { useEu } from "@/modules/identidade/api";
import { useTenantOptional } from "@/modules/instituicoes/components/tenant-provider";
import { useCanalPrivado } from "@/shared/realtime/use-canal";
import type { AvisoMarcacao } from "../types";
import { formatarConsulta } from "./vaga-picker";

const EVENTO = ".marcacao.actualizada";

/** Recepção: novas marcações e alterações aparecem logo (canal instituicao.{id}). */
export function AvisosInstituicao() {
  const tenant = useTenantOptional();
  const qc = useQueryClient();
  const activa = tenant?.pertenca.instituicao.estado === "activa";

  useCanalPrivado<AvisoMarcacao>(activa ? `instituicao.${tenant?.pertenca.instituicao.id}` : null, EVENTO, (aviso) => {
    qc.invalidateQueries({ queryKey: ["instituicao", "marcacoes"] });
    qc.invalidateQueries({ queryKey: ["instituicao", "agenda"] });
    if (aviso.accao === "criada" && aviso.estado === "pendente") {
      toast.info(`Novo pedido de consulta: ${aviso.paciente} com ${aviso.medico}, ${formatarConsulta(aviso.inicio)}.`);
    }
    if (aviso.accao === "cancelada") {
      toast.warning(`Consulta ${aviso.codigo} cancelada (${aviso.paciente}).`);
    }
  });

  return null;
}

/** Utente: confirmação e cancelamento pela instituição (canal utilizador.{id}). */
export function AvisosUtente() {
  const { data: eu } = useEu();
  const qc = useQueryClient();

  useCanalPrivado<AvisoMarcacao>(eu ? `utilizador.${eu.id}` : null, EVENTO, (aviso) => {
    qc.invalidateQueries({ queryKey: ["utente", "marcacoes"] });
    if (aviso.accao === "confirmada") toast.success(`A sua consulta de ${formatarConsulta(aviso.inicio)} foi confirmada.`);
  });

  return null;
}
