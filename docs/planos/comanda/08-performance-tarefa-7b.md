# G7 (performance), tarefa 0012 T7b: pagamentos, descarte e leituras alteradas

Veredito atual: ✅ (29/12, ciclo 2). O risco de volume na lista do barbeiro, apontado no ciclo 1, foi corrigido. O ciclo 1 segue abaixo como histórico.

## Ciclo 2: depois da correção

`Sales/Actions/ListTabs.php:31-47` agora busca as comandas, filtra pelos agendamentos permitidos (`:38-41`) e só então carrega `items` e `payments`. O filtro do barbeiro entra por closure (`Orchestrator/Tab/Actions/ListTabs.php:42-46`, `:55-67`). Cenário: 30 e 300 comandas na unidade, 1 do barbeiro, 1 item e 1 pagamento por comanda.

| Medida (barbeiro, salvo indicação) | HEAD | Ciclo 1 | Ciclo 2 | Veredito |
|---|---|---|---|---|
| Itens / pagamentos carregados, abertas, 30 | 1 / 1 | 30 / 30 | 1 / 1 | ✅ |
| Itens / pagamentos carregados, abertas, 300 | 1 / 1 | 300 / 300 | 1 / 1 | ✅ |
| Itens / pagamentos carregados, fechadas, 30 | 1 / 1 | 30 / 30 | 1 / 1 | ✅ |
| Itens / pagamentos carregados, fechadas, 300 | 1 / 1 | 300 / 300 | 1 / 1 | ✅ |
| Consultas, dona / barbeiro, abertas e fechadas, 1 / 30 / 300 | 5 / 10 | 5 / 10 | 5 / 10 | ✅ |
| Tempo, abertas, 30 / 300 (ms) | 5 / 9 | 8 / 44 | 7 / 13 | ✅ |
| Tempo, fechadas, 30 / 300 (ms) | 5 / 11 | 9 / 61 | 6 / 10 | ✅ |
| Tempo, dona, abertas, 300 (ms) | 56 | 53 | 59 | ✅ |
| Tempo, dona, fechadas, 300 (ms) | 65 | 67 | 67 | ✅ |
| `QueryBudgetTest` | | 27/27 | 27/27, 168 asserções, arquivo sem alteração | ✅ |

- Tempos: uma execução por árvore no processo de teste (SQLite); servem de comparação, não são p95. Os tempos de HEAD e do ciclo 2 são da nova execução; os do ciclo 1, da anterior.
- O script rodou inteiro na árvore atual: as contagens de consultas das rotas de pagamento, descarte, fechar, reabrir e exportação saíram iguais às do ciclo 1.
- As linhas de `tabs` continuam todas lidas antes do filtro (30 e 300), como no HEAD.
- Comandos, em `backend/` com o mesmo ambiente do ciclo 1: `vendor/bin/phpunit --filter=QueryBudgetTest`; `git diff --stat -- tests/Feature/QueryBudgetTest.php` (vazio); `vendor/bin/phpunit <scratchpad>/g7/MeasureTest.php`; em `<scratchpad>/g7/head/backend`, `BASELINE=1 vendor/bin/phpunit --filter=test_lists MeasureTest.php`.
- Continua não verificado: MySQL, `ArchitectureTest` e a suíte completa.

## Ciclo 1 (histórico, antes da correção)

As referências de linha de `ListTabs.php` abaixo são do código daquele ciclo.

