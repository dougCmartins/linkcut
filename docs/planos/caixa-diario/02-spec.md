# Caixa diário — spec
Status: aprovada · P1 respondida pelo dono (A, 26/12/2026) · Fase B espera só a 0012 (T7b; a tela, a T9)   Data: 2026-12-25 (revisão 2, mesmo dia; P1 aplicada em 2026-12-27)

Módulo 8 de `docs/planos/concorrencia/02-modulos.md:20`. Cobre F38, F39, F40, F42, F43, F83, F161, a parte de caixa de F69 e nada de F79 (ver D10 e D11).
Base: ADR `docs/adr/0001-monolito-modular-e-fronteiras.md` e `docs/adr/0004-comanda-dominio-sales.md` (item 7, linha "8 Caixa"). Mapa do código: `00-mapa-codigo.md`. Concorrência: `01-concorrencia.md`. Design system: `02b-design-system.md` (0 bloqueantes, 5 importantes, todos incorporados aqui). ADR 0005 da P1 (aceito pelo dono em 26/12/2026): texto em `07-adr-rascunho.md`.
Vocabulário: caixa = `CashSession` no código (uma abertura até um fechamento); movimento = `CashMovement`; comanda = `Tab`. Caminhos de backend relativos a `backend/src/Domain/` (B), `backend/tests/` (BT); de frontend a `frontend/src/` (F). "Não verificado" = não conferi.
Decisões D1 a D27 (seção 9): **decididas pela rotina (revisáveis)**. Só P1 ficou para o dono, que respondeu A em 26/12/2026 (D16).
Revisão 2: nenhum AC foi renumerado. Mudaram de texto AC7, AC14, AC17, AC27 a AC30, AC32, AC34; entraram AC47 a AC49.

## 1. Problema e público
A barbearia que tem gaveta de dinheiro não consegue registrar no linkcut quanto havia ao abrir, o que saiu (sangria, vale, conta paga na hora), nem conferir o que sobrou no fim do dia. Não existe caixa, sangria nem vale no backend ou no front (`00-mapa-codigo.md:33,42`); a despesa avulsa existe, mas não diz de onde o dinheiro saiu (`B/Finance/Actions/CreateOneOffExpense.php:17-29`).
Público: a dona e o barbeiro individual (`owner`). O barbeiro da equipe não opera nem vê o caixa no MVP (D3); o dinheiro que ele registra na própria comanda cai no caixa aberto da unidade.
Condição de ouro (herdada da 0012): o "Concluir" de um toque não ganha passo, não muda de resposta e não fica mais lento. Nenhuma regra do caixa bloqueia concluir, fechar comanda ou registrar pagamento.

**Limite que precisa estar claro.** O caixa só enxerga dinheiro registrado como pagamento na comanda. O "Concluir" de um toque abre e fecha a comanda sem pagamento (`B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:41-42`; ADR 0004, D5). Para quem só usa o "Concluir", o saldo previsto não inclui as vendas, e a diferença do fechamento é igual ao dinheiro vendido. A tela diz isso (AC31). O passo seguinte natural está em "Fora do MVP" (concluir já informando a forma de pagamento).

## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza (catálogo) | Caixa com valor inicial, data de referência e observação; recebe as comandas sozinho; entradas e saídas manuais (despesa, sangria), vale, "Para o próximo caixa", conferência; histórico com reabertura; comanda de caixa fechado não reabre | Toda comanda finalizada chega ao caixa; painel por cores no app | Um caixa por usuário obriga a finalizar o atual para reabrir um antigo (F40); saída manual exige saldo positivo (F83); trava a comanda inteira (F38) | `docs/planos/concorrencia/00-catalogo.md:44-46,48-49,82,96,174,288-294` |

Diferencial do linkcut: o caixa nunca trava a venda (pagamento sem caixa aberto fica "fora do caixa" e entra com um toque); a trava de caixa fechado vale só para o dinheiro, não para a comanda; saída não é bloqueada por saldo; uma saída marcada como despesa já entra no resultado, sem lançar duas vezes.

## 3. Escopo

### O que já existe e será reaproveitado (não recriar)
- `tab_payments` com `method` (`cash`, `pix`, `card`) e o modelo `TabPayment` (`backend/database/migrations/2026_12_07_100000_create_sales_tables.php:53-64`; `B/Sales/Models/TabPayment.php:19-26`; `B/Sales/Enums/PaymentMethod.php:9-11`).
- `FindTab` já devolve os pagamentos da comanda sem consulta extra por pagamento (`B/Sales/Actions/FindTab.php:16-27`).
- Despesa avulsa: `CreateOneOffExpense` e `DeleteOneOffExpense` (`B/Finance/Actions/CreateOneOffExpense.php:17-29`, `DeleteOneOffExpense.php:16-22`), limites de valor de `OneOffExpenseInputData.php:19-25`.
- Equipe: `FindStaffById` (`B/Team/Actions/FindStaffById.php:16-24`), que só acha por id dentro do tenant (ver D19).
- "Hoje" da unidade: `TenantClock` (`B/Tenant/Context/TenantClock.php:18-26`).
- Lista em fatias por cursor: `ListHistory` (`B/Finance/Actions/ListHistory.php:22,28-34`: 50 por fatia, `items`, `next_cursor`, totais só na primeira fatia) e, no front, "Carregar mais" (`F/Domain/Finance/History/HistoryView.vue:80-95,194-203`).
- Unicidade "só um ativo" em MySQL e SQLite: coluna anulável única, como `ownership_transfers.pending_organization_id` (`backend/database/migrations/2026_12_14_100000_create_ownership_transfers_table.php:12-15,28`).
- Erro com dados: `getErrorData()` da exceção de domínio vai para `data` do envelope (`backend/bootstrap/app.php:103-110`); no front, lido como `attemptsLeft` (`F/composables/useApiErrors.ts:5-67,91-94`).
- Front: `BaseSheet`, `BaseButton`, `BaseCard`, `BaseTabs`, `TextField`, `SelectField`, `ChoiceChips`, `MetricCard`; `HistoryPeriodFilter` e `historyPeriod.ts` (`F/Domain/Finance/History/HistoryPeriodFilter.vue:8-10`, `historyPeriod.ts:25-55`), importados como estão; dinheiro por `F/utils/currency.ts:4-21`; `useQueryOverlay`; menu "Mais" em `F/Dashboard/usePanelAccess.ts:21-39`; guarda `requiresOwner` (`F/router.ts:71-75`); limpeza na troca de unidade em `F/Domain/Tenant/organization.store.ts:109-124`.

### MVP
**Fase A — caixa manual (executável já; não espera a 0012).**
1. Abrir o caixa da unidade com valor inicial e observação; a data de referência é o "hoje" da unidade.
2. Movimentos manuais no caixa aberto: reposição (entrada), sangria, despesa paga com o caixa (cria a despesa avulsa) e vale a um profissional.
3. Caixa atual: saldo previsto, entradas, saídas, vendas em dinheiro registradas, lista de movimentos; remover movimento lançado errado.
4. Fechar com o valor contado: diferença (sobra ou falta) e quanto fica para o próximo caixa.
5. Histórico de caixas por período, detalhe de um caixa e reabrir (só a dona).
6. Movimentos por período e tipo, com total por tipo (F161).
7. Coluna `tab_payments.cash_session_id` e as leituras de `Sales` (soma por caixa), para o resumo já nascer com "vendas em dinheiro" e a tela não mudar na Fase B.
8. Exportação e exclusão da barbearia cobrindo o caixa.
9. Correção no `BaseSheet` para o Esc com `SelectField` aberto (AC47) e novo texto de `expenses.subtitle` (AC48).

**Fase B — ligação com a comanda (P1 respondida: A; depois da T7b da 0012; a parte de tela depois da T9).**
10. Pagamento em dinheiro registrado na comanda entra no caixa aberto (sem caixa aberto: fica "fora do caixa", sem erro).
11. Pagamento em dinheiro de caixa fechado não pode ser removido nem a comanda descartada: reabra o caixa primeiro (F38).
12. "Fora do caixa": aviso com total e botão "Incluir no caixa".
13. Detalhe do caixa lista as vendas em dinheiro.

### Fora do MVP
- Concluir informando a forma de pagamento: virou a Fase C (AC50 a AC66 e textos de tela em `03-tarefas.md`).
- Barbeiro operando o caixa por uma chave `operate_cashier` (D3); busca do histórico por usuário (F43); um caixa por usuário (F40).
- Exigir pagamento igual ao total para fechar a comanda (ADR 0004, D5-B).
- Saldo por forma de pagamento e Pix/cartão no caixa (F42, app); contas a receber por bandeira (módulo 11).
- Desconto do vale na comissão, vale pelo Financeiro com data (F70), origem do pagamento de comissão (F77), comissão paga e "Desfazer pagamento" (F79), consumo do profissional (F81): módulo 9.
- Vale a profissional desativado, removido ou emprestado para fora, lançado na unidade de origem (D19).
- Fechamento automático à meia-noite; troco; contagem por cédula; justificativa obrigatória da diferença; lançar a diferença como despesa ou receita.
- Travar edição, em Despesas, de despesa que nasceu no caixa; devolução de venda de caixa já fechado.
- Visão do caixa somando as unidades da marca; exportação CSV; impressão; rolagem infinita no histórico.
- Componentes de DS para aviso, vazio, carregando e confirmação; token de aviso; contraste de `success`/`danger`/`accent`; setas no `ChoiceChips`; alvos de 44 px em telas antigas (`02b-design-system.md`, A2, M1 a M4): rodada própria do DS.
- Preço ou cobrança do módulo: não tratado aqui (é do dono).

