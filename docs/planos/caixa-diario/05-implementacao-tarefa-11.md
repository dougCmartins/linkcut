# T11 — Fora do caixa e vendas em dinheiro no detalhe (implementação)

Decisão 0015, Fase B. Executada em 2026-12-31 pelo `linkcut-implementador`. Backend apenas (o front é a T12).
ACs cobertos: AC44 e AC45. Base: T10 (`267050e`), ADR 0005 (itens 1 e 4), R7 e R11 da spec.

## Arquivos

Novos:
- `backend/src/Domain/Sales/Data/CashPaymentData.php` — uma venda em dinheiro (`id`, `tab_id`, `client_name`, `amount_in_cents`, `paid_at`).
- `backend/src/Domain/Sales/Support/UnassignedCashPayments.php` — a consulta única do "fora do caixa" (`cash`, sem caixa, `tabs.date >= $fromDate`, join carregando o tenant).
- `backend/src/Domain/Sales/Actions/ListCashPaymentsBySession.php` — as vendas em dinheiro de um caixa, mais novas primeiro, em 1 consulta.
- `backend/src/Domain/Sales/Actions/SummarizeUnassignedCashPayments.php` — total e quantidade fora do caixa (1 consulta).
- `backend/src/Domain/Sales/Actions/AttachUnassignedCashPayments.php` — liga em **dois passos**: lê os ids e depois `UPDATE ... where id in (...)`, sem subconsulta em `tabs` (R11; ADR 0005, item 4).
- `backend/src/Domain/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php` — trava o caixa aberto, liga e devolve `CashierData`; sem caixa aberto, 409 `CASH_SESSION_NOT_OPEN`.
- `backend/src/Domain/Orchestrator/Cashier/Data/UnassignedCashData.php`, `Data/CashPaymentLineData.php`.
- `backend/src/Domain/Orchestrator/Cashier/Tests/Feature/CashierUnassignedTest.php`.

Editados:
- `Data/CashierData.php` (+`unassigned`), `Data/CashierSessionData.php` (+`cash_payments`, nulo fora do detalhe).
- `Actions/ShowCurrentCashier.php` (resumo do fora do caixa), `Actions/PresentCashierSession.php` (parâmetro `withCashSales`), `Actions/ShowCashSessionDetail.php` (pede a lista).
- `Controllers/CashierController.php` e `Routes/api.php` (`POST cashier/current/include-unassigned`).
- Testes: `CashierUnassignedTest` (novo), `CashierHistoryTest`, `CashierPermissionTest`, `CashierIsolationTest`, `CashierCurrentTest`, `backend/tests/Feature/QueryBudgetTest.php`.

## Provas
- AC44: `CashierUnassignedTest::test_unassigned_cash_is_reported`, `::test_include_attaches_once`, `::test_include_skips_other_methods_dates_and_tenants` (+ `::test_include_without_an_open_session_is_refused`).
- AC45: `CashierHistoryTest::test_detail_lists_the_cash_sales`; `QueryBudgetTest::test_cashier_detail_takes_the_same_queries_whatever_the_sales`.
- Permissão e isolamento: rota nova no provedor de `CashierPermissionTest`; `CashierIsolationTest::test_including_unassigned_cash_keeps_the_other_tenant_out`.
- AC24 segue verde (`QueryBudgetTest`, 30 testes).

## Decidido pela rotina (revisável)
1. `cash_payments` só vem no detalhe (`GET cashier/sessions/{id}`); em `cashier/current` e nas listas vem `null`, como `movements` nas listas. A spec só pede a lista no detalhe (AC45, seção 7).
2. Sem caixa aberto, `unassigned` é `{total_in_cents: 0, count: 0}` e nenhuma consulta é feita: não há data de referência para contar nem caixa que possa receber.
3. `POST cashier/current/include-unassigned` sem caixa aberto devolve 409 `CASH_SESSION_NOT_OPEN` (mesmo código de `POST current/movements`).
4. As vendas em dinheiro vêm das mais novas para as mais antigas, como os movimentos.
5. `Sales/Support/UnassignedCashPayments` (fora da lista de arquivos do plano) guarda a consulta usada pelo resumo e pela ligação, para os dois nunca divergirem.
6. `CashierCurrentTest` entrou na tarefa (dois `assertExactJson` de `cashier/current` ganharam a chave `unassigned`).
7. Em `CashierHistoryTest::test_detail_of_a_closed_session_uses_the_recorded_values`, o `assertExactJson` virou comparação sem a chave `cash_payments` mais dois asserts da lista: os valores gravados continuam intactos e a lista, lida ao vivo das comandas, enxerga o pagamento ligado depois do fechamento.

## Correções da revisão (31/12, 4 achados)
1. (importante) `Sales/Actions/AttachUnassignedCashPayments.php:33` — o `UPDATE` voltou a ter `whereNull('cash_session_id')`, a defesa que a spec pede literalmente (`02-spec.md:162`), além do casamento por id.
2. (menor) `CashierUnassignedTest::test_the_session_is_locked_and_no_tab_is` — teste novo no padrão de `CashierCloseTest.php:184-219`: prova que só `cash_sessions` é lido com trava (dentro da transação do fluxo), que nenhuma leitura de `tabs` pede trava e que o `UPDATE` sai sem subconsulta nem `tabs`, com `id in (…)` e `cash_session_id is null`. O SQL é casado por `\b` (sem aspas), para valer em SQLite e em MySQL — a lição da T10.
3. (menor) `IncludeUnassignedCashPayments.php:37` — o log virou `cashier_unassigned_cash_included`, no prefixo `cashier_*` do módulo.
4. (menor) `PresentCashierSession.php:39` — o docblock dizia "one by one"; a leitura é de 1 consulta.

Cada correção foi provada desfazendo-a: sem o `whereNull`, sem a trava do caixa, com `lockForUpdate` nas comandas e com o `UPDATE` em um passo só (subconsulta em `tabs`), o teste do achado 2 cai; refeitas, passa. As correções 3 e 4 são texto e não têm teste a derrubar.

## Não verificado
- MySQL (a suíte roda em SQLite): a espera real da trava do caixa durante a inclusão.
- Front: nada foi tocado em `frontend/` (é a T12); o tipo de `CashierData` no front ainda não tem `unassigned`.
