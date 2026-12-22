# Revisão independente — 0007 T4 (`POST schedule/requests/{id}/cancel`, cancelar pela equipe)

Data: 22/12. Revisor: G5/G6/G10, sem participação na implementação. Base: `03-tarefas.md:199-223` (T4), cabeçalho `03-tarefas.md:9`, `CLAUDE.md`, `.cursor/rules/`.
Escopo lido: `git diff` (working tree, não commitado) de `backend/routes/api.php` e `B/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php`, mais os 4 arquivos novos de `B/Orchestrator/CancelAppointment/`.
Testes não executados pelo revisor (Bash restrito a `git diff/log/show`, `ls`, `grep`). A suíte vem do executor: G2 `OK (898 tests, 4483 assertions)`.

## Veredito: **APROVADA**

Nenhum achado CRITICAL ou IMPORTANTE. Há 2 achados MENOR, que não bloqueiam.

## ACs

`CAT` = `backend/src/Domain/Orchestrator/CancelAppointment/Tests/Feature/CancelAppointmentTest.php`; `AGT` = `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php`.

| AC | Teste (arquivo › método) | O que prova | |
|---|---|---|---|
| AC12 | CAT › `test_owner_cancels_any_appointment_and_the_time_is_free_again` (:51-72) | A dona recebe 200 e `cancelled` no atendimento do barbeiro e no dela (:66-69). O 10:00 fica fora de `public/rafael/availability` antes do cancelamento e volta depois (:70-71). Ver M2. | ✅ |
| AC12b | CAT › `test_owner_can_cancel_a_past_appointment` (:74-91) | Pendente e confirmado de ontem (2026-10-18): 200, `cancelled` e status gravado. | ✅ |
| AC13 | CAT › `test_barber_cancels_own_appointment` (:93-111), `test_barber_cannot_cancel_a_colleagues_appointment` (:113-135) | Próprio pendente/confirmado: 200 `cancelled`. Do colega e da dona: 403 `BOOKING_FORBIDDEN`, sem dado do cliente no corpo e com o status inalterado (:128-134). | ✅ |
| AC14 | CAT › `test_only_pending_or_confirmed_can_be_cancelled` (provider `finalStatuses`, :137-170) | Concluído, rejeitado e cancelado dão 409 `INVALID_STATUS_TRANSITION` e o status não muda. No concluído (feito pela rota real `/complete`, :145), `revenue` e `commission` ficam iguais e com 1 lançamento cada (:155-159). | ✅ |
| AC15 | CAT › `test_cancel_of_another_tenant_booking_is_not_found` (:172-196) | Outra unidade da mesma organização, outra barbearia e id inexistente dão 404 `BOOKING_REQUEST_NOT_FOUND`, sem `client_name` no corpo, e nada muda (:194-195). | ✅ |
| AC16 (cancelar) | CAT › `test_cancel_requires_authentication` (:198-210) | 401 e status inalterado. | ✅ |
| Sem e-mail/push | CAT › `test_staff_cancel_sends_no_email_and_no_push` (:212-237) | Cancelamento pela dona e pelo barbeiro: `Notification`, `Mail`, `Queue` e `SendPushToTenant` sem envio. | ✅ |
| AC-T4a | CAT › `test_see_unit_agenda_does_not_allow_cancelling_a_colleague` (:239-254) | Barbeiro com `see_unit_agenda = true`: 403 `BOOKING_FORBIDDEN` e status inalterado. | ✅ |
| AC-T4b | CAT › `test_barber_without_staff_in_the_unit_cannot_cancel` (:256-276) | Sem registro de equipe e com registro só em outra unidade: 403 nos dois e status inalterado. | ✅ |
| AC-T4c | CAT › `test_second_cancel_is_refused` (:278-293) | A primeira chamada dá 200 e a segunda 409 `INVALID_STATUS_TRANSITION`; o atendimento continua `cancelled`. A trava de linha é a já existente (`B/Schedule/Actions/ChangeBookingStatus.php:89-93`). | ✅ |
| AC-T4d | CAT › `test_cancelling_one_occurrence_keeps_the_series` (:295-323) | Só a 2ª ocorrência muda; as outras continuam `Confirmed` e a linha de `booking_series` fica idêntica (:318-322). | ✅ |
| AC-T3g (metade cancelar) | AGT › `test_flags_match_what_the_write_routes_accept` (:645-700) | Para dona, barbeiro com chave de agenda (permitido/negado) e barbeiro só com a própria coluna, cada `can_cancel` da grade bate com "POST cancel respondeu 200" (`assertSame($cancelFlags, $cancelled)`, :699). Inclui `false` em atendimento de colega com resposta diferente de 200. | ✅ |

