"use client";

import { Search, UserPlus } from "lucide-react";
import { useDeferredValue, useState } from "react";
import { toast } from "sonner";
import { useMedicos } from "@/modules/corpo-clinico/api";
import { usePacientesInstituicao, useRegistarPaciente, type Paciente } from "@/modules/pacientes/api";
import { Field } from "@/shared/components/field";
import { NativeSelect } from "@/shared/components/native-select";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { Input } from "@/shared/ui/input";
import { useMarcarNaRecepcao } from "../api";
import type { Modalidade } from "../types";
import { formatarConsulta, VagaPicker } from "./vaga-picker";

/** Marcação ao balcão ou por telefone: paciente (pesquisa ou registo rápido), médico, vaga. Fica confirmada. */
export function MarcacaoRecepcaoDialog({ onClose, inicial }: { onClose: () => void; inicial?: { medicoId: string; inicio: string; modalidade?: Modalidade } }) {
  const [pesquisa, setPesquisa] = useState("");
  const { data: pacientes } = usePacientesInstituicao(useDeferredValue(pesquisa));
  const registar = useRegistarPaciente();
  const [novo, setNovo] = useState<{ nome: string; telefone: string; bi: string } | null>(null);
  const [paciente, setPaciente] = useState<Paciente | null>(null);
  const { data: medicos } = useMedicos({ activo: true });
  const [medicoId, setMedicoId] = useState(inicial?.medicoId ?? "");
  const [especialidadeId, setEspecialidadeId] = useState("");
  const [modalidade, setModalidade] = useState<Modalidade>(inicial?.modalidade ?? "presencial");
  const [inicio, setInicio] = useState<string | null>(inicial?.inicio ?? null);
  const marcar = useMarcarNaRecepcao();

  const medico = medicos?.data.find((m) => m.id === medicoId);
  const especialidade = especialidadeId || medico?.especialidades[0]?.id || "";

  const registarNovo = () =>
    novo &&
    registar.mutate(
      { nome: novo.nome, telefone: novo.telefone, bi: novo.bi || undefined },
      {
        onSuccess: (p) => {
          setPaciente(p);
          setNovo(null);
          toast.success(`Paciente ${p.processo} registado.`);
        },
        onError: (e) => toast.error(e.message),
      },
    );

  const confirmar = () =>
    paciente &&
    medico &&
    inicio &&
    marcar.mutate(
      { paciente_id: paciente.id, medico_id: medico.id, especialidade_id: especialidade, inicio, modalidade },
      {
        onSuccess: (m) => {
          toast.success(`Consulta ${m.codigo} marcada para ${formatarConsulta(m.inicio)}.`);
          onClose();
        },
        onError: (e) => toast.error(e.message),
      },
    );

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-4xl">
        <DialogHeader>
          <DialogTitle>Nova marcação (recepção)</DialogTitle>
        </DialogHeader>

        <section className="space-y-2">
          <p className="text-sm font-semibold">1. Paciente</p>
          {paciente ? (
            <div className="flex items-center justify-between rounded-lg border bg-accent/50 p-3 text-sm">
              <span>
                <strong>{paciente.nome}</strong> · {paciente.processo} · {paciente.telefone}
              </span>
              <Button variant="ghost" size="sm" onClick={() => setPaciente(null)}>
                Trocar
              </Button>
            </div>
          ) : novo ? (
            <div className="grid gap-3 rounded-lg border p-3 sm:grid-cols-[1fr_180px_160px_auto] sm:items-end">
              <Field label="Nome completo" htmlFor="np-nome">
                <Input id="np-nome" value={novo.nome} onChange={(e) => setNovo({ ...novo, nome: e.target.value })} />
              </Field>
              <Field label="Telemóvel" htmlFor="np-tel">
                <Input id="np-tel" placeholder="+244 923 000 000" value={novo.telefone} onChange={(e) => setNovo({ ...novo, telefone: e.target.value })} />
              </Field>
              <Field label="B.I. (opcional)" htmlFor="np-bi">
                <Input id="np-bi" value={novo.bi} onChange={(e) => setNovo({ ...novo, bi: e.target.value })} />
              </Field>
              <div className="flex gap-2">
                <Button onClick={registarNovo} disabled={registar.isPending}>
                  Registar
                </Button>
                <Button variant="ghost" onClick={() => setNovo(null)}>
                  Voltar
                </Button>
              </div>
            </div>
          ) : (
            <>
              <div className="flex gap-2">
                <div className="relative flex-1">
                  <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                  <Input className="pl-9" placeholder="Pesquisar por nome, processo, B.I. ou telefone…" value={pesquisa} onChange={(e) => setPesquisa(e.target.value)} />
                </div>
                <Button variant="outline" onClick={() => setNovo({ nome: pesquisa, telefone: "", bi: "" })}>
                  <UserPlus className="size-4" /> Novo paciente
                </Button>
              </div>
              <div className="max-h-40 divide-y overflow-y-auto rounded-lg border">
                {(pacientes?.data ?? []).map((p) => (
                  <button key={p.id} type="button" onClick={() => setPaciente(p)} className="flex w-full justify-between px-3 py-2 text-left text-sm hover:bg-muted">
                    <span className="font-medium">{p.nome}</span>
                    <span className="text-muted-foreground">
                      {p.processo} · {p.telefone}
                    </span>
                  </button>
                ))}
                {pacientes && pacientes.data.length === 0 ? <p className="px-3 py-2 text-sm text-muted-foreground">Nenhum paciente encontrado. Registe um novo.</p> : null}
              </div>
            </>
          )}
        </section>

        <section className={cn("space-y-2", !paciente && "pointer-events-none opacity-50")}>
          <p className="text-sm font-semibold">2. Médico e horário</p>
          <div className="grid gap-3 sm:grid-cols-3">
            <NativeSelect
              aria-label="Médico"
              value={medicoId}
              onChange={(e) => {
                setMedicoId(e.target.value);
                setEspecialidadeId("");
                setInicio(null);
              }}
            >
              <option value="">Escolha o médico…</option>
              {(medicos?.data ?? []).map((m) => (
                <option key={m.id} value={m.id}>
                  {m.nome}
                </option>
              ))}
            </NativeSelect>
            <NativeSelect aria-label="Especialidade" value={especialidade} onChange={(e) => setEspecialidadeId(e.target.value)} disabled={!medico}>
              {(medico?.especialidades ?? []).map((e) => (
                <option key={e.id} value={e.id}>
                  {e.nome}
                </option>
              ))}
            </NativeSelect>
            <NativeSelect
              aria-label="Modalidade"
              value={modalidade}
              onChange={(e) => {
                setModalidade(e.target.value as Modalidade);
                setInicio(null);
              }}
            >
              <option value="presencial">Presencial</option>
              {medico?.aceita_teleconsulta ? <option value="teleconsulta">Teleconsulta</option> : null}
            </NativeSelect>
          </div>
          {medico ? <VagaPicker medicoId={medico.id} modalidade={modalidade} value={inicio} onChange={setInicio} /> : null}
        </section>

        <DialogFooter>
          <Button variant="outline" onClick={onClose}>
            Cancelar
          </Button>
          <Button onClick={confirmar} disabled={!paciente || !medico || !inicio || marcar.isPending}>
            {inicio ? `Marcar ${formatarConsulta(inicio)}` : "Marcar"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
