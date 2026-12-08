# Revisão independente — T1 (agendar-na-origem, decisão 0009 P1)

Revisor: linkcut-revisor (contexto novo; não recebeu o relatório do executor). Data: 2026-12-08.
Base: `git diff` (não commitado) + não rastreados `backend/src/Domain/Team/Actions/ListLoanReturnDates.php` e `backend/src/Domain/Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php`. Caminhos abaixo relativos a `backend/`.
Nada foi executado por este revisor (Bash restrito a git/ls/grep); as saídas de G1/G2/G7 são as recebidas.

## Veredito por gate

| Gate | Resultado | Motivo |
|---|---|---|
| G5 ACs provados | ❌ | AC7 sem teste para "tornado definitivo" (achado M1). Demais ACs com teste que discrimina o comportamento novo. |
| G6 Isolamento/segurança | ✅ | Leituras novas partem de `Staff` (tenant-scoped); AC6 testado; sem rota nova; sem cache; sem texto novo. |
| G10 Padrão do projeto | ✅ (com MENORes) | Action em `Team`, sem import de `Schedule`/`Orchestrator` em `Team`; inglês; AAA; sem envelope novo. |

**Veredito: CORRIGIR** (1 MAIOR: teste faltando para o AC7).

## ACs

| AC | Status | Prova |
|---|---|---|
| AC1 | ✅ | `src/Domain/Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php › test_the_origin_offers_the_lent_barber_only_after_the_last_day_of_the_loan` (:67-80). 20/10 e 21/10 vazios, 22/10 com 10:00 via `staff_id` da origem. Antes da mudança o caminho com `staff_id` não filtrava nada (`ShowAvailability.php:47-49`), então o teste discrimina. |
| AC2 | ✅ | `… › test_any_barber_includes_the_lent_one_only_after_the_last_day` (:82-94). Ressalva: Rafael é o único barbeiro (:43), então a "união" com outro barbeiro não é exercitada; a ausência em `<= D` está provada em 21/10. |
| AC3 | ✅ | `… › test_a_request_on_the_last_day_is_refused_and_after_it_uses_the_origin_row` (:96-112): 404 `STAFF_NOT_FOUND` em 21/10 e `booking_requests` = 0 (:104, :108-109). |
| AC4 | ✅ | mesmo teste (:105, :110-111): 201 e `staff_id` = ficha da origem. |
| AC5 | ✅ | `… › test_any_barber_request_after_the_loan_picks_the_returning_barber` (:114-128): 409 em 21/10, 201 em 22/10 com a ficha da origem. |
| AC6 | ✅ | `… › test_a_barber_of_another_brand_is_never_offered` (:130-151): marca B com `staff_id` da marca A → dias vazios, pedido 404, "qualquer um" igual ao de antes, nada gravado. |
| AC7 | ❌ | Transferência: `… › test_a_transfer_or_an_ended_loan_does_not_offer_the_origin_row` (:153-164). Encerrado: `… › test_an_ended_loan_gives_the_origin_row_back_without_the_return_day_rule` (:166-181), que prova o comportamento atual (ficha religada e oferecida), não o texto literal do AC. **Tornado definitivo: nenhum teste.** O código o exclui (`MakeLoanPermanent.php:19` põe `status = MadePermanent`; `Staff.php:65-72` exige `status = Active`), mas sem prova. |
| AC8 | ✅ | `tests/Feature/QueryBudgetTest.php › test_availability_with_returning_barbers_takes_the_same_queries_for_one_or_three` (diff, +134-163) + saída G2 (QueryBudgetTest 9/38 verde). Ressalva em m3. |
| AC9 | ✅ | Saída G2: `ArchitectureTest` verde. Conferido: `Staff.php:7-13` e `ListLoanReturnDates.php:7-10` só importam `Team`/`Tenant`/Illuminate. |

Contagem: 8 ✅ / 1 ❌.

## Pontos pedidos

- (a) Ver tabela.
- (b) Isolamento: `ListLoanReturnDates.php:29-31` parte de `Staff::query()` (BelongsToTenant); as subconsultas em `staff_moves` (`Staff.php:47-56`, `:68-72`, `ListLoanReturnDates.php:34-38`) são correlacionadas a `staff.id` da unidade corrente, então uma ficha de outra unidade/marca não entra. `ListLoanEndDates.php:27-31` (StaffMove sem escopo, por `to_staff_id`) não foi alterado. Sem vazamento encontrado.
- (c) Consumidores: `bookableOn` só é usado em `FindStaffById.php:19` e `ListActiveStaffForServices.php:25`. `FindStaffById` com dia só é chamado em `RequestBooking.php:137`; `ManageStaffSchedule.php:45-97` e `ReassignAppointment.php:46` chamam sem dia (regra nova não se aplica). `ListActiveStaffForServices` só é usado por `ShowAvailability.php:49` e `RequestBooking.php:145` (públicos). Nenhuma tela interna passa a ver a ficha inativa.
- (d) Regra "dia > ends_on": `ShowAvailability.php:67` pula `date <= ends_on`; `Staff.php:56` exclui `ends_on >= day`; `Staff.php:72` aceita `ends_on < day`. Coerentes, sem off-by-one, e o AC1/AC3 testam a fronteira 21→22. Fuso: a data vem de `TenantClock` (`ShowAvailability.php:51-61`) e no pedido de `RequestBooking.php:159-162` (fuso da unidade); a comparação em SQL é entre datas `Y-m-d` sem conversão. Em SQLite o `ends_on` gravado pelo cast pode vir como `Y-m-d 00:00:00`; as comparações `<` / `>=` com `Y-m-d` continuam corretas e `ListLoanReturnDates.php:42` corta em 10 caracteres.
- (e) Fronteiras: ok (AC9).