**Total: 12 ✅ / 0 ❌.**

## Conferências pedidas

- **Autorização pela Action da 0004.** `CancelAppointmentByStaff.php:28` chama `AssertCanActOnBooking::handle`, que dá 404 fora da unidade, deixa a dona passar e exige que o barbeiro seja o próprio na unidade atual (`B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:27-41`). Não copia `CompleteAppointment::assertCanManage`. Depois chama `CancelBookingRequest::handle($id, $status)` (`:31`), como pede `03-tarefas.md:218`.
- **Isolamento.** Outra unidade da mesma organização e outra barbearia estão em CAT:172-196. Para o barbeiro, o registro só em outra unidade está em CAT:256-276.
- **Privacidade 0004.** Em CAT:239-254 e AGT:693-699 (`allowed` com `$ownerStaffId => [false]`), `see_unit_agenda` não dá direito de cancelar.
- **Status HTTP e envelope.** 200 com `BookingRequestData` (`CancelAppointmentController.php:16`), igual à rota irmã `AppointmentSeriesController::cancel` (`B/Orchestrator/AppointmentSeries/Controllers/AppointmentSeriesController.php:20-23`, "200, not the 201 Data gives POST"). Os erros vêm com `code` (CAT:129, 153, 191). O dinheiro (`price_in_cents`) da resposta ao barbeiro passa pelo `RedactMoneyForStaff` global (`backend/bootstrap/app.php:50`), que trata `JsonResponse` (`app/Http/Middleware/RedactMoneyForStaff.php:53`).
- **Rota.** `auth:api` + `tenant` + `whereNumber('id')` (`CancelAppointment/Routes/api.php:8-10`), no molde de `CompleteAppointment/Routes/api.php:8-12`. Não é rota pública, então throttle não se aplica. O registro está em `backend/routes/api.php:20`.
- **Fronteiras.** O Orchestrator importa `Schedule` e a Action de `StaffAgenda`. O precedente é `B/Orchestrator/AnswerBookingRequest/Actions/RejectBooking.php:9`, e o `ArchitectureTest` passa (G2 do executor).
- **"Não tocar".** O `git diff --stat` mostra só `backend/routes/api.php` e `AgendaGridTest.php`. A pasta nova (`ls`) tem só os 4 arquivos da tarefa. `CancelBookingRequest`, `ChangeBookingStatus`, `AssertCanActOnBooking`, `CompleteAppointment`, `CancelAppointmentSeries`, `CancelClientAppointment`, Notification, frontend e migrações não foram alterados.
- **Textos, segredos e migração.** Não há texto de UI, segredo nem migração no diff.

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `backend/src/Domain/Orchestrator/CancelAppointment/Actions/CancelAppointmentByStaff.php:29` | A mesma linha é lida 3 vezes por cancelamento: `AssertCanActOnBooking.php:27`, aqui, e `ChangeBookingStatus.php:90` com trava. O `?? throw` daqui só dispara se a linha for apagada entre as duas leituras. | Segue o plano ("depois, ler o status atual", `03-tarefas.md:218`), e por isso não bloqueia. Fica o registro: uma consulta a mais por escrita (KISS, `CLAUDE.md` regra 2). Não pede mudança agora. |
| M2 | MENOR | `backend/src/Domain/Orchestrator/CancelAppointment/Tests/Feature/CancelAppointmentTest.php:70-71` | A volta do horário na disponibilidade pública só é provada para o atendimento da própria dona (10:00). O do barbeiro (14:00, :56) não é conferido, porque o barbeiro do fixture não tem jornada e nunca ocupa horário público. | O AC12 fala do "atendimento de qualquer barbeiro" (`03-tarefas.md:203`). O caminho de código é o mesmo e o risco é baixo. Se quiser fechar, dar jornada ao barbeiro do teste e conferir o 14:00. |

CRITICAL: 0 · IMPORTANTE: 0 · MENOR: 2.
