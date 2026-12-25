# Caixa diário — tarefas
Spec: `docs/planos/caixa-diario/02-spec.md` (revisão 2, 2026-12-25). Design system: `02b-design-system.md`. ADR: `docs/adr/0004-comanda-dominio-sales.md`. Decisão: `docs/decisoes/0015-caixa-diario.md` (rascunho em `04-decisao-rascunho.md`). Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa: até 1 dia, pare ao terminar e só segue após revisão (G10).

Caminhos relativos à raiz do repositório. `B/` = `backend/src/Domain/`, `BT/` = `backend/tests/`, `F/` = `frontend/src/`, `Cx` = `B/Cashier/Tests`, `OCx` = `B/Orchestrator/Cashier/Tests/Feature`, `FCx` = `F/Domain/Cashier/__tests__`.
Comandos de pronto (com Docker use os alvos do `Makefile`):
- Backend (G1, G2): `cd backend && vendor/bin/pint --test && php artisan test`.
- Frontend (G3): `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

Em todas: G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa) e G10. Código e comentários em inglês. Textos de tela só em `F/i18n/pt-BR.ts`. Action + Data do Spatie; sem Form Request, JsonResource ou Repository. Testes em AAA.

Os `arquivo:linha` foram conferidos em 2026-12-25. Se a 0012 ou a 0014 andarem, releia antes de editar.

## Fechado antes de começar
- **`StaffData` expõe os dois campos.** `active` (`B/Team/Data/StaffData.php:18`) e `removed_at` (`:21`), preenchidos pelo mapper (`B/Team/Support/StaffDataMapper.php:24,33`). `FindActiveStaffById` **não é criada**: `AddCashMovement` chama `FindStaffById` sem dia (`B/Team/Actions/FindStaffById.php:16-23`) e recusa com `StaffNotFoundException` quem vier `active = false` ou `removed_at !== null`.
- **`StaffMember` no front:** `active` (`F/Domain/Team/team.model.ts:18`) e `removedAt` (`:21`).
- **"Hoje" (seção 7 da spec).** O front não calcula "hoje". `cashier.store` guarda o `today` devolvido por `GET cashier/current` e por `POST cashier/sessions` (os dois devolvem `CashierData`). A tela do histórico, se o store não tiver `today`, chama `cashier/current` antes; monta o período com `periodRange(period, fromIsoDate(today), custom)` (`F/Domain/Finance/History/historyPeriod.ts:25`, `F/utils/date.ts:19`) e passa `today` como `maxDate` do filtro. O `today` de `cashier/sessions` atualiza o store (o período só muda se o dia virou).

## Ordem, esforço e dependências
| Fase | # | Tarefa | Dias | Tamanho | Complexidade | Depende de | ACs |
|---|---|---|---|---|---|---|---|
| A | T1 | Domínio `Cashier` | 1 | G | alta | — | AC2, AC5, AC19, AC20, AC21 |
| A | T2 | `Sales`: coluna e soma por caixa | 0,5 | P | baixa | — | AC25 |
| A | T3 | API: abrir, caixa atual e movimentos | 1 | G | alta | T1, T2 | AC1-AC4, AC6-AC9, AC12, AC13, AC18, AC19, AC26 |
| A | T4 | API: fechar, reabrir, histórico | 1 | G | alta | T3 | AC10, AC11, AC14-AC20 |
| A | T5 | Exportação, exclusão, orçamento, docs | 0,5 | P | média | T4 | AC22-AC24 |
| A | T6 | Front: base, menu, caixa atual, abertura | 1 | G | média | T3 | AC27, AC28, AC31, AC33, AC34, AC49 |
| A | T7 | Front: `BaseSheet`, movimento, fechamento | 1 | G | alta | T4, T6 | AC29-AC31, AC47 |
| A | T8 | Front: histórico, detalhe, reabrir | 1 | G | média | T4, T7 | AC32, AC34, AC48, AC49 |
| A | T9 | Fechamento da Fase A | 0,5 | P | baixa | T5, T8 | AC21, AC35 |
| B | T10 | Dinheiro da comanda no caixa | 1 | G | alta | P1 do dono; 0012 T7b | AC36-AC43 |
| B | T11 | Fora do caixa e vendas no detalhe (API) | 0,5 | M | média | T10 | AC44, AC45 |
| B | T12 | Front da Fase B e fechamento | 0,5 | M | média | T11; 0012 T9 | AC46 |

Totais: **Fase A 7,5 dias** (9 tarefas), **Fase B 2 dias** (3 tarefas), total 9,5. A spec estima 6 + 1,5: a diferença vem de dividir a A3 (cerca de 20 ACs) em T3 e T4, de dar 1 dia ao histórico (T8) e de separar o backend da Fase B em T10 e T11.

---

## Fase A

## T1 — Domínio Cashier: migration, models, totais e Actions (backend, ~1 dia)
Tamanho G · complexidade alta · depende de: nada.
Objetivo: o domínio `Cashier` com as regras de um caixa aberto por unidade, saldo previsto, fechar e reabrir, sem HTTP.
ACs:
- AC2 (parte de domínio): o banco recusa uma segunda linha aberta do mesmo tenant; caixas fechados se acumulam; outro tenant abre o seu; `OpenCashSession` com caixa aberto lança `CASH_SESSION_ALREADY_OPEN` (409).
- AC5: saldo previsto = valor inicial + vendas em dinheiro + reposições − sangrias − despesas − vales, centavos inteiros, pode ser negativo (R2).
- AC19 (parte de modelo): os modelos são escopados por tenant.
- AC20: 10 aberturas seguidas deixam 1 caixa aberto; lançar movimento, fechar e reabrir leem o caixa com `lockForUpdate` dentro de transação.
- AC21: `ArchitectureTest` verde sem alteração: `Cashier` importa só `Cashier`, `Tenant`, `Shared` (`BT/Feature/ArchitectureTest.php:20,29`).

Arquivos (novos):
- `backend/database/migrations/2026_12_26_100000_create_cashier_tables.php` (`cash_sessions`, `cash_movements`; colunas, índices e únicas da spec, seção 6). A data fica depois da última, `2026_12_25_100000_anonymize_tabs_of_deleted_clients.php`.
- `B/Cashier/Models/CashSession.php`, `CashMovement.php` (`BelongsToTenant`, sem softDeletes).
- `B/Cashier/Enums/CashSessionStatus.php`, `CashMovementKind.php`; `B/Cashier/Support/CashSessionTotals.php`.
- `B/Cashier/Actions/`: `OpenCashSession`, `FindOpenCashSession`, `FindCashSession`, `ShowCashSession`, `ShowLastCarryOver`, `StoreCashMovement`, `DeleteCashMovement`, `CloseCashSession`, `ReopenCashSession`.
- `B/Cashier/Data/`: `CashSessionData`, `CashMovementData`, `CashSessionTotalsData`, `OpenCashSessionData`, `StoreCashMovementData`, `CloseCashSessionData`.
- `B/Cashier/Exceptions/`: `CashSessionNotFoundException` (404), `CashSessionAlreadyOpenException` (409), `CashSessionNotOpenException` (409), `CashSessionClosedException` (409, `getErrorData()` = `{cash_session_id, business_date}`), `CashMovementNotFoundException` (404). Formato de `B/Sales/Exceptions/TabClosedException.php:9-23`; `data` sai no envelope por `backend/bootstrap/app.php:104-109`.
- Testes: `Cx/Unit/CashSessionTotalsTest.php`, `Cx/Feature/CashSessionUniqueTest.php`, `CashModelTenantTest.php`, `CashSessionConcurrencyTest.php`.

Passos:
1. Migration: `open_guard` anulável + única `(tenant_id, open_guard)`; FK de tenant com cascata como `backend/database/migrations/2026_12_07_100000_create_sales_tables.php:15`; padrão da coluna anulável única em `2026_12_14_100000_create_ownership_transfers_table.php`.
2. Models, enums, exceções e `CashSessionTotals::compute` (função pura).
3. Actions. `OpenCashSession` converte `UniqueConstraintViolationException` (padrão de `B/Review/Actions/CreateReview.php:30`). `ReopenCashSession` volta `open_guard = 1`, limpa `closed_at`, `closed_by`, contado, diferença, previsto, o que fica, `closing_note` e zera `cash_sales_in_cents`, e loga os valores anteriores (R5). Logs da spec, seção 8.
4. As Actions de escrita não conferem papel.

Não tocar: `Sales/*`, `Finance/*`, `Team/*`, `Orchestrator/*`, `frontend/`, migrations antigas, `ArchitectureTest.php`.
Testes exigidos: AC2 `CashSessionUniqueTest::test_database_refuses_two_open_sessions_of_a_tenant`, `::test_closed_sessions_pile_up_and_another_tenant_opens`; AC5 `CashSessionTotalsTest::test_expected_adds_and_subtracts_each_kind`, `::test_expected_may_be_negative`; AC19 `CashModelTenantTest::test_models_are_scoped_by_tenant`; AC20 `CashSessionConcurrencyTest::test_ten_openings_leave_one_open_session`, `::test_writes_read_the_session_with_a_lock` (inspeciona a consulta, como `B/Orchestrator/Tab/Tests/Feature/CloseTabConcurrencyTest.php`); AC21 `ArchitectureTest`.
Gates: G1, G2, G4 (n.a., sem dependência), G5, G6 (`CashModelTenantTest`), G7 (n.a., sem endpoint), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashSession|CashModel|ArchitectureTest'`; pronto: comando de backend.

## T2 — Sales: coluna cash_session_id e soma por caixa (backend, ~0,5 dia)
Tamanho P · complexidade baixa · depende de: nada.
Objetivo: o pagamento poder guardar o caixa e o `Sales` somar o dinheiro de um caixa.
ACs:
- AC25: migration aditiva: `tab_payments.cash_session_id` anulável; linhas existentes sobrevivem com NULL. A soma por caixa conta só `method = cash` daquele caixa e daquele tenant.

Arquivos:
- Novos: `backend/database/migrations/2026_12_26_100100_add_cash_session_id_to_tab_payments.php` (inteiro anulável, sem FK, com índice); `B/Sales/Actions/SummarizeCashPaymentsBySession.php`; `B/Sales/Data/CashSessionPaymentsData.php` (total, quantidade); `B/Sales/Tests/Feature/CashSessionPaymentsTest.php`.
- Editar: `B/Sales/Models/TabPayment.php:19-36` (`fillable`, `casts`); `B/Sales/Data/TabPaymentData.php:14-21`; `B/Sales/Data/StoreTabPaymentData.php:14-20` (opcional, padrão null); `B/Sales/Actions/StoreTabPayment.php:28-34`; **`B/Sales/Data/TabData.php:73-80`** (monta o `TabPaymentData`; a spec não cita).

Passos: migration; model e Data; `StoreTabPayment` grava o id recebido; soma com `count` e `sum` numa consulta, pelo model escopado.
Não tocar: `SealTab`, `FindTab`, `Orchestrator/*`, `Finance/*`, `Cashier/*`, `frontend/`, asserts existentes.
Testes exigidos: AC25 `CashSessionPaymentsTest::test_existing_payments_survive_with_null_session`, `::test_sum_counts_only_cash_of_that_session` (Pix, cartão, outro caixa e outro tenant ficam fora). `TabLifecycleTest`, `TabIsolationTest` e `ReopenThroughTabTest` verdes sem alterar asserts.
Gates: G1, G2, G4 (n.a.), G5, G6 (outro tenant na soma), G7 (n.a.), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashSessionPaymentsTest|TabLifecycleTest|TabIsolationTest|ReopenThroughTabTest'`; pronto: comando de backend.

## T3 — API do caixa: abrir, caixa atual e movimentos (backend, ~1 dia)
Tamanho G · complexidade alta · depende de: T1, T2.
Objetivo: `GET cashier/current`, `POST cashier/sessions`, `POST cashier/current/movements`, `DELETE cashier/current/movements/{movementId}`, só para a dona.
ACs:
- AC1: `POST cashier/sessions` com `opening_in_cents` e `note` cria 1 caixa `open` com `business_date` = hoje da unidade e `opened_by` = usuário.
- AC2 (API): segunda abertura: 409 `CASH_SESSION_ALREADY_OPEN`, nada criado.
- AC3: `opening_in_cents` fora de 0 a 10.000.000 ou `note` > 120: 422, nada criado.
- AC4: reposição e sangria (1 a 10.000.000) guardam tipo, valor, descrição, `occurred_on` e `created_by`; sem caixa aberto: 409 `CASH_SESSION_NOT_OPEN`.
- AC6: saída maior que o previsto é aceita.
- AC7: vale exige `staff_id` ativo e não removido desta unidade; inexistente, outro tenant, removido, desativado ou emprestado para fora: 404 `STAFF_NOT_FOUND`, nada gravado; emprestado para a unidade é aceito; vale não cria despesa nem toca `commission_entries`.
- AC8: despesa exige descrição (1 a 40), cria 1 despesa avulsa (mesmo valor, descrição, data = hoje) e guarda `one_off_expense_id`; o mês soma uma vez; falha desfaz as duas.
- AC9: remover devolve o previsto e apaga a despesa (se já apagada, sem erro); movimento de caixa fechado: 409 `CASH_SESSION_CLOSED`; inexistente: 404 `CASH_MOVEMENT_NOT_FOUND`.
- AC12: sem caixa, `session: null` e `suggested_opening_in_cents` = o que ficou do último fechado (0 se nunca houve).
- AC13: com caixa, resumo, movimentos do mais novo ao mais antigo e `is_from_previous_day`.
- AC18 (rotas desta tarefa): barbeiro da equipe 403 `OWNER_REQUIRED`; sem login 401.
- AC19 (rotas desta tarefa): movimento de outro tenant: 404.
- AC26: pagamentos em dinheiro do caixa aberto aparecem em `cash_sales_in_cents` e no previsto.

Arquivos:
- Novos em `B/Orchestrator/Cashier/`: `Actions/` `AssertCashierOperator`, `PresentCashierSession`, `ShowCurrentCashier`, `OpenCashier`, `AddCashMovement`, `RemoveCashMovement`; `Data/` `OpenCashierData`, `AddCashMovementData`, `CashierData`, `CashierSessionData`, `CashierMovementData` (com `staff_name`); `Controllers/CashierController.php`; `Routes/api.php`; `Tests/Feature/CashierOpenTest.php`, `CashMovementTest.php`, `CashierCurrentTest.php`, `CashierPermissionTest.php`, `CashierIsolationTest.php`.
- Editar: `backend/routes/api.php` (um `require` antes da linha 40).
- Reusar: `B/Finance/Actions/CreateOneOffExpense.php:17-29`, `DeleteOneOffExpense.php:16-19`; limites de `B/Finance/Data/OneOffExpenseInputData.php:19-23`; `B/Team/Actions/ListStaffNames.php:16-24` (nomes em lote); `B/Tenant/Context/TenantClock.php:18-26`; `B/Team/Exceptions/OwnerRequiredException.php:18-23`; mesmo teste de papel de `B/Orchestrator/Tab/Actions/ReopenTab.php:40-44`.

Passos:
1. `AssertCashierOperator` como primeira linha de toda Action do fluxo.
2. `OpenCashier` e `ShowCurrentCashier`. A resposta **não** leva `unassigned` nem `cash_payments` (entram na T11).
3. `AddCashMovement`, em `DB::transaction`: trava o caixa aberto; vale resolve o profissional; despesa chama `CreateOneOffExpense`; `StoreCashMovement`. `staff_id` proibido fora do vale.
4. `RemoveCashMovement`, em transação: acha o movimento pelo id (escopo do tenant; 404), trava o caixa dele (fechado: 409), apaga e desfaz a despesa ignorando `ExpenseNotFoundException`.
5. Rotas `auth:api` + `tenant`, prefixo `cashier`, `whereNumber`. Sucesso devolve o Data, sem envelope (testes usam `assertSuccessful`).

Não tocar: `Finance/*`, `Team/*`, `Sales/*` (T2), `Cashier/*` (se faltar algo, pare e diga), `frontend/`, `RedactMoneyForStaff.php`.
Testes exigidos: AC1 `CashierOpenTest::test_owner_opens_on_the_unit_today` (fuso diferente, perto da virada); AC2 `::test_second_open_is_refused`; AC3 `::test_invalid_opening_is_rejected`; AC4 `CashMovementTest::test_supply_and_withdrawal_are_recorded`, `::test_movement_needs_an_open_session`, `::test_invalid_amount_is_rejected`; AC6 `::test_withdrawal_above_the_balance_is_accepted`; AC7 `::test_advance_needs_an_active_staff_of_this_unit` (provedor: inexistente, outro tenant, removido, desativado, emprestado para fora), `::test_advance_to_a_borrowed_barber_is_accepted`, `::test_advance_writes_no_expense_and_no_commission`; AC8 `::test_expense_creates_one_expense_counted_once`, `::test_expense_without_description_is_rejected`, `::test_failed_movement_leaves_no_expense`; AC9 `::test_removing_a_movement_restores_the_balance`, `::test_removing_an_expense_movement_removes_the_expense`, `::test_closed_session_refuses_changes`; AC12 `CashierCurrentTest::test_without_session_suggests_the_last_carry_over`; AC13 `::test_open_session_shows_summary_and_movements`, `::test_session_left_open_overnight_is_flagged`; AC26 `::test_cash_payments_of_the_session_enter_the_expected_balance`; AC18 `CashierPermissionTest::test_team_barber_is_refused_on_every_route` (provedor; corpo válido, senão o 422 da Data vem antes do 403), `::test_routes_require_authentication`; AC19 `CashierIsolationTest::test_other_tenant_session_and_movement_are_not_found`; AC20 (movimento) `Cx/Feature/CashSessionConcurrencyTest::test_writes_read_the_session_with_a_lock` segue verde.
"Último caixa fechado" (decidido pela rotina, revisável): o fechado de maior `id`, para que reabrir um antigo não mude a sugestão.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento; sem rota pública), G7 (orçamento entra na T5, AC24), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashierOpenTest|CashMovementTest|CashierCurrentTest|CashierPermissionTest|CashierIsolationTest|ArchitectureTest'`; pronto: comando de backend.

## T4 — API do caixa: fechar, reabrir, histórico e movimentos (backend, ~1 dia)
Tamanho G · complexidade alta · depende de: T3.
Objetivo: `POST cashier/current/close`, `POST cashier/sessions/{id}/reopen`, `GET cashier/sessions`, `GET cashier/sessions/{id}`, `GET cashier/movements`.
ACs:
- AC10: fechar grava `expected`, `cash_sales`, `counted`, `difference` = contado − previsto, `carry_over` (ausente = 0), `closed_at`, `closed_by`, `status`; `carry_over` > contado: 422.
- AC11: fechar sem caixa ou duas vezes: 409 `CASH_SESSION_NOT_OPEN`; valores do primeiro não mudam.
- AC14: histórico por `business_date`, mais novo primeiro, 50 por cursor (`items`, `next_cursor`, `today`), cada caixa com previsto, contado e diferença; `from > to`, data inválida ou período > 366 dias: 422.
- AC15: detalhe com resumo e movimentos; fechado usa os valores gravados.
- AC16: reabrir volta a `open`, grava `reopened_at/by`, limpa contado, diferença, o que fica e `closed_at`; com outro aberto ou já aberto: 409 `CASH_SESSION_ALREADY_OPEN`.
- AC17: movimentos por `occurred_on` e `kind`, 50 por cursor; total por tipo do período só na primeira fatia; período > 366 dias: 422.
- AC18 e AC19 (todas as rotas). AC20: fechar e reabrir com trava.

Arquivos (novos): `B/Cashier/Actions/ListCashSessions.php`, `ListCashMovements.php` (e as Data de entrada e de página em `B/Cashier/Data/`); `B/Orchestrator/Cashier/Actions/CloseCashier`, `ReopenCashier`, `ShowCashSessionDetail`, `ListCashierHistory`, `ListCashierMovements`; `Data/` `CloseCashierData`, `CashierPeriodData`, `CashMovementQueryData`, `CashierHistoryPageData`, `CashMovementPageData`, `CashKindTotalData`; `Tests/Feature/CashierCloseTest.php`, `CashierReopenTest.php`, `CashierHistoryTest.php`, `CashMovementReportTest.php`.
Editar: `CashierController.php`, `Routes/api.php`, `CashierPermissionTest.php` e `CashierIsolationTest.php` (rotas novas no provedor).
Reusar: cursor e totais na primeira fatia de `B/Finance/Actions/ListHistory.php:22,26-34`.

Passos:
1. `CloseCashier`: transação, trava o caixa, lê `SummarizeCashPaymentsBySession`, `CloseCashSession`.
2. `ReopenCashier`: transação; a única `(tenant_id, open_guard)` também vira 409.
3. Listas. Os itens do histórico usam os valores gravados; os totais por tipo saem de **uma** consulta agrupada para os ids da fatia; o caixa aberto, se estiver na fatia, tem o previsto calculado (mais 1 soma no `Sales`). Nunca consulta por linha.
4. Teto de período: 366 dias, como `F/Domain/Finance/History/historyPeriod.ts:8`.

Não tocar: `Finance/*`, `Sales/*`, `Team/*`, `frontend/`.
Testes exigidos: AC10 `CashierCloseTest::test_close_records_count_difference_and_carry_over`, `::test_carry_over_above_the_count_is_rejected`; AC11 `::test_closing_twice_keeps_the_first_values`; AC14 `CashierHistoryTest::test_history_lists_sessions_of_the_period`, `::test_history_is_sliced_by_cursor`, `::test_invalid_period_is_rejected`; AC15 `::test_detail_of_a_closed_session_uses_the_recorded_values`; AC16 `CashierReopenTest::test_owner_reopens_a_closed_session`, `::test_reopen_with_another_open_is_refused`; AC17 `CashMovementReportTest::test_report_filters_by_period_and_kind_with_totals`, `::test_report_is_sliced_and_totals_cover_the_whole_period`, `::test_period_above_one_year_is_rejected`; AC18, AC19 provedores ampliados; AC20 `CashSessionConcurrencyTest` verde.
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (orçamento na T5), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='Cashier|CashMovement|CashSession'`; pronto: comando de backend.

## T5 — Exportação, exclusão, orçamento de consultas e docs (backend, ~0,5 dia)
Tamanho P · complexidade média · depende de: T4.
ACs:
- AC22: a exportação traz a chave `cashier` com caixas e movimentos só do tenant atual.
- AC23: excluir a barbearia remove caixas e movimentos dela e deixa os de outro tenant.
- AC24: `GET cashier/current` faz o mesmo número de consultas com 1 ou 50 movimentos; `GET cashier/sessions` com 1 ou 30 caixas.

Arquivos: novo `B/Cashier/Actions/ListAllCashSessions.php` (2 consultas); editar `B/Orchestrator/BarbershopAccount/Actions/ExportBarbershopData.php` (construtor `:37-53`, array `:67-88`), `B/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest.php`, `BT/Feature/QueryBudgetTest.php` (usar `countQueries`, `:640-650`), `docs/arquitetura.md` (linha de `Cashier` depois da `:65`).
Não tocar: `DeleteBarbershopAccount.php` (a cascata por tenant já remove; exclusão em `:63-67`).
Testes exigidos: AC22 `BarbershopAccountTest::test_export_includes_the_cashier_of_this_barbershop_only`; AC23 `::test_deleting_the_barbershop_removes_its_cashier`; AC24 `QueryBudgetTest::test_current_cashier_takes_the_same_queries_whatever_the_movements` (movimentos de vários tipos, com vale), `::test_cashier_history_takes_the_same_queries_whatever_the_count` (os dois cenários com um caixa aberto).
Gates: G1, G2, G4 (n.a.), G5, G6 (exportação e exclusão com 2 tenants), G7 (`QueryBudgetTest`), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='BarbershopAccountTest|QueryBudgetTest'`; pronto: comando de backend.

## T6 — Front: base do caixa, menu, caixa atual e abertura (frontend, ~1 dia)
Tamanho G · complexidade média · depende de: T3.
Objetivo: `/painel/caixa` com abertura e resumo (sem movimento nem fechamento, que são a T7).
ACs:
- AC27: sem caixa, formulário com sugestão e observação; sugestão 0 mostra `0,00` e sem `open.suggestionHint`; vazio vale 0; carregando (`role="status"`) e erro com "Tentar de novo".
- AC28: previsto (`MetricCard tone="accent"`), entradas e saídas, "Valor inicial", "Vendas em dinheiro registradas", movimentos com rótulo e sinal em `text-ink` e marca `aria-hidden`; um aviso por vez (`reopenedWarning` ou `overnightWarning`).
- AC31 (resumo): sem venda em dinheiro, `cashier.noCashSalesHint`.
- AC33: item "Caixa" e rota só da dona.
- AC34 (store e tela atual): `clear()`, resposta atrasada descartada, recarga na troca de unidade.
- AC49 (parte): "Mais" ativo em `cashier`; a lista já recebe os 3 nomes.

Arquivos:
- Novos: `F/Domain/Cashier/cashier.model.ts`, `cashier.api.ts`, `cashier.store.ts`, `CashierView.vue`, `CashMovementRow.vue`; `FCx/fakeCashierApi.ts`, `cashier.api.test.ts`, `cashier.store.test.ts`, `CashierView.test.ts`.
- Editar: `F/router.ts` (rota `cashier`, meta como `:71-75`); `F/Dashboard/usePanelAccess.ts:21,30-36`; `F/Dashboard/PanelMoreSheet.vue:16-22` (ícone `cashier`); `F/Dashboard/PanelNav.vue:31` (`cashier`, `cashier-history`, `cashier-session`); `F/Domain/Tenant/organization.store.ts:109-124` (`useCashierStore().clear()`); `F/i18n/pt-BR.ts`; `F/types/apiErrorCode.ts` (perto de `:46-58`) e `F/composables/useApiErrors.ts` (os 5 códigos novos e a leitura de `data.business_date`, no padrão `:91-94`); testes `F/Dashboard/__tests__/usePanelAccess.test.ts`, `PanelNav.test.ts` e **`PanelMoreSheet.test.ts:37-47`** (a lista e a contagem de ícones exatas passam a ter "Caixa").
- Reusar: descarte de resposta atrasada de `F/Domain/Settings/settings.store.ts:27,69-73,90-91`; `F/utils/currency.ts:4-21`; `F/utils/testFetch.ts:49,81`, `testRender.ts:13`; `MetricCard.vue:2` (sem `hint`).

Passos: model e API (`snake_case` para `camelCase`); store (`today`, `session`, sugestão, `load`, `open`, `clear`); tela; menu e rota; observar `activeUnitId`.
Regra de erro: `errors.api.cashSessionClosed` tem `{date}` e já pode vir na Fase A (AC9); formatar a data de `data.business_date`.
Não tocar: `components/ui/*`, desenho do menu (0014), `Domain/Finance/*`, `backend/`. Não carregar o caixa em `reloadUnitData`.
Testes exigidos: AC27 `CashierView.test.ts` › `shows the opening form with the suggested amount`, `hides the hint and shows zero when nothing was left`, `shows loading and error`; AC28 › `shows the summary and the movements`, `amounts carry a sign and the label, not only a color`, `warns about a session left open`, `a reopened session of another day shows only its own warning`; AC31 › `explains the difference when no cash sale was recorded`; AC33 `usePanelAccess.test.ts` › `shows the cashier entry only to the owner`; AC34 `cashier.store.test.ts` › `clear drops the previous unit`, `ignores a late response of the previous unit`, `CashierView.test.ts` › `reloads when the unit changes`; AC49 `PanelNav.test.ts` › `marks more as active on the cashier routes`.
Gates: G1, G2 (n.a., sem PHP), G3, G4 (n.a.), G5, G6 (grep de texto solto), G7 (n.a., sem rota pública), G8 (dona em 375 px e desktop; barbeiro sem o item), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Cashier src/Dashboard`; pronto: comando de frontend.

## T7 — Front: Esc no BaseSheet, folha de movimento e fechamento (frontend, ~1 dia)
Tamanho G · complexidade alta (muda componente compartilhado) · depende de: T4, T6.
ACs:
- AC47: com lista de `SelectField` aberta dentro do `BaseSheet`, Esc fecha só a lista; o segundo Esc fecha a folha; sem lista, fecha no primeiro.
- AC29: tipo (`ChoiceChips` com "Tipo"), valor, descrição; vale pede profissional (ativo e não removido); despesa exige descrição; saldo negativo pede segundo toque ("Lançar"/"Desistir"), sem `window.confirm`; erro traduzido com a folha aberta.
- AC30: contado obrigatório (vazio é erro), diferença em `aria-live`, "Fica para o próximo caixa" ≤ contado, "Fechar"/"Desistir", resumo e "Abrir novo caixa".
- AC31 (fechamento): aviso `noCashSalesHint` no fechamento.
- Remover movimento (backend é o AC9; a spec não tem AC de tela; decidido pela rotina, revisável): botão `size-11` com `aria-label`, confirmação em dois toques.

Arquivos:
- Novos: `F/Domain/Cashier/CashMovementSheet.vue`, `CashierCloseForm.vue`; `FCx/CashMovementSheet.test.ts`, `CashierCloseForm.test.ts`.
- Editar: `F/components/ui/BaseSheet.vue:35-41`; **`F/components/ui/BaseSheet.test.ts`** (o arquivo existe aí, não em `__tests__/`); `CashierView.vue`, `CashMovementRow.vue`, `cashier.api.ts`, `cashier.store.ts`, `fakeCashierApi.ts`, `F/i18n/pt-BR.ts`.
- Reusar: `F/components/ui/SelectField.vue:127-131,167-169`; `F/Domain/Team/team.store.ts:14-26` (a falha é engolida: mostrar `movement.teamFailed` quando `!loaded && !loading`); padrões inline da spec, seção 7.

Passos:
1. `BaseSheet`: no Esc, se houver `[aria-haspopup="listbox"][aria-expanded="true"]` dentro do diálogo, retornar sem parar o evento. Teste primeiro.
2. Folha (aberta por `useQueryOverlay`, como `F/Dashboard/PanelNav.vue:16`), conteúdo com `max-h-[70dvh]` e rolagem; profissional acima da descrição; `team.ensureLoaded()` e opções por `computed` (`active && removedAt === null`).
3. Fechamento e resumo; remoção de movimento.

Não tocar: `SelectField.vue`, outros componentes de `ui`, os 4 consumidores do `BaseSheet`, asserts existentes de `BaseSheet.test.ts`, `backend/`.
Testes exigidos: AC47 `BaseSheet.test.ts` › `escape closes an open listbox before the sheet`; AC29 `CashMovementSheet.test.ts` › `advance asks for the barber`, `the barber list leaves out removed and inactive members`, `expense requires a description`, `asks to confirm when the balance would go negative`, `shows the translated API error`; AC30 `CashierCloseForm.test.ts` › `shows the difference while typing`, `an empty count is an error`, `refuses a carry over above the count`, `closes after confirming`; AC31 `CashierCloseForm.test.ts` › `explains the difference when no cash sale was recorded`; remoção `CashierView.test.ts` › `removes a movement after confirming`.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (375 px e desktop; Esc na folha com a lista aberta; `AgendaActionSheet` ainda fecha com Esc), G9, G10.
Comandos: `cd frontend && npx vitest run src/components/ui src/Domain/Cashier`; pronto: comando de frontend.

## T8 — Front: histórico, detalhe, reabrir e texto de Despesas (frontend, ~1 dia)
Tamanho G · complexidade média · depende de: T4, T7.
ACs:
- AC32: abas "Caixas" e "Movimentos" com `tabpanel`, `HistoryPeriodFilter` partindo do `today` da API, filtro de tipo com "Todos", "Carregar mais", vazio e erro; "Aberto"/"Fechado" em texto; detalhe com resumo e "Reabrir caixa" confirmada; `CASH_SESSION_ALREADY_OPEN` traduzido.
- AC34 (parte): o detalhe volta para `/painel/caixa` na troca de unidade; o histórico recarrega.
- AC48: `expenses.subtitle` = "Despesas fixas e avulsas entram no lucro e na margem."
- AC49 (fim): as 3 rotas marcam "Mais".

Arquivos:
- Novos: `F/Domain/Cashier/CashierHistoryView.vue`, `CashSessionView.vue`; `FCx/CashierHistoryView.test.ts`, `CashSessionView.test.ts`.
- Editar: `F/router.ts` (`cashier-history`, `cashier-session` com `:id(\\d+)`), `CashierView.vue` (link "Histórico"), `cashier.api.ts`, `cashier.store.ts`, `fakeCashierApi.ts`, `F/i18n/pt-BR.ts` (inclui `:428`), `PanelNav.test.ts`.
- Importar sem alterar: `F/Domain/Finance/History/HistoryPeriodFilter.vue:8-10`, `historyPeriod.ts:25,52`; `BaseTabs`; padrão de cursor e geração de `HistoryView.vue:50-95`.

Passos: período a partir do `today` (ver "Fechado antes de começar"); listas com cursor (só o botão, sem rolagem infinita) e descarte de resposta atrasada; detalhe; reabrir navega para `cashier`; texto.
Não tocar: `Domain/Finance/*`, `components/ui/*`, `backend/`.
Testes exigidos: AC32 `CashierHistoryView.test.ts` › `lists sessions and movements of the period`, `loads the next slice`, `filters movements by kind`, `starts the period from the API today`, `CashSessionView.test.ts` › `reopens after confirming`, `shows the already open error` (a spec os põe no arquivo do histórico, mas o botão está no detalhe); AC34 `CashSessionView.test.ts` › `leaves the detail when the unit changes`; AC48 testes de `ExpensesView` verdes e `grep -r "Tudo o que sai do caixa" frontend/src` sem resultado; AC49 `PanelNav.test.ts` com as 3 rotas.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (375 px e desktop), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Cashier src/Domain/Finance/Expenses src/Dashboard`; pronto: comando de frontend.

## T9 — Fechamento da Fase A (orquestrador, ~0,5 dia)
Tamanho P · complexidade baixa · depende de: T5, T8.
ACs:
- AC35: todo texto novo em `F/i18n/pt-BR.ts`; telas sem rolagem horizontal em 375 px.
- AC21: `ArchitectureTest` verde sem alteração. Regressão: `QueryBudgetTest` (`CloseTab` ≤ 15, `:491-510`).

Arquivos (novos): `docs/planos/caixa-diario/06-gates-tarefa-9.md`. Atualiza `00-status.md`, a seção 7 da decisão 0015 e `docs/proximos-passos.md`. Sem código (falha vira correção na tarefa de origem).
Passos: suítes completas; smoke com a dona (abrir, reposição, sangria, despesa e conferir em Despesas, vale, fechar, reabrir, histórico, trocar de unidade) e com o barbeiro (sem item, rota barrada), em 375 px e desktop.
Testes exigidos: suíte completa de backend e frontend; passos do G8 anotados.
Gates: G1 a G10 sobre a Fase A; G7 com k6 `n.a.` (nenhuma rota pública).
Comandos: os dois de pronto; `composer audit --no-dev`; `npm audit --omit=dev --audit-level=high`.

---

## Fase B
Bloqueada até o dono responder a pergunta **P1** da spec (seção 9): o dinheiro entra no caixa no registro do pagamento (A) ou no fechamento da comanda (B). Com B, os AC36 a AC43 são reescritos antes. Também espera a 0012: **T7b** (`docs/planos/comanda/03-tarefas.md:282,293`, cria `RecordTabPayment`, `RemoveTabPayment`, `DiscardTab`) e **T9** (`:315,321`, cria `TabView.vue`). Esses arquivos ainda não existem: caminhos e linhas não verificados. Não confundir com o passo P1 da decisão 0015, que é a T1.

## T10 — Dinheiro da comanda entra no caixa e trava o caixa fechado · ⛔ (backend, ~1 dia)
Tamanho G · complexidade alta · depende de: P1 do dono (resposta A), 0012 T7b.
ACs:
- AC36: caixa aberto nunca reaberto: pagamento em dinheiro (dona ou barbeiro na própria comanda) guarda `cash_session_id`; Pix e cartão NULL.
- AC37: sem caixa, grava com NULL e a resposta é a de hoje.
- AC38: caixa reaberto de data diferente da comanda não recebe; mesma data recebe.
- AC39: dinheiro de caixa fechado não sai nem a comanda é descartada: 409 `CASH_SESSION_CLOSED` com `{cash_session_id, business_date}`; reaberto o caixa, funciona.
- AC40: reabrir comanda ou atendimento com dinheiro em caixa fechado funciona como hoje.
- AC41: "Concluir" igual com caixa aberto, fechado ou inexistente, sem ler nem gravar `cash_sessions`.
- AC42: fechar 20 itens com caixa aberto e 1 dinheiro ligado = mesmo número que sem caixa, ≤ 15; pagamento em dinheiro = Pix + 1 consulta.
- AC43: comanda com trava antes do caixa com trava; caixa fechado antes da leitura deixa o pagamento NULL.

Arquivos: novos `B/Cashier/Actions/AssertCashSessionsOpen.php`, `B/Orchestrator/Tab/Tests/Feature/TabPaymentCashierTest.php`; editar (criados pela T7b, não verificado) `B/Orchestrator/Tab/Actions/RecordTabPayment.php`, `RemoveTabPayment.php`, `DiscardTab.php`; editar `B/Orchestrator/Tab/Tests/Feature/ReopenThroughTabTest.php`, `CompleteThroughTabTest.php`, `BT/Feature/QueryBudgetTest.php`.
Passos: `RecordTabPayment` lê o caixa com trava depois da comanda, aplica a R6 em memória e passa o id a `StoreTabPayment`; remover e descartar chamam `AssertCashSessionsOpen` só se algum pagamento tem caixa.
Não tocar: `CloseTab`, `ReopenTab`, `CompleteAppointment`, `ReopenAppointment`, `Finance/*`, `frontend/`, asserts existentes.
Testes exigidos: `TabPaymentCashierTest::test_cash_payment_joins_the_open_session`, `::test_pix_and_card_stay_out`, `::test_cash_payment_without_open_session_is_recorded_anyway`, `::test_reopened_session_of_another_day_does_not_take_new_sales`, `::test_cash_payment_of_a_closed_session_cannot_be_removed`, `::test_tab_with_cash_in_a_closed_session_cannot_be_discarded`, `::test_after_reopening_the_session_it_can`, `::test_tab_is_locked_before_the_cash_session`, `::test_session_closed_meanwhile_leaves_the_payment_out`; `ReopenThroughTabTest::test_reopening_a_tab_keeps_the_closed_session_untouched`; `CompleteThroughTabTest::test_completion_ignores_the_cashier` + `CompleteParityTest` sem alterar asserts; `QueryBudgetTest::test_closing_a_tab_costs_the_same_with_an_open_cash_session`, `::test_cash_payment_costs_one_query_more_than_pix`.
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (`QueryBudgetTest`), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='TabPaymentCashierTest|ReopenThroughTabTest|CompleteThroughTabTest|CompleteParityTest|QueryBudgetTest'`; pronto: comando de backend.

## T11 — Fora do caixa e vendas em dinheiro no detalhe · ⛔ (backend, ~0,5 dia)
Tamanho M · complexidade média · depende de: T10.
ACs:
- AC44: `cashier/current` traz `unassigned` (total e quantidade) de dinheiro sem caixa de comandas com data ≥ `business_date`; `POST cashier/current/include-unassigned` liga ao caixa aberto; repetir não muda nada; não pega Pix, cartão, data anterior nem outro tenant.
- AC45: o detalhe lista as vendas em dinheiro (comanda, cliente, valor, hora) com o mesmo número de consultas para 1 ou 30.

Arquivos: novos `B/Sales/Actions/ListCashPaymentsBySession.php`, `SummarizeUnassignedCashPayments.php`, `AttachUnassignedCashPayments.php` (e Data), `B/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php`, `Data/UnassignedCashData.php`, `CashPaymentLineData.php`, `OCx/CashierUnassignedTest.php`; editar Data, `ShowCurrentCashier`, `ShowCashSessionDetail`, controller, rotas, `CashierPermissionTest`, `CashierIsolationTest`, `CashierHistoryTest`, `QueryBudgetTest`.
Passos: leituras; `Attach` em dois passos, sem subconsulta em `tabs` dentro do `UPDATE` (R11), com o caixa travado.
Não tocar: `Orchestrator/Tab/*`, `Finance/*`, `frontend/`.
Testes exigidos: `CashierUnassignedTest::test_unassigned_cash_is_reported`, `::test_include_attaches_once`, `::test_include_skips_other_methods_dates_and_tenants`; `CashierHistoryTest::test_detail_lists_the_cash_sales`; `QueryBudgetTest::test_cashier_detail_takes_the_same_queries_whatever_the_sales`; provedor de permissão com a rota nova; AC24 segue verde.
Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CashierUnassignedTest|CashierHistoryTest|CashierPermissionTest|QueryBudgetTest'`; pronto: comando de backend.

## T12 — Front da Fase B e fechamento · ⛔ (frontend, ~0,5 dia)
Tamanho M · complexidade média · depende de: T11, 0012 T9.
ACs:
- AC46: com `unassigned.count > 0`, aviso "fora do caixa" com total e "Incluir no caixa"; na comanda, `CASH_SESSION_CLOSED` traduzido com a data.
- Parte de tela do AC44 e do AC45: inclusão e lista de vendas no detalhe (spec, seções 3 item 13 e 7).

Arquivos: editar `CashierView.vue`, `CashSessionView.vue`, `cashier.model.ts`, `cashier.api.ts`, `cashier.store.ts`, `fakeCashierApi.ts`, `F/i18n/pt-BR.ts`, `CashierView.test.ts`, `CashSessionView.test.ts`; `F/Domain/Sales/TabView.vue` e `__tests__/TabView.test.ts` (criados pela 0012 T9, não verificado).
Passos: aviso e botão; lista de vendas; erro com data na comanda; gates da fase em `06-gates-tarefa-12.md`.
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: AC46 `CashierView.test.ts` › `includes the cash received outside the session`, `TabView.test.ts` › `shows the closed cash session error with its date`; `CashSessionView.test.ts` › `lists the cash sales`.
Gates: G1 a G10 sobre a Fase B.
Comandos: `cd frontend && npx vitest run src/Domain/Cashier src/Domain/Sales`; pronto: os dois comandos de pronto.

---

## Tabela AC → tarefa
| AC | Tarefa | AC | Tarefa | AC | Tarefa |
|---|---|---|---|---|---|
| AC1 | T3 | AC18 | T3, T4 | AC35 | T9 (G6 em T6-T8) |
| AC2 | T1, T3 | AC19 | T1, T3, T4 | AC36 | T10 |
| AC3 | T3 | AC20 | T1, T4 | AC37 | T10 |
| AC4 | T3 | AC21 | T1, T9 | AC38 | T10 |
| AC5 | T1 | AC22 | T5 | AC39 | T10 |
| AC6 | T3 | AC23 | T5 | AC40 | T10 |
| AC7 | T3 | AC24 | T5 | AC41 | T10 |
| AC8 | T3 | AC25 | T2 | AC42 | T10 |
| AC9 | T3 | AC26 | T3 | AC43 | T10 |
| AC10 | T4 | AC27 | T6 | AC44 | T11, T12 |
| AC11 | T4 | AC28 | T6 | AC45 | T11, T12 |
| AC12 | T3 | AC29 | T7 | AC46 | T12 |
| AC13 | T3 | AC30 | T7 | AC47 | T7 |
| AC14 | T4 | AC31 | T6, T7 | AC48 | T8 |
| AC15 | T4 | AC32 | T8 | AC49 | T6, T8 |
| AC16 | T4 | AC33 | T6 | | |
| AC17 | T4 | AC34 | T6, T8 | | |

## Achados (spec × código; a spec não foi alterada)
1. AC47 cita `F/components/ui/__tests__/BaseSheet.test.ts`; o teste existente é `F/components/ui/BaseSheet.test.ts:12`. A T7 acrescenta o caso nele.
2. `F/Dashboard/__tests__/PanelMoreSheet.test.ts:45-47` exige a lista exata do menu e 4 ícones; o item "Caixa" muda o assert. A spec não cita (T6).
3. `TabPaymentData` é montado em `B/Sales/Data/TabData.php:73-80`, fora dos arquivos que a spec lista para a coluna (T2).
4. Os itens do histórico são `CashierSessionData` com totais por tipo, que não são gravados; o caixa aberto não tem previsto gravado. A tabela de custos da spec diz "1 de lista por fatia". A T4 usa consultas em lote (número fixo, AC24 vale).
5. `CashierData.unassigned` aparece sem a marca "Fase B", mas é o AC44. A T3 não o devolve; a T11 acrescenta.
6. A spec usa `CashMovementData` para a saída do domínio e para a resposta com `staff_name`; `Cashier` não pode ler `Team`. A T3 chama a resposta de `CashierMovementData`.
7. AC12 "último caixa fechado" é ambíguo depois de reabrir um antigo. Adotado o de maior `id` (decidido pela rotina, revisável).
8. Não há AC de tela para remover movimento (há textos `movement.remove*`) nem para a lista de vendas no detalhe. Testes acrescentados na T7 e na T12.
9. `cashSessionClosed` tem `{date}` e já pode aparecer na Fase A (AC9), não só na comanda (T6).
10. "P1" é ao mesmo tempo a pergunta do dono na spec e o primeiro passo da decisão. Aqui a pergunta é sempre "P1 do dono".
