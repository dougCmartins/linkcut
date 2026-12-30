# Gates — 0012 T7b (Pagamentos, descarte e exportação) — 29/12, 18:45

Commit `bc37ce7`. Executor: `linkcut-implementador` (opus). Um ciclo de correção: G7 (lista do barbeiro).

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | `{"tool":"pint","result":"passed"}` (antes e depois da correção) |
| G2 | `vendor/bin/phpunit` | ✅ | `OK (1208 tests, 6463 assertions)` (1ª entrega: 1207 testes, 6449 asserções; `main`: 1185); inclui `ArchitectureTest` e `QueryBudgetTest`, nenhum dos dois alterado |
| G3 | — | n.a. | só backend |
| G4 | `composer audit --no-dev` | ✅ | `No security vulnerability advisories found.`; `composer.json` e `composer.lock` sem diff |
| G5 | revisão | ✅ | 7 de 7: AC24, AC25, AC26, ACN9, ACN10, ACN11, AC13 (`07-revisao-tarefa-7b.md`) |
| G6 | revisão | ✅ | as 3 rotas novas com comanda de outro tenant dão 404 e sem login 401; pagamento de outro tenant não sai por comanda própria; exportação só do tenant atual. Sem rota pública, sem `throttle` novo, sem cache público a invalidar; sem texto de tela |
| G7 | `linkcut-performance` + `QueryBudgetTest` | ✅ | `08-performance-tarefa-7b.md`; ciclo 1 com ressalva, depois da correção ✅. k6 e Lighthouse n.a. (nenhuma rota pública) |
| G8 | — | n.a. | sem tela; nuvem sem navegador. Sem smoke novo para o dono |
| G9 | `git status --short` | ✅ | arquivos da tarefa, mais `Sales/Actions/FindTabBookingId.php` (leitura do M1) e `CloseTabConcurrencyTest.php` (prova do M4); o revisor confirmou que cabem na tarefa |
| G10 | `linkcut-revisor` (opus) | ✅ | APROVADA no ciclo 0 (0 crítico, 0 importante, 5 menores) |

## Consultas
| Caso | Dona | Barbeiro |
|---|---|---|
| `POST sales/tabs/{id}/payments` (1 e 20 itens e pagamentos) | 12 | 17 |
| `DELETE sales/tabs/{id}/payments/{paymentId}` | 13 | 18 |
| `DELETE sales/tabs/{id}` | 9 (venda avulsa 8) | 4 (403) |
| Lista de abertas e fechadas, 1, 30 e 300 comandas | 5 | 10 |
| `POST sales/tabs/{id}/close` (rota inteira; `CloseTab` segue ≤ 15) | 18 | 23 |
| Exportação da barbearia, 1, 30 e 300 comandas | 38 (antes 35, sem `sales`) | — |

## Correções
- **G7, ciclo 1:** `Sales\ListTabs` carregava itens e pagamentos de todas as comandas da unidade antes do filtro do barbeiro (30 ou 300 linhas para 1 comanda própria; na `main` era 1). Corrigido: o filtro vem antes da carga; voltou a 1, com as mesmas 10 consultas. Teste novo: `TabPermissionTest::test_barber_list_never_reads_the_items_and_payments_of_the_others`.

## Não verificado
- Nada rodou em MySQL: os testes provam que as travas são pedidas e em que ordem, não a espera entre conexões (roteiro em `08-roteiro-mysql-travas.md`).
- No ACN10, o cancelamento e a data passada são gravados direto no agendamento, não pelas rotas de cancelar.
- Os tempos do G7 são de uma execução em SQLite, não p95.

## Menores em aberto (da revisão)
- M1: `RecordTabPayment.php:34,39` é mais uma entrada do B-0028 (anotado no quadro de bugs).
- M2: bloco de travas copiado em 5 Actions de `Orchestrator/Tab`, lendo `BookingRequest` no Orchestrator; unificar junto da 0015 T10.
- M3: descarte e remoção de pagamento sem log estruturado (pergunta no painel).
- M4: falta teste dos limites 1 e 10.000.000 do valor.
- M5: isolamento provado só entre barbearias, não entre duas unidades da mesma marca (mesmo filtro `BelongsToTenant`).
