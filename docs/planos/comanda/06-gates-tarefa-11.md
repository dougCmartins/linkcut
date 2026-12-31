# 0012 T11 — gates

Tarefa: `03-tarefas.md` › "T11 — `Sales`: cortesia, desconto, valor e gorjeta (backend, ~1 dia)".
Disparo: rotina de 2026-12-31, 3º do dia (18:46 Brasília / 21:46 UTC). Branch `claude/rotina-linkcut-dph3pf`.
Executor: `linkcut-implementador` (**opus**, por ser dinheiro: base de comissão e rateio de centavos).

Base do disparo, antes da tarefa: **1236 testes, 6679 asserções, 0 falhas**.

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `cd backend && vendor/bin/pint --test` | ✅ | `{"tool":"pint","result":"passed"}` |
| G2 | `cd backend && php artisan test` (**suíte inteira**) | ✅ | `Tests: 1254 passed (6772 assertions)`, 0 falhas. `ArchitectureTest` e `QueryBudgetTest` rodaram e passaram. **+18 testes sobre a base** (11 dos ACs, 1 de custo constante, 2 de isolamento por tenant, 3 de borda e 1 de cruzamento no mesmo tenant). Nenhum teste existente foi alterado: `git diff --stat -- '*Test.php'` vazio |
| G3 | — | n.a. | `git status --porcelain -- frontend/` vazio: nenhum arquivo do frontend mudou. A parte de tela dos ACs é a T14 |
| G4 | `cd backend && composer audit --no-dev` | ✅ | `No security vulnerability advisories found.`; `git diff -- composer.json composer.lock` vazio (a tarefa não mexeu em dependência) |
| G5 | `linkcut-revisor` | ✅ | 6/6 ACs provados por teste observável e sensível a mutação. Parecer em `07-revisao-tarefa-11.md` |
| G6 | `linkcut-revisor` | ✅ **no ciclo 2** | Ciclo 1 saiu **❌**: a bateria rodava com um tenant só. Fechado com 2 testes de isolamento, um deles atacando a escrita do rateio. Detalhe abaixo |
| G7 | `linkcut-performance`, 2 ciclos | **✅ com ressalva** | Tabela abaixo. Sem desconto **15** (igual a antes da tarefa); com desconto **16**, **uma acima do teto de 15** do ADR 0004 (`docs/adr/0004-comanda-dominio-sales.md:198`). **Constante**: não cresce com o número de itens |
| G8 | — | n.a. | Não há navegador na nuvem e a tarefa não tem tela (só domínio `Sales`, sem rota) |
| G9 | `git status --short`, `git diff --stat` | ✅ | Exatamente os 10 arquivos da tarefa, todos em `backend/src/Domain/Sales/`. Nada em `Finance/*`, `Orchestrator/*`, `frontend/` ou migrations |
| G10 | `linkcut-revisor` (opus, contexto novo) | ✅ | Ciclo 0 **CORRIGIR** (0 bloqueante, 1 IMPORTANTE, 5 menores) → adendo **CONFIRMADA COM MENORES** (0 bloqueante, **0 importante**). Não recebeu o relatório do executor nem a opinião do orquestrador |

## G6 — o achado que segurou o gate, e por que ele valia

A revisão reprovou o G6 no primeiro ciclo: **toda a bateria nova rodava com um tenant só**. Nenhum teste tentava, logado como a barbearia A, dar cortesia, desconto ou valor editado num item da barbearia B. O agravante que tornou isso IMPORTANTE e não menor: o `upsert` que grava o rateio (`SealTab.php`) é a **única escrita do módulo fora do `TenantScope`** — o escopo vira `WHERE`, e `INSERT` não tem `WHERE` — e também passa por fora do guarda `updating` do `BelongsToTenant.php:40-47`. O alvo é escolhido **só pelo `id`**.

**Não era teórico.** Na prova de queda, apontar o upsert para o id vizinho (`'id' => $item->id + 1`) **grava mesmo na linha de `tab_items` do outro tenant**, e as cotas em memória de A continuam certas, porque o cálculo é puro — ou seja, a regressão passaria calada por tudo que havia antes. Fechado com:

- `TabItemPricingTest::test_pricing_changes_do_not_reach_another_tenant` — as duas Actions novas sobre dados de B, mais o caso cruzado (`tab_id` de A com `item_id` de B).
- `TabItemPricingTest::test_the_discount_split_does_not_reach_another_tenant` — o que importa: A cria 3 itens (ids 1-3), **B logo em seguida** (ids 4-6, vizinhos), e as cotas de B começam num **sentinela próprio (99)**, não no 0 padrão da coluna, que passaria por acidente. A sela com desconto e as cotas de B seguem exatamente `[99, 99, 99]`.

