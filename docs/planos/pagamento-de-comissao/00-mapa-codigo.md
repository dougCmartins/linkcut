# Pagamento de comissão (módulo 9) — mapa do código existente

Levantado pelo `linkcut-explorador` em 2026-12-31 (rotina 18:45), **somente leitura**. Colagem sem opinião: cada
afirmação tem `arquivo:linha`. Caminhos relativos à raiz do repositório.

> Não lido nesta varredura (em edição pela 0015 T12 no mesmo disparo): `frontend/src/Domain/Cashier/`,
> `frontend/src/Domain/Sales/TabView.vue` e `frontend/src/i18n/pt-BR.ts`.

## 1. Comissão hoje — **tem**
- Gravação ao fechar a comanda: `backend/src/Domain/Orchestrator/Tab/Actions/CloseTab.php:77` → `RecordTabLedger.php:48`
  (com agendamento) e `:65` (balcão) → `backend/src/Domain/Finance/Actions/RecordCommissionEntry.php:32`
  (`updateOrCreate`, chave `tab_id` em `:67-74`).
- Tabela: `backend/database/migrations/2026_11_21_100000_create_commission_tables.php:57-73` — `commission_entries`
  (`staff_id`, `date`, `base_in_cents`, `percent`, `adjustments_json`, `amount_in_cents`, `closing_id`).
- Percentual: `commission_rules` na mesma migration `:13-24` (`service_id`, `staff_id` nullable, `percent` em décimos);
  `ResolveCommissionPercent.php:15-37` (a exceção do profissional vence a regra geral).
- Descontos: `commission_adjustments` `:26-42` + `Finance/Support/CommissionCalculator.php:34-76`.
- Relatório `GET finance/commission/report`: `Orchestrator/CommissionReport/Routes/api.php:9` →
  `Controllers/CommissionReportController.php:17` → `Actions/PresentCommissionReport.php:31-86` →
  `Finance/Actions/ListCommissionReport.php:18-35`.
- Resposta: `CommissionReportData` (`from`, `to`, `total_amount_in_cents`, `entries`) em
  `Finance/Data/CommissionReportData.php:14-19`; cada entrada tem `id`, `booking_request_id`, `staff_id`, `date`,
  `base_in_cents`, `percent`, `adjustments`, `amount_in_cents`, `closing_id`, `tab_id`
  (`Finance/Data/CommissionEntryData.php:14-25`). Barbeiro com visão "final" recebe `adjustments` vazio
  (`PresentCommissionReport.php:69-84`).

## 2. Pagar a comissão — **falta**
- Não há status, data de pagamento nem recibo. Busca em `backend/src` (fora de `Tests`) por `paid|payout|settle|pagamento`
  só achou pagamento de cliente (`Sales/Actions/ListCashPaymentsBySession.php:44`).
- **Existe fechamento de período**, que não é pagamento: migration `commission_closings` `:44-55`;
  `Finance/Actions/CloseCommissionPeriod.php:17-49` (`AssertOwner`, grava `closing_id` nas entradas);
  `ReopenCommissionPeriod`; rotas `Finance/Routes/api.php:39-41`.

## 3. Vale (adiantamento) — **tem o vale, falta a ligação com a comissão**
- `backend/database/migrations/2026_12_26_100000_create_cashier_tables.php:46-60` — `cash_movements`
  (`kind`, `amount_in_cents`, `staff_id` nullable, `cash_session_id`, `occurred_on`, `created_by`).
- `CashMovementKind.php:12` (`Advance`); `Orchestrator/Cashier/Actions/AddCashMovement.php:50` (só o vale grava
  `staff_id`) e `:61-68` (exige barbeiro ativo); `Cashier/Support/CashSessionTotals.php:19,26` (o vale abate o previsto).
- **Nenhuma referência a vale ou a `Cashier` em `backend/src/Domain/Finance` nem em `Team`**: hoje o vale não desconta
  comissão nenhuma.

