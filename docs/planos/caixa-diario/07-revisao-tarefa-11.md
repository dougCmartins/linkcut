# Revisão da tarefa T11 — Fora do caixa e vendas em dinheiro no detalhe (0015, Caixa diário)

Gates desta revisão: **G5** (ACs provados), **G6** (segurança, tenant, LGPD, travas), **G10** (parecer).
Revisor: `linkcut-revisor` em contexto novo, 31/12/2026. Somente leitura: nada no código foi alterado.
Base lida: `CLAUDE.md`, `.cursor/rules/02-backend.md`, `.cursor/rules/04-architecture.md`, `docs/adr/0004`, `docs/adr/0005`,
`02-spec.md` (AC44, AC45, AC24, seção 3 item 13, seções 6 a 8), `03-tarefas.md:443-455`, `03-tarefas.md:15-20,506-524`.
Gates G1, G2, G3, G4, G7, G8 e G9 **não foram re-executados** (recebidos do orquestrador); esta revisão confere o código e os testes.

## Veredito: **APROVADA**

Nenhum achado CRITICAL. Os três ACs estão provados por teste que cai se a linha de produção for desfeita.
Dois achados IMPORTANTE e três MENORES ficam registrados abaixo: nenhum bloqueia a T12, mas o nº 1 e o nº 2 merecem
decisão do orquestrador (o nº 2 é divergência de **spec**, não de código).

## ACs

| AC | Resultado | Prova |
|---|---|---|
| **AC44** `cashier/current` traz `unassigned` (total e quantidade) de comandas com data ≥ `business_date` | ✅ | `backend/src/Domain/Orchestrator/Cashier/Tests/Feature/CashierUnassignedTest.php:39-64` (`test_unassigned_cash_is_reported`): 6 pagamentos armados, espera `unassigned = {4500, 2}` e `session.cash_sales_in_cents = 2000`. Produção: `ShowCurrentCashier.php:47-56` + `Sales/Support/UnassignedCashPayments.php:20-29` |
| **AC44** `POST cashier/current/include-unassigned` liga os pagamentos e devolve o resumo | ✅ | `CashierUnassignedTest.php:66-95` (`test_include_attaches_once`): a resposta traz `cash_sales_in_cents = 6500`, `expected_in_cents = 7500` e `unassigned = {0,0}`; as 3 linhas ficam com o `cash_session_id` do caixa. Produção: `Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php:29-46`, `Sales/Actions/AttachUnassignedCashPayments.php:19-33` |
| **AC44** repetir não muda nada | ✅ | `CashierUnassignedTest.php:83-94`: viaja para 11:00, repete, `assertExactJson($first->json())` e `assertSame($afterFirst, $this->paymentsOf($owner))` comparando as linhas inteiras (inclui `updated_at`). Um segundo `UPDATE` mudaria `updated_at` e derrubaria o assert |
| **AC44** não pega Pix, cartão, data anterior nem outro tenant | ✅ | `CashierUnassignedTest.php:97-133` (`test_include_skips_other_methods_dates_and_tenants`): Pix 500, cartão 400 e a comanda de 25/12 ficam `null`; as linhas do tenant B ficam idênticas. Reforço em `CashierIsolationTest.php:77-101` (`test_including_unassigned_cash_keeps_the_other_tenant_out`) e `CashierIsolationTest.php:29-80` (o pagamento sem caixa do tenant B não entra no `unassigned` do A) |
| **AC44** (borda) sem caixa aberto | ✅ | `CashierUnassignedTest.php:135-151`: 409 `CASH_SESSION_NOT_OPEN` e nenhuma linha tocada; `CashierCurrentTest.php:35-53` e `CashierIsolationTest.php:67` exigem `unassigned = {0,0}` no `assertExactJson` |
| **AC45** o detalhe lista as vendas em dinheiro (comanda, cliente, valor, hora) | ✅ | `CashierHistoryTest.php:255-291` (`test_detail_lists_the_cash_sales`): 2 linhas, mais nova primeiro, com `tab_id`, `client_name` ('Bia'/'Ana'), `amount_in_cents` e `paid_at = 2026-12-26T13:00:00+00:00`; Pix, o caixa vizinho e o pagamento solto ficam de fora. Produção: `PresentCashierSession.php:98,107-119`, `Sales/Actions/ListCashPaymentsBySession.php:20-47` |
| **AC45** mesmo número de consultas para 1 ou 30 vendas | ✅ | `backend/tests/Feature/QueryBudgetTest.php:693-705` (`test_cashier_detail_takes_the_same_queries_whatever_the_sales`): compara 1 e 30 vendas, cada uma em comanda própria (`:769-776`), e exige `assertJsonCount` 1 e 30 — um N+1 no nome do cliente daria 29 consultas de diferença |
| **AC24** segue verde | ✅ | `QueryBudgetTest.php:661-675` e `:677-691` **não foram alterados** (confirmado no `git diff`); a consulta nova de `unassigned` é fixa (1 por requisição, só com caixa aberto), então a comparação 1 × 50 movimentos continua valendo. G2/G7 verdes conforme o orquestrador |

