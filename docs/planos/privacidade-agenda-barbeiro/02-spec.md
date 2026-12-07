# Privacidade da agenda do barbeiro — spec
Status: aprovada   Data: 2026-12-05

Decisão do dono (P2, 2026-12-05): o barbeiro (`role = barber`) vê só os próprios atendimentos; a dona libera a agenda da unidade ligando a chave `see_unit_agenda` do profissional (já existe, padrão `false`); a dona (`role = owner`) continua vendo tudo.

## 1. Problema e público
- **Problema:** hoje o barbeiro recebe da API os agendamentos de todos os colegas da unidade, com nome e WhatsApp do cliente. Evidência:
  - rotas sem filtro por profissional: `backend/src/Domain/Schedule/Routes/api.php:8-10` (`auth:api` + `tenant`, nenhuma checagem de papel);
  - `ListBookingRequests::handle` filtra só `status` e `date` (`backend/src/Domain/Schedule/Actions/ListBookingRequests.php:24-29`); `ShowTodayAgenda::handle` filtra só `date` e `status` (`backend/src/Domain/Schedule/Actions/ShowTodayAgenda.php:21-25`);
  - o controller não olha o usuário (`backend/src/Domain/Schedule/Controllers/ScheduleController.php:16-25`);
  - o front chama as rotas sem profissional (`frontend/src/Domain/Schedule/booking.api.ts:107,113,119`); o filtro por barbeiro existe só no cliente e só para a dona (`frontend/src/Domain/Schedule/useAgendaTeam.ts:37,46-47`);
  - `see_unit_agenda` é gravado e lido só pelo cadastro: `Team/Models/StaffPermission.php:17,25`, `Team/Actions/FindStaffPermissionsForUser.php:26`, `Team/Actions/UpdateStaffPermissions.php:29`; nenhuma leitura de agenda o consulta (grep `see_unit_agenda` em `backend/src` não mostra uso fora de Team, de seeds/backfills e de testes);
  - nenhum teste prova o filtro: `backend/src/Domain/Schedule/Tests/Feature/BookingRequestsTest.php:88` só isola tenants.
- **Contradiz o que já foi decidido:** `docs/decisoes/0002-filiais-e-equipe-telas.md:62` ("o barbeiro só vê os próprios atendimentos") e `0001-filiais-e-equipe.md:37,130` (o que o barbeiro vê é configurável pela dona; chave `see_unit_agenda`, padrão `false`).
- **Público:** barbeiro de barbearia com equipe (cliente exposto sem saber: LGPD) e a dona, que controla a visibilidade.

## 2. Concorrência (resumo de 01-concorrencia.md)
Não se aplica (correção interna).

## 3. Escopo
MVP:
1. `GET /api/schedule/requests?status=…` e `GET /api/schedule/today` passam a respeitar o papel e a chave:
   - dona: toda a unidade;
   - barbeiro sem `see_unit_agenda`: só os atendimentos com `staff_id` igual ao dele;
   - barbeiro com `see_unit_agenda`: todos os da unidade (nunca de outra unidade/tenant);
   - barbeiro sem registro de equipe na unidade atual: lista vazia (falha fechada).
2. A decisão do escopo vive em `Orchestrator/StaffAgenda` (fronteira: `Schedule` não importa `Team`; `backend/tests/Feature/ArchitectureTest.php:22-37`). As ações do `Schedule` recebem o escopo pronto e só filtram.
3. O escopo nunca vem do cliente HTTP (query string `staff_id` é ignorada).
4. Testes que provam cada regra, incluindo isolamento entre unidades.
5. Sem mudança de tela, de formato de resposta ou de rota (o front já filtra no cliente para a dona; o barbeiro passa a receber a lista já reduzida).

