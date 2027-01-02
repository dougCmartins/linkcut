# Revisão independente — 0015 T13 ("Concluir" com pagamento: rota e Action)

Revisor: `linkcut-revisor` (contexto novo, sem o relatório de quem implementou).
Data: 02/01/2027 · Branch: `claude/rotina-linkcut-66eugc` · Gates desta revisão: **G5, G6, G10**.

Fonte da verdade: `docs/planos/caixa-diario/03-tarefas.md:560-642` (preâmbulo da Fase C e T13 inteira).
Tudo abaixo foi conferido no código e nos testes; os gates já rodados (`06-gates-tarefa-13.md`, `08-performance-tarefa-13.md`) entraram só como insumo.

> **Leia também o "Adendo do ciclo 1"**, no fim deste arquivo: os achados menores 1 e 2 foram corrigidos e duas mutações foram executadas. O veredito não mudou.

## Veredito

**APROVADA** — 13/13 ACs provados, 0 achados bloqueantes, 0 importantes, 4 menores (nenhum trava o fechamento). Depois do ciclo 1: **2 menores fechados**, restam 2 observações fora do código da T13.

| Gate | Resultado | Razão |
|---|---|---|
| G5 (fronteiras e padrão) | ✅ | A Action não importa nem cita `Domain\Cashier` (`CompleteAppointmentWithPayment.php:7-20`); os 4 arquivos do ADR 0005 item 2 estão fora do diff; ordem de travas agendamento → comanda → caixa provada por teste; Data no módulo certo, Envelope nos erros, código em inglês, AAA nos testes, Controller sem regra. |
| G6 (tenant e segurança) | ✅ | Escopo global de tenant nos 4 modelos do caminho; 404 em `:41` antes de qualquer escrita (`:44` é a primeira); `AssertCanActOnBooking` em `:42`, antes de comanda e pagamento; dinheiro cai na sessão da unidade (`FindOpenCashSession` escopado); rota autenticada, sem rota pública nem cache novo. |
| G10 (AC ↔ teste) | ✅ | 13 ACs, cada um com código e com caso de teste que cai se a regra sair (tabela abaixo). |

## G10 — um AC por linha

Execução conferida: `PaidCompletionTest` 35 passed / 212 assertions; `CompleteParityTest|CompleteAppointmentTest|CommissionOnCompleteTest|CompleteThroughTabTest|TabPaymentCashierTest|ArchitectureTest` 60 passed / 393 assertions; `QueryBudgetTest` 33 passed / 196 assertions (todos com `APP_LOCALE=pt_BR`).

Abreviações: `A` = `backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointmentWithPayment.php`, `T` = `backend/src/Domain/Orchestrator/CompleteAppointment/Tests/Feature/PaidCompletionTest.php`, `R` = `backend/src/Domain/Orchestrator/Tab/Actions/RecordTabPayment.php`.
As linhas de `T` nesta tabela são as do ciclo 0; depois do ciclo 1 tudo que vem **depois** de `T:171` desceu 2 linhas (ver adendo).

