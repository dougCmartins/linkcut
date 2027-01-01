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