Contagem: **8 ✅ / 0 ❌** (AC44 em 5 linhas, AC45 em 2, AC24 em 1).

### Desfazendo a linha de produção (lição das T9 e T10)
- Tirar o `whereNull('tab_payments.cash_session_id')` (`UnassignedCashPayments.php:26`) → a venda de 2.000 já do caixa entra: `test_unassigned_cash_is_reported` espera 4.500 e falha.
- Tirar `where('tab_payments.method', Cash)` (`:27`) → Pix 500 + cartão 400 entram: falha nos dois testes de AC44.
- Tirar `tabs.date >= $fromDate` (`:28`) → a comanda de 25/12 (900) entra: falha.
- Tirar o `unassigned` da resposta (`ShowCurrentCashier.php:39`) → `assertJsonPath('unassigned', ...)` e os `assertExactJson` de `CashierCurrentTest.php:51-52` falham.
- Tirar `withCashSales: true` (`ShowCashSessionDetail.php:23`) → `assertJsonCount(2, 'cash_payments')` falha e o teste de orçamento perde o `assertJsonCount`.
- Trocar a leitura do nome por uma consulta por pagamento → `QueryBudgetTest.php:704` falha.
- **Nenhum assert novo inspeciona SQL**: o padrão da T10 (aspas do SQLite num `preg_match`) não se repete. Os dois `preg_match`/`preg_grep` sobre SQL que existem no módulo (`CashierPermissionTest.php:38`, `CashierCloseTest.php:215`) são anteriores à T11 e não foram tocados; o de `CashierPermissionTest` não usa aspas e casaria em MySQL.

### Testes antigos alterados — conferência linha a linha (o risco nº 1 pedido)
- `CashierCurrentTest.php:51-52`: só **acrescentou** `'unassigned' => [...]` dentro do `assertExactJson`. Nada removido nem afrouxado.
- `CashierIsolationTest.php:55,67-72`: acrescentou um pagamento **sem caixa** no tenant B (`:55`) e exigiu `unassigned = {0,0}` nas duas respostas. Ficou **mais forte**.
- `CashierPermissionTest.php:67`: só acrescentou a rota nova aos dois provedores (barbeiro 403 e sem autenticação 401).
- `CashierHistoryTest.php:247-252`: o `assertExactJson($before->json())` virou `assertSame` do JSON **sem** a chave `cash_payments` + dois asserts novos sobre ela (`[2000]` antes, `[9000, 2000]` depois). A troca é legítima e **não afrouxa**: `assertSame` em arrays aninhados é tão estrito quanto `assertExactJson` (compara tipo e ordem), a intenção original ("os valores gravados do caixa fechado não mudam") continua inteira e a parte nova (lista lida ao vivo) ganhou asserção própria. O helper `payment()` (`:355-368`) virou parametrizado (`?int $sessionId`, `clientName`, `method`) e passou a devolver o modelo; nenhuma chamada antiga mudou de significado.
- `QueryBudgetTest.php:746-779`: `cashierOwner` ganhou o parâmetro opcional `cashSales = 0`; os testes de AC24 chamam sem ele e o fixture deles não mudou. Nada removido.