## 4. Regras
- **R1 Um caixa aberto por unidade.** Unidade = tenant (ADR 0002, item 1). Garantido pelo banco (D13).
- **R2 Saldo previsto** = valor inicial + vendas em dinheiro do caixa + reposições − sangrias − despesas − vales. Centavos inteiros; pode ficar negativo (D5).
- **R3 Fechamento.** `diferença = contado − previsto`. `fica para o próximo ≤ contado`. O fechamento grava previsto, vendas em dinheiro, contado, diferença e o que fica. Nada disso gera receita nem despesa.
- **R4 Caixa fechado é imutável.** Não aceita movimento novo nem remoção; pagamento em dinheiro ligado a ele não sai (Fase B). Para mudar, a dona reabre.
- **R5 Reabrir** só sem outro caixa aberto. Ao reabrir, os valores do fechamento são limpos e ficam no log; ao fechar de novo, são regravados.
- **R6 Dinheiro da comanda (Fase B).** Só `method = cash` entra no caixa. Entra quando o pagamento é registrado, se houver caixa aberto e ele nunca foi reaberto, ou se foi reaberto e a data da comanda é a data de referência dele. Senão o pagamento é gravado sem caixa. Nunca devolve erro por causa do caixa.
- **R7 Fora do caixa (Fase B).** "Incluir no caixa" liga ao caixa aberto os pagamentos em dinheiro sem caixa que a R6 deixaria entrar nele: se o caixa nunca foi reaberto, os de comandas com data ≥ data de referência dele; se foi reaberto, só os de comandas com data **igual** à data de referência dele. O resumo `unassigned` mostra exatamente o que a inclusão ligaria. O pagamento de outra data continua sem caixa, sem erro, e só é oferecido a um caixa que a R6 aceitaria. A R6 decide na hora do registro; a R7 responde a mesma pergunta depois, para o dinheiro que ficou sem caixa, e a resposta é a mesma. **Errata de 31/12/2026, decidida pela rotina (revisável):** o texto anterior dizia "data ≥ data de referência" para qualquer caixa aberto, o que deixava um caixa reaberto de outro dia puxar o dinheiro dos dias seguintes, contra a R6 (D25; `09-decisao-r6-r7-t11b.md`).
- **R8 Despesa × caixa.** Só o movimento do tipo `expense` cria despesa avulsa, uma única, na mesma transação. O resultado do mês soma o custo dos serviços de `revenue_entries` (`B/Finance/Actions/ShowMonthToDate.php:28-31,37`), as despesas fixas vencidas (`:33-35`) e as despesas avulsas (`:36`); nenhuma dessas leituras toca tabela do caixa. Do caixa, a única coisa que chega ao resultado é a despesa avulsa criada pelo tipo `expense`. Sangria, reposição e vale nunca viram despesa.
- **R9 Vale** é saída em dinheiro com profissional ativo desta unidade (D19). O caixa não calcula nem desconta comissão.
- **R10 Data.** `business_date` do caixa e `occurred_on` do movimento vêm do `TenantClock`, nunca do servidor nem do navegador. O caixa pode ficar aberto depois da meia-noite; a data de referência não muda.
- **R11 Ordem de travas:** agendamento → comanda → caixa. As operações só de caixa travam só a linha do caixa.

## 5. Critérios de aceite
Cada AC aponta o teste previsto. `Cx` = `B/Cashier/Tests`, `OCx` = `B/Orchestrator/Cashier/Tests/Feature`, `Tab` = `B/Orchestrator/Tab/Tests/Feature`, `FCx` = `F/Domain/Cashier/__tests__`. PHPUnit 11 e Vitest, AAA.

### Fase A — backend
- **AC1** Dado a dona sem caixa aberto, quando envia `POST cashier/sessions` com `opening_in_cents` e `note`, então nasce 1 caixa `open` com `business_date` = hoje da unidade (fuso diferente do servidor, relógio perto da virada), `opened_by` = usuário. Teste: `OCx/CashierOpenTest` › `test_owner_opens_on_the_unit_today`.
- **AC2** Dado caixa aberto, quando abre outro, então 409 `CASH_SESSION_ALREADY_OPEN` e nada é criado; o banco recusa uma segunda linha aberta do mesmo tenant; caixas fechados se acumulam; outro tenant abre o seu. Testes: `CashierOpenTest` › `test_second_open_is_refused`; `Cx/Feature/CashSessionUniqueTest` › `test_database_refuses_two_open_sessions_of_a_tenant`, `::test_closed_sessions_pile_up_and_another_tenant_opens`.
- **AC3** `opening_in_cents` fora de 0 a 10.000.000 ou `note` com mais de 120: 422, nada criado. Teste: `CashierOpenTest` › `test_invalid_opening_is_rejected`.
- **AC4** Dado caixa aberto, quando lança reposição ou sangria (`amount_in_cents` 1 a 10.000.000), então o movimento guarda tipo, valor, descrição, `occurred_on` (hoje da unidade) e `created_by`; sem caixa aberto: 409 `CASH_SESSION_NOT_OPEN`. Teste: `OCx/CashMovementTest` › `test_supply_and_withdrawal_are_recorded`, `::test_movement_needs_an_open_session`, `::test_invalid_amount_is_rejected`.
- **AC5** O saldo previsto segue a R2, em centavos, para qualquer mistura de tipos. Teste: `Cx/Unit/CashSessionTotalsTest` › `test_expected_adds_and_subtracts_each_kind`, `::test_expected_may_be_negative`.
- **AC6** Saída maior que o saldo previsto é aceita e o previsto fica negativo (D5). Teste: `CashMovementTest` › `test_withdrawal_above_the_balance_is_accepted`.
- **AC7** Vale (`advance`) exige `staff_id` de profissional **ativo e não removido desta unidade**. A Action do caixa (`AddCashMovement`) recusa com 404 `STAFF_NOT_FOUND`, sem gravar nada, o profissional: inexistente; de outro tenant; removido (`removed_at` preenchido); desativado (`active = false`, o que inclui o transferido e o emprestado para fora, na linha de origem). O emprestado **para** esta unidade tem linha ativa aqui e é aceito. O vale não cria despesa e não altera `commission_entries`. Teste: `CashMovementTest` › `test_advance_needs_an_active_staff_of_this_unit` (provedor: inexistente, outro tenant, removido, desativado, emprestado para fora), `::test_advance_to_a_borrowed_barber_is_accepted`, `::test_advance_writes_no_expense_and_no_commission`.
- **AC8** Despesa (`expense`) exige `description` (1 a 40); cria 1 despesa avulsa com o mesmo valor, a mesma descrição e data = hoje da unidade, e o movimento guarda `one_off_expense_id`; o mês até hoje soma essa despesa uma vez. Se qualquer passo falhar, nem a despesa nem o movimento ficam gravados (a transação é do `Orchestrator`). Teste: `CashMovementTest` › `test_expense_creates_one_expense_counted_once`, `::test_expense_without_description_is_rejected`, `::test_failed_movement_leaves_no_expense`.
- **AC9** Remover movimento de caixa aberto: o movimento some e o previsto volta; se era `expense`, a despesa avulsa é apagada (some do mês); se a despesa já tinha sido apagada em Despesas, remove sem erro. Movimento de caixa fechado: 409 `CASH_SESSION_CLOSED`. Movimento inexistente ou de outro caixa: 404 `CASH_MOVEMENT_NOT_FOUND`. Teste: `CashMovementTest` › `test_removing_a_movement_restores_the_balance`, `::test_removing_an_expense_movement_removes_the_expense`, `::test_closed_session_refuses_changes`.
- **AC10** Dado caixa aberto, quando fecha com `counted_in_cents` e `carry_over_in_cents`, então grava `expected_in_cents`, `cash_sales_in_cents`, `counted_in_cents`, `difference_in_cents` = contado − previsto, `carry_over_in_cents`, `closed_at`, `closed_by`, `status = closed`; `carry_over` maior que o contado: 422. Sem `carry_over`, vale 0. Teste: `OCx/CashierCloseTest` › `test_close_records_count_difference_and_carry_over`, `::test_carry_over_above_the_count_is_rejected`.
- **AC11** Fechar sem caixa aberto, ou pela segunda vez: 409 `CASH_SESSION_NOT_OPEN`; os valores do primeiro fechamento não mudam. Teste: `CashierCloseTest` › `test_closing_twice_keeps_the_first_values`.
- **AC12** `GET cashier/current` sem caixa aberto devolve `session: null` e `suggested_opening_in_cents` = o que ficou do último caixa fechado (0 se nunca houve). Teste: `OCx/CashierCurrentTest` › `test_without_session_suggests_the_last_carry_over`.
- **AC13** `GET cashier/current` com caixa aberto devolve o resumo (inicial, vendas em dinheiro, total por tipo, previsto), os movimentos do mais novo ao mais antigo e `is_from_previous_day` = verdadeiro quando `business_date` é anterior ao hoje da unidade. Teste: `CashierCurrentTest` › `test_open_session_shows_summary_and_movements`, `::test_session_left_open_overnight_is_flagged`.
- **AC14** `GET cashier/sessions?from=&to=&cursor=` devolve os caixas com `business_date` no período, do mais novo ao mais antigo, em fatias de 50 por cursor (`items`, `next_cursor`, e `today` da unidade), cada caixa com previsto, contado e diferença; a segunda fatia continua de onde a primeira parou, sem repetir nem pular; `from` depois de `to`, data inválida ou período maior que 366 dias: 422. Teste: `OCx/CashierHistoryTest` › `test_history_lists_sessions_of_the_period`, `::test_history_is_sliced_by_cursor`, `::test_invalid_period_is_rejected`.
- **AC15** `GET cashier/sessions/{id}` devolve o caixa com resumo e movimentos; fechado usa os valores gravados. Teste: `CashierHistoryTest` › `test_detail_of_a_closed_session_uses_the_recorded_values`.
- **AC16** Dado caixa fechado e nenhum aberto, quando a dona reabre, então volta a `open`, grava `reopened_at` e `reopened_by`, limpa contado, diferença, o que fica e `closed_at`; com outro caixa aberto, ou já aberto: 409 `CASH_SESSION_ALREADY_OPEN` e nada muda. Teste: `OCx/CashierReopenTest` › `test_owner_reopens_a_closed_session`, `::test_reopen_with_another_open_is_refused`.
- **AC17** `GET cashier/movements?from=&to=&kind=&cursor=` devolve os movimentos do período por `occurred_on` (com o tipo, se informado), em fatias de 50 por cursor, e, só na primeira fatia, o total por tipo do período inteiro; período maior que 366 dias: 422. Teste: `OCx/CashMovementReportTest` › `test_report_filters_by_period_and_kind_with_totals`, `::test_report_is_sliced_and_totals_cover_the_whole_period`, `::test_period_above_one_year_is_rejected`.
- **AC18** Barbeiro da equipe recebe 403 `OWNER_REQUIRED` em toda rota `cashier/*`, e nada é lido nem gravado; sem login: 401. Teste: `OCx/CashierPermissionTest` › `test_team_barber_is_refused_on_every_route` (provedor com todas as rotas), `::test_routes_require_authentication`.
- **AC19** Isolamento: usuário do tenant A recebe 404 em toda rota com `{id}` de caixa ou movimento do tenant B; listas e resumo nunca trazem dado de B; os modelos são escopados por tenant. Teste: `OCx/CashierIsolationTest` › `test_other_tenant_session_and_movement_are_not_found`; `Cx/Feature/CashModelTenantTest` › `test_models_are_scoped_by_tenant`.
- **AC20** Concorrência: 10 aberturas seguidas deixam 1 caixa aberto; lançar movimento, fechar e reabrir leem o caixa com `lockForUpdate` dentro de transação (teste inspeciona a consulta, como o AC6 da comanda). Teste: `Cx/Feature/CashSessionConcurrencyTest` › `test_ten_openings_leave_one_open_session`, `::test_writes_read_the_session_with_a_lock`.
- **AC21** `ArchitectureTest` verde sem alteração: `Cashier` importa só `Cashier`, `Tenant` e `Shared`. Teste: `BT/Feature/ArchitectureTest.php` (existente).
- **AC22** A exportação de dados da barbearia traz a chave nova `cashier` com os caixas e os movimentos só do tenant atual. Teste: `B/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest` › `test_export_includes_the_cashier_of_this_barbershop_only`.
- **AC23** Excluir a barbearia remove caixas e movimentos dela e deixa os de outro tenant. Teste: `BarbershopAccountTest` › `test_deleting_the_barbershop_removes_its_cashier`.
- **AC24** `GET cashier/current` faz o mesmo número de consultas com 1 ou 50 movimentos; `GET cashier/sessions` com 1 ou 30 caixas. Teste: `BT/Feature/QueryBudgetTest` › `test_current_cashier_takes_the_same_queries_whatever_the_movements`, `::test_cashier_history_takes_the_same_queries_whatever_the_count`.
- **AC25** Migration aditiva: `tab_payments.cash_session_id` anulável; linhas existentes sobrevivem com NULL. A soma por caixa conta só `method = cash` daquele caixa e daquele tenant. Teste: `B/Sales/Tests/Feature/CashSessionPaymentsTest` › `test_existing_payments_survive_with_null_session`, `::test_sum_counts_only_cash_of_that_session`.
- **AC26** Dado pagamentos em dinheiro com `cash_session_id` do caixa aberto, então `cashier/current` mostra `cash_sales_in_cents` e ele entra no previsto; ao fechar, o valor fica gravado no caixa. Teste: `CashierCurrentTest` › `test_cash_payments_of_the_session_enter_the_expected_balance`.