| AC | Código | Teste que prova (`arquivo › método`) | |
|---|---|---|---|
| AC50 | `A:39-72` (transação, comanda, restante, resposta); `R:51,61-73` (`cash_session_id`); `PaidCompletionData.php:16-22` | `T:62` › `test_cash_completion_records_the_payment_and_reaches_the_open_cash_session` — comanda `closed`, 1 pagamento `cash` = total, `cash_session_id` da sessão aberta (`T:81-84`), `cashier/current` sobe (`T:86-87`), `tab_id`/`payment_id` na resposta (`T:85`) | ✅ |
| AC51 | `A:54,65-71` (os três campos vêm do próprio `CompleteAppointment`, sem recálculo) | `T:98` › `test_ledger_rows_match_the_one_tap_completion` (4 data sets, `T:128-136`) | ✅ |
| AC52 | `R:61-65` (só `cash` procura sessão) | `T:139` › `test_pix_and_card_stay_out_of_the_cash_session` — método, tipo, bandeira, `cash_session_id` NULL e `cash_sales_in_cents` 0 (`T:158-163`) | ✅ |
| AC53 | `CompleteWithPaymentData.php:25-31` (`Required`, `RequiredIf`, `ProhibitedUnless`); valor nunca vem do corpo: `A:51-52,78-83` | `T:173` › `test_invalid_payment_is_rejected_and_nothing_changes` (13 data sets, `T:198-215`) — 11 recusas 422 com `[0,0,0,0]` e agendamento `confirmed` (`T:186-189`), mais 2 casos de `amount_in_cents` ignorado (`T:212-213`) | ✅ |
| AC54 | `R:67-71` (sem sessão aberta → NULL, sem erro); a Action não lê `cash_sessions` | `T:218` › `test_cash_without_open_session_completes_anyway` — unidade que nunca abriu e unidade que fechou; sessão fechada idêntica antes/depois (`T:247`) | ✅ |
| AC55 | `A:51-52` (`total − paid`, e `>= 1`) | `T:251` › `test_only_the_remainder_is_recorded` (2000 + 3000, `T:267`) e `T:279` › `test_paid_or_free_appointment_completes_without_a_new_payment` (3 data sets: paga, paga a mais, preço 0) | ✅ |
| AC56 | ordem literal: `A:41` (404) → `A:42` (403) → `A:46-48` e `A:54` (409); primeira escrita só em `A:44` | `T:323` › `test_refusals_match_the_one_tap_route_and_leave_nothing` (6 data sets, `T:349-385`) — o **mesmo** teste dispara a rota `complete` e a nova e exige status e `code` iguais (`T:338-343`), com contagens e sessão inalteradas (`T:344-345`) | ✅ |
| AC57 | `AssertCanActOnBooking.php:38-41`; `RedactMoneyForStaff.php:117-128` não trata `tab_id`/`payment_id` como dinheiro | `T:388` › `test_team_barber_completes_own_appointment_with_cash` — `price_in_cents`/`cost_in_cents` `null`, `tab_id`/`payment_id` preenchidos (`T:402-407`), dinheiro na sessão da unidade (`T:408-411`). Barbeiro sem `see_prices` por `ScheduleFixtures.php:88-93` | ✅ |
| AC58 | `A:51-52` (depois do `reopen` o restante é 0) e `A:46-48` | `T:415` › `test_reopen_keeps_the_payment_and_completing_again_does_not_duplicate_it` — 1 pagamento com o mesmo id/valor/sessão (`T:433,436`), `payment_id` null na 2ª (`T:434`), 409 pela rota de um toque (`T:435`), sessão igual (`T:438`) | ✅ |
| AC59 | trava em `A:41`; `R:42` (comanda) e `R:67` (caixa) | `T:442` › `test_booking_is_locked_before_the_tab_and_the_cash_session` e `T:471` › `test_ten_calls_leave_one_payment` | ✅ |
| AC60 | escopo de tenant em `BookingRequest.php:16`, `Tab.php:15`, `TabPayment.php:17`, `CashSession.php:16`; `FindOpenCashSession.php:15-24` sem `tenant_id` explícito (vem do escopo) | `T:493` › `test_payments_stay_in_the_booking_tenant` — sessões diferentes (`T:511`), cada pagamento com a sessão da própria unidade (`T:516-519`), `[1,1,1,1]` em cada tenant (`T:520`); mais `T:352-358` (outro tenant → 404) | ✅ |
| AC61 | `git status --short`: só 3 arquivos modificados, nenhum dos 4; `A:7-20` sem `Domain\Cashier` | suítes existentes re-rodadas sem alterar assert algum + `ArchitectureTest` PASS (`tests/Feature/ArchitectureTest.php`) | ✅ |
| AC62 | `R:61-73` (a consulta extra é só do `cash`) | `backend/tests/Feature/QueryBudgetTest.php:679` › `test_paid_completion_in_cash_costs_one_query_more_than_in_pix` — `assertSame($counts[0] + 1, $counts[1])` (`:708`) e prova de que só o `cash` tem sessão (`:705-707`) | ✅ |

**Contagem: 13 ✅ / 0 ❌.**

### Como o AC51 compara (pedido expresso)
`T:108-111` roda a rota `complete` do **mesmo** agendamento dentro de `rolledBack()` (`T:575-583`, `DB::beginTransaction`/`rollBack`, técnica do `CompleteParityTest`) e guarda duas coisas: o JSON da resposta e `ledgerOf($booking)` (`T:566-572`), que faz `DB::table('revenue_entries')->where('booking_request_id', …)->sole(self::REVENUE_COLUMNS)` e o mesmo em `commission_entries` com `self::COMMISSION_COLUMNS` — exatamente as 6 colunas de receita e as 5 de comissão do AC51 (`T:51-53`), sem ids. Depois do rollback a rota nova roda e `T:119` faz `assertSame` dos dois arrays. É igualdade de verdade (valor e tipo, coluna a coluna), com o mesmo agendamento, a mesma hora congelada e o mesmo barbeiro; cobre 1 e 2 serviços, preço congelado abaixo do catálogo e preço ímpar (9999, que exercita o rateio de centavos), com regra de comissão criada em `T:103-105`. A resposta é comparada em `T:120-123`.

