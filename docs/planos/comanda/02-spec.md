# Comanda — spec
Status: aprovada   Data: 2026-12-07

> **Errata (24/12, revisão das tarefas):** onde esta spec e `03-tarefas.md` divergem, vale `03-tarefas.md`. O código de erro real é `COMMISSION_PERIOD_CLOSED` (AC9, AC30, AC41, AC42) e repetir o "Concluir" pela rota segue devolvendo 409 (AC5, ACN1).

Base: ADR `docs/adr/0004-comanda-dominio-sales.md` (Aceito; D1 a D9 resolvidas como recomendado). Análises: `05-atam.md`, `06-cbam.md`. Mapa do código: `00-mapa-codigo.md`. Concorrência: `01-concorrencia.md`. Tarefas: `03-tarefas.md`. Decisão: `04-decisao-rascunho.md` (0012).
Vocabulário: comanda = `Tab` no código; razão = `revenue_entries` + `commission_entries` (`Finance`). Caminhos de backend relativos a `backend/src/Domain/`, de frontend a `frontend/src/`.
D10 a D12 (seção 7) foram aceitos pelo dono em 2026-12-07 com o padrão A. A spec está `aprovada` por inteiro.

## 1. Problema e público
Hoje o "Concluir" grava receita e comissão direto do agendamento, uma linha de cada por `booking_request_id` (`Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:39-85`). Não existe comanda: nem produto, desconto, cortesia, gorjeta nem forma de pagamento, e não há venda sem agendamento. Cinco módulos futuros dependem disso (caixa 8, pagamento de comissão 9, estoque 10, pacotes 16, clube 17).
Público: a dona e o barbeiro individual (`owner`); o barbeiro da equipe (`barber`) só nas próprias comandas. Condição de ouro: o barbeiro individual continua concluindo em um toque, e faturamento, ticket médio e comissão já gravados não mudam.

## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| Concorrente de referência do catálogo | Comanda aberta ao agendar ou à mão; itens de serviço e produto; cortesia, desconto, gorjeta; pagamento dividido; ao finalizar vai ao caixa e ao financeiro | Conta completa e parâmetros de comissão (F36, F84, F95) | Venda a não cadastrado não documentada (F80); regras de comissão por parâmetro, mais complexas | `docs/planos/concorrencia/00-catalogo.md:42-43,47,93-102,108,111,284-291` |
Diferencial do linkcut: a comanda nasce do "Concluir" sem passo novo para o barbeiro individual; cliente opcional na venda de balcão; regras de valor fixas e simples no MVP (gorjeta fora da receita, cortesia sem comissão), com o preço de catálogo guardado para virarem parâmetro depois.

## 3. Escopo
MVP = fases F1 + F2 (ADR; 6,5 dias na estimativa do CBAM, 8,5 dias somando as tarefas de `03-tarefas.md`). F3 vem depois, em tarefas já descritas.

MVP:
1. **F1 Fundação e paridade (sem tela nova).** Domínio `Sales` (comanda, itens de serviço), migrations aditivas, `Orchestrator/Tab` (abrir, fechar, reabrir), `CompleteAppointment` e `ReopenAppointment` passam por ela com a mesma assinatura e o mesmo retorno, trava de período por comanda na reabertura, anonimização LGPD, bloqueio concorrente.
2. **F2 Venda avulsa e produtos.** Item de produto (preço do `Catalog` congelado no item), comanda sem agendamento, cliente opcional, pagamentos registrados e divididos, lista e tela da comanda no painel, ponto de entrada pela agenda.

Fora do MVP (F3, tarefas T11 a T15, depois da F2):
3. Cortesia (D2), desconto do item e da comanda (D3), valor do item editável, gorjeta (D1), rateio exato em centavos do desconto, bloqueio de fechar comanda com período de comissão fechado (D8), tela de reabertura com aviso.

Fora do MVP (sem tarefa nesta spec):
- Consumo do profissional (F81, D9): só a coluna `customer_type` (padrão `client`) fica reservada.
- Caixa (módulo 8): `cash_session_id`, conferência soma dos pagamentos = total.
- Comissão paga, regra de comissão de produto e de gorjeta (módulo 9).
- Estoque, "Para uso" (módulo 10); pacotes (16); clube (17); cobrança online e `PaymentGateway` (24, sem interface agora, `.cursor/rules/08-pitfalls.md:13`).
- Backfill de itens do histórico; Nº card; encaixe criado pela comanda (F64); desconto por tipo de pagamento (F95); taxa e prazo da bandeira (F98, módulo 11).

## 4. Critérios de aceite
Cada AC aponta o teste previsto (arquivo › método). Caminhos de teste relativos a `backend/src/Domain/` (B), `backend/tests/` (BT) ou `frontend/src/` (F). `Tab` = `B/Orchestrator/Tab/Tests/Feature`.

