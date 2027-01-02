# Caixa diário — tarefas
Spec: `docs/planos/caixa-diario/02-spec.md` (revisão 2, 2026-12-25). Design system: `02b-design-system.md`. ADR: `docs/adr/0004-comanda-dominio-sales.md`. Decisão: `docs/decisoes/0015-caixa-diario.md` (rascunho em `04-decisao-rascunho.md`). Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa: até 1 dia, pare ao terminar e só segue após revisão (G10).

**Revisão de 25/12 (Fable, rotina 18:45).** Tarefas reconferidas contra a spec e o código de 25/12. O que mudou: T1 reescrita para execução direta (colunas, assinaturas, quem trava, testes); T3 quebrada em T3 e T3b (13 ACs e cerca de 24 testes não cabiam em 1 dia); ACs devolvidos ao texto literal da spec onde tinham sido encurtados (AC9, AC14, AC16, AC18, AC19, AC26); referências `arquivo:linha` corrigidas; testes de transação, de isolamento no domínio e de orçamento da lista de movimentos acrescentados. O escopo aprovado não mudou. O que a revisão fixou e a spec não dizia está marcado **"decidido pela revisão (revisável)"**. Passo da decisão 0015: **P3 cobre T3 + T3b** (a seção 4 da decisão é do arquiteto e não foi editada).

