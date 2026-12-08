import { Construction } from "lucide-react";
import { Card, CardContent } from "@/shared/ui/card";

/** Ecrã reservado para uma funcionalidade das fases seguintes do roadmap. */
export function EmBreve({ titulo, descricao }: { titulo: string; descricao?: string }) {
  return (
    <Card>
      <CardContent className="flex flex-col items-center gap-3 py-16 text-center">
        <span className="flex size-12 items-center justify-center rounded-full bg-accent text-accent-foreground">
          <Construction className="size-6" />
        </span>
        <h2 className="text-lg font-semibold">{titulo}</h2>
        <p className="max-w-md text-sm text-muted-foreground">{descricao ?? "Esta área está a ser construída e fica disponível numa das próximas fases."}</p>
      </CardContent>
    </Card>
  );
}