### Fase A — frontend
- **AC27** Sem caixa aberto, `/painel/caixa` mostra o formulário "Abrir caixa" com o valor inicial sugerido e a observação; com sugestão 0 o campo vem com `0,00` e a dica `open.suggestionHint` não aparece; campo vazio na abertura vale 0; estados carregando (`role="status"`) e erro com "Tentar de novo". Teste: `FCx/CashierView.test.ts` › `shows the opening form with the suggested amount`, `hides the hint and shows zero when nothing was left`, `shows loading and error`.
- **AC28** Com caixa aberto, a tela mostra saldo previsto (`MetricCard tone="accent"`), entradas e saídas (`MetricCard` tom padrão), as linhas "Valor inicial" e "Vendas em dinheiro registradas" e os movimentos. Cada movimento tem o rótulo de texto do tipo e o valor com sinal (`+` ou `−`) em `text-ink`; a cor aparece só em uma marca `aria-hidden` (D21). Avisos, um de cada vez: caixa reaberto de outro dia (`reopened_at` e `is_from_previous_day`) mostra `reopenedWarning`; senão, `is_from_previous_day` mostra `overnightWarning`. Teste: `CashierView.test.ts` › `shows the summary and the movements`, `amounts carry a sign and the label, not only a color`, `warns about a session left open`, `a reopened session of another day shows only its own warning`.
- **AC29** A folha "Novo movimento" tem tipo (`ChoiceChips` com rótulo "Tipo"), valor e descrição; vale pede o profissional (`SelectField`, acima da descrição) e lista só os membros ativos e não removidos da equipe (D19); despesa exige descrição; saída maior que o saldo previsto mostra a pergunta em texto e pede um segundo toque em "Lançar" (com "Desistir"), sem `window.confirm`; erro da API aparece traduzido e a folha continua aberta com o que foi digitado. Teste: `FCx/CashMovementSheet.test.ts` › `advance asks for the barber`, `the barber list leaves out removed and inactive members`, `expense requires a description`, `asks to confirm when the balance would go negative`, `shows the translated API error`.
- **AC30** "Fechar caixa" pede o valor contado (vazio é erro, não 0), mostra a diferença ao digitar em região `aria-live` ("Confere", "Sobra de R$ X", "Falta de R$ X") e "Fica para o próximo caixa" (não maior que o contado); a confirmação é um grupo "Fechar" / "Desistir"; depois de fechar mostra o resumo e "Abrir novo caixa". Teste: `FCx/CashierCloseForm.test.ts` › `shows the difference while typing`, `an empty count is an error`, `refuses a carry over above the count`, `closes after confirming`.
- **AC31** Com `cash_sales_in_cents` = 0, o resumo e o fechamento mostram o aviso `cashier.noCashSalesHint`. Teste: `CashierView.test.ts` › `explains the difference when no cash sale was recorded`. **Errata de 31/12/2026, decidida pela rotina (revisável):** no resumo, enquanto houver dinheiro fora do caixa (`unassigned.count` > 0), o aviso "fora do caixa" toma o lugar do `noCashSalesHint` (um de cada vez, como no AC28); no fechamento o `noCashSalesHint` continua no formulário (D26; `09-decisao-aviso-fora-do-caixa-t12.md`). Teste: `CashierView.test.ts` › `shows only the outside cash warning while cash is outside the session`.
- **AC32** `/painel/caixa/historico` tem as abas "Caixas" e "Movimentos" (`BaseTabs` com os painéis `tabpanel`), filtro de período (`HistoryPeriodFilter`, partindo do `today` da API), filtro de tipo com "Todos", "Carregar mais" enquanto houver `next_cursor`, vazio e erro; cada caixa mostra "Aberto" ou "Fechado" em texto; o detalhe mostra o resumo e "Reabrir caixa" com confirmação "Reabrir" / "Desistir"; `CASH_SESSION_ALREADY_OPEN` aparece traduzido. Teste: `FCx/CashierHistoryView.test.ts` › `lists sessions and movements of the period`, `loads the next slice`, `filters movements by kind`, `reopens after confirming`, `shows the already open error`.
- **AC33** O item "Caixa" do menu "Mais" e as rotas `/painel/caixa*` são só da dona. Teste: `F/Dashboard/__tests__/usePanelAccess.test.ts` › `shows the cashier entry only to the owner`.
- **AC34** Ao trocar de unidade: o store é limpo; a tela do caixa e a do histórico, se abertas, recarregam com a unidade nova; a tela de detalhe volta para `/painel/caixa`; uma resposta atrasada da unidade anterior é descartada. Teste: `FCx/cashier.store.test.ts` › `clear drops the previous unit`, `ignores a late response of the previous unit`; `CashierView.test.ts` › `reloads when the unit changes`; `FCx/CashSessionView.test.ts` › `leaves the detail when the unit changes`.
- **AC35** Todo texto novo vem de `F/i18n/pt-BR.ts` (`cashier.*`, `errors.api.*`); telas sem rolagem horizontal em 375 px. Gate: G6 (grep) e G8 (smoke 375 px e desktop).
- **AC47** Dado um `SelectField` com a lista aberta dentro de um `BaseSheet`, quando se aperta Esc, então fecha só a lista e a folha continua aberta com o que foi digitado; um segundo Esc fecha a folha; folha sem lista aberta fecha no primeiro Esc, como hoje. Teste: `F/components/ui/__tests__/BaseSheet.test.ts` › `escape closes an open listbox before the sheet` (caso novo; os existentes sem alterar asserts).
- **AC48** `expenses.subtitle` deixa de dizer "Tudo o que sai do caixa entra no lucro e na margem." (`F/i18n/pt-BR.ts:428`) e passa a "Despesas fixas e avulsas entram no lucro e na margem." (D23). Teste: os existentes de `ExpensesView` verdes; grep do texto antigo = 0.
- **AC49** Nas três rotas do caixa o item "Mais" do menu aparece ativo. Teste: `F/Dashboard/__tests__/PanelNav.test.ts` › `marks more as active on the cashier routes`.

### Fase B — ligação com a comanda (P1 respondida: A; depois da T7b)
- **AC36** Dado caixa aberto e nunca reaberto, quando um pagamento em dinheiro é registrado em uma comanda (pela dona ou pelo barbeiro na comanda própria), então o pagamento guarda `cash_session_id` do caixa; Pix e cartão ficam com NULL. Teste: `Tab/TabPaymentCashierTest` › `test_cash_payment_joins_the_open_session`, `::test_pix_and_card_stay_out`.
- **AC37** Sem caixa aberto, o pagamento em dinheiro é gravado com `cash_session_id` NULL e a resposta é a mesma de hoje (D4). Teste: `TabPaymentCashierTest` › `test_cash_payment_without_open_session_is_recorded_anyway`.
- **AC38** Dado caixa reaberto cuja `business_date` é diferente da data da comanda, o pagamento fica com NULL; reaberto com a mesma data, entra (R6). Teste: `TabPaymentCashierTest` › `test_reopened_session_of_another_day_does_not_take_new_sales`.
- **AC39** Dado pagamento em dinheiro de caixa fechado, quando alguém o remove ou a dona descarta a comanda, então 409 `CASH_SESSION_CLOSED` com `data` = `{cash_session_id, business_date}` e nada muda; depois de reabrir o caixa, as duas ações funcionam e o previsto dele cai. Teste: `TabPaymentCashierTest` › `test_cash_payment_of_a_closed_session_cannot_be_removed`, `::test_tab_with_cash_in_a_closed_session_cannot_be_discarded`, `::test_after_reopening_the_session_it_can`.
- **AC40** Reabrir a comanda (ou o atendimento) cujo dinheiro está em caixa fechado funciona como hoje: os pagamentos ficam e os valores gravados do caixa não mudam (D8). Teste: `Tab/ReopenThroughTabTest` › `test_reopening_a_tab_keeps_the_closed_session_untouched`.
- **AC41** O "Concluir" de um toque devolve a mesma resposta com caixa aberto, fechado ou inexistente, e não grava nem lê nada de `cash_sessions`. Teste: `Tab/CompleteParityTest` (existente, sem alterar asserts) + `Tab/CompleteThroughTabTest` › `test_completion_ignores_the_cashier`.
- **AC42** Orçamento: fechar a comanda de 20 itens com caixa aberto e 1 pagamento em dinheiro já ligado a ele faz o mesmo número de consultas que sem caixa, e ≤ 15; registrar pagamento em dinheiro faz exatamente 1 consulta a mais que registrar Pix. Teste: `BT/Feature/QueryBudgetTest` › `test_closing_a_tab_costs_the_same_with_an_open_cash_session`, `::test_cash_payment_costs_one_query_more_than_pix`.
- **AC43** Registrar e remover pagamento leem a comanda com trava antes do caixa com trava (ordem conferida na lista de consultas); se o caixa fecha antes da leitura, o pagamento fica com NULL. Teste: `TabPaymentCashierTest` › `test_tab_is_locked_before_the_cash_session`, `::test_session_closed_meanwhile_leaves_the_payment_out`.
- **AC44** `cashier/current` traz `unassigned` (total e quantidade) dos pagamentos em dinheiro sem caixa de comandas com data ≥ `business_date` se o caixa aberto nunca foi reaberto, e com data **igual** a `business_date` se foi reaberto (R6, R7); `POST cashier/current/include-unassigned` liga esses mesmos pagamentos ao caixa aberto e devolve o resumo; repetir não muda nada; não pega Pix, cartão, data anterior, data posterior em caixa reaberto, nem outro tenant. Teste: `OCx/CashierUnassignedTest` › `test_unassigned_cash_is_reported`, `::test_include_attaches_once`, `::test_include_skips_other_methods_dates_and_tenants`, `::test_reopened_session_reports_only_the_cash_of_its_own_date`, `::test_reopened_session_includes_only_the_cash_of_its_own_date`. **Errata de 31/12/2026, decidida pela rotina (revisável):** entrou a condição do caixa reaberto e os dois últimos testes (T11b).
- **AC45** O detalhe do caixa lista as vendas em dinheiro (comanda, cliente, valor, hora) com o mesmo número de consultas para 1 ou 30 vendas. Teste: `CashierHistoryTest` › `test_detail_lists_the_cash_sales`; `QueryBudgetTest` › `test_cashier_detail_takes_the_same_queries_whatever_the_sales`.
- **AC46** (frontend) Com `unassigned.count` > 0, a tela do caixa mostra o aviso "fora do caixa" com o total e "Incluir no caixa"; na tela da comanda, `CASH_SESSION_CLOSED` aparece traduzido com a data do caixa. Teste: `CashierView.test.ts` › `includes the cash received outside the session`; `F/Domain/Sales/__tests__/TabView.test.ts` › `shows the closed cash session error with its date`. **Errata de 31/12/2026, decidida pela rotina (revisável):** com "Fechar caixa" aberto, o aviso continua visível com o texto `unassigned.closingWarning` e sem o botão "Incluir no caixa"; ao desistir do fechamento o botão volta (D27). Teste: `CashierView.test.ts` › `keeps the outside cash warning without the button while closing`, `offers the inclusion again after giving up the closing`.

