# Estado do projecto SobaCare

> **Documento vivo.** Descreve o que está implementado, o que está parcial e o que falta, incluindo o que ficou para
> fases seguintes. Actualiza-se **no mesmo commit** de cada funcionalidade concluída ou alterada (ver
> [Como manter este documento](#13-como-manter-este-documento)).

**Última actualização:** 09/12/2026 · **Fase actual:** MVP concluído (Fases 0–6); seguem a preparação do lançamento e
as fases pós-MVP.

**Legenda:** ✅ feito · 🟡 parcial / com limitações conhecidas · ⏳ planeado (próximo) · 🔜 fase futura (pós-MVP) ·
❌ fora do âmbito por decisão

---

## Índice

1. [Resumo](#1-resumo)
2. [Arquitectura e infraestrutura](#2-arquitectura-e-infraestrutura)
3. [Backend: módulos](#3-backend-módulos)
4. [Frontend: portais e páginas](#4-frontend-portais-e-páginas)
5. [Cobertura do documento do MVP](#5-cobertura-do-documento-do-mvp)
6. [Cobertura das maquetas (telas)](#6-cobertura-das-maquetas-telas)
7. [Qualidade: testes e verificações](#7-qualidade-testes-e-verificações)
8. [O que falta antes do lançamento (bloqueantes)](#8-o-que-falta-antes-do-lançamento-bloqueantes)
9. [Lacunas e limitações do que já existe](#9-lacunas-e-limitações-do-que-já-existe)
10. [Fases futuras (pós-MVP)](#10-fases-futuras-pós-mvp)
11. [Dívida técnica e melhorias de engenharia](#11-dívida-técnica-e-melhorias-de-engenharia)
12. [Histórico de fases](#12-histórico-de-fases)
13. [Como manter este documento](#13-como-manter-este-documento)

---

## 1. Resumo

| Indicador | Valor |
|---|---|
| Módulos de backend | 11 (Shared + 10 de domínio) |
| Rotas da API (`/api/v1`) | 111 — públicas/conta 23 · utente 15 · instituição 52 · admin 21 |
| Páginas do frontend | 41 (3 portais + páginas públicas e de autenticação) |
| Testes automáticos (Pest) | 145 — 100 de funcionalidades + 45 de regras de arquitectura |
| Análise estática | Larastan nível 5 sem erros · Pint · ESLint · `tsc` sem erros |
| Portais | Utente (roxo) · Instituição/Standalone (verde-azulado) · Super-Admin (roxo, sidebar escura) |

**Em uma frase:** um utente encontra um médico, marca, reagenda ou cancela uma consulta (para si ou para a família);
a recepção da instituição vê-a aparecer em tempo real, confirma-a e regista a presença; o paciente é avisado por
e-mail e WhatsApp/SMS (estes dois ainda em modo `log`); o super-admin aprova instituições, acompanha a rede no
dashboard, exporta relatórios, consulta a auditoria e responde a tickets de suporte.

**O que impede o lançamento hoje:** ver a secção 8 (páginas legais, fornecedores de WhatsApp/SMS e e-mail,
deploy de produção testado, validação visual e E2E).

---

## 2. Arquitectura e infraestrutura

### 2.1 Monorepo e stack ✅

| Parte | Tecnologia | Pasta |
|---|---|---|
| Backend (API) | Laravel 13, PHP 8.4 (contentor), Sanctum, Reverb, Pest, Larastan | `backend/` |
| Frontend | Next.js 16.5 (App Router, Turbopack), React 19, TypeScript, Tailwind v4, shadcn/ui, TanStack Query, react-hook-form + zod, laravel-echo | `frontend/` |
| Base de dados | PostgreSQL 17 | contentor `postgres` |
| Cache, sessões e filas | Redis 7 | contentor `redis` |
| Tempo real | Laravel Reverb (WebSocket) | contentor `reverb` |
| E-mail em dev | Mailpit (http://localhost:31125) | contentor `mailpit` |

### 2.2 Docker e Makefile ✅
Copiados do projecto galeria-eventos e adaptados. Pormenor em `docs/comandos-make.md`.

- ✅ `compose.yml` (base), `compose.dev.yml` (bind mounts, portas 313xx/316xx, Next dev com HMR), `compose.prod.yml`
  (imagens construídas; Next em modo standalone no serviço `web`; nginx à frente de tudo).
- ✅ `docker/php/Dockerfile` (app PHP-FPM e proxy nginx de produção), `docker/node/Dockerfile` (Next standalone),
  `docker/nginx/{default,prod}.conf`, cabeçalhos de segurança, `docker/caddy/Caddyfile` (TLS no anfitrião).
- ✅ `make setup | up | down | logs | artisan | composer | npm | shell | test | lint | fresh | module | backup | restore | deploy`.
- ✅ `scripts/deploy.sh`, `scripts/backup.sh` (com cifra opcional `age`), `scripts/restore.sh`.
- 🟡 **O deploy de produção nunca foi executado** (ver secção 8).
- 🟡 O Next dev precisa de cerca de 1,2 GB: com 4 GB no Docker e outros projectos ligados, o contentor chegou a ser morto
  por falta de memória. Mitigado com `restart: unless-stopped` e `NODE_OPTIONS=--max-old-space-size=1536`.
  Recomendado dar 6–8 GB ao Docker.

### 2.3 Monólito modular (preparado para microserviços) ✅
- ✅ Cada módulo vive em `backend/modules/<Nome>` e regista-se pelo seu ServiceProvider. A ordem está em `config/modules.php`.
- ✅ Rotas por domínio e por módulo: `Routes/{public,utente,instituicao,admin}.php`, com prefixo e middlewares por portal.
- ✅ Os módulos só comunicam por **contratos** (`Contracts/*`) e **eventos de domínio**. Não há relações Eloquent nem
  chaves estrangeiras entre módulos.
- ✅ **Inversão de dependência** onde era preciso: a Agenda define `OcupacaoProvider` e Marcacoes implementa-o.
- ✅ Regras verificadas por testes de arquitectura (`tests/Arch`):
  - FormRequest em todas as rotas;
  - controllers sem queries, validação nem modelos;
  - consultas só nos repositórios;
  - Services sem dependência de HTTP;
  - cada módulo só usa os contratos e eventos dos outros.
- ✅ `make module name=X` cria a estrutura-padrão de um módulo.
- Documentação: `docs/modulos.md`, `docs/arquitectura.md`.

### 2.4 Transversal ✅
- ✅ Autenticação Sanctum SPA por cookie, na mesma origem (os rewrites do Next encaminham `/api`, `/sanctum` e `/broadcasting`). Não há tokens no browser.
- ✅ Multi-tenant: base de dados única e `instituicao_id`.
  - O `TenantContext` guarda instituição, unidade, papel e utilizador.
  - O trait `BelongsToInstituicao` aplica um global scope.
  - Cabeçalhos `X-Instituicao` e `X-Unidade`.
- ✅ IDs UUID v7 em todas as tabelas de domínio.
- ✅ Fuso `Africa/Luanda` (Angola não tem horário de verão).
- ✅ Mensagens da API e da validação em português (laravel-lang `pt`, com os nomes dos nossos campos).
- ✅ Erros de negócio com `DomainException` (409/422/403), com `code` legível pela interface.
- ✅ Limites de pedidos: login, registo, recuperação de senha, marcações, exportações, tickets.

---

## 3. Backend: módulos

### 3.1 Shared (kernel) ✅
`ModuleServiceProvider`, `ApiRequest`, `Controller`, `Dto`, `BaseRepository`, `TenantContext`,
`BelongsToInstituicao`, `DomainException`, `ApiErrorMessages`, middleware `role`, contrato
`PersonalDataExporter` e comando `make:module`.

### 3.2 Identidade ✅
- ✅ Registo de utente com consentimento explícito (Lei n.º 22/11): guarda a data e a versão dos termos.
- ✅ Entrar e sair (sessão por cookie), recuperar e redefinir senha (o link abre o Next), `GET /auth/eu`.
- ✅ Conta: perfil, alteração de senha (exige a senha actual), preferências de notificação (WhatsApp, SMS, e-mail).
- ✅ Exportação de dados pessoais: junta a conta e as contribuições dos outros módulos (fichas, consultas).
- ✅ Papéis globais: `utente`, `staff`, `super_admin`. Middleware `account.active`: uma conta desactivada perde a sessão.
- ✅ Admin: lista de utilizadores com filtros; activar e desactivar contas (não se pode desactivar a si próprio).
- ✅ Canal privado `utilizador.{id}` (tempo real).
- ✅ Contrato `UserDirectory`: procurar, criar conta, enviar link de definição de senha, estatísticas.
- ✅ Eventos: `UtenteRegistado`, `PerfilActualizado`, `EstadoContaAlterado`, `SessaoIniciada`.
- 🟡 Sem autenticação em dois factores (2FA). Sem verificação de e-mail ou telefone no registo.
- 🟡 Sem eliminação da conta pelo próprio utente (hoje é pedida ao suporte).

### 3.3 Instituicoes ✅
- ✅ Instituição (tenant): tipo, NIF, contactos, província (as 21 de Angola), plano (START, ESSENTIAL,
  PROFESSIONAL, ENTERPRISE), modo de conectividade (standalone, api, híbrido) e estado (pendente, activa,
  suspensa, rejeitada), com transições válidas e motivo.
- ✅ Adesão pública: fica `pendente` e cria a sede e o administrador. Só aceita START e ESSENTIAL.
- ✅ O super-admin aprova, rejeita, suspende e reactiva, e muda o plano e o modo. O Standalone só é permitido em START e ESSENTIAL.
- ✅ Registo directo pelo super-admin: a instituição fica activa e o responsável recebe um link para definir a senha.
- ✅ Unidades e sedes (uma só principal, que não pode ser removida; pelo menos uma activa).
- ✅ Departamentos agrupados por área.
- ✅ Equipa: papéis `admin_instituicao`, `recepcionista`, `medico`; unidade fixa opcional.
  - A instituição nunca fica sem administrador.
  - Um e-mail de utente é recusado.
- ✅ Middleware `tenant`:
  - escolhe a instituição quando o utilizador pertence a várias;
  - fecha o portal se a instituição estiver pendente, suspensa ou rejeitada;
  - valida a unidade.
- ✅ Pesquisa pública de instituições activas e página pública por `slug`.
- ✅ Canal privado `instituicao.{id}` (só membros activos de instituições activas).
- ✅ Contrato `InstituicaoDirectory`: procurar, unidades, `garantirMembro`, estatísticas, `todas`.
- ✅ Avisos por e-mail: os administradores activos da instituição recebem a aprovação, a rejeição e a suspensão (com o
  motivo) e a reactivação; os super-admins activos recebem cada novo pedido de adesão.
- 🟡 Sem logótipo ou fotografias da instituição; sem coordenadas ou mapa.

### 3.4 CorpoClinico ✅
- ✅ Catálogo global de especialidades (14 de base), gerido pelo super-admin.
- ✅ Cada instituição escolhe as especialidades que oferece, com gabinete, duração da consulta e preço em Kz.
- ✅ Médicos:
  - número de ordem (único na instituição), vínculo efectivo ou prestador, unidade, teleconsulta;
  - só podem ter especialidades oferecidas pela instituição.
- ✅ Acesso do médico ao portal (`POST /medicos/{id}/acesso`): cria a conta com papel `medico`; é idempotente.
- ✅ Pesquisa pública de médicos (só activos de instituições activas) e lista global para o super-admin.
- ✅ Contrato `MedicoDirectory`: `find`, `doUtilizador`, `daInstituicao`, `oferta`, nomes de especialidades, estatísticas.
- ✅ O preço (informativo, pago na instituição) e a duração de cada especialidade aparecem ao utente na pesquisa, na ficha
  do médico, na página da instituição e na marcação ("desde" quando há vários preços).
- ✅ A duração da especialidade pré-preenche os turnos novos (a instituição pode mudá-la em cada turno).
- ✅ A lista de médicos indica `sou_eu`: a agenda de um médico com acesso ao portal abre no próprio e só mostra a sua.
- 🟡 Sem fotografia do médico nem avaliações.

### 3.5 Agenda ✅
- ✅ Turnos semanais por médico: dia, horas, duração de cada consulta, modalidade, validade e unidade.
  O mesmo médico não pode ter turnos sobrepostos.
- ✅ Ausências e bloqueios: podem ser registados também pela recepção.
- ✅ Cálculo de vagas (`NativeAgendaProvider`): turnos menos ausências, menos consultas activas, menos o que começa
  em menos de `AGENDA_ANTECEDENCIA_MIN` (60 min). Pedidos de até 62 dias.
- ✅ Contratos `AgendaProvider` (fonte de vagas; preparado para o modo API) e `OcupacaoProvider`.
- ✅ Registar uma ausência dispara `AusenciaRegistada`: os pacientes das consultas activas e ainda por começar nesse
  período são avisados (WhatsApp/SMS e e-mail), com convite para reagendar.
- 🟡 A ausência não cancela nem remarca as consultas afectadas (fica com a instituição), e a recepção não vê quantas foram afectadas ao registá-la.
- ✅ Feriados nacionais de Angola (Lei n.º 10/11, alterada pela Lei n.º 11/18), com Carnaval e Sexta-Feira Santa
  calculados pela Páscoa e as pontes (terça → segunda, quinta → sexta): nesses dias não há vagas.
- ✅ Calendário da instituição (`/agenda/calendario`): abrir num feriado nacional ou fechar um dia útil (com motivo).
  Fechar um dia avisa os pacientes já marcados (`EncerramentoRegistado`); não cancela as consultas.
- 🟡 A lista de feriados está no código (`FeriadosNacionais`): mudanças da lei ou feriados extraordinários decretados
  pelo Governo obrigam a alterar o código. Consultas já marcadas num feriado antes desta alteração não foram avisadas.
- 🟡 Sem capacidade por gabinete nem limite de consultas por dia.
- 🔜 `ApiAgendaProvider` (vagas vindas do sistema da instituição): ver 10.1.

### 3.6 Pacientes ✅
- ✅ Ficha com processo `SOBA-xxxxxx`. É criada no registo do utente (evento) ou pela recepção.
  Um B.I. único na rede reaproveita a ficha existente.
- ✅ Família: dependentes com parentesco. Remover um dependente arquiva a ficha (soft delete).
- ✅ Ficha do titular (B.I., nascimento, sexo, convénio), sincronizada com o nome e os contactos da conta.
- ✅ Registo central da instituição:
  - só pacientes conhecidos (atendidos ou registados lá);
  - indicadores;
  - a recepção corrige só fichas sem conta.
- ✅ Exportação de dados pessoais (`FichasExporter`).
- ✅ Contrato `PacienteDirectory`.
- ✅ Os dependentes arquivados continuam no histórico, na lista de consultas, na lista de espera e na exportação do
  portal (as consultas ainda activas podem ser canceladas; já não se marca nem reagenda para eles).
- ✅ Importação CSV (só administrador; botão "Importar Base CSV"): colunas nome e telefone (obrigatórias), e-mail, B.I.,
  nascimento (`aaaa-mm-dd` ou `dd/mm/aaaa`), sexo e convénio; separador `;` ou `,`; até 5 000 linhas e 2 MB. Primeiro
  pré-visualiza (novas, ligadas, já existentes, erros por linha) e só grava ao confirmar. Um B.I. que já exista na rede liga
  a ficha à instituição sem alterar os dados dela. Auditada (`paciente.importacao`).
- ✅ Fusão de duplicados (só administrador, só fichas sem conta e conhecidas pela instituição): a plataforma sugere pares
  (mesmo nome e nascimento, ou mesmo telefone); escolhe-se a ficha que fica e, campo a campo, os dados a manter (os vazios
  são completados). As consultas e a lista de espera passam para a ficha que fica, o duplicado fica arquivado
  (`fundido_em_id`) e a fusão é auditada (`paciente.fundido`). Fichas com B.I. diferentes não se fundem.
- 🟡 A fusão não se desfaz pelo portal. Fichas com conta de utente só se fundem pelo suporte (ainda sem ferramenta).
- 🟡 Sem gestão de alergias ou antecedentes (fora do âmbito de marcação).

### 3.7 Marcacoes ✅
- ✅ Estados: pendente → confirmada → concluída ou faltou; cancelada.
  - O portal marca como pendente; a recepção marca já confirmada.
- ✅ **Sem duplicados**, com três protecções:
  - `pg_advisory_xact_lock` por médico;
  - nova verificação da vaga na Agenda;
  - índice único parcial `(medico_id, inicio)` para as consultas activas, mais `Idempotency-Key`.
- ✅ Utente:
  - marcar para si ou para um dependente;
  - listar próximas, passadas e canceladas;
  - cancelar e reagendar até `MARCACOES_PRAZO_ALTERACAO_HORAS` (2h) antes.
- ✅ Recepção: marcar para um paciente conhecido; confirmar; cancelar (motivo obrigatório); reagendar;
  fechar como realizada ou falta (só depois da hora).
- ✅ Papel `medico`: só vê e gere as consultas do seu médico.
- ✅ Filtros por dia, período, médico, estado, paciente e unidade; resumo do dia; última consulta por paciente.
- ✅ Lembretes: `marcacoes:lembretes` a cada 10 minutos, 24h antes (`APPOINTMENT_REMINDER_HOURS`), uma só vez por consulta.
- ✅ Tempo real: `MarcacaoActualizada` nos canais da instituição e da conta.
- ✅ Estatísticas e KPIs: taxa de cancelamento; horas até à confirmação (ignora dados incoerentes); série por dia.
- ✅ Contrato `MarcacaoDirectory`; exportador de dados pessoais `ConsultasExporter`.
- ✅ Confirmação automática opcional por instituição (Definições → Marcações do portal).
- ✅ Prazo de confirmação (2 a 48 h, 24 h por omissão): `marcacoes:confirmar-expiradas` (a cada 10 min) confirma as
  pendentes cujo prazo acabou e o paciente é avisado. O prazo acaba sempre `MARCACOES_PRAZO_ALTERACAO_HORAS` antes da
  consulta. A API devolve `confirmar_ate`, mostrado ao utente e no painel da instituição.
- ✅ Lista de espera: o utente inscreve-se (para si ou um dependente) para um médico num intervalo de até 62 dias.
  Quando uma consulta é cancelada e o horário fica mesmo livre, todos os inscritos para esse dia são avisados com um
  link que pré-preenche a marcação; quem marcar primeiro fica com a vaga. Marcar com o médico tira a pessoa da lista.
- 🟡 A instituição não vê a lista de espera dos seus médicos.
- 🟡 Teleconsulta: só a modalidade; **não há link nem sala de vídeo** (ver 10.6).
- 🟡 Sem marcação recorrente (ex.: consultas de controlo).

### 3.8 Notificacoes 🟡
- ✅ Canais: e-mail (real, via SMTP ou Mailpit), WhatsApp e SMS.
  - Escolha por preferências: WhatsApp principal, SMS só como reserva, e-mail complementar.
  - Pacientes sem conta recebem por WhatsApp e e-mail.
- ✅ Avisos de marcações: pedido recebido, consulta marcada ou confirmada, cancelada, reagendada, lembrete,
  médico ausente ou instituição encerrada na data da consulta, vaga libertada (lista de espera).
  Corre na fila, com 3 tentativas; o envio fica registado e não se repete.
- ✅ Aviso por e-mail quando o suporte responde a um ticket.
- ✅ Avisos por e-mail de adesões (aos super-admins) e de mudança de estado da instituição (aos administradores).
  São avisos de serviço: não dependem das preferências. Os listeners correm na fila depois do commit.
- 🟡 **WhatsApp e SMS usam o driver `log`**: não enviam de verdade (ver 8.2).
- 🟡 Sem notificações dentro da aplicação (sino) nem push.
- 🟡 Sem modelos de mensagem editáveis pelo super-admin; sem estatísticas de entrega por canal.

### 3.9 Suporte ✅
- ✅ FAQs para utentes e instituições (conteúdo no código, `FaqService`).
- ✅ Tickets com código `TKT-xxxx`, categorias, estados (aberto, em análise, resolvido, fechado) e conversa.
  - Responder reabre um ticket resolvido; um ticket fechado não aceita mensagens.
- ✅ Consola do super-admin com contagens por estado e resposta com mudança de estado.
- 🟡 Sem anexos (a maqueta prevê PDF/PNG).
- 🟡 Sem atribuição a um agente, prioridade ou SLA.
- 🟡 FAQs não editáveis no admin.
- 🟡 Canal "WhatsApp SobaCare" da maqueta não ligado.

### 3.10 Relatorios ✅
- ✅ Dashboard global:
  - instituições, utentes, médicos, consultas marcadas em 30 dias (com variação);
  - KPIs;
  - série diária;
  - instituições com mais consultas;
  - distribuição por plano e conectividade;
  - alertas.
- ✅ Relatório da instituição: totais por estado, canal, modalidade, dia, especialidade e médico, mais os KPIs.
- ✅ CSV com `;` e BOM UTF-8:
  - consultas da rede, só com o número de processo (minimização de dados);
  - instituições;
  - consultas da instituição (**sem exportação no plano START**).
- 🟡 Sem PDF, sem relatórios agendados, sem relatórios financeiros (não há faturação).
- 🟡 O MRR não é calculado porque os preços dos planos estão "a definir" no documento.

### 3.11 Auditoria ✅
- ✅ Trilha que só cresce, criada a partir dos eventos de domínio, com autor, IP, motivo e instituição:
  - entradas e registos;
  - contas activadas e desactivadas;
  - adesões e estados de instituições;
  - novos membros;
  - confirmações, cancelamentos e reagendamentos.
  - fusões de fichas de pacientes e importações CSV.
- ✅ Consulta pelo super-admin com filtros.
- 🟡 Não regista alterações de dados clínico-administrativos (ex.: correcção de ficha), nem exportações de dados,
  nem leituras de fichas (acesso a dados sensíveis).
- 🟡 Sem retenção nem arquivo da trilha; sem consulta da auditoria pela própria instituição (plano PROFESSIONAL).

---

## 4. Frontend: portais e páginas

### 4.1 Público e autenticação ✅
| Página | Estado |
|---|---|
| `/` página inicial | ✅ |
| `/pesquisa` médicos e instituições (filtros na URL, partilháveis) | ✅ |
| `/medicos/[id]` ficha pública com vagas e "Marcar" | ✅ |
| `/instituicoes/[slug]` página pública da instituição | ✅ |
| `/instituicoes/adesao` pedido de adesão | ✅ |
| `/entrar`, `/registo`, `/recuperar-senha`, `/redefinir-senha` | ✅ (o `next` é preservado até ao assistente) |
| `/termos`, `/privacidade` | ❗ **Não existem** (404): estão ligadas no registo e são referidas na adesão, ainda sem link (ver 8.1) |

### 4.2 Portal do utente ✅
| Página | Estado |
|---|---|
| Dashboard (números reais e próximas consultas) | ✅ |
| Consultas (próximas, passadas e canceladas; detalhes, remarcar, cancelar; lista de espera) | ✅ |
| Nova marcação em 4 passos (pré-preenchida pela URL, com preço e inscrição na lista de espera) | ✅ |
| Histórico (linha temporal da família, impressão) | ✅ |
| Família (dependentes, próximas consultas da família) | ✅ |
| Suporte (FAQs, tickets, conversa) | ✅ |
| Definições (dados, segurança, notificações, privacidade e exportação) | ✅ |
| Receitas e Resultados | 🔜 "Em breve" |
| Avisos em tempo real (confirmação pela instituição) | ✅ |

### 4.3 Portal da instituição ✅
| Página | Estado |
|---|---|
| Painel de Controlo (cartões do dia, pendentes, hoje) | ✅ |
| Agenda e Calendário (consultas e vagas; clicar para marcar; feriados e encerramentos) | ✅ |
| Consultas Médicas (lista do dia, acções, nova marcação ao balcão) | ✅ |
| Especialidades (cartões com preço, duração e gabinete) | ✅ |
| Departamentos | ✅ |
| Médicos e Escalas; ficha do médico (turnos, ausências, acesso ao portal) | ✅ |
| Pacientes (registo central, ficha activa) | ✅ |
| Unidades e Sedes | ✅ |
| Equipa (só administrador) | ✅ |
| Relatórios (só administrador, exportação conforme o plano) | ✅ |
| Definições (perfil institucional, contrato, marcações do portal) | ✅ |
| Suporte | ✅ |
| Selector de instituição e de unidade; selo "Modo Standalone" | ✅ |
| Menus por papel (médico e recepção) | ✅ |
| Ecrãs de adesão pendente, suspensa ou rejeitada | ✅ |
| Avisos em tempo real (novos pedidos, cancelamentos) | ✅ |
| Triagem e Admissão · Receitas e Resultados · Faturação e Caixa · Integrações HIS | 🔜 "Em breve" |

### 4.4 Portal do super-admin ✅
| Página | Estado |
|---|---|
| Dashboard Global | ✅ |
| Hospitais & Redes (separadores, filtros, aprovar, suspender, plano) e registo de instituição | ✅ |
| Médicos Globais | ✅ |
| Pacientes Globais (contas de utentes) | ✅ |
| Utilizadores (activar e desactivar) | ✅ |
| Especialidades (catálogo) | ✅ |
| Planos SaaS (tabela comercial e contagens) | ✅ |
| Relatórios (CSV) | ✅ |
| Logs & Auditoria | ✅ |
| Tickets Suporte | ✅ |
| Subscrições · Faturação Global · Integrações & API Keys | 🔜 "Em breve" |
| Configurações Globais | ⏳ página reservada (sem conteúdo) |
| Estatísticas (página própria) / Saúde dos Serviços | 🔜 não criadas (o dashboard cobre o essencial) |

---

## 5. Cobertura do documento do MVP

Referência: *Modelo de Negócios MVP SobaCare V1.1*.

### 5.1 Secção 7 — Funcionalidades do MVP
| Requisito | Estado | Onde |
|---|---|---|
| **Portal do Utente** — registo e autenticação | ✅ | Identidade |
| Pesquisa de instituições, de médicos, por especialidade | ✅ | `/pesquisa` |
| Visualização da disponibilidade | ✅ | vagas da Agenda |
| Marcação, cancelamento, reagendamento | ✅ | Marcacoes |
| Histórico de consultas | ✅ | `/utente/historico` |
| Perfil do utilizador | ✅ | Definições |
| Notificações (7.4) | 🟡 | e-mail real; WhatsApp/SMS em `log` |
| **Portal da Instituição** — perfil institucional | ✅ | Definições |
| Gestão de médicos, agendas, horários, especialidades | ✅ | CorpoClinico, Agenda |
| Visualização, confirmação e cancelamento de marcações | ✅ | Consultas Médicas |
| Dashboard básico, relatórios básicos | ✅ | Painel, Relatórios |
| **Portal Administrativo** — gestão de instituições, utilizadores, médicos | ✅ | admin |
| Aprovação de parceiros | ✅ | Hospitais & Redes |
| Monitorização da plataforma | 🟡 | dashboard e auditoria; sem monitorização técnica (uptime, latência) |
| Estatísticas gerais | ✅ | Dashboard Global |

### 5.2 Secção 8 — Modelo tecnológico
| Requisito | Estado | Nota |
|---|---|---|
| SaaS multi-tenant baseado em APIs | ✅ | |
| 8.1 Modo Standalone | ✅ | a agenda nativa é a fonte das vagas |
| Integração via API com o sistema da instituição | 🔜 | contrato `AgendaProvider` pronto; implementação em 10.1 |
| 8.2 Alinhamento HL7 FHIR (recurso Appointment) | 🔜 | ver 10.1 |
| 8.3 SLA 99,5% | ⏳ | depende de produção e monitorização (8.5) |
| 8.3 Fila assíncrona quando o sistema da instituição está em baixo | 🔜 | ver 10.1 |
| 8.3 Prevenção de marcações duplicadas | ✅ | lock + índice parcial + idempotência |
| 8.3 Backups diários e recuperação básica | 🟡 | scripts prontos; falta agendar (cron) e testar o restauro em produção |

### 5.3 Secções 9 e 10 — Receita e planos
| Requisito | Estado | Nota |
|---|---|---|
| Planos START, ESSENTIAL, PROFESSIONAL, ENTERPRISE | ✅ | atributo da instituição, tabela no admin |
| Diferenças de funcionalidade por plano | 🟡 | Standalone e exportação aplicados; o resto da tabela ainda não é imposto (ex.: recepcionistas e departamentos no START) |
| Subscrição mensal, taxa de implementação, cobrança | 🔜 | ver 10.5 |
| Precificação (AOA) | ❌ por agora | "a definir" no documento |

### 5.4 Secção 12 — KPIs
| KPI | Estado |
|---|---|
| Instituições registadas e pagantes | ✅ registadas e activas · 🔜 pagantes (sem faturação) |
| MRR | 🔜 (sem preços nem faturação) |
| Utentes registados, consultas marcadas | ✅ |
| Tempo médio até confirmação (< 24 h) | ✅ |
| Taxa de cancelamento (< 15%) | ✅ |
| Taxa de utilização (≥ 60% dos médicos activos na agenda) | ⏳ dados existem; falta o indicador |
| Disponibilidade da plataforma, tempo de resposta das APIs | ⏳ monitorização (8.5) |
| Número de integrações; tempo de onboarding | 🔜 |

### 5.5 Secção 15 — Privacidade e protecção de dados
| Medida | Estado |
|---|---|
| Consentimento explícito no registo (data e versão) | ✅ |
| Direito de acesso (exportação de dados) | ✅ |
| Direito de rectificação | ✅ perfil, ficha, família |
| Direito de eliminação | 🟡 pelo suporte; falta o fluxo próprio com anonimização (8.3) |
| Controlo de acessos e trilha de auditoria | ✅ (ver limites em 3.11) |
| Minimização em relatórios agregados | ✅ exportação da rede sem nomes |
| TLS em trânsito | 🟡 Caddy configurado; produção por testar |
| Encriptação em repouso | ⏳ disco e base de dados em produção; backups com `age` |
| Política de retenção e eliminação | ⏳ ver 8.3 |
| Política de privacidade e termos revistos juridicamente | ❗ ver 8.1 |

---

## 6. Cobertura das maquetas (telas)

| Ecrã da maqueta | Estado |
|---|---|
| Utente — As Minhas Consultas | ✅ |
| Utente — Histórico Clínico Integrado | 🟡 só consultas (exames, receitas e internamentos 🔜) |
| Utente — Receitas & Resultados de Exames, receita com QR (MINSA) | 🔜 |
| Utente — Núcleo Familiar | ✅ |
| Utente — Centro de Ajuda & Suporte | 🟡 sem anexos nem canal WhatsApp |
| Utente — Definições da Conta | 🟡 sem 2FA nem idioma |
| Instituição — Painel / Consultas do dia | ✅ |
| Instituição — Fila de Triagem (Manchester) | 🔜 |
| Instituição — Especialidades Médicas | 🟡 sem "Gerir Protocolos" nem "Organizar Gabinetes"; sem a taxa de ocupação |
| Instituição — Departamentos Hospitalares | 🟡 sem "Ver Logs do Balcão" nem pessoal em escala por departamento |
| Instituição — Gestão de Médicos e Agenda de Serviço | ✅ |
| Instituição — Registo Central de Pacientes | 🟡 sem "Importar Base CSV" nem "tempo médio de espera" |
| Instituição — Gestão de Unidades e Polos | ✅ |
| Instituição — Gestão de Receitas e Resultados | 🔜 |
| Instituição — Faturação e Caixa (Multicaixa, numerário) | 🔜 |
| Instituição — Integrações e HIS (Primavera, MINSA, Mirth/HL7) | 🔜 |
| Admin — Dashboard Global | 🟡 sem MRR nem retenção (sem faturação) |
| Admin — Pacientes Globais | 🟡 sem a ficha lateral com histórico de marcações e reenvio de verificação por SMS |
| Admin — Relatórios Globais (financeiros, operacionais, clínicos) | 🟡 só CSV operacionais; financeiros e clínicos 🔜 |
| Admin — Planos SaaS, Subscrições, Faturação Global, API Keys | 🟡 planos ✅; restantes 🔜 |

---

## 7. Qualidade: testes e verificações

| Área | Testes |
|---|---|
| Arquitectura (regras de camadas e independência entre módulos) | 45 |
| Identidade | 12 |
| Instituicoes | 10 |
| CorpoClinico | 5 |
| Agenda | 7 |
| Pacientes | 8 |
| Marcacoes | 18 |
| Notificacoes | 3 |
| Suporte | 3 |
| Relatorios | 6 |
| Auditoria | 3 |
| **Total** | **120** (Postgres real, BD `sobacare_test`) |

- ✅ `make test`, `make lint` (Pint, Larastan nível 5, ESLint, `tsc`).
- ✅ Verificação manual por `curl` de cada fase, pelo Next, incluindo Mailpit, fila e autorização dos canais do Reverb.
- 🟡 **As páginas nunca foram vistas num browser** (a extensão do Chrome não estava ligada): falta uma volta
  visual completa (8.6).
- 🟡 Sem testes de frontend (unitários ou E2E).
- 🟡 Sem CI: os testes só correm localmente (11).
- 🟡 Corridas na reserva: o índice parcial está testado; falta um teste de concorrência real com pedidos paralelos.

---

## 8. O que falta antes do lançamento (bloqueantes)

### 8.1 Legal ❗
- [ ] Páginas **`/termos`** e **`/privacidade`**: estão ligadas no registo e hoje dão 404; a adesão refere-as sem link.
- [ ] Texto revisto juridicamente (Lei n.º 22/11; a SobaCare como subcontratante e a instituição como responsável).
- [ ] Registo ou autorização junto da Agência de Protecção de Dados (APD), se aplicável.
- [ ] Contrato ou termos de parceria para as instituições, aceites na adesão.
- [ ] Preencher a entidade legal (NIF, morada) nas páginas e nos e-mails.

### 8.2 Fornecedores de mensagens ❗
- [ ] Driver de **WhatsApp Business** (ex.: WhatsApp Cloud API), com modelos aprovados pela Meta para confirmação, lembrete, cancelamento e reagendamento.
- [ ] Driver de **SMS** (gateway Unitel/Africell ou agregador).
- [ ] Fornecedor de **e-mail** em produção (SMTP transaccional), com SPF, DKIM e DMARC no domínio.
- [ ] Tratar falhas de entrega e passar ao canal de reserva automaticamente (hoje só fica registado).

### 8.3 Privacidade: fluxos que faltam ⏳
- [ ] **Eliminar conta** pelo utente: anonimizar a conta e as fichas, mantendo as marcações anonimizadas para estatística.
- [ ] Política de retenção: tarefa agendada que anonimiza ou apaga dados antigos (prazos a definir juridicamente).
- [ ] Auditar a exportação de dados, a correcção de fichas e o acesso a fichas pelas instituições.
- [ ] Rever o consentimento quando os termos mudam (nova versão → pedir de novo).

### 8.4 Avisos que faltam ✅
- [x] E-mail aos administradores quando a instituição é **aprovada, rejeitada, suspensa ou reactivada**.
- [x] Aviso aos super-admins de **nova adesão**.
- [x] Aviso ao paciente quando uma **ausência do médico** coincide com uma consulta marcada.

### 8.5 Produção e operação ⏳
- [ ] Primeiro deploy na VPS (`.env` de produção, Caddy/TLS, `make deploy`).
- [ ] Domínio, DNS e HTTPS; `SESSION_SECURE_COOKIE`; `SANCTUM_STATEFUL_DOMAINS`; Reverb em `wss`.
- [ ] Backups diários (cron do `scripts/backup.sh` com `age`) e **teste de restauro**.
- [ ] Monitorização: disponibilidade (meta de 99,5%), erros (Sentry ou equivalente), latência da API (meta < 500 ms), fila parada, Reverb em baixo.
- [ ] Logs com rotação em produção; alertas para falhas de jobs.
- [ ] Rever os limites de pedidos para produção.

### 8.6 Validação ⏳
- [ ] Volta visual completa nos três portais (desktop e telemóvel), comparando com as maquetas.
- [ ] Testes E2E dos fluxos críticos: registo → marcação → confirmação em tempo real → lembrete → cancelamento.
- [ ] Páginas de erro (404, 500) e estados de falha de rede amigáveis.
- [ ] Acessibilidade básica (teclado, contraste, leitores de ecrã).
- [ ] Teste com 2 ou 3 instituições do programa de parceiros pioneiros.

---

## 9. Lacunas e limitações do que já existe

Coisas que funcionam, mas estão incompletas. Algumas já estão referidas nas secções 3 a 6.

**Marcações e agenda**
- Ausência do médico e encerramento da instituição avisam os pacientes, mas não cancelam nem remarcam as consultas.
- A instituição não vê a lista de espera.
- Feriados nacionais no código (sem feriados extraordinários nem municipais automáticos).

**Pacientes**
- Fusão só para fichas sem conta e sem desfazer; a importação CSV não actualiza fichas existentes.

**Notificações**
- WhatsApp e SMS em `log`.
- Sem notificações dentro da aplicação nem push.
- Sem link de teleconsulta nos avisos.

**Instituições**
- A tabela de planos não é aplicada na totalidade (só Standalone e exportação).
- Sem logótipo, fotografias nem mapa.

**Suporte**
- Sem anexos, atribuição nem SLA.
- FAQs não editáveis.

**Super-admin**
- Configurações Globais vazia.
- Sem página de Estatísticas nem de Saúde dos Serviços.
- Pacientes Globais sem ficha lateral nem histórico.

**Auditoria**
- Não cobre leituras de dados sensíveis, correcções de fichas nem exportações.

**Conta**
- Sem 2FA, sem verificação de e-mail ou telefone, sem eliminação pelo próprio utente, sem idioma (só português).

---

## 10. Fases futuras (pós-MVP)

Ordem indicativa, alinhada com o roadmap do documento (secção 16.2: Fase 4 a partir do 6.º mês).

### 10.1 Integração por API com sistemas hospitalares (HIS) 🔜
- `ApiAgendaProvider`: vagas lidas do sistema da instituição. A escolha da fonte faz-se pelo `modo_conectividade`.
- **SobaCare Integration API** alinhada com HL7 FHIR (recursos `Appointment`, `Slot`, `Schedule`, `Practitioner`).
- API keys por instituição, ambiente sandbox (ENTERPRISE) e documentação OpenAPI pública.
- Webhooks nos dois sentidos (marcação criada ou cancelada) e fila de sincronização assíncrona com novas tentativas
  quando o sistema da instituição está em baixo (secção 8.3).
- Ecrã "Integrações HIS" no portal da instituição e "Integrações & API Keys" no admin.
- Modo híbrido: parte das agendas nativa, parte por API.

### 10.2 Triagem e admissão 🔜
- Fila de triagem com senhas, sinais vitais, queixa principal e Classificação de Manchester.
- Check-in na chegada e tempo médio de espera (indicador da maqueta).

### 10.3 Receitas e resultados 🔜
- Receita digital assinada pelo médico, com código `SOBA-REC-xxxx` e QR para a farmácia (compatível com MINSA).
- Resultados de exames (laboratório e imagiologia) em PDF, com estado normal ou atenção.
- Páginas "Receitas e Resultados" nos portais do utente e da instituição; envio por WhatsApp.
- ⚠️ Passa a tratar dados clínicos: exige reforço de segurança e de conformidade.

### 10.4 Histórico clínico alargado 🔜
- Exames, receitas e internamentos na linha temporal do utente; documentos clínicos anexos; exportar o histórico em PDF.

### 10.5 Planos, subscrições e faturação 🔜
- Preços em AOA, subscrições mensais e anuais, taxa de implementação, faturas e recibos.
- Pagamentos por Multicaixa Express / referência e controlo de pagamentos pendentes.
- MRR, retenção, CAC/LTV no dashboard.
- Aplicação completa da tabela de funcionalidades por plano.
- Páginas "Subscrições" e "Faturação Global" no admin.

### 10.6 Teleconsulta 🔜
- Sala de vídeo (fornecedor a escolher), link nos avisos e no portal, controlo de acesso à hora da consulta.

### 10.7 Faturação e caixa da instituição 🔜
- Cobrança ao balcão (Multicaixa/TPA, numerário), recibos por SMS, convénios e seguradoras (ENSA, Saham…).
- Integração com o ERP (ex.: Primavera).

### 10.8 Funcionalidades dos planos PROFESSIONAL e ENTERPRISE 🔜
- Permissões finas por papel, auditoria consultável pela instituição.
- Gestão multiunidade e administração corporativa (redes de clínicas).
- Gestor de conta; dashboards avançados e executivos; relatórios personalizados e agendados (PDF).

### 10.9 Experiência e canais 🔜
- Aplicação móvel (ou PWA) com notificações push.
- Notificações dentro da aplicação; 2FA por SMS; verificação de telefone.
- Avaliações de médicos e instituições; mapa e "perto de mim".
- Lista de espera inteligente; marcações recorrentes.
- Outros idiomas.

### 10.10 Expansão (documento, secção 17) 🔜
- Interoperabilidade clínica, integração com seguradoras, marketplace de serviços de saúde, expansão internacional.

---

## 11. Dívida técnica e melhorias de engenharia

- [ ] **CI** (GitHub Actions): `make test` e `make lint` em cada pull request.
- [ ] Testes de frontend (componentes) e **E2E** (Playwright) dos fluxos críticos.
- [ ] Teste de concorrência real da reserva (pedidos paralelos ao mesmo horário).
- [ ] Especificação **OpenAPI** gerada a partir das rotas e FormRequests (útil para a Integration API).
- [ ] Observabilidade: Telescope em dev, Sentry ou equivalente em produção, métricas da fila e do Reverb.
- [ ] Cache de leituras públicas frequentes (catálogo, pesquisa).
- [ ] Indicador "taxa de utilização dos médicos" (KPI) no relatório da instituição.
- [ ] Mover as FAQs e os textos das notificações para dados editáveis no admin.
- [ ] Rever a necessidade de `instant = false` nas páginas autenticadas (Next 16.3+) quando houver tempo para SSR com sessão.
- [ ] Componentes do shadcn: depois de `npx shadcn add`, trocar `from "cn"` por `@/shared/lib/utils` (ver `docs/arquitectura.md`).
- [ ] PHP 8.3 no host e 8.4 no contentor: alinhar, ou usar só o contentor.
- [ ] Docker: recomendar 6–8 GB; avaliar `next build && next start` em dev para máquinas com pouca memória.
- [ ] Plano de extracção do primeiro microserviço (candidato: Notificacoes ou Relatorios), com mensageria no lugar dos eventos locais.

---

## 12. Histórico de fases

| Fase | Conteúdo | Commit |
|---|---|---|
| 0 | Fundação: infra Docker/Makefile, kernel Shared, testes de arquitectura, Identidade, esqueleto dos 3 portais | `8f8a5b3`, `7431ae2` |
| 1 | Instituicoes: adesão, aprovação, unidades, departamentos, equipa, `tenant` | `6f56302` |
| 2 | CorpoClinico e Agenda: especialidades, médicos, escalas, vagas | `0e03d13` |
| 3 | Marcacoes, Notificacoes, Reverb, Pacientes (mínimo) | `22d09d3` |
| 4 | Portal do utente: família, histórico, definições, pesquisa pública | `e9b94f2` |
| 5 | Portal da instituição: registo central, unidades, agenda com marcações, acesso de médicos | `08c583d` |
| 6 | Super-admin: dashboard, relatórios CSV, auditoria, suporte (fecho do MVP) | `0c72d6d` |

---

## 13. Como manter este documento

1. **No mesmo commit** de cada funcionalidade, actualizar:
   - a secção do módulo (3) e da página (4);
   - as tabelas de cobertura (5 e 6), se a funcionalidade vier do documento do MVP ou das maquetas;
   - as listas de 8, 9 ou 10: marcar `[x]` ou mover o item para "feito", com uma nota curta.
2. Mudar a data e a fase actual no topo; actualizar os números do resumo (rotas, páginas, testes).
3. Ao fechar uma fase, acrescentar uma linha à secção 12 com o commit.
4. Uma limitação descoberta (bug, decisão adiada) entra logo na secção 9 ou 11, para não se perder.

Comandos úteis para os números do resumo:

```bash
make artisan cmd="route:list --path=api/v1"      # rotas
find frontend/src/app -name page.tsx | wc -l      # páginas
make test                                         # testes
```