### F1 — Fundação e paridade
- **AC1** Dado agendamento de hoje com 1 serviço e preço congelado igual ao do catálogo, quando a dona ou o barbeiro dono toca "Concluir", então a linha de receita (`date`, `time`, `client_name`, `service_name`, `price_in_cents`, `cost_in_cents`) e a de comissão (`base_in_cents`, `percent`, `adjustments_json`, `amount_in_cents`) são idênticas às gravadas pelo caminho antigo. Teste: `Tab/CompleteParityTest.php` › `test_completion_matches_the_legacy_ledger` (provedor `fixtures`, ≥ 20 casos).
- **AC2** Dado agendamento com vários serviços e preço congelado diferente da soma do catálogo, quando conclui, então a soma de `charged_in_cents` dos itens é exatamente o preço congelado e receita e comissão são idênticas ao caminho antigo. Teste: `CompleteParityTest` › `test_frozen_price_is_split_across_items_with_exact_sum`.
- **AC3** Dado agendamento com preço 0 (e com ajuste de comissão ativo), quando conclui, então receita 0 e comissão como no caminho antigo. Teste: `CompleteParityTest` › `test_zero_price_and_adjusted_commission_match_legacy`.
- **AC4** Quando conclui, então existe 1 comanda `closed` ligada ao agendamento, com 1 item `service` por serviço, e a linha de receita e a de comissão levam `tab_id` e mantêm `booking_request_id`. Teste: `Tab/CompleteThroughTabTest.php` › `test_completion_creates_a_closed_tab_linked_to_ledger_rows`.
- **AC5** Dada comanda já fechada, quando "Concluir" é repetido, então devolve o mesmo resultado e continua 1 linha de receita e 1 de comissão. Teste: `CompleteThroughTabTest` › `test_completing_twice_keeps_one_row_each`.
- **AC6** Quando a mesma comanda é fechada 10 vezes seguidas, então 1 linha de receita e 1 de comissão (idempotência); o fechamento lê a comanda com `lockForUpdate` (conferido por teste que inspeciona a consulta e na revisão G10). Teste: `Tab/CloseTabConcurrencyTest.php` › `test_ten_closings_write_one_row_each`, `::test_close_reads_the_tab_with_a_lock`.
- **AC7** Mantido do comportamento atual: barbeiro da equipe conclui só o próprio atendimento (outro: 403 `BOOKING_FORBIDDEN`) e só o de hoje. Testes: os existentes de `CompleteAppointmentTest` passam sem mudar asserts.
- **AC8** Quando a dona reabre um atendimento concluído por comanda, então a comanda volta a `open` com itens e pagamentos, a receita e a comissão dela somem e o agendamento reabre; barbeiro da equipe recebe 403 `OWNER_REQUIRED`. Teste: `Tab/ReopenThroughTabTest.php` › `test_owner_reopens_and_ledger_rows_go_away`, `::test_team_barber_cannot_reopen`.
- **AC9** Dado período de comissão fechado que cobre a data (ou entrada com `closing_id` ativo), quando a dona reabre, então 409 `PERIOD_CLOSED` e nenhuma linha muda. Teste: `ReopenThroughTabTest` › `test_closed_period_refuses_reopen_and_changes_nothing`.
- **AC10** Dado atendimento concluído antes da migration (sem comanda), quando a dona reabre, então segue o caminho antigo (apaga por `booking_request_id`). Teste: `ReopenThroughTabTest` › `test_legacy_completed_appointment_without_tab_reopens`.
- **AC11** Migration: linhas existentes de `revenue_entries` e `commission_entries` sobrevivem com `tab_id` NULL; `commission_entries.booking_request_id` aceita NULL; a única `(tenant_id, booking_request_id)` segue valendo. Teste: `B/Sales/Tests/Feature/MigrationTest.php` › `test_existing_rows_survive_with_null_tab_id`, `::test_commission_accepts_null_booking_and_keeps_unique_booking_key`.
- **AC12** Dado ledger com linhas antigas (`tab_id` NULL) e linhas de comanda, então histórico, mês até hoje, exportação CSV, relatório da marca, relatório e fechamento de comissão devolvem os mesmos números do caminho antigo. Teste: `BT/Feature/LedgerConsumersParityTest.php` › `test_history_month_csv_and_brand_report_do_not_change`, `::test_commission_report_and_closing_do_not_change`. Os testes existentes (`Finance/Tests/Feature/*`, `CompleteAppointmentTest`, `CommissionOnCompleteTest`, `CatalogTest`, `ClientAccountTest`) passam sem mudar asserts.
- **AC13** Isolamento: usuário do tenant A não lê nem altera comanda, item nem pagamento do tenant B (404 `TAB_NOT_FOUND`); a única `(tenant_id, tab_id)` não colide entre tenants; os modelos de `Sales` são escopados por tenant. Teste: `B/Sales/Tests/Feature/TabModelTenantTest.php` › `test_models_are_scoped_by_tenant`; `B/Sales/Tests/Feature/TabIsolationTest.php` › `test_other_tenant_tab_item_and_payment_are_not_found`; por API (F2): `Tab/TabApiIsolationTest.php` › `test_other_tenant_tab_is_not_found_on_every_endpoint`.
- **AC14** LGPD: exclusão de conta de cliente deixa 0 ocorrências do nome em `tabs` (as ligadas aos agendamentos dele) e em `revenue_entries`; valores ficam. Teste: `B/Orchestrator/ClientAccount/Tests/Feature/ClientAccountTest.php` › `test_account_deletion_anonymizes_tabs_and_revenue_names` (caso novo).
- **AC15** `ArchitectureTest` verde: `Sales` importa só `Sales`, `Tenant`, `Shared`; só o `Orchestrator` cruza. Teste: `BT/Feature/ArchitectureTest.php` (existente, sem alterar).
- **AC16** Desempenho: fechar comanda de 20 itens ≤ 15 consultas; o histórico mantém o mesmo número de consultas de hoje. Teste: `BT/Feature/QueryBudgetTest.php` › `test_closing_a_twenty_item_tab_stays_within_budget`, `::test_history_query_count_is_unchanged`.
- **AC17** O rateio em centavos inteiros soma exatamente o total e é determinístico (resto aos maiores pesos, empate pela ordem). Teste: `B/Sales/Tests/Unit/AllocateCentsTest.php` › `test_split_sums_exactly`, `::test_zero_weights_split_equally`, `::test_ties_follow_item_order`.

