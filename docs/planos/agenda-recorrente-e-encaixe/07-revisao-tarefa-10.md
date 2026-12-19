# Revisão da T10: `POST schedule/series/{id}/cancel` (ciclo 0)

Escopo: mudanças não commitadas sobre `782fcc7`.
- Modificados: `B/Orchestrator/AppointmentSeries/Actions/CreateAppointmentSeries.php`, `.../Controllers/AppointmentSeriesController.php`, `.../Routes/api.php`, `B/Orchestrator/CreateAppointment/Actions/CreateAppointmentByStaff.php`, `B/Schedule/Actions/CreateBookingSeries.php`, `B/Schedule/Tests/Feature/BookingSeriesTest.php`.
- Novos: `B/Orchestrator/AppointmentSeries/Actions/CancelAppointmentSeries.php`, `Data/CancelSeriesData.php`, `Data/CancelSeriesResultData.php`, `Tests/Feature/CancelAppointmentSeriesTest.php`, `B/Orchestrator/CreateAppointment/Support/PanelBooking.php`, `B/Schedule/Actions/ListSeriesBookings.php`, `B/Schedule/Data/NewBookingSeriesData.php`, `B/Schedule/Data/SeriesBookingsData.php`, `B/Schedule/Data/SeriesIdData.php`.

`B` = `backend/src/Domain`. `A` = `B/Orchestrator/AppointmentSeries/Actions/CancelAppointmentSeries.php`. `T` = `B/Orchestrator/AppointmentSeries/Tests/Feature/CancelAppointmentSeriesTest.php`.

Gates recebidos: G1 (pint) e G2 (768 testes, 0 falhas) verdes. Este parecer cobre G5, G6 e G10.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC54: sem datas, pendentes e confirmadas de hoje em diante viram `cancelled`; o resto fica; resposta com `cancelled` e `kept` | ✅ | `T › test_cancels_the_pending_and_confirmed_from_today` (série com uma passada confirmada, uma concluída hoje, uma pendente, duas confirmadas e uma já cancelada; `assertExactJson(['cancelled' => 3, 'kept' => 2])` e o status de cada data) |
| AC55: `from_date`/`to_date` inclusive | ✅ | `T › test_partial_cancel_by_date_range` (as duas pontas mudam, as de fora ficam `confirmed`) |
| AC56: `to_date` < `from_date` ou data inválida, 422 e nada muda | ✅ | `T › test_validates_the_range` (provider: invertido, `from` inválida, `to` em outro formato, `to` sem `from`; confere que todas seguem `confirmed`) |
| AC57: `from_date` no passado cancela as pendentes e confirmadas do trecho | ✅ | `T › test_past_range_is_allowed` (uma pendente e uma confirmada em datas passadas) |
| AC58: barbeiro cancela a própria série; de colega, 403 `BOOKING_FORBIDDEN` e nada muda; dona cancela qualquer série | ✅ (ver IMPORTANTE 1) | `T › test_barber_cancels_only_own_series` |
| AC59: série de outra unidade ou inexistente, 404 `SERIES_NOT_FOUND` | ✅ | `T › test_series_of_another_tenant_is_not_found` (os dois casos, e a série da outra unidade segue intacta) |
| AC60: nenhum e-mail; os horários voltam à disponibilidade pública | ✅ | `T › test_cancel_sends_no_email_and_frees_the_times` (cliente com e-mail; `Notification::assertNothingSent()`; os e-mails de agendamento saem por `Notification` em `B/Notification/Actions/SendBookingEmail.php:16`; `10:00` ausente antes e presente depois em `GET /api/public/{slug}/availability`) |
| AC61: chamada repetida, 200 com `cancelled = 0` | ✅ | `T › test_cancel_is_idempotent` |
| AC62: ocorrências concluídas e lançamentos de `Finance` intactos | ✅ | `T › test_completed_occurrences_and_revenue_are_untouched` (conclusão pela rota real; `RevenueEntry` e `CommissionEntry` iguais antes e depois) |
| AC15 (parte): sem login, 401 | ✅ | `T › test_requires_authentication` |
| Pendência T9 MENOR 2 (extrair autorização, recusas e mapeamento) | ✅ | `B/Orchestrator/CreateAppointment/Support/PanelBooking.php:40-118` (`authorFor`, `chosenService`, `newBooking`) usado por `CreateAppointmentByStaff`, `CreateAppointmentSeries` e `A`; testes atuais das duas criações passam sem edição (G2) |
| Pendência T9 MENOR 4 (`CreateBookingSeries` com 6 escalares) | ✅ | `B/Schedule/Actions/CreateBookingSeries.php:14` recebe `NewBookingSeriesData`; `BookingSeriesTest` ajustado |

