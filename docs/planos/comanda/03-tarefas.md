# Comanda — tarefas
Spec: `docs/planos/comanda/02-spec.md` (aprovada, 2026-12-07). ADR: `docs/adr/0004-comanda-dominio-sales.md`. Decisão: `docs/decisoes/0012-comanda.md` (rascunho em `04-decisao-rascunho.md`). Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa: até 1 dia, pare ao terminar e só segue após revisão (G10).

Caminhos relativos a `/home/douglas/Documentos/Projeto/linkcut`. `B/` = `backend/src/Domain/`, `BT/` = `backend/tests/`, `F/` = `frontend/src/`.
Comandos de pronto (sem Docker; com Docker use os alvos do `Makefile`: `make pint`, `make test`, `make typecheck`, `make test-web`, `make build`):
- Backend: `cd backend && vendor/bin/pint --test && php artisan test` (G1, G2).
- Frontend: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` (G3).
Em todas: G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa) e G10. Textos de tela só em `F/i18n/pt-BR.ts` (G6). Código em inglês. Comentários de código em inglês. Sem Form Request, JsonResource, Repository: Action + Data do Spatie.

**Revisão de 24/12 (Fable).** T4 a T15 foram reconferidas contra o código de 24/12 (entraram 0005, 0006, 0007, 0010, 0011 depois de 07/12). O que mudou neste arquivo: T4 reescrita para execução direta; T4 e T7 quebradas (T4b, T7b); T5 passou a 1 dia; referências `arquivo:linha` refeitas; ACs novos da revisão marcados **ACN** (não estão na spec; "decidido pela rotina (revisável)"; o orquestrador leva à spec como errata). Fatos que valem para todas as tarefas pendentes:
- **Código de erro do período fechado é `COMMISSION_PERIOD_CLOSED`**, não `PERIOD_CLOSED` (`B/Finance/Exceptions/PeriodClosedException.php:18`; teste existente `B/Orchestrator/CompleteAppointment/Tests/Feature/CommissionOnCompleteTest.php:79`). Os ACs abaixo mantêm o texto da spec; onde ela diz `PERIOD_CLOSED`, o teste afirma `COMMISSION_PERIOD_CLOSED`. Não renomear o código.
- **Rotas não são descobertas sozinhas:** cada `Routes/api.php` entra por `require` em `backend/routes/api.php:8-41`.
- **Erros no front:** código novo entra em `F/types/apiErrorCode.ts`, no mapa de `F/composables/useApiErrors.ts` (ex. `:55`) e em `errors.api.<camelCase>` de `F/i18n/pt-BR.ts` (`:1085`, ex. `:1136`). Não existe chave `errors.api.TAB_*` em maiúsculas.
- **Passos da decisão 0012:** P4 cobre T4 + T4b; P7 cobre T7 + T7b (a seção 4 da decisão é do arquiteto; não foi editada).

## Ordem, esforço e dependências
| Fase | # | Tarefa | Dias | Depende de | Status |
|---|---|---|---|---|---|
| F1 | T1 | Migrations e models | 1 | — | ✅ |
| F1 | T2 | `Finance` aceita `tab_id` | 0,5 | T1 | ✅ |
| F1 | T3 | Domínio `Sales`: Support e Actions | 1 | T1 | ✅ |
| F1 | T4 | `Orchestrator/Tab` e "Concluir/Reabrir" por dentro, com paridade | 1 | T2, T3 | ✅ |
| F1 | T4b | Paridade dos consumidores do razão · ✅ (25/12, `1d442e7`) | 0,5 | T4 | ✅ |
| F1 | T5 | LGPD, concorrência, desempenho e docs · ✅ (25/12, `7baa03c`) | 1 | T4b | ✅ |
| — | — | **PARADA DO DONO: conferência em produção antes da T6** | — | T5 em produção | ✅ cumprida em 27/12 por ensaio local (ver `00-status.md`) |
| F2 | T6 | Venda avulsa e itens (backend) · ✅ (29/12, `72ac5f8`) | 1 | T5 + conferência do dono | ✅ |
| F2 | T7 | API, permissões e lista · ✅ (29/12, `476d418`) | 1 | T6 | ✅ |
| F2 | T7b | Pagamentos, descarte e exportação · ✅ (29/12, `bc37ce7`) | 1 | T7 | ✅ |
| F2 | T8 | Front base e lista de comandas · ✅ (30/12, `6c4b671`) | 1 | T7b | ✅ |
| F2 | T9 | Tela da comanda · ✅ (30/12, `5c96d0d`) | 1 | T8 | ✅ |
| F2 | T10 | Entrada pela agenda e fechamento da F2 · ✅ (30/12, `8d58f2a`) | 0,5 | T9 | ✅ |
| F3 | T11 | `Sales`: cortesia, desconto, valor e gorjeta · ✅ (31/12, `2b6d168`) | 1 | T10 | ✅ |
| F3 | T11c | Uma leitura a menos do agendamento no fechamento (folga no teto de 15) · ✅ (01/01, `58ea4aa`) | 0,5 | T11 | ✅ |
| F3 | T12 | `Orchestrator/Tab`: conta completa · ✅ (01/01, `8007757`) | 1 | T11, T11c | ✅ |
| F3 | T13 | Período fechado ao fechar a comanda (D8) | 0,5 | T12 | ⛔ travada pelo teto de 15 do ADR 0004 (`[DECIDIR D13]`) |
| F3 | T14 | Front: controles da conta completa · ✅ (01/01, `440c9d8`) | 1 | T12 (a T13 foi pulada: travada) | ✅ |
| F3 | T15 | Fechamento da F3 | 0,5 | T14 | ⏳ |

Totais: F1 6 tarefas, 5 dias; F2 6 tarefas, 5,5 dias (MVP = 12 tarefas, 10,5 dias); F3 5 tarefas, 4 dias. Total 17 tarefas, 14,5 dias; pendentes (T4 a T15) 14 tarefas, 12 dias. Antes da revisão: 15 tarefas, 12,5 dias; os 2 dias a mais vêm de quebrar T4 e T7 (cada uma passava de 1 dia) e de a T5 receber o ajuste de consultas e a exclusão da barbearia. O CBAM estima 3 + 3,5 + 3,5 = 10 dias (hipóteses). Em 01/01/2027 entrou a T11c (0,5 dia), que não está somada nestes totais.

> **CONDIÇÃO ANTES DA T6 (não pular).** Com a F1 (T1 a T5) em produção, o **dono** confere em produção a **soma e a contagem** do histórico de um tenant real **antes e depois** da F1: diferença 0 (ADR 0004, "Como validar"). A rotina não abre a T6 sem essa resposta registrada em `00-status.md`. Quem faz é o dono, não um agente.

Outro ponto de parada: revisão do desenho se `CloseTab` passar de 6 passos.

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

## T4 — `Orchestrator/Tab` e "Concluir/Reabrir" por dentro, com paridade (backend, ~1 dia) · ✅ (24/12, 4a4c269)
Status: ✅ (24/12, `4a4c269`; gates `06-gates-tarefa-4.md`; revisão `07-revisao-tarefa-4.md`)
Objetivo: `POST /api/schedule/requests/{id}/complete` e `/reopen` (`B/Orchestrator/CompleteAppointment/Routes/api.php:9-10`) passam pela comanda sem mudar nenhum número nem nenhuma resposta. Sem rota nova, sem tela, sem migration. "Concluir" e "Reabrir" entram juntos: com só um deles o estado fica incoerente (comanda fechada com agendamento reaberto).

**O que já existe e será usado (não reescrever):**
- `Sales`: `FindTab` (`TabIdData` com `id` e `lock`; `B/Sales/Actions/FindTab.php:16-27`), `FindTabForBooking(int): ?TabData` (`FindTabForBooking.php:14`), `CreateTab(CreateTabData)` (`CreateTab.php:14`; campos em `B/Sales/Data/CreateTabData.php:11-16`), `StoreTabItem(StoreTabItemData)` (`StoreTabItem.php:18`; campos em `StoreTabItemData.php:12-21`), `SealTab(int): TabClosingData` (`SealTab.php:21`; lança `TabEmptyException` sem itens, `:25-27`), `UnsealTab(int)` (`UnsealTab.php:16`), `AllocateCents::proportional(int, list<int>)` (`B/Sales/Support/AllocateCents.php:17`). `TabClosingData` traz `revenue_in_cents`, `cost_in_cents`, `staff_id`, `service_name`, `service_lines` com `service_id`, `catalog_price_in_cents`, `charged_in_cents`, `cost_in_cents`, `name` (`B/Sales/Data/TabClosingData.php:12-23`).
- `Finance`: `RecordServiceRevenue` e `RecordCommissionEntry` usam `tab_id` como chave quando ele vem (`RecordServiceRevenue.php:43-50`, `RecordCommissionEntry.php:67-74`); `RemoveServiceRevenue` e `RemoveCommissionEntry` recebem `Finance\Data\BookingRequestIdData(booking_request_id?, tab_id?)` (`B/Finance/Data/BookingRequestIdData.php:12-15`); `AssertAppointmentNotInClosedPeriod::handle(int $bookingRequestId, string $appointmentDate, ?int $tabId = null)` (`AssertAppointmentNotInClosedPeriod.php:14`).
- `Schedule`: `MarkBookingRequestCompleted` (só confirmado e de hoje, senão `InvalidStatusTransitionException`; `ChangeBookingStatus.php:23-27, via MarkBookingRequestCompleted.php:21-28 desde a T11c`), `ReopenBookingRequest` (`ReopenBookingRequest.php:16-19`). `Settings\ShowService` devolve também serviço removido (`B/Settings/Actions/ShowService.php:19`), com `name`, `price_in_cents`, `cost_in_cents` (`B/Settings/Data/ServiceData.php:12-17`).

**Passo 0 (antes de mudar qualquer Action):** criar `B/Orchestrator/Tab/Tests/Support/LegacyCompletion.php`, namespace `Domain\Orchestrator\Tab\Tests\Support`, cópia fiel do corpo de `CompleteAppointment::handle` de hoje (`B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:41-84`), **sem** a linha de permissão (`:43`) e sem `assertCanManage` (`:87-101`). Mesma assinatura (`BookingRequestIdData` → `CompletedAppointmentData`). Só o teste de paridade usa. Arquivo sob `/Tests/` fica fora do `ArchitectureTest` (`BT/Feature/ArchitectureTest.php:68`).

ACs literais:
- AC1: Dado agendamento de hoje com 1 serviço e preço congelado igual ao do catálogo, quando a dona ou o barbeiro dono toca "Concluir", então a linha de receita (`date`, `time`, `client_name`, `service_name`, `price_in_cents`, `cost_in_cents`) e a de comissão (`base_in_cents`, `percent`, `adjustments_json`, `amount_in_cents`) são idênticas às gravadas pelo caminho antigo.
- AC2: Dado agendamento com vários serviços e preço congelado diferente da soma do catálogo, quando conclui, então a soma de `charged_in_cents` dos itens é exatamente o preço congelado e receita e comissão são idênticas ao caminho antigo.
- AC3: Dado agendamento com preço 0 (e com ajuste de comissão ativo), quando conclui, então receita 0 e comissão como no caminho antigo.
- AC4: Quando conclui, então existe 1 comanda `closed` ligada ao agendamento, com 1 item `service` por serviço, e a linha de receita e a de comissão levam `tab_id` e mantêm `booking_request_id`.
- AC5: Dada comanda já fechada, quando "Concluir" é repetido, então devolve o mesmo resultado e continua 1 linha de receita e 1 de comissão.
- AC7: Barbeiro da equipe conclui só o próprio atendimento (outro: 403 `BOOKING_FORBIDDEN`) e só o de hoje.
- AC8: Quando a dona reabre um atendimento concluído por comanda, então a comanda volta a `open` com itens e pagamentos, a receita e a comissão dela somem e o agendamento reabre; barbeiro da equipe recebe 403 `OWNER_REQUIRED`.
- AC9: Dado período de comissão fechado que cobre a data (ou entrada com `closing_id` ativo), quando a dona reabre, então 409 `PERIOD_CLOSED` e nenhuma linha muda. (Código real: `COMMISSION_PERIOD_CLOSED`, ver topo.)
- AC10: Dado atendimento concluído antes da migration (sem comanda), quando a dona reabre, então segue o caminho antigo (apaga por `booking_request_id`).
- AC15: `ArchitectureTest` verde.
- **ACN1 (leitura do AC5; decidido pela rotina, revisável):** "devolve o mesmo resultado" vale para a Action `CloseTab` chamada sobre comanda já fechada (devolve a mesma comanda e os mesmos valores, sem gravar nada). Pela rota `schedule/requests/{id}/complete`, repetir o "Concluir" num atendimento já concluído **segue 409 `INVALID_STATUS_TRANSITION`**, como hoje, e continua 1 linha de receita e 1 de comissão. Fato: o teste existente exige esse 409 (`CompleteAppointmentTest.php:100,105-107`) e o ADR 0004 exige que os testes existentes passem sem mudar asserts.
- **ACN2 (módulos que entraram depois; decidido pela rotina, revisável):** encaixe (`is_fit_in`), ocorrência de série (`series_id`) e atendimento reatribuído antes de concluir (`ReassignBookingRequest.php:52`) concluem com a mesma receita e a mesma comissão do caminho antigo; a comissão vai para o `staff_id` **atual do agendamento**.
- **ACN15 (reabrir e concluir de novo; decidido pela rotina em 24/12, revisável):** a comanda reaberta mantém os itens com o preço e o custo da 1ª conclusão, mesmo que o catálogo tenha mudado no meio. Fato: o ADR 0004 (`docs/adr/0004-comanda-dominio-sales.md:52`) manda a comanda voltar a `open` com os itens. **Diferença para o caminho antigo**, que relia o catálogo: muda o custo na receita e, com ajuste de custo ativo ou vários serviços, a comissão; o preço só muda se o agendamento não tiver preço congelado.

**Desenho (siga esta ordem; ela é o que garante a paridade e a ordem de erros):**

1. `B/Orchestrator/Tab/Actions/OpenTabForBooking.php` — `handle(BookingRequestIdData $id): TabData`. Sem transação própria, sem checar permissão nem status (quem chama faz).
   - `FindTabForBooking($id->id)`: se existe (aberta ou fechada), devolve como está, sem refazer itens.
   - Senão: lê o agendamento (`BookingRequest::query()->find` ou `BookingRequestNotFoundException`); serviços = `ShowService` para cada id de `service_ids ?? [service_id]`, **na ordem** (como `CompleteAppointment.php:47-48,51`); preço congelado = `price_in_cents ?? soma do catálogo` (`:49`); `AllocateCents::proportional(congelado, [preços de catálogo])`.
   - `CreateTab(date: data do agendamento, booking_request_id, staff_id: staff do agendamento, client_name: mb_substr(nome, 0, 80))` (coluna de 80, `backend/database/migrations/2026_12_07_100000_create_sales_tables.php:18`).
   - Um `StoreTabItem` por serviço: `kind` `service`, `ref_id` = id do serviço, `name` = nome do serviço, `quantity` 1, `list_price_in_cents` = catálogo, `charged_in_cents` = parte do rateio, `cost_in_cents` = custo do serviço.
2. `B/Orchestrator/Tab/Actions/RecordTabLedger.php` — um passo do fechamento: grava receita e comissão de uma comanda **com agendamento**. Entrada: `TabClosingData` + `BookingRequestData` do agendamento já concluído.
   - Receita, `RecordRevenueData`: `booking_request_id` = id do agendamento, `tab_id`, `date` = data do agendamento, `time` = `starts_at`, `client_name` = nome **do agendamento** (não o da comanda, que é cortado em 80), `service_name` = `mb_substr(service_name do agendamento, 0, 60)` (não o `service_name` de `TabClosingData`, que junta nomes de itens, `SealTab.php:69`), `price_in_cents` = `revenue_in_cents`, `cost_in_cents` = `cost_in_cents` do fechamento. Espelha `CompleteAppointment.php:60-68`.
   - Comissão, `RecordCommissionData`: `booking_request_id`, `tab_id`, `staff_id` = `(int)` staff **do agendamento**, `date`, `price_in_cents` = soma de `charged_in_cents` das `service_lines`, `cost_in_cents` = o do fechamento, `service_lines` = `[{service_id, catalog_price_in_cents}]` na ordem dos itens. Sempre grava quando há agendamento, como hoje (`CompleteAppointment.php:70-77`).
3. `B/Orchestrator/Tab/Actions/CloseTab.php` — `handle(TabIdData $id): ClosedTabData`. **Não abre transação por conta própria se já houver uma** (use `DB::transaction`, que aninha). Passos (4 nesta tarefa; teto 6):
   1. `FindTab` com `lock: true`;
   2. se `closed`: devolve `ClosedTabData` com `already_closed: true` (valores lidos da comanda: receita = `subtotal_in_cents - discount_in_cents`; custo = soma de `cost_in_cents` dos itens `service`), sem gravar nada;
   3. `MarkBookingRequestCompleted` (é ele que devolve 409 para pendente, de outro dia e já concluído);
   4. `SealTab`; 5. `RecordTabLedger`.
   - Sem checar período fechado ao fechar (D8 entra na T13). Comanda sem agendamento não é tratada aqui (T6): não escreva esse ramo.
   - `B/Orchestrator/Tab/Data/ClosedTabData.php`: `tab: TabData`, `revenue_in_cents: int`, `cost_in_cents: int`, `request: ?BookingRequestData`, `already_closed: bool`.
4. `B/Orchestrator/Tab/Actions/ReopenTab.php` — `handle(TabIdData $id): ?BookingRequestData`. Só a dona (`Team\Exceptions\OwnerRequiredException`, como `ReopenAppointment.php:34-38`). Em transação: `FindTab` com `lock: true`; `AssertAppointmentNotInClosedPeriod->handle(id do agendamento, data, tab_id)`; `ReopenBookingRequest`; `RemoveServiceRevenue` e `RemoveCommissionEntry` com `tab_id`; `UnsealTab`. Mesma ordem de hoje: período antes do status (`ReopenAppointment.php:42-46`).
5. Editar `B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php` (mesma assinatura e retorno, `:39`): dentro da transação, ler o agendamento **com `lockForUpdate()`** (hoje `find` simples, `:42`; o lock serializa dois "Concluir" simultâneos, que senão bateriam na única `(tenant_id, booking_request_id)` de `tabs`, migration `:30`), `assertCanManage` (inalterado, `:87-101`), `OpenTabForBooking`, `CloseTab`. Se `already_closed`, lançar `Schedule\Exceptions\InvalidStatusTransitionException` (ACN1). Retorno: `CompletedAppointmentData(request: do CloseTab, price_in_cents: revenue_in_cents, cost_in_cents: cost_in_cents)`. Sair do construtor o que deixar de ser usado.
6. Editar `B/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php` (mesma assinatura e retorno, `:32`): checagem de dona inalterada (`:34-38`); na transação, ler o agendamento (`:41`); `FindTabForBooking`: **sem comanda, ou com comanda `open`** → caminho antigo intacto (`:42-46`, AC10); comanda `closed` → `ReopenTab`.

Ordem de erros que não pode mudar (cada linha tem teste existente): agendamento de outro tenant 404 `BOOKING_REQUEST_NOT_FOUND` (`CompleteAppointmentTest.php:126-138`); barbeiro em atendimento alheio 403 `BOOKING_FORBIDDEN` e barbeiro reabrindo 403 `OWNER_REQUIRED` (`B/Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php:207-232`); pendente, de amanhã, repetido e reabrir não concluído 409 `INVALID_STATUS_TRANSITION` (`CompleteAppointmentTest.php:86-109`); período fechado 409 `COMMISSION_PERIOD_CLOSED` (`CommissionOnCompleteTest.php:61-81`). Erro dentro da transação desfaz a comanda criada: não sobra comanda de agendamento pendente.

Arquivos (criar): `B/Orchestrator/Tab/Actions/OpenTabForBooking.php`, `CloseTab.php`, `ReopenTab.php`, `RecordTabLedger.php`; `B/Orchestrator/Tab/Data/ClosedTabData.php`; `B/Orchestrator/Tab/Tests/Support/LegacyCompletion.php`; testes `B/Orchestrator/Tab/Tests/Feature/CompleteParityTest.php`, `CompleteThroughTabTest.php`, `ReopenThroughTabTest.php`.
Editar: `B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php`, `ReopenAppointment.php`. Mais nada.
Não tocar: `Finance/*` (T2), `Sales/*` (T3; se faltar algo, pare e diga), `Schedule/*`, `Settings/*`, `CompleteAppointmentController.php`, `ReassignAppointment.php`, `CompletedAppointmentData.php`, rotas, migrations, testes existentes (nenhum assert muda), `frontend/`, `docs/` (fora o relatório pedido pelo orquestrador).

**Paridade (`CompleteParityTest`): como montar.** `RefreshDatabase` + `ScheduleFixtures` (`B/Schedule/Tests/Concerns/ScheduleFixtures.php:44-141`), `freezeMondayMorning('18:00')` (hoje = 2026-10-19). Para cada caso: (1) Arrange o cenário; (2) dentro de `CurrentTenant::run`, `DB::beginTransaction()`, rodar `LegacyCompletion`, guardar a linha de `revenue_entries` e a de `commission_entries` do agendamento e o retorno, `DB::rollBack()`; (3) Act: `postJson("/api/schedule/requests/{id}/complete")` com o usuário do caso; (4) Assert: colunas de receita `date`, `time`, `client_name`, `service_name`, `price_in_cents`, `cost_in_cents`, `booking_request_id` e de comissão `staff_id`, `date`, `base_in_cents`, `percent`, `adjustments_json`, `amount_in_cents`, `booking_request_id` idênticas (`assertSame` sobre arrays); `price_in_cents` e `cost_in_cents` da resposta iguais ao retorno antigo; soma de `charged_in_cents` dos itens = `price_in_cents`. Regra e ajuste de comissão pelos endpoints já usados em `CommissionOnCompleteTest.php:31-36,95-104` (percentual em décimos: 500 = 50%). Outros valores de `stage`, `kind`, `applies_to`: conferir em `B/Finance/Data/CommissionAdjustmentInputData.php` antes de usar.

Provedor `fixtures` (24 casos; mínimo exigido 20; cada um com nome legível):
| # | Caso |
|---|---|
| 1 | 1 serviço, `price_in_cents` NULL (usa catálogo), sem regra de comissão |
| 2 | 1 serviço, congelado = catálogo, regra geral 50% |
| 3 | 1 serviço, congelado menor que o catálogo |
| 4 | 1 serviço, congelado maior que o catálogo |
| 5 | 1 serviço, catálogo alterado depois do agendamento (congelado fica) |
| 6 | 1 serviço, congelado 0, com regra 50% |
| 7 | 1 serviço, congelado 0, com regra e ajuste ativo (AC3) |
| 8 | 1 serviço removido do catálogo depois do agendamento (`ShowService` com `withTrashed`) |
| 9 | 1 serviço, só `service_id` (`service_ids` NULL, agendamento antigo) |
| 10 | 2 serviços, congelado = soma do catálogo |
| 11 | 2 serviços, congelado diferente da soma (9000, como `CompleteAppointmentTest.php:53-55`) |
| 12 | 2 serviços, congelado ímpar que deixa resto no rateio (ex. 9999) |
| 13 | 2 serviços, congelado 1 centavo |
| 14 | 2 serviços, congelado 0 |
| 15 | 2 serviços, os dois com preço de catálogo 0 e congelado > 0 (pesos zerados) |
| 16 | 2 serviços com percentuais diferentes por serviço (percentual ponderado, `CalculateCommission.php:49-63`) |
| 17 | 3 serviços (criar o terceiro no Arrange), congelado diferente da soma, percentuais diferentes |
| 18 | regra por profissional que vence a regra geral (`ResolveCommissionPercent.php:18-34`) |
| 19 | ajuste "depois" em % sobre a comissão (como `CommissionOnCompleteTest.php:95-104`) |
| 20 | dois ajustes ativos ao mesmo tempo (um por profissional, um geral) |
| 21 | barbeiro da equipe conclui o próprio atendimento (`barberStaff`, `ScheduleFixtures.php:73`) |
| 22 | atendimento de barbeiro da equipe concluído pela dona, `service_name` com mais de 60 caracteres |
| 23 | encaixe (`is_fit_in` true) e ocorrência de série (`series_id` preenchido) |
| 24 | atendimento reatribuído a outro barbeiro antes de concluir (`staff_id` trocado): comissão no barbeiro atual |
Se um caso não puder ser montado com os dados de hoje, troque por outro equivalente e diga qual; não baixe de 20. **A paridade é a porta: se algum caso divergir, pare e mostre o diff ao orquestrador. Não ajuste o teste, não ajuste `LegacyCompletion`.**

Testes exigidos (AAA):
- AC1 `CompleteParityTest::test_completion_matches_the_legacy_ledger` (provedor `fixtures`, 24 casos).
- AC2 `CompleteParityTest::test_frozen_price_is_split_across_items_with_exact_sum` (2 e 3 serviços; soma dos itens = congelado; cada item com `list_price_in_cents` = catálogo).
- AC3 `CompleteParityTest::test_zero_price_and_adjusted_commission_match_legacy`.
- AC4 `CompleteThroughTabTest::test_completion_creates_a_closed_tab_linked_to_ledger_rows` (1 comanda `closed`, `closed_by` = usuário, 1 item `service` por serviço, `tab_id` e `booking_request_id` nas duas linhas).
- AC5 + ACN1 `CompleteThroughTabTest::test_completing_twice_keeps_one_row_each` (2º "Concluir": 409 `INVALID_STATUS_TRANSITION`; 1 comanda, 1 receita, 1 comissão) e `::test_closing_a_closed_tab_returns_the_same_result` (Action `CloseTab` direto, 2 vezes: mesmo `ClosedTabData`, `already_closed` true na 2ª, contagens iguais).
- AC7 `CompleteThroughTabTest::test_team_barber_completes_only_own_appointment_of_today` (alheio 403 `BOOKING_FORBIDDEN` sem comanda criada; próprio de amanhã 409; próprio de hoje 200) + `BookingOwnershipTest` existente sem mudar.
- AC8 `ReopenThroughTabTest::test_owner_reopens_and_ledger_rows_go_away` (comanda `open`, `closed_at` NULL, mesmos itens; 0 receita, 0 comissão; agendamento `confirmed`; concluir de novo reusa a **mesma** comanda e volta a 1 linha de cada), `::test_team_barber_cannot_reopen` (403 `OWNER_REQUIRED`, nada muda).
- AC9 `ReopenThroughTabTest::test_closed_period_refuses_reopen_and_changes_nothing` (409 `COMMISSION_PERIOD_CLOSED`; comanda segue `closed`; linhas e agendamento intactos).
- AC10 `ReopenThroughTabTest::test_legacy_completed_appointment_without_tab_reopens` (Arrange com `LegacyCompletion`: linhas com `tab_id` NULL e nenhuma comanda; depois de reabrir: 0 linhas, `confirmed`, nenhuma comanda criada).
- ACN2: casos 23 e 24 do provedor.
- G6 `CompleteThroughTabTest::test_tabs_and_ledger_rows_stay_in_the_booking_tenant` (2 tenants concluem; cada um enxerga só a própria comanda e as próprias linhas).
- AC15 `ArchitectureTest`.
- Passam sem mudar asserts: `B/Finance/Tests/Feature/*`, `CompleteAppointmentTest`, `CommissionOnCompleteTest`, `BookingOwnershipTest`, `B/Orchestrator/CancelAppointment/Tests/Feature/CancelAppointmentTest.php`, `B/Orchestrator/AppointmentSeries/Tests/Feature/*`, `B/Orchestrator/CreateAppointment/Tests/Feature/FitInAppointmentTest.php`, `B/Catalog/Tests/Feature/CatalogTest.php`, `ClientAccountTest`, `BT/Feature/QueryBudgetTest.php`.

Comandos:
- Durante: `cd backend && php artisan test --filter='CompleteParityTest|CompleteThroughTabTest|ReopenThroughTabTest'` e `php artisan test --filter='CompleteAppointmentTest|CommissionOnCompleteTest|BookingOwnershipTest|ArchitectureTest'`.
- Pronto: `cd backend && vendor/bin/pint --test && php artisan test` (suíte inteira verde; na revisão de 07/12 eram 402 testes).
- `git status --short` e `git diff --stat`: só os 9 arquivos criados e os 2 editados.

Pare e avise (sem contornar) se: a paridade divergir em qualquer caso; faltar algo em `Sales` ou `Finance`; um teste existente precisar de assert diferente; `CloseTab` passar de 6 passos.
Relatório ao terminar: lista de arquivos, saída do pint e do `php artisan test` (total de testes), os 24 casos com resultado, e o número de consultas de um "Concluir" de 1 serviço (só informativo; o orçamento é da T5).
Gates: G1, G2, G4 (n.a., sem dependência), G5, G6 (isolamento: teste dos 2 tenants + `CompleteAppointmentTest.php:126-138`), G7 (n.a., sem endpoint novo; orçamento na T5), G8 (n.a., sem tela), G9, G10.

## T4b — Paridade dos consumidores do razão (backend, ~0,5 dia) · ✅ (25/12, 1d442e7)
Status: ✅ (25/12; gates `06-gates-tarefa-4b.md`; revisão `07-revisao-tarefa-4b.md`)
Só testes. Prova que quem lê `revenue_entries` e `commission_entries` devolve os mesmos números com linhas antigas e linhas de comanda misturadas. Separada da T4 para a T4 caber em 1 dia.
ACs literais:
- AC12: Dado ledger com linhas antigas (`tab_id` NULL) e linhas de comanda, então histórico, mês até hoje, CSV, relatório da marca, relatório e fechamento de comissão devolvem os mesmos números do caminho antigo.
Como montar: dois conjuntos idênticos de N atendimentos (N ≥ 4: 1 e 2 serviços, preço congelado diferente, 2 barbeiros). Conjunto A concluído por `LegacyCompletion` (T4); conjunto B pelo "Concluir" novo, em outro tenant com os mesmos dados (ou no mesmo tenant com rollback, como na T4). Comparar as respostas dos consumidores entre A e B; depois um tenant com metade antiga e metade nova e conferir os totais esperados à mão.
Arquivos (criar): `BT/Feature/LedgerConsumersParityTest.php`. Editar: nenhum código de produção.
Consumidores a exercitar pela rota (confira o caminho de cada rota em `B/Finance/Routes/api.php` e nos `Routes/api.php` de `Orchestrator/HistoryReport`, `BrandReport`, `CommissionReport` antes de escrever): histórico (`/api/finance/history`, usado em `CompleteAppointmentTest.php:44`; `count(*)` e soma em `B/Finance/Actions/ListHistory.php:41`), mês até hoje (`/api/finance/month-to-date`, `:41`), CSV do histórico (`WriteHistoryCsv`), relatório da marca (`/api/finance/brand/report`, usado em `QueryBudgetTest.php:472`), relatório de comissão nas duas visões (`PresentCommissionReport.php:65-84`), CSV de comissão (`WriteCommissionCsv.php:36-48`), fechamento de período (`/api/finance/commission/closings`, `CommissionOnCompleteTest.php:68-71`; `CloseCommissionPeriod.php:30-33`).
Não tocar: qualquer arquivo fora do teste. Se um consumidor divergir, pare e mostre o diff: o conserto é outra tarefa.
Testes exigidos (AAA): AC12 `LedgerConsumersParityTest::test_history_month_csv_and_brand_report_do_not_change`, `::test_commission_report_and_closing_do_not_change`, `::test_mixed_legacy_and_tab_rows_add_up` (contagem = número de atendimentos, não de itens).
Comandos: `cd backend && php artisan test --filter=LedgerConsumersParityTest`; pronto: `vendor/bin/pint --test && php artisan test`.
Gates: G1, G2, G4 (n.a.), G5, G6 (n.a.: sem leitura nova; o isolamento dos consumidores já tem teste), G7 (n.a.), G8 (n.a.), G9, G10.

## T5 — LGPD, concorrência, desempenho e docs (backend, ~1 dia) · ✅ (25/12, 7baa03c)
Da revisão da T4 (24/12, `07-revisao-tarefa-4.md`): medir também o "Concluir" completo com 1 e 3 serviços, porque `StoreTabItem` faz 5 consultas por serviço, fora do `CloseTab` que o AC16 mede (M2). Medido na T4 com 1 serviço: "Concluir" 28 consultas (antes 12), das quais `CloseTab` 18; "Reabrir" 18.
Status: ✅ (25/12, `7baa03c`; gates `06-gates-tarefa-5.md`; revisão `07-revisao-tarefa-5.md`)
ACs literais:
- AC6: Quando a mesma comanda é fechada 10 vezes seguidas, então 1 linha de receita e 1 de comissão; o fechamento lê a comanda com `lockForUpdate`.
- AC14: Exclusão de conta de cliente deixa 0 ocorrências do nome em `tabs` (as ligadas aos agendamentos dele) e em `revenue_entries`; valores ficam.
- AC16: Fechar comanda de 20 itens faz no máximo 15 consultas; o histórico mantém o mesmo número de consultas de hoje.
- **ACN3 (decidido pela rotina, revisável):** excluir a barbearia deixa 0 linhas dela em `tabs`, `tab_items` e `tab_payments`. Fato: as três têm `tenant_id` com `cascadeOnDelete` (`backend/database/migrations/2026_12_07_100000_create_sales_tables.php:15,36,55`) e a exclusão apaga o tenant (`B/Orchestrator/BarbershopAccount/Actions/DeleteBarbershopAccount.php:63-67`); falta o teste.
Cenário do AC16 (a spec não diz que itens; fixado aqui): comanda de agendamento com **1 item de serviço + 19 itens de produto** criados direto pelos models de `Sales` no Arrange; mede-se só a chamada de `CloseTab` com `DB::listen` (padrão `countQueries`, `BT/Feature/QueryBudgetTest.php:567-577`). Conta estimada com o código de hoje, a confirmar: `FindTab` 3 consultas (`FindTab.php:18-24`), `MarkBookingRequestCompleted` 3 (`MarkBookingRequestCompleted.php:25`, `ChangeBookingStatus.php:22,27`), `SealTab` 5 (`SealTab.php:23,24,44,46,47`), receita 2, percentual até 2 por linha de serviço (`ResolveCommissionPercent.php:18-34`), ajustes 1, comissão 2 = cerca de 18. Por isso esta tarefa **pode enxugar `B/Sales/Actions/SealTab.php` e `B/Orchestrator/Tab/Actions/CloseTab.php`** (ex.: `SealTab` sem o `fresh()` e sem reler o que `FindTab` já trouxe), sem mudar o que eles devolvem nem os testes da T3 e da T4. Se depois disso passar de 15, **pare e entregue a contagem por passo**: o teto de 15 é do ADR 0004 e só o dono muda.
Arquivos (criar): `B/Sales/Actions/AnonymizeTabClients.php` (entrada: ids de agendamento; `Tab::withoutTenantScope()->whereIn('booking_request_id', ids)->update(client_name)` com o texto de `client.deleted_name`, mesmo padrão de `B/Finance/Actions/AnonymizeRevenueClients.php:13-19`), `B/Sales/Data/BookingIdsData.php`; teste `B/Orchestrator/Tab/Tests/Feature/CloseTabConcurrencyTest.php`.
Editar: `B/Orchestrator/ClientAccount/Actions/DeleteClientAccount.php` (chamar `AnonymizeTabClients` logo depois de `anonymizeRevenue`, dentro da mesma transação, `:45-50`), `B/Orchestrator/ClientAccount/Tests/Feature/ClientAccountTest.php` (caso novo; asserts existentes ficam), `B/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest.php` (caso novo), `BT/Feature/QueryBudgetTest.php` (casos novos), `B/Sales/Actions/SealTab.php` e `B/Orchestrator/Tab/Actions/CloseTab.php` só para o orçamento, `docs/arquitetura.md` (linha de `Sales` na tabela de domínios, depois da de `Finance`, `:64`; e a frase de exemplo da `:72` passa a citar a comanda), `docs/adr/README.md` só se o ADR 0004 não estiver no índice.
Não tocar: `Finance/Actions/AnonymizeRevenueClients.php`, o resto de `Orchestrator`, `frontend/`.
Testes exigidos (AAA): AC6 `CloseTabConcurrencyTest::test_ten_closings_write_one_row_each` (10 chamadas de `CloseTab` na mesma comanda), `::test_close_reads_the_tab_with_a_lock` (inspecionar a consulta; se o banco de teste não emitir `for update`, provar pelo uso de `lockForUpdate` na leitura e registrar a limitação no relatório); AC14 `ClientAccountTest::test_account_deletion_anonymizes_tabs_and_revenue_names` (comanda fechada do cliente e comanda de outro cliente, que não muda; valores iguais antes e depois); ACN3 `BarbershopAccountTest::test_deleting_the_barbershop_removes_its_tabs` (e as comandas de outra barbearia ficam); AC16 `QueryBudgetTest::test_closing_a_twenty_item_tab_stays_within_budget`, `::test_history_query_count_is_unchanged` (mesma contagem com 1 linha antiga e com 20 linhas de comanda).
Comandos: `cd backend && php artisan test --filter='CloseTabConcurrencyTest|ClientAccountTest|BarbershopAccountTest|QueryBudgetTest|TabLifecycleTest|CompleteParityTest'`; pronto: `vendor/bin/pint --test && php artisan test`.
**Fecha a F1. PARADA DO DONO antes da T6:** com a F1 em produção, o dono confere soma e contagem do histórico de um tenant real antes e depois (diferença 0). O orquestrador registra a resposta em `00-status.md`; sem ela a T6 não abre.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento e LGPD: os dois testes de exclusão), G7 (`QueryBudgetTest`), G8 (n.a.), G9 (inclui `docs/arquitetura.md`), G10.

---

## F2 — Venda avulsa e produtos (fecha o MVP)

## T6 — Venda avulsa e itens, conferência cumprida por ensaio local em 27/12 (backend, ~1 dia) · ✅ (29/12, 72ac5f8)
Status: ✅ 29/12 (`72ac5f8`; gates `06-gates-tarefa-6.md`, revisão `07-revisao-tarefa-6.md`). Errata da execução: o ACN5 devolve **409** (status da exceção existente de `Team`), não 422; `Sales/Actions/UpdateTabStaff.php` não existe, o `SealTab` recebe o profissional e grava o `staff_id` no UPDATE do fechamento (teto de 15 consultas); a leitura com trava do `FindTab` trava também itens e pagamentos.
**Pré-condição: conferência em produção do dono registrada em `00-status.md` (ver T5).** Sem rota nesta tarefa: os testes chamam as Actions com usuário autenticado (`actingAsOwner`); as rotas são da T7.
ACs literais:
- AC18: Quando a dona abre venda avulsa sem informar cliente, então a comanda `open` nasce com `client_name` vazio e, ao fechar, a receita usa "Avulso".
- AC19: Quando adiciona 2 produtos, então cada item guarda nome, preço unitário e quantidade do `Catalog` no momento (mudar o preço do produto depois não altera o item).
- AC20: Produto inativo ou de outro tenant: 404 `PRODUCT_NOT_FOUND` e nada gravado.
- AC21: Quando fecha a venda só de produtos, então 1 linha de receita com `booking_request_id` NULL, `tab_id`, `price_in_cents` = soma dos itens, `cost_in_cents` 0, e 0 linhas de comissão; a venda aparece no histórico e no mês até hoje.
- AC22: Dada venda avulsa com serviço e profissional, quando fecha, então a comissão é calculada só sobre o item de serviço; produto não entra na base.
- AC23: Dada comanda de agendamento aberta pela agenda com 1 produto somado, quando conclui, então a mesma comanda é usada e a receita é serviço + produto, a comissão só serviço.
- AC27: Fechar comanda sem itens: 422 `TAB_EMPTY`.
- **ACN4 (reatribuição, 0010; decidido pela rotina, revisável):** dada comanda de agendamento aberta e o atendimento reatribuído a outro barbeiro antes de concluir, quando conclui, então a comissão vai para o barbeiro atual do agendamento e `tabs.staff_id` passa a ser o dele. Fato: a reatribuição troca `booking_requests.staff_id` (`B/Schedule/Actions/ReassignBookingRequest.php:52`) e não conhece a comanda.
- **ACN5 (serviço exclusivo, 0006; decidido pela rotina, revisável):** venda avulsa com item de serviço exige profissional ativo da unidade que faça o serviço; senão 422 `STAFF_SERVICE_UNAVAILABLE` (mesma regra e exceção de `ReassignAppointment.php:53-56`); profissional de outro tenant: 404, nada gravado. Venda só de produtos não pede profissional.
- **ACN6 (decidido pela rotina, revisável):** comissão de venda avulsa (sem `booking_request_id`) aparece no relatório de comissão nas duas visões e no CSV sem erro; a visão resumida passa a levar `tab_id` (hoje é descartado em `B/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:73-83`; no CSV a coluna do agendamento fica vazia, `B/Finance/Actions/WriteCommissionCsv.php:47`).
Arquivos (criar): `B/Orchestrator/Tab/Actions/OpenWalkInTab.php`, `AddTabItem.php`, `RemoveTabItem.php`; `B/Orchestrator/Tab/Data/OpenWalkInTabData.php`, `AddTabItemData.php`; `B/Catalog/Actions/ShowActiveProduct.php` (entrada `Catalog\Data\ProductIdData`, saída `ProductData`; a exceção `B/Catalog/Exceptions/ProductNotFoundException.php` já existe e devolve `PRODUCT_NOT_FOUND`, `:19`); `B/Sales/Actions/UpdateTabStaff.php` (troca `staff_id` de comanda `open`; para o ACN4); testes `B/Orchestrator/Tab/Tests/Feature/WalkInTabTest.php`.
Editar: `B/Orchestrator/Tab/Actions/CloseTab.php` (ramo sem agendamento: `date` e `time` do `TenantClock`, `client_name` = o da comanda ou `__('sales.walk_in_client_name')` quando vazio, chave já criada em `backend/lang/pt_BR/sales.php:7`; `service_name` = o de `TabClosingData`, já cortado em 60, `SealTab.php:69`; sem `MarkBookingRequestCompleted`; comissão só se há item de serviço e `staff_id`; ramo com agendamento: sincroniza `tabs.staff_id` com o do agendamento antes de selar), `B/Orchestrator/Tab/Actions/RecordTabLedger.php` (aceitar comanda sem agendamento; a base da comissão segue a soma dos itens `service`), `B/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php` (uma linha: repassar `tab_id`), `B/Orchestrator/Tab/Tests/Feature/CompleteThroughTabTest.php` (casos novos).
Regras: `OpenWalkInTab` só a dona (D10; barbeiro da equipe 403 `OWNER_REQUIRED`); `AddTabItem` e `RemoveTabItem` com a permissão provisória "dona qualquer; barbeiro só em comanda de agendamento próprio" (vira `AssertCanManageTab` na T7); toda escrita lê a comanda com `FindTab` `lock: true` em transação; `quantity` 1 a 99, serviço sempre 1; `charged_in_cents` do produto = preço unitário × quantidade. O ramo com agendamento do `CloseTab` não muda de resultado: a paridade da T4 segue verde sem tocar nas fixtures.
Não tocar: `Finance/*`, `Sales/*` além de `UpdateTabStaff` (se faltar mais, pare), `Catalog` além de `ShowActiveProduct`, `CompleteAppointmentController`, `frontend/`.
Testes exigidos (AAA): AC18 `WalkInTabTest::test_walk_in_without_client_uses_a_generic_name`; AC19 `::test_product_item_freezes_name_and_price`; AC20 `::test_inactive_or_foreign_product_is_refused`; AC21 `::test_closing_products_writes_revenue_without_commission`, `::test_walk_in_sale_shows_in_history_and_month_to_date`; AC22 `::test_commission_uses_only_service_items`; AC23 `CompleteThroughTabTest::test_completion_reuses_the_open_tab_with_products`; AC27 `WalkInTabTest::test_empty_tab_cannot_close`; ACN4 `CompleteThroughTabTest::test_reassigned_booking_pays_the_current_barber`; ACN5 `WalkInTabTest::test_walk_in_service_needs_a_barber_who_does_it`, `::test_foreign_staff_is_refused`; ACN6 `WalkInTabTest::test_walk_in_commission_shows_in_report_and_csv`; D10 `::test_team_barber_cannot_open_a_walk_in`. Os testes da T4, T4b e T5 seguem verdes.
Comandos: `cd backend && php artisan test --filter='WalkInTabTest|CompleteThroughTabTest|CompleteParityTest|QueryBudgetTest'`; pronto: `vendor/bin/pint --test && php artisan test`.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento: produto, serviço e profissional de outro tenant), G7 (o orçamento do AC16 segue ≤ 15 com o ramo novo), G8 (n.a.), G9, G10.

## T7 — API, permissões e lista (backend, ~1 dia) · ✅ (29/12, 476d418)
Da revisão da T6 (29/12, `07-revisao-tarefa-6.md` e `06-gates-tarefa-6.md`), **antes de expor as rotas**: (M6) em MySQL a trava em `tab_items` e `tab_payments` de comanda sem linhas pega o intervalo do índice e dois `AddTabItem` simultâneos em comandas novas podem dar deadlock (1213). Preferir travar itens e pagamentos só no `CloseTab` (o teste `CloseTabConcurrencyTest.php:98` muda junto; para isso esta tarefa pode tocar `Sales/Actions/FindTab.php`) e manter a trava da comanda como primeira leitura em `AddTabItem` e `RemoveTabItem` (`StoreTabItem.php:20` e `DeleteTabItem.php:20` conferem o status sem trava); repetir a transação só reduz o efeito. Sem MySQL na nuvem: deixar o roteiro de teste com duas conexões para o dono (dois `AddTabItem` em comandas novas, "Concluir" com `AddTabItem`, dois "Concluir" na mesma barbearia, `EXPLAIN` do índice). (M3, decidido pela rotina em 29/12, revisável) serviço somado a comanda de agendamento exige que o barbeiro atual do agendamento faça o serviço, com a mesma recusa do ACN5 (409 `STAFF_SERVICE_UNAVAILABLE`), com teste. Venda avulsa aberta num dia e fechada em outro: `tabs.date` fica no dia da abertura e a receita no dia do fechamento; a lista "fechadas da data" e a conferência de período ao reabrir usam a data do fechamento (`closed_at` no fuso do tenant), com teste.
Da revisão da T4 (24/12, `07-revisao-tarefa-4.md`): `CloseTab` e `ReopenTab` chamadas direto travam a comanda e depois o agendamento, o inverso do "Concluir"; as rotas novas devem travar primeiro o agendamento (M1).
Status: ✅ 29/12 (`476d418`; gates `06-gates-tarefa-7.md`, revisão `07-revisao-tarefa-7.md`)
D10, D11 e D12 decididos pelo dono em 2026-12-07: A, A, A. Esta tarefa expõe por HTTP o que T4 e T6 criaram; pagamentos ficam na T7b.
ACs literais:
- AC28: A dona age em qualquer comanda da unidade; o barbeiro da equipe só nas comandas ligadas a agendamento próprio (comanda de outro: 404 `TAB_NOT_FOUND`); venda avulsa só pela dona.
- AC29: `GET sales/tabs?status=open` devolve as abertas da unidade com o mesmo número de consultas com 1 ou 30 comandas.
- AC30: A dona reabre venda avulsa fechada: receita some, comanda volta a `open`; período fechado: 409 `PERIOD_CLOSED`. (Código real: `COMMISSION_PERIOD_CLOSED`.)
- AC13 (por API): Usuário do tenant A recebe 404 `TAB_NOT_FOUND` em `GET`, `POST items`, `POST payments`, `close` e `reopen` da comanda do tenant B. (`POST payments` entra neste teste na T7b.)
- **ACN7 (decidido pela rotina, revisável):** "agendamento próprio" é medido pelo `staff_id` **atual do agendamento**, não pelo da comanda (a reatribuição muda o primeiro, `ReassignBookingRequest.php:52`). Depois de reatribuído, o barbeiro antigo recebe 404 `TAB_NOT_FOUND` e o novo passa a ver a comanda.
- **ACN8 (decidido pela rotina, revisável):** `POST sales/tabs/from-booking/{id}` só abre comanda de atendimento **confirmado e de hoje** (senão 409 `INVALID_STATUS_TRANSITION`, a mesma condição do "Concluir", `ChangeBookingStatus.php:23-27, via MarkBookingRequestCompleted.php:21-28 desde a T11c`); barbeiro em atendimento alheio: 403 `BOOKING_FORBIDDEN` (reusa `B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:25-42`); chamado duas vezes devolve a mesma comanda.
Rotas desta tarefa (`auth:api` + `tenant`, prefixo `sales/tabs`, `whereNumber`): `GET /` (`status=open|closed`, `date` opcional; abertas vêm de qualquer data, fechadas da data pedida ou de hoje), `GET /{id}`, `POST /` (avulsa), `POST /from-booking/{bookingRequestId}`, `POST /{id}/items`, `DELETE /{id}/items/{itemId}`, `POST /{id}/close`, `POST /{id}/reopen`. Sucesso devolve o Data, sem envelope, como as rotas vizinhas.
Arquivos (criar): `B/Orchestrator/Tab/Actions/ListTabs.php`, `ShowTab.php`, `AssertCanManageTab.php` (dona: qualquer; barbeiro: só comanda com agendamento cujo `staff_id` atual é o dele, senão `TabNotFoundException`; avulsa: só dona), `OpenTabFromAgenda.php` (ACN8, depois chama `OpenTabForBooking`); `B/Orchestrator/Tab/Controllers/TabController.php`; `B/Orchestrator/Tab/Routes/api.php`; testes `B/Orchestrator/Tab/Tests/Feature/TabPermissionTest.php`, `TabApiIsolationTest.php`.
Editar: `backend/routes/api.php` (um `require` novo, como as linhas `:18-21`), `B/Orchestrator/Tab/Actions/AddTabItem.php` e `RemoveTabItem.php` (trocar a permissão provisória por `AssertCanManageTab`), `CloseTab.php` (chamado pela rota: `AssertCanManageTab`; pelo "Concluir" segue a permissão do `CompleteAppointment`), `ReopenTab.php` (venda avulsa: sem `ReopenBookingRequest`; período conferido com `AssertAppointmentNotInClosedPeriod->handle(0, data, tab_id)`, pois o 1º parâmetro é `int` e a busca usa o `tab_id` quando ele vem, `AssertAppointmentNotInClosedPeriod.php:14-21`), `BT/Feature/QueryBudgetTest.php` (lista), `ReopenThroughTabTest.php` (casos novos).
Regra da lista: o barbeiro da equipe recebe só as comandas de agendamento próprio (ACN7), resolvidas em lote (1 consulta a mais em `Schedule`, nunca uma por comanda).
Não tocar: `Sales/*`, `Finance/*`, `frontend/`, rotas `schedule/requests/*`, `CompleteAppointment.php`, `ReopenAppointment.php`.
Testes exigidos (AAA): AC28 `TabPermissionTest::test_team_barber_sees_only_own_booking_tabs` (lista, `GET {id}`, itens, fechar), `::test_walk_in_is_owner_only`; ACN7 `::test_reassigned_booking_tab_follows_the_current_barber`; ACN8 `::test_from_booking_opens_only_confirmed_appointments_of_today`, `::test_from_booking_twice_returns_the_same_tab`; AC29 `QueryBudgetTest::test_open_tabs_list_takes_the_same_queries_whatever_the_count` (1 e 30 comandas; como dona e como barbeiro); AC30 `ReopenThroughTabTest::test_walk_in_tab_reopens`, `::test_walk_in_in_closed_period_is_refused` (`COMMISSION_PERIOD_CLOSED`), `::test_team_barber_cannot_reopen_a_tab_by_route` (403 `OWNER_REQUIRED`); AC13 `TabApiIsolationTest::test_other_tenant_tab_is_not_found_on_every_endpoint` (provedor com todas as rotas desta tarefa que levam `{id}`); `POST sales/tabs/{id}/close` de comanda já fechada devolve 200 com a mesma comanda e 1 linha de receita (`TabPermissionTest::test_closing_twice_by_route_is_idempotent`). Sem login: 401 em todas (um caso no provedor).
Comandos: `cd backend && php artisan test --filter='TabPermissionTest|TabApiIsolationTest|ReopenThroughTabTest|QueryBudgetTest|CompleteParityTest'`; pronto: `vendor/bin/pint --test && php artisan test`.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento AC13; sem rota pública, sem `throttle` novo; a comanda não aparece na página pública, então não há cache público a invalidar: registrar), G7 (`QueryBudgetTest`), G8 (n.a.), G9, G10.

## T7b — Pagamentos, descarte e exportação (backend, ~1 dia) · ✅ (29/12, bc37ce7)
Da revisão da T7 (29/12, `07-revisao-tarefa-7.md`): (M1) `Orchestrator/Tab/Actions/ListTabs.php`, `CloseTab.php` e `ReopenTab.php` leem o model `Tab` direto; mover a leitura para Actions de `Sales` (hoje `Sales/Actions/ListTabs.php` filtra por `tabs.date` e ficou sem uso, como `Sales/Actions/ShowTab.php`): ajustar ou remover. (M4) as rotas novas de pagamento seguem a ordem de travas agendamento → comanda, como `close` e `reopen`. `OpenTabFromAgenda` devolve `OpenedTabData` (`->tab`), não o `TabData`. Barbeiro sem `see_prices` recebe os valores como `null` (middleware `RedactMoneyForStaff`): cobrir também nas rotas de pagamento.
Status: ✅ (29/12 18:45, `bc37ce7`; gates `06-gates-tarefa-7b.md`, revisão `07-revisao-tarefa-7b.md`)
ACs literais:
- AC24: Pagamento: `method` ∈ `cash`, `pix`, `card`; `card` exige `card_kind` (`credit`|`debit`) e `card_brand` da lista fixa (`visa`, `mastercard`, `elo`, `amex`, `hipercard`, `other`); os outros métodos recusam bandeira e tipo; valor > 0; senão 422.
- AC25: Pagamento dividido: 2 linhas somam e a comanda mostra o restante; fechar sem nenhum pagamento é permitido.
- AC26: Item e pagamento só mudam com a comanda `open`; fechada: 409 `TAB_CLOSED`.
- **ACN9 (descartar comanda aberta; decidido pela rotina, revisável):** a dona descarta uma comanda `open` (`DELETE sales/tabs/{id}`): somem a comanda, os itens e os pagamentos, e nenhuma linha de receita ou comissão existe ou muda; comanda `closed`: 409 `TAB_CLOSED` (reabra antes); barbeiro da equipe: 403 `OWNER_REQUIRED`. Fatos: "Nova venda" cria a comanda no primeiro toque (`POST sales/tabs`) e não há como desfazer; comanda de atendimento cancelado (pela equipe, pelo cliente ou por série: `CancelAppointmentByStaff.php:26-32`, `CancelAppointmentSeries.php:60-62`) ou de dia que passou não fecha nunca, porque `ChangeBookingStatus.php:23-27, via MarkBookingRequestCompleted.php:21-28 desde a T11c` recusa, e ficaria para sempre em "Abertas". Comanda aberta não tem linha no razão, então descartar não mexe em dinheiro.
- **ACN10 (decidido pela rotina, revisável):** fechar pela rota a comanda de um atendimento cancelado ou de outro dia devolve 409 `INVALID_STATUS_TRANSITION` e nada é gravado (já é o comportamento do `CloseTab`; falta o teste).
- **ACN11 (decidido pela rotina, revisável):** a exportação de dados da barbearia inclui as comandas com itens e pagamentos, só do tenant atual. Fato: ela lista cada conjunto de dados do tenant à mão (`B/Orchestrator/BarbershopAccount/Actions/ExportBarbershopData.php:67-85`) e hoje não traz `tabs`.
O 422 do AC24 nasce na validação de `RecordTabPaymentData` (regras condicionais), antes de `StoreTabPayment`, que só tem a guarda com `InvalidArgumentException` (nota da revisão de 07/12 na decisão 0012, seção 7).
Rotas novas: `POST sales/tabs/{id}/payments`, `DELETE sales/tabs/{id}/payments/{paymentId}`, `DELETE sales/tabs/{id}`.
Arquivos (criar): `B/Orchestrator/Tab/Actions/RecordTabPayment.php`, `RemoveTabPayment.php`, `DiscardTab.php`; `B/Orchestrator/Tab/Data/RecordTabPaymentData.php`; `B/Sales/Actions/DeleteTab.php` (só comanda `open`; itens e pagamentos saem pela cascata, migration `:37,56`), `B/Sales/Actions/ListAllTabs.php` (para a exportação; itens e pagamentos em lote); testes `B/Orchestrator/Tab/Tests/Feature/TabPaymentTest.php`, `DiscardTabTest.php`.
Editar: `TabController.php`, `B/Orchestrator/Tab/Routes/api.php`, `ExportBarbershopData.php` (chave `sales`), `B/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest.php` (caso novo), `TabApiIsolationTest.php` (rotas novas no provedor), `TabPermissionTest.php` (barbeiro registra pagamento só em comanda de agendamento próprio).
Não tocar: `Finance/*`, `Sales/*` além de `DeleteTab` e `ListAllTabs` (e de ajuste de validação em `StoreTabPayment` se o AC24 pedir), `frontend/`, rotas `schedule/requests/*`.
Testes exigidos (AAA): AC24 `TabPaymentTest::test_card_requires_kind_and_brand`, `::test_other_methods_refuse_brand`, `::test_amount_must_be_positive` (422 em cada, nada gravado); AC25 `::test_split_payment_and_close_without_payment` (`paid_in_cents` = soma; restante = `total_in_cents - paid_in_cents`; pagamento maior que o total é aceito, D11); AC26 `::test_closed_tab_refuses_changes` (item e pagamento, incluir e remover: 409 `TAB_CLOSED`, D12); ACN9 `DiscardTabTest::test_owner_discards_an_open_tab`, `::test_closed_tab_cannot_be_discarded`, `::test_team_barber_cannot_discard`, `::test_discarded_booking_tab_is_created_again_on_complete` (depois de descartar, o "Concluir" do atendimento funciona e grava 1 linha de cada); ACN10 `DiscardTabTest::test_tab_of_a_cancelled_or_past_booking_cannot_close`; ACN11 `BarbershopAccountTest::test_export_includes_the_tabs_of_this_barbershop_only`; AC13 provedor de `TabApiIsolationTest` com as 3 rotas novas.
Comandos: `cd backend && php artisan test --filter='TabPaymentTest|DiscardTabTest|TabApiIsolationTest|TabPermissionTest|BarbershopAccountTest'`; pronto: `vendor/bin/pint --test && php artisan test`.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento nas rotas novas e na exportação), G7 (sem lista nova: n.a. com esse motivo), G8 (n.a.), G9, G10.

## T8 — Front base e lista de comandas (frontend, ~1 dia) · ✅ (30/12, 6c4b671)
Da T7b (29/12): `POST sales/tabs/{id}/payments` responde 201 e `DELETE sales/tabs/{id}/payments/{paymentId}` 200, os dois com a comanda atualizada; `DELETE sales/tabs/{id}` responde 204 sem corpo. O valor do pagamento vai de 1 a 10.000.000 centavos (422 fora disso). Barbeiro sem `see_prices` recebe os valores como `null` também nessas rotas.
Da revisão da T6 (29/12, M4): o relatório de comissão do front não prevê linha sem agendamento (`frontend/src/Domain/Finance/Commission/commission.api.ts:59`, `CommissionReportPanel.vue:110`); a comissão de venda avulsa chega com `booking_request_id` nulo e `tab_id`. Ajustar o tipo e a tela nesta tarefa, com teste.
Status: ✅ (30/12, `6c4b671`; gates `06-gates-tarefa-8.md`, revisão `07-revisao-tarefa-8.md`)
Atenção: o menu do painel mudou com a 0014 e o frontend estava em edição em 24/12. Releia os arquivos citados antes de editar.
ACs literais:
- AC31: Lista de comandas: abas "Abertas" e "Fechadas hoje", estados carregando, vazio, erro, e ação "Nova venda".
- AC34 (parte): Todo texto novo vem de `i18n/pt-BR.ts`; a lista não tem rolagem horizontal em 375 px.
- **ACN12 (decidido pela rotina, revisável):** o item "Comandas" do menu e a rota da lista são só da dona (inclui o barbeiro individual); o barbeiro da equipe chega à comanda do próprio atendimento pelo botão da agenda (T10) e a rota `/painel/comandas/:id` não exige dona. Fato: venda avulsa é só da dona (D10) e as telas da dona são fechadas ao barbeiro (0008; guarda em `F/Domain/Identity/auth.guard.ts:48`).
Arquivos (criar): `F/Domain/Sales/tab.model.ts`, `tab.api.ts`, `tab.store.ts`, `TabListView.vue`, `F/Domain/Sales/__tests__/fakeSalesApi.ts`, `tab.api.test.ts`, `tab.store.test.ts`, `TabListView.test.ts`.
Editar: `F/router.ts` (rota `/painel/comandas` com `meta: { requiresAuth: true, requiresOwner: true }` e `/painel/comandas/:id(\\d+)` com `meta: { requiresAuth: true }`, junto das rotas do painel, `:52-123`; a segunda aponta para `TabView.vue` da T9: nesta tarefa use um componente provisório ou deixe só a primeira), `F/i18n/pt-BR.ts` (`sales.*` e os erros novos em `errors.api`), `F/types/apiErrorCode.ts` e `F/composables/useApiErrors.ts` (`TAB_NOT_FOUND`, `TAB_CLOSED`, `TAB_EMPTY`, `TAB_ITEM_NOT_FOUND`, `TAB_PAYMENT_NOT_FOUND`, `PRODUCT_NOT_FOUND`, se ainda não existirem), menu: `F/Dashboard/usePanelAccess.ts` (`PanelMoreItemName` e `usePanelMoreItems`, `:21-39`, visível com `isOwner`) e `F/Dashboard/PanelMoreSheet.vue` (`ICONS`, `:16`).
Componentes do DS: `BaseTabs`, `BaseCard`, `BaseButton`, `MetricCard` (todos em `F/components/ui/`). Nenhum componente novo de DS. "Nova venda" chama `POST sales/tabs` e navega para `/painel/comandas/:id`. "Fechadas hoje" usa `GET sales/tabs?status=closed` sem data.
Não tocar: `backend/`, `components/ui/*`, `Dashboard/DashboardView.vue` e `TodayAgendaCard.vue` (T10), `Domain/Finance/*`. Testes existentes do menu (`F/Dashboard/__tests__/PanelMoreSheet.test.ts`, `usePanelAccess.test.ts`, `PanelNav.test.ts`): se algum listar os itens à mão, acrescente só o item novo à lista esperada e diga no relatório.
Testes exigidos (AAA): AC31 `TabListView.test.ts` › `shows loading, empty, error and the list`, `switches between open and closed today`, `new sale opens the tab screen`; `tab.api.test.ts` › `maps the API payload to the model`; `tab.store.test.ts` › `loads open and closed tabs`; ACN12 `usePanelAccess.test.ts` › `shows the tabs entry only to the owner`; AC34 typecheck + grep de texto solto nos `.vue` do diff.
Comandos: `cd frontend && npx vitest run src/Domain/Sales src/Dashboard`; pronto: `npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.
Gates: G1 e G2 (n.a., sem PHP), G3, G4 (n.a.), G5, G6 (i18n), G7 (n.a., sem rota pública), G8 (smoke: dona em 375 px e desktop; barbeiro da equipe não vê o item), G9, G10.

## T9 — Tela da comanda (frontend, ~1 dia) · ✅ (30/12, 5c96d0d)
Da T8 (30/12): a rota `/painel/comandas/:id` hoje aponta para `F/Domain/Sales/TabPlaceholderView.vue` (`F/router.ts:104`); troque pela `TabView.vue` e apague o provisório e os textos dele. A store (`tab.store.ts`) já tem `clear()`, chamado na troca de unidade e no logout: se a T9 guardar a comanda aberta na store, inclua-a no `clear()`. Menores da revisão da T8 a fechar aqui: M5, teste da limpeza da store ao sair da conta (modelo `F/Domain/Cashier/__tests__/cashier.store.test.ts:56`); M4, a tela precisa permitir usar e descartar a comanda criada por "Nova venda". Toda ação com resposta atrasada segue o contador de envio de `TabListView.vue:27,56-78`.
Status: ✅ (30/12, `5c96d0d`; gates `06-gates-tarefa-9.md`, revisão `07-revisao-tarefa-9.md`: APROVADA, 2 ciclos de correção)
ACs literais:
- AC32: Tela da comanda: adicionar produto do catálogo, remover item, registrar pagamento (dinheiro, Pix, cartão com bandeira e tipo), ver total e restante, fechar; erros da API traduzidos.
- AC34 (parte): Todo texto novo vem de `i18n/pt-BR.ts`; a tela funciona em 375 px.
- ACN9 (parte de tela): a dona vê "Descartar comanda" na comanda `open`, com confirmação; ao descartar volta para a lista. O barbeiro da equipe não vê.
Arquivos (criar): `F/Domain/Sales/TabView.vue`, `TabItemRow.vue`, `TabPaymentForm.vue`, `ProductPicker.vue`, `F/Domain/Sales/__tests__/TabView.test.ts`.
Editar: `F/router.ts` (rota real para `TabView`), `F/Domain/Sales/tab.api.ts` e `tab.store.ts` (itens, pagamentos, fechar, reabrir, descartar), `F/i18n/pt-BR.ts`, `fakeSalesApi.ts`.
Produtos: a lista vem de `GET /api/products` (`B/Orchestrator/Catalog/Routes/api.php:9`), que devolve todos os produtos do painel (`ListCatalogProducts.php:11`) e pode ser lida pela equipe (`ProductsOwnerOnlyTest.php:18`); o seletor mostra só os ativos. Reuse o cliente que já existe em `F/Domain/Catalog/catalog.api.ts` e o tipo de `catalog.model.ts` (nomes das funções não verificados: confira; não duplique a chamada).
Comportamento: comanda `closed` mostra resumo, sem edição, e "Reabrir" só para a dona (D12: sem pagamento em comanda fechada); restante negativo não bloqueia (D11); comanda de agendamento mostra o item de serviço sem botão de remover; papel do usuário por `usePanelAccess().isOwner` (`F/Dashboard/usePanelAccess.ts:11`).
Componentes do DS: `BaseCard`, `BaseButton`, `TextField`, `SelectField` (bandeira), `ChoiceChips` (método e tipo), `MetricCard` (total e restante). Moeda por `utils/currency.ts`. Sem componente novo de DS.
Não tocar: `backend/`, `components/ui/*`, `Dashboard/*`, `Domain/Finance/*`, `Domain/Catalog/*` (só importar).
Testes exigidos (AAA, `TabView.test.ts`): AC32 `adds a product and shows the total`, `removes an item`, `records a split payment and shows what is left`, `card asks for brand and kind`, `closes the tab and shows the summary`, `shows the translated API error`, `closed tab has no edit controls`, `only the owner sees reopen`; ACN9 `owner discards an open tab after confirming`, `team barber has no discard`; AC34 typecheck + grep.
Comandos: `cd frontend && npx vitest run src/Domain/Sales`; pronto: `npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.
Gates: G3, G5, G6, G7 (n.a.), G8 (fluxo completo: Nova venda, 2 produtos, pagamento dividido, fechar, ver no histórico; descartar uma venda vazia; 375 px e desktop), G9, G10.

## T10 — Entrada pela agenda e fechamento da F2 (frontend + orquestrador, ~0,5 dia) · ✅ (30/12, `8d58f2a`)
Status: ✅
ACs literais:
- AC33: O "Concluir" da agenda segue em um toque: `DashboardView` não ganha passo nem tela; o novo botão "Comanda" é opcional e não é o caminho de concluir.
- AC34: Todo texto novo vem de `i18n/pt-BR.ts`; telas sem rolagem horizontal em 375 px.
- AC29 e AC16 seguem verdes na suíte completa.
- **ACN13 (decidido pela rotina, revisável):** o botão "Comanda" aparece só no cartão de atendimento **confirmado de hoje** da "Agenda de hoje" do painel; a agenda em grade (0007) não ganha o botão nesta fase. Fatos: o "Concluir" de um toque vive só nesse cartão (`F/Dashboard/TodayAgendaCard.vue:86-96`, tratado em `F/Dashboard/DashboardView.vue:133-137,245`); a folha de ações da grade não tem "Concluir" (busca por `complete` em `F/Domain/Schedule/AgendaActionSheet.vue`: nada); a API só abre comanda de confirmado de hoje (ACN8).
Arquivos (criar): `F/Domain/Sales/__tests__/AgendaTabEntry.test.ts`; `docs/planos/comanda/06-gates-tarefa-10.md` (orquestrador).
Editar: `F/Dashboard/TodayAgendaCard.vue` (botão secundário "Comanda", emite um evento novo; o botão e o evento de "Concluir" ficam como estão), `F/Dashboard/DashboardView.vue` (trata o evento: `POST sales/tabs/from-booking/{id}` e navega para `/painel/comandas/:id`; a função `complete`, `:133-141`, intocada), `F/Domain/Sales/tab.api.ts` (chamada `from-booking`), `F/i18n/pt-BR.ts`.
Não tocar: `agenda.store.ts`, `booking.api.ts` (`completeBookingRequest` e `undoCompletion` seguem), `AgendaGridView.vue`, `AgendaActionSheet.vue`, `backend/`.
Testes exigidos: AC33 `AgendaTabEntry.test.ts` › `opens the tab of today's appointment`, `does not show the button on completed or cancelled appointments`; `F/Dashboard/__tests__/DashboardView.test.ts` e `TodayAgendaCard.test.ts` existentes sem alterar asserts; suíte completa de backend e frontend. G8 no navegador (logins do `make seed`: `dona@cortefino.app`, `barbeiro@cortefino.app`): (1) barbeiro individual conclui em um toque e vê o mesmo valor; (2) dona abre "Comanda" de um atendimento, soma um produto, volta e conclui em um toque: receita serviço + produto no histórico, comissão só do serviço; (3) venda avulsa só de produto aparece no histórico; (4) reabrir; (5) barbeiro da equipe abre a comanda do próprio atendimento e não vê "Nova venda", "Reabrir" nem "Descartar"; (6) cancelar um atendimento com comanda aberta e descartar a comanda pela lista.
Comandos: backend `cd backend && vendor/bin/pint --test && php artisan test`; frontend `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.
Gates: G1 a G10 sobre a F2; G4 (`composer audit --no-dev`, `npm audit --omit=dev --audit-level=high`; só bloqueia se a fase adicionou dependência); G7 com k6 `loadtest/public.js` só se a stack estiver de pé (nenhuma rota pública foi tocada: `n.a.` com esse motivo); G8 com resultado anotado. MVP fechado aqui.

---

## F3 — Conta completa (depois do MVP)

## T11 — `Sales`: cortesia, desconto, valor e gorjeta (backend, ~1 dia) · ✅ (31/12, `2b6d168`)
Status: ✅ (gates em `06-gates-tarefa-11.md`, revisão em `07-revisao-tarefa-11.md`)
ACs literais:
- AC35 (parte `Sales`): Cortesia: item `is_courtesy` vale 0 cobrado e o preço de catálogo (`list_price_in_cents`) permanece.
- AC36: Desconto do item em valor (≤ valor do item) reduz o cobrado e a base da comissão.
- AC37 (parte `Sales`): Valor do item editável (≥ 0): fixa o cobrado e zera o desconto do item.
- AC38: Desconto da comanda em valor ou em porcentagem (inteiro 1 a 100, arredondamento meio para cima), repartido entre itens de serviço e produto com soma exata; maior que o subtotal: 422 `INVALID_DISCOUNT`.
- AC39 (parte `Sales`): Item `tip` não entra no subtotal da receita; `total` = receita + gorjeta.
Precisões (a spec deixa em aberto; decidido pela rotina, revisável): desconto do item maior que o valor do item: 422 `INVALID_DISCOUNT`; cortesia guarda o valor tirado em `discount_in_cents` (spec seção 5), e desfazer a cortesia devolve o cobrado anterior; o rateio do desconto da comanda usa `AllocateCents::proportional` com peso = `charged_in_cents` de cada item de serviço e produto (gorjeta fora) e é gravado em `tab_discount_share_in_cents` ao selar; desselar zera o rateio.
Estado de hoje a respeitar: `TabTotals::compute` hoje **limita** o desconto ao subtotal em vez de recusar (`B/Sales/Support/TabTotals.php:34`) e `SealTab` já devolve `revenue_in_cents` = subtotal − desconto (`SealTab.php:73`); a recusa do AC38 nasce em `ApplyTabDiscount`, e o limite de `TabTotals` fica como guarda.
Arquivos (criar): `B/Sales/Actions/ChangeTabItem.php`, `ApplyTabDiscount.php`; `B/Sales/Data/ChangeTabItemData.php`, `ApplyTabDiscountData.php`; `B/Sales/Exceptions/InvalidDiscountException.php`; teste `B/Sales/Tests/Feature/TabItemPricingTest.php`.
Editar: `B/Sales/Support/TabTotals.php` e `B/Sales/Actions/SealTab.php` (rateio do desconto da comanda, gorjeta separada; cada linha de `service_lines` de `TabClosingData` ganha `tab_discount_share_in_cents` e `is_courtesy`), `B/Sales/Actions/UnsealTab.php` (zerar o rateio), `B/Sales/Data/TabClosingData.php` (docblock).
Não tocar: `Finance/*`, `Orchestrator/*`, `frontend/`, migrations (as colunas já existem desde a T1, migration `:44-46`; se faltar coluna, pare).
Testes exigidos (AAA): AC35 `TabItemPricingTest::test_courtesy_zeroes_charge_and_keeps_list_price`, `::test_undoing_courtesy_restores_the_charge`; AC36 `::test_item_discount_reduces_charge_and_commission_base`, `::test_item_discount_above_the_item_is_refused`; AC37 `::test_edit_value_sets_charge_and_clears_discount`; AC38 `::test_tab_discount_split_sums_exactly`, `::test_percent_discount_rounds_half_up`, `::test_discount_above_subtotal_is_refused`; AC39 `::test_tip_stays_out_of_subtotal_and_adds_to_total`; comanda fechada recusa as duas Actions com `TAB_CLOSED` (`::test_closed_tab_refuses_pricing_changes`). Testes da F1 e F2 seguem verdes (`CompleteParityTest` sem alterar fixtures).
Comandos: `cd backend && php artisan test --filter='TabItemPricingTest|TabLifecycleTest|CompleteParityTest'`; pronto: `vendor/bin/pint --test && php artisan test`.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento: item de outro tenant, 404), G7 (n.a.), G8 (n.a.), G9, G10.

## T11c — Uma leitura a menos do agendamento no fechamento, folga no teto de 15 (backend, ~0,5 dia) · ✅ (01/01, `58ea4aa`)
Status: ✅ (01/01/2027, `58ea4aa`; gates em `06-gates-tarefa-11c.md`, revisão em `07-revisao-tarefa-11c.md`)
Projetada em 01/01/2027 (Fable). Tarefa de **custo, sem funcionalidade**: nenhuma resposta, nenhum erro e nenhuma linha gravada mudam. Existe porque o teto de 15 consultas do ADR 0004 trava a T12 (gate "fechamento de 20 itens ≤ 15"; com desconto da comanda o fechamento custa 16). O ADR **não muda**: a tarefa existe para caber nele. A saída escolhida é a (b) da 1ª pergunta de `docs/planos/README.md` ("Perguntas para o dono").

**O corte (único desta tarefa).** Dentro de `CloseTab::handle`, o agendamento é lido duas vezes pelo mesmo id (`tab.booking_request_id`, `B/Orchestrator/Tab/Actions/CloseTab.php:73`): uma leitura simples em `B/Schedule/Actions/MarkBookingRequestCompleted.php:25`, usada só para comparar a data em `:26`, e a leitura com trava de `B/Schedule/Actions/ChangeBookingStatus.php:22`, que confere o status (`:23`), grava (`:27`) e devolve o objeto (`:32`). A leitura simples sai: a data passa a ser conferida **na linha já lida com trava**, antes do `update`.
- `ChangeBookingStatus::handle` ganha um 4º parâmetro opcional, `?string $requiredDate = null`. Dentro da transação, depois do `?? throw` da `:22` e **antes** do `update` da `:27`: recusa com a mesma `InvalidStatusTransitionException` quando o status é diferente de `$from` **ou** quando `$requiredDate` veio e `$request->date !== $requiredDate` (a mesma comparação de hoje, `MarkBookingRequestCompleted.php:26`). Os outros quatro chamadores (`AcceptBookingRequest.php:13`, `CancelBookingRequest.php:15`, `RejectBookingRequest.php:14`, `ReopenBookingRequest.php:14`) não passam o parâmetro e não mudam.
- `MarkBookingRequestCompleted::handle` mantém assinatura e retorno (`BookingRequestIdData` → `BookingRequestData`, `:23`); o corpo vira uma chamada: `changeStatus->handle($id, Confirmed, Completed, $this->clock->today()->toDateString())`. Saem os `use` que sobrarem.
- Por que o resultado é o mesmo: inexistente ou de outro tenant segue `BookingRequestNotFoundException` (`ChangeBookingStatus.php:22`, o mesmo tipo da `MarkBookingRequestCompleted.php:25`); outro dia e status errado já lançam a **mesma** exceção hoje (`MarkBookingRequestCompleted.php:27`, `ChangeBookingStatus.php:24`), então a ordem entre as duas conferências não aparece para ninguém; o log de `ChangeBookingStatus.php:34` só sai no sucesso, como hoje.
- `CloseTab.php` **não é editado**: ele já usa o objeto devolvido (`:72-77`).

**Números esperados (contagem estática conferida no código em 01/01; base medida em `06-gates-tarefa-11c.md:11-16`, no commit `d470640`; o número depois do corte é previsão, a medir no G7).** Cenário do `QueryBudgetTest` (1 serviço + 19 produtos, sem regra de comissão, fuso fora do contexto; `BT/Feature/QueryBudgetTest.php:504-523`):
| Passo | Onde | Hoje | Depois |
|---|---|---|---|
| Comanda, itens e pagamentos com trava | `B/Sales/Actions/FindTab.php:24,27,30` | 3 | 3 |
| Agendamento, leitura simples | `MarkBookingRequestCompleted.php:25` | 1 | **0** |
| Fuso do tenant (só quando não está no contexto) | `B/Tenant/Context/TenantClock.php:33` | 1 | 1 |
| Agendamento com trava + `UPDATE` do status | `ChangeBookingStatus.php:22,27` | 2 | 2 |
| Rateio do desconto, em lote (**só com desconto da comanda**) | `B/Sales/Actions/SealTab.php:154` | 0 ou 1 | 0 ou 1 |
| `UPDATE` da comanda | `SealTab.php:168` | 1 | 1 |
| Receita (`updateOrCreate`: leitura + gravação) | `B/Finance/Actions/RecordServiceRevenue.php:20` | 2 | 2 |
| Percentual (regra do barbeiro, depois a geral) | `B/Finance/Actions/ResolveCommissionPercent.php:17,28` | 2 | 2 |
| Ajustes ativos | `B/Finance/Actions/ListActiveCommissionAdjustments.php:18` | 1 | 1 |
| Comissão (`updateOrCreate`: leitura + gravação) | `B/Finance/Actions/RecordCommissionEntry.php:32` | 2 | 2 |
| **Total sem desconto / com desconto** | | **15 / 16** | **14 / 15** |

**O que a folga resolve e o que não resolve (dito sem arredondar):**
- **0012 T12: destrava.** Sem desconto 14; com desconto 15, **no teto e sem folga**. Vale enquanto a T12 não acrescentar consulta ao `handle` (ela muda contas em memória no `RecordTabLedger`, não leituras).
- **0012 T13: NÃO destrava sozinha.** A conferência de período custa 2 consultas num fechamento comum e até 3 (errata na T13, abaixo): 14 + 2 = **16** sem desconto e 15 + 2 = **17** com desconto. A T13 continua acima do teto depois desta tarefa.
- **0015 T13 ("Concluir" com pagamento):** pelo plano dela, `CloseTab.php` não entra no diff (`docs/planos/caixa-diario/03-tarefas.md:598,620`), o pagamento é registrado **antes** e fora do `CloseTab::handle` (`:610-611`) e o gate de consultas é relativo, dinheiro = Pix + 1 (`:599`). Então ela não mexe no número que o `QueryBudgetTest` mede, e esta tarefa tira 1 consulta das duas pontas da comparação. De onde vem o "até 2 consultas ao fechamento" do painel: **não verificado**. Se o teto de 15 vale para a rota inteira é pergunta do dono ainda aberta (`docs/planos/README.md`, item "0012 T7 (técnica, baixa)"): esta tarefa não responde.

**Fora desta tarefa (e por quê):**
- **Trava descartada da rota** (`CloseTab.php:52`): a rota trava o agendamento e joga o objeto fora; depois `ChangeBookingStatus.php:22` trava de novo. Real, mas **não aparece** no número medido (`handleForUser` não é medido) e não destrava nenhum gate; para cortar seria preciso o `ChangeBookingStatus` aceitar uma linha já travada, o que mexe na garantia de que a trava e a conferência do status andam juntas. Fica.
- **Regras de comissão em lote** (`B/Finance/Actions/CalculateCommission.php:57-60`, uma chamada de `ResolveCommissionPercent` por serviço): não muda nada no cenário de 1 serviço que o teste mede (`CalculateCommission.php:45-46`), mexe na precedência barbeiro × geral (`ResolveCommissionPercent.php:17-36`) e em dinheiro. Não cabe em meio dia com a prova que pede. Tarefa própria.
- **`[DECIDIR D13]` O que falta para a T13 caber** (nenhuma opção é desta tarefa): (A) o dono sobe o teto (ADR, só ele); (B) tarefa própria no `Finance` que resolve o percentual em **uma** consulta em vez de duas no pior caso (`ResolveCommissionPercent.php:17,28`), −1 no cenário medido, com o risco de precedência acima; (C) a T13 conferir só o período pela data (1 consulta, `AssertAppointmentNotInClosedPeriod.php:30-34`) em vez da Action inteira, o que pede tocar `Finance/*`, hoje proibido na T13. Com B + C a conta prevista seria 13 + 1 = 14 sem desconto e 15 com desconto. Sem recomendação: depende de a entrada de comissão nunca existir no momento do fechamento (reabrir apaga a linha?), **não verificado**.

ACs literais:
- **ACN16 (comportamento inalterado; decidido pela rotina, revisável):** concluir um atendimento confirmado de hoje, pelo "Concluir" ou fechando a comanda, grava a mesma linha de receita e a mesma linha de comissão, devolve a mesma resposta e deixa o agendamento `completed` com `completed_at` preenchido, como antes desta tarefa. Atendimento inexistente ou de outro tenant: `BookingRequestNotFoundException` (404 `BOOKING_REQUEST_NOT_FOUND`). Atendimento de outro dia, ou que não está `confirmed`: `InvalidStatusTransitionException` (409 `INVALID_STATUS_TRANSITION`) e **nada gravado**: status e `completed_at` do agendamento iguais, comanda `open`, 0 linhas de receita e de comissão.
- **ACN17 (custo):** `CloseTab::handle` de uma comanda com agendamento lê `booking_requests` **exatamente 1 vez**, com trava, e faz **exatamente 1** `UPDATE` nela.
- **ACN18 (constância):** fechar custa o mesmo número de consultas com 2 e com 20 itens, sem desconto e com desconto da comanda; com desconto custa **exatamente 1** a mais que sem; os dois casos ficam ≤ 15 (ADR 0004).
- **ACN19 (os outros usos não mudam):** aceitar, recusar, cancelar e reabrir um atendimento continuam sem conferir a data (um atendimento de amanhã é aceito e cancelado como hoje).

Arquivos (criar): `B/Schedule/Tests/Feature/MarkBookingRequestCompletedTest.php`.
Editar: `B/Schedule/Actions/ChangeBookingStatus.php` (o parâmetro opcional e a conferência dentro da trava), `B/Schedule/Actions/MarkBookingRequestCompleted.php` (sai a leitura da `:25`), `BT/Feature/QueryBudgetTest.php` (**só acrescentar** os dois métodos abaixo, depois da `:546`; nenhum método, auxiliar ou assert existente muda).
Não tocar: `B/Orchestrator/Tab/Actions/CloseTab.php` (inclusive a `:52`), `B/Orchestrator/CompleteAppointment/*`, `B/Orchestrator/Tab/Tests/Support/LegacyCompletion.php` (cópia congelada; ela chama `markCompleted->handle($id)` na `:38`, por isso a assinatura fica), `CompleteParityTest.php` e o provedor `fixtures`, `Finance/*`, `Sales/*`, os outros chamadores de `ChangeBookingStatus`, `docs/adr/*`, migrations, `frontend/`. **Nenhum teste existente é alterado**: se algum precisar de assert diferente, é parada, não ajuste.

Testes exigidos (AAA):
- ACN16 `MarkBookingRequestCompletedTest::test_a_confirmed_appointment_of_today_is_completed` (status `completed`, `completed_at` preenchido, retorno com os mesmos campos do agendamento); `::test_an_appointment_of_another_day_is_refused_and_nothing_changes` (amanhã e ontem: `InvalidStatusTransitionException`; status e `completed_at` relidos do banco iguais); `::test_an_appointment_that_is_not_confirmed_is_refused` (pendente, concluído e cancelado, de hoje); `::test_a_missing_or_foreign_appointment_is_not_found` (id inexistente e id de outro tenant: `BookingRequestNotFoundException`; o do outro tenant segue `confirmed`). Base: `ScheduleFixtures` e `freezeMondayMorning` (`B/Schedule/Tests/Concerns/ScheduleFixtures.php:44,122`).
- ACN16, paridade (existentes, **sem alterar**): `CompleteParityTest` (24 casos do provedor e os três métodos das `:238,257,283`), `CompleteAppointmentTest` (amanhã e repetido 409, `:86-109`), `CompleteThroughTabTest` (`:122-134`), `CommissionOnCompleteTest`, `DiscardTabTest` (`:145`), `TabPermissionTest`, `CloseTabConcurrencyTest`, `TabPaymentCashierTest`, `LedgerConsumersParityTest`. **Aviso:** a paridade sozinha **não** guarda esta mudança, porque o caminho antigo congelado usa a mesma `MarkBookingRequestCompleted` (`LegacyCompletion.php:27,38`): os dois lados mudam juntos. Quem guarda são os testes diretos acima e os de 409 das rotas.
- ACN17 `MarkBookingRequestCompletedTest::test_completing_reads_the_appointment_once_with_the_lock` (gramática que escreve a trava como comentário, técnica de `B/Orchestrator/Tab/Tests/Feature/CloseTabConcurrencyTest.php:199-221`: entre as instruções em `booking_requests`, `assertSame` de 1 `select`, terminado na marca da trava, e 1 `update`) e `QueryBudgetTest::test_closing_a_tab_reads_the_appointment_once` (em volta de `CloseTab::handle`, como na `:514-516`, guardando o SQL: `assertSame(1, …)` para os `select` em `booking_requests` e `assertSame(1, …)` para os `update`).
- ACN18 `QueryBudgetTest::test_closing_costs_the_same_for_two_or_twenty_items_and_one_query_more_with_a_tab_discount`: quatro barbearias (slugs distintos, como na `:553`), comandas de `openTabWithProducts` com 1 e com 19 produtos (`:795-810`), duas delas com desconto de 10% aplicado no Arrange por `Domain\Sales\Actions\ApplyTabDiscount` (`B/Sales/Actions/ApplyTabDiscount.php:25`; campos de `ApplyTabDiscountData`: confira); cada fechamento medido com `forgetScopedInstances` antes, como na `:512`. Asserts, **comparando as contagens entre si** (lição da T11): `assertSame($plainTwo, $plainTwenty)`, `assertSame($discountedTwo, $discountedTwenty)`, `assertSame($plainTwenty + 1, $discountedTwenty)`, `assertLessThanOrEqual(15, $discountedTwenty)`, e a receita de cada fechamento (`revenue_in_cents`) para provar que o desconto entrou. Este é o primeiro teste que aplica o teto ao fechamento **com desconto** (`06-gates-tarefa-11c.md:18`). O número absoluto (14 e 15) **não** vira `assertSame` de propósito: a T13 soma consultas por decisão, e um número cravado viraria parada certa nela; o absoluto fica registrado no G7.
- ACN19 `MarkBookingRequestCompletedTest::test_other_status_changes_do_not_check_the_date` (atendimento de amanhã: `AcceptBookingRequest` aceita o pendente e `CancelBookingRequest` cancela o confirmado; assinaturas: confira). `CancelAppointmentTest` e `BookingRequestsTest` existentes sem alterar.
- `ArchitectureTest` verde (a mudança fica dentro de `Schedule`).
Comandos: `cd backend && php artisan test --filter='MarkBookingRequestCompletedTest|QueryBudgetTest|CompleteParityTest|CompleteAppointmentTest|CompleteThroughTabTest|CommissionOnCompleteTest|CloseTabConcurrencyTest|TabPaymentCashierTest|DiscardTabTest|TabPermissionTest|CancelAppointmentTest|BookingRequestsTest|ArchitectureTest'`; pronto: `vendor/bin/pint --test && php artisan test`. `git status --short` e `git diff --stat`: 1 arquivo criado e 3 editados.
Pare e avise (sem contornar) se: um teste existente pedir assert diferente; a paridade divergir em qualquer caso; for preciso tocar `CloseTab.php`, `Finance/*` ou `LegacyCompletion.php`; a contagem medida não for 14 sem desconto e 15 com (entregue a lista de instruções por passo em vez de ajustar o teste).
Riscos a saber antes de codar: (1) a conferência da data tem de ficar **dentro** da transação de `ChangeBookingStatus` e **antes** do `update`; fora dela, um chamador sem transação própria deixaria o agendamento `completed` e devolveria 409. (2) `today()` passa a ser calculado antes da leitura do agendamento: com o fuso fora do contexto, um id inexistente custa 1 consulta (`TenantClock.php:33`) antes do 404; a resposta é a mesma. (3) Em MySQL (REPEATABLE READ) a leitura simples que sai era a primeira leitura sem trava do `handle`; sem ela, as leituras sem trava seguintes (regras e ajustes de comissão) enxergam dado igual ou mais novo, nunca mais velho. Os testes rodam em SQLite e não exercitam isso: registrar no relatório, junto do roteiro `08-roteiro-mysql-travas.md`. (4) Com desconto a conta fica em 15 exatos: qualquer consulta nova no `handle` estoura o teto de novo.
Gates: G1, G2, G4 (n.a., sem dependência), G5 (cada ACN com o teste acima; para o ACN17, a prova de que o teste cai: devolver a leitura da `:25` e mostrar a falha), G6 (n.a.: nenhuma leitura ou escrita nova por tenant, a leitura que fica é a que já existia com `TenantScope`; o 404 de outro tenant está em `::test_a_missing_or_foreign_appointment_is_not_found`), G7 (`QueryBudgetTest`; anotar em `06-gates-tarefa-11c.md`, abaixo da base, as contagens medidas dos seis cenários da tabela da base: esperado 14, 14, 15, 15, 15, 15), G8 (n.a., sem tela), G9, G10.

## T12 — `Orchestrator/Tab`: conta completa (backend, ~1 dia) · ✅ (01/01, `8007757`)
Status: ✅
Depende da T11c (01/01): sem ela o gate G7 abaixo não fecha, porque o fechamento com desconto da comanda custa 16. Depois dela a previsão é 15 com desconto, **sem folga**: esta tarefa não pode acrescentar consulta ao `CloseTab::handle`.
ACs literais:
- AC37 (permissão): Só a dona altera valor, dá cortesia e desconto; barbeiro da equipe recebe 403 `OWNER_REQUIRED`.
- AC35 (comissão): O item em cortesia não entra na base da comissão (D2).
- AC39: Gorjeta: item `tip` fora da receita (D1); `total` da comanda = receita + gorjeta; sem comissão.
- AC40: Conta completa (serviço + produto, cortesia em um item, desconto de 10%, gorjeta, 2 pagamentos): soma dos itens = total; receita = itens cobrados sem gorjeta, menos o desconto; 0 centavo de diferença.
- **ACN14 (decidido pela rotina, revisável):** serviço em cortesia fica fora das `service_lines` mandadas ao cálculo da comissão quando há outro serviço cobrado na comanda. Fato: com vários serviços o percentual é a média ponderada pelo preço de catálogo de **todas** as linhas (`B/Finance/Actions/CalculateCommission.php:49-63`); deixar a linha da cortesia puxaria o percentual do serviço cobrado para cima ou para baixo. Se todos os serviços forem cortesia, as linhas vão como estão e a base é 0.
Arquivos (criar): `B/Orchestrator/Tab/Actions/ChangeTabItem.php`, `ApplyTabDiscount.php`; `B/Orchestrator/Tab/Data/ChangeTabItemData.php`, `ApplyTabDiscountData.php`; testes `B/Orchestrator/Tab/Tests/Feature/TabCommissionRulesTest.php`, `FullTabTest.php`.
Editar: `AddTabItem.php` (aceita `kind` `tip`: nome por `backend/lang/`, sem `ref_id`, valor informado ≥ 1), `RecordTabLedger.php` (receita = `revenue_in_cents` do fechamento; base da comissão = soma de `charged_in_cents − tab_discount_share_in_cents` dos serviços; ACN14; gorjeta fora), `TabPermissionTest.php` e `TabApiIsolationTest.php` (rotas novas), `Routes/api.php` (`PATCH sales/tabs/{id}/items/{itemId}`, `PUT sales/tabs/{id}/discount`), `TabController.php`.
Não tocar: `Finance/*` (a base já chega calculada), `Sales/*` (T11), `frontend/`.
Testes exigidos (AAA): AC37 `TabPermissionTest::test_team_barber_cannot_discount_courtesy_or_edit_value`; AC35 `TabCommissionRulesTest::test_courtesy_item_adds_no_commission_base`; ACN14 `::test_courtesy_service_does_not_change_the_percent_of_the_charged_one`; AC36 e AC38 na comissão `::test_item_and_tab_discounts_reduce_the_commission_base`; AC39 `::test_tip_stays_out_of_revenue_and_commission`; AC40 `FullTabTest::test_full_tab_adds_up_to_the_cent`; reabrir e fechar de novo a conta completa dá os mesmos números (`FullTabTest::test_reopen_and_close_again_gives_the_same_numbers`); AC13 nas rotas novas. Paridade da T4 (`CompleteParityTest`) segue verde sem alterar fixtures.
Comandos: `cd backend && php artisan test --filter='TabCommissionRulesTest|FullTabTest|TabPermissionTest|TabApiIsolationTest|CompleteParityTest|QueryBudgetTest'`; pronto: `vendor/bin/pint --test && php artisan test`.
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (`QueryBudgetTest` do fechamento de 20 itens segue ≤ 15), G8 (n.a.), G9, G10.

## T13 — Período fechado ao fechar a comanda, D8 (backend, ~0,5 dia) · ⛔
Status: ⛔ bloqueada pelo teto de 15 consultas do ADR 0004 (`[DECIDIR D13]`); só o dono destrava
Muda comportamento existente do "Concluir" (R5): registrar no relatório.
ACs literais:
- AC41: Fechar a comanda (inclusive pelo "Concluir") com período de comissão fechado que cobre a data: 409 `PERIOD_CLOSED`, nada gravado. (Código real: `COMMISSION_PERIOD_CLOSED`.)
Onde entra: em `CloseTab`, **depois** de `MarkBookingRequestCompleted` e antes de `SealTab` (a ordem de erros de hoje fica: permissão, só hoje e status, depois período), com `AssertAppointmentNotInClosedPeriod->handle(id do agendamento ou 0, data, tab_id)`. Com isso o `CloseTab` chega a 6 passos, o teto: qualquer passo a mais depois desta tarefa pede a revisão do desenho (R3). "Nada gravado" inclui o agendamento, que segue `confirmed`, e a comanda, que segue `open`.
Atenção ao orçamento (**errata de 01/01/2027**: o texto anterior dizia "até 2 consultas" e citava `:16-34`): a conferência custa **até 3** consultas (`B/Finance/Actions/AssertAppointmentNotInClosedPeriod.php:14-37`): a entrada de comissão (`:22`); o fechamento por id (`:24`), só quando a entrada tem `closing_id` (`:23`); e o `exists` do período que cobre a data (`:30-34`). Num fechamento comum (sem entrada com `closing_id`) são **2** (`:22` e `:30-34`). Hoje ela **não** roda no fechamento, só ao reabrir (`B/Orchestrator/Tab/Actions/ReopenTab.php:67`, `B/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:56`): é esta tarefa que a acrescenta. Conta prevista depois da T11c: 14 + 2 = **16** sem desconto e 15 + 2 = **17** com desconto da comanda, **acima do teto**. A T11c não basta para esta tarefa: ela segue travada até o `[DECIDIR D13]` da T11c ser resolvido. Rode `QueryBudgetTest::test_closing_a_twenty_item_tab_stays_within_budget`; se passar de 15, pare e avise (o teto é do ADR).
Arquivos (editar): `B/Orchestrator/Tab/Actions/CloseTab.php`; teste `B/Orchestrator/Tab/Tests/Feature/ClosedPeriodOnCloseTest.php` (novo).
Não tocar: `Finance/*`, `CompleteAppointment.php`, `frontend/`, testes existentes (se um teste existente concluir dentro de período fechado e passar a falhar, pare e avise: o ajuste do teste é decisão do dono).
Testes exigidos (AAA): AC41 `ClosedPeriodOnCloseTest::test_closing_in_a_closed_period_is_refused` (venda avulsa pela rota), `::test_complete_appointment_in_a_closed_period_is_refused` (409 `COMMISSION_PERIOD_CLOSED`; agendamento `confirmed`; comanda `open` ou inexistente; 0 linhas), `::test_reopened_period_allows_closing_again`.
Comandos: `cd backend && php artisan test --filter='ClosedPeriodOnCloseTest|CommissionOnCompleteTest|CompleteParityTest|QueryBudgetTest'`; pronto: `vendor/bin/pint --test && php artisan test`.
Gates: G1, G2, G4 (n.a.), G5, G6 (n.a.: sem leitura nova por tenant; o isolamento da trava já está em `TabLedgerTest`), G7 (`QueryBudgetTest`), G8 (n.a.), G9, G10.

## T14 — Front: controles da conta completa (frontend, ~1 dia) · ✅ (01/01, `440c9d8`)
Status: ✅
ACs literais:
- AC42: Item mostra cortesia, desconto e valor editável só para a dona; erro `PERIOD_CLOSED` aparece traduzido ao fechar e ao reabrir; barbeiro da equipe não vê esses controles.
- AC34 (parte): Todo texto novo vem de `i18n/pt-BR.ts`; 375 px sem rolagem horizontal.
- AC39 (parte de tela, sem AC de front na spec; decidido pela rotina, revisável): a tela tem "Adicionar gorjeta" (valor em reais), e a gorjeta aparece separada da receita no total.
O erro de período já tem código e texto no front (`F/types/apiErrorCode.ts:58`, `F/composables/useApiErrors.ts:55`, `F/i18n/pt-BR.ts:1136`): reuse. O texto de hoje fala em "atendimento"; se ficar estranho na venda avulsa, troque a redação dessa chave e confira que o teste de comissão que a usa segue verde.
Arquivos (criar): `F/Domain/Sales/TabDiscountForm.vue`, `TabItemEditor.vue`; casos novos em `F/Domain/Sales/__tests__/TabView.test.ts`.
Editar: `TabItemRow.vue`, `TabView.vue`, `tab.api.ts`, `tab.store.ts`, `fakeSalesApi.ts`, `F/i18n/pt-BR.ts`, `F/types/apiErrorCode.ts` e `F/composables/useApiErrors.ts` (`INVALID_DISCOUNT`). Papel do usuário por `usePanelAccess().isOwner` (`F/Dashboard/usePanelAccess.ts:11`).
Componentes do DS: `ToggleSwitch` (cortesia), `TextField`, `ChoiceChips` (valor ou %), `BaseButton`. Sem componente novo.
Não tocar: `backend/`, `components/ui/*`, `Dashboard/*`.
Testes exigidos (AAA): AC42 `owner sees courtesy, discount and edit controls`, `team barber does not`, `shows the closed period error on close and on reopen`, `shows the translated INVALID_DISCOUNT error`; AC39 `adds a tip and shows it apart from the revenue`; AC34 typecheck + grep.
Comandos: `cd frontend && npx vitest run src/Domain/Sales`; pronto: `npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.
Gates: G3, G5, G6, G7 (n.a.), G8 (conta completa em 375 px e desktop), G9, G10.

## T15 — Fechamento da F3 (orquestrador, ~0,5 dia) · ⛔
Status: ⛔ depende da T13 (travada) ou da decisão do dono de fechar a F3 sem ela; o AC40 ainda pede navegador, que a nuvem não tem
ACs literais:
- AC15 e AC16 seguem verdes (`ArchitectureTest`, `QueryBudgetTest`).
- AC1 a AC3 seguem verdes com as fixtures originais (paridade não regrediu).
- AC40 no navegador: a dona fecha uma conta com serviço, produto, cortesia, desconto de 10%, gorjeta e 2 formas de pagamento; total, receita e restante batem na tela e no histórico.
Arquivos: nenhum de código. Escreve `docs/planos/comanda/06-gates-tarefa-15.md`; atualiza `docs/planos/comanda/00-status.md`, decisão 0012 (seção 7 é do executor) e `docs/proximos-passos.md`.
Não tocar: código.
Testes exigidos: suíte completa de backend e frontend; passos do AC40 anotados (G8); `git diff` de `CompleteParityTest.php` desde a T4 sem mudança no provedor `fixtures`.
Comandos: `cd backend && vendor/bin/pint --test && php artisan test`; `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`; `composer audit --no-dev`; `npm audit --omit=dev --audit-level=high`.
Gates: G1 a G10 sobre a F3; G7 com k6 se a stack estiver de pé, senão "fechada com ressalva".

---

## Lacunas da concorrência (`docs/planos/concorrencia/01-lacunas.md`) e onde cada uma é tratada
| Lacuna | Linha | Onde |
|---|---|---|
| F36 Gorjeta | `:61` | T11, T12, T14 (fora da receita, D1; repasse ao profissional no módulo 9) |
| F37 Comanda → caixa → financeiro | `:66` | comanda → financeiro: T4, T6; caixa: fora (módulo 8) |
| F41 Comanda baixada não reabre | `:70` | por período: T4 (AC9), T7 (AC30), T13 (AC41) |
| F64 Encaixe criado pela comanda | `:104` | fora (spec, seção 3); o encaixe criado pelo painel (0011) conclui pela comanda: T4, caso 23 |
| F80 Comanda só de produtos | `:139` | T6 (AC21) |
| F81 Consumo do profissional | `:140` | fora (D9, módulo 9); só a coluna `customer_type` |
| F84 Cortesia | `:143` | T11, T12, T14 |
| F85 Abrir automática ou manual | `:144` | automática: T4; manual e cliente opcional: T6, T7, T10; nº de cartão: fora |
| F86 Produto "Para uso" e "Cortesia" | `:145` | cortesia em item de produto: T11; "Para uso": fora (módulo 10) |
| F87 Duas formas de pagamento | `:146` | T7b (AC25), T9 |
| F88 Editar valor unitário e comissão | `:147` | valor: T11, T12, T14; **comissão por item na comanda: fora**, vai ao módulo 9 (a spec não cita; registrado aqui) |
| F89 Desconto manual | `:148` | T11, T12, T14 |
| F95 Desconto por tipo de pagamento | `:163` | fora (spec, seção 3) |
| F98 Contas a receber por bandeira | `:166` | bandeira e tipo gravados: T7b; taxa e prazo: fora (módulo 11) |

## Fora do MVP acrescentado pela revisão
- Comanda aberta de atendimento cancelado ou de dia que passou: não vira venda avulsa sozinha; a dona descarta (ACN9) e, se vendeu produto, abre uma venda avulsa. Converter automaticamente fica para depois.
- Botão "Comanda" na agenda em grade (0007) e "Concluir" pela grade.
- Aviso na tela de reatribuição ou de cancelamento de que o atendimento tem comanda aberta.