Fora do MVP (riscos conhecidos, cada um vira módulo/tarefa própria se o dono quiser):
- **Aceitar/recusar por id sem checar o dono do atendimento:** `Orchestrator/AnswerBookingRequest/Actions/AcceptBooking.php:21-26` não confere `staff_id` (compare `CompleteAppointment.php:87-101`, que confere) e a rota é `Orchestrator/AnswerBookingRequest/Routes/api.php:8-10`. O barbeiro que souber o id de um pedido de colega aceita/recusa e recebe `BookingRequestData` completo (com `client_whatsapp`). Escrita, não leitura de agenda: fora deste módulo. Reabrir e passar para outro barbeiro (`CompleteAppointment/Routes/api.php:9-11`): checagem de dono não verificada.
- **Push para todos os aparelhos da unidade:** `Notification/Actions/NotifyTenant.php:10-16` ("every device of the barbershop") é usado em `Orchestrator/ClientAppointments/Actions/CancelClientAppointment.php:66-77` com nome do cliente, serviço, data e hora. O destinatário de `NotifyUsers` em `PublicBooking/Actions/RequestBooking.php:13,66`: não verificado.
- **Financeiro:** `Finance/Routes/api.php:11-12` (`history`, `month-to-date`) são agregados e passam pelo `RedactMoneyForStaff` (`backend/app/Http/Middleware/RedactMoneyForStaff.php:45-62`); `Finance` não lê `BookingRequest` (grep sem resultado em `backend/src/Domain/Finance`). Se os agregados expõem cliente ou por-profissional: não verificado.
- **Exportações:** `Schedule/Actions/ListAllBookings.php:11-18` (todos os agendamentos) é usado por `ExportBarbershopData`; o commit `d5728ad` diz que a exportação é só da dona; não reverifiquei a rota neste módulo.
- **Lista de clientes do painel:** não encontrei rota de clientes do painel nas rotas lidas (Schedule, Finance, Notification, HistoryReport, CommissionReport, AnswerBookingRequest, CompleteAppointment). `Orchestrator/Barbershop/Actions/ListBarbershopContacts.php` é usado por e-mails/lembretes (`ClientEmails`, `ClientAppointments`). Varredura de todas as rotas: não verificado.
- **Barbeiro com chave ligada vê colegas sem o nome do colega no cartão:** o nome vem do `useTeamStore` da dona (`0002...:62`); ajuste de tela fica para a agenda em grade (D5 = B em `docs/planos/agenda-em-grade/02-spec.md`).
- **Barbeiro com registro de equipe em duas unidades** (empréstimo, decisão 0003): `FindStaffByUser` usa `withoutTenantScope()->first()` (`Team/Actions/FindStaffByUser.php:15-18`), então pode devolver o registro de outra unidade. Neste módulo o resolvedor compara `StaffData.tenant_id` (`Team/Data/StaffData.php:13`) com o tenant atual e, se divergir, devolve lista vazia. Ajustar quando a 0003 for executada.
- Granularidade por profissional ("ver só alguns colegas"), filtro por período, paginação além do teto de 200 (`ListBookingRequests.php:17`).

## 4. Critérios de aceite
Testes novos em `backend/src/Domain/Schedule/Tests/Feature/AgendaScopeTest.php` (T1, ações com escopo) e `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php` (T2 e T3, HTTP). PHPUnit, AAA.

