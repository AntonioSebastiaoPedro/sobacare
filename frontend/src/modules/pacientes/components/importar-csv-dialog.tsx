"use client";

import { FileSpreadsheet, Loader2 } from "lucide-react";
import { useRef, useState } from "react";
import { toast } from "sonner";
import { StatusBadge } from "@/shared/components/status-badge";
import { Alert, AlertDescription } from "@/shared/ui/alert";
import { Button } from "@/shared/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/shared/ui/dialog";
import { useImportarPacientes, type RelatorioImportacao } from "../api";

const MODELO = "Nome;Telefone;E-mail;B.I.;Data de nascimento;Sexo;Convénio\nMaria Ngola;923000111;maria@exemplo.ao;0012345LA042;15/03/1985;F;Unitel\n";

function descarregarModelo() {
  const url = URL.createObjectURL(new Blob(["﻿" + MODELO], { type: "text/csv;charset=utf-8" }));
  const a = document.createElement("a");
  a.href = url;
  a.download = "modelo-pacientes.csv";
  a.click();
  URL.revokeObjectURL(url);
}

const tons = { erro: "danger", ligada: "info", existente: "neutral" } as const;
const etiquetas = { erro: "Erro", ligada: "Ligada", existente: "Já existe" } as const;

/** Importar a base de pacientes por CSV: escolhe o ficheiro, vê o relatório e só depois confirma. */
export function ImportarCsvDialog({ onClose }: { onClose: () => void }) {
  const importar = useImportarPacientes();
  const entrada = useRef<HTMLInputElement>(null);
  const [ficheiro, setFicheiro] = useState<File | null>(null);
  const [relatorio, setRelatorio] = useState<RelatorioImportacao | null>(null);

  const executar = (confirmar: boolean) => {
    if (!ficheiro) return;
    importar.mutate(
      { ficheiro, confirmar },
      {
        onSuccess: (r) => {
          setRelatorio(r);
          if (!r.simulacao) {
            toast.success(`${r.novas} paciente(s) importado(s), ${r.ligadas} ligado(s) à instituição.`);
            onClose();
          }
        },
        onError: (e) => toast.error(e.message),
      },
    );
  };

  const nadaAImportar = relatorio !== null && relatorio.novas + relatorio.ligadas === 0;

  return (
    <Dialog open onOpenChange={(o) => !o && onClose()}>
      <DialogContent className="sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>Importar base de pacientes (CSV)</DialogTitle>
          <DialogDescription>
            Colunas: nome e telefone (obrigatórias), e-mail, B.I., data de nascimento, sexo e convénio. Até 5 000 linhas. Um B.I. que já exista na rede liga a ficha à
            instituição sem alterar os dados dela.
          </DialogDescription>
        </DialogHeader>
        <div className="flex flex-wrap items-center gap-3">
          <input
            ref={entrada}
            type="file"
            accept=".csv,text/csv,text/plain"
            className="hidden"
            onChange={(e) => {
              setFicheiro(e.target.files?.[0] ?? null);
              setRelatorio(null);
            }}
          />
          <Button variant="outline" onClick={() => entrada.current?.click()}>
            <FileSpreadsheet className="size-4" /> {ficheiro ? ficheiro.name : "Escolher ficheiro"}
          </Button>
          <Button variant="link" className="h-auto p-0" onClick={descarregarModelo}>
            Descarregar modelo
          </Button>
        </div>

        {relatorio ? (
          <div className="space-y-3">
            <div className="grid grid-cols-2 gap-2 text-center text-sm sm:grid-cols-4">
              {[
                ["Novas", relatorio.novas],
                ["Ligadas", relatorio.ligadas],
                ["Já existem", relatorio.existentes],
                ["Com erros", relatorio.erros],
              ].map(([nome, n]) => (
                <div key={nome} className="rounded-lg border p-2">
                  <p className="text-xl font-bold">{n}</p>
                  <p className="text-xs text-muted-foreground">{nome}</p>
                </div>
              ))}
            </div>
            {relatorio.linhas.length > 0 ? (
              <ul className="max-h-60 divide-y overflow-y-auto rounded-lg border text-sm">
                {relatorio.linhas.map((l) => (
                  <li key={l.linha} className="flex items-start gap-3 p-2">
                    <span className="w-14 shrink-0 text-muted-foreground">Linha {l.linha}</span>
                    <span className="min-w-0 flex-1">
                      <span className="font-medium">{l.nome || "(sem nome)"}</span>
                      <span className="block text-xs text-muted-foreground">{l.mensagem}</span>
                    </span>
                    <StatusBadge tom={tons[l.estado]}>{etiquetas[l.estado]}</StatusBadge>
                  </li>
                ))}
              </ul>
            ) : null}
            {relatorio.erros > 0 && !nadaAImportar ? (
              <Alert>
                <AlertDescription>As linhas com erro ficam de fora; as restantes são importadas. Pode corrigir o ficheiro e carregá-lo outra vez.</AlertDescription>
              </Alert>
            ) : null}
          </div>
        ) : null}

        <DialogFooter>
          <Button variant="outline" onClick={onClose}>
            Cancelar
          </Button>
          {relatorio && !nadaAImportar ? (
            <Button onClick={() => executar(true)} disabled={importar.isPending}>
              {importar.isPending ? <Loader2 className="size-4 animate-spin" /> : null} Confirmar importação ({relatorio.novas + relatorio.ligadas})
            </Button>
          ) : (
            <Button onClick={() => executar(false)} disabled={!ficheiro || importar.isPending}>
              {importar.isPending ? <Loader2 className="size-4 animate-spin" /> : null} Pré-visualizar
            </Button>
          )}
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
