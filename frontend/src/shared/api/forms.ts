import type { FieldValues, Path, UseFormSetError } from "react-hook-form";
import { toast } from "sonner";
import { ApiError } from "./client";

/** Erros 422 do Laravel vão para os campos do formulário; os restantes para um toast. */
export function applyApiErrors<T extends FieldValues>(error: unknown, setError: UseFormSetError<T>) {
  if (error instanceof ApiError && error.isValidation && Object.keys(error.errors).length) {
    for (const [field, messages] of Object.entries(error.errors)) {
      setError(field as Path<T>, { type: "server", message: messages[0] });
    }
    return;
  }
  toast.error(error instanceof Error ? error.message : "Ocorreu um erro. Tente outra vez.");
}