- AC1: Dado um barbeiro sem `see_unit_agenda` e um pendente do dono e um pendente dele, quando chama `GET /api/schedule/requests?status=pending`, então recebe só o dele (nenhum `staff_id` de outro). Teste: `StaffAgendaTest › test_barber_without_the_key_gets_only_own_pending_requests`.
- AC2: Dado o mesmo barbeiro e confirmados de dois profissionais, quando chama `GET /api/schedule/requests?status=confirmed`, então recebe só os dele. Teste: `StaffAgendaTest › test_barber_without_the_key_gets_only_own_confirmed_requests`.
- AC3: Dado o mesmo barbeiro e atendimentos de hoje de dois profissionais (confirmado, concluído e cancelado), quando chama `GET /api/schedule/today`, então recebe só os dele. Teste: `StaffAgendaTest › test_barber_without_the_key_gets_only_own_today_agenda`.
- AC4: Dado um barbeiro com `see_unit_agenda = true`, quando chama `GET /api/schedule/requests` (pending e confirmed), então recebe os da unidade de todos os profissionais, na ordem cronológica. Teste: `StaffAgendaTest › test_barber_with_the_key_gets_the_whole_unit_requests`.
- AC5: Dado um barbeiro com `see_unit_agenda = true`, quando chama `GET /api/schedule/today`, então recebe os de hoje de todos os profissionais da unidade. Teste: `StaffAgendaTest › test_barber_with_the_key_gets_the_whole_unit_today_agenda`.
- AC6: Dado um barbeiro com `see_unit_agenda = true` e agendamentos de outra unidade da mesma organização e de outra barbearia, quando chama as duas rotas, então nenhum deles aparece. Teste: `StaffAgendaTest › test_the_key_never_opens_another_unit_or_tenant`.
- AC7: Dado a dona, quando chama as duas rotas (pending, confirmed, today), então recebe os agendamentos de todos os profissionais da unidade. Teste: `StaffAgendaTest › test_owner_gets_every_professional_of_the_unit`.
- AC8: Dado um usuário barbeiro sem registro de equipe na unidade atual (sem `staff`, ou `staff` de outra unidade), quando chama as duas rotas, então recebe `[]` com 200, mesmo com agendamentos na unidade. Teste: `StaffAgendaTest › test_barber_without_a_staff_record_in_the_unit_gets_an_empty_list`.
- AC9: Dado um barbeiro sem a chave, quando chama as rotas com `?staff_id=<colega>` (ou `?see_unit_agenda=1`), então o parâmetro é ignorado e recebe só os dele. Teste: `StaffAgendaTest › test_the_client_cannot_widen_the_scope_by_query_string`.
- AC10: Dado um barbeiro, quando a dona liga e depois desliga a chave por `PATCH /api/team/staff/{id}/permissions`, então a resposta seguinte do barbeiro passa a incluir e depois a excluir os colegas. Teste: `StaffAgendaTest › test_turning_the_key_on_and_off_changes_the_next_response`.
- AC11: Dado as ações do `Schedule` com um escopo "só profissional X", "unidade toda" ou "nenhum", quando listam, então devolvem respectivamente só X, toda a unidade atual, ou vazio; e o teto de 200 e a ordem cronológica se mantêm depois do filtro. Testes: `AgendaScopeTest › test_scope_of_one_staff_lists_only_that_staff`, `test_whole_unit_scope_lists_every_staff_of_the_current_unit_only`, `test_empty_scope_lists_nothing`, `test_the_filter_comes_before_the_200_cap`.
- AC12: Dado sem sessão, quando chama as duas rotas, então 401 (como hoje); e o corpo (campos de `BookingRequestData`) é o mesmo de antes. Testes: `BookingRequestsTest › test_the_agenda_requires_a_session` (existente) e os existentes `test_lists_the_pending_requests_from_today_on_in_date_and_time_order` e `test_today_agenda_has_the_confirmed_and_concluded_appointments_of_today`, que continuam verdes sem alteração.
- AC13: Dado o código novo, quando o `ArchitectureTest` roda, então passa: `Domain\Schedule\*` não importa `Domain\Team\*` nem `Domain\Orchestrator\*`; `Orchestrator/StaffAgenda` usa `Team` e `Schedule`. Teste: `backend/tests/Feature/ArchitectureTest.php` (existente, sem alteração).

## 5. Backend (Laravel, padrão de base-linkcut.md)
- Domínio/pasta: `backend/src/Domain/Schedule/` (filtro) e `backend/src/Domain/Orchestrator/StaffAgenda/` (decisão do escopo, rotas, controller), no molde de `Orchestrator/CommissionReport` (`CommissionReport/Actions/PresentCommissionReport.php:34-57`, `Routes/api.php:8-10`).
- Actions:
  - `Schedule\Actions\ListBookingRequests::handle(BookingRequestQueryData $data, AgendaScopeData $scope)`: hoje só recebe `$data` (`ListBookingRequests.php:22`); aplica o escopo antes do `limit(200)`.
  - `Schedule\Actions\ShowTodayAgenda::handle(AgendaScopeData $scope)`: hoje sem argumento (`ShowTodayAgenda.php:19`).
  - `Orchestrator\StaffAgenda\Actions\ResolveAgendaScope::handle(): AgendaScopeData`: `Auth::user()` (padrão de `PresentCommissionReport.php:28-32`); `UserRole::Owner` → unidade toda; senão `FindStaffByUser` (`Team/Actions/FindStaffByUser.php:13`) e `FindStaffPermissionsForUser` (`Team/Actions/FindStaffPermissionsForUser.php:13`); sem staff, ou `StaffData.tenant_id` diferente de `CurrentTenant::id()` (`Tenant/Context/CurrentTenant.php:40`) → escopo vazio; `see_unit_agenda` → unidade toda; senão só `staff.id`. Sem usuário autenticado: escopo vazio.
  - `Orchestrator\StaffAgenda\Actions\ListStaffAgendaRequests` e `ShowStaffTodayAgenda` (ou um único `PresentStaffAgenda` com dois métodos, a critério do implementador, mantendo o controller fino): resolvem o escopo e chamam as ações do `Schedule`.
