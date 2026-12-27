
## G7 — performance (tarefa 5): ✅

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| `QueryBudgetTest` | suíte verde | 24 testes, 140 asserções, verde | ✅ |
| `GET cashier/current`, 1 → 50 movimentos | mesmo número (AC24) | 8 → 8 | ✅ |
| `GET cashier/sessions`, 1 → 30 caixas | mesmo número (AC24) | 5 → 5 | ✅ |
| `GET cashier/movements`, 1 → 50 movimentos | mesmo número (gate extra) | 5 → 5 | ✅ |
| `ListAllCashSessions`, 1 → 30 caixas | sem N+1 | 2 → 2 | ✅ |
| `GET account/export`, 1 → 30 caixas | sem N+1 no caixa | 36 → 36 | ✅ |
| Tetos existentes do `QueryBudgetTest` | não afrouxar | diff com 86 linhas novas e 0 removidas | ✅ |
| k6 (`loadtest/public.js`) | p95 21 ms, horários 15 ms | n.a.: nenhuma rota pública mudou | n.a. |
| Lighthouse celular | ≥ 93, CLS ≈ 0 | n.a.: nenhuma página pública mudou | n.a. |

Como foi medido: `php artisan test --filter=QueryBudgetTest` em `backend/`; contagens por uma cópia temporária do teste, fora do repositório (`G7ProbeTest`, no scratchpad), com o dono autenticado. O `artisan test` marcou os 24 testes como *warning* (`file_get_contents(...)`, mensagem truncada, causa não investigada); o `phpunit` direto terminou `OK (24 tests, 140 assertions)`.

### Os três testes provam o AC24
- `backend/tests/Feature/QueryBudgetTest.php:544-558`, `:560-574` e `:576-590` comparam a contagem dos dois cenários com `assertSame` e conferem o tamanho da resposta (1/50, 1/30, 1/50). Uma consulta por item apareceria como diferença.
- Histórico: os dois cenários têm um caixa aberto (`QueryBudgetTest.php:602`). Só o aberto consulta as vendas em dinheiro (`backend/src/Domain/Orchestrator/Cashier/Actions/PresentCashierSession.php:44-46`). O `present` roda em laço (`ListCashierHistory.php:42`), mas nos fechados não consulta: `AssertCashierOperator.php:15-22` só olha o usuário e, sem movimentos, a lista de barbeiros é vazia (`PresentCashierSession.php:42,56`).
- **Ressalva do executor confirmada.** `backend/src/Domain/Team/Actions/ListStaffNames.php:18-20` devolve vazio sem consultar. Medido sem movimentos: `current` 7 (contra 8) e `movements` 4 (contra 5). É uma diferença fixa de 1, não N+1: com vale, 1 e 50 movimentos dão o mesmo total. Começar os tipos pelo vale (`QueryBudgetTest.php:609-615`) é correto.

### Exportação
- `backend/src/Domain/Cashier/Actions/ListAllCashSessions.php:21-24`: uma consulta para os caixas e uma para todos os movimentos (`with('movements')`); o `sortBy` da linha 28 é em memória. Os mapeadores só leem colunas (`CashSessionMapper.php:17-35`, `CashMovementMapper.php:52-62`).
- `ExportBarbershopData.php:89` só converte o resultado em array; não há consulta por caixa.

### Observação (não bloqueia)
- `GET account/export` mudou e não tem teste de orçamento no `QueryBudgetTest`. O AC24 não pede. Sem ele, um N+1 futuro em `cashier` não seria pego por essa suíte.

### Não verificado
- N+1 nas outras seções da exportação (só o volume do caixa variou na medição).
- Tempo e memória da exportação com muitos caixas (ela carrega tudo, sem paginação).
- Contagens em MySQL (a medição usou o banco configurado no `phpunit.xml`).
