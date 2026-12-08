/** As 21 províncias de Angola (igual a config/sobacare.php no backend). */
export const PROVINCIAS = [
  "Bengo", "Benguela", "Bié", "Cabinda", "Cuando", "Cubango", "Cuanza Norte", "Cuanza Sul", "Cunene",
  "Huambo", "Huíla", "Icolo e Bengo", "Luanda", "Lunda Norte", "Lunda Sul", "Malanje", "Moxico",
  "Moxico Leste", "Namibe", "Uíge", "Zaire",
] as const;

export function formatarData(iso: string | null | undefined, opcoes: Intl.DateTimeFormatOptions = { dateStyle: "medium" }) {
  if (!iso) return "—";
  return new Intl.DateTimeFormat("pt-AO", { timeZone: "Africa/Luanda", ...opcoes }).format(new Date(iso));
}
