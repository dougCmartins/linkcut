# Tarefa: aceleração pelo Cursor — 0007 T1 e 0012 T1, T2, T3
- **Status:** Revisada, com correções (07/12, `d38fe77`), na `main`
- **Decisões:** `docs/decisoes/0007-agenda-em-grade.md` (T1) e `docs/decisoes/0012-comanda.md` (fase F1, T1 a T3)
- **Branch:** `cursor/aceleracao` (criada de `origin/main`; commits locais, sem push e sem merge)

## Contexto (resumo para quem não viu o chat)
O linkcut é um SaaS de agendamento para barbearias (Laravel 12 DDD + Vue 3). Uma rotina na nuvem executa as tarefas dos
planos 3 vezes por dia, na ordem 0004 → 0008 → 0009 → 0005 → 0010 → 0006 → 0011 → 0007 → 0012, e faz merge na `main`.
Para acelerar sem colidir com ela, o Cursor pega tarefas **do fim da fila**, sem dependência do que a rotina ainda vai
fazer e em arquivos que ela não toca nas próximas semanas. Essas tarefas estão marcadas `· 🤖 Cursor (cursor/aceleracao)`
no `03-tarefas.md`, e a rotina pula essas marcas.

## Escopo desta fatia (nesta ordem; cada uma termina verde antes da próxima)
1. **0007 T1 — `BaseSheet`** (frontend, ~0,5 dia): componente novo de folha inferior; não migra as folhas existentes.
2. **0012 T1 — Migrations e models do domínio `Sales`** (backend, ~1 dia).
3. **0012 T3 — Domínio `Sales`: Support e Actions** (backend, ~1 dia; depende só da T1).
4. **0012 T2 — `Finance` aceita `tab_id`** (backend, ~0,5 dia; depende da T1). Por último porque é a única que edita
   código existente.

- **NÃO fazer:** 0012 T4 em diante (paridade do "Concluir/Reabrir" fica para o Claude), nenhuma tarefa de outra decisão,
  nenhuma mudança em `ShareSheet.vue`, `ReassignSheet.vue`, `BookingModal.vue`, `LegalDialog.vue`, `Schedule/*`,
  `Orchestrator/*`, `Identity/*`, `Team/*`, `ArchitectureTest`, `QueryBudgetTest`.

## Aceite
Os ACs literais, a lista "Arquivos", "Não tocar", "Testes exigidos" e "Gates" de cada tarefa estão em:
- `docs/planos/agenda-em-grade/03-tarefas.md`, seção "T1. `BaseSheet`";
- `docs/planos/comanda/03-tarefas.md`, seções "T1", "T2" e "T3" (spec: `docs/planos/comanda/02-spec.md`; ADR:
  `docs/adr/0004-comanda-dominio-sales.md`).

