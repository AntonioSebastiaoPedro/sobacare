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
