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

Contas de demonstração (seeders, só desenvolvimento; palavra-passe `password`):

| Conta | Papel |
|---|---|
| `root@sobacare.ao` | super-admin |
| `admin@sagradaesperanca.ao` | administração da Clínica Sagrada Esperança |
| `teresa.bento@sagradaesperanca.ao` | recepção (Unidade Talatona) |
| `mateus.ndongala@sagradaesperanca.ao` | médico (só vê as suas consultas) |
| `paulo.gaspar@sobacare.ao` | utente, com família (Helena, Moisés, Sofia) |
| `admin@boavida.ao` | instituição com adesão pendente |

## Estado do MVP

Todas as funcionalidades do documento do MVP (secção 7) estão implementadas, mais Pacientes, Família e Suporte.
Ficam para fases seguintes: integração por API com sistemas hospitalares (HIS), triagem, receitas e resultados,
faturação/caixa, teleconsulta por vídeo, fornecedores reais de WhatsApp/SMS, 2FA e importação CSV de pacientes.

## Documentação

- [docs/estado-do-projecto.md](docs/estado-do-projecto.md): **o que está feito e o que falta** (documento vivo, actualizado a cada funcionalidade)
- [docs/arquitectura.md](docs/arquitectura.md): stack, infra Docker, autenticação, multi-tenant
- [docs/modulos.md](docs/modulos.md): regras do monólito modular e como criar um módulo
- [docs/api.md](docs/api.md): endpoints por portal
- [docs/comandos-make.md](docs/comandos-make.md): comandos do Makefile e deploy
