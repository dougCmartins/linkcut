# 0004. Privacidade da agenda do barbeiro

- **Status:** Decidido
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-05
- **Origem:** chat do arquiteto (P2 do dono, 2026-12-05, registrada em `docs/planos/_registros/decisoes.md`)
- **Base:** `docs/decisoes/0001-filiais-e-equipe.md` (linhas 37 e 130), `docs/decisoes/0002-filiais-e-equipe-telas.md` (linhas 62 e 155), `docs/adr/0001-monolito-modular-e-fronteiras.md`

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
Hoje a API da agenda do painel devolve ao barbeiro os agendamentos de todos os colegas da unidade (nome e WhatsApp do cliente). `GET /api/schedule/requests` e `GET /api/schedule/today` não filtram por profissional (`backend/src/Domain/Schedule/Actions/ListBookingRequests.php:24-29`, `ShowTodayAgenda.php:21-25`, `Controllers/ScheduleController.php:16-25`); o filtro por barbeiro existe só no cliente e só para a dona (`frontend/src/Domain/Schedule/useAgendaTeam.ts:37,46-47`). A chave `see_unit_agenda` do profissional já existe e é editável (`frontend/src/Domain/Team/TeamView.vue:135-137`), mas nenhuma leitura de agenda a consulta. As decisões 0001 e 0002 já diziam que o barbeiro vê só os próprios atendimentos e que a dona configura o que ele vê. Falta cumprir isso na API, com teste.

Decisão do dono (P2, 2026-12-05): o barbeiro vê só os próprios atendimentos; a dona libera a agenda da unidade ligando a chave `see_unit_agenda` do profissional; a dona continua vendo tudo.

## 2. Decisões do dono
- Barbeiro (`role = barber`) sem `see_unit_agenda`: `GET /api/schedule/requests` (pending e confirmed) e `GET /api/schedule/today` devolvem só os atendimentos com o `staff_id` dele.
- Barbeiro com `see_unit_agenda = true`: as mesmas rotas devolvem os atendimentos da unidade inteira, nunca de outra unidade ou barbearia.
- Dona (`role = owner`): vê todos os da unidade, como hoje.
- Barbeiro sem registro de equipe na unidade atual: lista vazia (falha fechada).
- O escopo nunca vem do cliente HTTP: `?staff_id=` e similares são ignorados.
- A regra mora em `Orchestrator/StaffAgenda`; `Schedule` só filtra pelo escopo recebido e não importa `Team` (`backend/tests/Feature/ArchitectureTest.php` continua verde, sem alteração).
- Mesmas rotas, mesmo formato de resposta; nenhuma mudança de tela no front.
- Chave `see_unit_agenda` ligada/desligada pela dona em `PATCH /api/team/staff/{id}/permissions` muda a resposta seguinte do barbeiro.

## 3. Referências
- **`barber-saas`:** nenhuma.
- **Plano do módulo:** `docs/planos/privacidade-agenda-barbeiro/` (`02-spec.md` aprovada, `03-tarefas.md` com T1 a T3).
- **Molde de código a seguir:** `backend/src/Domain/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:26-57` (dona vê tudo; barbeiro por permissão) e `backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101` (regra "dona qualquer um; barbeiro só o próprio").
- **Figma, telas e prints:** nenhum (sem mudança de tela).

## 4. Como aplicar
Passos em ordem. Cada passo é uma entrega verificável, com o critério de aceite. Detalhe, arquivos permitidos e "não tocar" em `docs/planos/privacidade-agenda-barbeiro/03-tarefas.md`.

- [ ] **P1 (T1) — Escopo de leitura no `Schedule`.** Criar `Schedule\Data\AgendaScopeData` (`wholeUnit()`, `ofStaff(int)`, `none()`), `BookingRequest::scopeVisibleTo`, e fazer `ListBookingRequests` e `ShowTodayAgenda` receberem o escopo (obrigatório) e filtrá-lo antes do teto de 200. O controller atual passa `wholeUnit()` só para fechar verde. Fixture `barberStaff` em `ScheduleFixtures`.
  - **Aceite:** `AgendaScopeTest` verde (`test_scope_of_one_staff_lists_only_that_staff`, `test_whole_unit_scope_lists_every_staff_of_the_current_unit_only`, `test_empty_scope_lists_nothing`, `test_the_filter_comes_before_the_200_cap`); `BookingRequestsTest` e `ArchitectureTest` verdes sem edição; `vendor/bin/pint --test` limpo.
- [ ] **P2 (T2) — `Orchestrator/StaffAgenda` assume as duas rotas.** `ResolveAgendaScope` (dona → unidade toda; barbeiro → próprio, ou unidade toda com `see_unit_agenda`; sem staff ou staff de outra unidade → vazio), controller fino e rotas `GET schedule/requests` e `GET schedule/today` movidas de `Schedule/Routes/api.php`; remover `ScheduleController`.
  - **Aceite:** `StaffAgendaTest` verde nos casos de AC1, AC2, AC3, AC4, AC5, AC7, AC8, AC9 e 401 sem sessão; `php artisan route:list --path=schedule` mostra as duas rotas uma vez cada, no `StaffAgendaController`; `BookingRequestsTest`, `CommissionReportTest`, `CompleteAppointmentTest` e `ArchitectureTest` verdes sem edição.
- [ ] **P3 (T3) — Chave e isolamento ponta a ponta.** Testes de que a chave nunca abre outra unidade/barbearia e de que ligar/desligar a chave pela API de equipe muda a resposta seguinte; smoke no navegador com `barbeiro@cortefino.app` e `dona@cortefino.app`.
  - **Aceite:** `test_the_key_never_opens_another_unit_or_tenant` e `test_turning_the_key_on_and_off_changes_the_next_response` verdes; `php artisan test` completo verde; smoke registrado em `docs/planos/privacidade-agenda-barbeiro/06-gates-tarefa-3.md` (ou "fechada com ressalva" se a stack estiver fora).

## 5. Fora do escopo
- Aceitar/recusar (e talvez reabrir e passar para outro barbeiro) por id sem checar o dono do atendimento: `Orchestrator/AnswerBookingRequest/Actions/AcceptBooking.php:21-26`.
- Push de cancelamento para todos os aparelhos da unidade com nome do cliente (`Notification/Actions/NotifyTenant.php:10-16`, `CancelClientAppointment.php:66-77`).
- Agregados do financeiro, exportações e lista de clientes do painel: não verificados como vazamento de agenda; ver `02-spec.md`, seção 3.
- Barbeiro com registro de equipe em duas unidades (empréstimo, decisão 0003): hoje cai em lista vazia por segurança.
- Nome do colega no cartão quando a chave está ligada, filtro por período, paginação além de 200, "ver só alguns colegas".
- Qualquer mudança de tela, i18n, migration ou dependência nova.

## 6. Perguntas abertas
- Nenhuma.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->
