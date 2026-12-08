import Link from "next/link";
import { ShieldCheck } from "lucide-react";
import { Logo } from "@/shared/components/logo";

export default function AuthLayout({ children }: LayoutProps<"/">) {
  return (
    <div className="grid min-h-screen lg:grid-cols-2">
      <div className="hidden flex-col justify-between bg-sidebar p-10 text-sidebar-foreground lg:flex">
        <Link href="/">
          <Logo className="text-white" />
        </Link>
        <div className="space-y-4">
          <p className="text-3xl font-semibold leading-tight text-white">O canal digital de acesso aos serviços de saúde.</p>
          <p>Marque, reagende e acompanhe as suas consultas num só lugar.</p>
        </div>
        <p className="flex items-center gap-2 text-sm text-emerald-400">
          <ShieldCheck className="size-4" /> Dados médicos protegidos (Lei n.º 22/11)
        </p>
      </div>
      <div className="flex items-center justify-center p-6">
        <div className="w-full max-w-md">{children}</div>
      </div>
    </div>
  );
}