- Data (Spatie): `Schedule\Data\AgendaScopeData` com `bool $whole_unit` e `?int $staff_id`; construtores nomeados `wholeUnit()`, `ofStaff(int)`, `none()`. Não é preenchido por request (nenhum `Data::from($request)`): o escopo só nasce no resolvedor. `BookingRequestQueryData` (`Schedule/Data/BookingRequestQueryData.php:14-17`) não ganha campo.
- Models/migrations: nenhuma migration. `BookingRequest` ganha `scopeVisibleTo(Builder, AgendaScopeData)` ao lado de `scopeChronological` (`Schedule/Models/BookingRequest.php:50-53`): unidade toda sem filtro; `staff_id` com `where('staff_id', $id)`; vazio com `whereRaw('1 = 0')`. O `TenantScope` (`BelongsToTenant`, `BookingRequest.php:15`) continua isolando a unidade. Índice em `staff_id`: não verificado (conferir a migration de `booking_requests`; não é exigido pelo MVP).
- Rotas/API: as mesmas `GET /api/schedule/requests` e `GET /api/schedule/today`, `auth:api` + `tenant`, mesma resposta (`DataCollection<BookingRequestData>`). As duas rotas saem de `Schedule/Routes/api.php` e passam para `Orchestrator/StaffAgenda/Routes/api.php`, registrado em `backend/routes/api.php` (linhas 8-32 são os `require`). `ScheduleController` (`Schedule/Controllers/ScheduleController.php`) é removido por ficar sem uso; `Schedule/Routes/api.php` fica vazio e sai de `routes/api.php:16` (ou mantém a linha apontando para arquivo sem rotas: escolha do implementador, o que for mais simples sem quebrar `route:list`).
- Jobs/eventos/filas: nenhum.
- Testes: ver seção 4. Fixture nova em `Schedule/Tests/Concerns/ScheduleFixtures.php`: `barberStaff(User $owner, bool $seeUnitAgenda = false)` devolvendo o `User` e o `staff_id` (molde de `TeamStaffTest.php:219-243` e `CommissionReportTest.php:73-87`). O `bookingRequest(...)` já aceita `staff_id` (`ScheduleFixtures.php:87-93`).

## 6. Frontend (Vue)
- Sem mudança no MVP. O front consome a lista como está (`booking.api.ts:106-121`); a lista do barbeiro simplesmente vem menor.
- Telas/rotas: nenhuma nova. Chave já editável em `frontend/src/Domain/Team/TeamView.vue:135-137` (texto `team.perm.seeUnitAgenda`, `frontend/src/i18n/pt-BR.ts:1001`).
- Componentes do DS reutilizados / novos: nenhum / nenhum.
- Estados: o vazio do barbeiro sem agendamentos próprios já existe na agenda; texto adicional para "barbeiro sem registro de equipe": não verificado (fora do MVP).
- Testes: `make test-web` e `make typecheck` devem continuar verdes sem alteração (`DashboardTeam.test.ts:21` usa `see_unit_agenda: true` só como dado de teste).

## 7. Riscos e decisões
Riscos:
- Rota movida de controller: um teste ou doc que cite `ScheduleController` quebra. Referências a `ScheduleController`/`ListBookingRequests`/`ShowTodayAgenda` em `docs/` são só texto (`docs/planos/agenda-em-grade/02-spec.md:38,100-101`); em código só `Schedule/` as usa.
- Duas consultas extras por requisição do barbeiro (`FindStaffByUser` com `with('permissions')` e `FindStaffPermissionsForUser` repetem a mesma busca): constante, sem N+1; o implementador pode ler `StaffData.permissions` (`Team/Data/StaffData.php:19`) e evitar a segunda consulta.
- Fora do MVP acima (aceitar/recusar por id, push de cancelamento para todos os aparelhos, duplo registro de equipe) continuam abertos até o dono priorizar.
Decisões pendentes: nenhuma. (Dono decidiu P2 em 2026-12-05.)

## 8. Tarefas sugeridas
T1 escopo no `Schedule` · T2 `Orchestrator/StaffAgenda` + rotas + testes HTTP · T3 prova da chave ponta a ponta, isolamento e smoke. Detalhe em `03-tarefas.md` (cada uma com "pare ao terminar").
