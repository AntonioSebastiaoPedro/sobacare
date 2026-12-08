import Link from "next/link";
import { CalendarCheck, Clock, Hospital, Search, ShieldCheck, Stethoscope } from "lucide-react";
import { Logo } from "@/shared/components/logo";
import { Button } from "@/shared/ui/button";
import { Card, CardContent } from "@/shared/ui/card";

const vantagens = [
  { icon: Search, titulo: "Encontre médicos", texto: "Pesquise por instituição, médico ou especialidade." },
  { icon: Clock, titulo: "Horários em tempo real", texto: "Veja as vagas disponíveis e marque em segundos." },
  { icon: CalendarCheck, titulo: "Lembretes automáticos", texto: "Confirmações e lembretes por WhatsApp, SMS e e-mail." },
  { icon: ShieldCheck, titulo: "Dados protegidos", texto: "Tratamento conforme a Lei n.º 22/11 de Protecção de Dados." },
];

export default function LandingPage() {
  return (
    <div className="min-h-screen bg-background">
      <header className="border-b bg-card">
        <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
          <Logo />
          <div className="flex gap-2">
            <Button variant="ghost" asChild>
              <Link href="/entrar">Entrar</Link>
            </Button>
            <Button asChild>
              <Link href="/registo">Criar conta</Link>
            </Button>
          </div>
        </div>
      </header>

      <section className="mx-auto grid max-w-6xl gap-10 px-4 py-16 md:grid-cols-2 md:items-center md:py-24">
        <div className="space-y-6">
          <p className="text-sm font-semibold uppercase tracking-wider text-primary">Saúde digital em Angola</p>
          <h1 className="text-4xl font-bold tracking-tight md:text-5xl">Marque a sua consulta sem filas nem chamadas.</h1>
          <p className="text-lg text-muted-foreground">
            A SobaCare liga utentes, consultórios, clínicas e hospitais num único canal digital de marcação de consultas.
          </p>
          <div className="flex flex-wrap gap-3">
            <Button size="lg" asChild>
              <Link href="/registo">Marcar uma consulta</Link>
            </Button>
            <Button size="lg" variant="outline" asChild>
              <Link href="/instituicoes/adesao">
                <Hospital className="size-4" /> Sou uma instituição
              </Link>
            </Button>
          </div>
        </div>
        <Card className="bg-sidebar text-sidebar-foreground">
          <CardContent className="space-y-4 p-8">
            <Stethoscope className="size-10 text-primary" />
            <p className="text-2xl font-semibold text-white">Para instituições de saúde</p>
            <p>
              Um novo canal de aquisição de pacientes, menos chamadas telefónicas e agendas organizadas. Integra-se com o seu
              sistema actual ou funciona como a sua agenda (Modo Standalone).
            </p>
          </CardContent>
        </Card>
      </section>

      <section className="mx-auto grid max-w-6xl gap-4 px-4 pb-24 sm:grid-cols-2 lg:grid-cols-4">
        {vantagens.map(({ icon: Icon, titulo, texto }) => (
          <Card key={titulo}>
            <CardContent className="space-y-2 p-6">
              <Icon className="size-6 text-primary" />
              <p className="font-semibold">{titulo}</p>
              <p className="text-sm text-muted-foreground">{texto}</p>
            </CardContent>
          </Card>
        ))}
      </section>
    </div>
  );
}