ACs complementares da F1 (o ADR não os numera; sustentam T2 e T3):
- **AC43** Dado `RecordServiceRevenue` chamado duas vezes com o mesmo `tab_id`, então 1 linha; chamado só com `booking_request_id` (legado), então se comporta como antes. Teste: `B/Finance/Tests/Feature/TabLedgerTest.php` › `test_revenue_by_tab_id_is_idempotent`, `::test_legacy_booking_key_still_works`.
- **AC44** `RemoveServiceRevenue` e `RemoveCommissionEntry` por `tab_id` removem só as linhas daquela comanda; por `booking_request_id` seguem como antes. Teste: `TabLedgerTest` › `test_remove_by_tab_id_only_touches_that_tab`.
- **AC45** `AssertAppointmentNotInClosedPeriod` com `tab_id` acha a entrada de comissão da comanda e lança `PeriodClosedException` se o `closing_id` estiver ativo. Teste: `TabLedgerTest` › `test_closed_period_by_tab_id_is_refused`.
- **AC46** Comissão com `booking_request_id` NULL e `tab_id` preenchido entra na lista de abertas, no relatório e no fechamento de período com os mesmos números de uma de agendamento. Teste: `TabLedgerTest` › `test_tab_commission_without_booking_enters_report_and_closing`.
- **AC47** Comanda selada grava `subtotal`, `discount`, `tip`, `total`, `status=closed`, `closed_at`, `closed_by`; desselada volta a `open`; comanda `closed` recusa mudança de item e pagamento (`TAB_CLOSED`). Teste: `B/Sales/Tests/Feature/TabLifecycleTest.php` › `test_seal_records_totals_and_closes`, `::test_unseal_reopens`, `::test_sealed_tab_refuses_item_changes`.

