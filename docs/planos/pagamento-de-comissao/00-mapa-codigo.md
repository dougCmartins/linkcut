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

---

# Reconferência de 2027-01-02 (rotina 13:46)

Dois `linkcut-explorador` em paralelo, somente leitura. Colagem das respostas, sem opinião. O mapa acima foi levantado em
2026-12-31, **antes** das tarefas 0012 T11c/T12/T14 e 0015 T10 a T13; o que segue corrige e completa.

## A. Correções ao mapa acima (backend)
- `RecordTabLedger.php`: `:48` → **`:50`** (com agendamento) e `:65` → **`:67`** (balcão); a montagem da base é **`:86`**, não `:76`.
- Gorjeta: "`SealTab.php:96`" está **errado**; o ponto é **`SealTab.php:188`**.
- `ReopenCommissionPeriod.php`: `:17-38`, dono em `:19`, zera `closing_id` em `:23`.
- `PresentCommissionReport.php`: `adjustments` vazio em **`:69-85`** (não `:84`).
- `staff` tem também `user_id` e `tenant_id` (`2026_11_20_130000:14-21`) e `avatar_image_id` (`2026_12_08_100000:15`).
- `QueryBudgetTest`: linhas deslocadas — fechar comanda de 20 itens tem teto em **`:524`** (não `:522`); outros tetos de comanda/comissão em `:547`, `:613`, `:644` (todos ≤ 15); marca `:489-500`; histórico `:736-756`.
- `AddCashMovement`: exige barbeiro ativo em **`:61-69`**.
- **Faltavam no mapa:** `Finance/Actions/CalculateCommission.php`, `Finance/Actions/AssertAppointmentNotInClosedPeriod.php`, `Finance/Actions/ListCommissionClosings.php:16`, a rota `POST finance/commission/report` e `finance/commission/previous-units` (`Orchestrator/CommissionReport/Routes/api.php:8-15`).
- **Continuam válidas:** `CloseTab.php:77`; `RecordCommissionEntry.php:32` e a chave `tab_id` em `:67-74`; `CommissionCalculator.php:34-76`; `ResolveCommissionPercent.php:15-37`; `CloseCommissionPeriod.php:17-49`; `ListCommissionReport.php:18-35`; `CommissionEntryData.php:14-25`; `CommissionReportData.php:14-19`.

## B. Como a base da comissão é montada hoje (depois da 0012) — **tem**
- Base = soma de `charged_in_cents − tab_discount_share_in_cents` **só das linhas de serviço** (`RecordTabLedger.php:86`).
- Cortesia: `ChangeTabItem.php:74-75` (`charged` = 0); a linha em cortesia sai das `service_lines` quando há outra cobrada (`RecordTabLedger.php:109-114`).
- Valor editável: `ChangeTabItem.php:58-63`. Desconto de item: `ChangeTabItem.php:66-71`.
- Rateio do desconto da comanda: `Sales/Support/TabTotals.php:51-75`, chamado em `SealTab.php:44` e gravado em `SealTab.php:126-154`.
- **Gorjeta fica FORA** da base: `TabTotals.php:27-28` (fora do subtotal) e `SealTab.php:53` (só `Service` entra).
- **Produto NÃO gera comissão:** `SealTab.php:53` e `:65-66` (o produto entra só pelo nome).
- Custo do serviço como dedução: `RecordTabLedger.php:91` e `CalculateCommission.php:34`.

## C. Vale — **o vale existe; a ligação com a comissão falta**
- Gravado em `Orchestrator/Cashier/Actions/AddCashMovement.php:50` (só o `Advance` grava `staff_id`), com barbeiro ativo exigido em `:61-69`.
- `cash_movements` (`2026_12_26_100000_create_cashier_tables.php:46-61`): `staff_id` `unsignedBigInteger` **nullable e sem FK** (`:53`), `amount_in_cents` uint (`:51`), `occurred_on` date (`:55`), `cash_session_id` FK (`:49`), `created_by` (`:56`).
- **Sem ligação com `Finance`:** busca por `Cash|cash|Advance|vale|Movement` em `backend/src/Domain/{Finance,Team}` acha só um comentário (`Finance/Data/ExpenseBreakdownData.php:9`).
- Soma no caixa: `Cashier/Support/CashSessionTotals.php:19,26`.