### Como o AC59 prova ordem (pedido expresso)
**Prova ordem, não só nível.** `recordStatements()` (`T:642-672`) troca a gramática do SQLite por uma que compila `lockForUpdate` como o comentário `/* for update */` (`T:653-656`), escuta `QueryExecuted` e guarda `sql` + `transactionLevel`. `locks()` (`T:624-634`) fica só com os `select` marcados e extrai a tabela. `T:458-463` reduz a lista a `array_unique` → `array_intersect` e compara com `['booking_requests', 'tabs', 'cash_sessions']`: isso afirma que a **primeira** trava de cada tabela aparece nessa ordem; inverter comanda e agendamento, ou nunca travar o caixa, faz o `assertSame` cair. O nível de transação é asserção **adicional** (`T:465-466`): a primeira trava está em `outerLevel + 1`, ou seja, na transação que a própria Action abre, e nenhuma trava ficou fora dela — se a trava de `A:41` sumisse, a primeira passaria a ser a de `R:40`, dentro do savepoint do `RecordTabPayment`, em `outerLevel + 2`, e o teste cairia. A gramática e o listener são devolvidos no `finally` (`T:665-669`), com `assertSame` de controle em `T:467`; é o mesmo padrão de 7 outros testes do repositório.

### Os testes caem mesmo se a guarda sair? (pedido expresso)
- **AC55**: trocar `A:51` por `$remainder = $tab->total_in_cents` grava 5000 em vez de 3000 e `T:267` cai (`assertSame([2_000, 3_000], …)`). Tirar o `>= 1` de `A:52` manda `amount_in_cents = 0` ou negativo ao `StoreTabPayment`, que lança `InvalidArgumentException` (`backend/src/Domain/Sales/Actions/StoreTabPayment.php:45-47`); essa exceção **não** tem render próprio em `backend/bootstrap/app.php:103-129`, logo vira 500 e `T:297` (`assertSuccessful`) cai. Guarda real nas duas metades. *(Confirmado por mutação executada no ciclo 1.)*
- **AC58**: a mesma mutação de `A:51` faz a 2ª conclusão gravar outro pagamento e `T:434,436` caem.
- **AC53**: a Action nem tem por onde confiar no cliente — `CompleteWithPaymentData` não declara `amount_in_cents` (`CompleteWithPaymentData.php:24-31`) e `A:82` passa `$amountInCents`, que vem de `A:51`. Se as regras condicionais da Data saíssem, os casos `cash with a card kind`, `pix with a card brand` e `card without kind` passariam a ser recusados só lá embaixo, pelo `StoreTabPayment.php:49-59` → 500, e `T:186` (`assertStatus(422)`) cairia. Ou seja, o teste prova que a recusa é **pela Data**, não por efeito colateral. *(Refinado no ciclo 1: `card without kind` é do `RequiredIf`, não do `ProhibitedUnless`.)*
- **AC57 / `RedactMoneyForStaff`**: `isMoneyKey` (`backend/app/Http/Middleware/RedactMoneyForStaff.php:117-128`) continua pegando `_in_cents`, `price` e `cost` e **não** pega `tab_id` nem `payment_id` (nenhuma das 7 marcas bate). O middleware não foi tocado e a rota nova não entrou na `ALLOWED_PATHS` (`:34-41`), que é o correto: sem `see_prices` o dinheiro some, os ids ficam. `T:402-407` prova as duas metades na mesma resposta.

## G5 — fronteiras

