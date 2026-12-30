# G7 — Performance · T10 (dinheiro da comanda entra no caixa)

**Veredito: ✅** (orçamento de consultas; k6 e Lighthouse n.a.)

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| `QueryBudgetTest` (suíte inteira) | HEAD `96ea9b5`: 27 testes, 168 asserções | 29 testes, 175 asserções, 0 falhas | ✅ |
| Fechar comanda de 20 itens, caixa aberto, 1 pagamento em dinheiro ligado (AC42) | igual ao sem caixa e ≤ 15 (ADR 0004) | **15** | ✅ no teto |
| Fechar comanda de 20 itens, sem caixa, 1 pagamento em dinheiro (AC42) | — | **15** | ✅ igual ao com caixa |
| Registrar pagamento Pix | — | **10** | ✅ |
| Registrar pagamento em dinheiro, caixa aberto | Pix + 1 | **11** | ✅ exatamente +1 |
| Fechar comanda de 20 itens sem pagamento | 15 | 15 | ✅ sem mudança |
| Fechar comanda de atendimento reatribuído | 15 | 15 | ✅ sem mudança |
| Demais contagens do `QueryBudgetTest` | 57 medições no HEAD | as mesmas 57, idênticas | ✅ nenhuma piorou |
| k6 p95 (`docs/performance.md`: 21 ms; horários livres 15 ms) | 21 ms / 15 ms | n.a. | a tarefa não toca rota pública |
| Lighthouse celular (≥ 93, CLS ≈ 0) | ≥ 93 | n.a. | a tarefa não toca página pública (backend do painel) |

## Como foi medido
- `cd backend && php artisan test --filter='QueryBudgetTest'`: `Tests: 29 passed (175 assertions)`. Banco SQLite em memória (`backend/phpunit.xml:26-27`).
- A suíte não imprime as contagens quando passa. Rodei com `phpunit` uma cópia do teste, fora do repositório (scratchpad), em que `countQueries` (`backend/tests/Feature/QueryBudgetTest.php:872`) escreve o total no stderr.
- A base é o HEAD exportado com `git archive` para o scratchpad, com a mesma instrumentação. O `diff` das contagens mostra só as 4 linhas dos dois casos novos (15, 15, 10, 11).
- `git diff --numstat` do `QueryBudgetTest.php`: 64 linhas acrescentadas, 0 removidas. Nenhum assert existente mudou.

## Casos do AC42
- `QueryBudgetTest.php:546` `test_closing_a_tab_costs_the_same_with_an_open_cash_session`: 15 e 15.
- `QueryBudgetTest.php:577` `test_cash_payment_costs_one_query_more_than_pix`: Pix 10, dinheiro 11.

## Observações
- O fechamento de 20 itens está em 15 de 15: não há folga no teto do ADR 0004 (`docs/adr/0004-comanda-dominio-sales.md:198`). O HEAD já media 15.
- Nenhum endpoint de listagem novo ou alterado no diff. Não vi N+1: `AssertCashSessionsOpen` faz um único `whereKey(...)->get()` e o laço só lê colunas do próprio caixa (`backend/src/Domain/Cashier/Actions/AssertCashSessionsOpen.php`).
- Remover pagamento e descartar comanda com dinheiro em caixa passam a ler `cash_sessions`. O `QueryBudgetTest` não mede essas duas ações, e o custo delas não foi medido (o AC42 não pede).