Caminhos relativos à raiz do repositório. `B/` = `backend/src/Domain/`, `BT/` = `backend/tests/`, `F/` = `frontend/src/`, `Cx` = `B/Cashier/Tests`, `OCx` = `B/Orchestrator/Cashier/Tests/Feature`, `FCx` = `F/Domain/Cashier/__tests__`.
Comandos de pronto (com Docker use os alvos do `Makefile`):
- Backend (G1, G2): `cd backend && vendor/bin/pint --test && php artisan test`.
- Frontend (G3): `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

Em todas: G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa) e G10. Código e comentários em inglês. Textos de tela só em `F/i18n/pt-BR.ts`. Action + Data do Spatie; sem Form Request, JsonResource ou Repository. Testes em AAA.

Os `arquivo:linha` foram conferidos em 2026-12-25 (revisão das 18:45). Se a 0012 ou a 0014 andarem, releia antes de editar.

## Fechado antes de começar
- **`StaffData` expõe os dois campos.** `active` (`B/Team/Data/StaffData.php:18`) e `removed_at` (`:21`), preenchidos pelo mapper (`B/Team/Support/StaffDataMapper.php:24,33`). `FindActiveStaffById` **não é criada**: `AddCashMovement` chama `FindStaffById` sem dia (`B/Team/Actions/FindStaffById.php:16-24`) e recusa com `StaffNotFoundException` quem vier `active = false` ou `removed_at !== null`.
- **`StaffMember` no front:** `active` (`F/Domain/Team/team.model.ts:18`) e `removedAt` (`:21`).
- **"Hoje" (seção 7 da spec).** O front não calcula "hoje". `cashier.store` guarda o `today` devolvido por `GET cashier/current` e por `POST cashier/sessions` (os dois devolvem `CashierData`). A tela do histórico, se o store não tiver `today`, chama `cashier/current` antes; monta o período com `periodRange(period, fromIsoDate(today), custom)` (`F/Domain/Finance/History/historyPeriod.ts:25`, `F/utils/date.ts:19`) e passa `today` como `maxDate` do filtro. O `today` de `cashier/sessions` atualiza o store (o período só muda se o dia virou).
- **Quem trava e quem abre a transação (decidido pela revisão, revisável).** A spec dá a `CloseCashSession` e a `StoreCashMovement` assinaturas sem id de caixa (seção 6, "Actions"), logo quem acha o caixa é a própria Action. Regra única: toda Action de escrita do `Cashier` (`StoreCashMovement`, `DeleteCashMovement`, `CloseCashSession`, `ReopenCashSession`) faz ela mesma a leitura do caixa com `lockForUpdate` e confere o estado antes de gravar. Nenhuma Action do `Cashier` abre transação: quem abre é o `Orchestrator` (spec, seção 6, "Transação"), como em `Sales` (`B/Sales/Actions/SealTab.php:23-27` não abre; `B/Orchestrator/Tab/Actions/ReopenTab.php:46` abre). Quando o `Orchestrator` já leu o caixa com trava na mesma transação, a segunda leitura custa 1 consulta e não espera.
- **Exclusão de conta e LGPD.** Exclusão da barbearia: `cash_sessions` e `cash_movements` saem pela cascata de `tenant_id` (`B/Tenant/Actions/DeleteTenant.php:13-16`, chamada em `B/Orchestrator/BarbershopAccount/Actions/DeleteBarbershopAccount.php:63-67`); a T5 prova (AC23). Exclusão de conta de cliente: nada a fazer, o caixa não guarda dado de cliente. `opened_by`, `closed_by`, `reopened_by`, `created_by` e `staff_id` são ids sem FK, como `tabs.closed_by` (`backend/database/migrations/2026_12_07_100000_create_sales_tables.php:23`): se o usuário sair, o id fica órfão e nada quebra. Nenhum log leva `note`, `description` nem `closing_note` (texto livre).

## Ordem, esforço e dependências
| Fase | # | Tarefa | Dias | Tamanho | Complexidade | Depende de | ACs |
|---|---|---|---|---|---|---|---|
| A | T1 | Domínio `Cashier` | 1 | G | alta | — | AC2, AC5, AC19, AC20, AC21 |
| A | T2 | `Sales`: coluna e soma por caixa | 0,5 | P | baixa | — | AC25 |
| A | T3 | API: abrir e caixa atual | 0,5 | M | média | T1, T2 | AC1-AC3, AC12, AC13, AC18, AC19, AC26 |
| A | T3b | API: movimentos | 1 | G | alta | T3 | AC4, AC6-AC9, AC18-AC20 |
| A | T4 | API: fechar, reabrir, histórico | 1 | G | alta | T3b | AC10, AC11, AC14-AC20, AC26 |
| A | T5 | Exportação, exclusão, orçamento, docs | 0,5 | P | média | T4 | AC22-AC24 |
| A | T6 | Front: base, menu, caixa atual, abertura | 1 | G | média | T3 | AC27, AC28, AC31, AC33, AC34, AC49 |
| A | T7 | Front: `BaseSheet`, movimento, fechamento | 1 | G | alta | T3b, T4, T6 | AC29-AC31, AC47 |
| A | T8 | Front: histórico, detalhe, reabrir | 1 | G | média | T4, T7 | AC32, AC34, AC48, AC49 |
| A | T9 | Fechamento da Fase A | 0,5 | P | baixa | T5, T8 | AC21, AC35 |
| B | T10 | Dinheiro da comanda no caixa · ✅ (30/12, `267050e`) | 1 | G | alta | 0012 T7b | AC36-AC43 |
| B | T11 | Fora do caixa e vendas no detalhe (API) · ✅ (31/12, `101f3b4`) | 0,5 | M | média | T10 | AC44, AC45 |
| B | T11b | "Fora do caixa" respeita a R6 no caixa reaberto · ✅ (31/12, `6d546e6`) | 0,5 | P | baixa | T11 | AC44 (errata), R7 |
| B | T12 | Front da Fase B e fechamento · ✅ (31/12, `59388c0`) | 0,5 | M | média | T11; 0012 T9 | AC46 |
| C | T13 | "Concluir" com pagamento: rota e Action · ✅ (02/01, `6d57c9b`) | 1 | G | alta | 0012 T7b, T10 | AC50-AC62 |
| C | T14 | Front: "Concluir com pagamento" e fechamento da Fase C | 1 | G | média | T13 | AC63-AC66, AC31, AC35 |

Totais: **Fase A 8 dias** (10 tarefas), **Fase B 2 dias** (3 tarefas), **Fase C 2 dias** (2 tarefas, pedido 3 do dono), total 12. A spec estima 6 + 1,5: a diferença vem de dividir a A3 (cerca de 20 ACs) em T3, T3b e T4, de dar 1 dia ao histórico (T8) e de separar o backend da Fase B em T10 e T11. T1 e T2 não dependem uma da outra; a rotina executa a T1 primeiro.

---

## Fase A

## T1 — Domínio Cashier: migration, models, totais e Actions (backend, ~1 dia) · ✅ (25/12, 1a26899)
Tamanho G · complexidade alta · depende de: nada.
Objetivo: o domínio `Cashier` com as regras de um caixa aberto por unidade, saldo previsto, fechar e reabrir, sem HTTP, sem transação própria e sem conferir papel.

ACs (texto da spec; a parte de API de cada um fica na tarefa indicada):
- AC2 (parte de domínio; a resposta HTTP é da T3): o banco recusa uma segunda linha aberta do mesmo tenant; caixas fechados se acumulam; outro tenant abre o seu. `OpenCashSession` com caixa aberto lança `CashSessionAlreadyOpenException` (`CASH_SESSION_ALREADY_OPEN`, 409) e nada é criado.
- AC5: o saldo previsto segue a R2 (valor inicial + vendas em dinheiro do caixa + reposições − sangrias − despesas − vales), em centavos, para qualquer mistura de tipos; pode ficar negativo.
- AC19 (parte de modelo; as rotas são da T3, T3b e T4): os modelos são escopados por tenant.
- AC20: 10 aberturas seguidas deixam 1 caixa aberto; lançar movimento, fechar e reabrir leem o caixa com `lockForUpdate` (o teste inspeciona a consulta, como o AC6 da comanda). A parte "dentro de transação" é provada na T3b e na T4, onde a transação é aberta.
- AC21: `ArchitectureTest` verde sem alteração: `Cashier` importa só `Cashier`, `Tenant` e `Shared` (`BT/Feature/ArchitectureTest.php:20,29`).

### Migration (um arquivo)
`backend/database/migrations/2026_12_26_100000_create_cashier_tables.php`. A última existente é `2026_12_25_100000_anonymize_tabs_of_deleted_clients.php`. `down()` remove `cash_movements` e depois `cash_sessions`.

`cash_sessions`:
| Coluna | Tipo (Blueprint) | Nulo | Padrão | Observação |
|---|---|---|---|---|
| `id` | `id()` | não | | |
| `tenant_id` | `foreignId()->constrained()->cascadeOnDelete()` | não | | como `2026_12_07_100000_create_sales_tables.php:15` |
| `status` | `string(10)` | não | `open` | `open` ou `closed` |
| `open_guard` | `unsignedTinyInteger` | sim | | `1` enquanto aberto, NULL ao fechar |
| `business_date` | `date` | não | | |
| `opening_in_cents` | `unsignedInteger` | não | | |
| `note` | `string(120)` | sim | | |
| `opened_at` | `timestamp` | não | | |
| `opened_by` | `unsignedBigInteger` | não | | id de usuário, sem FK |
| `closed_at` | `timestamp` | sim | | |
| `closed_by` | `unsignedBigInteger` | sim | | sem FK |
| `cash_sales_in_cents` | `unsignedInteger` | não | `0` | gravado no fechamento |
| `expected_in_cents` | `integer` (**com sinal**) | sim | | |
| `counted_in_cents` | `unsignedInteger` | sim | | |
| `difference_in_cents` | `integer` (**com sinal**) | sim | | |
| `carry_over_in_cents` | `unsignedInteger` | sim | | |
| `closing_note` | `string(120)` | sim | | |
| `reopened_at` | `timestamp` | sim | | |
| `reopened_by` | `unsignedBigInteger` | sim | | sem FK |
| `created_at`, `updated_at` | `timestamps()` | | | |

Única `(tenant_id, open_guard)`. Índice `(tenant_id, business_date, id)`. O padrão "coluna anulável única, NULL não colide em MySQL nem em SQLite" está em `2026_12_14_100000_create_ownership_transfers_table.php:12-15,28`.

`cash_movements`:
| Coluna | Tipo (Blueprint) | Nulo | Observação |
|---|---|---|---|
| `id` | `id()` | não | |
| `tenant_id` | `foreignId()->constrained()->cascadeOnDelete()` | não | |
| `cash_session_id` | `foreignId()->constrained('cash_sessions')->cascadeOnDelete()` | não | |
| `kind` | `string(12)` | não | `supply`, `withdrawal`, `expense`, `advance` |
| `amount_in_cents` | `unsignedInteger` | não | |
| `description` | `string(40)` | sim | |
| `staff_id` | `unsignedBigInteger` | sim | sem FK entre domínios |
| `one_off_expense_id` | `unsignedBigInteger` | sim | sem FK entre domínios |
| `occurred_on` | `date` | não | |
| `created_by` | `unsignedBigInteger` | não | sem FK |
| `created_at`, `updated_at` | `timestamps()` | | |

Índices: `cash_session_id` e `(tenant_id, occurred_on, id)`.

A suíte roda em SQLite (`backend/phpunit.xml:26`), que não recusa negativo em coluna sem sinal: o tipo `integer` de `expected_in_cents` e `difference_in_cents` é conferido por leitura no G10, não por teste.

### Arquivos (todos novos)
- `B/Cashier/Models/CashSession.php`, `CashMovement.php`: `final`, `BelongsToTenant` (`B/Tenant/Models/Concerns/BelongsToTenant.php:20-48`), sem `softDeletes`, `fillable` sem `tenant_id` forçado e `casts` (enums, inteiros, datas), no formato de `B/Sales/Models/TabPayment.php:15-37`.
- `B/Cashier/Enums/CashSessionStatus.php` (`Open = 'open'`, `Closed = 'closed'`), `CashMovementKind.php` (`Supply = 'supply'`, `Withdrawal = 'withdrawal'`, `Expense = 'expense'`, `Advance = 'advance'`).
- `B/Cashier/Support/CashSessionTotals.php`: `compute(int $opening, int $cashSales, array $sumByKind): CashSessionTotalsData`, função pura e estática (formato de `B/Sales/Support/TabTotals.php`, usado em `B/Sales/Actions/SealTab.php:68`). `$sumByKind` é `array<string, int>` pelo valor do enum; tipo ausente vale 0.
- `B/Cashier/Support/CashSessionMapper.php`, `CashMovementMapper.php`: model → Data, padrão de `B/Catalog/Support/ProductMapper.php` (acrescentados na revisão da T1, A1).
- `B/Cashier/Data/`:
  - `CashSessionData`: todas as colunas de `cash_sessions` menos `tenant_id` e `open_guard`; datas como texto (`business_date` em `Y-m-d`, instantes em ISO 8601, como `B/Sales/Data/TabData.php:100`); `movements: ?DataCollection<CashMovementData>`, `null` fora de `ShowCashSession`.
  - `CashMovementData`: `id`, `cash_session_id`, `kind`, `amount_in_cents`, `description`, `staff_id`, `one_off_expense_id`, `occurred_on`, `created_by`, `created_at`. Sem `staff_name` (o nome é do `Team`; entra na T3).
  - `CashSessionTotalsData`: `supplies_in_cents`, `withdrawals_in_cents`, `expenses_in_cents`, `advances_in_cents`, `expected_in_cents`.
  - `OpenCashSessionData`: `opening_in_cents`, `note` (anulável).
  - `StoreCashMovementData` (já resolvido por quem chama): `kind`, `amount_in_cents`, `description`, `staff_id`, `one_off_expense_id`, `occurred_on`, `created_by`.
  - `CloseCashSessionData`: `counted_in_cents`, `carry_over_in_cents` (padrão 0), `closing_note` (anulável).
  - Sem atributos de validação: a entrada HTTP é validada nas Data do `Orchestrator` (T3, T3b, T4).
- `B/Cashier/Exceptions/` (todas `final`, `extends DomainException`, com `getErrorCode()` e `getHttpStatus()`, formato de `B/Sales/Exceptions/TabClosedException.php:9-25`):
  - `CashSessionNotFoundException`: `CASH_SESSION_NOT_FOUND`, 404.
  - `CashSessionAlreadyOpenException`: `CASH_SESSION_ALREADY_OPEN`, 409.
  - `CashSessionNotOpenException`: `CASH_SESSION_NOT_OPEN`, 409.
  - `CashSessionClosedException(int $cashSessionId, string $businessDate)`: `CASH_SESSION_CLOSED`, 409, com `getErrorData(): array` = `['cash_session_id' => …, 'business_date' => 'Y-m-d']`. `TabClosedException` **não** tem `getErrorData`; o formato desse método está em `B/Orchestrator/StaffMove/Exceptions/StaffHasUpcomingAppointmentsException.php:29-33`, e ele sai em `data` do envelope por `backend/bootstrap/app.php:103-110`.
  - `CashMovementNotFoundException`: `CASH_MOVEMENT_NOT_FOUND`, 404.
- `B/Cashier/Actions/` (um `handle()` cada; assinaturas fixadas pela revisão a partir da spec, seção 6; se alguma não servir, pare e diga):

| Action | `handle(...)` | Faz | Erros |
|---|---|---|---|
| `OpenCashSession` | `(OpenCashSessionData $data, string $businessDate, int $userId): CashSessionData` | insere com `status = open`, `open_guard = 1`, `opened_at = now()`; converte `UniqueConstraintViolationException` (padrão de `B/Review/Actions/CreateReview.php:21-32`) | `CashSessionAlreadyOpenException` |
| `FindOpenCashSession` | `(bool $lock = false): ?CashSessionData` | o caixa com `open_guard = 1` do tenant, ou `null` | — |
| `FindCashSession` | `(int $id, bool $lock = false): CashSessionData` | por id, no escopo do tenant (formato de `B/Sales/Actions/FindTab.php:16-22`) | `CashSessionNotFoundException` |
| `ShowCashSession` | `(int $id): CashSessionData` | caixa + `movements` do mais novo ao mais antigo (`id` decrescente), 2 consultas | `CashSessionNotFoundException` |
| `ShowLastCarryOver` | `(): int` | `carry_over_in_cents` do caixa **fechado** de maior `id`; 0 se não houver | — |
| `StoreCashMovement` | `(StoreCashMovementData $data): CashMovementData` | lê o caixa aberto **com trava** e grava o movimento nele | `CashSessionNotOpenException` |
| `DeleteCashMovement` | `(int $id, int $userId): CashMovementData` (`$userId` = quem remove, vai para o log; ajuste da revisão da T1, A3) | acha o movimento (escopo do tenant), lê o caixa dele **com trava**, apaga e devolve o que apagou (quem chama desfaz a despesa) | `CashMovementNotFoundException`; caixa fechado: `CashSessionClosedException` |
| `CloseCashSession` | `(CloseCashSessionData $data, int $cashSalesInCents, int $userId): CashSessionData` | lê o caixa aberto **com trava**; soma os movimentos por tipo em **uma** consulta agrupada; grava `cash_sales_in_cents`, `expected_in_cents` (por `CashSessionTotals`), `counted_in_cents`, `difference_in_cents` = contado − previsto, `carry_over_in_cents`, `closing_note`, `closed_at`, `closed_by`, `status = closed`, `open_guard = NULL` | `CashSessionNotOpenException`; `carry_over > counted`: `InvalidArgumentException` (estilo de `B/Sales/Actions/StoreTabPayment.php:42-46`; o 422 da API é da Data da T4) |
| `ReopenCashSession` | `(int $id, int $userId): CashSessionData` | lê o caixa **com trava**; volta `status = open`, `open_guard = 1`; grava `reopened_at`, `reopened_by`; limpa `closed_at`, `closed_by`, `counted_in_cents`, `difference_in_cents`, `expected_in_cents`, `carry_over_in_cents`, `closing_note` e zera `cash_sales_in_cents` (R5) | `CashSessionNotFoundException`; já aberto, ou única `(tenant_id, open_guard)` violada por outro aberto: `CashSessionAlreadyOpenException`, e nada muda |

- Logs (spec, seção 8), `Log::info` com ids e centavos, sem texto livre: `cashier_session_opened`, `cashier_session_closed` (previsto, contado, diferença), `cashier_session_reopened` (valores anteriores ao limpar), `cashier_movement_created`, `cashier_movement_removed`.
- Testes: `Cx/Unit/CashSessionTotalsTest.php`; `Cx/Feature/CashSessionUniqueTest.php`, `CashModelTenantTest.php`, `CashSessionConcurrencyTest.php`, `CashSessionLifecycleTest.php`.

### Passos
1. Migration (tabelas acima).
2. Enums, models, exceções, Data e `CashSessionTotals::compute`.
3. Actions de leitura, depois as de escrita, na ordem da tabela.
4. Testes; `ArchitectureTest` por último.

Regras que valem para a tarefa inteira:
- Nenhuma Action abre `DB::transaction` nem confere papel (quem chama confere, como `B/Orchestrator/Tab/Actions/ReopenTab.php:40-44`).
- Nenhum `use Domain\...` fora de `Domain\Cashier`, `Domain\Tenant` e `Domain\Shared` nos arquivos que não são de teste. Os testes podem usar `Domain\Identity\Models\User` para criar tenants, como `B/Sales/Tests/Feature/TabModelTenantTest.php:7,25-26`.
- Toda consulta sai dos models (escopo do tenant); nada de `withoutTenantScope` nem `DB::table`.

Não tocar: `Sales/*`, `Finance/*`, `Team/*`, `Orchestrator/*`, `frontend/`, `backend/routes/`, migrations antigas, `ArchitectureTest.php`, `docs/` (a linha de `Cashier` em `docs/arquitetura.md` é da T5).

### Testes exigidos
| AC | Arquivo › método | O que prova |
|---|---|---|
| AC2 | `CashSessionUniqueTest::test_database_refuses_two_open_sessions_of_a_tenant` | segunda linha com `open_guard = 1` do mesmo tenant, criada pelo model: `UniqueConstraintViolationException` |
| AC2 | `CashSessionUniqueTest::test_closed_sessions_pile_up_and_another_tenant_opens` | 3 caixas com `open_guard` NULL + 1 aberto no tenant A; o tenant B abre o seu |
| AC2 | `CashSessionUniqueTest::test_opening_with_an_open_session_is_refused` | `OpenCashSession` duas vezes: a segunda lança `CashSessionAlreadyOpenException` e a contagem fica em 1 |
| AC5 | `CashSessionTotalsTest::test_expected_adds_and_subtracts_each_kind` | valores diferentes por parcela; cada total e o previsto exatos; tipo ausente vale 0 |
| AC5 | `CashSessionTotalsTest::test_expected_may_be_negative` | saídas maiores que as entradas: previsto < 0 |
| AC19 | `CashModelTenantTest::test_models_are_scoped_by_tenant` | no tenant A, `CashSession` e `CashMovement` não listam nem acham por id as linhas de B (molde: `B/Sales/Tests/Feature/TabModelTenantTest.php:22-79`) |
| AC19, G6 | `CashModelTenantTest::test_actions_do_not_reach_another_tenant` | no tenant A, com ids de B: `FindCashSession`, `ShowCashSession` e `ReopenCashSession` lançam `CashSessionNotFoundException`; `DeleteCashMovement` lança `CashMovementNotFoundException`; `FindOpenCashSession` e `ShowLastCarryOver` devolvem `null` e 0 com B tendo caixa aberto e fechado; nada de B muda |
| AC20 | `CashSessionConcurrencyTest::test_ten_openings_leave_one_open_session` | 10 chamadas de `OpenCashSession`: 1 devolve o caixa, 9 lançam `CashSessionAlreadyOpenException`; 1 linha aberta |
| AC20 | `CashSessionConcurrencyTest::test_writes_read_the_session_with_a_lock` | provedor com `StoreCashMovement`, `DeleteCashMovement`, `CloseCashSession` e `ReopenCashSession`, cada uma dentro de `DB::transaction` aberta pelo teste: a primeira consulta em `cash_sessions` é um `select` que termina com a marca da trava e filtra `"cash_sessions"."tenant_id" = ?`, e vem antes de qualquer `insert`, `update` ou `delete`. Gramática com a marca copiada de `B/Orchestrator/Tab/Tests/Feature/CloseTabConcurrencyTest.php:30,63-97` (em SQLite prova que a trava é pedida, não que duas conexões esperam) |
| AC21 | `BT/Feature/ArchitectureTest.php` (existente) | verde, sem editar o arquivo |
| apoio (R3, R4, R5) | `CashSessionLifecycleTest::test_close_records_expected_difference_and_carry_over` | abrir, 4 movimentos de tipos diferentes, fechar com `cash_sales` informado: colunas gravadas, `open_guard` NULL; fechar de novo: `CashSessionNotOpenException` e os valores não mudam |
| apoio (R4) | `CashSessionLifecycleTest::test_closed_session_refuses_movement_and_removal` | com o caixa fechado: `StoreCashMovement` lança `CashSessionNotOpenException`; `DeleteCashMovement` lança `CashSessionClosedException` com `getErrorData()` = id e `business_date`; o movimento continua lá |
| apoio (R5) | `CashSessionLifecycleTest::test_reopen_clears_the_closing_and_is_refused_with_another_open` | reabrir limpa as colunas da tabela de Actions e grava `reopened_at/by`; com outro aberto, ou já aberto: `CashSessionAlreadyOpenException` e nada muda |

Os três testes de apoio não substituem os ACs de API da T3b e da T4 (AC9 a AC11, AC16): existem porque essas tarefas não podem editar `Cashier/*`.

Gates: G1, G2, G4 (n.a., sem dependência nova), G5 (tabela acima), G6 (`CashModelTenantTest`, os dois métodos), G7 (n.a., sem endpoint), G8 (n.a., sem tela), G9, G10 (inclui conferir por leitura os dois `integer` com sinal e a ausência de `DB::transaction`).
Comandos: `cd backend && php artisan test --filter='CashSession|CashModel|ArchitectureTest'`; pronto: comando de backend.

## T2 — Sales: coluna cash_session_id e soma por caixa (backend, ~0,5 dia) · ✅ (26/12, e001ccc)
Tamanho P · complexidade baixa · depende de: nada.
Objetivo: o pagamento poder guardar o caixa e o `Sales` somar o dinheiro de um caixa. Ninguém grava o campo por HTTP nesta fase (isso é a T10).
ACs:
- AC25: Migration aditiva: `tab_payments.cash_session_id` anulável; linhas existentes sobrevivem com NULL. A soma por caixa conta só `method = cash` daquele caixa e daquele tenant.

Arquivos:
- Novos: `backend/database/migrations/2026_12_26_100100_add_cash_session_id_to_tab_payments.php` (`unsignedBigInteger('cash_session_id')->nullable()->index()`, sem FK entre domínios; `down()` remove o índice e depois a coluna); `B/Sales/Actions/SummarizeCashPaymentsBySession.php` (`handle(int $cashSessionId): CashSessionPaymentsData`); `B/Sales/Data/CashSessionPaymentsData.php` (`total_in_cents`, `count`); `B/Sales/Tests/Feature/CashSessionPaymentsTest.php`.
- Editar:
  - `B/Sales/Models/TabPayment.php:19-37`: `cash_session_id` em `fillable` e `casts` (`integer`).
  - `B/Sales/Data/TabPaymentData.php:14-21`: `public readonly ?int $cash_session_id = null` como **último** parâmetro.
  - `B/Sales/Data/TabData.php:73-80`: passar `cash_session_id` (é o único `new TabPaymentData(` do backend; a spec não cita o arquivo).
  - `B/Sales/Data/StoreTabPaymentData.php:14-20`: `?int $cash_session_id = null` como último parâmetro.
  - `B/Sales/Actions/StoreTabPayment.php:28-34`: gravar o id recebido.

Passos: migration; model e Data; `StoreTabPayment`; soma com `count(*)` e `coalesce(sum(amount_in_cents), 0)` em **uma** consulta pelo model escopado, filtrando `cash_session_id` e `method = cash` (formato do agregado em `B/Finance/Actions/ListHistory.php:41`).
Não tocar: `SealTab`, `FindTab`, `Orchestrator/*`, `Finance/*`, `Cashier/*`, `frontend/`, `RedactMoneyForStaff.php`, asserts existentes. Se algum assert existente quebrar com o campo novo na resposta, pare e diga.
Testes exigidos:
- AC25 `CashSessionPaymentsTest::test_existing_payments_survive_with_null_session`: pagamento criado sem informar o campo fica com NULL e `TabData` o devolve `null` (molde: `B/Sales/Tests/Feature/MigrationTest.php:21-67`).
- AC25 `CashSessionPaymentsTest::test_sum_counts_only_cash_of_that_session`: dinheiro do caixa entra; Pix, cartão, dinheiro de outro caixa, dinheiro sem caixa e dinheiro de **outro tenant com o mesmo `cash_session_id`** ficam fora; caixa sem pagamento devolve total 0 e quantidade 0.
- AC25 `CashSessionPaymentsTest::test_store_tab_payment_keeps_the_given_session`: `StoreTabPayment` com e sem o id.
- `TabLifecycleTest`, `TabIsolationTest`, `TabModelTenantTest` e `ReopenThroughTabTest` verdes sem alterar asserts.
Gates: G1, G2, G4 (n.a.), G5, G6 (outro tenant com o mesmo id na soma), G7 (n.a., sem endpoint; a soma entra no orçamento da T5), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashSessionPaymentsTest|TabLifecycleTest|TabIsolationTest|TabModelTenantTest|ReopenThroughTabTest'`; pronto: comando de backend.
Atenção: `TabPaymentData.php`, `StoreTabPaymentData.php` e `StoreTabPayment.php` também são editados pela 0012 T7b (Rk8 da spec). Releia antes de editar.

## T3 — API do caixa: abrir e caixa atual (backend, ~0,5 dia) · ✅ (26/12, 2ddf4d6)
Tamanho M · complexidade média · depende de: T1, T2.
Objetivo: `GET cashier/current` e `POST cashier/sessions`, só para a dona, com a base do fluxo (papel, apresentação, controller, rotas) que a T3b e a T4 reutilizam.
ACs:
- AC1: Dado a dona sem caixa aberto, quando envia `POST cashier/sessions` com `opening_in_cents` e `note`, então nasce 1 caixa `open` com `business_date` = hoje da unidade (fuso diferente do servidor, relógio perto da virada), `opened_by` = usuário.
- AC2 (API): Dado caixa aberto, quando abre outro, então 409 `CASH_SESSION_ALREADY_OPEN` e nada é criado.
- AC3: `opening_in_cents` fora de 0 a 10.000.000 ou `note` com mais de 120: 422, nada criado.
- AC12: `GET cashier/current` sem caixa aberto devolve `session: null` e `suggested_opening_in_cents` = o que ficou do último caixa fechado (0 se nunca houve).
- AC13: `GET cashier/current` com caixa aberto devolve o resumo (inicial, vendas em dinheiro, total por tipo, previsto), os movimentos do mais novo ao mais antigo e `is_from_previous_day` = verdadeiro quando `business_date` é anterior ao hoje da unidade.
- AC18 (rotas desta tarefa): Barbeiro da equipe recebe 403 `OWNER_REQUIRED`, e nada é lido nem gravado; sem login: 401.
- AC19 (rotas desta tarefa): o resumo nunca traz dado do tenant B.
- AC26 (parte de leitura): Dado pagamentos em dinheiro com `cash_session_id` do caixa aberto, então `cashier/current` mostra `cash_sales_in_cents` e ele entra no previsto. ("Ao fechar, o valor fica gravado no caixa" é da T4.)

Arquivos:
- Novos em `B/Orchestrator/Cashier/`: `Actions/` `AssertCashierOperator`, `PresentCashierSession`, `ShowCurrentCashier`, `OpenCashier`; `Data/` `OpenCashierData` (`opening_in_cents` inteiro 0 a 10.000.000; `note` opcional ≤ 120), `CashierData` (`today`, `session`, `suggested_opening_in_cents`), `CashierSessionData`, `CashierMovementData` (com `staff_name`); `Controllers/CashierController.php`; `Routes/api.php`; `Tests/Feature/CashierOpenTest.php`, `CashierCurrentTest.php`, `CashierPermissionTest.php`, `CashierIsolationTest.php`.
- Editar: `backend/routes/api.php` (um `require` antes do comentário "Keep last", linha 40).
- Reusar: `B/Tenant/Context/TenantClock.php:18-26`; `B/Team/Exceptions/OwnerRequiredException.php:9-25`; mesmo teste de papel de `B/Orchestrator/Tab/Actions/ReopenTab.php:40-44`; `B/Team/Actions/ListStaffNames.php:16-27` para os nomes em lote (ela lê **sem** escopo de tenant, `:22`: passe só os `staff_id` dos movimentos já lidos do tenant atual); `SummarizeCashPaymentsBySession` (T2); `ShowCashSession`, `FindOpenCashSession`, `ShowLastCarryOver`, `OpenCashSession` e `CashSessionTotals` (T1).

Passos:
1. `AssertCashierOperator`: só `UserRole::Owner`, senão `OwnerRequiredException` de `Team`. É a primeira linha de toda Action do fluxo, antes de qualquer leitura.
2. `PresentCashierSession`: de um `CashSessionData` com movimentos monta o `CashierSessionData`. Caixa aberto: totais por tipo somados em memória dos movimentos, `cash_sales_in_cents` de `SummarizeCashPaymentsBySession`, previsto por `CashSessionTotals`. Caixa fechado: usa os valores gravados. Nomes dos profissionais em **uma** consulta.
3. `ShowCurrentCashier` e `OpenCashier` (em `DB::transaction`; `business_date` de `TenantClock::today()`). A resposta **não** leva `unassigned` nem `cash_payments` (entram na T11).
4. Rotas `auth:api` + `tenant`, prefixo `cashier`. Sucesso devolve o Data, sem envelope (testes usam `assertSuccessful`).

"Último caixa fechado" (decisão 0015, seção 2): o fechado de maior `id`, para que reabrir um antigo não mude a sugestão.
Não tocar: `Finance/*`, `Team/*`, `Sales/*` (T2), `Cashier/*` (se faltar algo, pare e diga), `frontend/`, `RedactMoneyForStaff.php`.
Testes exigidos:
- AC1 `CashierOpenTest::test_owner_opens_on_the_unit_today` (fuso da unidade diferente do servidor, relógio perto da virada).
- AC2 `CashierOpenTest::test_second_open_is_refused`.
- AC3 `CashierOpenTest::test_invalid_opening_is_rejected` (provedor: −1, 10.000.001, `note` com 121).
- AC12 `CashierCurrentTest::test_without_session_suggests_the_last_carry_over` (nunca houve: 0; com 2 fechados: o de maior `id`).
- AC13 `CashierCurrentTest::test_open_session_shows_summary_and_movements` (movimentos criados pelos models, com vale: `staff_name` preenchido), `::test_session_left_open_overnight_is_flagged`.
- AC26 `CashierCurrentTest::test_cash_payments_of_the_session_enter_the_expected_balance` (pagamentos criados pelo model com `cash_session_id`; Pix do mesmo caixa fica fora).
- AC18 `CashierPermissionTest::test_team_barber_is_refused_on_every_route` (provedor com as rotas desta tarefa; corpo válido, senão o 422 da Data vem antes do 403; confere que nenhum caixa foi criado), `::test_routes_require_authentication`.
- AC19 `CashierIsolationTest::test_current_never_shows_another_tenant` (B com caixa aberto, movimentos e um fechado com "fica para o próximo": A recebe `session: null` e sugestão 0).
Gates: G1, G2, G4 (n.a.), G5, G6 (`CashierIsolationTest`; sem rota pública), G7 (orçamento na T5, AC24), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashierOpenTest|CashierCurrentTest|CashierPermissionTest|CashierIsolationTest|ArchitectureTest'`; pronto: comando de backend.

## T3b — API do caixa: movimentos (backend, ~1 dia) · ✅ (26/12, 18f5a8e)
Tamanho G · complexidade alta (cruza `Cashier`, `Finance` e `Team` numa transação) · depende de: T3.
**Da revisão da T3 (26/12):** o teste de vale com `staff_id` de outro tenant é obrigatório, porque `ListStaffNames` lê sem escopo e mostraria o nome; mover a fábrica `cashSession()`, repetida em dois testes da T3, para um trait (A4); dar nomes diferentes aos dois profissionais em `CashierCurrentTest` (A2); acrescentar os limites aceitos 0, 10.000.000 e nota com 120 em `CashierOpenTest` (A3).
Objetivo: `POST cashier/current/movements` e `DELETE cashier/current/movements/{movementId}`, os dois devolvendo `CashierData`.
ACs:
- AC4: Dado caixa aberto, quando lança reposição ou sangria (`amount_in_cents` 1 a 10.000.000), então o movimento guarda tipo, valor, descrição, `occurred_on` (hoje da unidade) e `created_by`; sem caixa aberto: 409 `CASH_SESSION_NOT_OPEN`.
- AC6: Saída maior que o saldo previsto é aceita e o previsto fica negativo (D5).
- AC7: Vale (`advance`) exige `staff_id` de profissional ativo e não removido desta unidade. `AddCashMovement` recusa com 404 `STAFF_NOT_FOUND`, sem gravar nada, o profissional: inexistente; de outro tenant; removido (`removed_at` preenchido); desativado (`active = false`, o que inclui o transferido e o emprestado para fora, na linha de origem). O emprestado **para** esta unidade tem linha ativa aqui e é aceito. O vale não cria despesa e não altera `commission_entries`.
- AC8: Despesa (`expense`) exige `description` (1 a 40); cria 1 despesa avulsa com o mesmo valor, a mesma descrição e data = hoje da unidade, e o movimento guarda `one_off_expense_id`; o mês até hoje soma essa despesa uma vez. Se qualquer passo falhar, nem a despesa nem o movimento ficam gravados (a transação é do `Orchestrator`).
- AC9: Remover movimento de caixa aberto: o movimento some e o previsto volta; se era `expense`, a despesa avulsa é apagada (some do mês); se a despesa já tinha sido apagada em Despesas, remove sem erro. Movimento de caixa fechado: 409 `CASH_SESSION_CLOSED`. Movimento inexistente ou de outro caixa: 404 `CASH_MOVEMENT_NOT_FOUND`.
- AC18 e AC19 (rotas desta tarefa): barbeiro 403, sem login 401; movimento do tenant B: 404.
- AC20 (movimento): lançar e remover leem o caixa com `lockForUpdate` dentro de transação.

Arquivos:
- Novos em `B/Orchestrator/Cashier/`: `Actions/AddCashMovement.php`, `RemoveCashMovement.php`; `Data/AddCashMovementData.php` (`kind` enum; `amount_in_cents` 1 a 10.000.000; `description` ≤ 40, obrigatória em `expense`; `staff_id` inteiro, obrigatório em `advance` e proibido nos outros); `Tests/Feature/CashMovementTest.php`.
- Editar: `CashierController.php`, `Routes/api.php` (`whereNumber('movementId')`), `CashierPermissionTest.php` e `CashierIsolationTest.php` (rotas novas).
- Reusar: `B/Finance/Actions/CreateOneOffExpense.php:17-29` (confere a dona de novo, `:19`, e a data não futura, `:20`), `DeleteOneOffExpense.php:16-22` (apaga com `softDeletes`; já apagada: `ExpenseNotFoundException`, `:19`); limites de `B/Finance/Data/OneOffExpenseInputData.php:19-23`; `B/Team/Actions/FindStaffById.php:16-24`.

Passos:
1. `AddCashMovement`, em `DB::transaction`, depois de `AssertCashierOperator`: lê o caixa aberto com trava (`FindOpenCashSession(lock: true)`; sem caixa: `CashSessionNotOpenException`, antes de criar a despesa); se `advance`, resolve o profissional (ver "Fechado antes de começar"); se `expense`, `CreateOneOffExpense` com data = hoje da unidade; `StoreCashMovement` com `occurred_on` de `TenantClock` e `created_by` do usuário.
2. `RemoveCashMovement`, em transação: `DeleteCashMovement` com o id do usuário (404 ou 409 saem dela); se o removido tem `one_off_expense_id`, `DeleteOneOffExpense` ignorando `ExpenseNotFoundException`. Monte a resposta (`ShowCurrentCashier`) **depois** da transação: `DeleteCashMovement` lê o movimento antes da trava, e em MySQL a leitura na mesma transação pode omitir um movimento concorrente (revisão da T1).
3. As duas devolvem o `CashierData` de `ShowCurrentCashier`.

Não tocar: `Finance/*`, `Team/*`, `Sales/*`, `Cashier/*` (se faltar algo, pare e diga), `frontend/`.
Testes exigidos (`CashMovementTest`, salvo indicação):
- AC4 `::test_supply_and_withdrawal_are_recorded`, `::test_movement_needs_an_open_session` (inclui `expense` sem caixa: nenhuma despesa criada), `::test_invalid_amount_is_rejected` (0 e 10.000.001; `staff_id` em tipo que não é vale).
- AC6 `::test_withdrawal_above_the_balance_is_accepted`.
- AC7 `::test_advance_needs_an_active_staff_of_this_unit` (provedor: inexistente, outro tenant, removido, desativado, emprestado para fora; em todos 404 e nenhum movimento), `::test_advance_to_a_borrowed_barber_is_accepted`, `::test_advance_writes_no_expense_and_no_commission`.
- AC8 `::test_expense_creates_one_expense_counted_once` (o mês até hoje sobe exatamente o valor), `::test_expense_without_description_is_rejected`, `::test_failed_movement_leaves_no_expense` (falha forçada depois da despesa criada, por exemplo um ouvinte `CashMovement::creating` que lança; nenhum teste do repositório faz isso hoje, não verificado).
- AC9 `::test_removing_a_movement_restores_the_balance`, `::test_removing_an_expense_movement_removes_the_expense` (inclui o caso da despesa já apagada em Despesas), `::test_closed_session_refuses_changes` (409 com `data.cash_session_id` e `data.business_date`; lançar em caixa fechado: 409 `CASH_SESSION_NOT_OPEN`), `::test_unknown_movement_is_not_found`.
- AC18 provedor de `CashierPermissionTest` com as duas rotas (corpo válido; nenhum movimento nem despesa criados). AC19 `CashierIsolationTest::test_other_tenant_movement_is_not_found` (o movimento de B continua lá).
- AC20 `::test_movement_writes_lock_the_session_inside_a_transaction`: na consulta com a marca da trava (gramática de `CloseTabConcurrencyTest.php:63-80`), `DB::transactionLevel()` é maior que o nível de antes da chamada (o `RefreshDatabase` já segura um). `Cx/Feature/CashSessionConcurrencyTest` segue verde.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento do movimento e do profissional de outro tenant), G7 (orçamento na T5), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashMovementTest|CashierPermissionTest|CashierIsolationTest|CashSessionConcurrencyTest|ArchitectureTest'`; pronto: comando de backend.

## T4 — API do caixa: fechar, reabrir, histórico e movimentos (backend, ~1 dia) · ✅ (26/12, 43dbde8)
Tamanho G · complexidade alta · depende de: T3b.
**Da revisão da T3 (26/12):** `PresentCashierSession` devolve totais 0 e previsto errado, sem erro, quando recebe um caixa sem os movimentos carregados (A1): resolver aqui, e testar o ramo do caixa fechado, que ainda não tem teste.
**Da revisão da T3b (26/12):** acrescentar em `CashMovementTest` o caso "caixa antigo fechado e outro aberto": remover um movimento do antigo dá 409 `CASH_SESSION_CLOSED`, não 404 (M1; o "de outro caixa: 404" do AC9 vale só para outra unidade). Em `CloseCashierData`, não dar `= null` a campo com regra de obrigatório: o laravel-data pula as regras do campo ausente que tem valor padrão.
Objetivo: `POST cashier/current/close`, `POST cashier/sessions/{id}/reopen`, `GET cashier/sessions`, `GET cashier/sessions/{id}`, `GET cashier/movements`.
ACs:
- AC10: Dado caixa aberto, quando fecha com `counted_in_cents` e `carry_over_in_cents`, então grava `expected_in_cents`, `cash_sales_in_cents`, `counted_in_cents`, `difference_in_cents` = contado − previsto, `carry_over_in_cents`, `closed_at`, `closed_by`, `status = closed`; `carry_over` maior que o contado: 422. Sem `carry_over`, vale 0.
- AC11: Fechar sem caixa aberto, ou pela segunda vez: 409 `CASH_SESSION_NOT_OPEN`; os valores do primeiro fechamento não mudam.
- AC14: `GET cashier/sessions?from=&to=&cursor=` devolve os caixas com `business_date` no período, do mais novo ao mais antigo, em fatias de 50 por cursor (`items`, `next_cursor`, e `today` da unidade), cada caixa com previsto, contado e diferença; a segunda fatia continua de onde a primeira parou, sem repetir nem pular; `from` depois de `to`, data inválida ou período maior que 366 dias: 422.
- AC15: `GET cashier/sessions/{id}` devolve o caixa com resumo e movimentos; fechado usa os valores gravados.
- AC16: Dado caixa fechado e nenhum aberto, quando a dona reabre, então volta a `open`, grava `reopened_at` e `reopened_by`, limpa contado, diferença, o que fica e `closed_at`; com outro caixa aberto, ou já aberto: 409 `CASH_SESSION_ALREADY_OPEN` e nada muda.
- AC17: `GET cashier/movements?from=&to=&kind=&cursor=` devolve os movimentos do período por `occurred_on` (com o tipo, se informado), em fatias de 50 por cursor, e, só na primeira fatia, o total por tipo do período inteiro; período maior que 366 dias: 422.
- AC18 e AC19 (todas as rotas): barbeiro 403 e sem login 401 em toda rota `cashier/*`; 404 em toda rota com `{id}` de caixa do tenant B; listas nunca trazem dado de B.
- AC20: fechar e reabrir leem o caixa com `lockForUpdate` dentro de transação.
- AC26 (parte do fechamento): ao fechar, o valor das vendas em dinheiro fica gravado no caixa.

Arquivos (novos): `B/Cashier/Actions/ListCashSessions.php`, `ListCashMovements.php`, `SummarizeCashMovementsBySession.php` (ids → soma por tipo de cada caixa, **uma** consulta agrupada) e as Data de entrada e de página em `B/Cashier/Data/`; `B/Orchestrator/Cashier/Actions/CloseCashier`, `ReopenCashier`, `ShowCashSessionDetail`, `ListCashierHistory`, `ListCashierMovements`; `Data/` `CloseCashierData` (`counted_in_cents` 0 a 100.000.000; `carry_over_in_cents` opcional, ≤ contado; `closing_note` opcional ≤ 120), `CashierPeriodData`, `CashMovementQueryData`, `CashierHistoryPageData`, `CashMovementPageData`, `CashKindTotalData`; `Tests/Feature/CashierCloseTest.php`, `CashierReopenTest.php`, `CashierHistoryTest.php`, `CashMovementReportTest.php`.
Editar: `CashierController.php`, `Routes/api.php` (`whereNumber('id')`), `CashierPermissionTest.php` e `CashierIsolationTest.php` (rotas novas no provedor).
Reusar: cursor e totais só na primeira fatia de `B/Finance/Actions/ListHistory.php:22,26-34`; `ShowCashSession`, `CloseCashSession`, `ReopenCashSession` (T1); `PresentCashierSession` (T3).
Esta é a única tarefa depois da T1 que cria arquivo em `B/Cashier/` (as três leituras de lista). Não edita os arquivos da T1.

Passos:
1. `CloseCashier`: transação; `FindOpenCashSession(lock: true)` (sem caixa: 409); `SummarizeCashPaymentsBySession` com o id; `CloseCashSession`. Devolve `CashierSessionData`.
2. `ReopenCashier`: transação; `ReopenCashSession` (o 409 da única `(tenant_id, open_guard)` já sai dela). Devolve `CashierData`.
3. Listas. `ListCashSessions` ordena por `business_date` e `id` decrescentes (índice `(tenant_id, business_date, id)`). Os itens do histórico usam os valores gravados; os totais por tipo saem de **uma** consulta agrupada para os ids da fatia; o caixa aberto, se estiver na fatia, tem o previsto calculado (mais 1 soma no `Sales`). Nomes de profissionais em uma consulta por fatia. Nunca consulta por linha.
4. Teto de período: 366 dias, como `F/Domain/Finance/History/historyPeriod.ts:8`.

Não tocar: `Finance/*`, `Sales/*`, `Team/*`, `frontend/`, os arquivos de `Cashier/*` criados na T1.
Testes exigidos:
- AC10 `CashierCloseTest::test_close_records_count_difference_and_carry_over` (sobra e falta; sem `carry_over` vale 0), `::test_carry_over_above_the_count_is_rejected`.
- AC11 `CashierCloseTest::test_closing_twice_keeps_the_first_values` (inclui fechar sem nunca ter aberto).
- AC26 `CashierCloseTest::test_close_records_the_cash_sales` (pagamento em dinheiro criado pelo model com `cash_session_id`; entra em `cash_sales_in_cents` e no previsto gravados).
- AC14 `CashierHistoryTest::test_history_lists_sessions_of_the_period`, `::test_history_is_sliced_by_cursor` (51 caixas: 50 + 1, sem repetir nem pular), `::test_invalid_period_is_rejected` (provedor: `from > to`, data inválida, 367 dias).
- AC15 `CashierHistoryTest::test_detail_of_a_closed_session_uses_the_recorded_values` (um pagamento ligado depois do fechamento não muda a resposta).
- AC16 `CashierReopenTest::test_owner_reopens_a_closed_session`, `::test_reopen_with_another_open_is_refused` (inclui reabrir o que já está aberto; nada muda).
- AC17 `CashMovementReportTest::test_report_filters_by_period_and_kind_with_totals`, `::test_report_is_sliced_and_totals_cover_the_whole_period` (a segunda fatia vem sem totais), `::test_period_above_one_year_is_rejected`.
- AC18 provedor ampliado (5 rotas). AC19 `CashierIsolationTest::test_other_tenant_session_and_movement_are_not_found` (detalhe e reabrir com id de B: 404, B intacto) e `::test_lists_never_show_another_tenant` (histórico e movimentos).
- AC20 `CashierCloseTest::test_close_and_reopen_lock_the_session_inside_a_transaction` (mesma técnica da T3b); `CashSessionConcurrencyTest` verde.
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (orçamento na T5), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='Cashier|CashMovement|CashSession'`; pronto: comando de backend.

## T5 — Exportação, exclusão, orçamento de consultas e docs (backend, ~0,5 dia) · ✅ (27/12, f4eacef)
Tamanho P · complexidade média · depende de: T4.
**Da revisão da T4 (26/12):** (M1) `cursor` forjado em `cashier/sessions` e `cashier/movements` dá 500 (`cursor=e30`) ou cai na primeira fatia; deve dar 422 (`OC/Data/CashierPeriodData.php:28`, `CashMovementQueryData.php:29`). Corrigir aqui, só no caixa; o mesmo defeito em `B/Finance/Actions/ListHistory.php:28` fica para o quadro de bugs. (M2) acrescentar em `CashierHistoryTest` um caso perto da virada do dia, que prove que `today` é o da unidade e não o de UTC. Acrescentar também `cashier/movements` com `kind` na segunda fatia.
ACs:
- AC22: A exportação de dados da barbearia traz a chave nova `cashier` com os caixas e os movimentos só do tenant atual.
- AC23: Excluir a barbearia remove caixas e movimentos dela e deixa os de outro tenant.
- AC24: `GET cashier/current` faz o mesmo número de consultas com 1 ou 50 movimentos; `GET cashier/sessions` com 1 ou 30 caixas.

Arquivos: novo `B/Cashier/Actions/ListAllCashSessions.php` (todos os caixas do tenant com os movimentos, 2 consultas); editar `B/Orchestrator/BarbershopAccount/Actions/ExportBarbershopData.php` (construtor `:37-53`, array `:67-88`, comentário de classe `:29-34`), `B/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest.php`, `BT/Feature/QueryBudgetTest.php` (usar `countQueries`, `:640-650`), `docs/arquitetura.md` (linha de `Cashier` depois da `:65`).
Não tocar: `DeleteBarbershopAccount.php` (a cascata por tenant já remove; `:63-67`), `DeleteTenant.php`, asserts existentes.
Testes exigidos:
- AC22 `BarbershopAccountTest::test_export_includes_the_cashier_of_this_barbershop_only` (2 tenants com caixa e movimentos; o arquivo de A não tem nenhum id nem valor de B).
- AC23 `BarbershopAccountTest::test_deleting_the_barbershop_removes_its_cashier` (molde: `::test_deleting_the_barbershop_removes_its_tabs`, `BarbershopAccountTest.php:232`; `cash_sessions` e `cash_movements` de A a zero, os de B intactos, contados sem escopo de tenant).
- AC24 `QueryBudgetTest::test_current_cashier_takes_the_same_queries_whatever_the_movements` (movimentos de vários tipos, com vale a profissionais diferentes), `::test_cashier_history_takes_the_same_queries_whatever_the_count` (os dois cenários com um caixa aberto).
- G7 (lista nova sem AC de orçamento na spec; exigido pelo gate): `QueryBudgetTest::test_cashier_movements_take_the_same_queries_whatever_the_count` (1 ou 50 movimentos em `GET cashier/movements`).
Gates: G1, G2, G4 (n.a.), G5, G6 (exportação e exclusão com 2 tenants), G7 (`QueryBudgetTest`), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='BarbershopAccountTest|QueryBudgetTest'`; pronto: comando de backend.

## T6 — Front: base do caixa, menu, caixa atual e abertura (frontend, ~1 dia) · ✅ (27/12, 2a5045a)
Tamanho G · complexidade média · depende de: T3.
Objetivo: `/painel/caixa` com abertura e resumo (sem movimento nem fechamento, que são a T7).
ACs:
- AC27: Sem caixa aberto, `/painel/caixa` mostra o formulário "Abrir caixa" com o valor inicial sugerido e a observação; com sugestão 0 o campo vem com `0,00` e a dica `open.suggestionHint` não aparece; campo vazio na abertura vale 0; estados carregando (`role="status"`) e erro com "Tentar de novo".
- AC28: Com caixa aberto, a tela mostra saldo previsto (`MetricCard tone="accent"`), entradas e saídas (`MetricCard` tom padrão), as linhas "Valor inicial" e "Vendas em dinheiro registradas" e os movimentos. Cada movimento tem o rótulo de texto do tipo e o valor com sinal (`+` ou `−`) em `text-ink`; a cor aparece só em uma marca `aria-hidden` (D21). Avisos, um de cada vez: caixa reaberto de outro dia (`reopened_at` e `is_from_previous_day`) mostra `reopenedWarning`; senão, `is_from_previous_day` mostra `overnightWarning`.
- AC31 (resumo): Com `cash_sales_in_cents` = 0, o resumo mostra o aviso `cashier.noCashSalesHint`.
- AC33: O item "Caixa" do menu "Mais" e as rotas `/painel/caixa*` são só da dona.
- AC34 (store e tela atual): ao trocar de unidade o store é limpo; a tela do caixa, se aberta, recarrega com a unidade nova; uma resposta atrasada da unidade anterior é descartada.
- AC49 (parte): na rota `cashier` o item "Mais" do menu aparece ativo; a lista já recebe os 3 nomes.

Arquivos:
- Novos: `F/Domain/Cashier/cashier.model.ts`, `cashier.api.ts`, `cashier.store.ts`, `CashierView.vue`, `CashMovementRow.vue`; `FCx/fakeCashierApi.ts`, `cashier.api.test.ts`, `cashier.store.test.ts`, `CashierView.test.ts`.
- Editar: `F/router.ts` (rota `cashier`, meta como `:71-75`); `F/Dashboard/usePanelAccess.ts:21,30-36` (tipo e item `cashier`, `isVisible: isOwner.value`, **depois de `expenses`**; posição decidida pela revisão, revisável, e a 0014 pode mudar); `F/Dashboard/PanelMoreSheet.vue:16-22` (ícone `cashier`; o `Record` é tipado e sem a chave não compila); `F/Dashboard/PanelNav.vue:31` (`cashier`, `cashier-history`, `cashier-session`); `F/Domain/Tenant/organization.store.ts:109-124` (`useCashierStore().clear()`); `F/i18n/pt-BR.ts`; `F/types/apiErrorCode.ts` (depois de `:69`) e `F/composables/useApiErrors.ts` (os 5 códigos novos em `:5-67` e a leitura de `data.business_date`, no padrão de `attemptsLeft`, `:90-94`); testes `F/Dashboard/__tests__/usePanelAccess.test.ts`, `PanelNav.test.ts` e **`PanelMoreSheet.test.ts`** (`:45-47`: a lista exata passa a terminar em "Caixa" e os ícones distintos passam a 5; `:78`: a lista de destinos da dona ganha `/painel/caixa`).
- Reusar: descarte de resposta atrasada de `F/Domain/Settings/settings.store.ts:27,68-73,90-91`; `F/utils/currency.ts:4-21`; `F/utils/testFetch.ts:49,81`, `testRender.ts:13`; `MetricCard.vue:2` (sem `hint`).

Passos: model e API (`snake_case` para `camelCase`); store (`today`, `session`, sugestão, `load`, `open`, `clear`); tela; menu e rota; observar `activeUnitId`.
Regra de erro: `errors.api.cashSessionClosed` tem `{date}` e já pode vir na Fase A (AC9); formatar a data de `data.business_date`.
Não tocar: `components/ui/*`, desenho do menu (0014), `Domain/Finance/*`, `backend/`. Não carregar o caixa em `reloadUnitData`.
Testes exigidos: AC27 `CashierView.test.ts` › `shows the opening form with the suggested amount`, `hides the hint and shows zero when nothing was left`, `shows loading and error`; AC28 › `shows the summary and the movements`, `amounts carry a sign and the label, not only a color`, `warns about a session left open`, `a reopened session of another day shows only its own warning`; AC31 › `explains the difference when no cash sale was recorded`; AC33 `usePanelAccess.test.ts` › `shows the cashier entry only to the owner`; AC34 `cashier.store.test.ts` › `clear drops the previous unit`, `ignores a late response of the previous unit`, `CashierView.test.ts` › `reloads when the unit changes`; AC49 `PanelNav.test.ts` › `marks more as active on the cashier routes`.
Gates: G1, G2 (n.a., sem PHP), G3, G4 (n.a.), G5, G6 (grep de texto solto), G7 (n.a., sem rota pública), G8 (dona em 375 px e desktop; barbeiro sem o item e barrado em `/painel/caixa`), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Cashier src/Dashboard`; pronto: comando de frontend.

## T7 — Front: Esc no BaseSheet, folha de movimento e fechamento (frontend, ~1 dia) · ✅ (28/12, 6bd6ff5)
Tamanho G · complexidade alta (muda componente compartilhado) · depende de: T3b, T4, T6.
**Da revisão da T6 (27/12):** (M3) testar a frase de `errors.api.cashSessionClosed` com a data formatada; (N1) em `CashierView.test.ts` › `does not keep the button disabled by an opening of the previous unit`, conferir a tela depois de liberar a resposta atrasada (hoje remover `send === sends` de `CashierView.vue:82,84` passaria); (N2) teste do 409 `CASH_SESSION_ALREADY_OPEN` seguido de falha na recarga; (N3) `localStorage.clear()` no `beforeEach` de `CashierView.test.ts`; preencher de novo os campos da abertura depois do fechamento (`CashierView.vue:98-107` só reage quando `status` muda, e "Abrir novo caixa" pode mostrar valores antigos); apagar `actionError` no início de cada ação nova.
ACs:
- AC47: Dado um `SelectField` com a lista aberta dentro de um `BaseSheet`, quando se aperta Esc, então fecha só a lista e a folha continua aberta com o que foi digitado; um segundo Esc fecha a folha; folha sem lista aberta fecha no primeiro Esc, como hoje.
- AC29: A folha "Novo movimento" tem tipo (`ChoiceChips` com rótulo "Tipo"), valor e descrição; vale pede o profissional (`SelectField`, acima da descrição) e lista só os membros ativos e não removidos da equipe (D19); despesa exige descrição; saída maior que o saldo previsto mostra a pergunta em texto e pede um segundo toque em "Lançar" (com "Desistir"), sem `window.confirm`; erro da API aparece traduzido e a folha continua aberta com o que foi digitado.
- AC30: "Fechar caixa" pede o valor contado (vazio é erro, não 0), mostra a diferença ao digitar em região `aria-live` ("Confere", "Sobra de R$ X", "Falta de R$ X") e "Fica para o próximo caixa" (não maior que o contado); a confirmação é um grupo "Fechar" / "Desistir"; depois de fechar mostra o resumo e "Abrir novo caixa".
- AC31 (fechamento): com `cash_sales_in_cents` = 0, o fechamento mostra o aviso `cashier.noCashSalesHint`.
- Remover movimento (backend é o AC9; a spec não tem AC de tela; decidido pela rotina, revisável): botão `size-11` com `aria-label` de tipo e valor, confirmação em dois toques.

Arquivos:
- Novos: `F/Domain/Cashier/CashMovementSheet.vue`, `CashierCloseForm.vue`; `FCx/CashMovementSheet.test.ts`, `CashierCloseForm.test.ts`.
- Editar: `F/components/ui/BaseSheet.vue:35-41`; **`F/components/ui/BaseSheet.test.ts`** (o arquivo existe aí, não em `__tests__/`); `CashierView.vue`, `CashMovementRow.vue`, `cashier.api.ts`, `cashier.store.ts`, `fakeCashierApi.ts`, `F/i18n/pt-BR.ts`.
- Reusar: `F/components/ui/SelectField.vue:127-131,167-169`; `F/Domain/Team/team.store.ts:14-26` (a falha é engolida, `:20-22`: mostrar `movement.teamFailed` quando `!loaded && !loading`); padrões inline da spec, seção 7.

Passos:
1. `BaseSheet`: no Esc, se houver `[aria-haspopup="listbox"][aria-expanded="true"]` dentro do diálogo, retornar sem parar o evento. Teste primeiro.
2. Folha (aberta por `useQueryOverlay`, como `F/Dashboard/PanelNav.vue:16`), conteúdo com `max-h-[70dvh]` e rolagem; profissional acima da descrição; `team.ensureLoaded()` e opções por `computed` (`active && removedAt === null`).
3. Fechamento e resumo; remoção de movimento.

Não tocar: `SelectField.vue`, outros componentes de `ui`, os 4 consumidores do `BaseSheet`, asserts existentes de `BaseSheet.test.ts`, `backend/`.
Testes exigidos: AC47 `BaseSheet.test.ts` › `escape closes an open listbox before the sheet` (primeiro Esc: lista fechada, folha aberta e campo com o valor digitado; segundo Esc: `close` emitido); AC29 `CashMovementSheet.test.ts` › `advance asks for the barber`, `the barber list leaves out removed and inactive members`, `expense requires a description`, `asks to confirm when the balance would go negative`, `shows the translated API error` (a folha segue aberta com o digitado); AC30 `CashierCloseForm.test.ts` › `shows the difference while typing`, `an empty count is an error`, `refuses a carry over above the count`, `closes after confirming`; AC31 `CashierCloseForm.test.ts` › `explains the difference when no cash sale was recorded`; remoção `CashierView.test.ts` › `removes a movement after confirming`.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (375 px e desktop; Esc na folha com a lista aberta; `AgendaActionSheet` ainda fecha com Esc), G9, G10.
Comandos: `cd frontend && npx vitest run src/components/ui src/Domain/Cashier`; pronto: comando de frontend.

## T8 — Front: histórico, detalhe, reabrir e texto de Despesas (frontend, ~1 dia) · ✅ (28/12, 9ec1747)
Tamanho G · complexidade média · depende de: T4, T7.
**Da revisão da T7 (28/12):** (N1) o botão voltar do navegador fecha a folha "Novo movimento" durante o envio (`F/Domain/Cashier/CashierView.vue:255`; `F/composables/useQueryOverlay.ts:20-26,35`): a recusa se perde e os botões da tela seguem ativos. Enviar pela tela, com o `send` de `CashierView.vue:86`, para travar os botões e mostrar a recusa em `actionError`; teste: reter o POST, tirar `?movimento=1` pelo roteador, conferir os botões desabilitados e depois o alerta. Se a recarga de "Abrir novo caixa" falhar, o foco não é movido (conferir). Se o smoke do dono mostrar a lista de profissionais cortada pela folha (6 ou mais ativos, `CashMovementSheet.vue:124`), corrigir aqui.
**Da T4 (26/12):** nos itens de `GET cashier/sessions`, `movements` vem `null` (o detalhe traz a lista); o tipo do front precisa aceitar `null`. Os totais de `GET cashier/movements` cobrem os 4 tipos do período inteiro e ignoram o filtro `kind` (decidido pela rotina, revisável).
ACs:
- AC32: `/painel/caixa/historico` tem as abas "Caixas" e "Movimentos" (`BaseTabs` com os painéis `tabpanel`), filtro de período (`HistoryPeriodFilter`, partindo do `today` da API), filtro de tipo com "Todos", "Carregar mais" enquanto houver `next_cursor`, vazio e erro; cada caixa mostra "Aberto" ou "Fechado" em texto; o detalhe mostra o resumo e "Reabrir caixa" com confirmação "Reabrir" / "Desistir"; `CASH_SESSION_ALREADY_OPEN` aparece traduzido.
- AC34 (parte): ao trocar de unidade, a tela do histórico, se aberta, recarrega com a unidade nova; a tela de detalhe volta para `/painel/caixa`.
- AC48: `expenses.subtitle` deixa de dizer "Tudo o que sai do caixa entra no lucro e na margem." (`F/i18n/pt-BR.ts:428`) e passa a "Despesas fixas e avulsas entram no lucro e na margem." (D23).
- AC49 (fim): nas três rotas do caixa o item "Mais" do menu aparece ativo.

Arquivos:
- Novos: `F/Domain/Cashier/CashierHistoryView.vue`, `CashSessionView.vue`; `FCx/CashierHistoryView.test.ts`, `CashSessionView.test.ts`.
- Editar: `F/router.ts` (`cashier-history`, `cashier-session` com `:id(\\d+)`, as duas com `requiresAuth` e `requiresOwner`), `CashierView.vue` (link "Histórico"), `cashier.api.ts`, `cashier.store.ts`, `fakeCashierApi.ts`, `F/i18n/pt-BR.ts` (inclui `:428`), `PanelNav.test.ts`.
- Importar sem alterar: `F/Domain/Finance/History/HistoryPeriodFilter.vue:8-10`, `historyPeriod.ts:25,52`; `BaseTabs`; padrão de cursor e geração de `HistoryView.vue:50-95`.

Passos: período a partir do `today` (ver "Fechado antes de começar"); listas com cursor (só o botão, sem rolagem infinita) e descarte de resposta atrasada; detalhe; reabrir navega para `cashier`; texto.
Não tocar: `Domain/Finance/*`, `components/ui/*`, `backend/`.
Testes exigidos: AC32 `CashierHistoryView.test.ts` › `lists sessions and movements of the period`, `loads the next slice`, `filters movements by kind`, `starts the period from the API today`, `shows empty and error`, `CashSessionView.test.ts` › `reopens after confirming`, `shows the already open error` (a spec os põe no arquivo do histórico, mas o botão está no detalhe); AC34 `CashierHistoryView.test.ts` › `reloads when the unit changes`, `CashSessionView.test.ts` › `leaves the detail when the unit changes`; AC48 testes de `ExpensesView` verdes e `grep -r "Tudo o que sai do caixa" frontend/src` sem resultado; AC49 `PanelNav.test.ts` com as 3 rotas.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (375 px e desktop; barbeiro barrado nas duas rotas novas), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Cashier src/Domain/Finance/Expenses src/Dashboard`; pronto: comando de frontend.

## T9 — Fechamento da Fase A (orquestrador, ~0,5 dia) · ✅ (28/12, 2943de9)
**Da revisão da T7 (28/12):** (M4) registrar na spec os textos `cashier.validation.movementAmountRange` e `cashier.validation.countedRange` (`frontend/src/i18n/pt-BR.ts`, redigidos pelo executor) e `cashier.store.test.ts` na lista de arquivos da T7.
**Da revisão da T6 (27/12):** registrar na spec o texto `cashier.validation.amountRange` (`frontend/src/i18n/pt-BR.ts:462`, redigido pelo executor) e `frontend/src/App.vue` na lista de arquivos (limpeza do caixa na saída da conta).
**Da revisão da T5 (27/12):** (M1) `B/Cashier/Support/SliceCursor.php:29-32` aceita cursor bem formado com data fora de `from`/`to` e `id` menor que 1 (devolve a primeira fatia, sem 500): recusar com 422. (M2) acrescentar em `CashierHistoryTest` e `CashMovementReportTest` os casos de `id` enorme e `cursor` como array. Do G7: avaliar um teste de orçamento para `GET account/export` (36 consultas com 1 ou 30 caixas, medido à mão). Correção pelo `linkcut-implementador` em sonnet, antes do fechamento.
Tamanho P · complexidade baixa · depende de: T5, T8.
ACs:
- AC35: Todo texto novo vem de `F/i18n/pt-BR.ts` (`cashier.*`, `errors.api.*`); telas sem rolagem horizontal em 375 px.
- AC21: `ArchitectureTest` verde sem alteração. Regressão: `QueryBudgetTest` (`CloseTab` ≤ 15, `:491-510`).

Arquivos (novos): `docs/planos/caixa-diario/06-gates-tarefa-9.md`. Atualiza `00-status.md`, a seção 7 da decisão 0015 e `docs/proximos-passos.md`. Sem código (falha vira correção na tarefa de origem).
Passos: suítes completas; smoke com a dona (abrir, reposição, sangria, despesa e conferir em Despesas, vale, remover movimento, fechar, reabrir, histórico com as duas abas, trocar de unidade) e com o barbeiro (sem item, rotas barradas), em 375 px e desktop.
Testes exigidos: suíte completa de backend e frontend; passos do G8 anotados; grep de texto solto nos `.vue` de `F/Domain/Cashier`.
Gates: G1 a G10 sobre a Fase A; G7 com k6 `n.a.` (nenhuma rota pública).
Comandos: os dois de pronto; `composer audit --no-dev`; `npm audit --omit=dev --audit-level=high`.

---

## Fase B
A pergunta **P1** da spec (seção 9) foi respondida pelo dono em 26/12/2026: **A**, o dinheiro entra no caixa no registro do pagamento, não no fechamento da comanda (D16 da spec; `docs/planos/_registros/decisoes.md:175`; ADR 0005, texto em `docs/planos/caixa-diario/07-adr-rascunho.md`). Os AC36 a AC43 valem como estão na spec, sem reescrita. A fase espera só a 0012: **T7b** (`docs/planos/comanda/03-tarefas.md:282,293`, cria `RecordTabPayment`, `RemoveTabPayment`, `DiscardTab`) e **T9** (`:315,321`, cria `TabView.vue`). Esses arquivos ainda não existem (em 27/12, `B/Orchestrator/Tab/Actions/` só tem `CloseTab`, `OpenTabForBooking`, `RecordTabLedger`, `ReopenTab`): caminhos e linhas não verificados. Não confundir com o passo P1 da decisão 0015, que é a T1. As três tarefas abaixo são relidas contra o código quando o bloqueio cair.

## T10 — Dinheiro da comanda entra no caixa e trava o caixa fechado · ✅ (30/12, `267050e`) (backend, ~1 dia)
Tamanho G · complexidade alta · depende de: 0012 T7b, **liberada** (T7b ✅ 29/12, `bc37ce7`). A P1 do dono já foi respondida (A, 26/12/2026): vale o ADR 0005 (`07-adr-rascunho.md`, itens 1 a 5 da decisão).
ACs (texto da spec):
- AC36: Dado caixa aberto e nunca reaberto, quando um pagamento em dinheiro é registrado em uma comanda (pela dona ou pelo barbeiro na comanda própria), então o pagamento guarda `cash_session_id` do caixa; Pix e cartão ficam com NULL.
- AC37: Sem caixa aberto, o pagamento em dinheiro é gravado com `cash_session_id` NULL e a resposta é a mesma de hoje (D4).
- AC38: Dado caixa reaberto cuja `business_date` é diferente da data da comanda, o pagamento fica com NULL; reaberto com a mesma data, entra (R6).
- AC39: Dado pagamento em dinheiro de caixa fechado, quando alguém o remove ou a dona descarta a comanda, então 409 `CASH_SESSION_CLOSED` com `data` = `{cash_session_id, business_date}` e nada muda; depois de reabrir o caixa, as duas ações funcionam e o previsto dele cai.
- AC40: Reabrir a comanda (ou o atendimento) cujo dinheiro está em caixa fechado funciona como hoje: os pagamentos ficam e os valores gravados do caixa não mudam (D8).
- AC41: O "Concluir" de um toque devolve a mesma resposta com caixa aberto, fechado ou inexistente, e não grava nem lê nada de `cash_sessions`.
- AC42: Orçamento: fechar a comanda de 20 itens com caixa aberto e 1 pagamento em dinheiro já ligado a ele faz o mesmo número de consultas que sem caixa, e ≤ 15; registrar pagamento em dinheiro faz exatamente 1 consulta a mais que registrar Pix.
- AC43: Registrar e remover pagamento leem a comanda com trava antes do caixa com trava (ordem conferida na lista de consultas); se o caixa fecha antes da leitura, o pagamento fica com NULL.

Arquivos: novos `B/Cashier/Actions/AssertCashSessionsOpen.php`, `B/Orchestrator/Tab/Tests/Feature/TabPaymentCashierTest.php`; editar (criados pela T7b, não verificado) `B/Orchestrator/Tab/Actions/RecordTabPayment.php`, `RemoveTabPayment.php`, `DiscardTab.php`; editar `B/Orchestrator/Tab/Tests/Feature/ReopenThroughTabTest.php`, `CompleteThroughTabTest.php`, `BT/Feature/QueryBudgetTest.php`.
Passos: `RecordTabPayment` lê o caixa com trava depois da comanda (ordem de travas agendamento → comanda → caixa, R11 e ADR 0005, item 4), aplica a R6 em memória e passa o id a `StoreTabPayment`; remover e descartar chamam `AssertCashSessionsOpen` só quando há caixa a conferir, e **cada um confere o seu**: remover confere o caixa **do pagamento que está sendo removido**; descartar confere os caixas de **todos** os pagamentos da comanda, porque a comanda inteira some. (Texto corrigido em 30/12 pela rotina, depois da revisão da T10: a redação anterior — "só se algum pagamento tem caixa" — dizia quando ir ao banco, mas lida ao pé da letra punha a trava **na comanda**, e o ADR 0005, item 3, diz que ela fica **no pagamento**. Pela leitura literal, remover um pix de uma comanda cujo dinheiro está em caixa fechado seria recusado, o que o AC39 não pede e o ADR descarta.)
Não tocar: `CloseTab`, `ReopenTab`, `CompleteAppointment`, `ReopenAppointment` (ADR 0005, item 2: não conhecem o caixa), `Finance/*`, `frontend/`, asserts existentes.
Testes exigidos: AC36 `TabPaymentCashierTest::test_cash_payment_joins_the_open_session`, `::test_pix_and_card_stay_out`; AC37 `::test_cash_payment_without_open_session_is_recorded_anyway`; AC38 `::test_reopened_session_of_another_day_does_not_take_new_sales`; AC39 `::test_cash_payment_of_a_closed_session_cannot_be_removed`, `::test_tab_with_cash_in_a_closed_session_cannot_be_discarded`, `::test_after_reopening_the_session_it_can`; AC43 `::test_tab_is_locked_before_the_cash_session`, `::test_session_closed_meanwhile_leaves_the_payment_out`; AC40 `ReopenThroughTabTest::test_reopening_a_tab_keeps_the_closed_session_untouched`; AC41 `CompleteThroughTabTest::test_completion_ignores_the_cashier` + `CompleteParityTest` sem alterar asserts; AC42 `QueryBudgetTest::test_closing_a_tab_costs_the_same_with_an_open_cash_session`, `::test_cash_payment_costs_one_query_more_than_pix`.
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (`QueryBudgetTest`), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='TabPaymentCashierTest|ReopenThroughTabTest|CompleteThroughTabTest|CompleteParityTest|QueryBudgetTest'`; pronto: comando de backend.

## T11 — Fora do caixa e vendas em dinheiro no detalhe · ✅ (31/12, `101f3b4`) (backend, ~0,5 dia)
Tamanho M · complexidade média · depende de: T10 (só desta fase; a 0012 T7b já fechou). Não depende mais da P1 (respondida: A; ADR 0005).
ACs (texto da spec):
- AC44: `cashier/current` traz `unassigned` (total e quantidade) dos pagamentos em dinheiro sem caixa de comandas com data ≥ `business_date`; `POST cashier/current/include-unassigned` liga esses pagamentos ao caixa aberto e devolve o resumo; repetir não muda nada; não pega Pix, cartão, data anterior nem outro tenant.
- AC45: O detalhe do caixa lista as vendas em dinheiro (comanda, cliente, valor, hora) com o mesmo número de consultas para 1 ou 30 vendas.

Arquivos: novos `B/Sales/Actions/ListCashPaymentsBySession.php`, `SummarizeUnassignedCashPayments.php`, `AttachUnassignedCashPayments.php` (e Data), `B/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php`, `Data/UnassignedCashData.php`, `CashPaymentLineData.php`, `OCx/CashierUnassignedTest.php`; editar Data, `ShowCurrentCashier`, `ShowCashSessionDetail`, controller, rotas, `CashierPermissionTest`, `CashierIsolationTest`, `CashierHistoryTest`, `QueryBudgetTest`.
Passos: leituras; `Attach` em dois passos, sem subconsulta em `tabs` dentro do `UPDATE` (R11; ADR 0005, item 4: nunca caixa → comanda), com o caixa travado.
Não tocar: `Orchestrator/Tab/*`, `Finance/*`, `frontend/`.
Testes exigidos: AC44 `CashierUnassignedTest::test_unassigned_cash_is_reported`, `::test_include_attaches_once`, `::test_include_skips_other_methods_dates_and_tenants`; AC45 `CashierHistoryTest::test_detail_lists_the_cash_sales`, `QueryBudgetTest::test_cashier_detail_takes_the_same_queries_whatever_the_sales`; provedor de permissão e de isolamento com a rota nova; AC24 segue verde.
LGPD: o nome do cliente na lista de vendas vem de `tabs.client_name`, que a exclusão de conta do cliente já anonimiza (`B/Sales/Actions/AnonymizeTabClients.php`; conteúdo não verificado nesta revisão). O caixa não copia o nome.
Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashierUnassignedTest|CashierHistoryTest|CashierPermissionTest|CashierIsolationTest|QueryBudgetTest'`; pronto: comando de backend.

## T11b — "Fora do caixa" respeita a R6 no caixa reaberto · ✅ (31/12, `6d546e6`) (backend, ~0,5 dia)
Tamanho P · complexidade baixa · depende de: T11 (✅ 31/12, `101f3b4`). Vem **antes da T12**. Não depende do dono: decisão **A** da rotina em 31/12/2026, revisável (`09-decisao-r6-r7-t11b.md`; D25 da spec).
**Da revisão da T11 (31/12), achado 2:** o "fora do caixa" usa `tabs.date >= business_date` também em caixa reaberto (`B/Sales/Support/UnassignedCashPayments.php:28`, chamado em `B/Orchestrator/Cashier/Actions/ShowCurrentCashier.php:53` e `IncludeUnassignedCashPayments.php:35`); num caixa reaberto de 20/12, "Incluir no caixa" puxa o dinheiro de 21/12 em diante. A R6 já recusa esse dinheiro no registro (`B/Orchestrator/Tab/Actions/RecordTabPayment.php:68`, AC38). O código seguiu o texto antigo da R7; a errata de 31/12 mudou o texto.
ACs (texto da spec, com a errata de 31/12):
- R7: "Incluir no caixa" liga ao caixa aberto os pagamentos em dinheiro sem caixa que a R6 deixaria entrar nele: se o caixa nunca foi reaberto, os de comandas com data ≥ data de referência dele; se foi reaberto, só os de comandas com data **igual** à data de referência dele. O resumo `unassigned` mostra exatamente o que a inclusão ligaria. O pagamento de outra data continua sem caixa, sem erro, e só é oferecido a um caixa que a R6 aceitaria.
- AC44: `cashier/current` traz `unassigned` (total e quantidade) dos pagamentos em dinheiro sem caixa de comandas com data ≥ `business_date` se o caixa aberto nunca foi reaberto, e com data **igual** a `business_date` se foi reaberto (R6, R7); `POST cashier/current/include-unassigned` liga esses mesmos pagamentos ao caixa aberto e devolve o resumo; repetir não muda nada; não pega Pix, cartão, data anterior, data posterior em caixa reaberto, nem outro tenant.
- AC24 e AC42 seguem verdes sem alterar teste: o número de consultas de `GET cashier/current` (9 com caixa aberto) e de `POST include-unassigned` (11) não muda, porque a condição troca só o operador da mesma consulta.

Arquivos:
- Editar: `B/Sales/Support/UnassignedCashPayments.php`, `B/Sales/Actions/SummarizeUnassignedCashPayments.php`, `B/Sales/Actions/AttachUnassignedCashPayments.php`, `B/Orchestrator/Cashier/Actions/ShowCurrentCashier.php`, `B/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php`, `OCx/CashierUnassignedTest.php`.
- Novos: nenhum. Sem migration, sem rota, sem Data nova, sem mudança no contrato da API.

Passos:
1. `UnassignedCashPayments::query` (`:20`) ganha um segundo parâmetro booleano (sugestão: `bool $onlyThatDate`): verdadeiro → `tabs.date = data`; falso → `tabs.date >= data` (a linha `:28` de hoje). Continua sendo o **único** lugar da condição, para o resumo e a ligação não divergirem (`:13-15`).
2. `SummarizeUnassignedCashPayments::handle` (`:13`) e `AttachUnassignedCashPayments::handle` (`:20`) recebem e repassam o mesmo booleano. `Sales` recebe um primitivo e **não importa `Cashier`** (`ArchitectureTest`).
3. `ShowCurrentCashier::unassignedOf` (`:47-56`) e `IncludeUnassignedCashPayments::handle` (`:34-35`) passam `$open->reopened_at !== null` (`B/Cashier/Data/CashSessionData.php:32`). É o mesmo predicado de `RecordTabPayment.php:68`; não usar o `TenantClock` nem `is_from_previous_day` para isto.
4. Atualizar os docblocks que dizem "on or after the business date" (`UnassignedCashPayments.php:13-14`, `ShowCurrentCashier.php:44`, `CashierUnassignedTest.php:26-27`) e acrescentar `'reopened' => bool` ao log `cashier_unassigned_cash_included` (`IncludeUnassignedCashPayments.php:37-42`).
5. Escrever os dois testes novos e **provar que caem**: desfazer a passagem do booleano em cada um dos dois chamadores (ou a condição em `UnassignedCashPayments`), rodar, anotar a falha em `06-gates-tarefa-11b.md`, refazer.

Não tocar: `B/Orchestrator/Tab/*` (o `RecordTabPayment` já aplica a R6; ADR 0005, itens 1 e 2), `B/Cashier/*`, `CloseTab`, `ReopenTab`, `CompleteAppointment`, `ReopenAppointment`, controller, rotas e Data de `Orchestrator/Cashier`, `Finance/*`, migrations, `frontend/`, e **nenhum assert existente** (os 5 testes atuais de `CashierUnassignedTest` usam caixa nunca reaberto e continuam verdes como estão; `test_unassigned_cash_is_reported`, `:45-70`, é o que guarda o `>=` do caixa nunca reaberto com a comanda de 27/12).
Testes exigidos (em `OCx/CashierUnassignedTest.php`, AAA; "hoje" do arquivo é 26/12, `:42`):
- `CashierUnassignedTest::test_reopened_session_reports_only_the_cash_of_its_own_date` — arranjo: caixa aberto com `business_date` 2026-12-20 e `reopened_at` preenchido; dinheiro sem caixa em comandas de 19/12 (900), 20/12 (3.000), 21/12 (1.500) e 26/12 (2.500). `GET cashier/current` → `unassigned` = `{total_in_cents: 3000, count: 1}`. **Tem de cair se a condição for removida** (com `>=` daria 7.000 e 3).
- `CashierUnassignedTest::test_reopened_session_includes_only_the_cash_of_its_own_date` — mesmo arranjo. `POST cashier/current/include-unassigned` → `session.cash_sales_in_cents` = 3.000, `unassigned` = `{0, 0}`, e as linhas ficam `[[900, null], [3000, id do caixa], [1500, null], [2500, null]]`. **Tem de cair se a condição for removida** (as de 21/12 e 26/12 ganhariam o id do caixa). São dois testes porque os dois chamadores passam o booleano separadamente: um só não pegaria o esquecimento no outro.
- Regressão: os 5 testes existentes do arquivo, `CashierCurrentTest`, `CashierIsolationTest`, `CashierPermissionTest`, `TabPaymentCashierTest` (AC38), `QueryBudgetTest` e `ArchitectureTest` verdes sem alteração.
- Não verificado: se o `cashSession()` de `OCx/../Concerns/CashierFixtures.php:14` aceita `reopened_at` em `$attributes` (depende do `fillable` de `CashSession`); se não aceitar, reabrir pela rota `POST cashier/sessions/{id}/reopen`, sem mudar o fixture dos outros testes.
Gates: G1, G2, G3 (n.a., sem frontend), G4 (n.a., sem dependência), G5 (os dois testes novos, com a prova de que caem), G6 (o isolamento por tenant já é provado por `test_include_skips_other_methods_dates_and_tenants` e `CashierIsolationTest`; a consulta não perde o `TenantScope`), G7 (`QueryBudgetTest` sem alteração; `cashier/current` segue em 9 e a inclusão em 11), G8 (n.a.), G9, G10.
Comandos: `cd backend && vendor/bin/pint --test && php artisan test --filter='CashierUnassignedTest|CashierCurrentTest|CashierIsolationTest|CashierPermissionTest|TabPaymentCashierTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T12 — Front da Fase B e fechamento · ✅ (31/12, `59388c0`) (frontend, ~0,5 dia)
Tamanho M · complexidade média · depende de: T11b; a 0012 T9 já fechou (✅ 30/12, `5c96d0d`). Não depende mais da P1 (respondida: A; ADR 0005).
**Da T11b (31/12, decisão A da rotina, revisável):** em caixa reaberto, `unassigned` traz só o dinheiro de comandas da própria data de referência do caixa (R6, R7 com errata). A tela não calcula nem filtra nada: mostra `unassigned.total_in_cents` e esconde o aviso com `unassigned.count` = 0. O `reopenedWarning` ("As vendas de hoje não entram nele.") fica como está na spec e os dois avisos podem aparecer juntos sem se contradizer. Não escrever texto que prometa incluir dinheiro de outros dias. Acrescentar o caso `CashierView.test.ts` › `a reopened session offers only what the API reports as outside` (caixa reaberto de outro dia com `unassigned.count` = 1: os dois avisos aparecem e o total é o da API).
ACs (texto da spec):
- AC46: (frontend) Com `unassigned.count` > 0, a tela do caixa mostra o aviso "fora do caixa" com o total e "Incluir no caixa"; na tela da comanda, `CASH_SESSION_CLOSED` aparece traduzido com a data do caixa.
- Parte de tela do AC44 e do AC45: inclusão e lista de vendas no detalhe (spec, seções 3 item 13 e 7).

Arquivos: editar `CashierView.vue`, `CashSessionView.vue`, `cashier.model.ts`, `cashier.api.ts`, `cashier.store.ts`, `fakeCashierApi.ts`, `F/i18n/pt-BR.ts`, `CashierView.test.ts`, `CashSessionView.test.ts`; `F/Domain/Sales/TabView.vue` e `__tests__/TabView.test.ts` (criados pela 0012 T9, não verificado).
Passos: aviso e botão; lista de vendas; erro com data na comanda; gates da fase em `06-gates-tarefa-12.md`.
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: AC46 `CashierView.test.ts` › `includes the cash received outside the session`, `TabView.test.ts` › `shows the closed cash session error with its date`; `CashSessionView.test.ts` › `lists the cash sales`. Da revisão (I1 e I2, decisão em `09-decisao-aviso-fora-do-caixa-t12.md`): `CashierView.test.ts` › `shows only the outside cash warning while cash is outside the session`, `keeps the outside cash warning without the button while closing`, `offers the inclusion again after giving up the closing`. Não tocar `CashierCloseForm.vue`.
Gates: G1 a G10 sobre a Fase B.
Comandos: `cd frontend && npx vitest run src/Domain/Cashier src/Domain/Sales`; pronto: os dois comandos de pronto.

---

## Tabela AC → tarefa
| AC | Tarefa | AC | Tarefa | AC | Tarefa |
|---|---|---|---|---|---|
| AC1 | T3 | AC18 | T3, T3b, T4 | AC35 | T9 (G6 em T6-T8) |
| AC2 | T1, T3 | AC19 | T1, T3, T3b, T4 | AC36 | T10 |
| AC3 | T3 | AC20 | T1, T3b, T4 | AC37 | T10 |
| AC4 | T3b | AC21 | T1, T9 | AC38 | T10 |
| AC5 | T1 | AC22 | T5 | AC39 | T10 |
| AC6 | T3b | AC23 | T5 | AC40 | T10 |
| AC7 | T3b | AC24 | T5 | AC41 | T10 |
| AC8 | T3b | AC25 | T2 | AC42 | T10 |
| AC9 | T3b | AC26 | T3, T4 | AC43 | T10 |
| AC10 | T4 | AC27 | T6 | AC44 | T11, T11b, T12 |
| AC11 | T4 | AC28 | T6 | AC45 | T11, T12 |
| AC12 | T3 | AC29 | T7 | AC46 | T12 |
| AC13 | T3 | AC30 | T7 | AC47 | T7 |
| AC14 | T4 | AC31 | T6, T7, T14 | AC48 | T8 |
| AC15 | T4 | AC32 | T8 | AC49 | T6, T8 |
| AC16 | T4 | AC33 | T6 | AC50 a AC62 | T13 |
| AC17 | T4 | AC34 | T6, T8 | AC63 a AC66 | T14 |

## Concorrência → tarefa
Ids de `01-concorrencia.md`. F79 fica fora (módulo 9, D11 da spec).
| Id | Tema | Tarefas |
|---|---|---|
| F83 | Abertura, sangria, saída sem bloqueio por saldo | T1, T3 (AC1), T3b (AC4, AC6), T6, T7 |
| F42 | Conferência e "para o próximo caixa" | T1, T3 (AC12), T4 (AC10), T7 (AC30) |
| F40 | Um caixa aberto (por unidade) | T1 (AC2), T4 (AC16) |
| F39 | Reabrir pelo histórico | T4 (AC16), T8 (AC32) |
| F43 | Histórico de caixa por data | T4 (AC14, AC15), T8 |
| F161 | Movimentos por período e tipo, com total | T4 (AC17), T8 (aba "Movimentos") |
| F69 | Vale pelo caixa (só a saída; desconto é do módulo 9) | T3b (AC7), T7 (AC29) |
| F38 | Caixa fechado trava o dinheiro da comanda | Fase B: T10 (AC39), T12 (AC46) |

## Achados (spec × código; a spec não foi alterada)
1. AC47 cita `F/components/ui/__tests__/BaseSheet.test.ts`; o teste existente é `F/components/ui/BaseSheet.test.ts`. A T7 acrescenta o caso nele.
2. `F/Dashboard/__tests__/PanelMoreSheet.test.ts:45-47` exige a lista exata do menu e 4 ícones, e `:78` a lista exata de destinos da dona; o item "Caixa" muda os dois asserts. A spec não cita (T6).
3. `TabPaymentData` é montado em `B/Sales/Data/TabData.php:73-80`, fora dos arquivos que a spec lista para a coluna (T2).
4. Os itens do histórico são `CashierSessionData` com totais por tipo, que não são gravados; o caixa aberto não tem previsto gravado. A tabela de custos da spec diz "1 de lista por fatia". A T4 usa consultas em lote (número fixo, AC24 vale) e cria `SummarizeCashMovementsBySession`, que a spec não lista.
5. `CashierData.unassigned` aparece sem a marca "Fase B", mas é o AC44. A T3 não o devolve; a T11 acrescenta.
6. A spec usa `CashMovementData` para a saída do domínio e para a resposta com `staff_name`; `Cashier` não pode ler `Team`. A T3 chama a resposta de `CashierMovementData`.
7. AC12 "último caixa fechado" é ambíguo depois de reabrir um antigo. Adotado o de maior `id` (decisão 0015, seção 2).
8. Não há AC de tela para remover movimento (há textos `movement.remove*`) nem para a lista de vendas no detalhe. Testes acrescentados na T7 e na T12.
9. `cashSessionClosed` tem `{date}` e já pode aparecer na Fase A (AC9), não só na comanda (T6).
10. "P1" é ao mesmo tempo a pergunta do dono na spec e o primeiro passo da decisão. Aqui a pergunta é sempre "P1 do dono".
11. (revisão) A spec manda as exceções seguirem `TabClosedException`, que não tem `getErrorData` (`B/Sales/Exceptions/TabClosedException.php:9-25`). O formato com dados está em `StaffHasUpcomingAppointmentsException.php:29-33` (T1).
12. (revisão) AC20 pede "dentro de transação", mas a spec põe a transação no `Orchestrator` e o teste do AC20 em `Cx`. A T1 prova a trava; a T3b e a T4 provam a transação (um teste cada).
13. (revisão) AC26 tem duas metades: a leitura (`cashier/current`, T3) e "ao fechar, o valor fica gravado" (T4, teste próprio).
14. (revisão) `GET cashier/movements` é lista nova e a spec não lhe dá AC de orçamento; o G7 exige. Teste acrescentado na T5.
15. (revisão) Já existe `B/Tenant/Support/AssertOwner.php:11-21` (dona, sem importar `Identity`), além do de `Finance`. A spec pede `AssertCashierOperator` próprio por causa da futura chave `operate_cashier` (D3); mantido.
16. (revisão) `DeleteOneOffExpense` apaga com `softDeletes` e existe `B/Finance/Actions/RestoreOneOffExpense.php` (conteúdo não verificado): uma despesa apagada ao remover o movimento pode, em tese, ser restaurada em Despesas sem o movimento voltar. Mesmo tipo de divergência do Rk5 da spec; fica como risco.
17. (revisão) `ListStaffNames` lê sem escopo de tenant (`B/Team/Actions/ListStaffNames.php:22`). É seguro aqui porque os ids vêm de movimentos do tenant e o AC7 só grava `staff_id` desta unidade; a T3 registra a condição.

---


---

## Fase C — "Concluir" informando a forma de pagamento (pedido 3 do dono, 26/12)
Projetada em 28/12/2026 pelo `linkcut-projetista` (fable), depois da Fase A fechada (T9, `2943de9`). Origem: resposta do dono de 26/12 (`docs/planos/_registros/decisoes.md:178`) e o primeiro item de "Fora do MVP" da spec (`02-spec.md:56`). Os `arquivo:linha` abaixo foram conferidos em 28/12; o que nasce na 0012 T7b e na T10 está marcado "não verificado".

**Problema.** O "Concluir" de um toque fecha a comanda sem pagamento (`B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:41-42`). Quem só usa o "Concluir" vê no fechamento do caixa uma diferença igual ao dinheiro vendido (`02-spec.md:15`, AC31).

**Desenho em uma frase.** Uma rota nova, `POST schedule/requests/{id}/complete-with-payment`, registra o pagamento pelo `RecordTabPayment` e depois conclui pelo `CompleteAppointment`, tudo em uma transação. Na agenda de hoje, um botão opcional "Concluir com pagamento" abre uma folha com "Dinheiro", "Pix" e "Cartão".

**Como respeita os ADRs aceitos (não contrariar):**
- ADR 0005, item 1: o dinheiro entra no caixa no `RecordTabPayment`. A Action nova só o chama; ela não lê nem importa `Domain\Cashier`.
- ADR 0005, item 2: `CloseTab`, `ReopenTab`, `CompleteAppointment` e `ReopenAppointment` não conhecem o caixa e **não são editados** nesta fase. O `CloseTab` não ganha passo (teto de 6, ADR 0004 `:177`) nem consulta (teto de 15, `:198`).
- ADR 0005, item 4: ordem de travas agendamento → comanda → caixa. A Action nova trava o agendamento primeiro; o `RecordTabPayment` trava a comanda e depois o caixa.
- ADR 0004, D5 e condição de ouro da spec (`02-spec.md:13`): o "Concluir" de um toque continua igual, sem passo, sem pagamento, mesma rota e mesma resposta. Informar o pagamento é opcional.
- Nada de preço ou cobrança.

**Dependências e ordem.**
- T13 depende de **0012 T7b** (cria `RecordTabPayment`, `docs/planos/comanda/03-tarefas.md:293`) e de **0015 T10** (o `RecordTabPayment` passa a ligar o dinheiro ao caixa; sem ela o AC50 não é testável).
- T14 depende de T13. Não depende da 0012 T9 nem da T10.
- Ordem na fila: 0012 T6 → T7 → T7b → 0015 T10 → **T13 → T14**. T11 e T12 não travam a Fase C (a T12 espera a 0012 T9).
- Arquivos em comum com a 0012 T10 (`F/Dashboard/TodayAgendaCard.vue`, `F/Dashboard/DashboardView.vue`, `F/i18n/pt-BR.ts`): só acréscimos; quem vier depois relê antes de editar.

ACs novos (AC50 a AC66): não estão na spec; **decididos pela rotina (revisáveis)**. O orquestrador leva à spec como errata (texto em `08-colar-pedido-3.md`).

## T13 — "Concluir" com pagamento: rota e Action · ✅ (02/01, `6d57c9b`) (backend, ~1 dia)
Tamanho G · complexidade alta (dinheiro, cruza `Schedule`, `Sales` e, por dentro do `RecordTabPayment`, o caixa) · depende de: T10 (a 0012 T7b já fechou, ✅ 29/12).
Objetivo: `POST schedule/requests/{id}/complete-with-payment` conclui o atendimento e registra, na mesma transação, um pagamento do que falta pagar na comanda. A rota `complete` não muda.

ACs:
- **AC50** Dado atendimento confirmado de hoje e caixa aberto, quando a dona envia `POST schedule/requests/{id}/complete-with-payment` com `method = cash`, então: o atendimento fica concluído; existe 1 comanda `closed` com 1 pagamento `cash` de valor igual ao `total_in_cents` da comanda e com o `cash_session_id` do caixa aberto; `GET cashier/current` mostra `cash_sales_in_cents` acrescido desse valor; a resposta traz `request`, `price_in_cents` e `cost_in_cents` iguais aos da rota `complete`, mais `tab_id` e `payment_id`.
- **AC51** A linha de receita (`date`, `time`, `client_name`, `service_name`, `price_in_cents`, `cost_in_cents`) e a de comissão (`staff_id`, `base_in_cents`, `percent`, `adjustments_json`, `amount_in_cents`) são idênticas às que a rota `complete` grava para o mesmo atendimento.
- **AC52** Com `method = pix`, ou `card` com `card_kind` e `card_brand`, o pagamento guarda o método (e tipo e bandeira) e fica com `cash_session_id` NULL; o caixa não muda.
- **AC53** Validação: `method` ausente ou fora de `cash`, `pix`, `card`; `card` sem `card_kind` (`credit`, `debit`) ou sem `card_brand` (`visa`, `mastercard`, `elo`, `amex`, `hipercard`, `other`); `cash` ou `pix` com tipo ou bandeira: 422, nada gravado e o atendimento segue `confirmed`. O corpo não leva valor: `amount_in_cents` enviado é ignorado.
- **AC54** Sem caixa aberto, `method = cash` conclui normalmente, com a mesma resposta, e o pagamento fica com `cash_session_id` NULL (D4 da spec). Nenhum estado do caixa devolve erro nesta rota.
- **AC55** O valor do pagamento é o que falta pagar: `total_in_cents − paid_in_cents` da comanda aberta. Comanda já com pagamento parcial: registra só o restante. Restante menor que 1 centavo (já paga, paga a mais ou total 0): conclui sem pagamento novo e `payment_id` vem `null`.
- **AC56** Mesmos erros e mesma ordem da rota `complete`: atendimento de outro tenant 404 `BOOKING_REQUEST_NOT_FOUND`; barbeiro da equipe em atendimento alheio 403 `BOOKING_FORBIDDEN`; pendente, de outro dia ou já concluído 409 `INVALID_STATUS_TRANSITION`; sem login 401. Em todos: nenhuma comanda nova, nenhum pagamento, nenhuma linha de receita ou comissão, caixa igual.
- **AC57** O barbeiro da equipe conclui com pagamento o próprio atendimento de hoje; o dinheiro entra no caixa aberto da unidade. Sem `see_prices`, `price_in_cents` e `cost_in_cents` vêm `null` (como na rota `complete`) e `tab_id` e `payment_id` vêm preenchidos.
- **AC58** Depois de concluir com pagamento, a dona reabre pela rota `reopen` existente: o pagamento continua na comanda e o caixa não muda (ADR 0004 `:52`). Concluir de novo por qualquer uma das duas rotas não cria pagamento novo: a comanda fica com 1 pagamento.
- **AC59** Travas e repetição: na lista de consultas, o `select` com trava de `booking_requests` vem antes do de `tabs`, que vem antes do de `cash_sessions`; 10 chamadas seguidas para o mesmo atendimento deixam 1 pagamento, 1 receita e 1 comissão (da 2ª em diante, 409).
- **AC60** Isolamento: dois tenants concluem com dinheiro; cada pagamento fica no próprio tenant e no caixa da própria unidade.
- **AC61** O "Concluir" de um toque não muda: `CompleteParityTest`, `CompleteAppointmentTest`, `CommissionOnCompleteTest` e `CompleteThroughTabTest` (com `test_completion_ignores_the_cashier`, da T10) passam sem alterar asserts; `CompleteAppointment.php`, `ReopenAppointment.php`, `CloseTab.php` e `ReopenTab.php` não aparecem no diff; `ArchitectureTest` verde e a Action nova não tem `use Domain\Cashier`.
- **AC62** Orçamento: concluir com `cash` faz exatamente 1 consulta a mais que concluir com `pix`, com 1 serviço e caixa aberto.

Arquivos:
- Novos: `B/Orchestrator/CompleteAppointment/Actions/CompleteAppointmentWithPayment.php`; `B/Orchestrator/CompleteAppointment/Data/CompleteWithPaymentData.php` (`method` enum `Sales\Enums\PaymentMethod`; `card_kind` e `card_brand` enums opcionais; regras condicionais do AC53, as mesmas de `B/Sales/Actions/StoreTabPayment.php:43-60`, mas respondendo 422 pela Data); `B/Orchestrator/CompleteAppointment/Data/PaidCompletionData.php` (`request: BookingRequestData`, `price_in_cents`, `cost_in_cents`, `tab_id: int`, `payment_id: ?int`); `B/Orchestrator/CompleteAppointment/Tests/Feature/PaidCompletionTest.php`.
- Editar: `B/Orchestrator/CompleteAppointment/Routes/api.php:8-12` (uma linha `Route::post('complete-with-payment', …)` no mesmo grupo, que já tem `auth:api`, `tenant` e `whereNumber('id')`); `B/Orchestrator/CompleteAppointment/Controllers/CompleteAppointmentController.php` (método novo ao lado de `complete`, `:18-21`); `BT/Feature/QueryBudgetTest.php` (um caso; `countQueries`, `:742`).
- Reusar sem editar: `CompleteAppointment` (`…/Actions/CompleteAppointment.php:34-53`); `B/Orchestrator/Tab/Actions/OpenTabForBooking.php:38-43` (devolve a comanda existente como está); `B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:25-42` (mesma regra de `CompleteAppointment.php:55-69`, que é privada); `B/Orchestrator/Tab/Actions/RecordTabPayment.php` (0012 T7b; assinatura **não verificada**, releia); `B/Sales/Data/TabData.php:32-33,97-98` (`total_in_cents` ao vivo com a comanda aberta e `paid_in_cents`).

Passos de `CompleteAppointmentWithPayment::handle(BookingRequestIdData $id, CompleteWithPaymentData $payment): PaidCompletionData`, dentro de uma `DB::transaction`:
1. Ler o agendamento com `lockForUpdate()` (como `CompleteAppointment.php:38`); não achou: `BookingRequestNotFoundException`.
2. `AssertCanActOnBooking` (403 antes de criar qualquer coisa).
3. `OpenTabForBooking`. Se a comanda veio `closed`: `InvalidStatusTransitionException` (é o "já concluído" do AC56; sem isso o erro seria `TAB_CLOSED`).
4. `restante = total_in_cents − paid_in_cents`. Se `restante >= 1`: `RecordTabPayment` com o método, tipo, bandeira e `amount_in_cents = restante`. O id do pagamento novo é o último de `payments` (ordenados por `id`, `StoreTabPayment.php:38`). Senão: nada.
5. `CompleteAppointment->handle($id)`. É ele que devolve 409 para pendente e outro dia; o erro desfaz a comanda e o pagamento criados nos passos 3 e 4.
6. Montar `PaidCompletionData` com os três campos de `CompletedAppointmentData` (`…/Data/CompletedAppointmentData.php:13-17`), `tab_id` e `payment_id`.
Log: `Log::info('appointment_completed_with_payment', …)` com ids, método e centavos, sem nome de cliente.

Regras da tarefa:
- A Action não lê `cash_sessions`, não chama nada de `Cashier` e não passa `cash_session_id`: quem decide é o `RecordTabPayment` (ADR 0005, item 1).
- Se o `RecordTabPayment` exigir algo que esta rota não tem, ou conferir a permissão de forma que troque a ordem de erros do AC56, **pare e diga**; não edite a Action da 0012.
- `tab_id` e `payment_id` não são chave de dinheiro para o `RedactMoneyForStaff` (`backend/app/Http/Middleware/RedactMoneyForStaff.php:117-128`); `price_in_cents` e `cost_in_cents` continuam sendo.

Não tocar: `CompleteAppointment.php`, `ReopenAppointment.php`, `CompletedAppointmentData.php`, `B/Orchestrator/Tab/*`, `Sales/*`, `Cashier/*`, `Orchestrator/Cashier/*`, `Finance/*`, `Schedule/*`, `frontend/`, migrations, asserts existentes. Sem migration nesta tarefa.

Testes exigidos (`PaidCompletionTest`, com `ScheduleFixtures`, como `B/Orchestrator/Tab/Tests/Feature/CompleteThroughTabTest.php:27`; salvo indicação):
| AC | Método | O que prova |
|---|---|---|
| AC50 | `test_cash_completion_records_the_payment_and_reaches_the_open_cash_session` | comanda `closed`, 1 pagamento `cash` = total, `cash_session_id` do caixa, `cashier/current` sobe o valor, campos da resposta |
| AC51 | `test_ledger_rows_match_the_one_tap_completion` | dois atendimentos iguais, um por rota: colunas de receita e de comissão idênticas (`assertSame` sobre arrays; 1 e 2 serviços, com regra de comissão) |
| AC52 | `test_pix_and_card_stay_out_of_the_cash_session` | método, tipo e bandeira gravados; `cash_session_id` NULL; `cash_sales_in_cents` igual |
| AC53 | `test_invalid_payment_is_rejected_and_nothing_changes` (provedor) | 422 em cada caso; 0 comandas, 0 pagamentos, atendimento `confirmed`; `amount_in_cents` enviado não muda o valor gravado |
| AC54 | `test_cash_without_open_session_completes_anyway` | sem caixa e com caixa fechado: 2xx, pagamento com NULL |
| AC55 | `test_only_the_remainder_is_recorded`, `::test_paid_or_free_appointment_completes_without_a_new_payment` | parcial: só o restante; já paga, paga a mais e preço 0: `payment_id` null e nenhum pagamento novo |
| AC56 | `test_refusals_match_the_one_tap_route_and_leave_nothing` (provedor) | outro tenant 404, alheio 403, pendente, amanhã e repetido 409, sem login 401; contagens de `tabs`, `tab_payments`, receita e comissão iguais antes e depois |
| AC57 | `test_team_barber_completes_own_appointment_with_cash` | entra no caixa da unidade; sem `see_prices`: preço `null`, ids preenchidos |
| AC58 | `test_reopen_keeps_the_payment_and_completing_again_does_not_duplicate_it` | 1 pagamento depois de reabrir e concluir de novo pelas duas rotas; caixa igual |
| AC59 | `test_booking_is_locked_before_the_tab_and_the_cash_session`, `::test_ten_calls_leave_one_payment` | ordem das consultas com a marca da trava (técnica de `B/Orchestrator/Tab/Tests/Feature/CloseTabConcurrencyTest.php:63-97`); 1 pagamento, 1 receita, 1 comissão |
| AC60, G6 | `test_payments_stay_in_the_booking_tenant` | dois tenants com caixa aberto |
| AC61 | suítes existentes | sem alterar asserts; `ArchitectureTest` verde; G9 confere os 4 arquivos fora do diff |
| AC62, G7 | `QueryBudgetTest::test_paid_completion_in_cash_costs_one_query_more_than_in_pix` | diferença exata de 1 |

Gates: G1, G2, G4 (n.a., sem dependência nova), G5, G6 (AC60; sem rota pública, sem `throttle` novo, sem cache público), G7 (AC62; não é lista; anotar a contagem da rota com 1 serviço), G8 (n.a., sem tela), G9, G10.
Comandos: `cd backend && php artisan test --filter='PaidCompletionTest|CompleteParityTest|CompleteAppointmentTest|CompleteThroughTabTest|TabPaymentCashierTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.
Pare e avise se: algum teste existente pedir assert diferente; o AC51 divergir em qualquer coluna; for preciso editar um dos 4 arquivos do AC61.

## T14 — Front: "Concluir com pagamento" na agenda de hoje e fechamento da Fase C · ⏳ (frontend, ~1 dia)
Tamanho G · complexidade média · depende de: T13.
Objetivo: no cartão do atendimento de hoje, um botão opcional abre a folha de forma de pagamento; "Dinheiro" e "Pix" concluem com um toque na folha, "Cartão" pede tipo e bandeira. O "Concluir atendimento" de um toque fica como está.

ACs:
- **AC63** No cartão de atendimento confirmado de hoje aparece o botão secundário "Concluir com pagamento", abaixo de "Concluir atendimento"; não aparece em atendimento concluído nem cancelado. O botão e o evento de "Concluir atendimento" não mudam (`F/Dashboard/__tests__/TodayAgendaCard.test.ts` e `DashboardView.test.ts` existentes sem alterar asserts).
- **AC64** A folha "Como o cliente pagou?" (`BaseSheet`) mostra o cliente e a hora e três botões. "Dinheiro" e "Pix" enviam na hora. "Cartão" mostra "Tipo" (`ChoiceChips`: "Débito", "Crédito") e "Bandeira" (`SelectField`, 6 opções) e o botão "Concluir no cartão"; sem tipo ou sem bandeira aparece a mensagem em `role="alert"` e nada é enviado. Enquanto envia, os botões ficam desabilitados e a folha não fecha. A folha não mostra nem envia valor.
- **AC65** Depois de concluir com pagamento: o cartão fica "Concluído", o resumo do mês recarrega e o aviso mostra "Atendimento concluído · {valor} no faturamento · {forma}". Quando a API devolve `payment_id` nulo, o aviso é o de hoje (`dashboard.agenda.completedToast`). Recusa da API: a folha fecha, o erro traduzido aparece no alerta da agenda e as listas recarregam (mesmo caminho de `attempt`, `F/Dashboard/DashboardView.vue:123-131`).
- **AC66** "Desfazer" depois de um concluir com pagamento reabre o atendimento (`POST schedule/requests/{id}/reopen`) e depois remove o pagamento (`DELETE sales/tabs/{tab_id}/payments/{payment_id}`). Se a remoção falhar, o atendimento continua reaberto e aparece "O atendimento voltou para a agenda, mas o pagamento continua registrado na comanda." "Desfazer" de um concluir de um toque chama só o `reopen`, como hoje.
- **AC31 (texto)** `cashier.noCashSalesHint` passa a ensinar o caminho (texto na tabela abaixo).
- **AC35 (Fase C)** Todo texto novo vem de `F/i18n/pt-BR.ts`; cartão e folha sem rolagem horizontal em 375 px.

Arquivos:
- Novos: `F/Dashboard/CompletionPaymentSheet.vue`; `F/Dashboard/__tests__/CompletionPaymentSheet.test.ts`; `docs/planos/caixa-diario/06-gates-tarefa-14.md` (orquestrador).
- Editar:
  - `F/Dashboard/TodayAgendaCard.vue`: evento novo `completeWithPayment: [requestId: number]` em `defineEmits` (`:24`) e um `BaseButton variant="secondary" block` entre o botão de concluir (`:83-97`) e o link do WhatsApp (`:98-107`), com `v-if="!isDone"`, `:disabled="isBusy"` e `aria-label` próprio.
  - `F/Dashboard/DashboardView.vue`: `useQueryOverlay('pagamento')` no padrão de `reassignOverlay` (`:109-113`); função `completeWithPayment` ao lado de `complete` (`:133-141`, intocada); `lastCompleted` (`:94`) passa a guardar também `tabId`, `paymentId` e `method` opcionais; `undo` (`:143-150`) remove o pagamento quando há `paymentId`; `@complete-with-payment` no cartão (`:239-246`); a folha ao lado da `ReassignSheet` (`:330-335`); mensagem do `UndoToast` (`:324-329`).
  - `F/Domain/Schedule/booking.api.ts`: `completeBookingRequestWithPayment(id, payment)` ao lado de `completeBookingRequest` (`:138-143`), devolvendo o `BookingRequest` com `completedPriceInCents`, mais `tabId` e `paymentId`. Remoção do pagamento: se `F/Domain/Sales/tab.api.ts` já existir (0012 T8), reusar ou acrescentar lá; senão, `removeCompletionPayment(tabId, paymentId)` neste arquivo, e anotar para a 0012 T9 não duplicar.
  - `F/Domain/Schedule/agenda.store.ts`: `completeWithPayment` ao lado de `complete` (`:81-85`); `undoCompletion` (`:88-90`) intocada.
  - `F/Domain/Schedule/booking.model.ts`: tipo `CompletionPayment` (`method`, `cardKind?`, `cardBrand?`).
  - `F/Domain/Schedule/__tests__/fakeScheduleApi.ts`: rotas `POST /schedule/requests/:id/complete-with-payment` (ao lado de `:162-170`, mesmas recusas) e `DELETE /sales/tabs/:id/payments/:paymentId`.
  - `F/i18n/pt-BR.ts`: chaves novas em `dashboard.agenda` (`:362-377`) e o texto de `cashier.noCashSalesHint` (`:447-448`).
  - Testes: `F/Dashboard/__tests__/TodayAgendaCard.test.ts`, `DashboardView.test.ts`, `F/Domain/Schedule/__tests__/agenda.store.test.ts` (casos novos). Se algum teste do caixa afirmar o texto antigo de `noCashSalesHint` (grep antes), troque só a frase esperada e diga no relatório.
- Componentes do DS (todos existentes, sem alteração): `BaseSheet` (`F/components/ui/BaseSheet.vue:16-17`), `BaseButton` (`size="lg"`, `block`), `ChoiceChips` (`F/components/ui/ChoiceChips.vue:7-8`; sempre com `label`; o modelo começa em `''`, nenhum marcado), `SelectField` (`F/components/ui/SelectField.vue:9`; o Esc com a lista aberta já fecha só a lista, AC47), `UndoToast`. Componente novo de DS: nenhum.
- Padrões a copiar: erro em `role="alert"` e devolução do foco quando o botão é desabilitado no envio (`F/Domain/Schedule/AgendaActionSheet.vue:136-148`); não fechar a folha durante o envio (`F/Domain/Cashier/CashMovementSheet.vue:139`); sem `window.confirm`.

Textos de UI (pt-BR):
| Chave | Texto |
|---|---|
| `dashboard.agenda.completeWithPayment` | Concluir com pagamento |
| `dashboard.agenda.completeWithPaymentFor` | Concluir com pagamento o atendimento de {client} às {time} |
| `dashboard.agenda.payment.title` | Como o cliente pagou? |
| `dashboard.agenda.payment.summary` | {client}, às {time} |
| `dashboard.agenda.payment.hint` | Registra o total do atendimento nessa forma de pagamento. |
| `dashboard.agenda.payment.cash` / `.pix` / `.card` | Dinheiro / Pix / Cartão |
| `dashboard.agenda.payment.cardKind` / `.debit` / `.credit` | Tipo / Débito / Crédito |
| `dashboard.agenda.payment.cardBrand` / `.cardBrandPlaceholder` | Bandeira / Escolha a bandeira |
| `dashboard.agenda.payment.brand.visa` / `.mastercard` / `.elo` / `.amex` / `.hipercard` / `.other` | Visa / Mastercard / Elo / Amex / Hipercard / Outra |
| `dashboard.agenda.payment.confirmCard` | Concluir no cartão |
| `dashboard.agenda.payment.kindRequired` / `.brandRequired` | Escolha débito ou crédito. / Escolha a bandeira. |
| `dashboard.agenda.completedPaidToast` | Atendimento concluído · {value} no faturamento · {method} |
| `dashboard.agenda.paymentKept` | O atendimento voltou para a agenda, mas o pagamento continua registrado na comanda. |
| `cashier.noCashSalesHint` (chave existente, texto novo) | Nenhuma venda em dinheiro foi registrada neste caixa. Se você recebeu dinheiro, a diferença do fechamento vai incluir esse valor. Para o caixa contar o dinheiro, use "Concluir com pagamento" na agenda. |

Estados: folha parada; "Cartão" aberto; enviando; erro de validação do cartão; recusa da API (no alerta da agenda); sucesso (aviso com "Desfazer"). 375 px primeiro: os três botões em coluna.
Não tocar: `components/ui/*`, a função `complete` e o botão de um toque, `AgendaGridView.vue`, `AgendaActionSheet.vue`, `F/Domain/Cashier/*` (fora o texto em `pt-BR.ts`), `backend/`.

Testes exigidos (AAA):
- AC63 `TodayAgendaCard.test.ts` › `emits completeWithPayment with the request id`, `has no payment button on completed or cancelled appointments`.
- AC64 `CompletionPaymentSheet.test.ts` › `cash and pix confirm in one tap`, `card asks for kind and brand before confirming`, `shows the card validation messages and sends nothing`, `stays open and disabled while sending`, `never shows or sends an amount`.
- AC65 `DashboardView.test.ts` › `concludes with cash and names the method in the notice`, `uses the plain notice when nothing was left to pay`, `shows the API error when the paid conclusion is refused`; `agenda.store.test.ts` › `completeWithPayment replaces the appointment and returns the payment ids`.
- AC66 `DashboardView.test.ts` › `undo reopens and removes the payment`, `tells when the payment could not be removed`, `undo of a one tap conclusion only reopens`.
- AC31 e AC35: grep do texto antigo de `noCashSalesHint` sem resultado; grep de texto solto nos `.vue` do diff; typecheck.
- Sem alterar asserts: `DashboardView.test.ts` › `accept → agenda → conclude adds the price to the revenue, and undo takes it back` (`:133`) e os demais existentes.

Fechamento da Fase C (nesta tarefa, pelo orquestrador): suítes completas; G8 no navegador, 375 px e desktop: (1) dona, caixa aberto, "Concluir com pagamento" → "Dinheiro": "Vendas em dinheiro registradas" sobe no caixa e o aviso de AC31 some; (2) "Pix": o caixa não muda; (3) "Cartão": pede tipo e bandeira; (4) "Desfazer" depois do dinheiro: o valor sai do caixa; (5) "Concluir atendimento" de um toque: igual a antes, caixa não muda; (6) barbeiro da equipe conclui o próprio com dinheiro e a dona vê no caixa; (7) sem caixa aberto, dinheiro conclui sem erro.
Gates: G1 a G10 sobre a Fase C; G2 só regressão; G4 (`npm audit --omit=dev --audit-level=high`; só bloqueia com dependência nova); G7 n.a. (nenhuma rota pública).
Comandos: `cd frontend && npx vitest run src/Dashboard src/Domain/Schedule src/Domain/Cashier`; pronto: os dois comandos de pronto.

### Fora da Fase C
- Pagamento dividido, valor diferente do total e troco pela folha: é a tela da comanda (0012 T9).
- Trocar a forma de pagamento depois de passado o "Desfazer": a dona reabre e corrige na tela da comanda (0012 T9); antes dela não há tela para isso.
- Exigir a forma de pagamento para concluir, por configuração da barbearia ou no onboarding (ideia do dono de 26/12, sem tarefa).
- Lembrar a última forma usada; botão na agenda em grade (0007); forma de pagamento no histórico; aviso de "sem caixa aberto" na agenda.
- "Desfazer" para o barbeiro da equipe (reabrir já é só da dona, `B/Orchestrator/Tab/Actions/ReopenTab.php:42-44`).

### Riscos da Fase C
- Rk-C1: três botões no cartão de hoje (quatro com o "Comanda" da 0012 T10). Se o smoke mostrar o cartão pesado em 375 px, levar ao `linkcut-analista-ds`.
- Rk-C2: **resolvido na T13 (02/01)**. O `RecordTabPayment` existe com `handle(TabIdData, RecordTabPaymentData)` (`backend/src/Domain/Orchestrator/Tab/Actions/RecordTabPayment.php:33`) e confere permissão pelo `AssertCanManageTab`, que delega ao mesmo `AssertCanActOnBooking` já chamado antes de qualquer escrita: a ordem de erros do AC56 não mudou e a Action da 0012 não foi editada.
- Rk-C3: "Desfazer" são duas chamadas; entre elas o pagamento pode ficar na comanda. Não duplica dinheiro (AC55, AC58) e a tela avisa (AC66).
- Rk-C4: dinheiro de atendimento reaberto continua contado no caixa até o pagamento ser removido (consequência aceita no ADR 0005).
- Não verificado: MySQL (a suíte roda em SQLite); nada do front em navegador (G8).