## Achados

1. **IMPORTANTE — `backend/src/Domain/Sales/Actions/AttachUnassignedCashPayments.php:32`.** O `UPDATE` é
   `whereKey($ids)->update([...])`, sem o `AND cash_session_id IS NULL` que a spec exige ao pé da letra
   (`02-spec.md:162`: "atualiza por `id IN (...) AND cash_session_id IS NULL`"). Hoje é inofensivo — conferi que só
   existem dois escritores da coluna, `StoreTabPayment` via `RecordTabPayment.php:51,67` e esta Action, e os dois
   serializam na trava da linha do caixa aberto (`FindOpenCashSession.php:17-19`) —, mas a correção vira dependente só
   da trava e a defesa barata que a spec pede sumiu. Deveria: acrescentar `->whereNull('cash_session_id')` ao `UPDATE`
   (não é subconsulta em `tabs`, não fere a R11). Uma linha, sem risco.
2. **IMPORTANTE (divergência de spec, não de código) — `backend/src/Domain/Sales/Support/UnassignedCashPayments.php:28`
   com `ShowCurrentCashier.php:53`.** O "fora do caixa" usa `tabs.date >= business_date` do caixa **aberto**, inclusive
   quando esse caixa foi **reaberto de outro dia**. Resultado: num caixa reaberto de 20/12, "Incluir no caixa" puxa o
   dinheiro das comandas de 21/12 até hoje. Isso contraria a R6 aplicada no registro do pagamento
   (`Orchestrator/Tab/Actions/RecordTabPayment.php:68`: caixa reaberto só recebe venda da própria data) e o texto de
   tela `reopenedWarning` (`02-spec.md:252`: "As vendas de hoje não entram nele."). O código segue o **texto literal**
   da R7 (`02-spec.md:75`) e do AC44, por isso não é erro de implementação e não bloqueia. Deveria: o orquestrador levar
   a contradição R6 × R7 ao dono (ou registrar em "Achados" de `03-tarefas.md`); a correção, se vier, é um
   `reopened_at !== null → business_date == tabs.date` nas duas leituras.
3. **MENOR — `backend/src/Domain/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php:34` e
   `backend/src/Domain/Sales/Actions/AttachUnassignedCashPayments.php:21-32`.** A propriedade central da tarefa (caixa
   travado, `SELECT` dos ids sem trava e `UPDATE` **sem** subconsulta em `tabs`; R11 e ADR 0005 item 4) está correta no
   código mas **nenhum teste a guarda**. O módulo tem o padrão pronto para isso (`CashierCloseTest.php:189-219`,
   `CashMovementTest.php:417+`, gramática do SQLite com `/* for update */`). Quem amanhã trocar o `UPDATE` por um join
   em `tabs`, ou tirar o `lock: true`, continua com a suíte verde. Deveria: um teste de trava/transação para a rota
   nova, no padrão já existente (o plano não o exigia; fica como dívida registrada).
4. **MENOR — `backend/src/Domain/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php:37`.** O log novo é
   `cash_payments_included_in_session`; os eventos do caixa usam o prefixo `cashier_*`
   (`Cashier/Actions/OpenCashSession.php:36`, `CloseCashSession.php:46`, `StoreCashMovement.php:33`, e a lista de
   `02-spec.md:288`). Deveria: `cashier_payments_included` (ou equivalente com o prefixo), para o log continuar
   pesquisável por um prefixo só. Conteúdo do log está correto (ids e centavos, sem dado pessoal).
