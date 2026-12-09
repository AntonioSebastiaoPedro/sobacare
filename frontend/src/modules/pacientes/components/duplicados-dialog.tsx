"use client";

import { GitMerge } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { formatarData } from "@/shared/lib/angola";
import { cn } from "@/shared/lib/utils";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { CAMPOS_FUSAO, useDuplicados, useFundirPacientes, type CampoFusao, type Paciente, type ParDuplicado } from "../api";

const ROTULOS: Record<CampoFusao, string> = {
  nome: "Nome",
  bi: "B.I.",
  data_nascimento: "Nascimento",
  sexo: "Sexo",
  telefone: "Telefone",
  email: "E-mail",
  convenio: "Convénio",
};
const MOTIVOS = { nome_nascimento: "Mesmo nome e data de nascimento", telefone: "Mesmo telefone" } as const;

const valor = (p: Paciente, campo: CampoFusao) => (campo === "data_nascimento" && p.data_nascimento ? formatarData(`${p.data_nascimento}T12:00:00`) : (p[campo] ?? null));

/** Fichas que parecem a mesma pessoa: escolhe a que fica e, campo a campo, os dados a manter. */
export function DuplicadosDialog({ onClose }: { onClose: () => void }) {
  const { data: pares, isPending } = useDuplicados(true);
  const [escolhido, setEscolhido] = useState<ParDuplicado | null>(null);

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent className="sm:max-w-3xl">
        <DialogHeader>
          <DialogTitle>Fichas duplicadas</DialogTitle>
          <DialogDescription>
            Só fichas registadas ao balcão (sem conta de utente). A fusão passa as consultas para a ficha que fica e arquiva a outra; não se pode desfazer.
          </DialogDescription>
        </DialogHeader>
        {escolhido ? (
          <Fusao par={escolhido} onVoltar={() => setEscolhido(null)} onFeito={() => setEscolhido(null)} />
        ) : isPending ? (
          <TableSkeleton linhas={3} />
        ) : !pares?.length ? (
          <EmptyState icon={GitMerge} titulo="Sem duplicados à vista" descricao="Não encontrámos fichas parecidas sem conta de utente." />
        ) : (
          <ul className="max-h-96 divide-y overflow-y-auto">
            {pares.map((par) => (
              <li key={`${par.a.id}-${par.b.id}`} className="flex items-center justify-between gap-3 py-3 text-sm">
                <div className="min-w-0">
                  <p className="font-medium">
                    {par.a.nome} <span className="text-muted-foreground">({par.a.processo})</span> · {par.b.nome} <span className="text-muted-foreground">({par.b.processo})</span>
                  </p>
                  <p className="text-xs text-muted-foreground">{MOTIVOS[par.motivo]}</p>
                </div>
                <Button size="sm" variant="outline" onClick={() => setEscolhido(par)}>
                  Rever
                </Button>
              </li>
            ))}
          </ul>
        )}
        {!escolhido ? (
          <DialogFooter>
            <Button variant="outline" onClick={onClose}>
              Fechar
            </Button>
          </DialogFooter>
        ) : null}
      </DialogContent>
    </Dialog>
  );
}

function Fusao({ par, onVoltar, onFeito }: { par: ParDuplicado; onVoltar: () => void; onFeito: () => void }) {
  const fundir = useFundirPacientes();
  const [principalA, setPrincipalA] = useState(true);
  const [escolhas, setEscolhas] = useState<Partial<Record<CampoFusao, "principal" | "duplicado">>>({});
  const principal = principalA ? par.a : par.b;
  const duplicado = principalA ? par.b : par.a;

  // O valor que fica: o escolhido, ou o da principal (ou o do duplicado, se a principal não tiver).
  const origemDe = (campo: CampoFusao): "principal" | "duplicado" => {
    const escolha = escolhas[campo];
    if (escolha) return valor(escolha === "principal" ? principal : duplicado, campo) !== null ? escolha : escolha === "principal" ? "duplicado" : "principal";
    return valor(principal, campo) !== null ? "principal" : "duplicado";
  };

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-2 text-sm">
        <span className="text-muted-foreground">Ficha que fica:</span>
        {[par.a, par.b].map((p, i) => (
          <Button key={p.id} size="sm" variant={(i === 0) === principalA ? "default" : "outline"} onClick={() => { setPrincipalA(i === 0); setEscolhas({}); }}>
            {p.processo} · {p.nome}
          </Button>
        ))}
      </div>
      <table className="w-full text-sm">
        <thead>
          <tr className="text-left text-xs uppercase text-muted-foreground">
            <th className="py-1">Campo</th>
            <th>Ficha que fica</th>
            <th>Ficha a arquivar</th>
          </tr>
        </thead>
        <tbody>
          {CAMPOS_FUSAO.map((campo) => {
            const origem = origemDe(campo);
            const celula = (qual: "principal" | "duplicado", ficha: Paciente) => {
              const v = valor(ficha, campo);
              return (
                <button
                  type="button"
                  disabled={v === null}
                  onClick={() => setEscolhas((e) => ({ ...e, [campo]: qual }))}
                  className={cn("w-full rounded-md border px-2 py-1 text-left disabled:opacity-40", origem === qual && v !== null ? "border-primary bg-accent" : "border-transparent hover:border-border")}
                >
                  {v ?? "—"}
                </button>
              );
            };
            return (
              <tr key={campo} className="border-t">
                <td className="py-1 pr-2 text-muted-foreground">{ROTULOS[campo]}</td>
                <td className="py-1 pr-2">{celula("principal", principal)}</td>
                <td className="py-1">{celula("duplicado", duplicado)}</td>
              </tr>
            );
          })}
        </tbody>
      </table>
      <p className="text-xs text-muted-foreground">Clique no valor que quer manter. Os campos vazios são sempre completados pela outra ficha.</p>
      <div className="flex justify-end gap-2">
        <Button variant="outline" onClick={onVoltar}>
          Voltar
        </Button>
        <Button
          disabled={fundir.isPending}
          onClick={() =>
            fundir.mutate(
              { principal_id: principal.id, duplicado_id: duplicado.id, manter: Object.fromEntries(CAMPOS_FUSAO.map((c) => [c, origemDe(c)])) },
              {
                onSuccess: () => {
                  toast.success(`Fichas fundidas em ${principal.processo}.`);
                  onFeito();
                },
                onError: (e) => toast.error(e.message),
              },
            )
          }
        >
          <GitMerge className="size-4" /> Fundir fichas
        </Button>
      </div>
    </div>
  );
}
