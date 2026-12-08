import { ApiError } from "./client";

/**
 * Descarrega um ficheiro da API (CSV…) com a sessão do utilizador. Os erros (ex.: plano sem exportação)
 * chegam como ApiError com a mensagem em português.
 */
export async function descarregarFicheiro(caminho: string, nome: string, query?: Record<string, string | undefined>) {
  const qs = new URLSearchParams(Object.entries(query ?? {}).filter(([, v]) => v) as [string, string][]).toString();
  const url = `/api/v1/${caminho}${qs ? `?${qs}` : ""}`;
  const resposta = await fetch(url, { credentials: "same-origin", headers: { Accept: "text/csv, application/json" } });
  if (!resposta.ok) {
    const erro = await resposta.json().catch(() => ({}));
    throw new ApiError(resposta.status, erro.message ?? "Não foi possível gerar o ficheiro.", erro.errors ?? {}, erro.code);
  }
  const blob = await resposta.blob();
  const ligacao = document.createElement("a");
  ligacao.href = URL.createObjectURL(blob);
  ligacao.download = nome;
  ligacao.click();
  URL.revokeObjectURL(ligacao.href);
}
