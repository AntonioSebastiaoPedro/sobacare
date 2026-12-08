"use client";

import { CheckCircle2, MapPin, Stethoscope, Video } from "lucide-react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useState } from "react";
import { useCatalogoEspecialidades, useMedicoPublico, usePesquisaMedicos } from "@/modules/corpo-clinico/api";
import { precoConsulta, type MedicoPublico } from "@/modules/corpo-clinico/types";
import { useMeusPacientes } from "@/modules/pacientes/api";
import { ApiError } from "@/shared/api/client";
import { EmptyState } from "@/shared/components/empty-state";
import { Field } from "@/shared/components/field";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PageHeader } from "@/shared/components/page-header";
import { PROVINCIAS } from "@/shared/lib/angola";
import { cn } from "@/shared/lib/utils";
import { Alert, AlertDescription } from "@/shared/ui/alert";
import { Button } from "@/shared/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/shared/ui/card";
import { Textarea } from "@/shared/ui/textarea";
import { useMarcar } from "../api";
import { InscreverListaEspera } from "../components/lista-espera";
import { formatarConsulta, VagaPicker } from "../components/vaga-picker";
import type { Marcacao, Modalidade } from "../types";

function Passo({ numero, titulo, children, activo = true }: { numero: number; titulo: string; children: React.ReactNode; activo?: boolean }) {
  return (
    <Card className={cn(!activo && "opacity-50")}>
      <CardHeader className="flex flex-row items-center gap-3">
        <span className="flex size-7 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground">{numero}</span>
        <CardTitle>{titulo}</CardTitle>
      </CardHeader>
      {activo ? <CardContent>{children}</CardContent> : null}
    </Card>
  );
}