Contagem: 12 ✅ / 0 ❌ (10 ACs da tarefa e as 2 pendências da T9).

## Conferências (G5, G6, G10)

- Fronteiras: `A` (Orchestrator) chama `ListSeriesBookings` e `CancelBookingRequest` do Schedule; nenhum domínio importa outro e nada fora do Orchestrator o importa (`backend/tests/Feature/ArchitectureTest.php:29`). O Orchestrator não grava modelo de domínio direto. `PanelBooking` fica em `Orchestrator/CreateAppointment/Support` e é usado por `AppointmentSeries`: import entre pastas do Orchestrator, como `NotifyStaffOfPanelBooking` já fazia na T9.
- Tenant: `BookingSeries` e `BookingRequest` com `BelongsToTenant`; `ListSeriesBookings.php:20-25` passa pelo TenantScope; 404 vem antes da autorização (`A:36-37`), sem vazar existência de série de outra unidade. Provado no AC59.
- Reuso como pedido: `CancelBookingRequest::handle` em laço (`A:50-54`), sem `UPDATE` em lote; `ChangeBookingStatus` não foi editado e trava a linha.
- Intocados conferidos no diff: `ChangeBookingStatus.php`, `Finance`, `Orchestrator/CompleteAppointment/**`, `CancelClientAppointment`, frontend.
- Sem e-mail e sem push no cancelamento (`A` não chama notificação). Log `schedule_series_cancelled` (`A:62-68`) só com ids, datas e contagens, sem dado pessoal.
- Rota: `auth:api` + `tenant`, `whereNumber('id')` (`Routes/api.php:10`); não é pública, throttle não se aplica. Sem cache de disponibilidade a invalidar (o teste do AC60 prova o efeito imediato).
- Envelope de erro: `SeriesNotFoundException` com `getErrorCode`/`getHttpStatus`; `code` conferido nos testes. i18n: `errors.api.seriesNotFound` já existe (`frontend/src/i18n/pt-BR.ts:1032`, `useApiErrors.ts:63`). Nenhum texto solto de UI no backend.
- N+1: duas leituras (série e ocorrências) e uma trava + update por ocorrência, até 12, como o plano manda (`03-tarefas.md:338`).
- Controller com `response()->json(...->toArray())` para responder 200 a um POST: mesmo padrão de outros controllers do Orchestrator (`OwnershipTransferController.php:32`), não é achado.
- Refatoração da T9: o comportamento das duas criações não muda (mesma ordem de recusas; `trim`, dígitos do WhatsApp e limpeza de notas iguais). Única diferença: em `CreateAppointmentByStaff.php:59-63`, usuário nulo com `fit_in` daria `FIT_IN_NOT_ALLOWED` em vez de `BOOKING_FORBIDDEN`; inalcançável atrás de `auth:api`, não é achado.

## Achados

IMPORTANTE 1. `A:37` e `A:43-48`. A autorização do barbeiro olha só `series.staff_id` (`authorFor($series->staff_id)`) e depois cancela toda ocorrência pendente/confirmada da série, inclusive as que foram reatribuídas a um colega (`ReassignAppointment`/`ReassignBookingRequest` existem, e o próprio `B/Schedule/Data/SeriesBookingsData.php:17` registra "an occurrence may have been reassigned since"). Assim o barbeiro dono da série cancela um atendimento que hoje está na agenda de um colega. A regra da 0004 para agir em um agendamento é o `staff_id` do próprio agendamento (`B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:39`), e a T10 depende explicitamente desse critério (`03-tarefas.md:324`, "critério de dono da agenda"); AC52 garante que a ocorrência reatribuída "funciona como um agendamento comum". Deveria: para o barbeiro, filtrar `toCancel` às ocorrências com `booking.staff_id` igual ao `staff_id` dele (as demais contam em `kept`), mantendo o 403 para série de colega; a dona segue cancelando todas. Acrescentar a `T › test_barber_cancels_only_own_series` (ou caso próprio) uma ocorrência reatribuída a um colega que continua `confirmed` depois do cancelamento pelo barbeiro.