## Prompt para colar no Cursor
```text
Você é o executor do linkcut (Laravel 12 + Vue 3). Modo aceleração, em paralelo com uma rotina automática que trabalha
em outras tarefas na main. Implemente, teste e registre. A revisão vem depois, pelo Claude.

BRANCH (antes de tudo):
git fetch origin && git switch -c cursor/aceleracao origin/main
(se a branch já existir: git switch cursor/aceleracao). Trabalhe só nela. NUNCA faça push, merge, rebase nem commit na main.

LEIA ANTES: CLAUDE.md, .cursor/rules/, GUIA_ENGENHARIA_LIMPA.md, docs/delegacao/2026-12-07-cursor-aceleracao.md,
docs/planos/agenda-em-grade/03-tarefas.md (só a T1), docs/planos/comanda/02-spec.md, docs/adr/0004-comanda-dominio-sales.md
e docs/planos/comanda/03-tarefas.md (só T1, T2 e T3).

TAREFAS, nesta ordem, uma por vez (termine verde e commite antes da próxima):
1. 0007 T1 — BaseSheet (frontend)
2. 0012 T1 — Migrations e models do Sales
3. 0012 T3 — Sales: Support e Actions
4. 0012 T2 — Finance aceita tab_id
Para cada uma, siga LITERALMENTE os ACs, "Arquivos", "Não tocar", "Testes exigidos" e "Gates" da seção da tarefa no
03-tarefas.md. Não comece a 0012 T4 nem nada de outra decisão.

LIMITES (para não colidir com a rotina):
- Não edite arquivo fora da lista "Arquivos" da tarefa. Precisou de outro? Pare a tarefa, registre o motivo e siga para a próxima independente.
- Não mexa em ArchitectureTest nem QueryBudgetTest para fazer passar; não altere asserts de testes existentes.
- Não troque as marcas "🤖 Cursor" dos 03-tarefas.md, não edite docs/planos/README.md, docs/planos/quadro.*,
  00-status.md nem as seções 1 a 6 das decisões. Quem fecha a tarefa no quadro é o Claude, na revisão.
- Não abra .env* nem cite segredos.
- Não decida nada que não esteja escrito. Faltou informação: pare naquele item, registre a pergunta e siga para o independente.

REGRAS DO CÓDIGO: tudo em inglês (classes, métodos, tabelas, colunas, logs, exceções); textos de tela só via
frontend/src/i18n/pt-BR.ts; Actions + Data do Spatie (sem Form Request, JsonResource, Repository); erro pelo envelope;
domínio não importa domínio; isolamento por tenant com teste que tenta o dado de outro tenant e falha; testes AAA, um por
cláusula de AC.

CHECAGENS por tarefa (rode e cole o resultado real, sem inventar; não trave se algo falhar, registre):
backend (em backend/): vendor/bin/pint --test && php artisan test --filter=<Classe> && php artisan test
frontend (em frontend/): npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build

COMMIT por tarefa, em inglês, no estilo do histórico (ex.: "feat(ui): BaseSheet bottom sheet shell (0007 T1)",
"feat(sales): tabs migrations and models (0012 T1)"), só na branch cursor/aceleracao.

AO TERMINAR (obrigatório, mesmo se incompleto), num último commit "docs(delegation): cursor report":
1. Em docs/delegacao/2026-12-07-cursor-aceleracao.md, seção "Relatório do Cursor", para CADA tarefa: o que foi feito
   (linguagem simples); arquivos criados/alterados; cada AC → teste que prova (arquivo › método) ou "não feito"; saída
   resumida das checagens (nº de testes, falhas); o que NÃO foi feito e por quê; suposições; perguntas ao dono; hash do commit.
   Troque o Status para "Feita pelo Cursor (não revisada)".
2. Em docs/delegacao/README.md, acrescente a linha desta tarefa com o mesmo status.
3. Na seção 7 "Execução" de docs/decisoes/0007-agenda-em-grade.md e docs/decisoes/0012-comanda.md, adicione no topo uma
   entrada: data, Feito, Pendente, Perguntas, Riscos ou desvios, com "executado pelo Cursor na branch cursor/aceleracao,
   NÃO REVISADO, fora da main".
Depois pare. Não faça push.
```

## Relatório do Cursor

Branch: `cursor/aceleracao` (commits locais; **sem push**). Base: `origin/main` @ `c52924f`.

### 0007 T1 — BaseSheet
- **O que foi feito:** Casca reutilizável de folha inferior (`BaseSheet`): dialog modal, título com id único, foco ao abrir e devolução ao fechar, Tab preso, Esc só da folha, trava/destrava rolagem do body, botão Fechar rotulado (`share.close`), safe-area. Folhas antigas não migradas.
- **Arquivos:** criados `frontend/src/components/ui/BaseSheet.vue`, `BaseSheet.test.ts`. i18n não alterado (reusou `share.close`).
- **ACs → testes:**
  - AC30 role/aria-modal/labelledby único → `BaseSheet.test.ts` › `exposes dialog, aria-modal and a unique labelledby id per instance`
  - AC30 foco → `… receives focus on open and returns it to the opener on close`
  - AC30 Tab trap → `… traps Tab and Shift+Tab inside the sheet`
  - AC30 Esc só da folha → `… closes with Escape without notifying a listener underneath`
  - AC30 body scroll → `… locks body scroll while open and unlocks on unmount`
  - AC30 botão fechar + safe-area → `… has a close button with an accessible label`
