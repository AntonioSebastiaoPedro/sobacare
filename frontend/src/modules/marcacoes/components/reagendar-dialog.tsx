"use client";

import { useState } from "react";
import { toast } from "sonner";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import type { Marcacao } from "../types";
import { formatarConsulta, VagaPicker } from "./vaga-picker";

/** Escolher novo horário com o mesmo médico (utente ou recepção: a acção é passada por quem usa). */
export function ReagendarDialog({ marcacao, pendente, onReagendar, onClose }: { marcacao: Marcacao; pendente: boolean; onReagendar: (inicio: string, feito: () => void) => void; onClose: () => void }) {
  const [inicio, setInicio] = useState<string | null>(null);

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent className="sm:max-w-4xl">
        <DialogHeader>
          <DialogTitle>Remarcar consulta</DialogTitle>
          <DialogDescription>
            {marcacao.especialidade.nome} com {marcacao.medico.nome}. Horário actual: {formatarConsulta(marcacao.inicio)}.
          </DialogDescription>
        </DialogHeader>
        <VagaPicker medicoId={marcacao.medico.id} modalidade={marcacao.modalidade} value={inicio} onChange={setInicio} />
        <DialogFooter>
          <Button variant="outline" onClick={onClose}>
            Cancelar
          </Button>
          <Button
            disabled={!inicio || pendente}
            onClick={() =>
              inicio &&
              onReagendar(inicio, () => {
                toast.success(`Consulta remarcada para ${formatarConsulta(inicio)}.`);
                onClose();
              })
            }
          >
            Remarcar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
