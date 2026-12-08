"use client";

import { useState } from "react";
import { toast } from "sonner";
import { Field } from "@/shared/components/field";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { useCriarBloqueio } from "../api";

export function BloqueioDialog({ medicoId, open, onOpenChange }: { medicoId: string; open: boolean; onOpenChange: (o: boolean) => void }) {
  const criar = useCriarBloqueio();
  const hoje = new Date().toISOString().slice(0, 10);
  const [dados, setDados] = useState({ inicio: `${hoje}T08:00`, fim: `${hoje}T18:00`, motivo: "" });

  const submeter = () =>
    criar.mutate(
      { medico_id: medicoId, ...dados },
      {
        onSuccess: () => {
          toast.success("Ausência registada: o médico deixa de ter vagas nesse período.");
          onOpenChange(false);
        },
        onError: (e) => toast.error(e.message),
      },
    );

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Registar ausência</DialogTitle>
          <DialogDescription>Férias, formação ou indisponibilidade. As consultas já marcadas nesse período não são canceladas, mas os pacientes são avisados.</DialogDescription>
        </DialogHeader>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Início" htmlFor="b-ini">
            <Input id="b-ini" type="datetime-local" value={dados.inicio} onChange={(e) => setDados((d) => ({ ...d, inicio: e.target.value }))} />
          </Field>
          <Field label="Fim" htmlFor="b-fim">
            <Input id="b-fim" type="datetime-local" value={dados.fim} onChange={(e) => setDados((d) => ({ ...d, fim: e.target.value }))} />
          </Field>
          <Field label="Motivo" htmlFor="b-mot" className="sm:col-span-2">
            <Input id="b-mot" placeholder="Férias" value={dados.motivo} onChange={(e) => setDados((d) => ({ ...d, motivo: e.target.value }))} />
          </Field>
        </div>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>
            Cancelar
          </Button>
          <Button onClick={submeter} disabled={criar.isPending}>
            Registar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
