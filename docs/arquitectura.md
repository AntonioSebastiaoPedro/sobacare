# Arquitectura

## Visão geral

```
browser ──► Next.js (frontend/, :3000) ──rewrites /api /sanctum /broadcasting──► nginx ──► PHP-FPM (backend/)
        └─► Reverb (WebSocket)                                                        ├─► Postgres 17
                                                                                      └─► Redis (cache, sessões, filas)
```

- **Mesma origem**: o browser só fala com o Next. Os rewrites (`next.config.ts`) encaminham a API para o nginx.
  Em produção o nginx está à frente de tudo e encaminha `/api`, `/sanctum`, `/broadcasting`, `/up` para o PHP,
  `/app` para o Reverb e o resto para o Next (`docker/nginx/prod.conf`).
- **Autenticação**: Sanctum SPA, sessão em cookie HttpOnly (`sobacare_session`) guardada no Redis.
  O cliente pede `/sanctum/csrf-cookie` antes do primeiro pedido que altera dados e envia o `X-XSRF-TOKEN`
  (`frontend/src/shared/api/client.ts`). Não há tokens no `localStorage`.
- **Papéis**: `users.papel` = `utente` | `staff` | `super_admin` decide o portal. O papel dentro de uma
  instituição (`admin_instituicao`, `recepcionista`, `medico`) vem do módulo Instituicoes.
- **Multi-tenant**: uma só base de dados; tabelas de uma instituição têm `instituicao_id`.
  O middleware `tenant` (portal da instituição) preenche o `TenantContext` e o trait `BelongsToInstituicao`
  limita as consultas a essa instituição.
- **IDs**: UUID v7 (`HasUuids`) em todas as tabelas de domínio: ordenáveis e prontos para serviços separados.
- **Marcações sem duplicados** (secção 8.3): a reserva corre numa transacção com `pg_advisory_xact_lock` por médico
  e volta a pedir a vaga à Agenda; um índice único parcial `(medico_id, inicio) WHERE estado IN (pendente, confirmada)`
  é a última garantia (violação → 409); `Idempotency-Key` evita duplicados por repetição do pedido.
- **Eventos de domínio** (`Marcacoes\Events\*`) levam um `MarcacaoSummary` com os nomes já resolvidos; os outros
  módulos reagem (Notificacoes na fila, aviso em tempo real) sem consultar as tabelas de Marcacoes.
- **Tempo real**: Reverb. Em desenvolvimento o browser liga-se directamente ao contentor (`REVERB_HOST_PORT`),
  porque os rewrites do Next não encaminham WebSocket.

## Backend: regras de código limpo

Verificadas automaticamente por `tests/Arch/ArchitectureTest.php` (`make test`):

1. **FormRequest obrigatória** em todos os endpoints, incluindo GET com filtros. `authorize()` decide o acesso,
   `rules()` valida, `toDto()` entrega os dados ao Service.
2. **Controllers finos**: Request → Service → Resource. Sem `DB::`, sem Builder, sem Models, sem Repositories,
   sem `Validator`.
3. **Services** têm a lógica de negócio, as transacções e disparam eventos; não conhecem o `Request`.
4. **Repositories** são o único sítio com consultas. Cada um implementa uma interface em
   `Repositories/Contracts` (é o que os Services recebem por injecção).
5. **DTOs** (`readonly`) quando há dados a transportar entre camadas.
6. Regras de negócio violadas lançam `Modules\Shared\Exceptions\DomainException` (resposta JSON 409/422).

## Frontend

```
src/
  app/            # rotas: (public), (auth), utente/, instituicao/, admin/
  modules/<dom>/  # espelha os módulos do backend: api.ts (React Query), schemas.ts (zod), types.ts, components/
  shared/         # api/ (cliente HTTP), auth/, layout/ (shells dos portais), components/, ui/ (shadcn)
  proxy.ts        # (ex-middleware) redirecciona para /entrar sem cookie de sessão
```

- Next 16.5: `middleware.ts` chama-se agora `proxy.ts`; `cacheComponents` está ligado, por isso componentes que
  usam `useSearchParams` ficam dentro de `<Suspense>`.
- As páginas dos portais exportam `instant = false`: o `PortalGuard` (e o `TenantProvider` no portal da instituição)
  só renderiza o conteúdo no cliente depois de confirmar a sessão e a instituição, o que a validação de
  "instant navigation" do Next 16.3+ assinalaria como segmento não renderizado.
- Portal da instituição: o `TenantProvider` escolhe a instituição (guardada no `localStorage`) e envia-a em todos os
  pedidos (`X-Instituicao`); as queries dessa área começam por `["instituicao", …]` e são limpas ao trocar.
- Mensagens de validação em português (`backend/lang/pt`, do laravel-lang, com os nomes dos nossos campos em `attributes`).
- shadcn/ui (preset radix-nova) com os componentes em `src/shared/ui`. O `cn()` é o clássico
  (`clsx` + `tailwind-merge`, `src/shared/lib/utils.ts`): depois de `npx shadcn add`, trocar `from "cn"` por
  `from "@/shared/lib/utils"`.
- Cor principal por portal via `data-portal` (`globals.css`): roxo (utente, admin) e verde-azulado (instituição).

## Infra Docker

Copiada do projecto galeria-eventos e adaptada (ver `docs/comandos-make.md`). Serviços: `app` (PHP-FPM 8.4),
`queue`, `scheduler`, `reverb`, `nginx`, `postgres`, `redis`; em dev também `node` (Next dev) e `mailpit`;
em produção `web` (Next standalone, `docker/node/Dockerfile`).
