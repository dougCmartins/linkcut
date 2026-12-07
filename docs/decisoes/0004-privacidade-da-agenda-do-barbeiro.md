# 0004. Privacidade da agenda do barbeiro

- **Status:** Aplicado (07/12; smoke no navegador com o dono)
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-05 (P4 acrescentada em 2026-12-07)
- **Origem:** chat do arquiteto (P2 do dono, 2026-12-05, registrada em `docs/planos/_registros/decisoes.md`; P4 do dono, 2026-12-07)
- **Base:** `docs/decisoes/0001-filiais-e-equipe.md` (linhas 37 e 130), `docs/decisoes/0002-filiais-e-equipe-telas.md` (linhas 62 e 155), `docs/adr/0001-monolito-modular-e-fronteiras.md`

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
Hoje a API da agenda do painel devolve ao barbeiro os agendamentos de todos os colegas da unidade (nome e WhatsApp do cliente). `GET /api/schedule/requests` e `GET /api/schedule/today` não filtram por profissional (`backend/src/Domain/Schedule/Actions/ListBookingRequests.php:24-29`, `ShowTodayAgenda.php:21-25`, `Controllers/ScheduleController.php:16-25`); o filtro por barbeiro existe só no cliente e só para a dona (`frontend/src/Domain/Schedule/useAgendaTeam.ts:37,46-47`). A chave `see_unit_agenda` do profissional já existe e é editável (`frontend/src/Domain/Team/TeamView.vue:135-137`), mas nenhuma leitura de agenda a consulta. As decisões 0001 e 0002 já diziam que o barbeiro vê só os próprios atendimentos e que a dona configura o que ele vê. Falta cumprir isso na API, com teste.

Na escrita, o buraco é parecido: `PATCH /api/schedule/requests/{id}/accept|reject` não confere o dono do atendimento (`backend/src/Domain/Orchestrator/AnswerBookingRequest/Actions/AcceptBooking.php:21-27`, `RejectBooking.php:21-27`; rotas em `AnswerBookingRequest/Routes/api.php:8-11`), ao contrário de `CompleteAppointment` (`backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101`). Quem souber o id de um pedido de colega o aceita/recusa e recebe o `client_whatsapp`. Reabrir e reatribuir já são só da dona (`ReopenAppointment.php:36-38`, `ReassignAppointment.php:42-44`); cancelar no painel não existe (`CancelBookingRequest` só via rota do cliente final, `ClientAppointments/Routes/api.php:10,15`).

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
- **(P4, 2026-12-07) "Sim, incluir":** o barbeiro só aceita, recusa (e demais ações por id sobre um pedido/atendimento do painel) os pedidos que são DELE; a dona age sobre qualquer um da unidade. A chave `see_unit_agenda` é de leitura: o barbeiro com a chave VÊ a unidade, mas só AGE sobre os próprios. Pedido de colega: 403 `BOOKING_FORBIDDEN` no envelope de erro, sem dados do cliente e sem revelar o status do pedido; pedido de outra unidade/barbearia: 404, como hoje.

## 3. Referências
- **`barber-saas`:** nenhuma.
- **Plano do módulo:** `docs/planos/privacidade-agenda-barbeiro/` (`02-spec.md` aprovada, `03-tarefas.md` com T1 a T4).
- **Molde de código a seguir:** `backend/src/Domain/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:26-57` (dona vê tudo; barbeiro por permissão) e `backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101` (regra "dona qualquer um; barbeiro só o próprio").
- **Figma, telas e prints:** nenhum (sem mudança de tela).

## 4. Como aplicar
Passos em ordem de execução: P1 → P2 → P4 → P3 (P3 é o fechamento com smoke e vem por último; o número P4 vem da ordem em que o dono decidiu). Cada passo é uma entrega verificável, com o critério de aceite. Detalhe, arquivos permitidos e "não tocar" em `docs/planos/privacidade-agenda-barbeiro/03-tarefas.md`.

