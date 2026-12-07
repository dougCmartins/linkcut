# Comanda — tarefas
Spec: `docs/planos/comanda/02-spec.md` (aprovada, 2026-12-07). ADR: `docs/adr/0004-comanda-dominio-sales.md`. Decisão: `docs/decisoes/0012-comanda.md` (rascunho em `04-decisao-rascunho.md`). Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa: até 1 dia, pare ao terminar e só segue após revisão (G10).

Caminhos relativos a `/home/douglas/Documentos/Projeto/linkcut`. `B/` = `backend/src/Domain/`, `BT/` = `backend/tests/`, `F/` = `frontend/src/`.
Comandos de pronto (sem Docker; com Docker use os alvos do `Makefile`):
- Backend: `cd backend && vendor/bin/pint --test && php artisan test` (G1, G2).
- Frontend: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` (G3).
Em todas: G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa) e G10. Textos de tela só em `F/i18n/pt-BR.ts` (G6). Código em inglês. Comentários de código em inglês. Sem Form Request, JsonResource, Repository: Action + Data do Spatie.

## Ordem, esforço e dependências
| Fase | # | Tarefa | Dias | Depende de | Status |
|---|---|---|---|---|---|
| F1 | T1 | Migrations e models | 1 | — | ✅ |
| F1 | T2 | `Finance` aceita `tab_id` | 0,5 | T1 | ✅ |
| F1 | T3 | Domínio `Sales`: Support e Actions | 1 | T1 | ✅ |
| F1 | T4 | `Orchestrator/Tab` e "Concluir/Reabrir" por dentro, com paridade | 1 | T2, T3 | ⏳ |
| F1 | T5 | LGPD, concorrência, desempenho e docs | 0,5 | T4 | ⏳ |
| F2 | T6 | Venda avulsa e itens (backend) | 1 | T5 | ⏳ |
| F2 | T7 | Pagamentos, API e permissões | 1 | T6 | ⏳ |
| F2 | T8 | Front base e lista de comandas | 1 | T7 | ⏳ |
| F2 | T9 | Tela da comanda | 1 | T8 | ⏳ |
| F2 | T10 | Entrada pela agenda e fechamento da F2 | 0,5 | T9 | ⏳ |
| F3 | T11 | `Sales`: cortesia, desconto, valor e gorjeta | 1 | T10 | ⏳ |
| F3 | T12 | `Orchestrator/Tab`: conta completa | 1 | T11 | ⏳ |
| F3 | T13 | Período fechado ao fechar a comanda (D8) | 0,5 | T12 | ⏳ |
| F3 | T14 | Front: controles da conta completa | 1 | T12, T13 | ⏳ |
| F3 | T15 | Fechamento da F3 | 0,5 | T14 | ⏳ |

Totais: F1 5 tarefas, 4 dias; F2 5 tarefas, 4,5 dias (MVP = 10 tarefas, 8,5 dias); F3 5 tarefas, 4 dias. Total 15 tarefas, 12,5 dias. O CBAM estima 3 + 3,5 + 3,5 = 10 dias (hipóteses); a diferença vem de separar front e back, e de paridade, LGPD e fechamento como tarefas próprias. Pontos de parada para o dono: F1 em produção (soma e contagem do histórico de um tenant antes e depois, diferença 0, ADR "Como validar") antes de abrir T6; revisão do desenho se `CloseTab` passar de 6 passos.

ACs extras da F1 (seção 4 da spec, bloco "ACs complementares") estão repetidos literalmente abaixo, nas tarefas que os cumprem.

---

## F1 — Fundação e paridade

## T1 — Migrations e models (backend, ~1 dia) · ✅ (07/12, f20d210+d38fe77)
Status: ✅ (07/12, revisada)
ACs literais:
- AC11: Migration: linhas existentes de `revenue_entries` e `commission_entries` sobrevivem com `tab_id` NULL; `commission_entries.booking_request_id` aceita NULL; a única `(tenant_id, booking_request_id)` segue valendo.
- AC13 (parte de modelo): Os modelos `Tab`, `TabItem` e `TabPayment` usam `BelongsToTenant`: consulta com o tenant A ativo não traz linha do tenant B.
Arquivos (criar):
- Migrations em `backend/database/migrations/` com data posterior à última existente: `create_sales_tables` (`tabs`, `tab_items`, `tab_payments`, colunas e índices da spec seção 5) e `add_tab_id_to_finance_ledgers` (`revenue_entries.tab_id`, `commission_entries.tab_id`, única `(tenant_id, tab_id)` em cada, `commission_entries.booking_request_id` nullable com `->change()`).
- `B/Sales/Models/Tab.php`, `TabItem.php`, `TabPayment.php`; `B/Sales/Enums/TabStatus.php`, `TabItemKind.php`, `PaymentMethod.php`, `CardBrand.php`, `CardKind.php`.
- Testes: `B/Sales/Tests/Feature/MigrationTest.php`, `B/Sales/Tests/Feature/TabModelTenantTest.php`.
- Se `ArchitectureTest.php` listar domínios à mão, incluir `Sales` (se descobre sozinho, não tocar).
Editar (só o necessário): `B/Finance/Models/RevenueEntry.php` e `B/Finance/Models/CommissionEntry.php` (`tab_id` em `$fillable` e `casts`).
Não tocar: Actions e Data do `Finance`, `Orchestrator`, `frontend/`, migrations antigas.
Testes exigidos (AAA): AC11 `MigrationTest::test_existing_rows_survive_with_null_tab_id`, `::test_commission_accepts_null_booking_and_keeps_unique_booking_key`; AC13 `TabModelTenantTest::test_models_are_scoped_by_tenant`. `ArchitectureTest` verde.
Gates: G1, G2, G4 (n.a., sem dependência), G5, G6 (isolamento: `TabModelTenantTest`), G7 (n.a., sem endpoint), G9, G10.

## T2 — `Finance` aceita `tab_id` (backend, ~0,5 dia) · ✅ (07/12, 6ab5ec9+d38fe77)
Status: ✅ (07/12, revisada)
Antes de codar: ler `B/Finance/Actions/ReopenCommissionPeriod.php:23`, `B/Finance/Controllers/CommissionController.php:88`, `ListOpenCommissionEntries.php`, `ListCommissionReport.php`, `CloseCommissionPeriod.php` e anotar em comentário de PR se leem `booking_request_id` (o ADR deixou isto sem conferir). Se algum depender de `booking_request_id` não nulo, ajustar só esse ponto e dizer ao orquestrador.
ACs literais:
- AC43: Dado `RecordServiceRevenue` chamado duas vezes com o mesmo `tab_id`, então 1 linha; chamado só com `booking_request_id` (legado), então se comporta como antes (1 linha por agendamento).
- AC44: `RemoveServiceRevenue` e `RemoveCommissionEntry` por `tab_id` removem só as linhas daquela comanda; por `booking_request_id` seguem como antes.
- AC45: `AssertAppointmentNotInClosedPeriod` recebendo `tab_id` acha a entrada de comissão da comanda e lança `PeriodClosedException` se o `closing_id` estiver ativo; sem `tab_id` segue pela chave do agendamento.
- AC46: Comissão gravada com `booking_request_id` NULL e `tab_id` preenchido entra em `ListOpenCommissionEntries`, `ListCommissionReport` e `CloseCommissionPeriod` com os mesmos números de uma de agendamento.
- AC15: `ArchitectureTest` verde.
Arquivos (editar): `B/Finance/Data/RecordRevenueData.php` (`booking_request_id` passa a `?int`, novo `tab_id` `?int`), `RecordCommissionData.php` (idem), `BookingRequestIdData.php` (aceitar `tab_id`; manter o nome para não quebrar chamadores, ou criar `LedgerKeyData` se ficar confuso), `CommissionEntryData.php` (`booking_request_id` `?int`, `tab_id` `?int`), `B/Finance/Actions/RecordServiceRevenue.php`, `RemoveServiceRevenue.php`, `RecordCommissionEntry.php`, `RemoveCommissionEntry.php`, `AssertAppointmentNotInClosedPeriod.php` (assinatura com parâmetro opcional novo, sem quebrar `ReopenAppointment` atual).
Testes: `B/Finance/Tests/Feature/TabLedgerTest.php` (novo).
Não tocar: `Orchestrator/*`, `Sales/*`, `RevenueEntryData.php` (contrato de leitura não muda), `CalculateCommission.php`, `frontend/`, testes existentes (nenhum assert muda).
Testes exigidos (AAA): AC43 `TabLedgerTest::test_revenue_by_tab_id_is_idempotent` e `::test_legacy_booking_key_still_works`; AC44 `::test_remove_by_tab_id_only_touches_that_tab`; AC45 `::test_closed_period_by_tab_id_is_refused`; AC46 `::test_tab_commission_without_booking_enters_report_and_closing`. Testes existentes de `Finance/Tests/Feature/*` e `CompleteAppointmentTest` passam sem mudar asserts.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento: casos de `TabLedgerTest` com 2 tenants), G7 (n.a., sem endpoint novo), G9, G10.

## T3 — Domínio `Sales`: Support e Actions (backend, ~1 dia) · ✅ (07/12, 4cbd43d+d38fe77)
Status: ✅ (07/12, revisada)
ACs literais:
- AC17: O rateio em centavos inteiros soma exatamente o total e é determinístico (resto aos maiores pesos, empate pela ordem).
- AC47: Dada uma comanda com itens, quando é selada, então grava `subtotal`, `discount`, `tip` e `total`, `status=closed`, `closed_at` e `closed_by`; desselada volta a `open`; comanda `closed` recusa mudança de item e de pagamento com `TAB_CLOSED`.
- AC13: Usuário do tenant A não lê nem altera comanda, item nem pagamento do tenant B (404 `TAB_NOT_FOUND`); a única `(tenant_id, tab_id)` não colide entre tenants.
- AC15: `ArchitectureTest` verde: `Sales` importa só `Sales`, `Tenant`, `Shared`.
Arquivos (criar):
- `B/Sales/Support/AllocateCents.php`, `TabTotals.php`.
- `B/Sales/Actions/FindTab.php`, `FindTabForBooking.php`, `CreateTab.php`, `StoreTabItem.php`, `DeleteTabItem.php`, `StoreTabPayment.php`, `DeleteTabPayment.php`, `SealTab.php`, `UnsealTab.php`, `ShowTab.php`, `ListTabs.php`.
- `B/Sales/Data/*` (`TabData`, `TabItemData`, `TabPaymentData`, `CreateTabData`, `StoreTabItemData`, `StoreTabPaymentData`, `TabClosingData`, `TabIdData`), `B/Sales/Exceptions/*` (`TabNotFoundException`, `TabClosedException`, `TabEmptyException`, `TabItemNotFoundException`, `TabPaymentNotFoundException`).
- Textos: chave de "Avulso" em `backend/lang/` no padrão de `client.deleted_name` (só a chave; o uso é da T4).
- Testes: `B/Sales/Tests/Unit/AllocateCentsTest.php`, `B/Sales/Tests/Feature/TabLifecycleTest.php`, `B/Sales/Tests/Feature/TabIsolationTest.php`.
Regras: `SealTab` e `UnsealTab` assumem que o chamador já travou a comanda (`FindTab` com `lock: true` dentro da transação do `Orchestrator`); `StoreTabPayment` valida `method`, `card_brand`, `card_kind` e valor (regras do AC24, o teste fica na T7); todo valor em centavos inteiros; sem `use Domain\` de outro domínio.
Não tocar: `Finance/*`, `Orchestrator/*`, `Schedule/*`, `frontend/`.
Testes exigidos (AAA): AC17 `AllocateCentsTest::test_split_sums_exactly`, `::test_zero_weights_split_equally`, `::test_ties_follow_item_order`; AC47 `TabLifecycleTest::test_seal_records_totals_and_closes`, `::test_unseal_reopens`, `::test_sealed_tab_refuses_item_changes`; AC13 `TabIsolationTest::test_other_tenant_tab_item_and_payment_are_not_found`; AC15 `ArchitectureTest`.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento AC13), G7 (n.a.), G9, G10.

## T4 — `Orchestrator/Tab` e "Concluir/Reabrir" por dentro, com paridade (backend, ~1 dia)
Status: ⏳
Primeiro passo (antes de mudar `CompleteAppointment`): criar `B/Orchestrator/Tab/Tests/Support/LegacyCompletion.php`, cópia fiel do `CompleteAppointment::handle` atual (`CompleteAppointment.php:39-85`, sem a checagem de permissão), usada só pelo teste de paridade.
ACs literais:
- AC1: Dado agendamento de hoje com 1 serviço e preço congelado igual ao do catálogo, quando a dona ou o barbeiro dono toca "Concluir", então a linha de receita (`date`, `time`, `client_name`, `service_name`, `price_in_cents`, `cost_in_cents`) e a de comissão (`base_in_cents`, `percent`, `adjustments_json`, `amount_in_cents`) são idênticas às gravadas pelo caminho antigo.
- AC2: Dado agendamento com vários serviços e preço congelado diferente da soma do catálogo, quando conclui, então a soma de `charged_in_cents` dos itens é exatamente o preço congelado e receita e comissão são idênticas ao caminho antigo.
- AC3: Dado agendamento com preço 0 (e com ajuste de comissão ativo), quando conclui, então receita 0 e comissão como no caminho antigo.
- AC4: Quando conclui, então existe 1 comanda `closed` ligada ao agendamento, com 1 item `service` por serviço, e a linha de receita e a de comissão levam `tab_id` e mantêm `booking_request_id`.
- AC5: Dada comanda já fechada, quando "Concluir" é repetido, então devolve o mesmo resultado e continua 1 linha de receita e 1 de comissão.
- AC7: Barbeiro da equipe conclui só o próprio atendimento (outro: 403 `BOOKING_FORBIDDEN`) e só o de hoje.
- AC8: Quando a dona reabre um atendimento concluído por comanda, então a comanda volta a `open` com itens e pagamentos, a receita e a comissão dela somem e o agendamento reabre; barbeiro da equipe recebe 403 `OWNER_REQUIRED`.
- AC9: Dado período de comissão fechado que cobre a data (ou entrada com `closing_id` ativo), quando a dona reabre, então 409 `PERIOD_CLOSED` e nenhuma linha muda.
- AC10: Dado atendimento concluído antes da migration (sem comanda), quando a dona reabre, então segue o caminho antigo (apaga por `booking_request_id`).
- AC12: Dado ledger com linhas antigas (`tab_id` NULL) e linhas de comanda, então histórico, mês até hoje, CSV, relatório da marca, relatório e fechamento de comissão devolvem os mesmos números do caminho antigo.
- AC15: `ArchitectureTest` verde.
Arquivos (criar): `B/Orchestrator/Tab/Actions/OpenTabForBooking.php`, `CloseTab.php`, `ReopenTab.php` (e uma Action por passo do `CloseTab` que não seja só chamada a outro domínio, p. ex. `RecordTabLedger`), `B/Orchestrator/Tab/Data/*`, `B/Orchestrator/Tab/Tests/Support/LegacyCompletion.php`; testes `B/Orchestrator/Tab/Tests/Feature/CompleteParityTest.php`, `CompleteThroughTabTest.php`, `ReopenThroughTabTest.php`; `BT/Feature/LedgerConsumersParityTest.php`.
Editar: `B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php` e `ReopenAppointment.php` (mesma assinatura, mesmo `CompletedAppointmentData`, mesma ordem de erros: permissão, só hoje, depois valores).
Regras: rateio do preço congelado com `AllocateCents` (peso = preço de catálogo, `list_price_in_cents` = catálogo); `CloseTab` ordena: `lockForUpdate` na comanda, devolve se já fechada, `MarkBookingRequestCompleted`, `SealTab`, `RecordServiceRevenue` (`tab_id` e `booking_request_id`), `RecordCommissionEntry` (service_lines com o preço de catálogo; base = cobrado dos serviços); ≤ 6 passos; sem checar período fechado ao fechar (a regra D8 entra na T13); `client_name`, `service_name`, `time` iguais aos do caminho antigo.
Não tocar: `Finance/*` (feito na T2), `Sales/*` (feito na T3; se faltar algo, pare e diga), `Schedule/*`, testes existentes (nenhum assert muda), `frontend/`.
Testes exigidos (AAA): AC1 `CompleteParityTest::test_completion_matches_the_legacy_ledger` (provedor `fixtures` com ≥ 20 casos: 1 e vários serviços, preço congelado diferente do catálogo, preço 0, com e sem ajuste de comissão, com e sem regra por serviço); AC2 `::test_frozen_price_is_split_across_items_with_exact_sum`; AC3 `::test_zero_price_and_adjusted_commission_match_legacy`; AC4 `CompleteThroughTabTest::test_completion_creates_a_closed_tab_linked_to_ledger_rows`; AC5 `::test_completing_twice_keeps_one_row_each`; AC7 `CompleteAppointmentTest` existente; AC8 `ReopenThroughTabTest::test_owner_reopens_and_ledger_rows_go_away`, `::test_team_barber_cannot_reopen`; AC9 `::test_closed_period_refuses_reopen_and_changes_nothing`; AC10 `::test_legacy_completed_appointment_without_tab_reopens`; AC12 `LedgerConsumersParityTest::test_history_month_csv_and_brand_report_do_not_change`, `::test_commission_report_and_closing_do_not_change`. Passam sem mudar asserts: `Finance/Tests/Feature/*`, `CompleteAppointmentTest`, `CommissionOnCompleteTest`, `CatalogTest`, `ClientAccountTest`. A paridade é a porta: se algum caso divergir, pare e mostre o diff ao orquestrador, não ajuste o teste.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento: o caso de comanda de outro tenant no `Concluir`), G7 (sem endpoint novo; ver T5), G9, G10.

## T5 — LGPD, concorrência, desempenho e docs (backend, ~0,5 dia)
Status: ⏳
ACs literais:
- AC6: Quando a mesma comanda é fechada 10 vezes seguidas, então 1 linha de receita e 1 de comissão; o fechamento lê a comanda com `lockForUpdate`.
- AC14: Exclusão de conta de cliente deixa 0 ocorrências do nome em `tabs` (as ligadas aos agendamentos dele) e em `revenue_entries`; valores ficam.
- AC16: Fechar comanda de 20 itens faz no máximo 15 consultas; o histórico mantém o mesmo número de consultas de hoje.
Arquivos (criar): `B/Sales/Actions/AnonymizeTabClients.php`, `B/Sales/Data/BookingIdsData.php`; testes `B/Orchestrator/Tab/Tests/Feature/CloseTabConcurrencyTest.php`.
Editar: `B/Orchestrator/ClientAccount/Actions/DeleteClientAccount.php` (chamar `AnonymizeTabClients` no mesmo fluxo, ao lado de `AnonymizeRevenueClients`, mesma transação), `B/Orchestrator/ClientAccount/Tests/Feature/ClientAccountTest.php` (caso novo; asserts existentes ficam), `BT/Feature/QueryBudgetTest.php` (casos novos), `docs/arquitetura.md` (linha de `Sales` na tabela de domínios, `:64`), `docs/adr/README.md` só se o índice pedir (ADR 0004 já está listado: conferir).
Não tocar: `Finance/Actions/AnonymizeRevenueClients.php`, o resto de `Orchestrator`, `frontend/`.
Testes exigidos (AAA): AC6 `CloseTabConcurrencyTest::test_ten_closings_write_one_row_each`, `::test_close_reads_the_tab_with_a_lock` (inspecionar a consulta; se o banco de teste não emitir `for update`, provar pelo uso de `lockForUpdate` na leitura e registrar a limitação no relatório); AC14 `ClientAccountTest::test_account_deletion_anonymizes_tabs_and_revenue_names`; AC16 `QueryBudgetTest::test_closing_a_twenty_item_tab_stays_within_budget`, `::test_history_query_count_is_unchanged`.
Fecha a F1: antes de abrir a T6, o orquestrador pede ao dono a conferência em produção (soma e contagem do histórico de um tenant antes e depois, diferença 0).
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento e LGPD), G7 (`QueryBudgetTest`), G9 (inclui `docs/arquitetura.md`), G10.

---

## F2 — Venda avulsa e produtos (fecha o MVP)

## T6 — Venda avulsa e itens (backend, ~1 dia)
Status: ⏳
ACs literais:
- AC18: Quando a dona abre venda avulsa sem informar cliente, então a comanda `open` nasce com `client_name` vazio e, ao fechar, a receita usa "Avulso".
- AC19: Quando adiciona 2 produtos, então cada item guarda nome, preço unitário e quantidade do `Catalog` no momento (mudar o preço do produto depois não altera o item).
- AC20: Produto inativo ou de outro tenant: 404 `PRODUCT_NOT_FOUND` e nada gravado.
- AC21: Quando fecha a venda só de produtos, então 1 linha de receita com `booking_request_id` NULL, `tab_id`, `price_in_cents` = soma dos itens, `cost_in_cents` 0, e 0 linhas de comissão; a venda aparece no histórico e no mês até hoje.
- AC22: Dada venda avulsa com serviço e profissional, quando fecha, então a comissão é calculada só sobre o item de serviço; produto não entra na base.
- AC23: Dada comanda de agendamento aberta pela agenda com 1 produto somado, quando conclui, então a mesma comanda é usada e a receita é serviço + produto, a comissão só serviço.
- AC27: Fechar comanda sem itens: 422 `TAB_EMPTY`.
Arquivos (criar): `B/Orchestrator/Tab/Actions/OpenWalkInTab.php`, `AddTabItem.php`, `RemoveTabItem.php`; `B/Orchestrator/Tab/Data/OpenWalkInTabData.php`, `AddTabItemData.php`; `B/Catalog/Actions/ShowActiveProduct.php` (+ Data de id e de saída, exceção `ProductNotFoundException` se ainda não existir); testes `B/Orchestrator/Tab/Tests/Feature/WalkInTabTest.php`.
Editar: `B/Orchestrator/Tab/Actions/CloseTab.php` (comanda sem agendamento: data e hora do `TenantClock`, `client_name` "Avulso" quando vazio, `service_name` pelos nomes dos itens cortado em 60; sem `MarkBookingRequestCompleted`), `B/Orchestrator/Tab/Actions/OpenTabForBooking.php` só se faltar reaproveitar a comanda aberta existente (AC23), `CompleteAppointmentController` não.
Regras: permissão `AssertCanManageTab` fica provisória (dona qualquer; barbeiro só comanda de agendamento próprio; avulsa só dona, D10), completada na T7.
Não tocar: `Finance/*`, `Sales/*` (se faltar, pare), `Catalog` além de `ShowActiveProduct`, `frontend/`.
Testes exigidos (AAA): AC18 `WalkInTabTest::test_walk_in_without_client_uses_a_generic_name`; AC19 `::test_product_item_freezes_name_and_price`; AC20 `::test_inactive_or_foreign_product_is_refused`; AC21 `::test_closing_products_writes_revenue_without_commission`, `::test_walk_in_sale_shows_in_history_and_month_to_date`; AC22 `::test_commission_uses_only_service_items`; AC23 `CompleteThroughTabTest::test_completion_reuses_the_open_tab_with_products`; AC27 `WalkInTabTest::test_empty_tab_cannot_close`. Os testes da T4 seguem verdes.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento: produto e serviço de outro tenant), G7 (n.a. até a T7), G9, G10.

## T7 — Pagamentos, API e permissões (backend, ~1 dia)
Status: ⏳
D10, D11 e D12 decididos pelo dono em 2026-12-07: A, A, A.
ACs literais:
- AC24: Pagamento: `method` ∈ `cash`, `pix`, `card`; `card` exige `card_kind` (`credit`|`debit`) e `card_brand` da lista fixa (`visa`, `mastercard`, `elo`, `amex`, `hipercard`, `other`); os outros métodos recusam bandeira e tipo; valor > 0; senão 422.
- AC25: Pagamento dividido: 2 linhas somam e a comanda mostra o restante; fechar sem nenhum pagamento é permitido.
- AC26: Item e pagamento só mudam com a comanda `open`; fechada: 409 `TAB_CLOSED`.
- AC28: A dona age em qualquer comanda da unidade; o barbeiro da equipe só nas comandas ligadas a agendamento próprio (comanda de outro: 404 `TAB_NOT_FOUND`); venda avulsa só pela dona.
- AC29: `GET sales/tabs?status=open` devolve as abertas da unidade com o mesmo número de consultas com 1 ou 30 comandas.
- AC30: A dona reabre venda avulsa fechada: receita some, comanda volta a `open`; período fechado: 409 `PERIOD_CLOSED`.
- AC13 (por API): Usuário do tenant A recebe 404 `TAB_NOT_FOUND` em `GET`, `POST items`, `POST payments`, `close` e `reopen` da comanda do tenant B.
Arquivos (criar): `B/Orchestrator/Tab/Actions/RecordTabPayment.php`, `RemoveTabPayment.php`, `ListTabs.php`, `ShowTab.php`, `AssertCanManageTab.php`; `B/Orchestrator/Tab/Controllers/TabController.php`; `B/Orchestrator/Tab/Data/RecordTabPaymentData.php`; `B/Orchestrator/Tab/Routes/api.php` (seguir como `Orchestrator/CompleteAppointment/Routes/api.php` é carregado; rotas da spec seção 5, `auth:api` + `tenant`, prefixo `sales/tabs`); testes `B/Orchestrator/Tab/Tests/Feature/TabPaymentTest.php`, `TabPermissionTest.php`, `TabApiIsolationTest.php`.
Editar: `BT/Feature/QueryBudgetTest.php` (lista de comandas), `B/Orchestrator/Tab/Actions/ReopenTab.php` só se faltar suportar venda avulsa (AC30), `ReopenThroughTabTest.php` (casos novos).
Não tocar: `Sales/*` salvo ajuste de validação de pagamento do AC24 (a regra mora em `StoreTabPayment`), `Finance/*`, `frontend/`, rotas `schedule/requests/*`.
Testes exigidos (AAA): AC24 `TabPaymentTest::test_card_requires_kind_and_brand`, `::test_other_methods_refuse_brand`, `::test_amount_must_be_positive`; AC25 `::test_split_payment_and_close_without_payment`; AC26 `::test_closed_tab_refuses_changes`; AC28 `TabPermissionTest::test_team_barber_sees_only_own_booking_tabs`, `::test_walk_in_is_owner_only`; AC29 `QueryBudgetTest::test_open_tabs_list_takes_the_same_queries_whatever_the_count`; AC30 `ReopenThroughTabTest::test_walk_in_tab_reopens`, `::test_walk_in_in_closed_period_is_refused`; AC13 `TabApiIsolationTest::test_other_tenant_tab_is_not_found_on_every_endpoint`.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento AC13; sem rota pública; sem cache da página pública afetado: a comanda não aparece na página pública, registrar), G7 (`QueryBudgetTest`), G9, G10.

## T8 — Front base e lista de comandas (frontend, ~1 dia)
Status: ⏳
ACs literais:
- AC31: Lista de comandas: abas "Abertas" e "Fechadas hoje", estados carregando, vazio, erro, e ação "Nova venda".
- AC34 (parte): Todo texto novo vem de `i18n/pt-BR.ts`; a lista não tem rolagem horizontal em 375 px.
Arquivos (criar): `F/Domain/Sales/tab.model.ts`, `tab.api.ts`, `tab.store.ts`, `TabListView.vue`, `F/Domain/Sales/__tests__/fakeSalesApi.ts`, `tab.api.test.ts`, `tab.store.test.ts`, `TabListView.test.ts`.
Editar: `F/router.ts` (rotas `/painel/comandas` e `/painel/comandas/:id(\\d+)` com `meta: { requiresAuth: true }`; a segunda aponta para `TabView.vue` da T9: nesta tarefa use um componente provisório vazio ou deixe só a primeira rota), `F/i18n/pt-BR.ts` (`sales.*` e `errors.api.TAB_*`, `PRODUCT_NOT_FOUND`), o menu do painel (conferir onde ficam os links do painel antes de editar).
Componentes do DS: `BaseTabs`, `BaseCard`, `BaseButton`, `MetricCard`. Nenhum componente novo de DS. "Nova venda" chama `POST sales/tabs` e navega para `/painel/comandas/:id`.
Não tocar: `backend/`, `components/ui/*`, `Dashboard/DashboardView.vue` (T10), `Domain/Finance/*`.
Testes exigidos (AAA): AC31 `TabListView.test.ts` › `shows loading, empty, error and the list`, `new sale opens the tab screen`; `tab.api.test.ts` › `maps the API payload to the model`; `tab.store.test.ts` › `loads open and closed tabs`; AC34 typecheck + grep de texto solto nos `.vue` do diff.
Gates: G1 (n.a., sem PHP), G3, G5, G6 (i18n), G7 (n.a., sem rota pública), G8 (smoke: dona em 375 px e desktop), G9, G10.

## T9 — Tela da comanda (frontend, ~1 dia)
Status: ⏳
ACs literais:
- AC32: Tela da comanda: adicionar produto do catálogo, remover item, registrar pagamento (dinheiro, Pix, cartão com bandeira e tipo), ver total e restante, fechar; erros da API traduzidos.
- AC34 (parte): Todo texto novo vem de `i18n/pt-BR.ts`; a tela funciona em 375 px.
Arquivos (criar): `F/Domain/Sales/TabView.vue`, `TabItemRow.vue`, `TabPaymentForm.vue`, `ProductPicker.vue`, `F/Domain/Sales/__tests__/TabView.test.ts`.
Editar: `F/router.ts` (rota real para `TabView`), `F/Domain/Sales/tab.api.ts` e `tab.store.ts` (itens, pagamentos, fechar, reabrir), `F/i18n/pt-BR.ts`, `fakeSalesApi.ts`.
Comportamento: lista produtos ativos pela API existente de produtos do painel (conferir qual; se só existir a pública, parar e avisar); comanda `closed` mostra resumo, sem edição, e "Reabrir" só para a dona (D12: sem pagamento em comanda fechada); restante negativo não bloqueia (D11).
Componentes do DS: `BaseCard`, `BaseButton`, `TextField`, `SelectField` (bandeira), `ChoiceChips` (método e tipo), `MetricCard` (total e restante). Moeda por `utils/currency.ts`.
Não tocar: `backend/`, `components/ui/*`, `Dashboard/*`, `Domain/Finance/*`.
Testes exigidos (AAA, `TabView.test.ts`): AC32 `adds a product and shows the total`, `removes an item`, `records a split payment and shows what is left`, `card asks for brand and kind`, `closes the tab and shows the summary`, `shows the translated API error`, `closed tab has no edit controls`; AC34 typecheck + grep.
Gates: G3, G5, G6, G7 (n.a.), G8 (fluxo completo: Nova venda, 2 produtos, pagamento dividido, fechar, ver no histórico; 375 px e desktop), G9, G10.

## T10 — Entrada pela agenda e fechamento da F2 (frontend + orquestrador, ~0,5 dia)
Status: ⏳
ACs literais:
- AC33: O "Concluir" da agenda segue em um toque: `DashboardView` não ganha passo nem tela; o novo botão "Comanda" é opcional e não é o caminho de concluir.
- AC34: Todo texto novo vem de `i18n/pt-BR.ts`; telas sem rolagem horizontal em 375 px.
- AC29 e AC16 seguem verdes na suíte completa.
Antes de editar `DashboardView.vue`: conferir `MarkBookingRequestCompleted` (condição de elegibilidade) e abrir a comanda só para o atendimento de hoje e ainda não concluído.
Arquivos (criar): `F/Domain/Sales/__tests__/AgendaTabEntry.test.ts`; `docs/planos/comanda/06-gates-tarefa-10.md` (orquestrador).
Editar: `F/Dashboard/DashboardView.vue` (botão "Comanda" no atendimento de hoje, chama `POST sales/tabs/from-booking/{id}` e navega; "Concluir" intocado), `F/i18n/pt-BR.ts`.
Não tocar: `agenda.store.ts`, `booking.api.ts` (`completeBookingRequest` e `undoCompletion` seguem), `backend/`.
Testes exigidos: AC33 `AgendaTabEntry.test.ts` › `opens the tab of today's appointment`; `Dashboard/__tests__/DashboardView.test.ts` existente sem alterar asserts; suíte completa de backend e frontend. G8 no navegador (logins do `make seed`: `dona@cortefino.app`, `barbeiro@cortefino.app`): (1) barbeiro individual conclui em um toque e vê o mesmo valor; (2) dona abre "Comanda" de um atendimento, soma um produto, conclui e confere receita serviço + produto no histórico; (3) venda avulsa só de produto aparece no histórico; (4) reabrir.
Gates: G1 a G10 sobre a F2; G7 com k6 `loadtest/public.js` só se a stack estiver de pé (nenhuma rota pública foi tocada: `n.a.` com esse motivo); G8 com resultado anotado. MVP fechado aqui.

---

## F3 — Conta completa (depois do MVP)

## T11 — `Sales`: cortesia, desconto, valor e gorjeta (backend, ~1 dia)
Status: ⏳
ACs literais:
- AC35 (parte `Sales`): Cortesia: item `is_courtesy` vale 0 cobrado e o preço de catálogo (`list_price_in_cents`) permanece.
- AC36: Desconto do item em valor (≤ valor do item) reduz o cobrado e a base da comissão.
- AC37 (parte `Sales`): Valor do item editável (≥ 0): fixa o cobrado e zera o desconto do item.
- AC38: Desconto da comanda em valor ou em porcentagem (inteiro 1 a 100, arredondamento meio para cima), repartido entre itens de serviço e produto com soma exata; maior que o subtotal: 422 `INVALID_DISCOUNT`.
- AC39 (parte `Sales`): Item `tip` não entra no subtotal da receita; `total` = receita + gorjeta.
Arquivos (criar): `B/Sales/Actions/ChangeTabItem.php`, `ApplyTabDiscount.php`; `B/Sales/Data/ChangeTabItemData.php`, `ApplyTabDiscountData.php`; `B/Sales/Exceptions/InvalidDiscountException.php`; teste `B/Sales/Tests/Feature/TabItemPricingTest.php`.
Editar: `B/Sales/Support/TabTotals.php` e `B/Sales/Actions/SealTab.php` (rateio do desconto da comanda em `tab_discount_share_in_cents`, gorjeta separada; `TabClosingData` ganha a base de comissão por item de serviço).
Não tocar: `Finance/*`, `Orchestrator/*`, `frontend/`, migrations (as colunas já existem desde a T1; se faltar coluna, pare).
Testes exigidos (AAA): AC35 `TabItemPricingTest::test_courtesy_zeroes_charge_and_keeps_list_price`; AC36 `::test_item_discount_reduces_charge_and_commission_base`; AC37 `::test_edit_value_sets_charge_and_clears_discount`; AC38 `::test_tab_discount_split_sums_exactly`, `::test_percent_discount_rounds_half_up`, `::test_discount_above_subtotal_is_refused`; AC39 `::test_tip_stays_out_of_subtotal_and_adds_to_total`. Testes da F1 e F2 seguem verdes.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento: item de outro tenant), G7 (n.a.), G9, G10.

## T12 — `Orchestrator/Tab`: conta completa (backend, ~1 dia)
Status: ⏳
ACs literais:
- AC37 (permissão): Só a dona altera valor, dá cortesia e desconto; barbeiro da equipe recebe 403 `OWNER_REQUIRED`.
- AC35 (comissão): O item em cortesia não entra na base da comissão (D2).
- AC39: Gorjeta: item `tip` fora da receita (D1); `total` da comanda = receita + gorjeta; sem comissão.
- AC40: Conta completa (serviço + produto, cortesia em um item, desconto de 10%, gorjeta, 2 pagamentos): soma dos itens = total; receita = itens cobrados sem gorjeta, menos o desconto; 0 centavo de diferença.
Arquivos (criar): `B/Orchestrator/Tab/Actions/ChangeTabItem.php`, `ApplyTabDiscount.php`; `B/Orchestrator/Tab/Data/ChangeTabItemData.php`, `ApplyTabDiscountData.php`; rotas `PATCH sales/tabs/{id}/items/{itemId}` e `PUT sales/tabs/{id}/discount`; testes `B/Orchestrator/Tab/Tests/Feature/TabCommissionRulesTest.php`, `FullTabTest.php`.
Editar: `AddTabItem.php` (aceita `kind` `tip`, nome por i18n, sem `ref_id`), `CloseTab.php` (receita = subtotal − desconto; comissão sobre cobrado − rateio dos itens de serviço; gorjeta fora), `TabPermissionTest.php` (caso novo), `Routes/api.php`, `TabController.php`.
Não tocar: `Finance/*` (a base já chega calculada), `Sales/*` (T11), `frontend/`.
Testes exigidos (AAA): AC37 `TabPermissionTest::test_team_barber_cannot_discount_courtesy_or_edit_value`; AC35 `TabCommissionRulesTest::test_courtesy_item_adds_no_commission_base`; AC39 `TabCommissionRulesTest::test_tip_stays_out_of_revenue_and_commission`; AC40 `FullTabTest::test_full_tab_adds_up_to_the_cent`. Paridade da T4 (`CompleteParityTest`) segue verde sem alterar fixtures.
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (`QueryBudgetTest` do fechamento de 20 itens segue ≤ 15), G9, G10.

## T13 — Período fechado ao fechar a comanda, D8 (backend, ~0,5 dia)
Status: ⏳
Muda comportamento existente do "Concluir" (R5): registrar no relatório.
ACs literais:
- AC41: Fechar a comanda (inclusive pelo "Concluir") com período de comissão fechado que cobre a data: 409 `PERIOD_CLOSED`, nada gravado.
Arquivos (editar): `B/Orchestrator/Tab/Actions/CloseTab.php` (chamar `AssertAppointmentNotInClosedPeriod` com `tab_id` e data antes de gravar); testes `B/Orchestrator/Tab/Tests/Feature/ClosedPeriodOnCloseTest.php` (novo).
Não tocar: `Finance/*`, `CompleteAppointment.php` além do que a chamada a `CloseTab` já resolve, `frontend/`, testes existentes (se um teste existente concluir dentro de período fechado e passar a falhar, pare e avise: o ajuste do teste é decisão do dono).
Testes exigidos (AAA): AC41 `ClosedPeriodOnCloseTest::test_closing_in_a_closed_period_is_refused`, `::test_complete_appointment_in_a_closed_period_is_refused`.
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (n.a.), G9, G10.

## T14 — Front: controles da conta completa (frontend, ~1 dia)
Status: ⏳
ACs literais:
- AC42: Item mostra cortesia, desconto e valor editável só para a dona; erro `PERIOD_CLOSED` aparece traduzido ao fechar e ao reabrir; barbeiro da equipe não vê esses controles.
- AC34 (parte): Todo texto novo vem de `i18n/pt-BR.ts`; 375 px sem rolagem horizontal.
Arquivos (criar): `F/Domain/Sales/TabDiscountForm.vue`, `TabItemEditor.vue`; testes em `F/Domain/Sales/__tests__/TabView.test.ts` (casos novos).
Editar: `TabItemRow.vue`, `TabView.vue`, `tab.api.ts`, `tab.store.ts`, `fakeSalesApi.ts`, `F/i18n/pt-BR.ts` (`sales.*`, `errors.api.INVALID_DISCOUNT`, aviso de período fechado). Papel do usuário pelo mesmo mecanismo que `meta.requiresOwner` usa (conferir no store de auth).
Componentes do DS: `ToggleSwitch` (cortesia), `TextField`, `ChoiceChips` (valor ou %), `BaseButton`. Sem componente novo.
Não tocar: `backend/`, `components/ui/*`, `Dashboard/*`.
Testes exigidos (AAA): AC42 `owner sees courtesy, discount and edit controls`, `team barber does not`, `shows the closed period error on close and on reopen`, `shows the translated INVALID_DISCOUNT error`; AC34 typecheck + grep.
Gates: G3, G5, G6, G7 (n.a.), G8 (conta completa em 375 px e desktop), G9, G10.

## T15 — Fechamento da F3 (orquestrador, ~0,5 dia)
Status: ⏳
ACs literais:
- AC15 e AC16 seguem verdes (`ArchitectureTest`, `QueryBudgetTest`).
- AC1 a AC3 seguem verdes com as fixtures originais (paridade não regrediu).
- AC40 no navegador: a dona fecha uma conta com serviço, produto, cortesia, desconto de 10%, gorjeta e 2 formas de pagamento; total, receita e restante batem na tela e no histórico.
Arquivos: nenhum de código. Escreve `docs/planos/comanda/06-gates-tarefa-15.md`; atualiza `docs/planos/comanda/00-status.md`, decisão 0012 (seção 7 é do executor) e `docs/proximos-passos.md`.
Não tocar: código.
Testes exigidos: suíte completa de backend e frontend; passos do AC40 anotados (G8).
Gates: G1 a G10 sobre a F3; G7 com k6 se a stack estiver de pé, senão "fechada com ressalva".