## D. Período de comissão ≠ pagamento
- `commission_closings` (`2026_11_21_100000:44-55`: `from`, `to`, `closed_at`, `closed_by`, `reopened_at` nullable).
- Fechar: `CloseCommissionPeriod.php:19` (`AssertOwner`), `:30-33` (grava `closing_id` nas entradas abertas do intervalo). Reabrir: `ReopenCommissionPeriod.php:19,21-24`. Listar: `ListCommissionClosings.php:16`. Rotas: `Finance/Routes/api.php:39-41`.
- `closing_id` = o período fechado que contém a entrada; **não é pagamento**.
- O período fechado **já bloqueia reabrir**: `Finance/Actions/AssertAppointmentNotInClosedPeriod.php:23-36`, usado em `Tab/Actions/ReopenTab.php:39` e `CompleteAppointment/Actions/ReopenAppointment.php:35`.

## E. Colunas reais
- `commission_entries` (`2026_11_21_100000:57-73` + `2026_12_07_100100:19-21`): `tab_id` nullable, `booking_request_id` **nullable**, `base_in_cents`/`percent`/`amount_in_cents` uint, `adjustments_json` json, `closing_id` FK nullable.
- `commission_rules` (`:13-24`): `service_id`, `staff_id` nullable, `percent` uint, `starts_on`.
- `commission_adjustments` (`:26-42`): `staff_id` nullable, `name(60)`, `stage(10)`, `kind(10)`, `applies_to(20)`, `value` uint, `active` bool, `starts_on`, `system_key(40)` nullable.
- `staff_permissions.commission_view` string(8) default `'none'` (`2026_11_30_100000:19`).

## F. Testes que hoje guardam a comissão
- `Finance/Tests/Feature/CommissionClosingTest.php:26` (fechar/reabrir); `CommissionRulesTest.php:31` (a exceção do profissional vence); `TabLedgerTest.php:60,184,230` (idempotência, período fechado, comissão sem agendamento).
- `Finance/Tests/Unit/CommissionCalculatorTest.php:24-158`; `MonthToDateTest.php:17-81`.
- `Orchestrator/CommissionReport/Tests/Feature/CommissionReportTest.php:30-118` e `CommissionViewTest.php:69-101`.
- `Orchestrator/Tab/Tests/Feature/TabCommissionRulesTest.php:31-158` (cortesia, desconto, gorjeta); `CompleteAppointment/.../CommissionOnCompleteTest.php:25-83`; `Tab/.../CloseTabConcurrencyTest.php:50-168`; `tests/Feature/LedgerConsumersParityTest.php:104`.
- **Sem teto de consultas** para `finance/commission/report` e `finance/month-to-date` (busca sem resultado no `QueryBudgetTest`).

## G. Padrão a seguir numa Action nova de `Finance`
- `final class`, `handle(<Data>)`, `AssertOwner::handle()` na primeira linha: `CloseCommissionPeriod.php:15-19`; Data em `Finance/Data/CloseCommissionPeriodData.php:15`.
- Dono: `Finance/Support/AssertOwner.php:13-19` (usado em ~20 Actions, ex. `CreateCommissionRule.php:18`).
- Leitura com recorte do barbeiro: `Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:39-55`.
- Rotas: `Finance/Routes/api.php:10-41`; `Orchestrator/CommissionReport/Routes/api.php:8-15` (tem `previous-units` e um `POST report` com throttle).