- **ADR 0005, item 1**: `CompleteAppointmentWithPayment.php:7-20` não tem `use Domain\Cashier`; o `cash_session_id` é decidido em `RecordTabPayment.php:51,61-73`. A Action não passa nem lê sessão.
- **ADR 0005, item 2**: `git status --short` lista apenas `Controllers/CompleteAppointmentController.php`, `Routes/api.php` e `tests/Feature/QueryBudgetTest.php` como modificados. `CompleteAppointment.php`, `ReopenAppointment.php`, `CloseTab.php` e `ReopenTab.php` estão fora do diff; os três primeiros arquivos novos e o teste são acréscimos.
- **ADR 0005, item 4**: ordem agendamento → comanda → caixa, provada acima.
- **ADR 0004, D5**: `Routes/api.php:9` (rota `complete`) intacta; o `complete` devolve o mesmo `CompletedAppointmentData` e a T13 não lhe acrescentou passo nem consulta.
- **Padrão do projeto**: identificadores, comentários, log (`A:56`) e nomes de teste em inglês; nenhum texto de UI novo (nada a fazer no i18n); `CompleteWithPaymentData`/`PaidCompletionData` dentro de `…/CompleteAppointment/Data/`; erros pelo envelope de `bootstrap/app.php:103-110` (os testes conferem `code`); Controller (`CompleteAppointmentController.php:27-33`) só valida o id e delega; testes com Arrange/Act/Assert marcados.
- **Fronteira de teste**: `T:8,12` importam `Domain\Cashier\Models\CashSession` e `Orchestrator\Cashier\Tests\Concerns\CashierFixtures`; o `ArchitectureTest` ignora `/Tests/` (`tests/Feature/ArchitectureTest.php:68`) e o padrão já existe em 9 outros testes do `Orchestrator`. Sem problema.
- **Reaproveitamento sem edição**: `OpenTabForBooking` (devolve a existente, `:40-43`), `AssertCanActOnBooking`, `RecordTabPayment`, `TabData` (`total_in_cents`/`paid_in_cents`) foram usados como estão.
- **Risco de divergência de total conferido**: o restante sai do total **ao vivo** (`TabData.php:84,97`), que usa `TabTotals::compute($itemRows, $tab->discount_in_cents)`; o fechamento congela com a mesma chamada e os mesmos argumentos (`src/Domain/Sales/Actions/SealTab.php:46`). Não há como o valor cobrado divergir do total congelado. Sem achado.

## G6 — tenant e segurança

- **404 antes de escrita**: `A:41` é a primeira instrução do `handle`; a primeira escrita é `A:44`. O `find` passa pelo escopo global (`BookingRequest.php:9,16`), então agendamento de outro tenant é 404. Provado por `T:352-358` com contagens inalteradas (`T:344`).
- **403 no servidor, antes de comanda e pagamento**: `A:42` chama `AssertCanActOnBooking`, que em `AssertCanActOnBooking.php:34-41` libera a dona e exige, para o barbeiro, staff do tenant corrente **e** dono do agendamento. Provado por `T:359-365` (403 `BOOKING_FORBIDDEN`, nada gravado).
- **Ordem 404 → 403 → 409 igual à do `complete`**: estruturalmente idêntica (`A:41-54` vs `CompleteAppointment.php:38-45`) e provada caso a caso pelo mesmo teste, que bate as duas rotas lado a lado (`T:334-343`).
- **Caixa da unidade certa**: `FindOpenCashSession.php:15-24` consulta `CashSession` com o escopo de tenant (`CashSession.php:16`); `T:516-523` prova que cada tenant fica com a sua sessão e o seu valor em `cashier/current`.
- **401**: rota no grupo `auth:api` (`Routes/api.php:8`), provado por `T:378-383`.
- Sem rota pública nova, sem `throttle` novo a exigir (paridade com `complete`), sem cache público, sem segredo no código, sem migração.

## Achados

### Bloqueantes
Nenhum.

### Importantes
Nenhum.

### Menores