5. **MENOR — `backend/src/Domain/Orchestrator/Cashier/Actions/PresentCashierSession.php:39`.** O docblock do parâmetro
   diz "reads the cash sales of the session **one by one**", e a leitura é uma consulta só
   (`ListCashPaymentsBySession.php:22-36`, provado por `QueryBudgetTest.php:693`). O texto convida ao erro de ler como
   N+1. Deveria: "lists the cash sales of the session (one query); only the detail of a session shows them".

## Conferências de G6 que passaram (sem achado)

- **Isolamento por tenant/unidade (unidade = tenant).** As três consultas novas nascem de `TabPayment::query()`, logo
  levam o `TenantScope` **qualificado** (`Tenant/Models/Concerns/TenantScope.php:19` usa `qualifyColumn`, o que também
  evita o `tenant_id` ambíguo no join). O `->toBase()` **não** perde o escopo: `Eloquent\Builder::toBase()` é
  `applyScopes()->getQuery()` (`vendor/laravel/framework/.../Eloquent/Builder.php:2012-2015`). O `UPDATE` de
  `AttachUnassignedCashPayments.php:32` também sai com `tenant_id = ?`. O join ainda amarra `tabs.tenant_id =
  tab_payments.tenant_id` (`UnassignedCashPayments.php:24`, `ListCashPaymentsBySession.php:24`). Provado por teste em
  `CashierUnassignedTest.php:97-133` e `CashierIsolationTest.php:77-101`.
- **Ordem de travas (ADR 0005, item 4; R11).** A inclusão trava só `cash_sessions` (`FindOpenCashSession.php:17-19`,
  chamado com `lock: true` em `IncludeUnassignedCashPayments.php:34`), lê `tabs` com `SELECT` simples (sem
  `lockForUpdate`, `AttachUnassignedCashPayments.php:21-26`; sem isolamento `SERIALIZABLE` configurado — nada em
  `backend/config/database.php`) e escreve `tab_payments` por chave, **sem subconsulta** (`:32`). Nenhum caminho pede
  trava de comanda depois do caixa. Conferi também os vizinhos: `RecordTabPayment.php:40-51` trava agendamento → comanda
  → caixa e **não** trava as linhas de pagamento (`FindTab.php:30-32` só com `lockLines`, usado apenas em
  `CloseTab.php:63`, que não toca o caixa); `RemoveTabPayment.php:39-53` e `DiscardTab.php:50-61` travam comanda → caixa
  → linha. Não há ciclo possível entre esses fluxos e a inclusão.
- **Idempotência e sem caixa aberto.** Itens do AC44 acima; o 409 usa a exceção de domínio existente
  (`CashSessionNotOpenException`) e sai no envelope com `code` (`CashierUnassignedTest.php:149`).
- **Fronteiras de domínio.** `Sales` não importa `Cashier` e vice-versa; quem cruza é o `Orchestrator`
  (`PresentCashierSession.php:14-16`, `ShowCurrentCashier.php:13`, `IncludeUnassignedCashPayments.php:10`), como manda
  o ADR 0001 e o `ArchitectureTest` (2 passed). `Sales/Support/UnassignedCashPayments.php` **não** é acoplamento novo:
  a pasta `Sales/Support/` já existia (`AllocateCents.php`, `TabTotals.php`), o arquivo só usa modelo e enum do próprio
  `Sales` e serve para a soma e a ligação não divergirem — é o mesmo papel de `Cashier/Support/CashSessionTotals`
  previsto na `02-spec.md:141`. Fica fora da lista de arquivos do plano (`03-tarefas.md:449`), o que é acréscimo
  aceitável e está dentro do domínio permitido. As Actions de `Sales` devolvem `list<CashPaymentData>`, igual a
  `ListTabs.php:23` — sem array cruzando camada no DTO (`.cursor/rules/02-backend.md:15`).
- **LGPD.** A lista **não copia** o nome: `ListCashPaymentsBySession.php:35` lê `tabs.client_name` ao vivo no join, e
  `AnonymizeTabClients.php:21` troca exatamente essa coluna na exclusão da conta do cliente. Logo a anonimização
  aparece no detalhe do caixa sem nenhum passo extra. O caixa continua sem guardar dado de cliente
  (`02-spec.md:289`). O comentário em `PresentCashierSession.php:103` registra a razão.
