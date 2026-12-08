"use client";

import { StatusBadge } from "@/shared/components/status-badge";
import { Dialog, DialogContent, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { ESTADOS_MARCACAO, MODALIDADES_CONSULTA, type Marcacao } from "../types";
import { formatarConsulta } from "./vaga-picker";

export function MarcacaoDetalhes({ marcacao, onClose }: { marcacao: Marcacao; onClose: () => void }) {
  const linhas: [string, React.ReactNode][] = [
    ["Código", <strong key="c">{marcacao.codigo}</strong>],
    ["Estado", <StatusBadge key="e" tom={ESTADOS_MARCACAO[marcacao.estado].tom}>{ESTADOS_MARCACAO[marcacao.estado].label}</StatusBadge>],
    ["Data e hora", formatarConsulta(marcacao.inicio)],
    ["Paciente", `${marcacao.paciente.nome}${marcacao.paciente.processo ? ` (${marcacao.paciente.processo})` : ""}`],
    ["Especialidade", marcacao.especialidade.nome],
    ["Médico", marcacao.medico.nome],
    ["Modalidade", MODALIDADES_CONSULTA[marcacao.modalidade]],
    ["Instituição", marcacao.instituicao.nome],
    ["Local", marcacao.unidade ? [marcacao.unidade.nome, marcacao.especialidade.gabinete, marcacao.unidade.endereco].filter(Boolean).join(" · ") : "Remoto"],
  ];
  if (marcacao.observacoes) linhas.push(["Motivo da consulta", marcacao.observacoes]);
  if (marcacao.motivo_cancelamento) linhas.push(["Cancelamento", marcacao.motivo_cancelamento]);

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Detalhes da consulta</DialogTitle>
        </DialogHeader>
        <dl className="divide-y text-sm">
          {linhas.map(([rotulo, valor]) => (
            <div key={rotulo} className="flex justify-between gap-4 py-2">
              <dt className="text-muted-foreground">{rotulo}</dt>
              <dd className="text-right">{valor}</dd>
            </div>
          ))}
        </dl>
      </DialogContent>
    </Dialog>
  );
}
