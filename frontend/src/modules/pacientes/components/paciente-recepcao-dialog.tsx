"use client";

import { useState } from "react";
import { toast } from "sonner";
import { ApiError } from "@/shared/api/client";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { useCorrigirPaciente, useRegistarPaciente, type Paciente } from "../api";

/** Registar (ou corrigir, se foi registado ao balcão) um paciente na recepção. */
export function PacienteRecepcaoDialog({ paciente, onClose, onGuardado }: { paciente?: Paciente; onClose: () => void; onGuardado?: (p: Paciente) => void }) {
  const registar = useRegistarPaciente();
  const corrigir = useCorrigirPaciente();
  const [dados, setDados] = useState({
    nome: paciente?.nome ?? "",
    telefone: paciente?.telefone ?? "",
    email: paciente?.email ?? "",
    bi: paciente?.bi ?? "",
    data_nascimento: paciente?.data_nascimento ?? "",
    sexo: paciente?.sexo ?? "",
    convenio: paciente?.convenio ?? "",
  });
  const [erros, setErros] = useState<Record<string, string>>({});
  const mudar = (k: keyof typeof dados, v: string) => setDados((d) => ({ ...d, [k]: v }));

  const callbacks = {
    onSuccess: (p: Paciente) => {
      toast.success(paciente ? "Ficha actualizada." : `Paciente registado: ${p.processo}.`);
      onGuardado?.(p);
      onClose();
    },
    onError: (e: Error) => {
      if (e instanceof ApiError && e.isValidation) setErros(Object.fromEntries(Object.entries(e.errors).map(([k, v]) => [k, v[0]])));
      else toast.error(e.message);
    },
  };
  const guardar = () => (paciente ? corrigir.mutate({ ...dados, id: paciente.id }, callbacks) : registar.mutate(dados, callbacks));

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent className="sm:max-w-xl">
        <DialogHeader>
          <DialogTitle>{paciente ? `Corrigir ficha ${paciente.processo}` : "Registar novo paciente"}</DialogTitle>
          <DialogDescription>Se o B.I. já existir na rede SobaCare, a ficha existente é reaproveitada.</DialogDescription>
        </DialogHeader>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Nome completo" htmlFor="pr-nome" error={erros.nome} className="sm:col-span-2">
            <Input id="pr-nome" value={dados.nome} onChange={(e) => mudar("nome", e.target.value)} />
          </Field>
          <Field label="Telemóvel" htmlFor="pr-tel" error={erros.telefone}>
            <Input id="pr-tel" placeholder="+244 923 000 000" value={dados.telefone} onChange={(e) => mudar("telefone", e.target.value)} />
          </Field>
          <Field label="E-mail" htmlFor="pr-email" error={erros.email}>
            <Input id="pr-email" type="email" value={dados.email} onChange={(e) => mudar("email", e.target.value)} />
          </Field>
          <Field label="N.º do B.I." htmlFor="pr-bi" error={erros.bi}>
            <Input id="pr-bi" value={dados.bi} onChange={(e) => mudar("bi", e.target.value)} />
          </Field>
          <Field label="Data de nascimento" htmlFor="pr-nasc" error={erros.data_nascimento}>
            <Input id="pr-nasc" type="date" value={dados.data_nascimento} onChange={(e) => mudar("data_nascimento", e.target.value)} />
          </Field>
          <Field label="Sexo" htmlFor="pr-sexo" error={erros.sexo}>
            <NativeSelect id="pr-sexo" value={dados.sexo} onChange={(e) => mudar("sexo", e.target.value)}>
              <option value="">—</option>
              <option value="F">Feminino</option>
              <option value="M">Masculino</option>
            </NativeSelect>
          </Field>
          <Field label="Convénio" htmlFor="pr-conv" error={erros.convenio}>
            <Input id="pr-conv" placeholder="ENSA, Saham, Unitel… (vazio = particular)" value={dados.convenio} onChange={(e) => mudar("convenio", e.target.value)} />
          </Field>
        </div>
        <DialogFooter>
          <Button variant="outline" onClick={onClose}>
            Cancelar
          </Button>
          <Button onClick={guardar} disabled={registar.isPending || corrigir.isPending}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