### F2 — Venda avulsa e produtos
- **AC18** Quando a dona abre venda avulsa sem informar cliente, então a comanda `open` nasce com `client_name` vazio e, ao fechar, a receita usa "Avulso" (D7). Teste: `Tab/WalkInTabTest.php` › `test_walk_in_without_client_uses_a_generic_name`.
- **AC19** Quando adiciona 2 produtos, então cada item guarda nome, preço unitário e quantidade do `Catalog` no momento (mudar o preço do produto depois não altera o item). Teste: `WalkInTabTest` › `test_product_item_freezes_name_and_price`.
- **AC20** Produto inativo ou de outro tenant: 404 `PRODUCT_NOT_FOUND` e nada gravado. Teste: `WalkInTabTest` › `test_inactive_or_foreign_product_is_refused`.
- **AC21** Quando fecha a venda só de produtos, então 1 linha de receita com `booking_request_id` NULL, `tab_id`, `price_in_cents` = soma dos itens, `cost_in_cents` 0, e 0 linhas de comissão; a venda aparece no histórico e no mês até hoje. Teste: `WalkInTabTest` › `test_closing_products_writes_revenue_without_commission`, `::test_walk_in_sale_shows_in_history_and_month_to_date`.
- **AC22** Dada venda avulsa com serviço e profissional, quando fecha, então a comissão é calculada só sobre o item de serviço; produto não entra na base. Teste: `WalkInTabTest` › `test_commission_uses_only_service_items`.
- **AC23** Dada comanda de agendamento aberta pela agenda com 1 produto somado, quando conclui, então a mesma comanda é usada e a receita é serviço + produto, a comissão só serviço. Teste: `CompleteThroughTabTest` › `test_completion_reuses_the_open_tab_with_products`.
- **AC24** Pagamento: `method` ∈ `cash`, `pix`, `card`; `card` exige `card_kind` (`credit`|`debit`) e `card_brand` da lista fixa (`visa`, `mastercard`, `elo`, `amex`, `hipercard`, `other`, D6); os outros métodos recusam bandeira e tipo; valor > 0; senão 422. Teste: `Tab/TabPaymentTest.php` › `test_card_requires_kind_and_brand`, `::test_other_methods_refuse_brand`, `::test_amount_must_be_positive`.
- **AC25** Pagamento dividido: 2 linhas somam e a comanda mostra o restante; fechar sem nenhum pagamento é permitido (D5). Teste: `TabPaymentTest` › `test_split_payment_and_close_without_payment`.
- **AC26** Item e pagamento só mudam com a comanda `open`; fechada: 409 `TAB_CLOSED` (D12, padrão A). Teste: `TabPaymentTest` › `test_closed_tab_refuses_changes`.
- **AC27** Fechar comanda sem itens: 422 `TAB_EMPTY`. Teste: `WalkInTabTest` › `test_empty_tab_cannot_close`.
- **AC28** Permissões: dona age em qualquer comanda da unidade; barbeiro da equipe só nas comandas ligadas a agendamento próprio (comanda de outro: 404 `TAB_NOT_FOUND`); venda avulsa só pela dona (D10, padrão provisório). Teste: `Tab/TabPermissionTest.php` › `test_team_barber_sees_only_own_booking_tabs`, `::test_walk_in_is_owner_only`.
- **AC29** `GET sales/tabs?status=open` devolve as abertas da unidade com o mesmo número de consultas com 1 ou 30 comandas. Teste: `BT/Feature/QueryBudgetTest.php` › `test_open_tabs_list_takes_the_same_queries_whatever_the_count`.
- **AC30** Dona reabre venda avulsa fechada: receita some, comanda volta a `open`; período fechado: 409 `PERIOD_CLOSED`. Teste: `ReopenThroughTabTest` › `test_walk_in_tab_reopens`, `::test_walk_in_in_closed_period_is_refused`.
- **AC31** (frontend) Lista de comandas: abas "Abertas" e "Fechadas hoje", estados carregando, vazio, erro, e ação "Nova venda". Teste: `F/Domain/Sales/__tests__/TabListView.test.ts` › `shows loading, empty, error and the list`.
- **AC32** (frontend) Tela da comanda: adicionar produto do catálogo, remover item, registrar pagamento (dinheiro, Pix, cartão com bandeira e tipo), ver total e restante, fechar; erros da API traduzidos. Teste: `TabView.test.ts` › `adds a product and shows the total`, `records a split payment and shows what is left`, `card asks for brand and kind`, `shows the translated API error`.
- **AC33** (frontend) O "Concluir" da agenda segue em um toque: `DashboardView` não ganha passo nem tela; o novo botão "Comanda" é opcional e não é o caminho de concluir. Teste: `F/Dashboard/__tests__/DashboardView.test.ts` (existente, sem alterar asserts) + `F/Domain/Sales/__tests__/AgendaTabEntry.test.ts` › `opens the tab of today's appointment`.
- **AC34** (frontend) Todo texto novo vem de `i18n/pt-BR.ts`; telas sem rolagem horizontal em 375 px. Gate: G6 (grep) e G8 (smoke 375 px e desktop).