## Achados

### BLOQUEANTE
Nenhum.

### MAIOR
- **M1** `src/Domain/Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php:153-164`. O que está: o teste que o 03-tarefas exige para o AC7 (`test_a_transfer_or_an_ended_loan_does_not_offer_the_origin_row`, `03-tarefas.md:70`) só cobre transferência; "tornado definitivo" (`03-tarefas.md:44`) não tem teste. O que deveria: um teste que torna o empréstimo definitivo (rota de `ManageLoan`) e afirma que a origem não oferece a ficha, inclusive em dia `> ends_on` original. Regra: `gates.md:19` (G5, "AC sem prova = ❌").

### MENOR
- **m1** `src/Domain/Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php:166-181` vs `03-tarefas.md:44`. O AC7 diz "encerrado → a ficha da origem NÃO é oferecida", mas o comportamento atual (que o próprio AC manda manter) é ficha religada (`CloseLoan.php:22`) e oferecida; o teste prova este último. Correto no código, mas o texto do AC é contraditório: anotar para o dono/projetista corrigir a redação.
- **m2** `LoanReturnAvailabilityTest.php:150` (`assertNotSame($cutId, $otherCut)`) e `:180` (`assertInstanceOf(User::class, $owner)`) não provam comportamento (só usam variáveis/import). Remover. Regra: CLAUDE.md item 4 (testes AAA que provam algo).
- **m3** `tests/Feature/QueryBudgetTest.php` (diff, +141-145): a fixture põe `from_staff_id = to_staff_id` na mesma ficha e `ends_on` fora da janela, então a ficha nunca é oferecida e o caminho "volta dentro da janela" não é medido (também apontado no G7). Aceito para o AC8 (que pede o lookup), mas fixture irreal. Sugestão: origem e destino em fichas distintas.
- **m4** `src/Domain/Team/Actions/ListActiveStaffForServices.php:11,17`: o nome e a 1ª linha do docblock dizem "Active barbers", mas agora devolve também fichas inativas emprestadas (`:26`). Docblock ajustado em `:12-13`; nome mantido. Risco: um consumidor futuro sem dia recebe ficha inativa achando que é "ativa". Regra: KISS/clareza (CLAUDE.md item 2).
- **m5** `src/Domain/Team/Models/Staff.php:52-56` e `:68-72`: subconsultas correlacionadas em `staff_moves.from_staff_id` sem índice (`database/migrations/2026_11_26_100000_create_staff_moves_table.php`; G7). O 03-tarefas (`:61`) manda parar e perguntar ao dono em vez de criar índice: vai para "Perguntas para o dono", não é correção de código.
- **m6** `src/Domain/Orchestrator/PublicBooking/Actions/RequestBooking.php:136`: o comentário ainda cita só a 0003, embora `FindStaffById` agora aplique também a 0009. Cosmético.

## Para o orquestrador
Tarefa de correção: adicionar o teste do M1 (e, de carona, m2). Sem mudança de código de produção necessária pelo que foi lido.

## Reavaliação M1

**Veredito: M1 fechado com ressalva.**

- Prova: `backend/src/Domain/Orchestrator/StaffMove/Tests/Feature/LoanReturnAvailabilityTest.php › test_a_loan_made_permanent_does_not_offer_the_origin_row` (:166-183) torna o empréstimo definitivo pela rota `make-permanent` (:172) e afirma "qualquer um" vazio (:180), pedido 409 em 22/10 (:177, :181) e nada gravado (:182). Execução recebida: `vendor/bin/phpunit` do arquivo = OK, 8 testes, 51 assertions. `php artisan test` mostra 8 "warnings" com `file_get_contents` (todos os testes do arquivo, sem falha de asserção); o phpunit direto não os exibe, então é ruído de ambiente, não do teste.
- Ressalva (caminho com `staff_id`, a ficha inativa pós-definitivo ainda tem horários): é ANTERIOR à T1 e a T1 NÃO a piorou. Antes: `ShowAvailability.php:45-47` (HEAD, igual hoje) usa `[$data->staff_id]` sem checar `active`; `FindStaffById.php:18-19` só aplica `bookableOn`, e `Staff.php:46-52` (HEAD) só excluía a ficha de destino, nunca conferia `active`. Depois da T1: `MakeLoanPermanent.php:19` põe `status = MadePermanent`, logo as subconsultas novas de `Staff.php:52-56` e o `ListLoanReturnDates` (só `Active`) não casam e a ficha segue passando, igual a antes. A T1 só restringiu mais (durante o empréstimo a origem agora é recusada por `staff_id`, `Staff.php:52-56`). É a lacuna Q2 (`03-tarefas.md:19`, `:30`), que manda não ampliar escopo e perguntar ao dono; o teste novo NÃO cobre o caminho `staff_id`, então a afirmação "origem inativa após definitivo" vale só para "qualquer um" (`ListActiveStaffForServices.php:22-26`, `lentOut` exige empréstimo `Active`).
- Ação: manter Q2 em "Perguntas para o dono" citando este caso concreto (ficha de origem de empréstimo tornado definitivo continua reservável por `staff_id`, no estado atual da `main`); sem mudança de código nesta tarefa.

**G5 atualizado: ✅** (9 ✅ / 0 ❌; AC7 provado por `test_a_transfer_or_an_ended_loan_does_not_offer_the_origin_row` :153-164, `test_a_loan_made_permanent_does_not_offer_the_origin_row` :166-183 e `test_an_ended_loan_gives_the_origin_row_back_without_the_return_day_rule` :185-200). m1-m6 inalterados (m2 segue: `:150` e `:199` ainda têm asserts sem valor). Veredito geral: **APROVADA**, com Q2 e m1-m6 para o dono/projetista.