## 6. Backend (Laravel, padrão de base-linkcut.md)

### Domínio e pastas (D1)
- **`Domain/Cashier`** (novo): `Models/` (`CashSession`, `CashMovement`), `Enums/` (`CashSessionStatus`, `CashMovementKind`), `Support/CashSessionTotals` (função pura), `Actions/`, `Data/`, `Exceptions/`, `Tests/{Unit,Feature}`. Sem `Controllers` nem `Routes`: toda entrada HTTP cruza domínio e fica no `Orchestrator`. Importa só `Cashier`, `Tenant`, `Shared`.
- **`Domain/Orchestrator/Cashier`** (novo): `Actions/`, `Data/`, `Controllers/CashierController.php`, `Routes/api.php`, `Tests/Feature/`. Cruza `Cashier`, `Sales`, `Finance`, `Team`, `Identity` (papel). Mesmo nome de domínio e de fluxo já existe em `Orchestrator/Catalog` (`backend/routes/api.php:32`).
- **`Sales`**: só o aditivo da coluna e as leituras por caixa.
- `docs/arquitetura.md` ganha a linha de `Cashier`.

### Models e migrations (aditivas; datas posteriores à última migration existente)
- `cash_sessions`: `id`; `tenant_id` (FK, cascata, como `2026_12_07_100000_create_sales_tables.php:15`); `status` (10, padrão `open`); `open_guard` (inteiro pequeno anulável: `1` enquanto aberto, NULL ao fechar); `business_date` (date); `opening_in_cents` (inteiro sem sinal); `note` (120, anulável); `opened_at`; `opened_by` (id de usuário, sem FK entre domínios, como `tabs.closed_by`, `:23`); `closed_at`, `closed_by` (anuláveis); `cash_sales_in_cents` (padrão 0, gravado no fechamento); `expected_in_cents` (inteiro **com sinal**, anulável); `counted_in_cents` (anulável); `difference_in_cents` (com sinal, anulável); `carry_over_in_cents` (anulável); `closing_note` (120, anulável); `reopened_at`, `reopened_by` (anuláveis); timestamps. Única `(tenant_id, open_guard)`; índice `(tenant_id, business_date, id)` (o cursor do histórico ordena por ele).
- `cash_movements`: `id`; `tenant_id` (FK, cascata); `cash_session_id` (FK para `cash_sessions`, cascata); `kind` (12: `supply` | `withdrawal` | `expense` | `advance`); `amount_in_cents` (sem sinal); `description` (40, anulável; o limite é o de `one_off_expenses.description`); `staff_id` (anulável, sem FK entre domínios); `one_off_expense_id` (anulável, sem FK entre domínios); `occurred_on` (date); `created_by`; timestamps. Índices `cash_session_id` e `(tenant_id, occurred_on, id)`.
- `tab_payments.cash_session_id`: inteiro anulável, sem FK entre domínios, com índice (ADR 0004, item 7).
- Modelos com `BelongsToTenant`. Sem `softDeletes`: movimento removido some (só em caixa aberto, D17) e fica no log.

### Actions
Cashier (uma responsabilidade cada; não conferem papel: quem chama confere, como `CloseTab`, `B/Orchestrator/Tab/Actions/CloseTab.php:24`):
- `OpenCashSession` (`OpenCashSessionData`, data de referência, usuário → `CashSessionData`): insere com `open_guard = 1`; `UniqueConstraintViolationException` vira `CashSessionAlreadyOpenException` (padrão de `B/Review/Actions/CreateReview.php:30`).
- `FindOpenCashSession` (`lock: bool` → `?CashSessionData`), `FindCashSession` (id, `lock` → `CashSessionData`; 404).
- `StoreCashMovement` (`StoreCashMovementData` já resolvido, com `one_off_expense_id` pronto quando é despesa → `CashMovementData`), `DeleteCashMovement` (id → `CashMovementData` removido, para o chamador desfazer a despesa).
- `CloseCashSession` (`CloseCashSessionData` + `cash_sales_in_cents` informado por quem chama → `CashSessionData`), `ReopenCashSession` (id, usuário → `CashSessionData`).
- `ShowCashSession` (caixa + movimentos), `ListCashSessions` (período, cursor; `cursorPaginate` de 50, como `ListHistory.php:22,28`), `ListCashMovements` (período, tipo, cursor; total por tipo só na primeira fatia, como `ListHistory.php:32`), `ShowLastCarryOver`, `ListAllCashSessions` (todos os caixas do tenant com os movimentos, em 2 consultas; só para a exportação), `AssertCashSessionsOpen` (ids, com trava; lança `CashSessionClosedException` com `getErrorData()`; usada na Fase B).
- `Support/CashSessionTotals::compute(int $opening, int $cashSales, array $sumByKind): CashSessionTotalsData`.

Sales (aditivo): `TabPayment` e `TabPaymentData` ganham `cash_session_id`; `StoreTabPaymentData` ganha `cash_session_id` opcional (`B/Sales/Data/StoreTabPaymentData.php:14-20`) e `StoreTabPayment` o grava (`StoreTabPayment.php:28-34`). Leituras novas: `SummarizeCashPaymentsBySession` (id → total e quantidade), `ListCashPaymentsBySession` (Fase B, com o nome do cliente da comanda em 1 consulta), `SummarizeUnassignedCashPayments` (data mínima → total e quantidade), `AttachUnassignedCashPayments` (caixa, data mínima → quantidade; em dois passos: lê os ids sem trava e atualiza por `id IN (...) AND cash_session_id IS NULL`, **sem subconsulta em `tabs` dentro do `UPDATE`**, para não pedir trava de comanda com o caixa travado, R11).

Orchestrator/Cashier:
- **Transação.** Toda Action de escrita do fluxo abre a própria `DB::transaction`. Isso importa em `AddCashMovement` e `RemoveCashMovement`: `CreateOneOffExpense` e `DeleteOneOffExpense` não têm transação própria (`CreateOneOffExpense.php:17-29`, `DeleteOneOffExpense.php:16-22`), então é a transação do `Orchestrator` que garante "despesa e movimento, os dois ou nenhum" (AC8).
- **Papel.** `AssertCashierOperator`: só `UserRole::Owner`, senão `OwnerRequiredException` de `Team` (mesmo teste de `ReopenTab.php:41-44`). É a primeira linha de toda Action do fluxo. `CreateOneOffExpense` e `DeleteOneOffExpense` conferem a dona de novo por conta própria (`AssertOwner`, `CreateOneOffExpense.php:19`, `DeleteOneOffExpense.php:18`): redundante com D3 e sem efeito hoje; se um dia a chave `operate_cashier` existir, o tipo `expense` continua só da dona até o `Finance` mudar.
- `ShowCurrentCashier` → `CashierData`; `OpenCashier`; `AddCashMovement`; `RemoveCashMovement` (depois de remover, `Finance\DeleteOneOffExpense`, ignorando `ExpenseNotFoundException`); `CloseCashier` (trava o caixa, lê `SummarizeCashPaymentsBySession`, fecha); `ReopenCashier`; `ShowCashSessionDetail`; `ListCashierHistory`; `ListCashierMovements`; (Fase B) `IncludeUnassignedCashPayments`.
- `AddCashMovement`, em ordem, dentro da transação: trava o caixa aberto; se `advance`, resolve o profissional (abaixo); se `expense`, `Finance\CreateOneOffExpense` com data = hoje da unidade; `StoreCashMovement`.
- **Profissional do vale (D19).** `FindStaffById` não filtra `active` nem `removed_at` (`B/Team/Actions/FindStaffById.php:18-21`) e `Staff` só tem o `TenantScope`. Por isso `AddCashMovement` chama `FindStaffById` sem dia e recusa, com a mesma `StaffNotFoundException`, quem veio desativado ou removido. Se `StaffData` não expuser os dois campos (não verificado), a tarefa cria em `Team` a leitura `FindActiveStaffById` em vez de ler o modelo de fora.
- Exportação: `ExportBarbershopData` monta um array à mão (`B/Orchestrator/BarbershopAccount/Actions/ExportBarbershopData.php:67-88`); entra a chave `cashier` com `ListAllCashSessions`, injetada no construtor como as outras listagens (`:37-53`).
- Fase B, edições em Actions que a T7b cria (`docs/planos/comanda/03-tarefas.md:293`): `Orchestrator/Tab/Actions/RecordTabPayment` (dinheiro: `FindOpenCashSession` com trava depois da comanda; aplica a R6 em memória; passa o id a `StoreTabPayment`), `RemoveTabPayment` e `DiscardTab` (se algum pagamento já lido pelo `FindTab` tem `cash_session_id`: `AssertCashSessionsOpen`).
- `CloseTab`, `ReopenTab`, `CompleteAppointment` e `ReopenAppointment`: **não são editados**.

