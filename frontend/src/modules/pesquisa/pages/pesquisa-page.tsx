"use client";

import { Building2, MapPin, Search, Stethoscope, Video } from "lucide-react";
import Link from "next/link";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useDeferredValue, useState } from "react";
import { useCatalogoEspecialidades, usePesquisaMedicos } from "@/modules/corpo-clinico/api";
import { precoConsulta } from "@/modules/corpo-clinico/types";
import { useInstituicoesPublicas } from "@/modules/instituicoes/api";
import { EmptyState } from "@/shared/components/empty-state";
import { TableSkeleton } from "@/shared/components/loading";
import { NativeSelect } from "@/shared/components/native-select";
import { PROVINCIAS } from "@/shared/lib/angola";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/shared/ui/tabs";
import { linkMarcar } from "../marcar-link";

/** Pesquisa pública (sem conta): médicos por especialidade/província e instituições. Filtros na URL (partilháveis). */
export function PesquisaPage() {
  const params = useSearchParams();
  const router = useRouter();
  const pathname = usePathname();
  const [texto, setTexto] = useState(params.get("q") ?? "");
  const q = useDeferredValue(texto);
  const especialidade = params.get("especialidade") ?? "";
  const provincia = params.get("provincia") ?? "";
  const teleconsulta = params.get("teleconsulta") === "1";
  const { data: catalogo = [] } = useCatalogoEspecialidades();
  const { data: medicos, isPending } = usePesquisaMedicos({ pesquisa: q || undefined, especialidade_id: especialidade || undefined, provincia: provincia || undefined, teleconsulta: teleconsulta || undefined });
  const { data: instituicoes, isPending: aCarregarInst } = useInstituicoesPublicas({ pesquisa: q || undefined, provincia: provincia || undefined });

  const mudar = (chave: string, valor: string) => {
    const novos = new URLSearchParams(params.toString());
    if (valor) novos.set(chave, valor);
    else novos.delete(chave);
    router.replace(`${pathname}?${novos.toString()}`, { scroll: false });
  };

  return (
    <main className="mx-auto max-w-6xl px-4 py-10">
      <h1 className="mb-2 text-3xl font-bold">Encontre o seu médico</h1>
      <p className="mb-6 text-muted-foreground">Pesquise por especialidade, médico ou instituição e marque online.</p>
      <Card className="mb-6 py-0">
        <CardContent className="grid gap-3 p-4 md:grid-cols-[1fr_220px_200px_auto]">
          <div className="relative">
            <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input className="pl-9" placeholder="Nome do médico ou da instituição…" value={texto} onChange={(e) => setTexto(e.target.value)} />
          </div>
          <NativeSelect value={especialidade} onChange={(e) => mudar("especialidade", e.target.value)} aria-label="Especialidade">
            <option value="">Todas as especialidades</option>
            {catalogo.map((e) => (
              <option key={e.id} value={e.id}>
                {e.nome}
              </option>
            ))}
          </NativeSelect>
          <NativeSelect value={provincia} onChange={(e) => mudar("provincia", e.target.value)} aria-label="Província">
            <option value="">Todas as províncias</option>
            {PROVINCIAS.map((p) => (
              <option key={p}>{p}</option>
            ))}
          </NativeSelect>
          <label className="flex items-center gap-2 text-sm">
            <input type="checkbox" className="size-4 accent-[var(--primary)]" checked={teleconsulta} onChange={(e) => mudar("teleconsulta", e.target.checked ? "1" : "")} />
            Teleconsulta
          </label>
        </CardContent>
      </Card>

      <Tabs defaultValue="medicos">
        <TabsList className="mb-4">
          <TabsTrigger value="medicos">Médicos {medicos ? `(${medicos.meta.total})` : ""}</TabsTrigger>
          <TabsTrigger value="instituicoes">Instituições {instituicoes ? `(${instituicoes.meta.total})` : ""}</TabsTrigger>
        </TabsList>
        <TabsContent value="medicos">
          {isPending ? (
            <TableSkeleton />
          ) : !medicos?.data.length ? (
            <Card>
              <EmptyState icon={Stethoscope} titulo="Nenhum médico encontrado" descricao="Experimente outra especialidade ou província." />
            </Card>
          ) : (
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              {medicos.data.map((m) => (
                <Card key={m.id} className="gap-0 py-0">
                  <CardContent className="flex h-full flex-col gap-3 p-5">
                    <div className="flex-1">
                      <Link href={`/medicos/${m.id}`} className="text-lg font-semibold hover:text-primary">
                        {m.nome}
                      </Link>
                      <p className="text-sm text-primary">{m.especialidades.map((e) => e.nome).join(" · ")}</p>
                      {precoConsulta(m, especialidade) ? <p className="text-sm font-semibold">Consulta: {precoConsulta(m, especialidade)}</p> : null}
                      <p className="mt-2 flex items-center gap-1 text-sm text-muted-foreground">
                        <MapPin className="size-3.5" /> {m.instituicao?.nome}
                        {m.unidade ? ` – ${m.unidade.nome}` : ""}
                      </p>
                      {m.aceita_teleconsulta ? (
                        <p className="mt-1 flex items-center gap-1 text-xs text-muted-foreground">
                          <Video className="size-3" /> Teleconsulta disponível
                        </p>
                      ) : null}
                    </div>
                    <div className="grid grid-cols-2 gap-2">
                      <Button variant="outline" size="sm" asChild>
                        <Link href={`/medicos/${m.id}`}>Ver horários</Link>
                      </Button>
                      <Button size="sm" asChild>
                        <Link href={linkMarcar({ medico: m.id, especialidade: especialidade || m.especialidades[0]?.id })}>Marcar</Link>
                      </Button>
                    </div>
                  </CardContent>
                </Card>
              ))}
            </div>
          )}
        </TabsContent>
        <TabsContent value="instituicoes">
          {aCarregarInst ? (
            <TableSkeleton />
          ) : !instituicoes?.data.length ? (
            <Card>
              <EmptyState icon={Building2} titulo="Nenhuma instituição encontrada" />
            </Card>
          ) : (
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              {instituicoes.data.map((i) => (
                <Link key={i.id} href={`/instituicoes/${i.slug}`}>
                  <Card className="h-full gap-0 py-0 transition-colors hover:border-primary">
                    <CardContent className="space-y-1 p-5">
                      <p className="text-xs font-semibold uppercase text-primary">{i.tipo_label}</p>
                      <p className="text-lg font-semibold">{i.nome}</p>
                      <p className="flex items-center gap-1 text-sm text-muted-foreground">
                        <MapPin className="size-3.5" /> {[i.municipio, i.provincia].filter(Boolean).join(", ")}
                      </p>
                    </CardContent>
                  </Card>
                </Link>
              ))}
            </div>
          )}
        </TabsContent>
      </Tabs>
    </main>
  );
}
