# Caixa diário (módulo 8) — mapa do código

Feito em 2026-12-25 por dois `linkcut-explorador` (somente leitura), sobre a `main` em `3d414c6`. Insumo da spec; confira a linha antes de usar.

## Backend (`backend/src/Domain`, salvo indicação)
**Sales** — `database/migrations/2026_12_07_100000_create_sales_tables.php`
- `tabs` (13-32): `booking_request_id` nullable, `staff_id`, `status`, `date`, `closed_at`, `closed_by`, `tip/total_in_cents`; unique(tenant, booking). `tab_items` (34-51). `tab_payments` (53-64): `method`, `card_brand`, `card_kind`, `amount_in_cents`.
- `PaymentMethod` = cash, pix, card (`Sales/Enums/PaymentMethod.php:9-11`); `CardKind` = credit, debit.
- Actions: `CreateTab`, `StoreTabItem`, `StoreTabPayment` (`:20-40`, sem chamador HTTP), `DeleteTabPayment` (sem chamador), `FindTab` (`:16-22`, lock opcional), `SealTab` (`:27-63`, não compara pagamento com total), `UnsealTab`, `AnonymizeTabClients`.
- Não existe rota nem tela de comanda: hoje ninguém grava `tab_payments` pela API (chega na 0012 T7b).
- Erros: `TAB_CLOSED` 409, `TAB_EMPTY` 422, `TAB_NOT_FOUND` 404.

**Orchestrator**
- `Tab/Actions/CloseTab.php:35-55`: transação, trava a comanda, idempotente; não verifica período fechado.
- `Tab/Actions/ReopenTab.php:38-59`: só dona (`:41-44`), trava a comanda, `AssertAppointmentNotInClosedPeriod` (`:49`), estorna receita e comissão, `UnsealTab`.
- `CompleteAppointment/Actions/CompleteAppointment.php:34-53`: trava o agendamento, depois a comanda; dona ou o barbeiro do atendimento (`:55-69`).
- `CompleteAppointment/Actions/ReopenAppointment.php:38-64`: trava o agendamento (`:48`), acha a comanda sem trava (`:50`), delega a `ReopenTab` (`:51-53`). Rotas em `CompleteAppointment/Routes/api.php:8-12`.

**Finance**
- `revenue_entries`, `fixed_expenses`, `one_off_expenses` (`description` 40, `amount_in_cents`, `date`, softDeletes): `2026_10_21_100000_create_finance_tables.php:14-53`; `tab_id` em `2026_12_07_100100_add_tab_id_to_finance_ledgers.php:13-20`.
- `commission_entries` e `commission_closings` (`reopened_at`): `2026_11_21_100000_create_commission_tables.php:44-73`. Fechar/reabrir período: `Finance/Actions/CloseCommissionPeriod.php:17-49`, `ReopenCommissionPeriod.php:17-37`.
- `CreateOneOffExpense.php:17-29`. Autorização por Action: `Finance/Support/AssertOwner.php:10-21`. Rotas `Finance/Routes/api.php:10-42`.
- `PeriodClosedException` 409 `COMMISSION_PERIOD_CLOSED`.

**Permissões** — `staff_permissions`: `see_prices`, `see_unit_agenda`, `commission_view`, `manage_own_blocks` (`Team/Models/StaffPermission.php:13-30`; `StaffPermissionsData.php:17-27`; escrita `Orchestrator/StaffInvite/Actions/UpdateTeamStaffPermissions.php:28-30`). Dinheiro ocultado do barbeiro por `app/Http/Middleware/RedactMoneyForStaff.php:34-75`. Usuário → staff: `Team/Actions/FindStaffByUser.php:16`. Não há middleware de papel nas rotas.

**Padrões** — `BelongsToTenant`; `TenantClock` (`Tenant/Context/TenantClock.php:10-33`) para "hoje"; `backend/routes/api.php:8-41` com `require`; erros em `bootstrap/app.php:29-137`; sucesso devolve o DTO direto.

**Arquitetura** — `tests/Feature/ArchitectureTest.php:20-53`: domínio só importa a si mesmo, `Tenant` e `Shared`; cruzamento só no `Orchestrator`. `QueryBudgetTest.php:491-510`: `CloseTab` com teto de 15 consultas, **já no limite**.

**LGPD** — exportação `ExportBarbershopData.php:64-90` (ainda sem comandas); exclusão da barbearia por `tenant_id` em cascata (`DeleteBarbershopAccount.php:63-70`); cliente `DeleteClientAccount.php:49-51`; prune em `routes/console.php:90-92`.

**Caixa, sangria, vale, adiantamento:** nada no backend.

## Frontend (`frontend/src`)
- Finance: `ExpensesView.vue`, `HistoryView.vue`, `CommissionView.vue`; rotas em `router.ts:58-75,118-123` (`requiresOwner`; guard `auth.guard.ts:35-48`); stores `expenses.store.ts:25` (sem `clear`), `commission.store.ts:17`; HTTP `expenses.api.ts:43-83`, `history.api.ts:26-29`.
- Dinheiro: `utils/currency.ts:4-19` (`formatBRL`, `parseMoneyInput`, `formatMoneyInput`), sem máscara, `inputmode` decimal (`Expenses/ExpenseForm.vue:33,66`). Data: `utils/date.ts`.
- Menu: `Dashboard/PanelNav.vue:31-43`, folha "Mais" em `Dashboard/usePanelAccess.ts:21-39`, ícone em `PanelMoreSheet.vue:16`. Decisão 0014 em execução com o dono: a rotina não mexe no desenho do menu.
- Design system (`components/ui`): `BaseSheet`, `BaseButton`, `BaseCard`, `TextField`, `SelectField`, `ChoiceChips`, `MetricCard`, `UndoToast`, `BaseTabs`. Aviso, vazio, carregando e confirmação são padrões inline (`ExpensesView.vue:122,173`; `ProductsPanelView.vue:162,219`; `Client/ClientAppointmentCard.vue:126-145`).
- i18n: `i18n/pt-BR.ts` (`errors.api` em `:1085`); códigos em `composables/useApiErrors.ts:5-79` e `types/apiErrorCode.ts`.
- Unidade: `organization.store.ts:100-124`; descarte de resposta atrasada em `settings.store.ts:26-104` e `HistoryView.vue:50-77`; testes `utils/testFetch.ts:81`, `utils/testRender.ts:13`.
- Comanda e caixa: nada no front.