### F3 — Conta completa (fora do MVP)
- **AC35** Cortesia: item `is_courtesy` vale 0 cobrado; a comissão é calculada sobre o cobrado (D2); só a dona marca; o preço de catálogo (`list_price_in_cents`) permanece. Teste: `B/Sales/Tests/Feature/TabItemPricingTest.php` › `test_courtesy_zeroes_charge_and_keeps_list_price`; `Tab/TabCommissionRulesTest.php` › `test_courtesy_item_adds_no_commission_base`.
- **AC36** Desconto do item em valor (≤ valor do item) reduz o cobrado e a base da comissão (D3). Teste: `TabItemPricingTest` › `test_item_discount_reduces_charge_and_commission_base`.
- **AC37** Valor do item editável (≥ 0); só a dona; barbeiro da equipe 403 `OWNER_REQUIRED` (D4). Teste: `TabPermissionTest` › `test_team_barber_cannot_discount_courtesy_or_edit_value`; `TabItemPricingTest` › `test_edit_value_sets_charge_and_clears_discount`.
- **AC38** Desconto da comanda em valor ou em porcentagem (inteiro 1 a 100, arredondamento meio para cima), repartido entre itens de serviço e produto com soma exata; maior que o subtotal: 422 `INVALID_DISCOUNT`. Teste: `TabItemPricingTest` › `test_tab_discount_split_sums_exactly`, `::test_percent_discount_rounds_half_up`, `::test_discount_above_subtotal_is_refused`.
- **AC39** Gorjeta: item `tip` fora da receita (D1); `total` da comanda = receita + gorjeta; sem comissão. Teste: `TabItemPricingTest` › `test_tip_stays_out_of_subtotal_and_adds_to_total`; `TabCommissionRulesTest` › `test_tip_stays_out_of_revenue_and_commission`.
- **AC40** Conta completa (serviço + produto, cortesia em um item, desconto de 10%, gorjeta, 2 pagamentos): soma dos itens = total; receita = itens cobrados sem gorjeta, menos o desconto; 0 centavo de diferença. Teste: `Tab/FullTabTest.php` › `test_full_tab_adds_up_to_the_cent`.
- **AC41** D8: fechar a comanda (inclusive pelo "Concluir") com período de comissão fechado que cobre a data: 409 `PERIOD_CLOSED`, nada gravado. Teste: `Tab/ClosedPeriodOnCloseTest.php` › `test_closing_in_a_closed_period_is_refused`, `::test_complete_appointment_in_a_closed_period_is_refused`.
- **AC42** (frontend) Item mostra cortesia, desconto e valor editável só para a dona; erro `PERIOD_CLOSED` aparece traduzido ao fechar e ao reabrir; barbeiro da equipe não vê esses controles. Teste: `TabView.test.ts` › `owner sees courtesy, discount and edit controls`, `team barber does not`, `shows the closed period error on close and on reopen`.

## 5. Backend (Laravel, padrão de base-linkcut.md)

### Domínio e pastas
- **`Domain/Sales`** (novo): `Models/` (`Tab`, `TabItem`, `TabPayment`), `Enums/` (`TabStatus`, `TabItemKind`, `PaymentMethod`, `CardBrand`, `CardKind`), `Support/` (`AllocateCents`, `TabTotals`), `Actions/`, `Data/`, `Exceptions/`, `Tests/{Unit,Feature}`. Importa só `Sales`, `Tenant`, `Shared`.
- **`Domain/Orchestrator/Tab`** (novo): `Actions/`, `Data/`, `Controllers/`, `Routes/api.php`, `Tests/Feature/`. Cruza `Schedule`, `Settings`, `Catalog`, `Team`, `Sales`, `Finance`.
- **`Finance`** continua dono do razão; só recebe `tab_id`.
- `docs/arquitetura.md` ganha a linha de `Sales` (tabela de domínios, `docs/arquitetura.md:64`).

### Actions
Sales (cada uma uma responsabilidade; entrada Data, saída Data):
- `FindTab` (id, `lock: bool`; 404 `TAB_NOT_FOUND` via `TenantScope`), `FindTabForBooking` (booking_request_id → `?TabData`).
- `CreateTab` (`CreateTabData`: date, `booking_request_id?`, `staff_id?`, `client_name?` → `TabData`).
- `StoreTabItem` (`StoreTabItemData` já resolvido: kind, ref_id, name, quantity, list_price_in_cents, charged_in_cents, cost_in_cents), `DeleteTabItem`, (F3) `ChangeTabItem` (courtesy | discount | value).
- `StoreTabPayment` / `DeleteTabPayment` (valida as regras do AC24).
- (F3) `ApplyTabDiscount`.
- `SealTab` (calcula `TabTotals`, rateia o desconto da comanda, grava totais, `status=closed`, `closed_at`, `closed_by`; devolve `TabClosingData` com o que o `Finance` precisa: receita, custo, linhas de serviço, `staff_id`, `service_name`), `UnsealTab` (volta a `open`). Assumem que o chamador já travou a comanda.
- `ShowTab`, `ListTabs` (por status e data; itens e pagamentos carregados em lote), `AnonymizeTabClients` (`BookingIdsData` → `void`, mesmo padrão de `Finance/Actions/AnonymizeRevenueClients.php:13-19`).
- `Support/AllocateCents::proportional(int $total, array $weights): array` (maior resto, empate pela ordem; pesos todos 0 repartem igual) e `Support/TabTotals` (funções puras).

Finance (acrescentar `tab_id`, sem mudar o que já existe): `RecordServiceRevenue`, `RemoveServiceRevenue`, `RecordCommissionEntry`, `RemoveCommissionEntry`, `AssertAppointmentNotInClosedPeriod` aceitam `tab_id` além de `booking_request_id` (Data com campo novo nullable; chave de busca: `tab_id` se vier, senão `booking_request_id`). `CommissionEntryData.booking_request_id` passa a `?int`.

