# G7 — Performance · T11 (fora do caixa e vendas no detalhe)

**Veredito: ✅** (orçamento de consultas; k6 e Lighthouse n.a.)

| Medida | Base (HEAD `afdfc57`) | Agora | Veredito |
|---|---|---|---|
| `QueryBudgetTest` | 29 testes, 175 asserções (T10) | 30 testes, 180 asserções, 0 falhas | ✅ |
| `GET cashier/sessions/{id}`, 1 × 30 vendas, com vale (teste do AC45) | — | **7 × 7** | ✅ não cresce |
| `GET cashier/sessions/{id}`, 0 / 1 / 30 vendas, sem vale | 5 | **6 / 6 / 6** | ✅ +1 fixa |
| `GET cashier/current`, caixa aberto, 0 / 1 / 30 soltos | 7 | **8 / 8 / 8** | ✅ +1 fixa |
| `GET cashier/current`, caixa aberto, teste existente (com vale, 1 × 50 movimentos) | 8 | **9** | subiu 1 (o `unassigned`) |
| `GET cashier/current`, nunca aberto (0 ou 3 soltos) | 4 | **4** | ✅ +0 |
| `GET cashier/current`, só caixa fechado | 4 | **4** | ✅ +0 |
| `POST include-unassigned`, 0 soltos (ou repetição) | — | **10** | ✅ |
| `POST include-unassigned`, 1 / 30 soltos | — | **11 / 11** | ✅ não cresce |
| `POST include-unassigned`, sem caixa aberto (409) | — | **3** | ✅ |
| `POST cashier/sessions` (abrir) | 8 | 9 | +1 |
| `POST current/movements` | 10 | 11 | +1 |
| `DELETE current/movements/{id}` | 10 | 11 | +1 |
| `POST sessions/{id}/reopen` | 9 | 10 | +1 |
| `POST current/close` | 9 | 9 | ✅ +0 |
| `GET cashier/sessions` (histórico) | 4 (5 no teste, com vale) | 4 (5) | ✅ +0 |
| Fechar comanda de 20 itens (teto 15, ADR 0004) | 15 | 15 | ✅ no teto |
| Pagamento Pix / dinheiro | 10 / 11 | 10 / 11 | ✅ |
| k6 (`public.js`) | p95 21 ms / 15 ms | n.a. | nenhuma rota pública tocada |
| Lighthouse celular | ≥ 93, CLS ≈ 0 | n.a. | nenhuma página pública tocada |

## Contagens que já existiam
Só uma subiu: `test_current_cashier_takes_the_same_queries_whatever_the_movements`, de 8 para 9 (1 e 50 movimentos). É a soma do `unassigned`. O teste compara as duas contagens entre si (`backend/tests/Feature/QueryBudgetTest.php:661-675`), sem teto absoluto, por isso segue verde. Todas as outras contagens da suíte são idênticas às do HEAD. `docs/performance.md` não registra número para rotas do caixa.

## O teste do AC45
`backend/tests/Feature/QueryBudgetTest.php:693-707`: duas unidades, com 1 e 30 vendas, cada venda numa comanda própria (`:769-777`); `assertJsonCount(1|30, 'cash_payments')` e `assertSame($forOne, $forThirty)`. Compara igualdade, não um teto. A lista é uma consulta com `join` (`backend/src/Domain/Sales/Actions/ListCashPaymentsBySession.php:21-35`).

## `include-unassigned`
Dois passos: `SELECT tab_payments.id ... inner join tabs` e depois `UPDATE tab_payments ... where id in (...) and tenant_id = ?`, sem subconsulta em `tabs` (`backend/src/Domain/Sales/Actions/AttachUnassignedCashPayments.php:20-31`; confirmado no log de SQL). As 11 consultas incluem montar o resumo de resposta.

## Como foi medido
- `cd backend && php artisan test --filter=QueryBudgetTest`: `Tests: 30 passed (180 assertions)`, SQLite em memória.
- Contagens: cópias do estado atual e do HEAD no scratchpad, sem os arquivos de ambiente, com `countQueries` imprimindo o total e um teste temporário com log de SQL para as rotas. As cópias foram removidas. Nenhum código do repositório foi editado.

## Não verificado
- Tempo de resposta em MySQL, `EXPLAIN` e índices das consultas novas.
- `include-unassigned` com volume muito acima de 30: o número de consultas é fixo, mas o `IN (...)` cresce com a quantidade de pagamentos. A lista do detalhe também não tem paginação.
- A trava (`for update`) não aparece em SQLite; concorrência não é deste gate.