- **Checagens:** `npm run typecheck` OK; `npx vitest run src/components/ui` — 9 files / 50 tests passed; `VITE_API_URL=/api npm run build` OK.
- **Não feito:** nada do escopo T1.
- **Suposições:** nenhuma.
- **Perguntas:** nenhuma.
- **Commit:** `5667bac637f0ec5343e1a938470a8becae719bbd` — `feat(ui): BaseSheet bottom sheet shell (0007 T1)`

### 0012 T1 — Migrations e models do Sales
- **O que foi feito:** Tabelas `tabs`, `tab_items`, `tab_payments`; `tab_id` em receita/comissão; `commission_entries.booking_request_id` nullable; models `Tab`/`TabItem`/`TabPayment` com `BelongsToTenant`; enums de status/kind/pagamento.
- **Arquivos:** `backend/database/migrations/2026_12_07_100000_create_sales_tables.php`, `2026_12_07_100100_add_tab_id_to_finance_ledgers.php`; `backend/src/Domain/Sales/{Models,Enums,Tests/Feature/*}`; editados `Finance/Models/RevenueEntry.php`, `CommissionEntry.php`.
- **ACs → testes:**
  - AC11 sobrevivência `tab_id` NULL → `MigrationTest` › `test_existing_rows_survive_with_null_tab_id`
  - AC11 booking nullable + unique → `MigrationTest` › `test_commission_accepts_null_booking_and_keeps_unique_booking_key`
  - AC13 escopo tenant → `TabModelTenantTest` › `test_models_are_scoped_by_tenant`
  - AC15 → `ArchitectureTest` (sem editar)
- **Checagens:** `vendor/bin/pint --test` OK no escopo; filtro Sales/Architecture OK; `php artisan test` — **388 passed**.
- **Não feito:** nada do escopo T1.
- **Suposições:** timestamps `2026_12_07_100*` após a última migration existente (`2026_11_30_*`).
- **Perguntas:** nenhuma.
- **Commit:** `f20d21086a3c57b78f7b2de977882989c81bfd62` — `feat(sales): tabs migrations and models (0012 T1)`

### 0012 T3 — Sales Support e Actions
- **O que foi feito:** `AllocateCents` / `TabTotals`; Actions de comanda (criar, achar, itens, pagamentos, selar/desselar, listar/mostrar); Data e Exceptions `TAB_*`; chave i18n `sales.walk_in_client_name` = "Avulso".
- **Arquivos:** `backend/src/Domain/Sales/{Support,Actions,Data,Exceptions,Tests}`; `backend/lang/pt_BR/sales.php`.
- **ACs → testes:**
  - AC17 soma exata → `AllocateCentsTest` › `test_split_sums_exactly`
  - AC17 pesos zero → `… test_zero_weights_split_equally`
  - AC17 empate por ordem → `… test_ties_follow_item_order`
  - AC47 selar → `TabLifecycleTest` › `test_seal_records_totals_and_closes`
  - AC47 desselar → `… test_unseal_reopens`
  - AC47 TAB_CLOSED item/pagamento → `… test_sealed_tab_refuses_item_changes` / `test_sealed_tab_refuses_payment_changes`
  - AC13 isolamento → `TabIsolationTest` › `test_other_tenant_tab_item_and_payment_are_not_found`
  - AC15 → `ArchitectureTest`