## H. Frontend (a parte que ficou por ler em 31/12)
### Comissão (`frontend/src/Domain/Finance/Commission/`)
- Abas: `CommissionView.vue:24-41` (dono vê Regras/Ajustes/Relatório; barbeiro só Relatório), `:27` (`canSeeReport` por `seeOwnCommission`).
- Relatório: `CommissionReportPanel.vue:89-92` (De/Até, filtro de barbeiro só para a dona), `:104` (total), `:107-129` (data, base, %, ajustes, valor e o selo "Fechado" em `:128`); o barbeiro vê só o próprio (`:14`), a dona vê o nome (`:117`).
- **"Pago" e recibo: faltam** (busca vazia em `Commission/`). Só existe "Fechado/Reaberto" por período (`CommissionReportPanel.vue:136-161`), e o texto da tela hoje diz que **"o pagamento é feito por fora"** (`pt-BR.ts:1633`).
- **Vale na tela de comissão: falta** (busca vazia).
- Dados: `commission.store.ts:63-65` → `commission.api.ts:218-223` (`GET /finance/commission/report`); CSV por e-mail em `:226-231`; fechamentos em `:203-216`; "Filial anterior" em `PreviousUnitsCommission.vue:21-23` (só barbeiro, `CommissionView.vue:85`).
### Caixa (`frontend/src/Domain/Cashier/`)
- Vale: `CashMovementSheet.vue:42` (tipos por i18n, `pt-BR.ts:501-505`, Vale em `:505`), `:157-169` (seletor de barbeiro só no Vale), `:47-50` (lista só ativos), `:65` (validação).
- Totais: `CashierView.vue:57-60` (saídas = sangria + despesa + vale), `:233-237` (MetricCards); `CashSessionView.vue:47-50`; `CashierHistoryView.vue:202-208`.
- "Fora do caixa": `CashierView.vue:258-265`; dinheiro da comanda na sessão: `CashSessionView.vue:203`.
- Arquivos: `CashierView` (operação), `CashSessionView` (detalhe), `CashierHistoryView`, `CashMovementSheet`, `CashMovementRow`, `CashierCloseForm`, `cashier.store/api/model`, `useDifferenceText`.
### Comanda (`frontend/src/Domain/Sales/TabView.vue`)
- Gorjeta: `:60-75` (`addTip`), `:224-233` (form "Adicionar gorjeta", `:232`) — visível por `isOpen`, **não só da dona**.
- Cortesia/desconto/valor do item: `TabItemEditor.vue:11,16,64-74` (dona); rótulos em `TabItemRow.vue:21-23`; ligação em `TabView.vue:212-221`, `isEditable` em `:78-79` (dona + comanda aberta).
- Desconto da comanda: `TabView.vue:236-244`. Quebra receita/desconto/gorjeta: `TabView.vue:46-56`.
### i18n (`frontend/src/i18n/pt-BR.ts`)
- `commission`: `1626-1725` (report `1696-1713`, closings `1714-1725`, previousUnits `1627-1631`).
- `cashier`: `428-467` (summary `442-447`, unassigned `453-458`, kind `501-505`, totais do histórico `523`).
- `sales.tab`: `561-597` (courtesy `579`, discounted `580`, itemValue `583`, discount `586-590`, tipAmount/addTip `593-594`).
### Design system (`frontend/src/components/ui/`)
- Já usados: `BaseCard` (`TabView.vue:208`), `BaseSheet` (`CashMovementSheet.vue:5,139`), `BaseTabs` (`CommissionView.vue:68`), `MetricCard` (`CashierView.vue:234`), `BaseButton` (variantes `danger`/`secondary`), `SelectField`, `TextField`, `ChoiceChips`, `InfoTooltip`.
- **Faltam componentes de tabela e de selo/badge**; lista é `ul` com `divide-y` (`CashSessionView.vue:191`); confirmação é padrão inline `isConfirming` (`CashMovementRow.vue:23,51-61`; `CashierCloseForm.vue:145-148`), **sem componente compartilhado**.
### Rotas (`frontend/src/router.ts`)
- `requiresOwner`: despesas `:71-74`, caixa `:77-80`, caixa/historico `:83-86`, historico/:id `:89-92`, comandas `:95-98`.
- **Sem** `requiresOwner`: `comandas/:id` `:102-105`, comissão `:150-153`, configurações `:108-111`.

## I. Não verificado nesta reconferência
- `CommissionAdjustmentsPanel`, `CommissionRulesPanel`, `CommissionSimulator`, `useDifferenceText`, `tab.model`, `TabPaymentForm` (não lidos).
- Se a API restringe gorjeta e desconto por papel (só o front foi lido nessa parte).
- Migrations de `tab_items` (lido só `Sales/Models/TabItem.php:20-43`); `StoreTabItem` (criação do item `Tip`) e as condições exatas de `ChangeTabItem:64-70`.
- As seções 7 e 8 do mapa acima (Team, rotas do painel) não foram reconferidas pelo explorador de backend.
- Nada foi executado: nenhum teste, nenhum `ArchitectureTest`.
