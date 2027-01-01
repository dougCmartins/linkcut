# 0012 T12 — gates

Tarefa: `Orchestrator/Tab`: conta completa (backend, ~1 dia). Disparo da rotina de 2027-01-01, 13:46 (Brasília).
Executor: `linkcut-implementador` (**opus**, por ser caminho de dinheiro e comissão). Revisão: `linkcut-revisor` (opus).
Plano: `03-tarefas.md`, seção `## T12`. Revisão: `07-revisao-tarefa-12.md`. Performance: `08-performance-tarefa-12.md`.

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 estilo PHP | `cd backend && vendor/bin/pint --test` | ✅ | `{"tool":"pint","result":"passed"}`, EXIT=0 (reconferido pelo verificador depois do ciclo 1) |
| G2 testes backend | `cd backend && php artisan test` | ✅ | **1279 testes, 7005 asserções, 0 falhas**, 50,90s, EXIT=0. Base da tarefa: 1263/6824 (+16 testes). `ArchitectureTest` e `QueryBudgetTest` verdes (34 testes, 191 asserções) |
| G3 frontend | `git status --short frontend/` e `git diff --stat -- frontend/` | n.a. | Saída vazia nas duas: a tarefa não toca `frontend/`. `npm ci` e build não rodados |
| G4 dependências | `cd backend && composer audit --no-dev` | ✅ | "No security vulnerability advisories found.". `git diff -- backend/composer.json backend/composer.lock` vazio: nenhuma dependência nova |
| G5 ACs cobertos | `linkcut-revisor` (opus), contexto novo | ✅ | 8 de 8 ACs provados depois do ciclo 1 (AC35 fechou). Tabela AC → teste em `07-revisao-tarefa-12.md` |
| G6 isolamento e segurança | `linkcut-revisor` | ✅ | `PATCH items/{itemId}` recusa item de **outra comanda do mesmo tenant** (404 `TAB_ITEM_NOT_FOUND`), com teste por rota; nenhuma escrita nova fora do `TenantScope`; gorjeta por `lang/pt_BR/sales.php:9`, sem string solta |
| G7 performance | `linkcut-performance` (sonnet), medição própria antes × depois | ✅ | Fechamento de 20 itens: **14 sem desconto / 15 com desconto**, idêntico ao de antes da tarefa (teto do ADR 0004 = 15, **folga 0**). Rotas novas constantes no nº de itens: `PATCH items` 11/11/11 e `PUT discount` 10/10/10 com 2, 20 e 50 itens. SQL na ordem em `08-performance-tarefa-12.md` |
| G8 smoke no navegador | — | n.a. | Não há navegador nesta máquina (nuvem) e a tarefa não tem tela: a parte de tela da F3 é a T14 |
| G9 diff e docs | `git status --short`, `git diff --numstat` | ✅ | Só arquivos da tarefa. `Finance/*`, `Sales/*` e `frontend/` com **0 alteração**. Deleções em teste pré-existente: 1 (docblock de `TabPermissionTest.php:23`) e 5 (caso renomeado em `WalkInTabTest.php`), as duas autorizadas no ciclo 1 |
| G10 revisão independente | `linkcut-revisor` (opus), sem o relatório do executor | ✅ | Ciclo 0 **CORRIGIR** (1 importante, 6 menores) → ciclo 1 **APROVADA COM MENORES** (0 bloqueante, 0 importante, 1 menor novo pré-existente) |

## Ciclo 0 → ciclo 1

A revisão reprovou o G5 por **um caminho de dinheiro que nenhum teste cobria**: `RecordTabLedger.php` tirava a linha de
cortesia da base e das `service_lines`, mas mandava o **custo de todos** os serviços. Com o ajuste "Custo do serviço" ativo
(`Finance/Actions/EnsureServiceCostAdjustment.php:19-30`, nasce inativo), `CommissionCalculator.php:84-86` deduz esse custo
da base — então o custo do serviço **dado de graça** baixava a base do serviço **cobrado**, e o item em cortesia voltava a
entrar na base, contra o literal do AC35/D2 e pelo mesmo motivo que a ACN14 existe.