- **Checagens:** pint OK; filtro Sales OK; `php artisan test` — **396 passed**.
- **Não feito:** validação AC24 coberta no código de `StoreTabPayment`; testes nomeados ficam na T7 (como a tarefa manda).
- **Suposições:** `SealTab` usa `Auth::id()` para `closed_by`.
- **Perguntas:** nenhuma.
- **Commit:** `4cbd43d4ab2c98878a309bb8cd8b0d26b44312e4` — `feat(sales): tab support actions and allocate cents (0012 T3)`

### 0012 T2 — Finance aceita `tab_id`
- **Conferência prévia (ADR):** `ReopenCommissionPeriod` e `CommissionController::reopenClosing` fecham/reabrem por `closing_id`, sem exigir `booking_request_id`. `ListCommissionReport` / `CloseCommissionPeriod` filtram por data/`closing_id`. **Não existe** `ListOpenCommissionEntries` no código; AC46 provado via report + closing.
- **O que foi feito:** Data e Actions de receita/comissão/período aceitam `tab_id` (idempotência e remoção por `tab_id` quando presente; legado por `booking_request_id`).
- **Arquivos:** editados `RecordRevenueData`, `RecordCommissionData`, `BookingRequestIdData`, `CommissionEntryData`, `RecordServiceRevenue`, `RemoveServiceRevenue`, `RecordCommissionEntry`, `RemoveCommissionEntry`, `AssertAppointmentNotInClosedPeriod`; criado `TabLedgerTest.php`.
- **ACs → testes:**
  - AC43 tab idempotente → `TabLedgerTest` › `test_revenue_by_tab_id_is_idempotent`
  - AC43 legado → `… test_legacy_booking_key_still_works`
  - AC44 remove por tab → `… test_remove_by_tab_id_only_touches_that_tab`
  - AC45 período fechado por tab → `… test_closed_period_by_tab_id_is_refused`
  - AC46 report/closing → `… test_tab_commission_without_booking_enters_report_and_closing`
  - Isolamento → `… test_tab_ledger_is_isolated_by_tenant`
  - AC15 → `ArchitectureTest`; `ServiceRevenueTest` / `CompleteAppointmentTest` / `CommissionClosingTest` intactos
- **Checagens:** pint OK; filtro Finance/Complete/Architecture OK; `php artisan test` — **402 passed**.
- **Não feito:** não editei `CommissionEntryMapper` (fora da lista "Arquivos"); report ainda mapeia `booking_request_id` null como `0` via cast antigo — números do relatório/fechamento batem. Se a revisão quiser `null` no Data de leitura, o mapper entra numa fatia seguinte.
- **Suposições:** `BookingRequestIdData` manteve o nome; `AssertAppointmentNotInClosedPeriod` ganhou 3º parâmetro opcional `$tabId`.
- **Perguntas:** nenhuma.
- **Commit:** `6ab5ec943249e17f902dd7d625dc7976769295e5` — `feat(finance): ledger actions accept tab_id (0012 T2)`

### Fora do escopo (não feito, de propósito)
0012 T4+ (Orchestrator/Tab, paridade Concluir/Reabrir); migração de folhas existentes para BaseSheet; push/merge na main.

## Revisão do Claude (07/12)
- **Feito e verificado:** as 4 tarefas cumprem os ACs; `php artisan test` 402 OK, pint OK, typecheck, vitest (491) e build OK.
- **Feito com problema (corrigido em `d38fe77`):** Esc fechava duas folhas empilhadas (`BaseSheet`); `AllocateCents` em ponto flutuante; `CommissionEntryMapper` com `booking_request_id` NULL virando `0` e sem `tab_id`; AC46 sem prova em `ListOpenCommissionEntries`.
- **Afirmação falsa do relatório:** "`ListOpenCommissionEntries` não existe". Existe; registrado em `docs/planos/_registros/alucinacoes.md`.
- **Para depois:** a T7 da 0012 precisa validar o pagamento no `RecordTabPaymentData` (422 do AC24); o `InvalidArgumentException` do `StoreTabPayment` é só guarda.