- [x] **P1 (T1) — Escopo de leitura no `Schedule`.** Criar `Schedule\Data\AgendaScopeData` (`wholeUnit()`, `ofStaff(int)`, `none()`), `BookingRequest::scopeVisibleTo`, e fazer `ListBookingRequests` e `ShowTodayAgenda` receberem o escopo (obrigatório) e filtrá-lo antes do teto de 200. O controller atual passa `wholeUnit()` só para fechar verde. Fixture `barberStaff` em `ScheduleFixtures`.
  - **Aceite:** `AgendaScopeTest` verde (`test_scope_of_one_staff_lists_only_that_staff`, `test_whole_unit_scope_lists_every_staff_of_the_current_unit_only`, `test_empty_scope_lists_nothing`, `test_the_filter_comes_before_the_200_cap`); `BookingRequestsTest` e `ArchitectureTest` verdes sem edição; `vendor/bin/pint --test` limpo.
- [x] **P2 (T2) — `Orchestrator/StaffAgenda` assume as duas rotas.** `ResolveAgendaScope` (dona → unidade toda; barbeiro → próprio, ou unidade toda com `see_unit_agenda`; sem staff ou staff de outra unidade → vazio), controller fino e rotas `GET schedule/requests` e `GET schedule/today` movidas de `Schedule/Routes/api.php`; remover `ScheduleController`.
  - **Aceite:** `StaffAgendaTest` (`Orchestrator/StaffAgenda`) verde nos casos de AC1, AC2, AC3, AC4, AC5, AC7, AC8, AC9 e 401 sem sessão; `php artisan route:list --path=schedule` mostra as duas rotas uma vez cada, no `StaffAgendaController`; `BookingRequestsTest`, `CommissionReportTest`, `CompleteAppointmentTest` e `ArchitectureTest` verdes sem edição.
- [x] **P4 (T4) — Aceitar/recusar só o que é do barbeiro.** Criar `Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking` (dona: qualquer da unidade; barbeiro: só `staff_id` igual ao dele; sem staff ou staff de outra unidade: `BookingForbiddenException`; pedido de outra unidade/barbearia: `BookingRequestNotFoundException`) e chamá-la como primeira instrução de `AcceptBooking` e `RejectBooking`, antes de mudar o status e de enviar e-mail. `complete`, `reopen` e `reassign` já conferem e não mudam; só ganham teste. A chave `see_unit_agenda` não abre a escrita.
  - **Aceite:** `BookingOwnershipTest` verde (`test_barber_accepts_and_rejects_own_requests`, `test_barber_cannot_accept_or_reject_a_colleagues_request`, `test_the_ownership_check_comes_before_the_status_check`, `test_the_see_unit_agenda_key_does_not_allow_acting_on_a_colleagues_request`, `test_owner_accepts_and_rejects_any_request_of_the_unit`, `test_barber_without_a_staff_record_in_the_unit_cannot_answer_requests`, `test_a_barber_never_answers_a_request_of_another_unit_or_tenant`, `test_barber_cannot_reopen_or_reassign`); `BookingRequestsTest`, `BookingEmailsTest`, `CompleteAppointmentTest` e `ArchitectureTest` verdes sem edição; `php artisan test` completo e `vendor/bin/pint --test` verdes.
- [x] **P3 (T3) — Chave e isolamento ponta a ponta, smoke final.** Testes de que a chave nunca abre outra unidade/barbearia e de que ligar/desligar a chave pela API de equipe muda a resposta seguinte; smoke no navegador com `barbeiro@cortefino.app` e `dona@cortefino.app`, incluindo aceitar/recusar (próprio ok, de colega 403, dona ok).
  - **Aceite:** `test_the_key_never_opens_another_unit_or_tenant` e `test_turning_the_key_on_and_off_changes_the_next_response` verdes; `php artisan test` completo verde; smoke registrado em `docs/planos/privacidade-agenda-barbeiro/06-gates-tarefa-3.md` (ou "fechada com ressalva" se a stack estiver fora).

