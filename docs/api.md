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

## CorpoClinico

| Método | Caminho | Quem | Descrição |
|---|---|---|---|
| GET | `/api/v1/especialidades` | público | catálogo activo (`pesquisa`) |
| GET | `/api/v1/medicos` | público | médicos activos de instituições activas (`pesquisa`, `especialidade_id`, `instituicao_id`, `provincia`, `teleconsulta`) |
| GET | `/api/v1/medicos/{id}` | público | ficha pública do médico |
| GET/POST | `/api/v1/instituicao/especialidades` | equipa / admin | especialidades oferecidas (gabinete, duração, preço em Kz) |
| PUT | `/api/v1/instituicao/especialidades/{id}` | admin | |
| GET/POST | `/api/v1/instituicao/medicos` | equipa / admin | corpo clínico (só especialidades que a instituição oferece) |
| GET/PUT | `/api/v1/instituicao/medicos/{id}` | equipa / admin | |
| GET/POST | `/api/v1/admin/especialidades` | super-admin | catálogo global |
| PUT | `/api/v1/admin/especialidades/{id}` | super-admin | |
| GET | `/api/v1/admin/medicos` | super-admin | médicos de toda a rede |

## Agenda

As vagas saem dos horários semanais menos as ausências, as consultas marcadas (`OcupacaoProvider`, implementado
pelo módulo Marcacoes) e o que começa antes de `AGENDA_ANTECEDENCIA_MIN` (60 min). Horas em `Africa/Luanda`.

| Método | Caminho | Quem | Descrição |
|---|---|---|---|
| GET | `/api/v1/medicos/{id}/vagas` | público | `de`, `ate` (AAAA-MM-DD, omissão: 14 dias), `modalidade` |
| GET/POST | `/api/v1/instituicao/agenda/horarios` | equipa / admin | turnos semanais (`medico_id`, `dia_semana` 1–7, `hora_inicio`, `hora_fim`, `duracao_slot_min`, `modalidade`) |
| PUT/DELETE | `/api/v1/instituicao/agenda/horarios/{id}` | admin | sem sobreposições do mesmo médico |
| GET/POST | `/api/v1/instituicao/agenda/bloqueios` | equipa / admin, recepção | ausências |
| DELETE | `/api/v1/instituicao/agenda/bloqueios/{id}` | admin | |
| GET | `/api/v1/instituicao/agenda/vagas` | equipa | `medico_id`, `de`, `ate` |

## Pacientes

| Método | Caminho | Quem | Descrição |
|---|---|---|---|
| GET | `/api/v1/utente/pacientes` | utente | o próprio e os dependentes (para quem pode marcar) |
| GET | `/api/v1/instituicao/pacientes` | equipa | registo central: só pacientes conhecidos pela instituição (`pesquisa`: nome, processo, B.I., telefone) |
| POST | `/api/v1/instituicao/pacientes` | recepção / admin | registo rápido; um B.I. já existente na rede reaproveita a ficha |

## Marcacoes

Estados: `pendente` (pedido do portal) → `confirmada` → `concluida` | `faltou`; `cancelada` a partir de pendente/confirmada.
A recepção marca já `confirmada`. Erros: 409 `VAGA_INDISPONIVEL`, 409 `ESTADO_INVALIDO`, 422 `FORA_DO_PRAZO`.

| Método | Caminho | Quem | Descrição |
|---|---|---|---|
| GET | `/api/v1/utente/marcacoes` | utente | `tipo` = `proximas` \| `passadas` \| `canceladas` |
| GET | `/api/v1/utente/marcacoes/resumo` | utente | totais do dashboard |
| POST | `/api/v1/utente/marcacoes` | utente | `paciente_id`, `medico_id`, `especialidade_id`, `inicio`, `modalidade`, `observacoes`; cabeçalho `Idempotency-Key` |
| GET | `/api/v1/utente/marcacoes/{id}` | utente | |
| PATCH | `/api/v1/utente/marcacoes/{id}/cancelar` | utente | `motivo`; até `MARCACOES_PRAZO_ALTERACAO_HORAS` antes |
| PATCH | `/api/v1/utente/marcacoes/{id}/reagendar` | utente | `inicio` (mesmo médico) |
| GET | `/api/v1/instituicao/marcacoes` | equipa | `data` ou `de`/`ate`, `medico_id`, `estado` |
| GET | `/api/v1/instituicao/marcacoes/resumo` | equipa | totais do dia por estado |
| POST | `/api/v1/instituicao/marcacoes` | recepção / admin | marcação ao balcão (paciente conhecido) |
| PATCH | `/api/v1/instituicao/marcacoes/{id}/confirmar` | equipa | |
| PATCH | `/api/v1/instituicao/marcacoes/{id}/cancelar` | equipa | `motivo` obrigatório |
| PATCH | `/api/v1/instituicao/marcacoes/{id}/reagendar` | equipa | `inicio` |
| PATCH | `/api/v1/instituicao/marcacoes/{id}/fechar` | equipa | `resultado` = `concluida` \| `faltou` (depois da hora) |

## Tempo real (Reverb)