MENOR 1. `B/Orchestrator/AppointmentSeries/Data/CancelSeriesData.php:26`. `RequiredWith('to_date')` em `from_date` faz `to_date` sozinho virar 422. A spec trata as duas datas como opcionais (`02-spec.md:193`, "`from_date?`, `to_date?`") e o AC56 só lista intervalo invertido e data inválida. A regra é razoável, mas é contrato novo não escrito. Deveria: ou tratar `to_date` sozinho como "de hoje até `to_date`" (o mesmo padrão de quando falta `from_date`), ou registrar a regra na spec/plano para a T16 (front) não ser surpreendida.

MENOR 2. `A:36-54`. A lista e os status vêm de fora da transação; o `DB::transaction` só envolve o laço. Duas chamadas simultâneas na mesma série: a segunda espera a trava de linha em `ChangeBookingStatus.php:22`, encontra `cancelled` e lança `InvalidStatusTransitionException`, desfazendo tudo e respondendo erro em vez do 200 com `cancelled = 0` do AC61. O AC61 (chamada repetida em sequência) está provado; o caso concorrente não. Deveria: ler as ocorrências dentro da transação (ou pular a ocorrência cujo status mudou entre a leitura e a trava), mantendo o reuso de `CancelBookingRequest`.

Contagem: CRITICAL 0, IMPORTANTE 1, MENOR 2.

## Veredito

CORRIGIR: só o IMPORTANTE 1 (barbeiro não pode cancelar ocorrência reatribuída a colega; com teste). Os MENORES podem ser corrigidos agora ou registrados como pendência. Os ACs AC54 a AC62 e AC15 têm teste com o nome exato que prova o comportamento; isolamento por tenant, ausência de e-mail, Finance intacto e as pendências MENOR 2 e 4 da T9 estão corretos.

---

# Ciclo 1

Escopo: as mesmas mudanças não commitadas sobre `782fcc7`. Pelo horário de modificação, desde o ciclo 0 só mudaram `A` e `T`; os outros arquivos da lista estão como no ciclo 0 (o `git diff --stat` dos 6 modificados não mudou). Gates: G1/G2 do ciclo 0 verdes; a nova rodada estava em andamento quando esta revisão foi feita, então este parecer não a cobre.

## ACs (ciclo 1)

| AC | Status | Prova |
|---|---|---|
| AC54 | ✅ | `T › test_cancels_the_pending_and_confirmed_from_today` (sem alteração; a dona passa por `$isOwner`, todas elegíveis) |
| AC55 | ✅ | `T › test_partial_cancel_by_date_range` |
| AC56 | ✅ | `T › test_validates_the_range` (o caso `to without from` agora tem comentário de contrato em `T:158`) |
| AC57 | ✅ | `T › test_past_range_is_allowed` |
| AC58 | ✅ | `T › test_barber_cancels_only_own_series` (própria 5 canceladas, de colega 403 `BOOKING_FORBIDDEN` com a série intacta, dona cancela a do barbeiro) e, para ocorrência reatribuída, `T › test_barber_keeps_occurrences_reassigned_to_a_colleague` (`cancelled 4, kept 1`, a de `2026-11-02` no colega segue `confirmed`) e `T › test_owner_cancels_occurrences_reassigned_to_a_colleague` (`cancelled 5, kept 0`) |
| AC59 | ✅ | `T › test_series_of_another_tenant_is_not_found` |
| AC60 | ✅ | `T › test_cancel_sends_no_email_and_frees_the_times` |
| AC61 | ✅ | `T › test_cancel_is_idempotent` |
| AC62 | ✅ | `T › test_completed_occurrences_and_revenue_are_untouched` |
| AC15 (parte) | ✅ | `T › test_requires_authentication` |
| Pendência T9 MENOR 2 | ✅ | `PanelBooking.php:40-56` (sem mudança) |
| Pendência T9 MENOR 4 | ✅ | `CreateBookingSeries.php:14` (sem mudança) |

Contagem: 12 ✅ / 0 ❌.

## Conferência dos achados do ciclo 0

