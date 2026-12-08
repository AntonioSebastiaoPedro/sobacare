"use client";

import { format, subDays } from "date-fns";
import { Building2, CalendarCheck, Download } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";
import { descarregarFicheiro } from "@/shared/api/download";
import { Field } from "@/shared/components/field";
import { PageHeader } from "@/shared/components/page-header";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { Input } from "@/shared/ui/input";

const RELATORIOS = [
  { id: "consultas", icon: CalendarCheck, titulo: "Consultas da rede", texto: "Todas as marcações do período: instituição, unidade, especialidade, médico, estado e canal. Os pacientes aparecem só pelo n.º de processo (minimização de dados)." },
  { id: "instituicoes", icon: Building2, titulo: "Instituições da rede", texto: "Instituições com plano, conectividade, estado e volume de consultas no período." },
];

export function AdminRelatoriosPage() {
  const [de, setDe] = useState(() => format(subDays(new Date(), 29), "yyyy-MM-dd"));
  const [ate, setAte] = useState(() => format(new Date(), "yyyy-MM-dd"));
  const [aGerar, setAGerar] = useState<string | null>(null);

  const exportar = async (id: string) => {
    setAGerar(id);
    try {
      await descarregarFicheiro(`admin/relatorios/${id}.csv`, `sobacare-${id}-${de}-a-${ate}.csv`, { de, ate });
    } catch (e) {
      toast.error((e as Error).message);
    } finally {
      setAGerar(null);
    }
  };

  return (
    <>
      <PageHeader eyebrow="Relatórios & auditoria" title="Relatórios Globais" description="Exportações em CSV (abrem directamente no Excel). Os indicadores do dia-a-dia estão no Dashboard Global." />
      <Card className="mb-6 py-0">
        <CardContent className="flex flex-wrap items-end gap-4 p-4">
          <Field label="De" htmlFor="r-de">
            <Input id="r-de" type="date" value={de} onChange={(e) => setDe(e.target.value)} />
          </Field>
          <Field label="Até" htmlFor="r-ate">
            <Input id="r-ate" type="date" value={ate} onChange={(e) => setAte(e.target.value)} />
          </Field>
        </CardContent>
      </Card>
      <div className="grid gap-4 md:grid-cols-2">
        {RELATORIOS.map(({ id, icon: Icon, titulo, texto }) => (
          <Card key={id} className="gap-0 py-0">
            <CardContent className="flex h-full flex-col gap-3 p-5">
              <div className="flex items-start justify-between gap-3">
                <p className="text-lg font-semibold">{titulo}</p>
                <span className="flex size-9 items-center justify-center rounded-lg bg-accent text-accent-foreground">
                  <Icon className="size-5" />
                </span>
              </div>
              <p className="flex-1 text-sm text-muted-foreground">{texto}</p>
              <Button variant="outline" onClick={() => exportar(id)} disabled={aGerar === id}>
                <Download className="size-4" /> {aGerar === id ? "A gerar…" : "Exportar CSV"}
              </Button>
            </CardContent>
          </Card>
        ))}
      </div>
    </>
  );
}