### Custo em consultas de cada integração
| Ponto | Hoje | Com o caixa | Por quê |
|---|---|---|---|
| `CloseTab` (teto 15, `BT/Feature/QueryBudgetTest.php:491-510`) | 15 no cenário do teste | **+0** | não chama nada do caixa; o pagamento já chega ligado |
| "Concluir" de um toque | — | **+0** | não registra pagamento (`CompleteAppointment.php:41-42`) |
| `ReopenTab` / `ReopenAppointment` | — | **+0** | a trava é do pagamento, não da comanda (D8) |
| `RecordTabPayment` em dinheiro (T7b) | N | **+1** | lê o caixa aberto com trava; o id vai no mesmo `INSERT` |
| `RecordTabPayment` em Pix ou cartão | N | +0 | — |
| `RemoveTabPayment` | N | +0, ou **+1** se o pagamento tem caixa | confere se o caixa está aberto |
| `DiscardTab` | N | +0, ou **+1** se algum pagamento tem caixa | uma consulta para todos os caixas |
| `GET cashier/current` | — | fixo: caixa, movimentos, soma de `Sales`, fora do caixa | AC24 |
| `GET cashier/sessions` | — | fixo: 1 de lista por fatia (valores gravados) | AC24 |

A pergunta pendente da 0012 sobre o teto com 2 ou mais serviços (`docs/planos/comanda/00-status.md:42`) não muda: o caixa soma 0 em qualquer resposta. A T13 leva o `CloseTab` a 6 passos, o teto do ADR 0004; o caixa não acrescenta passo.

### Data (Spatie)
- Entradas (`Orchestrator/Cashier/Data`): `OpenCashierData` (`opening_in_cents` inteiro 0 a 10.000.000; `note` opcional ≤ 120). `AddCashMovementData` (`kind` enum; `amount_in_cents` 1 a 10.000.000, limites de `OneOffExpenseInputData.php:22`; `description` ≤ 40, obrigatório em `expense`; `staff_id` inteiro, obrigatório em `advance` e proibido nos outros). `CloseCashierData` (`counted_in_cents` 0 a 100.000.000; `carry_over_in_cents` opcional, ≤ contado; `closing_note` opcional ≤ 120). `CashierPeriodData` (`from`, `to` em `Y-m-d`, `from ≤ to`, no máximo 366 dias, o mesmo teto do filtro do front, `F/Domain/Finance/History/historyPeriod.ts:8`; `cursor` opcional). `CashMovementQueryData` (período + `kind` opcional + `cursor`).
- Saídas: `CashierData` (`today`, `session: ?CashierSessionData`, `suggested_opening_in_cents`, `unassigned: UnassignedCashData`). `CashierSessionData` (`id`, `status`, `business_date`, `is_from_previous_day`, `opening_in_cents`, `note`, `opened_at`, `closed_at`, `reopened_at`, `cash_sales_in_cents`, `supplies_in_cents`, `withdrawals_in_cents`, `expenses_in_cents`, `advances_in_cents`, `expected_in_cents`, `counted_in_cents`, `difference_in_cents`, `carry_over_in_cents`, `closing_note`, `movements: DataCollection<CashMovementData>`, `cash_payments: DataCollection<CashPaymentLineData>` na Fase B). `CashMovementData` (`id`, `kind`, `amount_in_cents`, `description`, `staff_id`, `staff_name`, `occurred_on`, `created_at`). `CashierHistoryPageData` (`today`, `items: DataCollection<CashierSessionData>` sem movimentos, `next_cursor`). `CashMovementPageData` (`items`, `totals: ?DataCollection<CashKindTotalData>` só na primeira fatia, `next_cursor`). Mesmo formato de `HistoryPageData` (`ListHistory.php:30-34`).
- Nenhuma propriedade `array` cruzando camada (`.cursor/rules/02-backend.md:15`).

### Rotas e API
`auth:api` + `tenant`, prefixo `cashier`, arquivo `Orchestrator/Cashier/Routes/api.php`, incluído por `require` em `backend/routes/api.php` (`:8-41`, antes da linha "Keep last"). `whereNumber` nos ids. Sucesso devolve o Data, sem envelope.
- `GET cashier/current` → `CashierData`
- `POST cashier/sessions` → `CashierData`
- `POST cashier/current/movements` → `CashierData` · `DELETE cashier/current/movements/{movementId}` → `CashierData`
- `POST cashier/current/close` → `CashierSessionData`
- `GET cashier/sessions?from=&to=&cursor=` → `CashierHistoryPageData` · `GET cashier/sessions/{id}` → `CashierSessionData`
- `POST cashier/sessions/{id}/reopen` → `CashierData`
- `GET cashier/movements?from=&to=&kind=&cursor=` → `CashMovementPageData`
- (Fase B) `POST cashier/current/include-unassigned` → `CashierData`

Erros novos (exceção de domínio com `getErrorCode`/`getHttpStatus`): `CASH_SESSION_NOT_FOUND` 404, `CASH_SESSION_ALREADY_OPEN` 409, `CASH_SESSION_NOT_OPEN` 409, `CASH_SESSION_CLOSED` 409 (com `data`), `CASH_MOVEMENT_NOT_FOUND` 404. Reusados: `OWNER_REQUIRED` 403, `STAFF_NOT_FOUND` 404, `VALIDATION_FAILED` 422, `UNAUTHENTICATED` 401. Nenhuma rota pública: sem `throttle` novo e sem cache da página pública a invalidar.

### Jobs, eventos, filas
Nenhum. Tudo síncrono e em transação (ADR 0001, item 4). Sem fechamento automático.

### Concorrência e travas
- Abrir: não há linha para travar; a única `(tenant_id, open_guard)` decide e a violação vira 409. NULL não colide em MySQL nem em SQLite (fato do repositório: `2026_12_14_100000_create_ownership_transfers_table.php:12-15`).
- Movimento, fechar, reabrir: `lockForUpdate` na linha do caixa, em transação (`.cursor/rules/02-backend.md:39`).
- Fase B: comanda com trava e depois o caixa com trava. Fechar o caixa trava só o caixa e soma os pagamentos depois de travado; um pagamento concorrente espera e encontra o caixa fechado (fica fora do caixa). "Incluir no caixa" trava o caixa e atualiza linhas de pagamento por id, sem tocar `tabs`.
- Nenhuma operação trava caixa e depois comanda.

### Testes
Por AC na seção 5. O `lockForUpdate` é no-op em SQLite: os testes inspecionam a consulta, como a 0012 fez.

## 7. Frontend (Vue)
Parecer do design system em `02b-design-system.md`: os componentes existentes cobrem as telas; nenhum componente novo em `components/ui`; uma correção em componente existente (`BaseSheet`, AC47).

- **Telas e rotas** (pasta `F/Domain/Cashier`, espelha o backend), todas com `meta: { requiresAuth: true, requiresOwner: true }`:
  - `/painel/caixa`, `name: 'cashier'` → `CashierView.vue`: sem caixa, formulário de abertura; com caixa, resumo, movimentos, "Novo movimento", "Fechar caixa", link "Histórico".
  - `/painel/caixa/historico`, `name: 'cashier-history'` → `CashierHistoryView.vue` (abas "Caixas" e "Movimentos", período, "Carregar mais").
  - `/painel/caixa/historico/:id(\\d+)`, `name: 'cashier-session'` → `CashSessionView.vue` (resumo, movimentos sem "Remover", vendas em dinheiro na Fase B, "Reabrir caixa").
