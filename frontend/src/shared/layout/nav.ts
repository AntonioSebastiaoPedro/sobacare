import type { LucideIcon } from "lucide-react";

export interface NavItem {
  label: string;
  href: string;
  icon: LucideIcon;
  /** Funcionalidade prevista para uma fase seguinte: aparece desactivada com "Em breve". */
  emBreve?: boolean;
  /** Só para estes papéis na instituição (omisso = todos). */
  papeis?: ("admin_instituicao" | "recepcionista" | "medico")[];
}

export interface NavSection {
  title: string;
  items: NavItem[];
}
