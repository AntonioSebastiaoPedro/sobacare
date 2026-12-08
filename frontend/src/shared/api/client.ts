/**
 * Cliente HTTP da API SobaCare. Mesma origem (rewrites do Next / nginx): o cookie de sessão
 * do Sanctum segue sozinho; nos pedidos que alteram dados enviamos o X-XSRF-TOKEN.
 */

export type ValidationErrors = Record<string, string[]>;

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly errors: ValidationErrors = {},
    public readonly code?: string,
  ) {
    super(message);
    this.name = "ApiError";
  }

  get isValidation() {
    return this.status === 422;
  }

  get isUnauthenticated() {
    return this.status === 401;
  }
}

export interface Paginated<T> {
  data: T[];
  meta: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null };
}

type Query = Record<string, string | number | boolean | null | undefined>;

const SAFE_METHODS = new Set(["GET", "HEAD", "OPTIONS"]);
let csrfReady: Promise<void> | null = null;

function readCookie(name: string): string | null {
  if (typeof document === "undefined") return null;
  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
  return match ? decodeURIComponent(match[1]) : null;
}

/** O Sanctum entrega o XSRF-TOKEN em /sanctum/csrf-cookie (uma vez por sessão). */
function ensureCsrf(): Promise<void> {
  if (readCookie("XSRF-TOKEN")) return Promise.resolve();
  csrfReady ??= fetch("/sanctum/csrf-cookie", { credentials: "same-origin" })
    .then(() => undefined)
    .finally(() => {
      csrfReady = null;
    });
  return csrfReady;
}

function buildUrl(path: string, query?: Query): string {
  const url = path.startsWith("/") ? path : `/api/v1/${path}`;
  if (!query) return url;
  const params = new URLSearchParams();
  for (const [key, value] of Object.entries(query)) {
    if (value === undefined || value === null || value === "") continue;
    params.set(key, typeof value === "boolean" ? (value ? "1" : "0") : String(value));
  }
  const qs = params.toString();
  return qs ? `${url}?${qs}` : url;
}

/** Cabeçalhos extra de cada pedido (ex.: X-Instituicao no portal da instituição). */
let contextHeaders: Record<string, string> = {};
export function setContextHeaders(headers: Record<string, string>) {
  contextHeaders = headers;
}

export async function request<T>(
  method: string,
  path: string,
  options: { body?: unknown; query?: Query; headers?: Record<string, string> } = {},
): Promise<T> {
  const upper = method.toUpperCase();
  if (!SAFE_METHODS.has(upper)) await ensureCsrf();

  const isForm = options.body instanceof FormData;
  const headers: Record<string, string> = {
    Accept: "application/json",
    "X-Requested-With": "XMLHttpRequest",
    ...contextHeaders,
    ...options.headers,
  };
  if (!isForm && options.body !== undefined) headers["Content-Type"] = "application/json";
  const xsrf = readCookie("XSRF-TOKEN");
  if (xsrf) headers["X-XSRF-TOKEN"] = xsrf;

  const response = await fetch(buildUrl(path, options.query), {
    method: upper,
    credentials: "same-origin",
    headers,
    body: options.body === undefined ? undefined : isForm ? (options.body as FormData) : JSON.stringify(options.body),
  });

  if (response.status === 204) return undefined as T;

  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new ApiError(
      response.status,
      payload.message ?? "Ocorreu um erro. Tente outra vez.",
      payload.errors ?? {},
      payload.code,
    );
  }
  return payload as T;
}

export const api = {
  get: <T>(path: string, query?: Query) => request<T>("GET", path, { query }),
  post: <T>(path: string, body?: unknown) => request<T>("POST", path, { body }),
  put: <T>(path: string, body?: unknown) => request<T>("PUT", path, { body }),
  patch: <T>(path: string, body?: unknown) => request<T>("PATCH", path, { body }),
  delete: <T>(path: string) => request<T>("DELETE", path),
};