- **Arquivos:** `cashier.model.ts`, `cashier.api.ts` (`snake_case` ↔ `camelCase`), `cashier.store.ts` (com `clear()` e descarte de resposta atrasada, padrão de `F/Domain/Settings/settings.store.ts:26-27,68-108` ou do contador de `HistoryView.vue:50-77`), `CashMovementSheet.vue`, `CashierCloseForm.vue`, `CashMovementRow.vue`, `useDifferenceText.ts`, `__tests__/fakeCashierApi.ts`, `__tests__/cashier.store.test.ts`.
- **Editar:** `F/router.ts`; `F/App.vue` (limpa o caixa na saída da conta); `F/Dashboard/usePanelAccess.ts` (`PanelMoreItemName` + item `cashier` visível com `isOwner`, `:21,29-37`); `F/Dashboard/PanelMoreSheet.vue` (chave `cashier` em `ICONS`, `:16-22`; o `Record` é tipado e sem ela não compila); **`F/Dashboard/PanelNav.vue`** (`MORE_ROUTES`, `:31`: acrescentar `cashier`, `cashier-history`, `cashier-session`; AC49); `F/Domain/Tenant/organization.store.ts` (`useCashierStore().clear()` em `reloadUnitData`, `:109-124`); `F/components/ui/BaseSheet.vue` e o teste dele (AC47); `F/i18n/pt-BR.ts` (inclui `expenses.subtitle`, `:428`); `F/types/apiErrorCode.ts`; `F/composables/useApiErrors.ts`. A decisão 0014 (menu) está em execução com o dono: aqui só se acrescenta um item às listas, como a T8 da comanda; o desenho do menu não muda.
- **Troca de unidade (D22).** O seletor de unidade aparece em toda tela autenticada. `clear()` sozinho deixaria a tela montada e vazia. Por isso: `reloadUnitData` chama `clear()`; `CashierView` e `CashierHistoryView` observam `activeUnitId` do `organization.store` e recarregam; `CashSessionView` navega para `cashier` (o id é de outra unidade). O store não é carregado em `reloadUnitData`: o caixa só é lido por quem abre a tela.
- **Componentes do DS reutilizados:** `BaseCard`, `BaseButton` (`size="lg"`, `block`), `BaseSheet` (movimento; aberto por `useQueryOverlay`; conteúdo em `max-h-[70dvh] overflow-y-auto overscroll-contain`, como `F/Domain/Schedule/AgendaActionSheet.vue:219`, porque a folha não rola sozinha), `BaseTabs`, `TextField` (dinheiro com `inputmode="decimal"` e `parseMoneyInput`), `SelectField` (profissional), `ChoiceChips` (tipo; sempre com `label`), `MetricCard` (só os tons `default` e `accent`; sem `hint`, que desenha seta de link).
- **Padrões inline a copiar** (não há componente): carregando com `role="status"` (`F/Domain/Finance/History/HistoryView.vue:178-185`); erro de carga com "Tentar de novo" (`F/Domain/Schedule/AgendaGridView.vue:255-258`); vazio (`HistoryView.vue:189-191`); erro de ação em `role="alert"` (`F/Domain/Finance/Expenses/ExpensesView.vue:41-51,126-128`); confirmação em dois toques com região `aria-live` (`AgendaActionSheet.vue:128-134,258,266-275`) ou grupo confirmar/desistir (`F/Domain/Client/ClientAppointmentCard.vue:126-139`, com `BaseButton size="lg"`); aviso em `bg-raised` + `ring-line` com `role="status"` (não há token de aviso; não usar `danger`). Sem `window.confirm`.
- **Componentes novos de DS:** nenhum.
- **Cores (D21).** Valor e rótulo sempre em `text-ink`; a cor entra só como marca decorativa (`aria-hidden`) ao lado do rótulo: entrada `success`, saída `danger`, valor inicial `accent`, fora do caixa `muted`. Motivo: `text-success` sobre `surface` dá cerca de 3,5:1 (calculado) e `text-danger` 4,04 a 4,37 (medido), abaixo de AA para texto de valor (`02b-design-system.md`, A2). Nenhum token muda.
- **Seletor do vale (D19).** Opções = membros de `useTeamStore` ativos e com `removedAt === null`. O store traz também removidos, transferidos e emprestados para fora (`02b-design-system.md:63-68`); filtrar só os removidos deixaria na lista quem a API recusa. O nome do campo de "ativo" em `StaffMember` não foi conferido. Chamar `team.ensureLoaded()`, derivar as opções por `computed` e mostrar erro se a equipe não carregar (a falha é engolida, `F/Domain/Team/team.store.ts:19-22`).
- **Zero e vazio.** `formatMoneyInput(0)` devolve `''` e `parseMoneyInput('')` devolve `null` (`F/utils/currency.ts:9-21`): a abertura preenche `0,00` quando a sugestão é 0 e trata vazio como 0; no fechamento, contado vazio é erro (AC27, AC30).
- **Estados:** carregando; vazio (sem caixa: formulário; histórico sem caixas ou sem movimentos no período); erro com "Tentar de novo"; sucesso (resumo do fechamento). 375 px primeiro: saldo em `col-span-2`, entradas e saídas em 2 colunas, totais por tipo em `<dl>` (não 4 `MetricCard`), `pb-28` para o menu flutuante.
- **"Hoje".** O front nunca calcula "hoje": usa `today` e `business_date` da API. O filtro de período do histórico parte do `today` que vem em `cashier/sessions` (primeira carga com o período padrão pedido sem datas não existe: a tela lê `cashier/current` antes, ou usa o `today` já guardado no store).
- **Acessibilidade.** Botões e links inline novos com `focus-visible:outline-2 outline-accent`; "Remover" com `size-11` e `aria-label` com tipo e valor; ao falhar o envio, focar o primeiro campo inválido; ao desabilitar o botão durante o envio, devolver o foco para dentro da folha (`AgendaActionSheet.vue:136-148`).
- **Testes:** `CashierView.test.ts`, `CashMovementSheet.test.ts`, `CashierCloseForm.test.ts`, `CashierHistoryView.test.ts`, `CashSessionView.test.ts`, `cashier.store.test.ts`, `cashier.api.test.ts`, mais os casos novos em `BaseSheet.test.ts`, `PanelNav.test.ts`, `usePanelAccess.test.ts`.

### Textos de UI (pt-BR; chaves `cashier.*`)
| Chave | Texto |
|---|---|
| `title` / `back` | Caixa / Voltar |
| `amountPlaceholder` | 0,00 |
| `loading` / `loadFailed` / `retry` | Carregando o caixa / Não foi possível carregar o caixa. / Tentar de novo |
| `open.title` / `open.amount` / `open.note` / `open.submit` | Abrir caixa / Valor inicial em dinheiro / Observação (opcional) / Abrir caixa |
| `open.suggestionHint` (só quando > 0) | Ficaram {amount} do último caixa. |
| `summary.expected` / `summary.opening` / `summary.cashSales` | Saldo previsto / Valor inicial / Vendas em dinheiro registradas |
| `summary.inflows` / `summary.outflows` | Entradas / Saídas |
| `noCashSalesHint` | Nenhuma venda em dinheiro foi registrada em comanda neste caixa. Se você recebeu dinheiro, a diferença do fechamento vai incluir esse valor. |
| `overnightWarning` | Este caixa está aberto desde {date}. Feche-o e abra o de hoje. |
| `reopenedWarning` (só com caixa reaberto de outro dia) | Você reabriu o caixa de {date}. As vendas de hoje não entram nele. Feche-o quando terminar. |
| `movements.title` / `movements.empty` | Movimentos / Nenhum movimento neste caixa. |
| `movement.new` / `movement.kind` / `movement.amount` / `movement.description` / `movement.staff` / `movement.staffPlaceholder` | Novo movimento / Tipo / Valor / Descrição / Profissional / Escolha o profissional |
| `movement.submit` / `movement.cancel` | Lançar / Desistir |
| `kind.supply` / `kind.withdrawal` / `kind.expense` / `kind.advance` / `kind.all` | Reposição / Sangria / Despesa / Vale / Todos |
| `movement.withdrawalHint` | Sangria é dinheiro que você tirou para guardar. Não entra nas despesas. |
| `movement.expenseHint` | Também aparece em Despesas, uma vez só. |
| `movement.advanceHint` | Registra a saída do dinheiro. O desconto na comissão ainda é feito à mão. |
| `movement.negativeConfirm` | O saldo previsto vai ficar negativo. Lançar mesmo assim? |
| `movement.remove` / `movement.removeLabel` / `movement.removeConfirm` | Remover / Remover {kind} de {amount} / Remover este movimento? |
| `movement.teamFailed` | Não foi possível carregar a equipe. Tente de novo. |
| `validation.amountRequired` / `validation.descriptionRequired` / `validation.staffRequired` | Informe o valor. / Informe a descrição. / Escolha o profissional. |
| `validation.countedRequired` / `validation.carryOverAboveCount` | Informe o dinheiro contado. / Não pode ser maior que o dinheiro contado. |
| `validation.amountRange` | Informe um valor entre R$ 0,00 e R$ 100.000,00. |
| `validation.movementAmountRange` | Informe um valor entre R$ 0,01 e R$ 100.000,00. |
| `validation.countedRange` | Informe um valor entre R$ 0,00 e R$ 1.000.000,00. |
| `close.title` / `close.counted` / `close.carryOver` / `close.note` | Fechar caixa / Dinheiro contado / Fica para o próximo caixa / Observação (opcional) |
| `close.matches` / `close.over` / `close.short` | Confere / Sobra de {amount} / Falta de {amount} |
| `close.confirm` / `close.submit` / `close.cancel` / `close.done` / `close.openNext` | Fechar o caixa com esses valores? / Fechar / Desistir / Caixa fechado / Abrir novo caixa |
| `history.open` / `history.title` / `history.sessions` / `history.movements` | Histórico / Histórico de caixa / Caixas / Movimentos |
| `history.empty` / `history.movementsEmpty` / `history.loadMore` | Nenhum caixa neste período. / Nenhum movimento neste período. / Carregar mais |
| `history.loadingMore` / `history.loadFailed` / `history.loadMoreFailed` | Carregando mais… / Não foi possível carregar o histórico. / Não foi possível carregar mais. Tente de novo. |
| `history.statusOpen` / `history.statusClosed` | Aberto / Fechado |
| `history.counted` / `history.difference` / `history.totals` | Contado / Diferença / Total por tipo |
| `reopen.action` / `reopen.confirm` / `reopen.submit` / `reopen.cancel` | Reabrir caixa / Reabrir o caixa de {date}? Feche-o de novo quando terminar. / Reabrir / Desistir |
| `unassigned.warning` / `unassigned.include` (Fase B) | {amount} em dinheiro recebido fora do caixa. / Incluir no caixa |
| `unassigned.closingWarning` (Fase B; com "Fechar caixa" aberto) | {amount} em dinheiro recebido fora do caixa não entra no saldo previsto. Se estiver na gaveta, a diferença do fechamento vai incluir esse valor. Para incluir, desista do fechamento e toque em "Incluir no caixa". |
| `errors.api.cashSessionAlreadyOpen` | Já existe um caixa aberto. Feche-o antes. |
| `errors.api.cashSessionNotOpen` | Não há caixa aberto. |
| `errors.api.cashSessionClosed` | Esse dinheiro está no caixa de {date}, que já foi fechado. Reabra esse caixa primeiro. |
| `errors.api.cashSessionNotFound` / `errors.api.cashMovementNotFound` | Caixa não encontrado. / Movimento não encontrado. |
| `expenses.subtitle` (chave existente, texto novo) | Despesas fixas e avulsas entram no lucro e na margem. |

Os textos do filtro de período reaproveitam `history.*` (o componente é importado como está).

## 8. Permissões, segurança, LGPD e desempenho
- **Permissões (D3).** Só `owner` em toda rota `cashier/*`, conferido em uma Action única (`AssertCashierOperator`) chamada por todas as Actions do fluxo; não há middleware de papel no projeto (`00-mapa-codigo.md:25`). O barbeiro da equipe não recebe valor nenhum do caixa. O `RedactMoneyForStaff` continua valendo para as respostas da comanda; `cash_session_id` não é chave de dinheiro para ele (`backend/app/Http/Middleware/RedactMoneyForStaff.php:117-128`), e é só um número.
- **Segurança.** Entrada validada na Data antes de qualquer regra; ids com `whereNumber`; `TenantScope` em todos os modelos (id de outro tenant = 404, nunca 403); `staff_id` conferido no tenant atual, ativo e não removido; valores com teto; período com teto; nenhum SQL à mão com entrada do usuário. Logs estruturados sem dado pessoal: `cashier_session_opened`, `cashier_session_closed` (previsto, contado, diferença), `cashier_session_reopened` (valores anteriores), `cashier_movement_created`, `cashier_movement_removed`, com ids e centavos (`.cursor/rules/06-security.md:16-17`).
- **LGPD.** O caixa não guarda dado de cliente. Guarda `staff_id` do vale (dado financeiro do profissional, visível só à dona) e ids de usuário de quem abriu, fechou e reabriu. `description` e `note` são texto livre: o rótulo do campo não pede nome de pessoa. Exclusão de conta de cliente: nada a fazer. Exportação da barbearia: chave `cashier` (AC22). Exclusão da barbearia: cascata por `tenant_id` (`B/Tenant/Actions/DeleteTenant.php:10-15`), provada por teste (AC23). Sem `prune`: histórico de caixa é dado de gestão e fica enquanto a conta existir.
- **Desempenho.** Sem consulta em laço; histórico e movimentos em fatias por cursor, cada fatia um acesso por índice; histórico lido dos valores gravados; resumo com número fixo de consultas (AC24, AC45); `CloseTab` +0 (AC42). Sem cache.
- **Filiais e empréstimo.** Cada unidade tem o próprio caixa (unidade = tenant). O barbeiro emprestado tem uma linha na origem (desativada) e outra no destino (ativa) (`B/Team/Models/Staff.php:52-63,72-79`): o vale só pode ser dado no destino, onde ele está ativo. Juntar os dois lados é do módulo 9.

