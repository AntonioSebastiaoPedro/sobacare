# Comandos do Makefile e deploy

A infra segue a do projecto galeria-eventos. Há dois ambientes:

| Ambiente | Compose | Onde se usa |
|---|---|---|
| Desenvolvimento | `compose.yml` + `compose.dev.yml` | máquina local |
| Produção | `compose.yml` + `compose.prod.yml` | VPS |

## Portas (desenvolvimento, no `.env`)

Diferentes das do galeria-eventos, para os projectos poderem correr ao mesmo tempo.

| Serviço | Variável | Porta | Endereço |
|---|---|---|---|
| Interface (Next) | `NEXT_HOST_PORT` | 31300 | http://localhost:31300 |
| nginx (API) | `HTTP_PORT` | 31680 | http://localhost:31680 |
| PostgreSQL | `DB_HOST_PORT` | 31639 | `localhost:31639` |
| Redis | `REDIS_HOST_PORT` | 31589 | |
| Reverb (WebSocket) | `REVERB_HOST_PORT` | 31685 | o browser liga-se aqui em dev |
| Mailpit (SMTP) | `MAILPIT_SMTP_PORT` | 31225 | |
| Mailpit (caixa) | `MAILPIT_UI_PORT` | 31125 | http://localhost:31125 |

## Desenvolvimento

| Comando | O que faz |
|---|---|
| `make setup` | Primeira vez: `.env` (com `APP_KEY` e o teu uid/gid), contentores, Composer, `migrate --seed`, BD de testes `sobacare_test` |
| `make up` / `make down` | Sobe / pára os contentores |
| `make logs` | Segue os logs |
| `make artisan cmd="..."` | Artisan no contentor `app` |
| `make composer cmd="..."` | Composer no contentor `app` |
| `make npm cmd="..."` | npm no contentor `node` |
| `make shell` | Terminal no contentor `app` |
| `make test` | Testes do backend (Pest: arquitectura + módulos, na BD `sobacare_test`) |
| `make lint` | Pint, Larastan, ESLint e `tsc` |
| `make fresh` | Recria a BD de desenvolvimento com os seeders |
| `make module name=X` | Cria um módulo novo em `backend/modules/X` |

Notas:
- O `.env` da raiz é copiado para `backend/.env` no `make setup`; depois de o alterar, voltar a copiar
  (`cp .env backend/.env`) e recriar os contentores.
- O `node_modules` do frontend no contentor é um volume próprio (binários Linux). Para o editor, correr também
  `npm install` em `frontend/` no host.
- O Next em modo dev pode usar 1–1,5 GB. Com só 4 GB no Docker Desktop (e outros projectos ligados) o processo
  chegou a ser morto por falta de memória: o contentor `node` reinicia sozinho, mas convém dar 6–8 GB ao Docker
  (Settings → Resources) ou parar os outros projectos.
- A fila (`queue`) e o Reverb são processos longos: depois de mudar código que eles usam,
  `docker compose -f compose.yml -f compose.dev.yml restart queue reverb`.

## Produção (VPS)

1. `cp .env.production.example .env` e preencher (senhas, `APP_KEY`, `REVERB_APP_KEY/SECRET`, e-mail).
2. Acrescentar os blocos de `docker/caddy/Caddyfile` ao Caddy do anfitrião (TLS).
3. `make deploy`: `git pull`, backup (se já houver BD), `up -d --build --wait` (app, web, nginx…), migrações,
   `optimize`, reinício da fila e do Reverb.

| Comando | O que faz |
|---|---|
| `make deploy` | Deploy completo (`scripts/deploy.sh`) |
| `make backup` | Dump do Postgres + ficheiros (`scripts/backup.sh`), cifrado com age se `BACKUP_AGE_RECIPIENT` |
| `make restore file=backups/…` | Restaura um backup |
| `make prod-artisan cmd="..."` | Artisan em produção |