Orchestrator/Tab (uma transação por Action; `lockForUpdate` na comanda em toda escrita; `CloseTab` com no máximo 6 passos, cada um uma Action):
- `OpenTabForBooking` (booking_request_id → `TabData`): acha a comanda do agendamento ou cria com 1 item `service` por serviço (`Settings\ShowService`), repartindo o preço congelado do agendamento (`request->price_in_cents ?? soma do catálogo`, como `CompleteAppointment.php:49`) pelo `AllocateCents` com peso = preço de catálogo; `list_price_in_cents` = catálogo (peso da comissão, `CalculateCommission.php:49-54`); `cost_in_cents` = custo do serviço.
- `OpenWalkInTab` (`client_name?`, `staff_id?` → `TabData`; data = hoje do tenant, `TenantClock`).
- `AddTabItem` (kind `product`|`service` (+`tip` na F3), `ref_id`, `quantity` → `TabData`): produto via `Catalog` (nova Action de leitura `ShowActiveProduct`), serviço via `Settings\ShowService`; preço e nome congelados no item.
- `RemoveTabItem`, `RecordTabPayment`, `RemoveTabPayment`, `ListTabs`, `ShowTab`, todas com a regra de quem pode (`AssertCanManageTab`: dona qualquer; barbeiro só comanda de agendamento próprio, D10).
- `CloseTab` (id → `TabData`): trava a comanda; já fechada → devolve o resultado; (F3: confere período fechado, D8); se há agendamento, `Schedule\MarkBookingRequestCompleted` primeiro (mesma ordem de erros de hoje: só hoje, status); `SealTab`; `Finance\RecordServiceRevenue` com `tab_id` (+ `booking_request_id` quando há); `Finance\RecordCommissionEntry` só se há item de serviço e profissional (base = cobrado dos itens de serviço menos a parte do desconto da comanda, D3).
- `ReopenTab`: só a dona; confere período (`AssertAppointmentNotInClosedPeriod` com `tab_id` + data); apaga receita e comissão da comanda; `UnsealTab`; reabre o agendamento (`Schedule\ReopenBookingRequest`) quando há.
- `CompleteAppointment` e `ReopenAppointment` mantêm assinatura e retorno (`CompletedAppointmentData`): por dentro chamam `OpenTabForBooking` + `CloseTab` e `ReopenTab`; sem comanda para o agendamento concluído, `ReopenAppointment` usa o caminho antigo.
- `CompletedAppointmentData.price_in_cents` = receita (gorjeta fora); `cost_in_cents` = custo dos serviços.
- Receita de comanda: `client_name` = `tab.client_name` ou, se vazio, texto "Avulso" de `backend/lang/` (até 80); `service_name` = o do agendamento quando há (paridade) ou os nomes dos itens de serviço e produto, juntados por ", " e cortados em 60; `time` = `starts_at` do agendamento ou a hora atual do tenant na venda avulsa.

### Data (Spatie)
`TabData` (id, status, date, client_name?, staff_id?, booking_request_id?, discount_in_cents, subtotal_in_cents, tip_in_cents, total_in_cents, paid_in_cents, items: `TabItemData[]`, payments: `TabPaymentData[]`; `subtotal`/`total` calculados ao vivo enquanto `open`, gravados quando `closed`). `TabItemData`, `TabPaymentData`. Entradas (`Orchestrator/Tab/Data`): `OpenWalkInTabData` (`client_name` ≤ 80 opcional, `staff_id` opcional inteiro), `AddTabItemData` (`kind` enum, `ref_id` inteiro, `quantity` 1 a 99, serviço sempre 1), `RecordTabPaymentData` (`method` enum, `card_brand` enum opcional, `card_kind` enum opcional, `amount_in_cents` inteiro ≥ 1; regras condicionais do AC24). F3: `ChangeTabItemData` (`action`: `courtesy`|`discount`|`value`; `discount_in_cents` ou `value_in_cents` ≥ 0), `ApplyTabDiscountData` (exatamente um entre `discount_in_cents` e `discount_percent` 1 a 100).

### Models e migrations (aditivas; nenhuma coluna removida, nenhuma linha reescrita)
Datas das migrations: posteriores à última existente (conferir `backend/database/migrations`).
- `tabs`: `id`, `tenant_id` (FK, índice), `booking_request_id` nullable (único com `tenant_id`), `staff_id` nullable, `client_name` nullable (80), `customer_type` (20, padrão `client`; reserva para F81/D9), `status` (10, padrão `open`), `date`, `closed_at` nullable, `closed_by` nullable (id de usuário, sem FK entre domínios), `discount_in_cents` (padrão 0), `subtotal_in_cents`, `tip_in_cents`, `total_in_cents` (padrão 0; gravados no fechamento), timestamps. Índice `(tenant_id, status, date)`.
- `tab_items`: `id`, `tenant_id`, `tab_id` (FK, cascata), `kind` (string: `service`|`product`|`tip`), `ref_id` nullable (sem FK entre domínios), `name` (120), `quantity` (padrão 1), `list_price_in_cents` (unitário, catálogo; peso da comissão), `charged_in_cents` (total da linha depois de cortesia, desconto do item e valor editado; antes do desconto da comanda), `is_courtesy` (bool), `discount_in_cents` (desconto do item; padrão 0), `tab_discount_share_in_cents` (rateio gravado no fechamento; padrão 0), `cost_in_cents` (total da linha; padrão 0), timestamps. Índice `tab_id`. Base do item = `charged + discount` (a cortesia guarda o valor tirado em `discount_in_cents`, então desfazer cortesia e desconto não precisa de coluna extra).
- `tab_payments`: `id`, `tenant_id`, `tab_id` (FK, cascata), `method` (10), `card_brand` nullable (20), `card_kind` nullable (10), `amount_in_cents`, timestamps.
- `revenue_entries.tab_id` e `commission_entries.tab_id`: nullable, inteiro sem FK, única `(tenant_id, tab_id)`. `commission_entries.booking_request_id` passa a nullable (a única `(tenant_id, booking_request_id)` fica). Mudança com `->change()` testada (AC11).
- Todos os modelos de `Sales` com `BelongsToTenant`.

