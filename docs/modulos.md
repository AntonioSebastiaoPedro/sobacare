# Módulos (monólito modular)

Cada módulo vive em `backend/modules/<Nome>` (namespace `Modules\<Nome>`) e é registado por
`Providers/<Nome>ServiceProvider`, que estende `Modules\Shared\Providers\ModuleServiceProvider`.
Os módulos activos e a sua ordem estão em `backend/config/modules.php`.

## Estrutura

```
modules/<Nome>/
  Contracts/            API pública do módulo (interfaces + Contracts/DTOs) — o único código que outros módulos usam
  DTOs/  Enums/  Events/  Listeners/  Jobs/  Models/  Policies/
  Http/Controllers/  Http/Requests/  Http/Resources/  Http/Middleware/
  Repositories/Contracts/  Repositories/Eloquent/
  Services/
  Providers/<Nome>ServiceProvider.php   bindings, policies, listeners, bootModule()
  Routes/{public,utente,instituicao,admin}.php
  Database/{Migrations,Factories,Seeders}/
  Tests/{Feature,Unit}/
```

Contratos públicos prontos: `Identidade\Contracts\UserDirectory`, `Instituicoes\Contracts\InstituicaoDirectory`,
`CorpoClinico\Contracts\MedicoDirectory`, `Agenda\Contracts\AgendaProvider`.

**Inversão de dependência** quando um módulo precisa de dados de um módulo que depende dele: a Agenda precisa de
saber que horários já estão marcados, mas Marcacoes depende da Agenda. A Agenda define `Contracts\OcupacaoProvider`
(com uma implementação vazia por omissão, `bindIf`) e Marcacoes regista a sua implementação.

Ajudas de teste partilhadas (montar cenários com vários módulos): `backend/tests/Support/helpers.php`.

Criar: `make module name=Faturacao` e acrescentar o nome a `config/modules.php`.
Com Larastan, acrescentar também `modules/<Nome>/Database/Migrations` a `databaseMigrationsPath` (`phpstan.neon`).

## Rotas por portal

| Ficheiro | Prefixo | Middlewares |
|---|---|---|
| `Routes/public.php` | `/api/v1` | `api` |
| `Routes/utente.php` | `/api/v1/utente` | `auth:sanctum`, `account.active`, `role:utente` |
| `Routes/instituicao.php` | `/api/v1/instituicao` | … `role:staff`, `tenant` |
| `Routes/admin.php` | `/api/v1/admin` | … `role:super_admin` |

O nome das rotas é `<portal>.<módulo>.<acção>`.

## Independência entre módulos (preparação para microserviços)

- Um módulo só usa de outro os `Contracts\*` e os `Events\*`. Nunca Models, Services, Repositories, Http, DTOs internos.
- Entre módulos guarda-se só o ID (UUID), sem relações Eloquent nem chaves estrangeiras.
- Comunicação síncrona: interface em `Contracts/` (ex.: `Identidade\Contracts\UserDirectory`).
  Assíncrona: eventos de domínio (ex.: `Identidade\Events\UtenteRegistado` → Pacientes cria a ficha).
- O kernel `Shared` não depende de nenhum módulo.

Extrair um módulo para um serviço: levar a pasta, implementar os seus Contracts com um cliente HTTP nos
módulos que os usam e trocar os eventos locais por mensagens (fila Redis/Rabbit).

## Módulos previstos

| Módulo | Estado |
|---|---|
| Shared | kernel |
| Identidade | ✅ utilizadores, sessão, conta, consentimento |
| Instituicoes | ✅ instituições, planos, unidades, departamentos, equipa, adesão e aprovação, middleware `tenant` |
| CorpoClinico | ✅ catálogo de especialidades, oferta por instituição (gabinete, duração, preço), médicos; contrato `MedicoDirectory` |
| Agenda | ✅ horários semanais, ausências, vagas; contratos `AgendaProvider` (nativo/standalone; HIS no futuro) e `OcupacaoProvider` (implementado por Marcacoes) |
| Pacientes | ficha do utente, dependentes (família), registo central |
| Marcacoes | marcar, confirmar, cancelar, reagendar, sem duplicados |
| Notificacoes | e-mail, WhatsApp, SMS, lembretes |
| Suporte | FAQs e tickets |
| Relatorios | dashboards e exportações |
| Auditoria | registo de acções sensíveis |
