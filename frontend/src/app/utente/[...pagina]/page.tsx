import { EmBreve } from "@/shared/components/em-breve";

/** Páginas do portal ainda não construídas (cada fase substitui-as por páginas próprias). */
// Área autenticada: o conteúdo só aparece no cliente depois de confirmada a sessão (PortalGuard).
export const instant = false;

export default function PaginaPorConstruir() {
  return <EmBreve titulo="Em construção" />;
}