## 5. Fora do escopo
- Push de cancelamento para todos os aparelhos da unidade com nome do cliente (`Notification/Actions/NotifyTenant.php:10-16`, `CancelClientAppointment.php:66-77`).
- Agregados do financeiro, exportações e lista de clientes do painel: não verificados como vazamento de agenda; ver `02-spec.md`, seção 3.
- Barbeiro com registro de equipe em duas unidades (empréstimo, decisão 0003): hoje cai em lista vazia (leitura) e 403 (escrita) por segurança.
- Nome do colega no cartão quando a chave está ligada, filtro por período, paginação além de 200, "ver só alguns colegas".
- Esconder "Aceitar/Recusar" nos cartões de colega na tela e tratamento do 403 na tela; refatorar `CompleteAppointment` para usar `AssertCanActOnBooking`.
- Qualquer mudança de tela, i18n, migration ou dependência nova.

## 6. Perguntas abertas
- Nenhuma.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### Execução 2 — 2026-12-07 (rotina 18:45) — P4 e P3
- **Feito:** P4 (`d3a9b65`, merge `9ab7933`): `Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking` (dona: qualquer pedido da unidade; barbeiro: só `staff_id` dele na unidade atual; senão 403 `BOOKING_FORBIDDEN`; outra unidade/barbearia: 404), primeira instrução de `AcceptBooking` e `RejectBooking`, antes do status e do e-mail. P3 (`f5e7a6e`): dois testes ponta a ponta em `StaffAgendaTest` (a chave nunca abre outra unidade/barbearia; ligar/desligar pela API de equipe muda a resposta seguinte).
- **Provas:** `BookingOwnershipTest` (8 testes, AC14-AC21); `StaffAgendaTest:249-301` (AC6, AC10); suíte 412 testes, 0 falhas; `ArchitectureTest` e `QueryBudgetTest` verdes. Gates em `06-gates-tarefa-4.md` e `06-gates-tarefa-3.md`, revisões em `07-revisao-tarefa-4.md` (1 ciclo de correção do teste do AC21) e `07-revisao-tarefa-3.md`.
- **Performance (G7):** n.a.; 1 consulta extra por aceitar/recusar da dona, 2 do barbeiro.
- **Falta:** só o smoke G8 no navegador, com o dono (roteiro em `docs/planos/privacidade-agenda-barbeiro/00-status.md`). Na tela, o 403 ao aceitar pedido de colega ainda não tem tratamento (fora do MVP).

### Execução 1 — 2026-12-07 (rotina 13:45) — P1 e P2
- **Feito:** P1 (`ad23053`, merge `7e6ccba`): `AgendaScopeData` (construtor privado; `wholeUnit()`, `ofStaff()`, `none()`), `BookingRequest::scopeVisibleTo`, escopo obrigatório em `ListBookingRequests` e `ShowTodayAgenda`, filtro antes do teto de 200. P2 (`c57daa9`): `Orchestrator/StaffAgenda` (`ResolveAgendaScope`, `PresentBookingRequests`, `PresentTodayAgenda`, `StaffAgendaController`) assume `GET schedule/requests` e `GET schedule/today`; `ScheduleController` e `Schedule/Routes/api.php` removidos.
- **Provas:** `AgendaScopeTest` (5 testes) e `Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php` (10 testes, AC1-AC5, AC7-AC9, AC12); suíte 385 passed; `ArchitectureTest` e `QueryBudgetTest` verdes. Gates em `docs/planos/privacidade-agenda-barbeiro/06-gates-tarefa-1.md` e `06-gates-tarefa-2.md`.
- **Performance (G7):** consultas constantes; dona 3, barbeiro 7 (2 da P2 + 2 pré-existentes do middleware `RedactMoneyForStaff.php:57`), `08-performance-tarefa-2.md`.
- **Falta:** P4 (T4) e P3 (T3, com o smoke no navegador para o dono).