## 9. Riscos e decisões
Riscos:
- **Rk1 Valor percebido.** Sem pagamento registrado, o caixa não vê as vendas (seção 1). Mitigação: AC31; primeiro item de "Fora do MVP".
- **Rk2 Fase A em produção antes da T7b.** Ninguém grava `tab_payments` pela API até a T7b (`00-mapa-codigo.md:10`): "vendas em dinheiro" fica em 0 para todos e a diferença do fechamento não é uma conferência de verdade. A Fase A entrega abertura, sangria, reposição, vale, despesa pelo caixa, contagem e histórico; a tela não muda na Fase B.
- **Rk3 MySQL.** Travas e a única com NULL só rodam em SQLite na suíte, como já registrado na 0012 (`docs/planos/comanda/00-status.md:52`). A ordem de travas da Fase B não foi provada em MySQL.
- **Rk4 Pagamento acima do total** é aceito (D11 da comanda) e infla o previsto. Sem troco no MVP.
- **Rk5 Despesa editada depois.** Mudar o valor em Despesas não muda o movimento do caixa. Aceito; a trava está em "Fora do MVP".
- **Rk6 Caixa esquecido aberto** por dias: sem fechamento automático; só o aviso (AC13, AC28).
- **Rk7 Comanda aberta com dinheiro em caixa fechado** não pode ser descartada sem reabrir o caixa (AC39). Raro; a mensagem diz o que fazer.
- **Rk8 Arquivos em comum com a 0012** (`backend/routes/api.php`, `ExportBarbershopData.php`, `usePanelAccess.ts`, `PanelMoreSheet.vue`, `PanelNav.vue`, `pt-BR.ts`, `apiErrorCode.ts`, `useApiErrors.ts`, `TabPaymentData.php`, `StoreTabPayment.php`): só acréscimos; a rotina executa uma tarefa por vez.
- **Rk9 Menu.** A 0014 pode mudar onde o item "Caixa" aparece; a tarefa relê os arquivos antes de editar.
- **Rk10 `BaseSheet` tem 4 consumidores** (`AgendaActionSheet.vue:207`, `PanelMoreSheet.vue:36`, `StaffProfileForm.vue:50`, `TeamView.vue:330`). O defeito do Esc foi lido no código, não executado; a correção muda um componente compartilhado, por isso os testes existentes ficam sem alterar asserts (AC47).
- **Rk11 Vale a quem saiu.** A dona não consegue lançar no caixa um vale a profissional desativado (D19). Contorno no MVP: sangria com descrição.
- Não verificado: nomes dos campos de ativo e removido em `StaffData` e em `StaffMember`; `MetricCard` com valor perto de R$ 1.000.000,00 em meia coluna a 375 px; leitor de tela e aparelho real; nada do front foi medido em navegador (G8).

### Onde mora o caixa (D1)
| Opção | Ganho | Custo | Risco | ADR |
|---|---|---|---|---|
| A. Dentro de `Sales` | Sem `Orchestrator` para ligar pagamento e caixa; `CloseTab` enxerga o caixa direto | `Sales` passa a guardar sangria, vale e conferência, que não são venda; vale e despesa cruzam `Team` e `Finance` de qualquer jeito | `Sales` vira o ponto de encaixe de 5 módulos e também o dono de todos eles (`.cursor/rules/08-pitfalls.md:11`) | Diverge do item 7 do ADR 0004, que nomeia `Cashier` |
| B. Dentro de `Finance` | Despesa pelo caixa sem cruzar domínio; menu "Financeiro" | `Finance` precisaria ler pagamentos de `Sales` (proibido sem `Orchestrator`) | O ADR 0004 descartou a comanda em `Finance` justamente para ele não virar vizinho de caixa, estoque, pacote e clube (`0004:162`) | Contra o espírito do 0004 |
| **C. Domínio `Cashier`** | Fronteira igual à do ADR; regra própria (um aberto, previsto, conferência, reabrir); `Sales` recebe 1 coluna e `Finance` nenhuma | Um domínio e um fluxo no `Orchestrator` (~0,25 dia de cerimônia) | Domínio pequeno; não é "domínio por tabela": tem 2 tabelas e regra (`08-pitfalls.md:14`) | **É o que o ADR 0004 aceito determina** (item 7, linha "8 Caixa") |

Escolha: **C**, dentro dos ADRs aceitos. Não precisa de ADR novo.

### Decisões (decididas pela rotina, revisáveis)
| # | Pergunta | Decisão | Fato que sustenta |
|---|---|---|---|
| D1 | Onde mora o caixa | Domínio `Cashier` + `Orchestrator/Cashier` | ADR 0004, item 7 (`docs/adr/0004-comanda-dominio-sales.md:71`) |
| D2 | Caixa por usuário ou por unidade | Por unidade (tenant), um aberto por vez | Só há os papéis dona e barbeiro, sem recepção (`01-lacunas.md:34`); com um caixa por usuário, o pagamento em dinheiro do barbeiro não teria caixa certo para cair; unidade = tenant (ADR 0002, item 1). O concorrente é por usuário (F40) |
| D3 | Quem opera | Só a dona (inclui o barbeiro individual). Chave `operate_cashier` fica fora | Todas as rotas de finanças são só da dona (`B/Finance/Support/AssertOwner.php:10-21`); o `RedactMoneyForStaff` apaga todo campo de dinheiro do barbeiro pelo nome da chave (`:117-128`), então um barbeiro operador pede mudar esse mecanismo, a migration de permissões e a tela da equipe (~1 dia) |
| D4 | Dinheiro recebido sem caixa aberto | Grava sem caixa, sem erro; aparece como "fora do caixa" e entra com um toque | O "Concluir" e a comanda não pedem pagamento hoje (ADR 0004, D5); o concorrente tem a faixa "cinza fora do caixa" (F83), regra não verificada |
| D5 | Saída com saldo insuficiente | Aceita; a tela pede confirmação | O previsto pode estar abaixo do dinheiro real porque o "Concluir" não registra pagamento (`CompleteAppointment.php:41-42`). O concorrente bloqueia (F83) |
| D6 | Conferência, diferença, "para o próximo caixa" | Contado obrigatório; diferença gravada, sem justificativa obrigatória e sem virar receita ou despesa; "fica para o próximo" ≤ contado e vira sugestão da próxima abertura (editável) | F42 e F83 citam conferência e "Para o próximo caixa"; a mecânica do concorrente não foi verificada. KISS (`CLAUDE.md`, regra 2) |
| D7 | Caixa que atravessa a meia-noite | A data de referência é a da abertura e não muda; sem fechamento automático; aviso na tela | A ligação do pagamento é por id do caixa, não por data, então a virada não muda conta nenhuma; o projeto não tem job de negócio agendado além de limpeza (`backend/routes/console.php:88-98`) |
| D8 | F38: o que o caixa fechado trava | O pagamento em dinheiro daquele caixa (remover, descartar a comanda). Reabrir a comanda continua livre | Reabrir a comanda mantém itens e pagamentos (`ReopenTab.php:55`; ADR 0004, item 4), logo não mexe no dinheiro; custo 0 em `ReopenTab`; a dona corrige um item sem reabrir o caixa |
| D9 | Reabrir caixa antigo com outro aberto | 409; feche o atual antes (igual ao F40). Caixa reaberto de outro dia não recebe venda nova (R6) | A única `(tenant_id, open_guard)` já impede dois abertos; sem a R6, as vendas de hoje cairiam em silêncio no caixa de ontem |
| D10 | F69 (vale): corte entre 8 e 9 | Módulo 8: movimento `advance` com profissional, valor, descrição e `occurred_on`. Módulo 9: desconto na comissão, vale pelo Financeiro (F70), recibo | F69: "Desconto ocorre na data do caixa" (`00-catalogo.md:82`), por isso `occurred_on`. **Ponto de encaixe:** o módulo 9 cria em `Cashier` a leitura `ListStaffAdvances` (profissional, período → Data) e guarda do lado dele o id do movimento já descontado; quando existir comissão paga, o `RemoveCashMovement` ganha uma conferência no `Orchestrator`. A leitura não é criada agora: sem `use` vivo seria camada morta (`08-pitfalls.md:14`) |
| D11 | F79 (comissão paga, "Desfazer pagamento") | Inteira do módulo 9; o módulo 8 não entrega nada dela | Depende de `commission_entries.paid_at`, gancho do módulo 9 no ADR 0004 (`:72`). **Ponto de encaixe:** `ReopenTab.php:49`, ao lado de `AssertAppointmentNotInClosedPeriod`. Sugestão ao orquestrador: mover F79 do módulo 8 para o 9 em `02-modulos.md` |
| D12 | Saída do caixa × despesa avulsa | Tipo `expense` cria a despesa avulsa na mesma transação (aberta pelo `Orchestrator`) e guarda o id; os outros tipos nunca viram despesa | O resultado do mês soma custo dos serviços, despesas fixas e despesas avulsas (`ShowMonthToDate.php:28-37`) e não lê tabela do caixa; a despesa avulsa é a única ponte, uma linha por movimento (R8) |
| D13 | Unicidade do caixa aberto em MySQL e SQLite | `open_guard` anulável + única `(tenant_id, open_guard)` | Nenhum dos dois tem índice parcial; o repositório já usa o padrão (`2026_12_14_100000_create_ownership_transfers_table.php:12-15,28`) |
| D14 | Ordem de travas | Agendamento → comanda → caixa; nunca caixa → comanda | Mesma direção do "Concluir" (`CompleteAppointment.php:37-42`) e do "Reabrir" (`ReopenAppointment.php:47-48`) |
| D15 | Quais pagamentos entram no caixa | Só dinheiro | O ADR chama a coluna de `cash_session_id`; o caixa confere a gaveta. Pix e cartão por caixa ficam fora |
| D16 | Em que momento o dinheiro entra no caixa | Quando o pagamento é registrado (`RecordTabPayment`), não no `CloseTab`. **Decidida pelo dono: P1 = A, 26/12/2026** | Resposta do dono (`docs/planos/_registros/decisoes.md:175`); ADR 0005 (texto em `07-adr-rascunho.md`). Ver abaixo |
| D17 | Remover movimento | Remoção definitiva, só em caixa aberto, com log | Só a dona opera (D3); caixa fechado é imutável (R4) |
| D18 | Fase A antes da 0012 terminar, com tela | Sim | A T6 espera o dono (`docs/planos/comanda/00-status.md:13`); a Fase A não edita arquivo que as tarefas pendentes da 0012 reescrevem; o texto do AC31 continua verdadeiro depois da Fase B, então não há tela provisória |
| D19 | Quem pode receber vale | Só profissional ativo e não removido desta unidade; a API recusa os demais com 404 e o seletor não os mostra. Transferido e emprestado para fora ficam de fora na origem | `FindStaffById` não filtra `active` nem `removed_at` (`:18-21`) e `Staff` só tem o `TenantScope`, então sem a regra qualquer linha antiga do tenant receberia vale; o front não distingue transferido de emprestado (`02b-design-system.md:66`); o emprestado está ativo no destino (`Staff.php:52-63`) |
| D20 | Paginação do histórico e dos movimentos | Cursor, 50 por fatia, com "Carregar mais"; período de até 366 dias | É o único formato de lista paginada do backend (`ListHistory.php:22,28-34`) e o front já tem o padrão (`HistoryView.vue:80-95,194-203`); o teto de 366 dias é o do filtro (`historyPeriod.ts:8`) |
| D21 | Cor de entrada e saída | Só como marca decorativa; valor e rótulo em `text-ink`, com sinal | Contraste de `text-success` (~3,5:1, calculado) e `text-danger` (4,04 a 4,37, medido) abaixo de AA (`02b-design-system.md`, A2). Mudar token é rodada do DS, com o dono |
| D22 | Troca de unidade com a tela do caixa aberta | `clear()` em `reloadUnitData` e a tela observa a unidade e recarrega; o detalhe volta para o caixa | O seletor aparece em toda tela autenticada e só `clear()` deixaria a tela vazia (`02b-design-system.md`, A4); carregar o caixa em `reloadUnitData` faria toda troca de unidade pagar uma chamada que só a dona na tela do caixa usa |
| D23 | Texto de `expenses.subtitle` | "Despesas fixas e avulsas entram no lucro e na margem." | O texto atual, "Tudo o que sai do caixa entra no lucro e na margem." (`pt-BR.ts:428`), fica falso com sangria e vale (R8). É texto de tela já existente: se o dono preferir outra redação, troca-se só a chave |
| D24 | Esc com `SelectField` aberto dentro do `BaseSheet` | Corrigir no `BaseSheet`, na tarefa da folha de movimento, com teste | O `keydown` da folha é em captura na `window` com `stopImmediatePropagation` (`BaseSheet.vue:35-40,89`) e fecharia a folha inteira antes de o `SelectField` fechar a lista (`SelectField.vue:127-132`); o caixa é o primeiro uso de `SelectField` dentro de folha. Lido no código, não executado |
| D25 | "Fora do caixa" em caixa reaberto (R6 × R7) | O resumo e "Incluir no caixa" seguem a R6: caixa reaberto só alcança o dinheiro de comandas da própria data de referência; o nunca reaberto segue com data ≥. Decidida pela rotina em 31/12/2026, revisável | A R6 já recusa esse dinheiro no registro (`B/Orchestrator/Tab/Actions/RecordTabPayment.php:68`, AC38); sem isso o botão desfaria a R6 com um toque, o previsto do caixa antigo incharia (R2) e o aviso `reopenedWarning` ("As vendas de hoje não entram nele.") ficaria falso. Achado 2 de `07-revisao-tarefa-11.md` |
| D26 | `noCashSalesHint` × aviso "fora do caixa" no resumo | Um de cada vez: com `unassigned.count` > 0 o resumo mostra só o aviso "fora do caixa"; o texto é o da spec, sem "de comandas"; a chave é `unassigned.warning`. Decidida pela rotina em 31/12/2026, revisável | O `noCashSalesHint` promete que a diferença vai incluir o valor ao lado do botão que evita isso (R7); depois de incluir, `cash_sales` > 0 e ele some pelo AC31, então esconder não tira informação; as irmãs chamam-se `overnightWarning` e `reopenedWarning` (`F/i18n/pt-BR.ts:451-452`). Achado I1 de `07-revisao-tarefa-12.md` |
| D27 | Dinheiro fora do caixa durante o fechamento | O aviso continua visível, com texto próprio (`unassigned.closingWarning`) e sem o botão; para incluir, a dona desiste do fechamento. Decidida pela rotina em 31/12/2026, revisável | O dinheiro de fora entra no contado e não no previsto (R2, R3): sem o aviso o fechamento acusa "Sobra" sem explicação, e fechado o caixa esse dinheiro deixa de ser oferecido ao caixa do dia seguinte (R7, "data anterior"); as ações somem no fechamento desde a T7 (`00-status.md:56`), os avisos não (`CashierCloseForm.vue:124`). Achado I2 de `07-revisao-tarefa-12.md` |

