# Caixa diário — gates da tarefa 11 (fora do caixa e vendas em dinheiro no detalhe)

Disparo da rotina de 2026-12-31, 13:45 (Brasília). Commit `101f3b4`. Só backend.
Saídas juntadas pelo orquestrador; quem rodou está em cada linha.

| Gate | O quê | Resultado | Evidência |
|---|---|---|---|
| G1 | `pint --test` | ✅ | `{"tool":"pint","result":"passed"}`, exit 0 (`linkcut-verificador`) |
| G2 | Suíte do backend | ✅ | **1232 passed, 6662 asserções, 0 falhas**, exit 0. Base antes da tarefa: 1208 (+24). `ArchitectureTest` 2 passed; `QueryBudgetTest` PASS |
| G3 | Frontend | ✅ | `vue-tsc --noEmit` exit 0; `vitest run` 1211 passed; `npm run build` ok. O front **não foi tocado** nesta tarefa; rodado para pegar quebra pelos campos novos de `CashierData` |
| G4 | Auditoria | ✅ | `composer audit --no-dev` → "No security vulnerability advisories found."; `npm audit --omit=dev --audit-level=high` → "found 0 vulnerabilities" |
| G5 | ACs provados | ✅ | `07-revisao-tarefa-11.md`: **APROVADA**, 0 bloqueante. AC44 provado em 5 frentes, AC45 em 2, AC24 intocado |
| G6 | Isolamento, fronteiras, LGPD, i18n | ✅ | tenant amarrado nas 3 consultas pelo `TenantScope` qualificado + join `tabs.tenant_id = tab_payments.tenant_id`; `UPDATE` sai com `tenant_id = ?`. Nome do cliente lido ao vivo da comanda, nunca copiado. Código novo em inglês, sem texto de usuário no backend |
| G7 | Orçamento de consultas | ✅ | `08-performance-tarefa-11.md`. Detalhe **6 consultas com 0, 1 e 30 vendas**; `include-unassigned` 11 com 1 e com 30; `cashier/current` 8 → **9** com caixa aberto, 4 sem; comanda de 20 itens segue em 15, Pix 10, dinheiro 11 |
| G8 | Smoke no navegador | **n.a.** | Não há navegador na nuvem, e a T11 é só backend. O smoke da Fase B é da T12 |
| G9 | Registros atualizados | ✅ | `00-status.md`, `03-tarefas.md`, painel, seção 7 da 0015, `feitos.md`, `quadro.md` |
| G10 | Revisão independente | ✅ | `linkcut-revisor` em `opus`, contexto novo, sem o relato do executor: **APROVADA**, 0 bloqueante, 2 IMPORTANTE + 3 MENOR; **4 fechados antes do commit**, 1 virou pergunta ao dono |

## Ciclo de correção (1)
Os 4 achados fechados antes do commit, **cada um provado desfazendo a correção e vendo o teste cair**:

1. **`AttachUnassignedCashPayments.php:33`** — o `UPDATE` não tinha a guarda `cash_session_id IS NULL` que a spec pede literalmente (`02-spec.md:162`). Inofensivo hoje (os dois escritores da coluna serializam na trava da linha do caixa), mas a defesa voltou. Desfeita, o teste cai com `does not match PCRE pattern "/\bcash_session_id\b.? is null/"`.
2. **`CashierUnassignedTest.php:139`, teste novo `test_the_session_is_locked_and_no_tab_is`** — a ordem de travas e o `UPDATE` sem subconsulta estavam corretos mas **sem teste que os guardasse**. Provado em **três quebras**: sem `lock: true` no caixa, com `lockForUpdate()` em `tabs` (caixa → comanda, proibido pelo ADR 0005 item 4) e com o `Attach` em um passo só com subconsulta. As três derrubam o teste. **Lição da T10 aplicada:** o filtro usa `/\b(cash_sessions|tab_payments|tabs)\b/` e asserts sem as aspas do SQLite, então valem também com a crase do MySQL.
3. **`IncludeUnassignedCashPayments.php:37`** — log renomeado para `cashier_unassigned_cash_included`, no prefixo `cashier_*` dos demais (`02-spec.md:288`). Texto, sem teste a derrubar.
4. **`PresentCashierSession.php:39`** — docblock dizia "one by one" onde é 1 consulta só. Texto, sem teste a derrubar.

Depois das correções, G1 e G2 rodaram de novo: pint passed e **1232 testes, 0 falhas**.

## Achado que não virou correção (decisão do dono)
**R6 × R7 no caixa reaberto.** `Sales/Support/UnassignedCashPayments.php:28` usa `tabs.date >= $fromDate` **mesmo em caixa reaberto de outro dia**: um caixa reaberto de 20/12 puxaria o dinheiro de 21/12 em diante. Contraria a **R6**, já aplicada no pagamento (`Orchestrator/Tab/Actions/RecordTabPayment.php:68`, AC38), e o texto `reopenedWarning` (`02-spec.md:252`). Mas segue o **texto literal da R7** (`02-spec.md:75`) e do AC44, que o Fable revisou e aprovou — por isso a revisão não reprovou e o código ficou como está. **A T12 não pode prometer na tela o que o backend não faz.** Está em "Perguntas para o dono" no painel.

## Menores que ficaram abertos
Nenhum.

## Não verificado
- **MySQL:** nada rodou. A ordem de travas é provada por **quais** leituras travadas são pedidas e em que ordem, não pela espera real entre conexões nem pelo InnoDB (`lockForUpdate` é no-op no SQLite; Rk3 da spec, `02-spec.md:297`).
- **Volume:** a lista do detalhe e o `IN (...)` da ligação não têm paginação; acima de 30 vendas crescem em tamanho (não em número de consultas).
- **Navegador:** nada visto em tela; a parte de tela do AC44 e do AC45 é a T12.