- **i18n e idioma.** Nenhum texto de usuário entrou no backend (o único `__()` do caminho é o pré-existente
  `client.deleted_name` em `AnonymizeTabClients.php:21`); o front não foi tocado e `cashier.unassigned.*` é T12. Todo
  o código, comentário, log e nome novo está em inglês (regra de ouro 1 do `CLAUDE.md`).
- **N+1 / desempenho.** 1 consulta para a lista do detalhe, 1 para o resumo do "fora do caixa", 1 `SELECT` + 1 `UPDATE`
  na inclusão; nenhuma consulta em laço. `tab_payments.cash_session_id` tem índice próprio
  (`2026_12_26_100100_add_cash_session_id_to_tab_payments.php:15`), que o MySQL usa inclusive para `IS NULL`.
- **Rota, permissão e envelope.** `POST cashier/current/include-unassigned` entrou no grupo `auth:api` + `tenant`
  (`Routes/api.php:8,12`), sem conflito com `current/movements/{movementId}` nem com `sessions/{id}`; `AssertCashierOperator`
  é a primeira linha da Action (`IncludeUnassignedCashPayments.php:31`) e o provedor de permissão cobre a rota
  (`CashierPermissionTest.php:67`). Rota autenticada e só da dona: nada de `throttle` novo, nada de cache a invalidar,
  nada de migração, nenhum segredo no código.
- **Contrato.** `CashierData.unassigned` é obrigatório (`Data/CashierData.php:19`) e `CashierSessionData.cash_payments`
  é anulável com padrão `null` (`:45`), devolvido só no detalhe (`ShowCashSessionDetail.php:23`; a lista do histórico e
  o fechamento seguem com `null`, sem consulta). Bate com a `02-spec.md:191-192`.

## Opinião pedida: `cashier/current` de 8 → 9 consultas

**Aceitável, e era o previsto.** A tabela de custos da própria spec (`02-spec.md:184`) orça esta rota como
"fixo: caixa, movimentos, soma de `Sales`, **fora do caixa**" — a 9ª consulta é exatamente essa quarta leitura. Fatos
que sustentam: ela só roda com caixa aberto (`ShowCurrentCashier.php:49-51`; sem caixa seguiu em 4, G7), é 1 consulta
agregada com índice em `cash_session_id` e não cresce com o número de movimentos nem de vendas, por isso o AC24
continua válido sem alterar o teste (`QueryBudgetTest.php:661-675`). Dava para evitar? Só fundindo-a com
`SummarizeCashPaymentsBySession` num agregado condicional, o que obrigaria a soma do caixa a carregar o join com `tabs`
(hoje ela nem toca `tabs`, `SummarizeCashPaymentsBySession.php:16-21`) e juntaria duas leituras de `Sales` com filtros
diferentes numa só — mais acoplamento e uma consulta mais pesada para economizar uma leve. Não recomendo mexer.

## Não verificado

- Gates G1, G2, G3, G4, G7, G8 e G9 não foram re-executados nesta revisão (sou somente leitura e não rodo a suíte);
  os números usados aqui (1231 passed, `QueryBudgetTest` 30 passed, detalhe em 6 consultas, `current` 8 → 9, inclusão
  em 11) vêm do orquestrador. O que confirmei por leitura é que os testes citados **provam** o que afirmam.
- Comportamento real de travas e deadlock em **MySQL**: a suíte roda em SQLite, onde `lockForUpdate` é no-op (Rk3 da
  spec, `02-spec.md:297`). A análise de ordem de travas acima é por leitura de código, não medida.
- O relato do implementador (`05-implementacao-tarefa-11.md`) e o de desempenho (`08-performance-tarefa-11.md`) não
  foram lidos, de propósito, para a revisão ficar independente.
- Parte de tela do AC44 e do AC45 (aviso, botão e lista no front): é T12, fora desta tarefa.
