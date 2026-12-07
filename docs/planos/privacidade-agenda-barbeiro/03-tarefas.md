# privacidade-agenda-barbeiro — tarefas
Spec: `docs/planos/privacidade-agenda-barbeiro/02-spec.md` (aprovada, 2026-12-05; P4 acrescentada em 2026-12-07). Decisão: 0004. Executor: linkcut-implementador.
Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Padrão: Action + Data do Spatie, controller fino, PHPUnit AAA, código em inglês.
Ordem: T1 → T2 → T4 → T3 (T3 é o fechamento: prova ponta a ponta e smoke final, depois de T4). Cada tarefa termina e para ("pare ao terminar"); não adiantar a seguinte. O número T4 vem da ordem de criação, não da ordem de execução.

Comandos (Docker: prefixar com `docker compose exec backend`; sem Docker, dentro de `backend/`):
- estilo: `vendor/bin/pint --test`
- testes: `php artisan test` (alvo: `php artisan test --filter=<Classe>`)
- front (só conferência, sem mudança): `make typecheck`, `make test-web`

---

## T1 — Escopo de leitura no `Schedule` · ✅ (07/12, `ad23053`) · 0,5 dia
**ACs literais que entrega**
- AC11: Dado as ações do `Schedule` com um escopo "só profissional X", "unidade toda" ou "nenhum", quando listam, então devolvem respectivamente só X, toda a unidade atual, ou vazio; e o teto de 200 e a ordem cronológica se mantêm depois do filtro.
- AC12 (parte): o corpo de `GET /api/schedule/requests` e `GET /api/schedule/today` continua o mesmo para a dona; `BookingRequestsTest` existente passa sem alteração.

**O que fazer**
1. `Schedule\Data\AgendaScopeData` (Spatie Data) com `bool $whole_unit`, `?int $staff_id` e construtores estáticos `wholeUnit()`, `ofStaff(int $staffId)`, `none()`.
2. `BookingRequest::scopeVisibleTo(Builder, AgendaScopeData)`: `whole_unit` sem filtro; `staff_id` com `where('staff_id', …)`; `none` com `whereRaw('1 = 0')`.
3. `ListBookingRequests::handle(BookingRequestQueryData $data, AgendaScopeData $scope)` e `ShowTodayAgenda::handle(AgendaScopeData $scope)` aplicam o escopo antes de `limit`/`get` (`ListBookingRequests.php:24-29`, `ShowTodayAgenda.php:21-25`). Parâmetro obrigatório (sem padrão), para não existir chamada que "esquece" o escopo.
4. `ScheduleController` passa `AgendaScopeData::wholeUnit()` nas duas chamadas, só para esta tarefa fechar verde; T2 troca isso.
5. Fixture `barberStaff(User $owner, bool $seeUnitAgenda = false): array` em `ScheduleFixtures` (retorna o `User` barbeiro e o `staff_id`; cria `Staff` + `StaffPermission` na unidade da dona, molde `TeamStaffTest.php:219-243`).

**Arquivos que pode tocar**
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Data/AgendaScopeData.php` (novo)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Models/BookingRequest.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Actions/ListBookingRequests.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Actions/ShowTodayAgenda.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Controllers/ScheduleController.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Tests/Concerns/ScheduleFixtures.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Tests/Feature/AgendaScopeTest.php` (novo)

**Não tocar**
- `backend/tests/Feature/ArchitectureTest.php` (nunca desligar); migrations; `Domain/Team/**`; `Domain/Orchestrator/**`; `frontend/**`; `Schedule/Data/BookingRequestQueryData.php` (não ganha campo: o escopo não vem do cliente HTTP); `backend/routes/api.php`; qualquer `.env*`.
- `Schedule` não pode ganhar `use Domain\Team\...` nem `use Domain\Orchestrator\...`.