Corrigido em `RecordTabLedger.php:91`: o custo mandado à comissão sai das **mesmas** linhas que formam a base
(`array_sum(array_column($lines, 'cost_in_cents'))`, depois do `commissionLines()` da `:79`). O custo da **receita**
(`:47,63`) fica com todos os serviços de propósito — o produto foi consumido e o custo da venda é da receita, não da
comissão; a assimetria está explicada no docblock `:74-75`. Prova de queda executada pelo implementador: com o código
antigo o teste novo dá `[4400, 500, 2200]` contra `[4000, 500, 2000]` esperados (`TabCommissionRulesTest.php:126`).

Os outros 5 itens do ciclo 1, todos com mutação que prova a queda:
1. Os dois códigos de erro da gorjeta **não chegavam ao cliente** — a Closure de validação virava
   `errors.kind = ["closure_validation_rule"]` (`bootstrap/app.php:88-92` descarta a mensagem de classes `Illuminate\`).
   Virou classe `Rule` (`Support/TipLineShape.php`, no padrão de `Finance/Support/PeriodWithinOneYear.php`), com o
   código afirmado **por rota**. A T14 agora tem o que traduzir.
2. **Nenhum teste guardava a trava das duas escritas novas:** trocar `lock: true` por `false` deixava a suíte inteira
   verde. O provedor `tabWrites` de `CloseTabConcurrencyTest.php:137-145` ganhou `change item` e `tab discount`; com
   `lock: false` caem exatamente esses 2 casos.
3. As rotas novas ganharam prova de **409 `TAB_CLOSED`** e **422 `INVALID_DISCOUNT`** pela rota (antes só no nível da Action).
4. `WalkInTabTest` tinha um caso chamado `'tip is not offered yet'` que virou mentira (a gorjeta é oferecida agora):
   renomeado, e o assert passou a afirmar o **motivo**, não só a chave do campo.
5. `AddTabItemData.php:32` afirmava que só a gorjeta carrega `amount_in_cents`, o que não era verdade. Corrigido o
   comentário, e não a validação: `prohibited` faria o caso `'add item'` de `TabApiIsolationTest.php:74` virar 422 no
   lugar do 404 que ele afirma (`:25,59` mandam `amount_in_cents => 1000` com `kind: product`), e alterar teste
   pré-existente é decisão do dono. Nenhum centavo depende do campo: o preço vem do catálogo.

## Achados menores que ficam abertos

- **M8 (novo, pré-existente do calculador):** `Finance/Support/CommissionCalculator.php:85,104` grava o custo cheio como
  dedução enquanto `:53` limita a base a 0. Numa comanda **só de cortesia** com o ajuste ativo, o `adjustments_json`
  fica com "Custo do serviço −R$ 4,00" ao lado de base 0 e valor 0, e esse campo aparece na tela
  (`CommissionViewTest.php:96-97`). **O dinheiro gravado está certo**; o descasamento é só do texto do ajuste, é
  alcançável por qualquer dedução maior que o preço, e a T12 apenas o torna mais fácil de achar.
- **M7 (custo, para a T15):** as rotas novas leem a comanda duas vezes — `ChangeTabItem.php:41` trava e lê comanda,
  itens e pagamentos, e a Action do `Sales` relê tudo: 11 instruções para mudar um campo. É custo, não defeito; o G7
  mediu constância e o fechamento não ganhou consulta.
- **Para a T14:** `amount_in_cents` segue aceito e ignorado em item de catálogo; a gorjeta **não** é owner-only (o AC37
  enumera valor, cortesia e desconto, e a T14 prevê "Adicionar gorjeta" na tela do barbeiro) — nenhum teste fixa essa
  decisão, que vai como pergunta ao dono.

## Não verificado

- **Nada rodou em MySQL** (o `phpunit.xml` força SQLite, que descarta `FOR UPDATE`): os casos novos do provedor provam
  **qual trava é pedida**, não que uma conexão espera a outra. Entra no roteiro `08-roteiro-mysql-travas.md`.
- **Nada foi visto em navegador** (não há navegador na nuvem) e a T12 não tem tela nem controle de tela.
- O revisor **não executa** (só leitura): a suíte, o Pint e as mutações foram rodados pelo implementador, com saída real
  do PHPUnit, e o G1/G2/G4 foram reconferidos em contexto novo pelo `linkcut-verificador`. O julgamento de se cada
  assert prova o que diz é do revisor.
- O caso "**tudo cortesia com o ajuste ativo**" (base do M8) não foi montado: nenhum teste do repositório o cobre.
