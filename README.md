# SobaCare

Plataforma SaaS de marcação de consultas que liga utentes, consultórios, clínicas e hospitais em Angola
(ver `../documentos/Modelo de Negocios MPV Sobacare V1.1`).

Monorepo com **backend** (Laravel 13, monólito modular) e **frontend** (Next.js 16, App Router) separados.

| Portal | Caminho | Quem |
|---|---|---|
| Utente | `/utente/*` | utentes (gratuito) |
| Instituição (Standalone) | `/instituicao/*` | administradores, recepção e médicos das instituições |
| Super-Admin | `/admin/*` | equipa SobaCare |

## Arranque rápido

```bash
make setup          # .env, imagens, composer, migrações + seeders, BD de testes
```

- Interface: http://localhost:31300
- API (nginx): http://localhost:31680/api/v1
- Mailpit: http://localhost:31125

Contas de demonstração (seeders, só desenvolvimento): `root@sobacare.ao` / `password` (super-admin),
`paulo.gaspar@sobacare.ao` / `password` (utente).

## Documentação

- [docs/arquitectura.md](docs/arquitectura.md): stack, infra Docker, autenticação, multi-tenant
- [docs/modulos.md](docs/modulos.md): regras do monólito modular e como criar um módulo
- [docs/api.md](docs/api.md): endpoints por portal
- [docs/comandos-make.md](docs/comandos-make.md): comandos do Makefile e deploy