**Testes exigidos** (`AgendaScopeTest`, PHPUnit, AAA, chamando as ações dentro de `CurrentTenant::run`, `freezeMondayMorning()`)
- `test_scope_of_one_staff_lists_only_that_staff`: dois profissionais com pendentes/confirmados; `ofStaff(A)` devolve só A em `ListBookingRequests` e em `ShowTodayAgenda`.
- `test_whole_unit_scope_lists_every_staff_of_the_current_unit_only`: `wholeUnit()` devolve todos da unidade e nenhum de outra barbearia (`barbershop('navalha')`).
- `test_empty_scope_lists_nothing`: `none()` devolve vazio nas duas ações com agendamentos existentes.
- `test_the_filter_comes_before_the_200_cap`: 201 do profissional A e 1 do B; `ofStaff(B)` devolve o do B (prova que o filtro vem antes do `limit`).
- Existentes que devem continuar verdes sem edição: todo `BookingRequestsTest`.

**Gates:** G1, G2, G5, G6 (isolamento entre tenants coberto no 2º teste), G9, G10. G3 n.a. (sem alteração de front). G4 n.a. (sem dependência nova). G7 n.a. (sem endpoint novo nem rota pública; só um `where` na mesma consulta). G8 n.a. (sem tela).

**Pronto quando**
- `vendor/bin/pint --test` limpo; `php artisan test --filter=AgendaScopeTest` e `php artisan test --filter=BookingRequestsTest` verdes; `php artisan test --filter=ArchitectureTest` verde; `php artisan test` completo verde.
- `git diff --stat` só com os arquivos acima.

---

## T2 — `Orchestrator/StaffAgenda`: escopo por usuário nas duas rotas · ✅ (07/12, `c57daa9`) · 1 dia
**ACs literais que entrega**
- AC1: Dado um barbeiro sem `see_unit_agenda` e um pendente do dono e um pendente dele, quando chama `GET /api/schedule/requests?status=pending`, então recebe só o dele.
- AC2: Dado o mesmo barbeiro e confirmados de dois profissionais, quando chama `GET /api/schedule/requests?status=confirmed`, então recebe só os dele.
- AC3: Dado o mesmo barbeiro e atendimentos de hoje de dois profissionais (confirmado, concluído e cancelado), quando chama `GET /api/schedule/today`, então recebe só os dele.
- AC4: Dado um barbeiro com `see_unit_agenda = true`, quando chama `GET /api/schedule/requests` (pending e confirmed), então recebe os da unidade de todos os profissionais, na ordem cronológica.
- AC5: Dado um barbeiro com `see_unit_agenda = true`, quando chama `GET /api/schedule/today`, então recebe os de hoje de todos os profissionais da unidade.
- AC7: Dado a dona, quando chama as duas rotas (pending, confirmed, today), então recebe os agendamentos de todos os profissionais da unidade.
- AC8: Dado um usuário barbeiro sem registro de equipe na unidade atual (sem `staff`, ou `staff` de outra unidade), quando chama as duas rotas, então recebe `[]` com 200, mesmo com agendamentos na unidade.
- AC9: Dado um barbeiro sem a chave, quando chama as rotas com `?staff_id=<colega>` (ou `?see_unit_agenda=1`), então o parâmetro é ignorado e recebe só os dele.
- AC12: Dado sem sessão, quando chama as duas rotas, então 401; e o corpo é o mesmo de antes.
- AC13: Dado o código novo, quando o `ArchitectureTest` roda, então passa.

**O que fazer**
1. `Orchestrator\StaffAgenda\Actions\ResolveAgendaScope::handle(): AgendaScopeData`: `Auth::user()`; sem usuário → `none()`; `UserRole::Owner` → `wholeUnit()`; barbeiro: `FindStaffByUser`; `null` ou `tenant_id` diferente de `CurrentTenant::id()` → `none()`; `permissions->see_unit_agenda` (de `StaffData.permissions`) → `wholeUnit()`; senão `ofStaff($staff->id)`. Molde: `Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:26-57`.
2. Action(s) que resolvem o escopo e chamam `ListBookingRequests` e `ShowTodayAgenda`; `StaffAgendaController` fino (`return $action->handle(...)`), com `requests(BookingRequestQueryData $data, ...)` e `today(...)`, retornando `DataCollection<int, BookingRequestData>`.
3. `Orchestrator/StaffAgenda/Routes/api.php` com as mesmas duas rotas (`auth:api` + `tenant`, prefixo `schedule`, mesmos paths), registrado em `backend/routes/api.php`; remover as duas rotas de `Schedule/Routes/api.php` e o `ScheduleController` (sem uso). Conferir `php artisan route:list --path=schedule` sem duplicata nem perda.
4. Testes HTTP.