export function NovaMarcacaoPage() {
  // Vindo da pesquisa pública ou da Família: ?paciente=&medico=&especialidade=&inicio=&modalidade=
  const params = useSearchParams();
  const { data: pacientes } = useMeusPacientes();
  const { data: especialidades = [] } = useCatalogoEspecialidades();
  const [pacienteId, setPacienteId] = useState(params.get("paciente") ?? "");
  const [especialidadeId, setEspecialidadeId] = useState(params.get("especialidade") ?? "");
  const [modalidade, setModalidade] = useState<Modalidade>(params.get("modalidade") === "teleconsulta" ? "teleconsulta" : "presencial");
  const [provincia, setProvincia] = useState("");
  const [medicoEscolhido, setMedico] = useState<MedicoPublico | null>(null);
  const [usarMedicoDaUrl, setUsarMedicoDaUrl] = useState(true);
  const { data: medicoDaUrl } = useMedicoPublico(params.get("medico"));
  const medico = medicoEscolhido ?? (usarMedicoDaUrl ? (medicoDaUrl ?? null) : null);
  const [inicio, setInicio] = useState<string | null>(params.get("inicio"));
  const [observacoes, setObservacoes] = useState("");
  // Uma chave por tentativa: repetir o clique (ou a rede repetir o pedido) não cria duas marcações.
  const [chave, setChave] = useState(() => crypto.randomUUID());
  const marcar = useMarcar();
  const [feita, setFeita] = useState<Marcacao | null>(null);

  const paciente = pacienteId || pacientes?.[0]?.id || "";
  const { data: medicos, isFetching } = usePesquisaMedicos(
    { especialidade_id: especialidadeId, provincia: provincia || undefined, teleconsulta: modalidade === "teleconsulta" || undefined },
    !!especialidadeId,
  );

  const escolherMedico = (m: MedicoPublico) => {
    setMedico(m);
    setInicio(null);
  };

  const confirmar = () => {
    if (!medico || !inicio) return;
    marcar.mutate(
      { paciente_id: paciente, medico_id: medico.id, especialidade_id: especialidadeId, inicio, modalidade, observacoes: observacoes || undefined, chave },
      {
        onSuccess: setFeita,
        onError: (e) => {
          if (e instanceof ApiError && e.code === "VAGA_INDISPONIVEL") {
            setInicio(null);
            setChave(crypto.randomUUID());
          }
        },
      },
    );
  };

  if (feita) {
    return (
      <Card className="mx-auto max-w-xl">
        <CardContent className="flex flex-col items-center gap-3 py-12 text-center">
          <CheckCircle2 className="size-12 text-success" />
          <h1 className="text-2xl font-bold">{feita.estado === "confirmada" ? "Consulta marcada" : "Pedido de consulta enviado"}</h1>
          <p className="text-muted-foreground">
            {feita.especialidade.nome} com {feita.medico.nome}, {formatarConsulta(feita.inicio)}.{" "}
            {feita.estado === "confirmada"
              ? "A consulta está confirmada; vai receber os detalhes por WhatsApp, SMS ou e-mail."
              : "A instituição vai confirmar e receberá a confirmação por WhatsApp, SMS ou e-mail."}
          </p>
          <p className="text-sm">
            Código: <strong>{feita.codigo}</strong>
          </p>
          <Button asChild className="mt-2">
            <Link href="/utente/consultas">Ver as minhas consultas</Link>
          </Button>
        </CardContent>
      </Card>
    );
  }

  return (
    <>
      <PageHeader eyebrow="Consultas / Nova marcação" title="Marcar consulta" description="Escolha a especialidade, o médico e o horário que lhe convém." />
      <div className="space-y-4">
        <Passo numero={1} titulo="Para quem e que especialidade">
          <div className="grid gap-4 md:grid-cols-4">
            <Field label="Paciente" htmlFor="nm-pac">
              <NativeSelect id="nm-pac" value={paciente} onChange={(e) => setPacienteId(e.target.value)}>
                {(pacientes ?? []).map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.nome}
                    {p.titular ? " (eu)" : p.parentesco ? ` (${p.parentesco})` : ""}
                  </option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Especialidade" htmlFor="nm-esp">
              <NativeSelect
                id="nm-esp"
                value={especialidadeId}
                onChange={(e) => {
                  setEspecialidadeId(e.target.value);
                  setMedico(null);
                  setUsarMedicoDaUrl(false);
                  setInicio(null);
                }}
              >
                <option value="">Escolha…</option>
                {especialidades.map((e) => (
                  <option key={e.id} value={e.id}>
                    {e.nome}
                  </option>
                ))}
              </NativeSelect>
            </Field>
            <Field label="Modalidade" htmlFor="nm-mod">
              <NativeSelect
                id="nm-mod"
                value={modalidade}
                onChange={(e) => {
                  setModalidade(e.target.value as Modalidade);
                  setInicio(null);
                }}
              >
                <option value="presencial">Presencial</option>
                <option value="teleconsulta">Teleconsulta (vídeo)</option>
              </NativeSelect>
            </Field>
            <Field label="Província" htmlFor="nm-prov">
              <NativeSelect id="nm-prov" value={provincia} onChange={(e) => setProvincia(e.target.value)}>
                <option value="">Todas</option>
                {PROVINCIAS.map((p) => (
                  <option key={p}>{p}</option>
                ))}
              </NativeSelect>
            </Field>
          </div>
        </Passo>

        <Passo numero={2} titulo="Médico" activo={!!especialidadeId}>
          {isFetching && !medicos ? (
            <TableSkeleton linhas={3} />
          ) : !medicos?.data.length ? (
            <EmptyState icon={Stethoscope} titulo="Sem médicos disponíveis" descricao="Experimente outra província ou modalidade." />
          ) : (
            <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
              {medicos.data.map((m) => (
                <button
                  key={m.id}
                  type="button"
                  onClick={() => escolherMedico(m)}
                  className={cn("rounded-lg border p-4 text-left transition-colors hover:border-primary", medico?.id === m.id && "border-primary bg-accent")}
                >
                  <p className="font-semibold">{m.nome}</p>
                  <p className="text-sm text-muted-foreground">{m.especialidades.map((e) => e.nome).join(", ")}</p>
                  {precoConsulta(m, especialidadeId) ? <p className="mt-1 text-sm font-semibold">{precoConsulta(m, especialidadeId)}</p> : null}
                  <p className="mt-2 flex items-center gap-1 text-xs text-muted-foreground">
                    <MapPin className="size-3" /> {m.instituicao?.nome}
                    {m.unidade ? ` – ${m.unidade.nome}` : ""}
                  </p>
                  {m.aceita_teleconsulta ? (
                    <p className="mt-1 flex items-center gap-1 text-xs text-primary">
                      <Video className="size-3" /> Faz teleconsultas
                    </p>
                  ) : null}
                </button>
              ))}
            </div>
          )}
        </Passo>

        <Passo numero={3} titulo="Data e hora" activo={!!medico}>
          {medico ? (
            <div className="space-y-4">
              <VagaPicker medicoId={medico.id} modalidade={modalidade} value={inicio} onChange={setInicio} />
              {paciente && especialidadeId ? <InscreverListaEspera pacienteId={paciente} medicoId={medico.id} especialidadeId={especialidadeId} modalidade={modalidade} /> : null}
            </div>
          ) : null}
        </Passo>

        <Passo numero={4} titulo="Confirmar" activo={!!inicio}>
          {medico && inicio ? (
            <div className="space-y-4">
              <p>
                <strong>{especialidades.find((e) => e.id === especialidadeId)?.nome}</strong> com <strong>{medico.nome}</strong> —{" "}
                {formatarConsulta(inicio)} ({modalidade === "teleconsulta" ? "teleconsulta" : `${medico.instituicao?.nome}${medico.unidade ? `, ${medico.unidade.nome}` : ""}`})
              </p>
              {precoConsulta(medico, especialidadeId) ? (
                <p className="text-sm text-muted-foreground">
                  Preço indicado pela instituição: <strong className="text-foreground">{precoConsulta(medico, especialidadeId)}</strong>. O pagamento é feito na
                  instituição, não na SobaCare.
                </p>
              ) : null}
              <Field label="Motivo da consulta (opcional, visível para a instituição)" htmlFor="nm-obs">
                <Textarea id="nm-obs" rows={2} maxLength={500} value={observacoes} onChange={(e) => setObservacoes(e.target.value)} />
              </Field>
              {marcar.isError ? (
                <Alert variant="destructive">
                  <AlertDescription>{marcar.error.message}</AlertDescription>
                </Alert>
              ) : null}
              <Button size="lg" onClick={confirmar} disabled={marcar.isPending}>
                {marcar.isPending ? "A marcar…" : "Confirmar marcação"}
              </Button>
            </div>
          ) : null}
        </Passo>
      </div>
    </>
  );
}