1. **`…/Tests/Feature/PaidCompletionTest.php:486`** — `assertSame([$statuses[0], ...array_fill(0, 9, 409)], $statuses)` usa o status observado da 1ª chamada como a própria expectativa: essa posição não pode falhar. Na prática o AC continua guardado pelas linhas seguintes (`T:487` exigiria `[1,1,1,1]` e `T:488` estouraria com a lista vazia se a 1ª chamada tivesse falhado), então não é bloqueante. **Conserto:** fixar o valor esperado (`[200, ...array_fill(0, 9, 409)]`) ou acrescentar `assertLessThan(300, $statuses[0])`. → **FECHADO no ciclo 1** (com 201, não 200; ver adendo).
2. **`…/Tests/Feature/PaidCompletionTest.php:186`** — as 11 recusas do AC53 conferem só `assertStatus(422)`; o envelope (`code = VALIDATION_FAILED`, `bootstrap/app.php:100`) e o campo que falhou não são asseverados, então uma regra colocada no campo errado (p. ex. `card_brand` recusando quando quem deveria recusar era `card_kind`) passaria. **Conserto:** acrescentar `->assertJsonPath('code', 'VALIDATION_FAILED')` e, nos casos de cartão, o campo esperado em `errors`. → **FECHADO no ciclo 1.**
3. **`…/StaffAgenda/Actions/AssertCanActOnBooking.php:39` vs `…/CompleteAppointment/Actions/CompleteAppointment.php:66`** — o plano (`03-tarefas.md:604`) diz que as duas regras são "a mesma"; não são literalmente: a nova confere também `own->tenant_id !== currentTenant->id()`, que a do `complete` não confere. A diferença é **mais** restritiva, não menos, e não muda nenhum status dos ACs (provado pela paridade de `T:338-343`), mas vale registrar para quem for unificar as duas depois. → **aberto** (observação; arquivo fora do escopo da T13).
4. **`docs/planos/caixa-diario/03-tarefas.md:582`** — o cabeçalho da T13 continua `⏳`. Ajuste de quadro, do orquestrador, não do implementador. → **aberto** (quadro).

## Mutações que eu gostaria de ver executadas

Nenhuma é necessária para o veredito: as quatro guardas suspeitas (AC53, AC55, AC58, AC59) foram rastreadas até a linha que faz o teste cair, incluindo o caminho do 500 via `StoreTabPayment.php:45-47` + `bootstrap/app.php:103-129`. Se o orquestrador quiser prova executada, as três de melhor retorno, em `backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointmentWithPayment.php`, são:

1. `:51` → `$remainder = $tab->total_in_cents;` (esperado: cair `test_only_the_remainder_is_recorded` e `test_reopen_keeps_the_payment_and_completing_again_does_not_duplicate_it`). → **não executada.**
2. `:52` → `$paymentId = $this->pay($tab->id, $remainder, $payment);` sem a guarda (esperado: cair os 3 data sets de `test_paid_or_free_appointment_completes_without_a_new_payment` com 500). → **executada no ciclo 1: caíram 4, não 3.**
3. `:41` → remover `lockForUpdate()` (esperado: cair `test_booking_is_locked_before_the_tab_and_the_cash_session` pelo nível da 1ª trava). → **não executada.**

E uma na Data, `…/Data/CompleteWithPaymentData.php:27-30`: tirar `ProhibitedUnless` (esperado: cair os 4 data sets `cash/pix with a card kind/brand` com 500 em vez de 422). → **executada no ciclo 1: 4 casos, como previsto.**

## Não verificado

- **Concorrência real**: o teste do AC59 roda em SQLite e prova **quais linhas são pedidas com trava e em que ordem**, não que duas conexões esperem uma pela outra. É a limitação assumida do padrão (comentário em `T:637-639`) e vale para os outros 7 testes do repositório que usam a técnica.
- **Orçamento de consultas por número de serviços**: o AC62 só compara `cash` contra `pix` com 1 serviço. Nada no plano nem no diff mede o crescimento da rota nova com 2+ serviços; o teto de 15 do ADR 0004 vale para o `CloseTab`, que não mudou. Fora do escopo da T13.
- **Comportamento do `RedactMoneyForStaff` com `commissionView() === Full`** nesta rota: a URI nova não está em `ALLOWED_PATHS`, então o ramo de `:63` nunca dispara aqui. Não testado, e não precisa ser.
- **Front (T14)**, telas e i18n: fora do escopo.
- **G1, G2, G3, G4, G7, G8, G9**: aceitos como insumo de `06-gates-tarefa-13.md` e `08-performance-tarefa-13.md`; re-rodei por conta própria apenas `PaidCompletionTest`, as 5 suítes do AC61, `ArchitectureTest` e `QueryBudgetTest` (todas verdes). Não re-rodei a suíte inteira nem o `pint`.
- `.env` e segredos: não abertos, por regra.

---

# Adendo do ciclo 1 (02/01/2027)

Pedido: conferir o estado final depois das correções dos menores 1 e 2 e das duas mutações executadas, e dizer se o veredito muda.
Conferido no disco, não no resumo recebido. `git status --short` continua com 3 arquivos modificados e 4 arquivos novos de código; o único arquivo de código tocado no ciclo foi `backend/src/Domain/Orchestrator/CompleteAppointment/Tests/Feature/PaidCompletionTest.php` (673 → 675 linhas). A Action e a Data voltaram ao conteúdo do ciclo 0 (reli `CompleteAppointmentWithPayment.php` e `CompleteWithPaymentData.php`: `:52` tem a guarda `$remainder >= 1` e `:27,29` têm `ProhibitedUnless`).

