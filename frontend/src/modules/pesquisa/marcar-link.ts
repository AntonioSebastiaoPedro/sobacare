/** Para onde leva o "Marcar": o assistente já preenchido (o proxy/entrar tratam de quem não tem sessão). */
export function linkMarcar(params: { medico: string; especialidade?: string; inicio?: string }) {
  const qs = new URLSearchParams(Object.entries(params).filter(([, v]) => v) as [string, string][]);
  return `/utente/consultas/nova?${qs.toString()}`;
}
