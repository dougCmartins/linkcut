# Gates da tarefa 11c (comanda)

## Base antes da T11c

Medido em 01/01/2027, no commit `d470640`, com SQLite em memória (`backend/phpunit.xml`). Só consultas; k6 e Lighthouse fora desta rodada.

Cenário de 20 itens = 1 serviço + 19 produtos, sem regra de comissão. Conta só a chamada de `CloseTab::handle`.

| Cenário | Consultas hoje | Teto | Folga |
|---|---|---|---|
| Sem desconto (`QueryBudgetTest.php:504`) | 15 | 15 | 0 |
| Barbeiro reatribuído (`QueryBudgetTest.php:525`) | 15 | 15 | 0 |
| Desconto de 10% | 16 | 15 | -1 |
| Desconto de 1000 centavos | 16 | 15 | -1 |
| Desconto de 10%, produtos de preços distintos | 16 | 15 | -1 |
| Reatribuído com desconto de 10% | 16 | 15 | -1 |

O teto das linhas com desconto é o do ADR 0004; nenhum teste o aplica hoje ao `CloseTab` com desconto.

### Suíte

`cd backend && php artisan test --filter=QueryBudgetTest`: 30 testes, 0 falhas, 180 asserções.

### Como os números foram obtidos

A saída da suíte não imprime as contagens. Foi usada uma sonda temporária fora do repositório (`TmpBudgetProbeTest.php`, no scratchpad): cópia do `QueryBudgetTest.php`, com a classe renomeada e um teste a mais que repete o cenário, aplica o desconto por `ApplyTabDiscount` no Arrange e registra o SQL com `DB::listen` em volta de `CloseTab::handle`.

Comando: `vendor/bin/phpunit -c phpunit.xml --filter test_probe <scratchpad>/TmpBudgetProbeTest.php` (6 testes, OK). A sonda foi apagada depois.

Não há teste existente que meça o `CloseTab` com desconto. O `TabItemPricingTest::test_the_discount_split_costs_the_same_for_five_or_twenty_items` (`backend/src/Domain/Sales/Tests/Feature/TabItemPricingTest.php:252`, auxiliar em `:617`) compara 5 e 20 itens medindo o selamento, não o `CloseTab`.

### O que compõe o número

- A única consulta a mais com desconto é o `insert into tab_items` em lote (posição 9 das 16), de `backend/src/Domain/Sales/Actions/SealTab.php:154`.
- Há duas leituras de `booking_requests` por id com o mesmo SQL (posições 4 e 6 das 15). O SQLite não mostra a cláusula de trava, então o SQL medido não distingue uma leitura travada de uma comum.

### Comparação com a 0012 T11

Sem divergência: `06-gates-tarefa-11.md` registra 15 sem desconto e 16 com desconto.

### Estado do repositório

`QueryBudgetTest.php` intocado (`sha256sum -c` OK antes e depois; `git diff --stat` vazio). O único arquivo novo é este.

## Depois da T11c

Medido em 01/01/2027 sobre o commit `016067e` com o diff da T11c ainda não commitado (`ChangeBookingStatus.php`, `MarkBookingRequestCompleted.php`, `QueryBudgetTest.php`), SQLite em memória. Mesmos seis cenários, só `CloseTab::handle`. Só consultas; k6 e Lighthouse fora desta rodada.

| Cenário | Base | Medido | Esperado | Teto | Folga |
|---|---|---|---|---|---|
| Sem desconto (`QueryBudgetTest.php:506`) | 15 | 14 | 14 | 15 | 1 |
| Barbeiro reatribuído (`QueryBudgetTest.php:527`) | 15 | 14 | 14 | 15 | 1 |
| Desconto de 10% | 16 | 15 | 15 | 15 | 0 |
| Desconto de 1000 centavos | 16 | 15 | 15 | 15 | 0 |
| Desconto de 10%, produtos de preços distintos | 16 | 15 | 15 | 15 | 0 |
| Reatribuído com desconto de 10% | 16 | 15 | 15 | 15 | 0 |

Sem divergência com o esperado. As linhas `:504` e `:525` da base passaram a ser `:506` e `:527` (dois `use` novos no arquivo).

### Suíte

`cd backend && php artisan test --filter=QueryBudgetTest`: 32 testes, 0 falhas, 189 asserções.

### Como os números foram obtidos

Sonda temporária no scratchpad (`g7probe/TmpBudgetProbeTest.php`): cópia do `QueryBudgetTest.php` com a classe renomeada e um teste a mais, de seis casos, que aplica o desconto por `ApplyTabDiscount` no Arrange, chama `forgetScopedInstances` e registra o SQL com `DB::listen` em volta de `CloseTab::handle`. Para a trava aparecer no SQLite, a sonda troca a gramática da conexão por uma que escreve `/* for update */` quando o builder pede trava.

Comando: `cd backend && vendor/bin/phpunit -c phpunit.xml --filter test_probe <scratchpad>/g7probe/TmpBudgetProbeTest.php` (6 testes, OK). A sonda foi apagada depois.

### SQL do cenário sem desconto, na ordem

| # | Tipo | Tabela | Trava |
|---|---|---|---|
| 1 | select | `tabs` | `for update` |
| 2 | select | `tab_items` | `for update` |
| 3 | select | `tab_payments` | `for update` |
| 4 | select | `tenants` (timezone) | |
| 5 | select | `booking_requests` | `for update` |
| 6 | update | `booking_requests` | |
| 7 | update | `tabs` | |
| 8 | select | `revenue_entries` | |
| 9 | insert | `revenue_entries` | |
| 10 | select | `commission_rules` (do barbeiro) | |
| 11 | select | `commission_rules` (geral) | |
| 12 | select | `commission_adjustments` | |
| 13 | select | `commission_entries` | |
| 14 | insert | `commission_entries` | |

Sumiu a leitura simples de `booking_requests` (posição 4 da base). Ficou a com trava, de `backend/src/Domain/Schedule/Actions/ChangeBookingStatus.php`, que agora também confere a data na linha travada. Nos seis cenários há uma só leitura de `booking_requests`, com trava. Com desconto, a consulta a mais é o `insert into tab_items` (posição 8 das 15).

### Folga para as próximas

- 0012 T12 ("fechamento de 20 itens ≤ 15"): cabe, com folga 1 sem desconto e 0 com desconto, desde que não acrescente consulta ao `CloseTab::handle`.
- 0012 T13 (conferência de período fechado, 2 ou 3 consultas): não cabe; daria 16 ou 17 sem desconto e 17 ou 18 com desconto (conta sobre os valores medidos, a T13 não foi medida).