Mais um menor achado no adendo e fechado antes do commit (**N1**): o caso cruzado **entre tenants** é pego pelo `TenantScope` sozinho, então o filtro `where('tab_id', …)` de `ChangeTabItem.php:33` seguia **sem teste**. Sem ele, dá para reprecificar o item de uma comanda **fechada** passando o `tab_id` de uma comanda **aberta do mesmo tenant** — a guarda `TAB_CLOSED` olharia a aberta e deixaria passar, desatualizando os totais já congelados da fechada. Coberto por `test_a_closed_tab_item_is_not_reachable_through_an_open_tab`, provado pela mutação exata que a revisão descreveu.

**Pendência registrada, pré-existente e fora do escopo da T11:** `DeleteTabItem.php:20-26` tem a mesma lacuna de cobertura do cruzamento no mesmo tenant.

## G7 — orçamento de consultas do fechamento (medido 2 vezes, pelo `linkcut-performance`)

O teto do ADR 0004 é **15** e o fechamento sem desconto já usava 15, **sem folga nenhuma**.

| Cenário (20 itens = 1 serviço + 19 produtos) | Ciclo 0 | Ciclo 1 (final) |
|---|---|---|
| Sem desconto, preços iguais | 15 | **15** |
| Sem desconto, preços distintos | 15 | **15** |
| 10% de desconto, preços iguais | 17 | **16** |
| Desconto em valor com resto | 18 | **16** |
| 10%, 19 produtos de preços **distintos** | **35** | **16** |
| 100%, preços distintos | 35 | **16** |

**O custo cresce com o número de itens?** Não, depois da correção: 2 itens → 16, 5 → 16, 20 → 16, 50 → 16 (com desconto e preços distintos); sem desconto, 5 e 20 → 15. **0 consulta por item.**

- **Causa do ciclo 0:** o rateio era gravado com um `UPDATE` **por valor de cota distinto**. Como os preços dos itens normalmente são diferentes, saía **1 `UPDATE` por item** — exatamente o crescimento que o `QueryBudgetTest` existe para impedir.
- **Correção:** uma única instrução em lote (`SealTab.php:144`), parametrizada pelo Laravel, sem SQL cru e sem filtrar tenant na unha. Sem desconto, o método sai antes de gravar (`SealTab.php:139-141`), então o fechamento comum **não gasta consulta nenhuma a mais**.
- **Conferido na remedição, em 18 cenários:** a soma das cotas é **exatamente** o desconto da comanda em todos; as cotas devolvidas pelo fechamento batem com as do banco; nenhuma linha nova de item foi criada; nenhuma coluna de item mudou além de `updated_at`.
- **A propriedade tem teste:** `TabItemPricingTest::test_the_discount_split_costs_the_same_for_five_or_twenty_items` compara as duas contagens **entre si** com `assertSame`, não contra um teto frouxo (lição de 31/12: propriedade invisível no resultado precisa de teste próprio).

### Ressalva aberta — é pergunta para o dono, não falha da tarefa

Com desconto da comanda o fechamento faz **16 consultas contra o teto de 15 do ADR 0004**. Baixar para 15 exigiria economizar uma consulta **fora do escopo da T11** (as duas leituras de `booking_requests` por id ficam em `Orchestrator/Tab/CloseTab.php`, que a tarefa manda não tocar) ou **subir o teto, que é decisão do dono** — mexer nele pela rotina seria contrariar ADR aceito.

**Nada quebra hoje:** confirmado pelo `linkcut-explorador` que **não existe rota, comando ou tela que aplique desconto de comanda, cortesia ou valor editado de item**. As rotas `sales/tabs` de hoje são 11 e nenhuma é `PATCH` ou `PUT` (`backend/src/Domain/Orchestrator/Tab/Routes/api.php:8-19`); as duas Actions novas só são chamadas pelos próprios testes (`TabItemPricingTest`). O caminho de 16 consultas **só fica alcançável com a T12**, que é justamente a tarefa cujo gate exige "fechamento de 20 itens ≤ 15".

### Não medido

MySQL (o `phpunit.xml` força SQLite), fechamento com regra de comissão cadastrada, e a reabertura da comanda, que ganhou um `UPDATE` em `UnsealTab.php:27-28` (fica fora do caminho de fechamento). `docs/performance.md` não tem número para fechamento de comanda; a referência é o teto do ADR.

### Sondas (fora do repositório, não versionadas)

`/tmp/claude-0/-home-user-linkcut/9b1d42b9-20b3-5f62-ab87-57dfe6f302ad/scratchpad/t11-budget/` (ciclo 0 e `ciclo2/`), com a saída crua em `ciclo2/probe.txt` e `ciclo2/budget.txt`. O container é efêmero: as sondas se perdem, a tabela acima é o registro.
