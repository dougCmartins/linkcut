# G7 (performance) da tarefa 0015 T13: APROVADO

Medido em 02/01/2027, SQLite em memória (`backend/phpunit.xml`), `APP_LOCALE=pt_BR`.

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Concluir com pagamento, pix, 1 serviço, caixa aberto | rota nova | 40 consultas | anotado |
| Concluir com pagamento, dinheiro, mesmo cenário | pix + 1 (AC62) | 41 consultas | ok, diferença exata de 1 |
| `CloseTab`, 20 itens | teto 15 (ADR 0004, `:198`); medido 14 em 01/01 | 14 | ok |
| `CloseTab`, 20 itens, barbeiro reatribuído | teto 15 | 14 | ok |
| `CloseTab`, 20 itens, caixa aberto / sem caixa | teto 15, iguais | 14 / 14 | ok |
| `CloseTab`, sem desconto / com desconto (2 e 20 itens) | 14 / 15 (B-0032) | 14 / 15 | ok, no limite com desconto |
| `RecordTabPayment`, pix / dinheiro | 10 / 11 | 10 / 11 | ok |
| `QueryBudgetTest` inteiro | tudo verde | 33 passaram, 196 asserções | sem regressão |
| k6 | p95 21 ms (página pública) | n.a., rota autenticada | n.a. |
| Lighthouse | celular >= 93, CLS ~ 0 | n.a., sem tela | n.a. |

## Detalhes
- A única consulta a mais no dinheiro é `select * from "cash_sessions" where "open_guard" = ? and "tenant_id" = ?` (diff do SQL das duas chamadas).
- `CloseTab` e os diretórios `Tab`, `Sales`, `Finance` e `Cashier` não têm diff.
- N+1 no diff: nenhum laço em `CompleteAppointmentWithPayment.php`. A rota não lista dados.
- Contagens obtidas com cópia instrumentada do teste fora do repositório (7 casos, 33 asserções, OK).

## Linha sugerida para `docs/performance.md` (não aplicada)
> **Concluir com pagamento** (`POST /api/schedule/requests/{id}/complete-with-payment`, rota nova): 40 consultas por pix e 41 em dinheiro (a a mais é a leitura do caixa aberto), com 1 serviço, sem regra de comissão, medido em SQLite pelo `QueryBudgetTest`. O teto de 15 do ADR 0004 vale só para o `CloseTab`, que não mudou (14, ou 15 com desconto na comanda).

## Não verificado
- Contagem no MySQL e tempo de resposta da rota.
- Consultas de autenticação reais (o teste usa usuário simulado).
- Rota com 2 ou mais serviços, ou sem nada a pagar. O `CloseTab` com 2 ou mais serviços passa de 15 (B-0032, `docs/planos/bugs/README.md:43`), anterior à tarefa e não medido de novo aqui.