### Rotas e API
Auth `auth:api` + `tenant`, prefixo `sales/tabs`, arquivo `Orchestrator/Tab/Routes/api.php` (seguir como `Orchestrator/CompleteAppointment/Routes/api.php` é carregado). Sucesso devolve o Data, sem envelope.
- `GET sales/tabs?status=open|closed&date=` → lista; `GET sales/tabs/{id}` → `TabData`.
- `POST sales/tabs` (venda avulsa) · `POST sales/tabs/from-booking/{bookingRequestId}`.
- `POST sales/tabs/{id}/items` · `DELETE sales/tabs/{id}/items/{itemId}` · (F3) `PATCH sales/tabs/{id}/items/{itemId}` · `PUT sales/tabs/{id}/discount`.
- `POST sales/tabs/{id}/payments` · `DELETE sales/tabs/{id}/payments/{paymentId}`.
- `POST sales/tabs/{id}/close` · `POST sales/tabs/{id}/reopen`.
Erros (exceção de domínio com `getErrorCode`/`getHttpStatus`; o front traduz o `code`): `TAB_NOT_FOUND` 404, `TAB_CLOSED` 409, `TAB_EMPTY` 422, `TAB_ITEM_NOT_FOUND` 404, `TAB_PAYMENT_NOT_FOUND` 404, `PRODUCT_NOT_FOUND` 404 (conferir se `Catalog` já tem), `INVALID_DISCOUNT` 422, e já existentes `PERIOD_CLOSED` 409, `OWNER_REQUIRED` 403, `BOOKING_FORBIDDEN` 403.
Rotas `schedule/requests/{id}/complete|reopen` não mudam. Nenhuma rota é pública, então não há `throttle` novo nem cache da página pública a invalidar (a comanda não aparece na página pública).

### Jobs, eventos, filas
Nenhum. Fechamento é síncrono, ACID, em uma transação (ADR 0001, item 4: sem evento para dinheiro). O `PaymentGateway` não se cria (módulo 24).

### Testes
Por AC na seção 4. PHPUnit 11, AAA. Helper de teste `LegacyCompletion` (cópia fiel do `CompleteAppointment.php:39-85` anterior à T4, só em `Orchestrator/Tab/Tests/Support/`) alimenta a paridade.

## 6. Frontend (Vue)
- **Telas/rotas** (pasta `Domain/Sales`, espelha o backend): `/painel/comandas` (`TabListView.vue`, abas "Abertas" e "Fechadas hoje", botão "Nova venda") e `/painel/comandas/:id(\\d+)` (`TabView.vue`: itens, "Adicionar produto", pagamentos, total e restante, "Fechar comanda", "Reabrir" só para a dona). Rotas em `router.ts` com `meta: { requiresAuth: true }`. Ponto de entrada na agenda: botão "Comanda" no atendimento de hoje em `Dashboard/DashboardView.vue` (opcional; "Concluir" não muda). Link no menu do painel (conferir onde ficam os links, `router.ts:50-103` e `DashboardView`).
- **Componentes do DS reutilizados:** `BaseCard`, `BaseButton`, `BaseTabs`, `TextField`, `SelectField`, `ChoiceChips` (forma de pagamento), `ToggleSwitch` (cortesia, F3), `MetricCard` (total e restante). Moeda: `utils/currency.ts`.
- **Componentes novos:** nenhum no DS. Peças do domínio (`TabItemRow.vue`, `TabPaymentForm.vue`, `ProductPicker.vue`) são locais a `Domain/Sales`, compostas de componentes do DS. Sem folha/modal (a `BaseSheet` é do módulo agenda-em-grade); se a revisão do DS pedir um, passa por `linkcut-evoluir-design-system`.
- **Estados:** carregando, vazio ("Nenhuma comanda aberta"), erro (código da API traduzido em `errors.api.*`), sucesso (comanda fechada com resumo). 375 px primeiro.
- **i18n:** chaves `sales.*` e `errors.api.TAB_*`, `INVALID_DISCOUNT`, `PRODUCT_NOT_FOUND` em `i18n/pt-BR.ts`; nenhum texto solto em `.vue`.
- **Testes:** `TabListView.test.ts`, `TabView.test.ts`, `tab.api.test.ts`, `tab.store.test.ts`, `AgendaTabEntry.test.ts`, com fake de API (`__tests__/fakeSalesApi.ts`, como `Finance/__tests__/fakeFinanceApi.ts`).

