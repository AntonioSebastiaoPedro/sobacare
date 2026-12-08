"use client";

import { ArrowLeft, MapPin, Video } from "lucide-react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useState } from "react";
import { useMedicoPublico } from "@/modules/corpo-clinico/api";
import { formatarKz } from "@/modules/corpo-clinico/types";
import { VagaPicker, formatarConsulta } from "@/modules/marcacoes/components/vaga-picker";
import type { Modalidade } from "@/modules/marcacoes/types";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { linkMarcar } from "../marcar-link";

export function MedicoPublicoPage() {
  const { id } = useParams<{ id: string }>();
  const { data: medico, isPending, isError } = useMedicoPublico(id);
  const [modalidade, setModalidade] = useState<Modalidade>("presencial");
  const [especialidade, setEspecialidade] = useState("");
  const [inicio, setInicio] = useState<string | null>(null);

  if (isPending) return <main className="mx-auto max-w-5xl px-4 py-10"><TableSkeleton /></main>;
  if (isError || !medico) return <main className="mx-auto max-w-5xl px-4 py-10"><Card><EmptyState titulo="Médico não encontrado" /></Card></main>;

  const esp = especialidade || medico.especialidades[0]?.id;
  const oferta = medico.especialidades.find((e) => e.id === esp);

  return (
    <main className="mx-auto max-w-5xl space-y-6 px-4 py-10">
      <Link href="/pesquisa" className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
        <ArrowLeft className="size-4" /> Voltar à pesquisa
      </Link>
      <Card>
        <CardContent className="space-y-2 p-6">
          <p className="text-sm font-semibold text-primary">{medico.especialidades.map((e) => e.nome).join(" · ")}</p>
          <h1 className="text-3xl font-bold">{medico.nome}</h1>
          <p className="flex items-center gap-1 text-muted-foreground">
            <MapPin className="size-4" />
            <Link href={`/instituicoes/${medico.instituicao?.slug}`} className="hover:underline">
              {medico.instituicao?.nome}
            </Link>
            {medico.unidade ? ` – ${medico.unidade.nome}${medico.unidade.endereco ? `, ${medico.unidade.endereco}` : ""}` : ""}
          </p>
          {medico.aceita_teleconsulta ? (
            <p className="flex items-center gap-1 text-sm text-primary">
              <Video className="size-4" /> Também faz teleconsultas
            </p>
          ) : null}
          {medico.apresentacao ? <p className="pt-2">{medico.apresentacao}</p> : null}
        </CardContent>
      </Card>
      <Card>
        <CardHeader className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <div>
            <CardTitle>Horários disponíveis</CardTitle>
            {oferta?.preco || oferta?.duracao_consulta_min ? (
              <p className="mt-1 text-sm text-muted-foreground">
                Consulta de {oferta.nome}
                {oferta.preco ? <>: <strong className="text-foreground">{formatarKz(oferta.preco)}</strong></> : null}
                {oferta.duracao_consulta_min ? ` · cerca de ${oferta.duracao_consulta_min} min` : ""}
                {oferta.preco ? " (pago na instituição)" : ""}
              </p>
            ) : null}
          </div>
          <div className="flex gap-2">
            {medico.especialidades.length > 1 ? (
              <NativeSelect aria-label="Especialidade" value={esp} onChange={(e) => setEspecialidade(e.target.value)}>
                {medico.especialidades.map((e) => (
                  <option key={e.id} value={e.id}>
                    {e.nome}
                  </option>
                ))}
              </NativeSelect>
            ) : null}
            <NativeSelect
              aria-label="Modalidade"
              value={modalidade}
              onChange={(e) => {
                setModalidade(e.target.value as Modalidade);
                setInicio(null);
              }}
            >
              <option value="presencial">Presencial</option>
              {medico.aceita_teleconsulta ? <option value="teleconsulta">Teleconsulta</option> : null}
            </NativeSelect>
          </div>
        </CardHeader>
        <CardContent className="space-y-4">
          <VagaPicker medicoId={medico.id} modalidade={modalidade} value={inicio} onChange={setInicio} />
          <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-accent/40 p-4">
            <p className="text-sm">{inicio ? <>Horário escolhido: <strong>{formatarConsulta(inicio)}</strong></> : "Escolha um horário para continuar."}</p>
            <Button asChild disabled={!inicio}>
              <Link aria-disabled={!inicio} href={inicio ? `${linkMarcar({ medico: medico.id, especialidade: esp, inicio })}&modalidade=${modalidade}` : "#"}>
                Marcar consulta
              </Link>
            </Button>
          </div>
          <p className="text-xs text-muted-foreground">Precisa de conta SobaCare (gratuita) para confirmar a marcação.</p>
        </CardContent>
      </Card>
    </main>
  );
}
