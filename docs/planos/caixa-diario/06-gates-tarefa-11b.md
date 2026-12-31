# Caixa diário — gates da tarefa 11b ("fora do caixa" respeita a R6 no caixa reaberto)

Disparo da rotina de 2026-12-31, 13:45 (Brasília). Só backend. Tarefa nascida do **achado 2 da revisão da T11**
(`07-revisao-tarefa-11.md`), decidida pela rotina no mesmo disparo (opção **A**, `09-decisao-r6-r7-t11b.md`, D25 da spec).

| Gate | O quê | Resultado | Evidência |
|---|---|---|---|
| G1 | `pint --test` | ✅ | `{"tool":"pint","result":"passed"}`, exit 0 (`linkcut-verificador`) |
| G2 | Suíte do backend | ✅ | **1234 passed, 6668 asserções, 0 falhas**, exit 0. Base antes da T11b: 1232 (+2 testes). `ArchitectureTest` e `QueryBudgetTest` PASS, e **nenhum dos dois aparece no diff** |
| G3 | Frontend | **n.a.** | A tarefa não toca `frontend/`; a parte de tela é a T12 |
| G4 | Auditoria | **n.a.** | Nenhuma dependência nova |
| G5 | ACs provados | ✅ | `07-revisao-tarefa-11b.md`: **9 ACs ✅ / 0 ❌**. Prova de queda abaixo |
| G6 | Isolamento, fronteiras | ✅ | `Sales` **não importa `Cashier`** (`grep -rn "Domain\\Cashier" backend/src/Domain/Sales/` → exit 1, sem ocorrências): o booleano atravessa como primitivo. Join por `tenant_id` e `BelongsToTenant` intactos. Log ganhou só `'reopened'`, sem nome de cliente |
| G7 | Orçamento de consultas | ✅ | `QueryBudgetTest` **sem diff** (`git diff HEAD --stat` vazio nele) e verde. A tarefa troca só o **operador** da mesma consulta (`=` no lugar de `>=`), então o número não muda. **Ressalva:** o teste de `cashier/current` (`QueryBudgetTest.php:661`) compara 1 × 50 movimentos e **não afirma o número absoluto**, então o "9 consultas" da T11 não foi reconfirmado nesta tarefa — foi medido na T11 (`08-performance-tarefa-11.md`) |
| G8 | Smoke no navegador | **n.a.** | Não há navegador na nuvem; tarefa só de backend |
| G9 | Registros atualizados | ✅ | spec (errata R7, AC44, D25), `03-tarefas.md` (T11b e dependência da T12), `00-status.md`, painel, `decisoes.md`, `feitos.md`, `quadro.md` |
| G10 | Revisão independente | ✅ | `linkcut-revisor` em `opus`, contexto novo: **APROVADA COM MENORES**, 0 bloqueante, 1 IMPORTANTE + 5 MENORES |

## Prova de queda dos testes (passo 5 do plano)
Exigência do plano (`03-tarefas.md`, passo 5): desfazer a passagem do booleano em **cada** chamador, rodar, anotar a falha, refazer.
Feito pelo `linkcut-implementador`, um chamador por vez, com restauração conferida por `cmp`:

1. **`ShowCurrentCashier` desfeito** → `CashierUnassignedTest::test_reopened_session_reports_only_the_cash_of_its_own_date` falha em `CashierUnassignedTest.php:172`:
   ```
   Failed asserting that two arrays are identical.
   -    'total_in_cents' => 3000,
   -    'count' => 1,
   +    'total_in_cents' => 7000,
   +    'count' => 3,
   ```
   (o teste da inclusão também cai neste caso, porque a resposta do POST usa o mesmo resumo)
2. **`IncludeUnassignedCashPayments` desfeito** → **só** `::test_reopened_session_includes_only_the_cash_of_its_own_date` falha, em `:187`:
   ```
   Failed asserting that 7000 is identical to 3000.
   ```

Os dois testes, portanto, **caem** quando a correção é desfeita — era o que a lição da T9 deste módulo exigia conferir.
**Observação honesta, da revisão:** a justificativa do plano ("um só não pegaria o esquecimento no outro") vale **num sentido só** — o teste do POST (`:175-196`) cobre os dois chamadores e o do GET (`:160-173`) cobre apenas o `ShowCurrentCashier`. Os dois seguem valendo; a frase do plano é que era otimista.

## Ciclo de correção (1)
Achados da revisão fechados neste disparo:
- **IMPORTANTE — este arquivo não existia.** O passo 5 manda registrar a prova de queda em `06-gates-tarefa-11b.md`, e o implementador a anotou só no `05-implementacao-tarefa-11b.md`. Corrigido: a prova está acima. Falha do orquestrador, não do implementador.
- **MENOR — linha de 186 colunas** no docblock de `ShowCurrentCashier.php:45`, a única acima de 120 nos arquivos tocados. Quebrada.
- **MENOR — dois casos de borda do plano sem assert próprio:** caixa reaberto cuja `business_date` **é a de hoje** (a comanda de hoje tem de continuar entrando — o caso comum de quem reabre o caixa do próprio dia) e comanda com data **posterior a hoje** em caixa reaberto. Cobertos com assert.
- **MENOR — estado nos planos** (`⏳` da T11b e linha de conclusão no `00-status.md`): fechado pelo orquestrador.

## Não verificado
- **MySQL:** `backend/phpunit.xml:26` força SQLite. A igualdade de data é comparada em PHP (`RecordTabPayment.php:68`) e em SQL (`UnassignedCashPayments.php:29`); o predicado de reabertura é o mesmo nos dois, mas a comparação de data em si não foi conferida em MySQL.
- **Navegador:** nada visto em tela; a parte de tela é a T12.
- A revisão **não executou testes** (somente leitura, por limite de ferramentas): os ✅ dela vêm da leitura do código e dos asserts. Quem executou foi o `linkcut-verificador` (G2, suíte inteira) e o implementador (filtro).

## Limite que ficou visível, para o dono (não decidido)
Dinheiro recebido num dia **sem caixa**, anterior à `business_date` do caixa de hoje, não é oferecido por caixa nenhum — a R7 já excluía "data anterior" desde a T11. Antes da T11b, reabrir um caixa mais velho "varria" esse dinheiro para dentro dele, no dia errado; agora não mais. Dar um destino a esse dinheiro (por exemplo, o caixa de hoje aceitar os dias sem caixa) é **regra nova**, fora desta tarefa.