Evento `.marcacao.actualizada` (`accao`, `id`, `codigo`, `estado`, `inicio`, `medico`, `paciente`) nos canais
privados `instituicao.{id}` (membros activos) e `utilizador.{id}` (a conta do paciente ou do titular).
Autorização em `POST /broadcasting/auth` com a sessão (cookie) e o `X-XSRF-TOKEN`.

### Família e ficha (utente)

| Método | Caminho | Descrição |
|---|---|---|
| GET/PUT | `/api/v1/utente/ficha` | B.I., data de nascimento, sexo, convénio do próprio (nome e contactos vêm da conta e são sincronizados) |
| POST | `/api/v1/utente/dependentes` | `nome`, `parentesco`, `data_nascimento`, `bi`, `sexo`, `convenio` (B.I. único na rede → 409 `BI_EM_USO`) |
| PUT/DELETE | `/api/v1/utente/dependentes/{id}` | remover arquiva a ficha (o histórico mantém-se) |

A exportação (`GET /api/v1/conta/exportar`) junta a conta, as fichas (`fichas_de_paciente`, incluindo arquivadas) e as
`consultas`: cada módulo contribui com um `PersonalDataExporter` (tag `personal-data-exporters`).

## Fase 5 — portal da instituição

| Método | Caminho | Quem | Descrição |
|---|---|---|---|
| GET | `/api/v1/instituicao/pacientes/estatisticas` | equipa | total, novos nas últimas 24 h, cobertura de convénios (%) |
| GET | `/api/v1/instituicao/pacientes/{id}` | equipa | ficha (só pacientes conhecidos); `gerida_pelo_utente` |
| PUT | `/api/v1/instituicao/pacientes/{id}` | recepção / admin | só fichas registadas ao balcão (sem conta) → senão 403 `FICHA_DO_UTENTE` |
| GET | `/api/v1/instituicao/marcacoes?paciente_id=` | equipa | histórico do paciente na instituição |
| GET | `/api/v1/instituicao/marcacoes/ultimas?pacientes[]=` | equipa | última consulta de cada paciente (o frontend junta à lista de Pacientes, sem ciclo entre módulos) |
| POST | `/api/v1/instituicao/medicos/{id}/acesso` | admin | `email`: conta de equipa com papel `medico` (idempotente) |

- **Cabeçalho `X-Unidade`**: filtra consultas, resumo do dia e médicos pela unidade escolhida na barra de topo
  (um membro fixo numa unidade fica sempre nela).
- **Papel `medico`**: no portal da instituição só vê e gere as consultas do médico associado à sua conta
  (`MedicoDirectory::doUtilizador`); sem associação → 403 `SEM_MEDICO`.

## Fase 6 — Super-admin, relatórios, auditoria e suporte

| Método | Caminho | Quem | Descrição |
|---|---|---|---|
| GET | `/api/v1/admin/dashboard` | super-admin | cartões, KPIs (cancelamento, horas até confirmação), série de 30 dias, top instituições, distribuição por plano/conectividade, alertas |
| GET | `/api/v1/admin/relatorios/consultas.csv` | super-admin | `de`, `ate`; pacientes só pelo n.º de processo (minimização) |
| GET | `/api/v1/admin/relatorios/instituicoes.csv` | super-admin | instituições com volume de consultas |
| GET | `/api/v1/admin/auditoria` | super-admin | filtros `modulo`, `pesquisa`, `de`, `ate`, `instituicao_id` |
| GET | `/api/v1/instituicao/relatorios/resumo` | admin da instituição | totais por estado/canal/modalidade/dia/especialidade/médico e KPIs |
| GET | `/api/v1/instituicao/relatorios/consultas.csv` | admin da instituição | plano START → 403 `PLANO_SEM_EXPORTACAO` |
| GET | `/api/v1/suporte/faqs` | público | `publico` = `utente` \| `instituicao` |
| GET/POST | `/api/v1/suporte/tickets` | autenticado | os próprios tickets; abrir (`assunto`, `categoria`, `mensagem`) |
| GET | `/api/v1/suporte/tickets/{id}` | autor | conversa |
| POST | `/api/v1/suporte/tickets/{id}/mensagens` | autor | reabre um resolvido; fechado → 409 |
| GET | `/api/v1/admin/tickets` (+ `/contagens`, `/{id}`) | super-admin | |
| POST | `/api/v1/admin/tickets/{id}/mensagens` | super-admin | resposta (+ `estado`); o autor recebe e-mail |
| PATCH | `/api/v1/admin/tickets/{id}/estado` | super-admin | |

- **Auditoria**: listener síncrono sobre os eventos de domínio (entradas, registos, contas activadas/desactivadas,
  adesões, mudanças de estado de instituições, novos membros, confirmações, cancelamentos e reagendamentos), com autor e IP.
- **Estatísticas**: cada módulo expõe as suas no contrato (`estatisticasGlobais()`, `MarcacaoDirectory::estatisticas()`);
  o módulo Relatorios só compõe. O dashboard conta as consultas pela **data em que foram marcadas** (KPI "consultas
  marcadas por mês"); o relatório da instituição pela **data da consulta**.