## 7. Riscos e decisões
Riscos:
- R1 valor muda no "Concluir": porta da F1 é a paridade (AC1 a AC3, ≥ 20 fixtures) e o teste de consumidores (AC12).
- R2 `commission_entries.booking_request_id` nullable: migration `->change()` testada (AC11).
- R3 `CloseTab` acumula passos dos módulos 8, 9, 10, 16, 17: um passo = uma Action; rever o desenho ao passar de 6.
- R4 `tabs.client_name` fora da anonimização: AC14 e tarefa própria (T5).
- R5 D8 muda comportamento existente (a dona pode ver `PERIOD_CLOSED` ao concluir): só entra na F3 (T13), com aviso em tela (AC42).
- R6 duplo fechamento: `lockForUpdate` + únicas `(tenant_id, tab_id)` (AC6).
- R7 arredondamento do rateio: função pura com teste de soma exata (AC17).
- R8 estimativa: o CBAM estima 3 + 3,5 + 3,5 dias (hipóteses); as tarefas, por serem de até 1 dia e separarem front e back, somam 4 + 4,5 + 4 (ver `03-tarefas.md`).
- Não verificado linha a linha (o ADR já avisa): `ReopenCommissionPeriod.php:23` e `CommissionController.php:88`; a T2 confere antes de afirmar paridade. Também não verificado: a condição exata de elegibilidade de `MarkBookingRequestCompleted` para abrir comanda pela agenda (T10 confere) e qual API de produtos do painel o front usa (T9 confere).

Decisões do ADR 0004 (D1 a D9), resolvidas pelo dono em 2026-12-07 ("Aceito todas"; ver `docs/planos/_registros/decisoes.md`, entrada do topo):
D1 gorjeta fora da receita · D2 cortesia sem comissão · D3 desconto reduz a base da comissão · D4 só a dona dá desconto, cortesia e altera valor · D5 fechar não exige pagamento no MVP · D6 bandeiras em lista fixa · D7 cliente opcional na venda avulsa · D8 bloquear fechar comanda com período de comissão fechado · D9 consumo do profissional fora do MVP.

Perguntas novas (o ADR não cobre). **Dono aceitou A em D10, D11 e D12 em 2026-12-07 ("Aceito os 4").**
- **[DECIDIR D10] O barbeiro da equipe pode abrir venda avulsa (balcão) e vender produto?** Opções: A) não; só a dona e o barbeiro individual abrem venda avulsa, o barbeiro da equipe age só nas comandas dos próprios agendamentos. B) sim, na comanda com o próprio `staff_id`. Sem fato de código que decida: o ADR só herda as regras do "Concluir" (dono ou barbeiro dono conclui, `CompleteAppointment.php:87-101`) e a 0008 fecha as telas da dona para o barbeiro. **Padrão provisório: A** (AC28, T6, T7). Mudar para B altera só `AssertCanManageTab`.
- **[DECIDIR D11] Pagamento maior que o total da comanda.** Opções: A) aceita (o registro guarda o que foi recebido; conferir é do caixa, módulo 8). B) recusa com 422. Sem fato: o ADR dispensa soma = total no MVP (D5). **Padrão provisório: A**; a tela mostra o restante e, quando negativo, não bloqueia (T7, T9).
- **[DECIDIR D12] Registrar pagamento depois de fechada a comanda.** Opções: A) não; para mexer, a dona reabre (comanda fechada é imutável). B) sim, pagamento pode ser incluído em comanda fechada (o fechamento não depende dele, D5). Sem fato: o ADR diz só que reabrir devolve itens e pagamentos. **Padrão provisório: A** (AC26); o barbeiro individual é `owner` e pode reabrir.

## 8. Tarefas sugeridas
Detalhe, ACs literais, arquivos e comandos em `03-tarefas.md` (T1 a T15, cada uma termina com "pare ao terminar"). F1: T1 migrations e models, T2 `Finance` aceita `tab_id`, T3 domínio `Sales` (Actions e Support), T4 `Orchestrator/Tab` + "Concluir/Reabrir" por dentro + paridade, T5 LGPD, concorrência, desempenho e docs. F2: T6 venda avulsa e itens, T7 pagamentos, API e permissões, T8 front base e lista, T9 tela da comanda, T10 entrada pela agenda e fechamento. F3: T11 `Sales` (cortesia, desconto, valor, gorjeta), T12 `Orchestrator/Tab` conta completa, T13 período fechado (D8), T14 front da conta completa, T15 fechamento.
