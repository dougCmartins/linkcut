# Gates — 0012 T7 (API, permissões e lista) — 29/12, 13:45

Commit `476d418`. Executor: `linkcut-implementador` (opus). Um ciclo de correção: G6 (I1, teste de isolamento do item).

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | `{"tool":"pint","result":"passed"}`, exit 0 (antes e depois da correção) |
| G2 | `vendor/bin/phpunit` | ✅ | `OK (1185 tests, 6155 assertions)` (1ª entrega: 1182 testes, 6136 asserções); inclui `ArchitectureTest` e `QueryBudgetTest`, nenhum limite alterado |
| G3 | — | n.a. | só backend |
| G4 | `composer audit --no-dev` | ✅ | `No security vulnerability advisories found.`; `composer.json` e `composer.lock` sem diff |
| G5 | revisão | ✅ | 6 de 6: AC28, AC29, AC30, AC13, ACN7, ACN8; notas M6, M3, M1, data do fechamento, fechar duas vezes e 401 com teste (`07-revisao-tarefa-7.md`) |
| G6 | revisão | ✅ | ciclo 0 ❌ (faltava teste com `itemId` de outra comanda); ciclo 1 ✅: comanda, item e agendamento de outro tenant dão 404; item de comanda de colega dá 404 `TAB_ITEM_NOT_FOUND`. Sem rota pública, sem `throttle` novo; a comanda não aparece na página pública, então não há cache público a invalidar |
| G7 | `linkcut-performance` + `QueryBudgetTest` | ✅ | `08-performance-tarefa-7.md`; ver "Consultas". k6 e Lighthouse n.a. (nenhuma rota pública) |
| G8 | — | n.a. | sem tela; nuvem sem navegador. Sem smoke novo para o dono |
| G9 | `git status --short` | ✅ | arquivos da tarefa, mais `Tab/Data/ListTabsQueryData.php`, `Tab/Data/OpenedTabData.php`, `Tab/Tests/Support/TabFixtures.php` e `CompleteThroughTabTest.php` (teste da M3 e um caso que passou a esperar 404, pelo AC28), todos dentro de `Orchestrator/Tab` |
| G10 | `linkcut-revisor` (opus) | ✅ | ciclo 0 CORRIGIR (1 importante), ciclo 1 APROVADA (0 crítico, 0 importante, 5 menores) |

## Consultas
| Caso | Dona | Barbeiro |
|---|---|---|
| Lista de abertas, 1 e 30 comandas | 5 e 5 | 10 e 10 |
| Lista de fechadas, 1 e 30 | 5 e 5 | 10 e 10 |
| `GET sales/tabs/{id}`, 1 e 30 itens | 5 | 10 |
| `POST items` produto / serviço | 11 / 19 | 16 / 24 |
| `CloseTab::handle`, 20 itens (teto do ADR 0004) | 15 | — |
| `POST sales/tabs/{id}/close` (rota inteira) | 18 | 23 |

As contagens de rota incluem o middleware de tenant e a permissão, e não incluem a autenticação. O executor informou 20 para o fechamento pela rota como dona; a medição independente deu 18.

## Correções
- **G6, ciclo 1 (I1):** nenhum teste usava `itemId` de outra comanda. Entraram `TabPermissionTest::test_item_of_a_colleague_tab_is_not_removed_through_an_own_tab` e `TabApiIsolationTest::test_other_tenant_item_is_not_removed_through_an_own_tab`. O código já estava certo.
- **No mesmo ciclo:** teste de valores nulos para barbeiro sem `see_prices` em `GET sales/tabs/{id}`; `from-booking` devolve 201 ao criar e 200 quando a comanda já existia.

## Não verificado
- Nada rodou em MySQL: os testes provam que as travas são pedidas e em que ordem, não a espera entre conexões. Roteiro para o dono em `08-roteiro-mysql-travas.md`.
- A lista de fechadas filtra por `closed_at`, que não tem índice (só `(tenant_id, status, date)`); com histórico grande ela percorre todas as fechadas da barbearia. Índice exige migration: pergunta no painel.

## Menores em aberto (da revisão)
- M1: `Orchestrator/Tab` (`ListTabs`, `CloseTab`, `ReopenTab`) lê o model `Tab` direto; `Sales\ListTabs` e `Sales\ShowTab` ficaram sem uso. Anotado na T7b.
- M3: a reatribuição ignora o serviço extra já somado à comanda (pergunta no painel).
- M4: possível deadlock das rotas novas com a reatribuição em MySQL (B-0028).
- M6: a rota `close` não tem teto de consultas em teste (pergunta no painel).
