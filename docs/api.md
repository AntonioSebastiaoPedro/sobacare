# API (v1)

Todas as respostas são JSON em português. Erros: `{ "message": "…", "errors": { campo: [..] } }` (422),
`{ "message", "code" }` para regras de negócio (409/422). Listagens paginadas: `data`, `links`, `meta`.

## Identidade

| Método | Caminho | Descrição |
|---|---|---|
| POST | `/api/v1/auth/registo` | registo de utente (consentimento obrigatório), abre sessão |
| POST | `/api/v1/auth/entrar` | início de sessão (cookie) |
| POST | `/api/v1/auth/sair` | termina a sessão |
| GET | `/api/v1/auth/eu` | utilizador da sessão |
| POST | `/api/v1/auth/recuperar-senha` | envia link (aponta para `/redefinir-senha` do Next) |
| POST | `/api/v1/auth/redefinir-senha` | define nova senha com o token |
| PUT | `/api/v1/conta/perfil` | nome, e-mail, telefone |
| PUT | `/api/v1/conta/senha` | exige a senha actual |
| PUT | `/api/v1/conta/notificacoes` | `whatsapp`, `sms`, `email` |
| GET | `/api/v1/conta/exportar` | exportação dos dados pessoais (Lei n.º 22/11) |
| GET | `/api/v1/admin/utilizadores` | filtros `pesquisa`, `papel`, `activo`, `per_page` |
| PATCH | `/api/v1/admin/utilizadores/{id}/estado` | `activo` |

## Instituicoes

Portal da instituição: cabeçalho `X-Instituicao: <id>` quando o utilizador pertence a várias (senão 409
`ESCOLHER_INSTITUICAO`) e `X-Unidade` opcional. Instituição não activa → 403 com `code`
`INSTITUICAO_PENDENTE` | `INSTITUICAO_SUSPENSA` | `INSTITUICAO_REJEITADA`.

| Método | Caminho | Quem | Descrição |
|---|---|---|---|
| POST | `/api/v1/instituicoes/adesao` | público | pedido de adesão (fica `pendente`); cria sede e administrador |
| GET | `/api/v1/instituicoes` | público | pesquisa de instituições activas (`pesquisa`, `tipo`, `provincia`) |
| GET | `/api/v1/instituicoes/{slug}` | público | instituição activa com unidades |
| GET | `/api/v1/minhas-instituicoes` | staff | instituições a que pertence (selector) |
| GET/PUT | `/api/v1/instituicao/perfil` | equipa / admin | perfil institucional |
| GET/POST | `/api/v1/instituicao/unidades` | equipa / admin | unidades e sedes |
| PUT/DELETE | `/api/v1/instituicao/unidades/{id}` | admin | (a principal não pode ser removida) |
| GET/POST | `/api/v1/instituicao/departamentos` | equipa / admin | filtro `unidade_id` |
| PUT/DELETE | `/api/v1/instituicao/departamentos/{id}` | admin | |
| GET/POST | `/api/v1/instituicao/equipa` | admin | membros; conta nova recebe link para definir a senha |
| PUT | `/api/v1/instituicao/equipa/{id}` | admin | `papel`, `unidade_id`, `activo` (protege o último admin) |
| GET | `/api/v1/admin/instituicoes` | super-admin | filtros `estado`, `plano`, `modo`, `tipo`, `provincia`, `pesquisa` |
| GET | `/api/v1/admin/instituicoes/contagens` | super-admin | totais por estado |
| POST | `/api/v1/admin/instituicoes` | super-admin | registo directo (activa) |
| GET | `/api/v1/admin/instituicoes/{id}` | super-admin | |
| PATCH | `/api/v1/admin/instituicoes/{id}/estado` | super-admin | `activa`/`suspensa`/`rejeitada`/`pendente` + `motivo` |
| PATCH | `/api/v1/admin/instituicoes/{id}/plano` | super-admin | `plano`, `modo_conectividade` (Standalone só START/ESSENTIAL) |
