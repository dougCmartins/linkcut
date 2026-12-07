# 07 — Revisão independente, tarefa 4 (privacidade-agenda-barbeiro, decisão 0004)

Recorte: `git diff` não commitado na branch. Modificados: `Orchestrator/AnswerBookingRequest/Actions/AcceptBooking.php` e `RejectBooking.php`. Novos: `Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php` e `Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php`. Plano em `03-tarefas.md:107-157`, spec em `02-spec.md`.
O revisor não rodou os testes (o Bash é só de leitura). A execução vem das saídas dos gates recebidas: pint ok; BookingOwnershipTest 8/61; BookingRequestsTest 5/17; BookingEmailsTest 7/49; CompleteAppointmentTest 6/30; CommissionOnCompleteTest 3/17; ArchitectureTest 2; suíte 410/2056 com 0 falhas.

## ACs

Caminho base dos testes: `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php`.

| AC | Status | Prova | AAA |
|---|---|---|---|
| AC14 | ✅ | `BookingOwnershipTest › test_barber_accepts_and_rejects_own_requests` (:52-69): 200 com `confirmed` e `rejected`; 2 e-mails `BookingEmailNotification` on-demand, o mesmo recurso que `BookingEmailsTest.php:32,45` usa | sim |
| AC15 | ✅ | `› test_barber_cannot_accept_or_reject_a_colleagues_request` (:71-93): 403 `BOOKING_FORBIDDEN` nas duas rotas, sem `client_name`/`client_whatsapp` nem os valores `Ana Souza`/`11912345678` (`ScheduleFixtures.php:129-130`), `pending` no banco, `Notification::assertNothingSent()`. O "colega" é o staff da dona, não um 2º barbeiro (achado M1) | sim (Assert com `foreach`, aceitável) |
| AC16 | ✅ | `› test_the_ownership_check_comes_before_the_status_check` (:95-108): pedido `confirmed` de outro profissional → 403 `BOOKING_FORBIDDEN`, não 409 | sim |
| AC17 | ✅ | `› test_the_see_unit_agenda_key_does_not_allow_acting_on_a_colleagues_request` (:110-129): o GET mostra o pedido do colega (:124-125), as duas ações dão 403 (:126-127) e o pedido continua `pending` (:128) | sim |
| AC18 | ✅ | `› test_owner_accepts_and_rejects_any_request_of_the_unit` (:131-147): a dona aceita o pedido do próprio staff e recusa o do barbeiro, 200 nos dois | sim |
| AC19 | ✅ | `› test_barber_without_a_staff_record_in_the_unit_cannot_answer_requests` (:149-171): sem `staff` e com `staff` em outra unidade → 403 nas duas ações, pedido `pending`. A checagem de tenant de `AssertCanActOnBooking.php:39` não é isolada pelo teste (M2) | não (Act/Assert dentro do `foreach`, M3) |
| AC20 | ✅ | `› test_a_barber_never_answers_a_request_of_another_unit_or_tenant` (:173-194): outra unidade da mesma organização (`otherUnit`, :42-50) e outra barbearia (`barbershop('navalha')`) → 404 `BOOKING_REQUEST_NOT_FOUND` nas duas ações. O `find` passa pelo `BelongsToTenant` (`Schedule/Models/BookingRequest.php:16`) | não (Act/Assert dentro do `foreach`, M3) |
| AC21 | ❌ | `› test_barber_cannot_reopen_or_reassign` (:196-219) prova os 403 `OWNER_REQUIRED` (:213-215) e `BOOKING_FORBIDDEN` no `complete` de colega (:216). Falta provar o "nada muda" do `reassign`: ele muda `staff_id`, não `status`, e o teste só confere o `status` de `$colleaguePending` (:218). O status de `$colleagueCompleted` depois do `reopen` também não é conferido (I1) | sim |
| AC22 | ✅ | `BookingRequestsTest` (inclui `test_accepts_and_rejects_only_pending_requests`, `Schedule/Tests/Feature/BookingRequestsTest.php:67`), `BookingEmailsTest`, `CompleteAppointmentTest`, `CommissionOnCompleteTest` e `ArchitectureTest` verdes, e nenhum deles aparece no `git status` (não foram editados) | n.a. |

