import type { Metadata } from "next";
import { AdminUtilizadoresPage } from "@/modules/identidade/pages/admin-utilizadores-page";

export const metadata: Metadata = { title: "Pacientes Globais" };

// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function Page() {
  return <AdminUtilizadoresPage papelFixo="utente" titulo="Pacientes Globais" descricao="Contas de utentes registadas na rede SobaCare." />;
}
