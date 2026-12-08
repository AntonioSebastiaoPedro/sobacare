"use client";

import { zodResolver } from "@hookform/resolvers/zod";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { applyApiErrors } from "@/shared/api/forms";
import { PageHeader } from "@/shared/components/page-header";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";
import { useRegistarInstituicao } from "../api";
import { InstituicaoFields, instituicaoDefaults } from "../components/instituicao-fields";
import { instituicaoSchema, type InstituicaoInput } from "../schemas";

export function AdminNovaInstituicaoPage() {
  const router = useRouter();
  const registar = useRegistarInstituicao();
  const form = useForm<InstituicaoInput>({ resolver: zodResolver(instituicaoSchema), defaultValues: instituicaoDefaults });

  const onSubmit = form.handleSubmit((v) =>
    registar.mutate(v, {
      onSuccess: (i) => {
        toast.success(`${i.nome} registada. O responsável recebeu um e-mail para definir a palavra-passe.`);
        router.push("/admin/instituicoes");
      },
      onError: (e) => applyApiErrors(e, form.setError),
    }),
  );

  return (
    <>
      <PageHeader eyebrow="Hospitais & Redes" title="Registar nova instituição" description="A instituição fica activa de imediato (onboarding acompanhado pela equipa SobaCare)." />
      <Card>
        <CardContent className="p-6">
          <form onSubmit={onSubmit} className="space-y-6" noValidate>
            <InstituicaoFields form={form} />
            <div className="flex gap-2">
              <Button type="submit" disabled={registar.isPending}>
                Registar instituição
              </Button>
              <Button type="button" variant="outline" onClick={() => router.back()}>
                Cancelar
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </>
  );
}