## 4. Salário / remuneração fixa — **falta**
- `staff` tem só `name`, `avatar`, `active`, `phone`, `birthday`, `removed_at`
  (`2026_11_20_130000:14-21`, `2026_12_12_100000:20`, `2026_12_13_100000:15-16`).

## 5. Caixinha / gorjeta — **parcial**
- `tabs.tip_in_cents` (`2026_12_07_100000_create_sales_tables.php:26`; `Sales/Models/Tab.php:29`);
  `TabItemKind.php:11` (`Tip`); `Sales/Support/TabTotals.php:24-28`; `SealTab.php:96`.
- **Não é atribuída a profissional:** a base da comissão só soma as linhas de serviço (`RecordTabLedger.php:76`) e não há
  referência a `tip` em `Finance`.

## 6. Resultado do mês — comissão **não entra**
- `Finance/Actions/ShowMonthToDate.php:28-47`: receita = soma de `RevenueEntry.price_in_cents`; "costs" =
  `RevenueEntry.cost_in_cents`; fixas com `due_day` ≤ hoje (`:33-35`); avulsas (`:36`). O arquivo não referencia
  `CommissionEntry`.

## 7. Profissional e unidade
- `staff.tenant_id` é a unidade (`2026_11_20_130000_create_team_staff_tables.php:16`); a marca/organização vem de
  `staff_moves.organization_id` (`2026_11_26_100000_create_staff_moves_table.php:19`).
- Queries: `Team/Actions/ListStaff.php:15-25` (com permissões, filtro opcional por `user_id`);
  `ListStaffPeople.php:26,32` (`withoutTenantScope`); `ListActiveStaffMoves.php:16-18`.
- Filtro de "ativos" na tela: **não verificado**.

## 8. Telas de dinheiro do painel (`frontend/src/router.ts`)
| Rota | View | Só do dono? |
|---|---|---|
| `/painel/historico` | `HistoryView.vue` (`:59-62`) | não |
| `/painel/marca` | `BrandReportView.vue` (`:64-69`) | não |
| `/painel/despesas` | `ExpensesView.vue` (`:70-75`) | `requiresOwner` (0008) |
| `/painel/comissao` | `Finance/Commission/CommissionView.vue` (`:149-154`) | **sem `requiresOwner`**; a view checa `isOwner` em `CommissionView.vue:24` e a visão do barbeiro em `:27` |
| `/painel/caixa`, `/painel/caixa/historico`, `/painel/caixa/historico/:id` | Cashier (`:76-93`) | `requiresOwner`, mas **não citadas na 0008** |
| `/painel/comandas` | (`:94-99`) | `requiresOwner` |

## 9. Permissões — sem matriz declarativa
- Dono = `UserRole.php:10` (`Owner`), checado por `Finance/Support/AssertOwner.php:13-19`.
- Permissões de equipe são colunas de `staff_permissions` (`2026_11_20_130000:27-33`: `see_prices`,
  `see_own_commission`, `see_unit_agenda`; `2026_11_30_100000_add_commission_view:19` → `commission_view`, default
  `'none'`); leitura em `Team/Data/StaffPermissionsData.php:17-35`; checagem em `PresentCommissionReport.php:39-55`.
- **Nenhuma permissão para pagar comissão, ver vale ou ver caixa.**

## 10. Orçamento de consultas
- `backend/tests/Feature/QueryBudgetTest.php` (classe `:56`). Tetos existentes: fechar comanda de 20 itens `:504`
  (≤ 15 em `:522`), comanda de atendimento remanejado `:525` (≤ 15 em `:545`), fechar com caixa aberto `:549`
  (≤ 15 em `:576`), relatório da marca `:487` (igualdade em `:501`), histórico `:634` (igualdade em `:658`), caixa
  `:661-745` (igualdade).
- **Falta teto** para `finance/commission/report` e `finance/month-to-date` (busca sem resultado).