Total: 8 ✅ / 1 ❌.

## Revisão do diff

- Ordem: `AssertCanActOnBooking` é a 1ª instrução de `AcceptBooking.php:25` e `RejectBooking.php:25`, antes da mudança de status (:26) e do e-mail (:27). Por isso AC15 não envia e-mail e AC16 dá 403 antes do 409 de `ChangeBookingStatus`.
- Sem vazamento: as duas exceções só levam mensagem fixa e `code` (`Schedule/Exceptions/BookingForbiddenException.php:13,18`; `BookingRequestNotFoundException.php:14,19`), sem dado do pedido. O 404 vem antes do 403 (`AssertCanActOnBooking.php:27`), então um pedido de outro tenant nunca dá 403, que confirmaria que ele existe.
- Falha fechada: sem usuário → 403 (`:31-33`); sem staff, staff de outro tenant ou staff diferente → 403 (`:38-41`). Os tipos batem com a comparação estrita: `StaffData::$id`/`$tenant_id` são `int` (`Team/Data/StaffData.php:12-13`) e `CurrentTenant::id(): int` (`Tenant/Context/CurrentTenant.php:40`). Segue o molde de `CompleteAppointment.php:87-101`, com a checagem de tenant a mais.
- Fronteira: a Action fica em Orchestrator e importa Identity, Schedule, Team e Tenant (`AssertCanActOnBooking.php:7-14`), o que é permitido. O uso de `StaffAgenda` a partir de `AnswerBookingRequest` segue o plano (`03-tarefas.md:121`). `Schedule` de produção não importa Team nem Orchestrator: `grep "use Domain\\(Team|Orchestrator)"` em `src/Domain/Schedule` sem `/Tests/` volta vazio.
- Escopo: os 4 arquivos estão na lista permitida (`03-tarefas.md:126-131`). Rotas, controllers, `Schedule/**`, `Team/**`, `CompleteAppointment/**`, `ResolveAgendaScope`, frontend e migrations ficaram intocados.
- Rotas autenticadas e sem mudança: throttle n.a. Não há texto novo de UI, então i18n n.a. Sem migração, sem segredo. Não há N+1: são 1 `find` e 1 `FindStaffByUser`, com custo constante por ação (G7 n.a., conforme o plano).
- Código e nomes em inglês, `declare(strict_types=1)`, injeção pelo construtor e classe `final`.

## Achados

CRITICAL: nenhum.

IMPORTANTE
- **I1** `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php:217-218`: o AC21 diz "403 `OWNER_REQUIRED` e nada muda", mas o teste só confere o `status` de `$completed` e de `$colleaguePending`. O `reassign` (:209) mexe em `staff_id` e o teste não confere esse campo. O `reopen` do colega (:208) não tem o status conferido. O correto é conferir que `$colleaguePending->staff_id` continua o do staff da dona e que `$colleagueCompleted` continua `Completed`, lendo do banco como `statusOf` faz. Regra: CLAUDE.md regra 4 e o AC literal (`03-tarefas.md:118`). Hoje o código está certo, porque `ReassignAppointment.php:42-44` lança a exceção antes da transação, mas nenhum teste prova isso.