## 1. O veredito muda?

**Não: segue APROVADA.** Fica melhor do que estava — dois asserts antes frouxos agora mordem, e duas das mutações que eu pedi foram executadas e bateram (uma delas melhor do que eu previra). Continuam 13/13 ACs, 0 bloqueantes, 0 importantes; dos 4 menores, **2 fechados** e 2 abertos que não são código da T13 (menor 3 é um arquivo que a tarefa não toca; menor 4 é o marcador `⏳` do quadro).

Execução minha, estado final: `--filter='PaidCompletionTest|CompleteParityTest|CompleteAppointmentTest|CommissionOnCompleteTest|CompleteThroughTabTest|TabPaymentCashierTest|QueryBudgetTest|ArchitectureTest'` → **128 passed (823 assertions)**, 0 falhas, com `APP_LOCALE=pt_BR`. Bate com o que foi relatado.

## 2. Os asserts novos estão corretos?

**`PaidCompletionTest.php:488`** — `$this->assertSame([201, ...array_fill(0, 9, 409)], $statuses)`. **Correto, e o 201 é que está certo: a minha sugestão de 200 estava errada.** Fonte conferida: `backend/vendor/spatie/laravel-data/src/Concerns/ResponsableData.php:66-68` — `calculateResponseStatus()` devolve `Response::HTTP_CREATED` quando `$request->isMethod(POST)` e `HTTP_OK` caso contrário; o controller devolve um `Data` (`CompleteAppointmentController.php:27-33`), que é respondido por esse trait, e a rota é `POST` (`Routes/api.php:10`). Com 200 o teste falharia na 1ª posição.
Não falha por motivo errado nem passa por motivo errado: agora a 1ª chamada tem expectativa fixa, e as 9 seguintes continuam presas ao 409. Pinar o 201 amarra um detalhe do pacote, mas é o mesmo 201 da rota `complete` (mesmo caminho de resposta), então, se um dia ele mudar, é contrato de API mudando e é bom que um teste aponte. Fortalece de verdade: sem ele, um 500 na 1ª chamada passava batido na linha `:488` (só seria pego de lado por `:489-490`).

**`PaidCompletionTest.php:187-188`** — `assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED')` e `assertSame([$invalidField], array_keys($response->json('errors')))`, com o campo esperado em cada um dos 11 data sets de recusa (`:203-213`) e o parâmetro novo em `:174` com docblock em `:171`. **Correto, e sem risco de falhar por motivo errado:** o envelope sempre traz a chave `errors` (valor padrão `[]` em `bootstrap/app.php:29,35`), então `array_keys($response->json('errors'))` nunca recebe `null` — nada de `TypeError` disfarçado de falha. O `code = VALIDATION_FAILED` vem de `bootstrap/app.php:100`, o mesmo render de `ValidationException`, então o assert prova que a recusa é da camada de validação e não de um `DomainException` qualquer que por acaso devolvesse 422.
Fortalece em dois pontos: (a) prende a recusa ao envelope certo; (b) `assertSame` sobre `array_keys` exige **exatamente um** campo, então uma regra posta no campo errado (p. ex. `card_brand` recusando "cash with a card kind") passa a cair, que era justamente o buraco do menor 2. Também é à prova de esquecimento: `$invalidField` tem `null` como padrão (`:174`), logo um data set de recusa novo sem o 3º argumento cai com `[null] !== ['…']` em vez de passar calado.
Resta (declarado por quem corrigiu) que **o nome da regra não é conferido**: `prohibited_unless` e `required_if` apontam para o mesmo campo, então o assert não distingue os dois. Isso não é achado, porque a mutação executada cobriu exatamente esse eixo (item 3 abaixo). Registro como limite conhecido.

## 3. Os achados 1 e 2 estão fechados?

**Sim, os dois.** Menor 1 fechado em `:488` (com 201). Menor 2 fechado em `:187-188` + `:203-213`, e **além** do que eu pedi: eu sugerira o campo só nos casos de cartão, e eles estenderam aos 3 casos de `method` (`:203-205`). Nada a reabrir.

