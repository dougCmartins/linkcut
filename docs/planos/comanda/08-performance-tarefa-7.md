# G7 (performance), tarefa 0012 T7: API da comanda

Veredito: ✅ (29/12). PHPUnit com SQLite em memória; `QueryBudgetTest`: 27/27, 168 asserções.

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Lista abertas, dona, 1 e 30 comandas (AC29) | contagem igual | 5 e 5 | ✅ |
| Lista abertas, barbeiro, 1 e 30 | contagem igual | 10 e 10 | ✅ |
| Lista fechadas, dona / barbeiro, 1 e 30 | não cresce | 5 e 5 / 10 e 10 | ✅ |
| `CloseTab::handle`, 20 itens (AC16) | ≤ 15 | 15 | ✅ |
| `POST sales/tabs/{id}/close`, dona / barbeiro, 20 itens | sem teto próprio | 18 / 23 | registro |
| "Concluir" pela rota, dona / barbeiro, 20 itens | sem teto próprio | 20 / 24 | registro |
| `GET sales/tabs/{id}`, 1 e 30 itens, dona / barbeiro | não cresce | 5 / 10 | ✅ |
| `POST items` produto, 1 e 30 itens, dona / barbeiro | não cresce | 11 / 16 | ✅ |
| `POST items` serviço, 2 e 31 itens, dona / barbeiro | não cresce | 19 / 24 | ✅ |
| k6 e Lighthouse | `docs/performance.md` | n.a.: nenhuma rota ou página pública tocada | n.a. |

## Evidência

- AC29: `backend/tests/Feature/QueryBudgetTest.php:543-565` mede 1 e 30 comandas nos dois papéis, confere a quantidade devolvida e compara as contagens com `assertSame`. O helper está em `:709-723`.
- Orçamentos existentes: `git diff` do `QueryBudgetTest.php` só acrescenta linhas; nenhum limite mudou. Os dois casos de fechamento (`:499`, `:520`) passam.
- Teto do ADR: `docs/adr/0004-comanda-dominio-sales.md:198` diz "fechamento de comanda de 20 itens ≤ 15 queries"; `docs/planos/comanda/02-spec.md:56` diz "fechar comanda de 20 itens ≤ 15 consultas". Nenhum dos dois diz se é a Action ou a requisição. Quem fixa "só a chamada de `CloseTab`" é `docs/planos/comanda/03-tarefas.md:227`.
- As contagens por rota usam `Passport::actingAs`: as consultas de autenticação pelo token não entram.
- O executor informou 20 para a rota de fechar como dona; este cenário mediu 18. Barbeiro (23) e "Concluir" da dona (20) conferem.

## Registros (não bloqueiam)

- Índice: a lista de fechadas filtra `tenant_id`, `status` e `closed_at` (`B/Orchestrator/Tab/Actions/ListTabs.php:42-49`). O único índice composto de leitura é `(tenant_id, status, date)` (`database/migrations/2026_12_07_100000_create_sales_tables.php:30`), sem `closed_at`: a busca tende a percorrer todas as fechadas do tenant, custo que cresce com o histórico. Migração fora da T7.
- `GET sales/tabs/{id}` e `POST items` não têm caso no `QueryBudgetTest`.

## Não verificado

- MySQL: travas, `EXPLAIN` e tempo de resposta.
- `DELETE items` e `reopen`: contagens não medidas.
- Fechamento com 2 ou mais serviços (17 e 19 segundo `00-status.md:42`): não medido de novo.
- `ArchitectureTest` e a suíte completa: não rodados neste gate.