Veredito: ⚠️ com ressalva (29/12). Nenhuma contagem de consultas cresce com itens, pagamentos ou comandas e o teto de fechar está mantido; a lista do **barbeiro** passou a carregar itens e pagamentos da unidade inteira. PHPUnit com SQLite em memória; `QueryBudgetTest`: 27/27, 168 asserções, arquivo sem alteração.

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| `POST sales/tabs/{id}/payments`, dona / barbeiro, 1 e 20 itens e pagamentos | rota nova; não cresce | 12 / 17 (igual com 1 e 20) | ✅ |
| `POST .../payments`, dona, venda avulsa | rota nova | 11 | registro |
| `DELETE .../payments/{paymentId}`, dona / barbeiro, 1 e 20 | rota nova; não cresce | 13 / 18 (igual) | ✅ |
| `DELETE sales/tabs/{id}`, dona, com agendamento, 1 e 20 | rota nova; não cresce | 9 (igual) | ✅ |
| `DELETE sales/tabs/{id}`, dona, avulsa | rota nova | 8 | registro |
| `DELETE sales/tabs/{id}`, barbeiro (recusa 403) | rota nova | 4 (igual) | ✅ |
| `GET sales/tabs` abertas e fechadas, dona, 1 / 30 / 300 comandas | T7: 5 | 5 / 5 / 5 | ✅ |
| `GET sales/tabs` abertas e fechadas, barbeiro, 1 / 30 / 300 | T7: 10 | 10 / 10 / 10 | ✅ consultas |
| Linhas de item (e de pagamento) carregadas, barbeiro com 1 comanda própria, unidade com 30 / 300 | HEAD: 1 / 1 | 30 / 300 | ⚠️ |
| `CloseTab::handle`, 20 itens | ≤ 15 (ADR 0004, `:198`) | caso do `QueryBudgetTest` passa (≤ 15) | ✅ |
| `POST .../close`, dona / barbeiro, 1 e 20 itens | T7 e HEAD: 18 / 23 | 18 / 23 | ✅ |
| `POST .../close` repetido, dona / barbeiro | HEAD: 8 / 13 | 8 / 13 | ✅ |
| `POST .../reopen`, dona (barbeiro: 403), 1 e 20 itens | HEAD: 21 (4) | 21 (4) | ✅ |
| Exportação, 1 / 30 / 300 comandas | HEAD: 35, sem a chave `sales` | 38 / 38 / 38 (0 comandas: 36) | ✅ |
| k6 e Lighthouse | `docs/performance.md` | n.a.: o diff de `Tab/Routes/api.php` só acrescenta 3 rotas sob `auth:api` + `tenant` (`:8`, `:13`, `:16-17`) | n.a. |

### Risco: volume na lista do barbeiro

- `backend/src/Domain/Sales/Actions/ListTabs.php:21-32` carrega todas as comandas do status, com `items` e `payments`, e monta um `TabData` para cada uma.
- `backend/src/Domain/Orchestrator/Tab/Actions/ListTabs.php:39` chama essa leitura e só depois filtra pelo barbeiro (`:43-44`, `:62-68`). Antes (`git diff` do mesmo arquivo), o filtro vinha antes do `load` de itens e pagamentos.
- Medido com 1 item e 1 pagamento por comanda: com 300 na unidade o barbeiro carrega 300 comandas, 300 itens e 300 pagamentos para receber 1 comanda; no HEAD eram 300, 1 e 1. O número real cresce com os itens por comanda.
- Tempo da requisição no processo de teste (uma execução, SQLite; serve só de comparação entre as duas árvores, não é p95): abertas 44 ms contra 9 ms no HEAD; fechadas 61 ms contra 10 ms.
- A lista de fechadas é limitada ao dia (`Orchestrator/Tab/Actions/ListTabs.php:34`); a de abertas não tem limite de data nem paginação.
- `:68` usa `in_array` por comanda (comandas × agendamentos próprios); efeito não medido à parte.
- Caminho possível (não aplicado): resolver os agendamentos do barbeiro antes e passar o filtro à Action de `Sales`, para que o `with` só alcance as comandas dele.

### Cobertura de orçamento

- As 3 rotas novas são escritas sobre uma comanda, não listas; não têm caso no `QueryBudgetTest`.
- O caso da lista no `QueryBudgetTest` compara contagem de consultas e todas as comandas são do próprio barbeiro: não detecta o volume acima.
- A exportação tem teste de lote em `BarbershopAccount/Tests/Feature/BarbershopAccountTest.php` (`test_export_reads_the_tabs_in_batch`, 1 e 5 comandas; não está no `QueryBudgetTest`). A leitura é `Sales/Actions/ListAllTabs.php:16-24`, com `with`. Ela não é paginada: o volume cresce com o histórico, como esperado de uma exportação completa.
- N+1 no diff: nenhum visto; as contagens acima não variam com o tamanho.

### Como foi medido

Em `backend/`, com `APP_KEY` gerada na hora e `APP_LOCALE=pt_BR`:

- `vendor/bin/phpunit --filter=QueryBudgetTest`; `git diff --stat -- tests/Feature/QueryBudgetTest.php` sai vazio.
- `vendor/bin/phpunit <scratchpad>/g7/MeasureTest.php`: script temporário, `DB::listen` para consultas e `eloquent.retrieved` para linhas, por requisição.
- HEAD: `git archive HEAD backend` extraído no scratchpad, cópia do `vendor`, mesmo script com `BASELINE=1` (pula as rotas novas).
- `<scratchpad>` é `/tmp/claude-0/-home-user-linkcut/31660cc8-67f4-5adb-babb-179c40cd3eec/scratchpad`.
- As contagens por rota usam `Passport::actingAs`: as consultas de autenticação pelo token não entram.

### Não verificado

- MySQL: travas, `EXPLAIN` e tempo de resposta.
- `ArchitectureTest` e a suíte completa: não rodados neste gate.
- Quantas comandas abertas uma unidade real acumula.
