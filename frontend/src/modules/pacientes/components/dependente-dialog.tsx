"use client";

import { useState } from "react";
import { toast } from "sonner";
import { ApiError } from "@/shared/api/client";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { PARENTESCOS, useGuardarDependente, type DependenteInput, type Paciente } from "../api";

export function DependenteDialog({ dependente, onClose }: { dependente?: Paciente; onClose: () => void }) {
  const guardar = useGuardarDependente();
  const [dados, setDados] = useState<DependenteInput>({
    nome: dependente?.nome ?? "",
    parentesco: dependente?.parentesco ?? "Filho",
    bi: dependente?.bi ?? "",
    data_nascimento: dependente?.data_nascimento ?? "",
    sexo: dependente?.sexo ?? "",
    convenio: dependente?.convenio ?? "",
  });
  const [erros, setErros] = useState<Record<string, string>>({});
  const mudar = (k: keyof DependenteInput, v: string) => setDados((d) => ({ ...d, [k]: v }));

  const guardarDados = () =>
    guardar.mutate(
      { ...dados, id: dependente?.id },
      {
        onSuccess: () => {
          toast.success(dependente ? "Dados actualizados." : `${dados.nome} foi adicionado(a) à família.`);
          onClose();
        },
        onError: (e) => {
          if (e instanceof ApiError && e.isValidation) setErros(Object.fromEntries(Object.entries(e.errors).map(([k, v]) => [k, v[0]])));
          else toast.error(e.message);
        },
      },
    );

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{dependente ? `Editar ${dependente.nome}` : "Adicionar dependente"}</DialogTitle>
        </DialogHeader>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Nome completo" htmlFor="dp-nome" error={erros.nome} className="sm:col-span-2">
            <Input id="dp-nome" value={dados.nome} onChange={(e) => mudar("nome", e.target.value)} />
          </Field>
          <Field label="Parentesco" htmlFor="dp-par" error={erros.parentesco}>
            <NativeSelect id="dp-par" value={dados.parentesco} onChange={(e) => mudar("parentesco", e.target.value)}>
              {PARENTESCOS.map((p) => (
                <option key={p}>{p}</option>
              ))}
            </NativeSelect>
          </Field>
          <Field label="Data de nascimento" htmlFor="dp-nasc" error={erros.data_nascimento}>
            <Input id="dp-nasc" type="date" value={dados.data_nascimento} onChange={(e) => mudar("data_nascimento", e.target.value)} />
          </Field>
          <Field label="N.º do B.I. (opcional)" htmlFor="dp-bi" error={erros.bi} hint="Menores sem B.I. podem ficar em branco.">
            <Input id="dp-bi" value={dados.bi} onChange={(e) => mudar("bi", e.target.value)} />
          </Field>
          <Field label="Sexo" htmlFor="dp-sexo" error={erros.sexo}>
            <NativeSelect id="dp-sexo" value={dados.sexo} onChange={(e) => mudar("sexo", e.target.value)}>
              <option value="">—</option>
              <option value="F">Feminino</option>
              <option value="M">Masculino</option>
            </NativeSelect>
          </Field>
          <Field label="Convénio / seguro (opcional)" htmlFor="dp-conv" error={erros.convenio} className="sm:col-span-2">
            <Input id="dp-conv" placeholder="ENSA, Saham, Unitel…" value={dados.convenio} onChange={(e) => mudar("convenio", e.target.value)} />
          </Field>
        </div>
        <DialogFooter>
          <Button variant="outline" onClick={onClose}>
            Cancelar
          </Button>
          <Button onClick={guardarDados} disabled={guardar.isPending}>
            Guardar
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