MENOR
- **M1** `BookingOwnershipTest.php:76,100,115`: o "colega" é o staff da dona, criado por padrão em `ScheduleFixtures.php:128`. O plano pede "dois barbeiros via `barberStaff` duas vezes; um deles com a chave ligada" (`03-tarefas.md:122`). A regra comparada (`id` do staff) é a mesma, então o teste prova o AC. Mas o cenário real "barbeiro × barbeiro" não é exercido.
- **M2** `BookingOwnershipTest.php:155-156`: o staff de outra unidade não tem o mesmo `id` do staff do pedido. Por isso o caso passaria mesmo sem `$own->tenant_id !== $this->currentTenant->id()` (`AssertCanActOnBooking.php:39`). Logicamente, essa checagem é defesa em profundidade: o `staff_id` do pedido aponta para um staff da própria unidade. Não há um teste viável que a isole. Registro só para não contar como coberta.
- **M3** `BookingOwnershipTest.php:159-169` e `:184-193`: os blocos `// Act` e `// Assert` ficam dentro de `foreach`, e no AC19 o `actingAsOwner` está no meio (CLAUDE.md regra 4, AAA). Já havia o mesmo achado na T2 (M2 de `07-revisao-tarefa-2.md`). O correto é separar em dois testes ou usar data provider. No AC20 também falta conferir a ausência de `client_name` em `$reject`, porque `:192` só confere `$accept`.

## Veredito

- **G5 (ACs cobertos):** ❌, 8/9. O "nada muda" do AC21 não é provado (I1).
- **G6 (isolamento e segurança):** ✅. O pedido de outro tenant ou unidade dá 404 sem dado (AC20, `BelongsToTenant`). A checagem vem antes do status e do e-mail. Falha fechada sem usuário ou sem staff. A chave `see_unit_agenda` não dá escrita (AC17).
- **G10 (padrão do projeto):** CORRIGIR. Só o teste precisa mudar (I1; M1 e M3 opcionais). Nenhuma mudança de produção é necessária.

**Veredito: CORRIGIR**

## Reavaliação (após correção dos testes)

Só `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php` mudou. O `git status --short` lista os mesmos 4 arquivos de código de antes, e a produção (`AssertCanActOnBooking.php`, `AcceptBooking.php`, `RejectBooking.php`) está igual à revisada. Gates informados pelo executor: BookingOwnershipTest 8/70 sem falhas e suíte 410 sem falhas; o verificador ainda está reconfirmando. O revisor não rodou os testes.

- **I1, resolvido.** Há um novo helper `staffIdOf` (`:41-44`) que lê `staff_id` do banco. Depois do `reassign` (`:221`), `:233` exige que `$colleaguePending` continue com `$colleagueStaffId`. Depois do `reopen` do colega (`:220`), `:231` exige `$colleagueCompleted` ainda `Completed`. O "nada muda" do AC21 fica provado no banco.
- **M1, resolvido.** O colega é agora um 2º `barberStaff` em AC15 (`:81-82`), AC16 (`:106-107`), AC17 (`:122-123`; o barbeiro com a chave está em `:121`) e AC21 (`:213-215`).
- **M3, resolvido em parte.** No AC20, `:200-203` passa a exigir que nem `accept` nem `reject` tragam `client_name` ou `client_whatsapp`. O `foreach` com Act/Assert dentro continua em `:167-177` (AC19, com `actingAsOwner` em `:168`) e em `:192-204` (AC20). É estilo AAA e não bloqueia.
- **M2, sem mudança.** A checagem de tenant (`AssertCanActOnBooking.php:39`) é defesa em profundidade e não há teste viável que a isole. Não bloqueia.
- **M4 (novo, MENOR)** `BookingOwnershipTest.php:232`: repete a asserção de `:229` (`$completed` ainda `Completed`). Pode ser removida. Não bloqueia.

| AC | Status | Prova |
|---|---|---|
| AC21 | ✅ | `BookingOwnershipTest › test_barber_cannot_reopen_or_reassign` (:207-234): 403 `OWNER_REQUIRED` em `:225-227` e `BOOKING_FORBIDDEN` em `:228`. O estado no banco fica intacto (`:229-233`) |

ACs: 9 ✅ / 0 ❌. AC14-AC20 e AC22 mantêm as provas da tabela acima. Os testes de AC15-AC17 agora usam um 2º barbeiro como colega, sem perder nenhuma asserção.
Achados em aberto: CRITICAL 0, IMPORTANTE 0, MENOR 3 (M2, M3 parcial, M4).

**Veredito final:** G5 ✅ (9/9) · G6 ✅ · G10 **APROVADA**