### Pergunta para o dono
**P1 — O dinheiro entra no caixa quando o pagamento é registrado, e não no fechamento da comanda?**
**Respondida: A** (dono, 26/12/2026, pelo chat; `docs/planos/_registros/decisoes.md:175`). O texto abaixo fica como registro da pergunta.
O ADR 0004 aceito diz, na linha do módulo 8: "`CloseTab` anexa à sessão aberta" (`docs/adr/0004-comanda-dominio-sales.md:71`). O mesmo ADR limita o fechamento da comanda a 15 consultas (`:198`) e o `CloseTab` a 6 passos antes de rever o desenho (`:177`). Seguir a letra da linha 71 custa 2 consultas a mais em toda comanda com dinheiro (achar o caixa com trava e gravar o vínculo), com o `CloseTab` já em 15 de 15 (`QueryBudgetTest.php:509`), e é o 7º passo (a T13 leva a 6). Esta spec propõe anexar no `RecordTabPayment`: 0 consulta no fechamento, 1 no registro do pagamento em dinheiro. Efeito visível: dinheiro registrado em comanda ainda aberta já conta no caixa.
- A) Aceitar (rascunho de ADR em `07-adr-rascunho.md`). A Fase B segue como escrita. **Escolhida pelo dono.**
- B) Manter a letra do ADR. Então o dono também decide o teto de consultas do `CloseTab` com dinheiro (17) e o 7º passo; AC36 a AC43 são reescritos. Não escolhida.

A rotina não decidiu P1 porque muda o texto de um ADR aceito; quem decidiu foi o dono. Com a resposta A, os AC36 a AC46 valem como escritos e a Fase B deixa de esperar a P1: espera só a 0012 (T7b; a parte de tela, a T9). O gancho da linha 71 do ADR 0004 passa a ser lido pelo ADR 0005 (texto em `07-adr-rascunho.md`); o ADR 0004 não é editado (`docs/adr/README.md:10`). A Fase A não dependia da resposta.

## 10. Fases, dependências com a 0012 e esforço
| Parte | Depende de | Por quê |
|---|---|---|
| Fase A inteira (AC1 a AC35, AC47 a AC49) | Nada pendente da 0012 nem do dono. Usa o que a T1 e a T3 já entregaram (`tab_payments`, `TabPayment`, `StoreTabPayment`) | Não toca `CloseTab`, `ReopenTab`, `TabController` nem a tela da comanda |
| Gancho de escrita (AC36 a AC43) | **T7b** (P1 respondida: A) | `RecordTabPayment`, `RemoveTabPayment` e `DiscardTab` nascem na T7b (`docs/planos/comanda/03-tarefas.md:293`) |
| Fora do caixa e vendas no detalhe (AC44, AC45) | T7b | Sem o gancho não existe pagamento ligado nem de fora |
| Erro traduzido na tela da comanda (AC46, parte) | **T9** | `TabView.vue` nasce na T9 (`03-tarefas.md:321`) |
| T6, T7, T8, T10, T11 a T15 | — | O caixa não depende delas, e elas não dependem do caixa. A T13 mexe no `CloseTab`; o caixa não |

O que roda já: tudo da Fase A. O que só tem valor completo depois: a conferência de verdade (precisa de pagamento registrado: T7b para a API, T9 para a tela).

Tarefas sugeridas (até 1 dia cada; "pare ao terminar"; detalhe em `03-tarefas.md`, a escrever):
| # | Tarefa | Dias | Depende de |
|---|---|---|---|
| A1 | `Cashier`: migrations, models, enums, `CashSessionTotals`, Actions, testes (AC2, AC5, AC19 modelos, AC20, AC21) | 1 | — |
| A2 | `Sales` aditivo: coluna e leituras por caixa (AC25) | 0,5 | — |
| A3 | `Orchestrator/Cashier`: API, permissão, vale, despesa, fechar, reabrir, histórico e movimentos por cursor (AC1, AC3, AC4, AC6 a AC18, AC19 por API, AC26) | 1 | A1, A2 |
| A4 | Exportação, exclusão, orçamento de consultas, `docs/arquitetura.md` (AC22 a AC24) | 0,5 | A3 |
| A5 | Front base: model, API, store, rotas, menu (`usePanelAccess`, `PanelMoreSheet`, `PanelNav`), troca de unidade, caixa atual e abertura (AC27, AC28, AC31, AC33, AC34, AC49) | 1 | A3 |
| A6 | Front: correção do `BaseSheet`, folha de movimento, fechamento (AC29, AC30, AC47) | 1 | A5 |
| A6b | Front: histórico, detalhe, reabrir, `expenses.subtitle` (AC32, AC35, AC48) | 0,5 | A6 |
| A7 | Fechamento da Fase A: gates G1 a G10 e smoke | 0,5 | A6b |
| B1 | Gancho na comanda, trava de caixa fechado, fora do caixa, orçamento (AC36 a AC45) | 1 | T7b |
| B2 | Front da Fase B e fechamento (AC46) | 0,5 | B1, T9 |

Esforço: Fase A 6 dias; Fase B 1,5 dia; **total 7,5 dias** (a revisão 2 somou 0,5 dia: correção do `BaseSheet`, cursor com "Carregar mais", recarga na troca de unidade e textos). O `02-modulos.md:20` estimou M 5. A diferença: tarefas de até 1 dia com front e back separados, exportação e exclusão (LGPD), orçamento de consultas e os dois fechamentos de fase. Para caber em 5: tirar o tipo `expense` e a aba de movimentos (cerca de 0,5 dia) e juntar A4 com A7; a rotina não recomenda, porque a despesa pelo caixa é o uso diário que evita lançar duas vezes.