## 4. As mutações provam o que eu afirmei por leitura?

- **Guarda do restante (`CompleteAppointmentWithPayment.php:52`, pagar sempre)** — provou, e com uma correção minha: caíram **4** casos, não 3. Eu tinha listado, na seção "Mutações", só os 3 data sets de `test_paid_or_free_appointment_completes_without_a_new_payment` (`:299`); caiu também `test_reopen_keeps_the_payment_and_completing_again_does_not_duplicate_it` (`:436`), porque depois do `reopen` o restante também é 0 e o `StoreTabPayment` recusa `amount_in_cents = 0`. Minha enumeração estava **incompleta, não errada** — no corpo do parecer eu já dizia que a mutação de `:51` derruba o teste do AC58; o que eu não tinha notado é que a guarda `>= 1` de `:52` é igualmente carregada pelo AC58. Efeito prático: o AC58 tem **duas** guardas independentes, e a prova do AC55 ficou mais forte do que eu afirmei. A mensagem (`InvalidArgumentException: Payment amount must be at least 1 cent. in Sales/Actions/StoreTabPayment.php:46` → 500) é exatamente o caminho que eu tinha rastreado por leitura (`StoreTabPayment.php:45-47` + ausência de render em `bootstrap/app.php:103-129`).
- **`ProhibitedUnless` da Data (`CompleteWithPaymentData.php:27,29`)** — provou, 4 casos, como eu previra: `cash/pix` com tipo ou bandeira viram 500 (`Only card payments may set brand and kind.`, `StoreTabPayment.php:58`) em vez de 422. O `card without kind` não cair está **certo** e refina uma frase minha: na seção "Os testes caem…" eu juntei `card without kind` no mesmo bolo, o que só valeria se as regras condicionais saíssem **todas**; como a mutação tirou só o `ProhibitedUnless`, quem segura aquele caso é o `RequiredIf` (`CompleteWithPaymentData.php:27`), que seguiu no lugar. Em resumo: as duas famílias de regra são carregadas, cada uma pelos seus casos, e isso agora está demonstrado e não só lido.

## 5. O que a mudança no teste pode ter quebrado

**Nada.** Conferido:
- Os 13 métodos de teste continuam lá e com os mesmos nomes (`:62, :98, :139, :174, :220, :253, :281, :325, :390, :417, :444, :473, :495`) — nenhum sumiu, nenhum renomeado.
- Nenhum assert antigo foi perdido: em `:186-192` os dois asserts originais (`rowCounts` `[0,0,0,0]` e agendamento `confirmed`) seguem intactos, com os novos **acrescentados** antes; em `:488` o que havia era uma única linha, substituída por uma versão mais estrita da mesma asserção; `:489-491` inalteradas. Reli também `:60-89` (AC50) e `:415-441` (AC58) e estão caractere por caractere como no ciclo 0, só deslocadas em +2 linhas.
- Os 2 data sets de sucesso (`:214-215`) continuam com 2 argumentos; como `$invalidField` tem padrão `null` (`:174`) e só é usado no ramo da recusa (`:188`), não há risco de `ArgumentCountError`.
- Nenhum arquivo de código de produção mudou: o diff segue com os mesmos 47 acréscimos em 3 arquivos (`git diff --stat`), e os arquivos novos da Action e das Data voltaram ao estado revisado.
- Fora do arquivo: as suítes do AC61, `QueryBudgetTest` e `ArchitectureTest` seguem verdes na mesma execução (128 passed). `pint --dirty` passed foi relatado; não re-rodei.

## 6. Achados novos

**Nenhum** — nem bloqueante, nem importante, nem menor. Duas observações sem ação:
- `PaidCompletionTest.php:188` não confere o **nome** da regra que falhou (só o campo). Coberto pela mutação do `ProhibitedUnless`; não vale mais assert.
- `PaidCompletionTest.php:488` prende o 201 de `vendor/spatie/laravel-data/src/Concerns/ResponsableData.php:68`. É o contrato atual de todo POST que devolve `Data` no projeto, inclusive a rota `complete`; se mudar, é bom que caia.

Seguem abertos, do ciclo 0, os menores 3 (`AssertCanActOnBooking.php:39` vs `CompleteAppointment.php:66` — divergência de regra só na descrição do plano, `03-tarefas.md:604`) e 4 (`03-tarefas.md:582`, marcador `⏳`). Nenhum dos dois é código desta tarefa.