- IMPORTANTE 1: resolvido. `A:47-48` autoriza (`authorFor($series->staff_id)`, que para o barbeiro exige `own->id === staffId` e o mesmo tenant, `PanelBooking.php:50-52`) e guarda `$isOwner`; `A:53-59` filtra `toCancel` com `$isOwner || $booking->staff_id === $series->staff_id`. Para o barbeiro isso equivale ao critério da 0004 (`AssertCanActOnBooking.php:39`), porque ele só passa da autorização se `series.staff_id` é o dele. Tipos conferidos: `BookingRequestData::$staff_id` é `int` (`B/Schedule/Data/BookingRequestData.php:24`, com cast `integer` em `Models/BookingRequest.php:28`) e `SeriesBookingsData::$staff_id` vem com `(int)` (`ListSeriesBookings.php:29`), então o `===` não falha por tipo; o teste com reatribuição prova o comportamento observável (status final por data e contagens), não estado interno. A ocorrência reatribuída conta em `kept` (`A:68-72`: não cancelada e em `BookingStatus::blocking()`), como pedido. 403 da série de colega mantido.
- MENOR 2: resolvido. `A:44-65` faz a trava da unidade (`Tenant ... lockForUpdate()`), a leitura da série/ocorrências, a autorização e o laço na mesma `DB::transaction`. Uma segunda chamada concorrente espera a trava da unidade e só então lê, encontrando as ocorrências já `cancelled` (fora do filtro `isCancellableByClient`), e responde 200 com `cancelled = 0`. No MySQL de produção (`docker-compose.yml:6`) a trava é uma leitura com bloqueio, que não abre o snapshot do REPEATABLE READ; a leitura comum seguinte já vê o commit da primeira. É o mesmo padrão de `CreateAppointmentByStaff.php:80`, `CreateAppointmentSeries.php:83`, `RequestBooking.php:84` e `ReassignBookingRequest.php:32`, o que também serializa o cancelamento com criação/reatribuição na mesma unidade. Não há teste automatizado do caso concorrente: os testes rodam em SQLite (`phpunit.xml:26`), onde `lockForUpdate` não tem efeito, limitação já registrada no projeto (`RequestOwnershipTransfer.php:30`); o achado era MENOR e a correção é estrutural, então não volta como achado.
- MENOR 1: segue aberto. A regra "`to_date` exige `from_date`" está documentada só no código (`CancelSeriesData.php:19`) e no teste (`T:158`); a spec (`02-spec.md:193`, "`from_date?`, `to_date?`") e o AC-T16b (`03-tarefas.md:433`, "`from_date`/`to_date` só quando informados") continuam sem ela, então o front da T16 pode mandar só `to_date` e receber 422. Mantido como MENOR; fica como pendência para registrar na spec/plano antes da T16 (não é arquivo desta tarefa).

## Novas conferências

- Fronteiras: `A` agora importa `Domain\Tenant\Context\CurrentTenant` (no construtor), `Domain\Tenant\Models\Tenant` e `Domain\Identity\Enums\UserRole`. A `ArchitectureTest` libera qualquer import para o Orchestrator (`backend/tests/Feature/ArchitectureTest.php:29`, `$domain === 'Orchestrator'`), e o mesmo `CurrentTenant` no construtor + `Tenant::lockForUpdate` já existe em `CreateAppointmentByStaff`, `CreateAppointmentSeries` e `RequestBooking`. A trava só lê `id` e não grava o modelo de outro domínio. Sem violação.
- Ordem 404 antes de 403: mantida, `ListSeriesBookings` (`A:46`) lança `SeriesNotFoundException` antes de `authorFor` (`A:47`); AC59 segue provado. Uma série de outra unidade só mantém a trava da unidade do chamador pelo tempo de uma leitura.
- Atomicidade: uma exceção no laço desfaz todas as ocorrências ("all or none", docblock `A:26`); o log fica fora da transação e só sai depois do commit.
- Nada novo em i18n, envelope, rota, throttle, cache, migração ou segredo. Sem N+1 novo: a mesma leitura única de ocorrências, agora dentro da transação.

## Achados (ciclo 1)

MENOR 1 (ciclo 0, ainda aberto). `B/Orchestrator/AppointmentSeries/Data/CancelSeriesData.php:26`. `to_date` sozinho dá 422, contrato que não está na spec (`02-spec.md:193`) nem no AC-T16b (`03-tarefas.md:433`). Deveria: registrar a regra na spec/plano (ou no 00-status como pendência da T16) antes do front; não exige mudança de código.

Contagem: CRITICAL 0, IMPORTANTE 0, MENOR 1.

## Veredito (ciclo 1)

APROVADA, condicionada a que a nova rodada de G1/G2 fique verde (a rodada ainda estava em andamento durante esta revisão). O IMPORTANTE 1 e o MENOR 2 do ciclo 0 estão resolvidos no código; o IMPORTANTE 1 tem dois testes novos e o MENOR 2 é estrutural, sem teste possível no SQLite. O MENOR 1 fica como pendência de documentação para a T16.
