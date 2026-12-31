# Caixa diário — implementação da T11b ("Fora do caixa" respeita a R6 no caixa reaberto)

Data: 2026-12-31 · Só backend · Decisão: `09-decisao-r6-r7-t11b.md` (A, rotina, revisável). Sem commit.
Caminhos: `B/` = `backend/src/Domain/`.

## Arquivos
- `B/Sales/Support/UnassignedCashPayments.php:21,29`: `bool $onlyThatDate`; `=` se verdadeiro, `>=` se falso. Único lugar da condição.
- `B/Sales/Actions/SummarizeUnassignedCashPayments.php` e `AttachUnassignedCashPayments.php`: recebem e repassam o booleano.
- `B/Orchestrator/Cashier/Actions/ShowCurrentCashier.php:53`: passa `$open->reopened_at !== null`.
- `B/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php`: idem, e `reopened` no log `cashier_unassigned_cash_included`.
- `B/Orchestrator/Cashier/Tests/Feature/CashierUnassignedTest.php`: dois testes novos, um helper de arranjo e o docblock. Nenhum assert existente mudou.

O fixture `cashSession()` aceitou `reopened_at` (está no `fillable`, `B/Cashier/Models/CashSession.php`); não foi preciso reabrir pela rota.

## Prova de que os testes caem
Cada chamador passou `false` no lugar do booleano, um por vez, e foi restaurado (conferido com `cmp`).

1. `ShowCurrentCashier` com `false` — `test_reopened_session_reports_only_the_cash_of_its_own_date`, `CashierUnassignedTest.php:172`:
```
Failed asserting that two arrays are identical.
-    'total_in_cents' => 3000,
-    'count' => 1,
+    'total_in_cents' => 7000,
+    'count' => 3,
```
O teste de inclusão também falha neste caso, porque a resposta do POST passa pelo mesmo resumo (`total_in_cents` 4000, `count` 2 onde se esperava 0 e 0).

2. `IncludeUnassignedCashPayments` com `false` — só `test_reopened_session_includes_only_the_cash_of_its_own_date` falha, `CashierUnassignedTest.php:187`:
```
Failed asserting that 7000 is identical to 3000.
```

## Comando
`vendor/bin/pint --test`: passou. `php artisan test --filter='CashierUnassignedTest|CashierCurrentTest|CashierIsolationTest|CashierPermissionTest|TabPaymentCashierTest|QueryBudgetTest|ArchitectureTest'`: 77 testes, 439 asserções, 0 falhas.

## Depois da revisão independente (2 menores)
- Docblock de `B/Orchestrator/Cashier/Actions/ShowCurrentCashier.php:43-47` quebrado em linhas.
- `B/Orchestrator/Cashier/Tests/Feature/CashierUnassignedTest.php`: dois testes novos para o caixa reaberto de hoje, `test_reopened_session_of_today_still_reports_and_takes_the_cash_of_today` e `test_reopened_session_of_today_leaves_the_cash_dated_ahead_outside`. Nenhum assert existente mudou.

Prova, uma linha de produção desfeita por vez e restaurada (conferido com `cmp`):

| Linha desfeita | Falha |
|---|---|
| `B/Sales/Support/UnassignedCashPayments.php:29`, `=` vira `>` | teste "still", `CashierUnassignedTest.php:216`: `total_in_cents` 0 e `count` 0, esperado 3000 e 1 |
| `B/Sales/Actions/AttachUnassignedCashPayments.php`, a ligação exclui o próprio dia | teste "still", `:218`: `Failed asserting that 0 is identical to 3000.` |
| `ShowCurrentCashier.php` passa `false` | teste "leaves", `:239`: `total_in_cents` 1500 e `count` 1, esperado 0 e 0 |
| `IncludeUnassignedCashPayments.php` passa `false` | teste "leaves", `:241`: `Failed asserting that 1500 is identical to 0.` |

Resultado final do mesmo comando: pint passou; 79 passed (450 assertions).

## Não verificado
- Suíte completa (é do `linkcut-verificador`).
- MySQL: os testes rodaram só no ambiente de teste local.
- O passo 5 do plano cita `06-gates-tarefa-11b.md` para anotar a falha; ela foi anotada aqui, a pedido, e o `06` não foi criado.