**Arquivos que pode tocar**
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Actions/ResolveAgendaScope.php` (novo)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Actions/` (action(s) de apresentação, novas)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Controllers/StaffAgendaController.php` (novo)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Routes/api.php` (novo)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php` (novo)
- `/home/douglas/Documentos/Projeto/linkcut/backend/routes/api.php` (só os `require`)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Routes/api.php` (esvaziar/remover)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Controllers/ScheduleController.php` (remover)

**Não tocar**
- `ArchitectureTest.php`; `Domain/Team/**` (inclui `FindStaffByUser`, `FindStaffPermissionsForUser`); `Orchestrator/AnswerBookingRequest/**` e `Orchestrator/CompleteAppointment/**` (rotas `schedule/requests/{id}/...`; a checagem de dono do aceitar/recusar é da T4, não desta); `Notification/**`; `Finance/**`; `backend/app/Http/Middleware/RedactMoneyForStaff.php`; `frontend/**`; migrations; `.env*`.
- `Schedule` continua sem importar `Team`/`Orchestrator`.

**Testes exigidos** (`StaffAgendaTest`, PHPUnit, AAA, `RefreshDatabase`, `ScheduleFixtures`, `Passport::actingAs`)
- `test_barber_without_the_key_gets_only_own_pending_requests` (AC1)
- `test_barber_without_the_key_gets_only_own_confirmed_requests` (AC2)
- `test_barber_without_the_key_gets_only_own_today_agenda` (AC3; inclui confirmado, concluído e cancelado de hoje)
- `test_barber_with_the_key_gets_the_whole_unit_requests` (AC4)
- `test_barber_with_the_key_gets_the_whole_unit_today_agenda` (AC5)
- `test_owner_gets_every_professional_of_the_unit` (AC7)
- `test_barber_without_a_staff_record_in_the_unit_gets_an_empty_list` (AC8; dois casos: sem `staff` e com `staff` de outra unidade)
- `test_the_client_cannot_widen_the_scope_by_query_string` (AC9)
- Sem sessão → 401 em `/api/schedule/requests` e `/api/schedule/today` (AC12; o de `/today` já existe em `BookingRequestsTest`; acrescentar o de `/requests` em `StaffAgendaTest`: `test_requests_require_a_session`)
- Existentes verdes sem edição: `BookingRequestsTest`, `ArchitectureTest` (AC13), `CommissionReportTest` e `CompleteAppointmentTest` (usam `/api/schedule/requests/{id}/complete`, que não muda).
- Atenção: já existe `Domain\Orchestrator\PublicBooking\Tests\Feature\StaffAgendaTest` (`PublicBooking/Tests/Feature/StaffAgendaTest.php:23`); namespaces distintos, mas `--filter=StaffAgendaTest` roda as duas classes. Para isolar, use o caminho do arquivo: `php artisan test src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php`.

**Gates:** G1, G2, G5, G6, G7, G9, G10. G3 n.a. (front intocado; rode `make typecheck`/`make test-web` só como sanidade, sem exigir). G4 n.a. (sem dependência nova). G7: sem endpoint novo de lista e sem rota pública; o barbeiro paga 1-2 consultas constantes extras (busca da equipe com `permissions`); registrar a justificativa no relatório, sem entrada nova no `QueryBudgetTest`. G8 n.a. (sem tela; smoke fica na T3).

**Pronto quando**
- `vendor/bin/pint --test`, `php artisan test --filter=StaffAgendaTest`, `--filter=BookingRequestsTest`, `--filter=ArchitectureTest`, `php artisan test` completo: verdes.
- `php artisan route:list --path=schedule` mostra `GET schedule/requests` e `GET schedule/today` uma vez cada, apontando para `StaffAgendaController`.

---

## T4 — Aceitar/recusar só o que é do barbeiro (P4, decisão do dono 2026-12-07) · ✅ (07/12, `d3a9b65`) · 0,5 dia · depende de T1 (fixture `barberStaff`) e T2 (pasta `Orchestrator/StaffAgenda`)
Cabe em 1 dia: uma Action de ~20 linhas, duas linhas de chamada em `AcceptBooking`/`RejectBooking` e um arquivo de testes. Se o implementador passar de 1 dia, parar após as ações e abrir a T4b só com os testes de `reopen`/`reassign`.

**ACs literais que entrega**
- AC14: Dado um barbeiro e um pedido pendente dele, quando chama `PATCH /api/schedule/requests/{id}/accept` (e, noutro pedido dele, `.../reject`), então 200 com `status` `confirmed` (`rejected`), e o e-mail ao cliente segue como hoje.
- AC15: Dado um barbeiro e um pedido pendente de um colega da mesma unidade, quando chama `accept` ou `reject`, então 403 com `code = BOOKING_FORBIDDEN`; o corpo é só o envelope de erro (nenhum `client_name`, `client_whatsapp` nem outro campo de `BookingRequestData`); o pedido continua `pending` no banco; nenhum e-mail sai.
- AC16: Dado um pedido já confirmado de um colega, quando o barbeiro chama `accept`, então 403 `BOOKING_FORBIDDEN` (e não 409 `INVALID_STATUS_TRANSITION`).
- AC17: Dado um barbeiro com `see_unit_agenda = true` e um pedido pendente de colega (que ele VÊ em `GET /api/schedule/requests`), quando chama `accept` ou `reject`, então 403 `BOOKING_FORBIDDEN` e o pedido continua `pending`.
- AC18: Dado a dona, quando chama `accept` e `reject` sobre pedidos pendentes de profissionais diferentes da unidade, então 200 nos dois.
- AC19: Dado um barbeiro sem registro de equipe na unidade atual (sem `staff`, ou `staff` de outra unidade), quando chama `accept`/`reject` sobre um pedido da unidade, então 403 `BOOKING_FORBIDDEN` e o pedido não muda.
- AC20: Dado um barbeiro de uma barbearia e um pedido de outra barbearia (ou de outra unidade), quando chama `accept`/`reject`, então 404 `BOOKING_REQUEST_NOT_FOUND`, sem dados do pedido.
- AC21: Dado um barbeiro, quando chama `reopen` ou `reassign` sobre qualquer pedido, então 403 `OWNER_REQUIRED` e nada muda; e quando chama `complete` sobre pedido de colega, então 403 `BOOKING_FORBIDDEN` (comportamento já existente, travado por teste).
- AC22: os testes existentes de aceitar/recusar da dona (`BookingRequestsTest › test_accepts_and_rejects_only_pending_requests`, 409 `INVALID_STATUS_TRANSITION` incluído) e `BookingEmailsTest` continuam verdes sem edição.

**Evidência do estado atual (cobertura das ações por id)**
- Aceitar/recusar não conferem o dono: `Orchestrator/AnswerBookingRequest/Actions/AcceptBooking.php:21-27`, `RejectBooking.php:21-27`; rotas `AnswerBookingRequest/Routes/api.php:8-11`.
- Já conferem (não alterar): concluir `CompleteAppointment.php:43,87-101`; reabrir só dona `ReopenAppointment.php:36-38`; reatribuir só dona `ReassignAppointment.php:42-44`. Cancelar do painel não existe (`CancelBookingRequest` só via `CancelClientAppointment`, rota `auth:client`: `ClientAppointments/Routes/api.php:10,15`).

**O que fazer**
1. `Orchestrator\StaffAgenda\Actions\AssertCanActOnBooking::handle(BookingRequestIdData $id): void`: `BookingRequest::query()->find($id->id) ?? throw new BookingRequestNotFoundException`; sem `Auth::user()` → `BookingForbiddenException`; `UserRole::Owner` → retorna; senão `FindStaffByUser->handle($user->id)`; `null`, `tenant_id` diferente de `CurrentTenant::id()` ou `id` diferente de `(int) $booking->staff_id` → `BookingForbiddenException`. Molde: `CompleteAppointment.php:87-101`.
2. `AcceptBooking::handle` e `RejectBooking::handle` chamam `AssertCanActOnBooking` como primeira instrução (antes de mudar status e de enviar e-mail); injeção no construtor.
3. `BookingOwnershipTest` com os testes abaixo (dois barbeiros via `barberStaff` duas vezes; um deles com a chave ligada).
4. Não mudar rotas, controller, `Schedule/**` nem `CompleteAppointment`. Se a suíte completa revelar teste existente que aceita/recusa como barbeiro de outro profissional, parar e relatar (não editar o teste).

**Arquivos que pode tocar**
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php` (novo)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/AnswerBookingRequest/Actions/AcceptBooking.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/AnswerBookingRequest/Actions/RejectBooking.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php` (novo)
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Tests/Concerns/ScheduleFixtures.php` (só helper de teste, se faltar)

**Não tocar**
- `ArchitectureTest.php` (nunca desligar); `Domain/Schedule/**` de produção (inclui `ChangeBookingStatus`, `BookingForbiddenException`); `Domain/Team/**`; `Orchestrator/CompleteAppointment/**` (já correto; refatorar para a nova Action é Fora do MVP); `AnswerBookingRequest/Routes` e `Controllers`; `Orchestrator/StaffAgenda/Actions/ResolveAgendaScope.php` e controller/rotas da T2; `frontend/**`; migrations; `.env*`.

**Testes exigidos** (`BookingOwnershipTest`, PHPUnit, AAA, `RefreshDatabase`, `ScheduleFixtures`, `Passport::actingAs`; reaplicar `actingAsOwner` ao trocar de usuário no mesmo teste, `ScheduleFixtures.php:66-70`)
- `test_barber_accepts_and_rejects_own_requests` (AC14)
- `test_barber_cannot_accept_or_reject_a_colleagues_request` (AC15; afirma 403, `code`, ausência de `client_whatsapp`/`client_name` no JSON, status `pending` no banco, nenhum e-mail enviado pelo mesmo recurso que `BookingEmailsTest` usa: conferir o recurso lá antes de escrever)
- `test_the_ownership_check_comes_before_the_status_check` (AC16)
- `test_the_see_unit_agenda_key_does_not_allow_acting_on_a_colleagues_request` (AC17; inclui GET da lista mostrando o pedido do colega e depois o 403)
- `test_owner_accepts_and_rejects_any_request_of_the_unit` (AC18)
- `test_barber_without_a_staff_record_in_the_unit_cannot_answer_requests` (AC19; dois casos: sem `staff` e com `staff` de outra unidade)
- `test_a_barber_never_answers_a_request_of_another_unit_or_tenant` (AC20; outra barbearia via `barbershop('navalha')` e outra unidade da mesma organização, molde `TeamStaffTest.php` ~158-216)
- `test_barber_cannot_reopen_or_reassign` (AC21, 403 `OWNER_REQUIRED`; pedido de colega confirmado/concluído conforme exigido por cada ação)
- Existentes verdes sem edição (AC22): `BookingRequestsTest`, `BookingEmailsTest`, `CompleteAppointmentTest`, `CommissionOnCompleteTest`, `PublicBooking/.../StaffAgendaTest` (cobre `complete` de colega, `:106-121`), `ArchitectureTest`.

**Gates:** G1, G2, G5, G6 (isolamento entre tenants/unidades no AC20), G9, G10. G3 n.a. (front intocado; `make typecheck`/`make test-web` só como sanidade). G4 n.a. (sem dependência nova). G7 n.a. (sem endpoint novo; 1 consulta constante extra por ação do barbeiro, 0 para a dona além do `find`; registrar no relatório). G8 n.a. (sem tela; o smoke fica na T3).

**Pronto quando**
- `vendor/bin/pint --test` limpo; `php artisan test src/Domain/Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php` verde; `php artisan test --filter=BookingRequestsTest`, `--filter=BookingEmailsTest`, `--filter=CompleteAppointmentTest`, `--filter=ArchitectureTest` verdes; `php artisan test` completo verde.
- `git diff --stat` só com os arquivos acima.

---

## T3 — Chave `see_unit_agenda` ponta a ponta, isolamento e smoke final · ✅ (07/12, `f5e7a6e`) · 0,5 dia · executa por último (depois de T1, T2 e T4)
**ACs literais que entrega**
- AC6: Dado um barbeiro com `see_unit_agenda = true` e agendamentos de outra unidade da mesma organização e de outra barbearia, quando chama as duas rotas, então nenhum deles aparece.
- AC10: Dado um barbeiro, quando a dona liga e depois desliga a chave por `PATCH /api/team/staff/{id}/permissions`, então a resposta seguinte do barbeiro passa a incluir e depois a excluir os colegas.

**O que fazer**
1. Dois testes em `StaffAgendaTest` (AC6 e AC10). Para AC6: criar uma segunda unidade da mesma organização (molde de `TeamStaffTest.php` linhas ~158-216, `barberOnUnit`/`Tenant::factory`) e uma segunda barbearia (`barbershop('navalha')`), com agendamentos nas duas.
2. Para AC10: a dona chama `PATCH /api/team/staff/{id}/permissions` (rota em `Orchestrator/StaffInvite/Routes/api.php:13`) com `see_prices`, `see_own_commission` e `see_unit_agenda`; em seguida `Passport::actingAs($barber)` e a lista. Reaplicar `actingAsOwner` (que faz `forgetGuards`, `ScheduleFixtures.php:66-70`) ao alternar de usuário no mesmo teste.
3. Smoke no navegador (G8, feito pelo orquestrador, não pelo implementador; cobre T1, T2 e T4): `barbeiro@cortefino.app` vê só o dele e consegue aceitar/recusar um pedido dele; `dona@cortefino.app` liga "Ver a agenda da unidade" em `/painel` Equipe e o barbeiro, ao recarregar, vê os da unidade, mas aceitar/recusar um pedido de colega devolve 403 (anotar o que a tela mostra, já que o tratamento do 403 na tela é Fora do MVP); a dona aceita/recusa qualquer pedido da unidade; desliga a chave e a lista volta a só os dele. Anotar o que viu.
4. Se o payload de `PATCH team/staff/{id}/permissions` exigir campos não previstos, ajustar só o teste.

**Arquivos que pode tocar**
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php`
- `/home/douglas/Documentos/Projeto/linkcut/backend/src/Domain/Schedule/Tests/Concerns/ScheduleFixtures.php` (só helper de teste, se faltar para a 2ª unidade)

**Não tocar**
- Todo código de produção (se um teste da T3 falhar por bug da T2 ou T4, pare e abra tarefa de correção; não corrija aqui); `ArchitectureTest.php`; `frontend/**`; `Domain/Team/**`; migrations; `.env*`.

**Testes exigidos** (`StaffAgendaTest`)
- `test_the_key_never_opens_another_unit_or_tenant` (AC6)
- `test_turning_the_key_on_and_off_changes_the_next_response` (AC10)
- Regressão: `php artisan test` completo (inclui `BookingOwnershipTest` da T4).

**Gates:** G1, G2, G5, G6, G8, G9, G10. G3 n.a. (sem alteração de front). G4 n.a. G7 n.a. (sem endpoint novo). G8: sem a stack (`make up`), a tarefa fecha "com ressalva" e o `00-status.md` registra o comando que falta.

**Pronto quando**
- `php artisan test --filter=StaffAgendaTest` verde; `php artisan test` completo e `vendor/bin/pint --test` verdes.
- Orquestrador registra o smoke em `06-gates-tarefa-3.md`; ao fechar T1-T4, atualiza `docs/proximos-passos.md` e a seção 7 da decisão 0004 (Fase 6).
