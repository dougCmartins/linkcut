# Pagamento de comissão (módulo 9): tarefas

Spec: `docs/planos/pagamento-de-comissao/02-spec.md` (aprovada pela rotina, revisável pelo dono). Design system: `02b-design-system.md`. Mapa: `00-mapa-codigo.md` (vale a "Reconferência de 2027-01-02"). Decisão: `04-decisao-rascunho.md` (vira `docs/decisoes/0016-pagamento-de-comissao.md`). Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa: pare ao terminar e só segue após revisão (G10).

Caminhos relativos à raiz do repositório. `B/` = `backend/src/Domain/`, `BT/` = `backend/tests/`, `F/` = `frontend/src/`, `Fin` = `B/Finance/Tests`, `OPay` = `B/Orchestrator/CommissionPayout/Tests/Feature`, `Cx` = `B/Cashier/Tests`, `OCx` = `B/Orchestrator/Cashier/Tests/Feature`, `Tab` = `B/Orchestrator/Tab/Tests/Feature`, `FCo` = `F/Domain/Finance/Commission/__tests__`, `FCx` = `F/Domain/Cashier/__tests__`, `FP` = `F/Domain/Finance/Commission`.

Comandos de pronto (com Docker use os alvos do `Makefile`):
- Backend (G1, G2): `cd backend && vendor/bin/pint --test && php artisan test`.
- Frontend (G3): `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

Valem em todas as tarefas:
- G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa) e G10. Nunca `--no-verify`. `ArchitectureTest` e `QueryBudgetTest` nunca desligados, sem alterar asserts existentes. Teste que quebra por chave nova no JSON: acrescente a chave, nunca afrouxe (Rk3).
- Código e comentários em inglês. Textos de tela só em `F/i18n/pt-BR.ts`, com as chaves e os textos da tabela "Textos de UI" da seção 6 da spec. Action + Data do Spatie; sem Form Request, JsonResource ou Repository. Testes em AAA.
- "Teste que cai": onde a tarefa lista a mutação, o executor desfaz a linha de produção, roda, confere a falha, refaz e anota em `06-gates-tarefa-<n>.md`. Se o teste continuar verde, o teste está errado: corrija o teste antes de fechar.
- Os `arquivo:linha` vêm da spec, do mapa e da auditoria. Releia antes de editar: a 0012 e a 0015 T14 mexem em arquivos em comum (Rk8).

## Fechado antes de começar
Não se rediscute na execução (decidido pela rotina, revisável só pelo dono).
- **Onde mora (D1):** `Finance` (razão e recibo) + `Orchestrator/CommissionPayout` (toda entrada HTTP). `Finance` não importa `Cashier` nem `Team`; `Cashier` não importa `Finance`. Sem rota nova em `B/Finance/Routes/api.php`.
- **Pago (D2, R1):** `commission_entries.paid_at` é a única coluna nova no razão; o vínculo com o recibo fica nas linhas.
- **Pagamento e período são independentes (D3, R9).** Leva todas as não pagas do profissional no período (D4). `paid_on` = hoje da unidade (D5).
- **Quem (D6, D7):** só a dona paga, desfaz e lança; o barbeiro com `see_own_commission` vê os próprios; sem chave nova de permissão.
- **Desfazer (D8, R7):** o recibo fica marcado, as linhas são apagadas.
- **Reabrir (D9, R8):** `COMMISSION_PAID` vem antes de "período fechado", dentro de `AssertAppointmentNotInClosedPeriod`. `ReopenTab`, `ReopenAppointment`, `CloseTab`, `CompleteAppointment`, `RecordTabPayment` não são editados em tarefa nenhuma.
- **Fora do resultado do mês (D10, R11).**
- **Vale e avulso (D11 a D14):** vale descontado por inteiro, em um recibo só; negativo é recusado; vale descontado não sai do caixa.
- **Caixa (D15 a D17):** origem `outside` ou `cashier`, só na Fase C; saldo insuficiente não bloqueia; caixa fechado recusa o desfazer.
- **Travas (D18, D19, R17):** agendamento → comanda → comissão → caixa → movimento. Comissões travadas por `id IN (...)`, nunca por faixa de datas.
- **Fora (D20 a D24):** salário fixo, gorjeta, comissão de produto, auxiliar, líquido da taxa.
- **Telas (D25, D26):** aba na tela de comissão; recibo só na tela. **Nenhum componente novo em `components/ui`**; a única mudança lá é a opção desabilitada do `ChoiceChips`, na T25.
- **Chaves JSON (D27):** identificadores sem `commission`, `amount`, `total`, `price`, `cost`, `revenue`: `entry_id`, `extra_id`, `payout_id`.
- **Nada trava a venda (R10):** concluir, fechar comanda e registrar pagamento não leem nem gravam nada deste módulo.
- **P1 do dono** (repasse da taxa da bandeira) é a única pergunta aberta e não bloqueia nenhuma tarefa.

Fixado neste plano (decidido pelo projetista, revisável; a spec não foi editada):
- **E1. Ordem das recusas no pagamento:** negativo → total diferente (`STALE`) → vazio (`EMPTY`). Na ordem escrita na seção 4 da spec o negativo seria inalcançável: `expected_net_in_cents` é ≥ 0, então um total negativo sairia sempre como `STALE` e o AC34 não passaria.
- **E2. Ordem de travas no pagamento:** a trava das comissões vira a Action `Finance\LockPayableCommissionEntries`, chamada **antes** de caixa e vales; `StoreCommissionPayout` recebe as entradas já travadas. A lista de passos da seção 4 da spec travaria caixa e vales antes das comissões, contra R17, AC38 e AC48.
- **E3.** `B/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:69-85` monta `CommissionEntryData` à mão e **precisa** passar `paid_at` (a spec não o lista).
- **E4.** Quando a API passa a exigir campo novo (`cash_advance_ids`, `extra_ids` na Fase B; `source` na Fase C), a mesma tarefa ajusta o envio do front, para a tela já entregue não ficar respondendo 422.

## Ordem, esforço e dependências
Tamanho: P ≤ ½ dia, M ≤ 1 dia. A coluna "Dias" é o teto do tamanho, não uma medição.

| Fase | # | Tarefa | Dias | Tamanho | Complexidade | Depende de | ACs |
|---|---|---|---|---|---|---|---|
| A | T1 | Esquema, `paid_at` no relatório e tetos medidos | 0,5 | P | alta | — | AC1, AC7 (banco), AC14, AC17 (modelos), AC18, AC20 (relatório) |
| A | T2 | Trava de reabertura de comissão paga | 0,5 | P | alta | T1 | AC11, AC12 |
| A | T3 | `Finance`: totais, travar e gravar o recibo | 0,5 | P | alta | T1 | AC5, AC7 (trava), AC17 (lote) |
| A | T4 | API: prévia | 0,5 | P | alta | T3 | AC2, AC3, AC15, AC17, AC20 |
| A | T5 | API: pagar | 0,5 | P | alta | T4 | AC4, AC6, AC7, AC13, AC15, AC17, AC20 |
| A | T6 | API: recibo e lista | 0,5 | P | alta | T5 | AC8, AC9, AC15, AC16, AC17, AC20 |
| A | T7 | API: desfazer | 0,5 | P | alta | T2, T6 | AC10, AC11, AC15, AC17, AC20 |
| A | T8 | Exportação, exclusão e arquitetura | 0,5 | P | alta | T7 | AC19 |
| A | T9 | Front: base, abas e store | 0,5 | P | média | T7 | AC21, AC28 |
| A | T10 | Front: relatório e erro ao reabrir | 0,5 | P | média | T2, T9 | AC22, AC26, AC27 |
| A | T11 | Front: recibo e desfazer | 0,5 | P | média | T9 | AC25, AC28 |
| A | T12 | Front: prévia e registrar pagamento | 0,5 | P | média | T11 | AC23, AC28 |
| A | T13 | Front: lista de pagamentos | 0,5 | P | média | T12 | AC24, AC28 |
| A | T14 | Fechamento da Fase A | 0,5 | P | baixa | T8, T10, T13 | AC29, AC18, AC13 |
| B | T15 | `Finance`: avulsos (esquema e Actions) | 0,5 | P | alta | T14 | AC30 (domínio), AC31 (domínio) |
| B | T16 | API dos avulsos e exportação | 0,5 | P | alta | T15 | AC30, AC31, AC39 |
| B | T17 | Leitura dos vales e trava no caixa | 0,5 | P | alta | T14 | AC32, AC36, AC37, AC38 |
| B | T18 | Vales e avulsos na prévia, no pagamento e no desfazer | 1 | M | alta | T16, T17 | AC33, AC34, AC35, AC37, AC38, AC39 |
| B | T19 | Front: painel de avulsos | 0,5 | P | média | T16 | AC40 |
| B | T20 | Front: vales e avulsos na prévia, recibo e textos | 0,5 | P | média | T18, T19 | AC41, AC42 |
| B | T21 | Fechamento da Fase B | 0,5 | P | baixa | T20 | AC51 (parte B) |
| C | T22 | Caixa: tipo `payout` e recusas | 0,5 | P | alta | T21 | AC43, AC47, AC48 (caixa atual) |
| C | T23 | Front: tipo `payout` nas telas do caixa | 0,5 | P | média | T22 | AC50 |
| C | T24 | Pagar e desfazer pelo caixa | 0,5 | P | alta | T23 | AC44, AC45, AC46, AC48 |
| C | T25 | Front: origem do pagamento (`ChoiceChips`) | 0,5 | P | média | T24 | AC49 |
| C | T26 | Fechamento da Fase C | 0,5 | P | baixa | T25 | AC51, AC48 |

Totais por fase (soma dos tetos): **Fase A 7 dias** (14 tarefas), **Fase B 4 dias** (7 tarefas), **Fase C 2,5 dias** (5 tarefas), total 13,5. A spec estima 4,5 + 2 + 1,5 = 8 dias. A diferença vem de arredondar cada tarefa pequena para ½ dia e de separar fechamentos; nada foi medido. Para cortar: parar depois da Fase B (a spec recomenda, se o prazo apertar).

---

## Fase A

## T1 — Esquema, `paid_at` no relatório e tetos medidos (backend)
Tamanho P (≤ ½ dia) · complexidade alta (migration em tabela do razão que já tem dados) · depende de: nada.
Objetivo: criar as tabelas do recibo e a coluna `paid_at`, e o relatório passar a devolvê-la.

ACs (literais):
- **AC1** Migration aditiva: `commission_entries.paid_at` anulável; as linhas existentes sobrevivem com NULL e o relatório as devolve com `paid_at: null`. Teste: `Fin/Feature/CommissionPayoutSchemaTest` › `test_existing_entries_survive_unpaid`.
- **AC7** (parte de banco) o banco recusa duas linhas para a mesma comissão no mesmo tenant.
- **AC14** `GET finance/commission/report` traz `paid_at` em cada entrada (nulo ou a data e hora), para a dona e para o barbeiro nas visões "tudo" e "só o valor final"; o resto da resposta não muda. Teste: `B/Orchestrator/CommissionReport/Tests/Feature/CommissionReportTest` › `test_entries_tell_when_they_were_paid`; `CommissionViewTest` › `test_final_view_keeps_the_paid_date`.
- **AC17** (parte de modelo) os modelos novos são escopados por tenant.
- **AC18** `ArchitectureTest` verde sem alteração: `Finance` importa só `Finance`, `Tenant` e `Shared`; nada fora do `Orchestrator` importa o `Orchestrator`.
- **AC20** (parte) `finance/commission/report` com 1 ou 50 comissões, mesma contagem (primeiro teto dessa rota).

### Primeiro passo, antes de editar qualquer arquivo de produção
Medir e anotar em `06-gates-tarefa-1.md` o número de consultas de: `GET finance/commission/report` (1 e 50 comissões, dona); reabrir comanda (`ReopenTab` pela rota) e desfazer conclusão (`ReopenAppointment`) com comissão não paga. Escrever já o teste do relatório com o número medido fixado e vê-lo verde **antes** da migration. Os números de reabertura são usados na T2.

### Migration (um arquivo, data posterior a `2026_12_26_100100`)
`commission_entries`: `paid_at` `timestamp` anulável (linhas existentes ficam NULL).

`commission_payouts`:
| Coluna | Tipo | Nulo | Padrão | FK |
|---|---|---|---|---|
| `id` | `id()` | não | | |
| `tenant_id` | `foreignId` | não | | `tenants`, cascata |
| `staff_id` | `unsignedBigInteger` | não | | sem FK |
| `staff_name` | `string` | não | | |
| `from`, `to` | `date` | não | | |
| `paid_on` | `date` | não | | |
| `source` | `string(10)` | não | `outside` | |
| `cash_movement_id` | `unsignedBigInteger` | sim | | sem FK |
| `commissions_in_cents`, `additions_in_cents`, `deductions_in_cents`, `net_in_cents` | `unsignedInteger` | não | | |
| `note` | `string(120)` | sim | | |
| `paid_by` | `unsignedBigInteger` | não | | sem FK (não apagar recibo junto com o usuário) |
| `undone_at` | `timestamp` | sim | | |
| `undone_by` | `unsignedBigInteger` | sim | | sem FK |
| `created_at`, `updated_at` | `timestamps()` | | | |

Índices `(tenant_id, paid_on, id)` e `(tenant_id, staff_id, paid_on, id)`.

`commission_payout_lines`:
| Coluna | Tipo | Nulo | FK |
|---|---|---|---|
| `id` | `id()` | não | |
| `tenant_id` | `foreignId` | não | `tenants`, cascata |
| `payout_id` | `foreignId` | não | `commission_payouts`, cascata |
| `kind` | `string(12)` | não | |
| `commission_entry_id` | `foreignId` | sim | `commission_entries`, `nullOnDelete` |
| `cash_movement_id` | `unsignedBigInteger` | sim | sem FK entre domínios |
| `occurred_on` | `date` | não | |
| `description` | `string(60)` | sim | |
| `amount_in_cents` | `unsignedInteger` | não | |
| `created_at`, `updated_at` | `timestamps()` | | |

Únicas `(tenant_id, commission_entry_id)` e `(tenant_id, cash_movement_id)`; índice `payout_id`. Nomes de índice curtos se o automático passar do limite do MySQL (não verificado). `down()` remove linhas, recibos e a coluna.

Arquivos a criar: a migration; `B/Finance/Models/CommissionPayout.php`, `CommissionPayoutLine.php` (`BelongsToTenant`, sem `softDeletes`); `B/Finance/Enums/CommissionPayoutLineKind.php` (`commission`, `bonus`, `discount`, `advance`, `cash_advance`), `CommissionPayoutSource.php` (`outside`, `cashier`); `Fin/Feature/CommissionPayoutSchemaTest.php`, `CommissionPayoutUniqueTest.php`, `CommissionPayoutTenantTest.php`.

Arquivos a editar: `B/Finance/Models/CommissionEntry.php:16-33` (`fillable`, `casts`); `B/Finance/Data/CommissionEntryData.php:14-25` (`?string $paid_at = null`, ISO 8601, **último** parâmetro); `B/Finance/Support/CommissionEntryMapper.php:12-26`; `B/Finance/Actions/RecordCommissionEntry.php:52-63` (só o Data de retorno); `B/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:69-85` (E3); `B/Orchestrator/CommissionReport/Tests/Feature/CommissionReportTest.php`, `CommissionViewTest.php`; `BT/Feature/QueryBudgetTest.php`.

Não tocar: `RecordCommissionEntry.php:32-44,67-74` (a gravação), `CloseTab`, `RecordTabLedger`, reaberturas, `frontend/`, migrations antigas.

Testes exigidos:
| AC | Arquivo › método | O que prova | Cai se |
|---|---|---|---|
| AC1 | `CommissionPayoutSchemaTest::test_existing_entries_survive_unpaid` | comissão criada sem `paid_at` fica NULL e o relatório devolve `paid_at: null` | a coluna ganhar padrão não nulo |
| AC7 | `CommissionPayoutUniqueTest::test_database_refuses_the_same_entry_in_two_payouts` | `UniqueConstraintViolationException` criando duas linhas pelo model; duas linhas com `commission_entry_id` NULL passam | a única for removida da migration |
| AC14 | `CommissionReportTest::test_entries_tell_when_they_were_paid` | dona e barbeiro "tudo": `paid_at` preenchido e nulo | `paid_at` sair do mapper |
| AC14 | `CommissionViewTest::test_final_view_keeps_the_paid_date` | visão "final": `paid_at` preenchido e `adjustments` vazio | `paid_at` não for passado em `PresentCommissionReport.php:73-84` |
| AC17 | `CommissionPayoutTenantTest::test_models_are_scoped_by_tenant` | no tenant A, recibo e linha de B não são listados nem achados por id | `BelongsToTenant` sair de um model |
| AC20 | `QueryBudgetTest::test_commission_report_takes_the_same_queries_whatever_the_entries` | 1 e 50 comissões, mesma contagem, igual à medida antes | entrar consulta por linha |

Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a., sem tela), G9, G10.
Comandos: `cd backend && php artisan test --filter='CommissionPayout|CommissionReportTest|CommissionViewTest|TabLedgerTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T2 — Trava de reabertura de comissão paga (backend)
Tamanho P · complexidade alta (dinheiro e ordem de travas, no caminho de reabrir) · depende de: T1.
Objetivo: comanda ou atendimento com comissão paga não reabre.

ACs (literais):
- **AC11** Dado uma comanda fechada cuja comissão está paga, quando a dona reabre a comanda ou desfaz a conclusão do atendimento, então 409 `COMMISSION_PAID` com `data` = `{payout_id, paid_on}` e nada muda (receita, comissão, comanda e agendamento). Com período fechado **e** comissão paga, o erro é `COMMISSION_PAID`. Depois de desfazer o pagamento, a reabertura funciona como hoje. Vale também para o atendimento concluído antes da comanda existir (sem `tab_id`). (O teste "depois de desfazer" é da T7.)
- **AC12** A reabertura lê a comissão com `lockForUpdate` depois de travar o agendamento e a comanda (ordem conferida na lista de consultas); com a comissão não paga, reabrir faz o mesmo número de consultas que antes deste módulo. Teste: `ReopenThroughTabTest` › `test_the_commission_is_locked_after_the_tab`; `BT/Feature/QueryBudgetTest` › `test_reopening_a_tab_costs_the_same_as_before_commission_payouts` (o número é medido antes da edição e fixado).

Passos: escrever primeiro o teste de orçamento com o número medido na T1 e vê-lo verde; só então editar a Action. Na Action (`:16-22`): `lockForUpdate()` na leitura da entrada; se `paid_at` não é nulo, ler `payout_id` e `paid_on` em **uma** consulta (linha → recibo) e lançar `CommissionPaidException` **antes** das conferências de período (`:23-37`). Assinatura da Action não muda (chamadas em `B/Orchestrator/Tab/Actions/ReopenTab.php:58,67` e `B/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:46,56`).

Arquivos a criar: `B/Finance/Exceptions/CommissionPaidException.php` (`COMMISSION_PAID`, 409, `getErrorData()` = `payout_id`, `paid_on`; o `data` sai por `backend/bootstrap/app.php:107`); `B/Orchestrator/CompleteAppointment/Tests/Feature/ReopenPaidCommissionTest.php`.
Arquivos a editar: `B/Finance/Actions/AssertAppointmentNotInClosedPeriod.php`; `Tab/ReopenThroughTabTest.php`; `BT/Feature/QueryBudgetTest.php`.
Não tocar: `ReopenTab.php`, `ReopenAppointment.php`, `CloseTab.php`, `CompleteAppointment.php`, `frontend/`, asserts existentes.

Testes exigidos (recibo e linha criados pelos models, com `paid_at` na comissão):
| AC | Arquivo › método | O que prova | Cai se |
|---|---|---|---|
| AC11 | `ReopenThroughTabTest::test_reopening_a_tab_with_a_paid_commission_is_refused` | 409 com `code` e `data`; receita, comissão, comanda e agendamento iguais | o `if` de `paid_at` for removido |
| AC11 | `ReopenThroughTabTest::test_paid_comes_before_the_closed_period` | período fechado e pago: `COMMISSION_PAID` | o `if` for movido para depois de `:23-37` |
| AC11 | `ReopenPaidCommissionTest::test_legacy_appointment_with_a_paid_commission_is_refused` | sem `tab_id`, por `booking_request_id` | o `if` ficar só no ramo com `tab_id` |
| AC12 | `ReopenThroughTabTest::test_the_commission_is_locked_after_the_tab` | ordem: agendamento, comanda, comissão, todas com a marca da trava (gramática usada em `CloseTabConcurrencyTest`) e dentro de transação | `lockForUpdate` sair da leitura da comissão |
| AC12 | `QueryBudgetTest::test_reopening_a_tab_costs_the_same_as_before_commission_payouts` | número fixado | a consulta do recibo rodar também quando não está pago |

Gates: G1, G2, G4 (n.a.), G5, G6 (a leitura do recibo usa o model escopado), G7, G8 (n.a.), G9 (`ReopenTab`, `ReopenAppointment`, `CloseTab`, `CompleteAppointment` fora do diff), G10 (pedir a conferência da ordem R17).
Comandos: `cd backend && php artisan test --filter='ReopenThroughTabTest|ReopenPaidCommissionTest|CommissionClosingTest|TabLedgerTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T3 — `Finance`: totais, travar e gravar o recibo (backend)
Tamanho P · complexidade alta (dinheiro e concorrência) · depende de: T1.
Objetivo: o domínio grava um recibo correto ou não grava nada, sem HTTP e sem transação própria.

ACs (literais):
- **AC5** O total segue a R3, em centavos, para qualquer mistura de tipos, e o negativo é detectável. Teste: `Fin/Unit/CommissionPayoutTotalsTest` › `test_net_adds_and_subtracts_each_kind`, `::test_net_may_come_out_negative`.
- **AC7** (parte de trava) o pagamento lê as comissões por `id IN (...)` com `lockForUpdate` dentro de transação (o teste inspeciona a consulta) e não usa trava por faixa de datas.
- **AC17** (parte) as linhas gravadas em lote levam o `tenant_id` certo.

Arquivos a criar:
- `B/Finance/Support/CommissionPayoutTotals.php`: `compute(int $commissions, int $bonuses, int $discounts, int $advances): CommissionPayoutTotalsData`, função pura, `net` com sinal.
- `B/Finance/Data/`: `CommissionPayoutTotalsData`, `PayableEntryData` (`id`, `date`, `amount_in_cents`, `tab_id`, `booking_request_id`), `StoreCommissionPayoutData` (profissional e nome, `from`, `to`, `paid_on`, `source`, `cash_movement_id`, `expected_net_in_cents`, `note`, `paid_by`, entradas já travadas), `CommissionPayoutData`, `CommissionPayoutLineData` (`entry_id`, não `commission_entry_id`; campos da seção 5 da spec).
- `B/Finance/Actions/`: `ListPayableCommissionEntries` (não pagas do profissional no período, por `date`, `id`; uma consulta, índice `commission_entries_staff_date_index`), `SumUnpaidCommissionBefore`, `LockPayableCommissionEntries` (E2: lê os ids pagáveis sem trava e trava por `id IN (...)`), `StoreCommissionPayout`.
- `B/Finance/Exceptions/`: `CommissionPayoutStaleException` (409), `CommissionPayoutEmptyException` (422), `CommissionPayoutNegativeException` (422).
- `Fin/Unit/CommissionPayoutTotalsTest.php`; `Fin/Feature/CommissionPayoutConcurrencyTest.php`, `StoreCommissionPayoutTest.php`.
Arquivos a editar: `Fin/Feature/CommissionPayoutTenantTest.php`.

Passos de `StoreCommissionPayout`, nesta ordem: `AssertOwner::handle()` (`B/Finance/Support/AssertOwner.php:13-19`) na primeira linha; totais; recusas na ordem E1 (negativo, `STALE`, `EMPTY`); grava o recibo; grava as linhas em **um** `insert` (com `tenant_id` preenchido à mão); `UPDATE ... SET paid_at WHERE id IN (...) AND paid_at IS NULL`; linhas afetadas diferentes do número de ids: `STALE`. `UniqueConstraintViolationException` vira `STALE`. `LockPayableCommissionEntries` também começa por `AssertOwner`. Nenhuma abre transação. Log estruturado só com ids e centavos.

Não tocar: rotas, `Orchestrator/*`, `Cashier/*`, `Team/*`, `RecordCommissionEntry.php`, `frontend/`.

Testes exigidos:
| AC | Arquivo › método | O que prova | Cai se |
|---|---|---|---|
| AC5 | `CommissionPayoutTotalsTest::test_net_adds_and_subtracts_each_kind` | valores distintos por tipo, cada total exato | um sinal for trocado |
| AC5 | `::test_net_may_come_out_negative` | `net` < 0 | for aplicado `max(0, …)` |
| AC7 | `CommissionPayoutConcurrencyTest::test_entries_are_locked_by_id_inside_a_transaction` | o `select` travado filtra `id in`, sem faixa de `date`, dentro de transação | `lockForUpdate` for removido ou a trava for por datas |
| AC7 | `StoreCommissionPayoutTest::test_an_entry_paid_between_the_read_and_the_write_is_refused` | depois da leitura travada o teste marca `paid_at` de uma entrada (via `DB::listen`): `STALE` | `AND paid_at IS NULL` ou a conferência de linhas afetadas for removida (a única do banco não pega este caso) |
| AC17 | `CommissionPayoutTenantTest::test_bulk_lines_carry_the_tenant` | linhas com o tenant certo | o `tenant_id` sair do `insert` |
| apoio (D6) | `StoreCommissionPayoutTest::test_a_team_barber_cannot_lock_or_store` | chamando as Actions direto, sem rota: `OWNER_REQUIRED`, nada gravado | `AssertOwner` sair de qualquer uma das duas |
| apoio (R3) | `StoreCommissionPayoutTest::test_nothing_is_stored_when_there_is_no_line` | `expected` 0 e sem entrada: `EMPTY` | a recusa de vazio for removida |

Gates: G1, G2, G4 (n.a.), G5, G6, G7 (n.a., sem endpoint), G8 (n.a.), G9, G10 (conferir que nenhuma Action abre `DB::transaction` e a ordem E1).
Comandos: `cd backend && php artisan test --filter='CommissionPayout|StoreCommissionPayout|ArchitectureTest'`; pronto: comando de backend.

## T4 — API: prévia (backend)
Tamanho P · complexidade alta (dinheiro, permissão e cruzamento `Finance` × `Team`) · depende de: T3.
Objetivo: `GET finance/commission/payouts/preview`, com a base do fluxo (controller, rotas, Data).

ACs (literais):
- **AC2** Dado a dona e um profissional desta unidade com comissões pagas e não pagas, quando pede `GET payouts/preview` com `staff_id`, `from` e `to`, então recebe só as não pagas dele com `date` no período (por data e id), `commissions_in_cents`, `net_in_cents`, `staff_name` e `unpaid_before_from_in_cents` = soma das não pagas anteriores a `from`; comissão de outro profissional nunca vem.
- **AC3** `from` depois de `to`, data inválida, período maior que 366 dias ou `staff_id` ausente: 422. Profissional inexistente ou de outro tenant: 404 `STAFF_NOT_FOUND`. Profissional desativado ou removido **desta** unidade é aceito.
- **AC15** (nesta tarefa, só a prévia) Barbeiro da equipe recebe 403 `OWNER_REQUIRED` em `payouts/preview`, `POST payouts` e `payouts/{id}/undo`, e nada é lido nem gravado. Sem login: 401.
- **AC17** (parte) prévia, lista e relatório nunca trazem dado de B.
- **AC20** (parte) prévia com 1 ou 50 comissões, mesma contagem e ≤ 10.

Arquivos a criar: `B/Orchestrator/CommissionPayout/Actions/PreviewCommissionPayout.php`; `Data/CommissionPayoutPreviewQueryData.php` (regras de `CommissionReportQueryData.php:21-33` e `PeriodWithinOneYear`), `Data/CommissionPayoutPreviewData.php`; `Controllers/CommissionPayoutController.php`; `Routes/api.php` (`auth:api` + `tenant`, prefixo `finance/commission`, `whereNumber` nos ids); `OPay/CommissionPayoutPreviewTest.php`, `CommissionPayoutPermissionTest.php`, `CommissionPayoutIsolationTest.php`.
Arquivos a editar: `backend/routes/api.php` (um `require` antes de "Keep last", `:42`); `BT/Feature/QueryBudgetTest.php`.
Reusar: `Team\FindStaffById` (`B/Team/Actions/FindStaffById.php:16-24`; não filtra ativo nem removido); as Actions da T3.
Passos: `AssertOwner` (de `Finance`) na primeira linha; profissional; entradas; soma anterior; totais. Sem transação (só leitura).
Não tocar: `Finance/Routes`, `Team/*`, `Cashier/*`, `frontend/`.

Testes exigidos:
| AC | Arquivo › método | Cai se |
|---|---|---|
| AC2 | `CommissionPayoutPreviewTest::test_preview_lists_the_unpaid_entries_of_the_staff_in_the_period` (pagas, fora do período e de outro profissional ficam fora; ordem data e id) | `whereNull('paid_at')`, o filtro de datas ou o de `staff_id` for removido |
| AC2 | `::test_preview_reports_older_unpaid_commissions` | a soma anterior contar pagas ou o próprio período |
| AC3 | `::test_invalid_query_is_rejected` (provedor), `::test_staff_of_another_unit_is_not_found`, `::test_a_barber_who_left_can_still_be_paid` | a regra de 366 dias ou a resolução do profissional for removida |
| AC15 | `CommissionPayoutPermissionTest::test_team_barber_cannot_pay_preview_or_undo` (provedor; aqui entra a prévia), `::test_routes_require_authentication` | `AssertOwner` sair de `PreviewCommissionPayout` (as leituras de `Finance` não conferem papel) |
| AC17 | `CommissionPayoutIsolationTest::test_preview_never_shows_another_tenant` (B com comissão gravada com o mesmo `staff_id` numérico) | `ListPayableCommissionEntries` usar `withoutTenantScope()` |
| AC20 | `QueryBudgetTest::test_commission_payout_preview_takes_the_same_queries_whatever_the_entries` (1 e 50; ≤ 10) | consulta por linha |

Tetos da spec são calculados, não medidos: se o medido passar, **pare** e volte ao projetista.
Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CommissionPayout|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T5 — API: pagar (backend)
Tamanho P · complexidade alta (dinheiro, transação no `Orchestrator`) · depende de: T4.
Objetivo: `POST finance/commission/payouts` cria o recibo, sem mudar nada na venda.

ACs (literais):
- **AC4** Dado a prévia, quando a dona envia `POST payouts` com `staff_id`, `from`, `to`, `expected_net_in_cents` e `note`, então 201 e nasce 1 recibo com `paid_on` = hoje da unidade (fuso diferente do servidor, relógio perto da virada), `paid_by` = usuário, `staff_name`, `source = outside`, os quatro totais, e uma linha `commission` por comissão (com `commission_entry_id`, `occurred_on` = data da comissão e o valor); só essas comissões ficam com `paid_at`.
- **AC6** Se o total calculado na hora difere de `expected_net_in_cents`: 409 `COMMISSION_PAYOUT_STALE`. Se não há linha nenhuma: 422 `COMMISSION_PAYOUT_EMPTY`. Nos dois casos nada é gravado e nenhuma comissão muda.
- **AC7** Uma comissão entra em um recibo só: repetir o mesmo `POST` é recusado e fica 1 recibo.
- **AC13** Condição de ouro: com um recibo já registrado para o profissional no mesmo período, o "Concluir" de um toque, o fechamento da comanda e o registro de pagamento de cliente devolvem a mesma resposta e fazem o mesmo número de consultas; a comissão nova nasce com `paid_at` nulo; nenhuma dessas operações lê `commission_payouts`.
- **AC15** (nesta tarefa, o `POST`) Barbeiro da equipe recebe 403 `OWNER_REQUIRED` em `payouts/preview`, `POST payouts` e `payouts/{id}/undo`, e nada é lido nem gravado. Sem login: 401.
- **AC17** (parte) pagar no tenant A não marca comissão de B com o mesmo `staff_id` numérico.
- **AC20** (parte) pagar com 1 ou 50, mesma contagem e ≤ 14.

Arquivos a criar: `B/Orchestrator/CommissionPayout/Actions/PayCommissions.php`; `Data/PayCommissionsData.php` (`expected_net_in_cents` 0 a 100.000.000; `note` ≤ 120; sem valor padrão em propriedade com regra); `OPay/CommissionPayoutPayTest.php`.
Arquivos a editar: controller, rotas, `CommissionPayoutPermissionTest.php`, `CommissionPayoutIsolationTest.php`, `Tab/CompleteThroughTabTest.php`, `BT/Feature/QueryBudgetTest.php`.
Passos: `DB::transaction`; `AssertOwner`; profissional; `LockPayableCommissionEntries`; `StoreCommissionPayout` com `paid_on` de `TenantClock`, `paid_by` do usuário, `source = outside`. Responde 201 com linhas.
Não tocar: `CloseTab`, `RecordTabLedger`, `RecordTabPayment`, `CompleteAppointment`, `CompleteParityTest`, `Cashier/*`, `frontend/`.

Testes exigidos:
| AC | Arquivo › método | Cai se |
|---|---|---|
| AC4 | `CommissionPayoutPayTest::test_owner_pays_the_unpaid_entries_of_the_period` | `paid_at` não for marcado ou as linhas não forem gravadas |
| AC4 | `::test_paid_on_is_the_unit_today` | `paid_on` vier de `now()` do servidor |
| AC4 | `::test_entries_outside_the_period_stay_unpaid` | o filtro de datas for removido |
| AC6 | `::test_a_changed_total_is_refused` (nasce comissão depois da prévia; 0 recibos) | a comparação com `expected_net_in_cents` for removida |
| AC6 | `::test_nothing_to_pay_is_refused` (enviar `expected` 0, senão o `STALE` mascara) | a recusa de vazio for removida |
| AC7 | `::test_paying_twice_leaves_one_payout` | prova de comportamento com três camadas de guarda (listagem, `UPDATE`, única do banco): **nenhuma mutação isolada a derruba**, não exigir a prova de queda aqui; cada camada é provada na T1, na T3 e na T4 |
| apoio (R5) | `::test_a_failure_after_the_header_leaves_no_payout` (marca `paid_at` via `DB::listen` depois da trava; 0 recibos, 0 linhas) | `DB::transaction` sair de `PayCommissions` |
| AC13 | `CompleteThroughTabTest::test_completion_ignores_commission_payouts` (inclui pagamento de cliente; nenhuma consulta cita `commission_payouts`); `CompleteParityTest` e os quatro tetos de fechamento (`QueryBudgetTest.php:506-644`) sem alterar asserts | algum desses caminhos passar a ler o módulo |
| AC15 | `CommissionPayoutPermissionTest` (provedor ganha o `POST`, com corpo válido) | as Actions de `Finance` também conferem a dona, então o teste de rota só cai sem as duas barreiras; a prova das de `Finance` é a da T3 |
| AC17 | `CommissionPayoutIsolationTest::test_paying_never_touches_another_tenant` | `LockPayableCommissionEntries` perder o escopo do tenant |
| AC20 | `QueryBudgetTest::test_paying_commissions_takes_the_same_queries_whatever_the_entries` (≤ 14) | `insert` ou `update` por linha |

Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9 (nada em `CloseTab`, reaberturas, `CompleteAppointment`, `RecordTabPayment`), G10.
Comandos: `cd backend && php artisan test --filter='CommissionPayout|CompleteThroughTabTest|CompleteParityTest|TabCommissionRulesTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T6 — API: recibo e lista (backend)
Tamanho P · complexidade alta (recorte do barbeiro e redação de valores: segurança) · depende de: T5.
Objetivo: `GET finance/commission/payouts` e `GET finance/commission/payouts/{id}`, para a dona e para o barbeiro.

ACs (literais):
- **AC8** `GET payouts/{id}` devolve o recibo com as linhas por `occurred_on` e id e os totais **gravados** (mudar depois uma regra, um ajuste ou o nome do profissional não muda a resposta).
- **AC9** `GET payouts?from=&to=&staff_id=&cursor=` devolve os recibos com `paid_on` no período, do mais novo ao mais antigo, em fatias de 50 por cursor (`items` sem linhas, `next_cursor`), com o filtro de profissional quando informado; a segunda fatia continua sem repetir nem pular; período inválido ou maior que 366 dias: 422.
- **AC15** (leitura) Com `see_own_commission`, ele lista e abre **só** os próprios recibos: `staff_id` de outro na lista dá 403 `COMMISSION_FORBIDDEN`; recibo de outro dá 404 `COMMISSION_PAYOUT_NOT_FOUND`. Sem a permissão: 403 `COMMISSION_FORBIDDEN`. Sem login: 401.
- **AC16** O barbeiro sem `see_prices` e com `see_own_commission` recebe os valores do próprio recibo (os quatro totais e o valor de cada linha) nas duas rotas de leitura, e nenhum identificador vem apagado (`id`, `entry_id`, `staff_id`).
- **AC17** (parte) usuário do tenant A recebe 404 em toda rota com `{id}` de recibo do tenant B; prévia, lista e relatório nunca trazem dado de B.
- **AC20** (parte) lista com 1 ou 30 recibos, mesma contagem e ≤ 8, para a dona e para o barbeiro; recibo com 1 ou 50 linhas, mesma contagem e ≤ 8.

Arquivos a criar: `B/Finance/Actions/FindCommissionPayout.php` (`staff_id` opcional para o recorte), `ListCommissionPayouts.php` (`cursorPaginate` de 50, como `ListCashMovements.php:24,34`); `B/Finance/Exceptions/CommissionPayoutNotFoundException.php`; `B/Orchestrator/CommissionPayout/Actions/ShowCommissionPayout.php`, `ListCommissionPayoutHistory.php`; `Data/CommissionPayoutListQueryData.php`, `CommissionPayoutPageData.php`; `OPay/CommissionPayoutShowTest.php`, `CommissionPayoutListTest.php`.
Arquivos a editar: controller, rotas, `backend/app/Http/Middleware/RedactMoneyForStaff.php:34-41` (`ALLOWED_PATHS`: `api/finance/commission/payouts` com `items.*.commissions_in_cents`, `items.*.additions_in_cents`, `items.*.deductions_in_cents`, `items.*.net_in_cents`; `api/finance/commission/payouts/{id}` com os quatro totais na raiz e `lines.*.amount_in_cents`), `CommissionPayoutPermissionTest.php`, `CommissionPayoutIsolationTest.php`, `QueryBudgetTest.php`.
Reusar: a resolução do barbeiro de `PresentCommissionReport.php:43-55`; `CommissionForbiddenException`; para o cursor, a regra `B/Cashier/Support/SliceCursor.php` com a coluna `paid_on`, usada na Data do `Orchestrator` (`Finance` não a importa). Cursor adulterado dá 422.
Não tocar: `Team/*`, `Cashier/*`, `PresentCommissionReport.php`, `frontend/`.

Testes exigidos:
| AC | Arquivo › método | Cai se |
|---|---|---|
| AC8 | `CommissionPayoutShowTest::test_receipt_keeps_the_recorded_values` | o recibo recalcular total ou reler o nome do `Team` |
| AC9 | `CommissionPayoutListTest::test_lists_the_payouts_of_the_period` | o filtro de `paid_on` ou de `staff_id` for removido |
| AC9 | `::test_list_is_sliced_by_cursor` (51, com datas repetidas) | a ordem não desempatar por `id` |
| AC9 | `::test_invalid_period_is_rejected` (inclui `cursor=e30`) | a regra do cursor sair da Data |
| AC15 | `CommissionPayoutPermissionTest::test_barber_sees_only_the_own_payouts` (lista **sem** `staff_id` e abre recibo de outro) | o `staff_id` do barbeiro não for forçado na lista, ou não for passado ao `FindCommissionPayout` |
| AC15 | `::test_barber_without_the_permission_is_refused` | o teste de `see_own_commission` for removido |
| AC16 | `::test_barber_without_see_prices_still_gets_the_amounts_of_the_own_payout` | a entrada de `ALLOWED_PATHS` for removida, ou um id ganhar nome proibido |
| AC17 | `CommissionPayoutIsolationTest::test_other_tenant_payout_is_not_found` (e lista) | `FindCommissionPayout` usar `withoutTenantScope()` |
| AC20 | `QueryBudgetTest::test_commission_payout_list_takes_the_same_queries_whatever_the_count`, `::test_commission_payout_receipt_takes_the_same_queries_whatever_the_lines` (≤ 8, dona e barbeiro) | consulta por recibo ou por linha |

Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10 (conferir os nomes das chaves, D27).
Comandos: `cd backend && php artisan test --filter='CommissionPayout|CommissionReportTest|CommissionViewTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T7 — API: desfazer (backend)
Tamanho P · complexidade alta (dinheiro; libera comissão para novo pagamento) · depende de: T2, T6.
Objetivo: `POST finance/commission/payouts/{id}/undo`.

ACs (literais):
- **AC10** Dado um recibo, quando a dona envia `POST payouts/{id}/undo`, então o recibo ganha `undone_at` e `undone_by` e mantém os totais; as linhas são apagadas; as comissões voltam a `paid_at` nulo e reaparecem na prévia; a lista continua mostrando o recibo. Desfazer de novo: 409 `COMMISSION_PAYOUT_ALREADY_UNDONE`, nada muda. Depois de desfazer, as mesmas comissões podem ser pagas em um recibo novo.
- **AC11** (fim) Depois de desfazer o pagamento, a reabertura funciona como hoje.
- **AC15** (nesta tarefa, o `undo`) Barbeiro da equipe recebe 403 `OWNER_REQUIRED` em `payouts/preview`, `POST payouts` e `payouts/{id}/undo`, e nada é lido nem gravado. Sem login: 401.
- **AC17** (parte) usuário do tenant A recebe 404 em toda rota com `{id}` de recibo do tenant B.
- **AC20** (parte) desfazer com 1 ou 50 linhas, mesma contagem e ≤ 12.

Arquivos a criar: `B/Finance/Actions/VoidCommissionPayout.php` (`AssertOwner`; trava o recibo; limpa `paid_at` em um `UPDATE` só; apaga as linhas; grava `undone_at`, `undone_by`; devolve o `cash_movement_id`); `B/Finance/Exceptions/CommissionPayoutAlreadyUndoneException.php`; `B/Orchestrator/CommissionPayout/Actions/UndoCommissionPayout.php` (`DB::transaction`); `OPay/CommissionPayoutUndoTest.php`.
Arquivos a editar: controller, rotas, `CommissionPayoutPermissionTest.php`, `CommissionPayoutIsolationTest.php`, `Tab/ReopenThroughTabTest.php`, `Fin/Feature/StoreCommissionPayoutTest.php`, `QueryBudgetTest.php`.
Não tocar: `ReopenTab.php`, `ReopenAppointment.php`, `Cashier/*`, `frontend/`.

Testes exigidos:
| AC | Arquivo › método | Cai se |
|---|---|---|
| AC10 | `CommissionPayoutUndoTest::test_undo_frees_the_entries_and_keeps_the_payout` | `paid_at` não for limpo ou as linhas não forem apagadas |
| AC10 | `::test_undoing_twice_is_refused` | o guarda de `undone_at` for removido |
| AC10 | `::test_entries_can_be_paid_again_after_undo` | as linhas ficarem (a única recusa o novo recibo) |
| AC11 | `ReopenThroughTabTest::test_after_undoing_the_payout_the_tab_reopens` (paga e desfaz pela API) | o desfazer não limpar `paid_at` |
| AC15 | `CommissionPayoutPermissionTest` (provedor ganha `undo`); `StoreCommissionPayoutTest::test_a_team_barber_cannot_void` | `AssertOwner` sair de `VoidCommissionPayout` (segundo teste) |
| AC17 | `CommissionPayoutIsolationTest::test_other_tenant_payout_is_not_found` (ganha `undo`; recibo de B intacto) | a leitura travada perder o escopo |
| AC20 | `QueryBudgetTest::test_undoing_a_commission_payout_takes_the_same_queries_whatever_the_lines` (≤ 12) | `update` por linha |

Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CommissionPayout|ReopenThroughTabTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T8 — Exportação, exclusão e arquitetura (backend)
Tamanho P · complexidade alta (LGPD) · depende de: T7.
Objetivo: recibos saem na exportação e somem com a barbearia.

AC (literal):
- **AC19** A exportação da barbearia traz, dentro de `commission`, a chave nova `payouts` com os recibos e as linhas só do tenant atual, com o mesmo número de consultas para 1 ou 30 recibos; excluir a barbearia remove recibos e linhas dela e deixa os de outro tenant. Teste: `B/Orchestrator/BarbershopAccount/Tests/Feature/BarbershopAccountTest` › `test_export_includes_the_commission_payouts_of_this_barbershop_only`, `::test_deleting_the_barbershop_removes_its_commission_payouts`; `QueryBudgetTest` › `test_the_barbershop_export_takes_the_same_queries_whatever_the_commission_payouts`.

Arquivos a criar: `B/Finance/Actions/ListAllCommissionPayouts.php` (`AssertOwner`, como `ListAllCommissionEntries.php:18`; 2 consultas).
Arquivos a editar: `B/Orchestrator/BarbershopAccount/Actions/ExportBarbershopData.php:84-89`; `BarbershopAccountTest.php`; `QueryBudgetTest.php`; `Fin/Feature/StoreCommissionPayoutTest.php` (barbeiro na listagem completa); `docs/arquitetura.md` (linha do fluxo `Orchestrator/CommissionPayout`).
Não tocar: `B/Tenant/Actions/DeleteTenant.php:13-15` e a exclusão da barbearia (a cascata por `tenant_id` já remove; se o teste mostrar que não, pare e diga).
Testes exigidos: os três do AC19 (o de exportação cai se `ListAllCommissionPayouts` perder o escopo do tenant; o de exclusão cai sem a cascata da migration; o de orçamento cai com consulta por recibo) e `StoreCommissionPayoutTest::test_a_team_barber_cannot_list_all_payouts` (cai sem `AssertOwner`).
Gates: G1, G2, G4 (n.a.), G5, G6 (2 tenants), G7, G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='BarbershopAccountTest|QueryBudgetTest|StoreCommissionPayoutTest|ArchitectureTest'`; pronto: comando de backend.

## T9 — Front: base, abas e store (frontend)
Tamanho P · complexidade média · depende de: T7.
Objetivo: a aba "Pagamentos" existe para quem pode ver, com model, API e store prontos.

ACs (literais):
- **AC21** A dona vê a aba "Pagamentos" depois de "Relatório"; o barbeiro com a permissão vê as abas "Relatório" e "Pagamentos" (`BaseTabs` com os painéis `tabpanel`); o barbeiro sem a permissão continua vendo só o aviso, e nenhuma rota de pagamento é pedida. Teste: `FCo/CommissionView.test.ts` › `shows the payouts tab to the owner`, `shows report and payouts to a barber with the permission`, `asks for no payout without the permission`.
- **AC28** (store) Ao trocar de unidade: o store novo e o `commission.store` são limpos; uma resposta atrasada da unidade anterior é descartada. Teste: `FCo/commissionPayout.store.test.ts` › `clear drops the previous unit`, `ignores a late response of the previous unit`.

Achados da auditoria que caem aqui:
- **I1 (importante):** `CommissionView.vue:68,75-86` mostra `BaseTabs` só para a dona e o corpo cai em `v-else` = relatório. Abas quando `tabs.length > 1` (dentro do ramo `canSeeReport`, `:66-67`), ramo explícito `activeTab === 'payouts'` antes do `v-else`, e a aba também na lista do barbeiro (`:40`).
- **I2 (importante):** a aba é `ref` local (`:31`): refletir na URL (`?aba=pagamentos`), como `F/Domain/Settings/SettingsView.vue:51`.
- M6: um painel `tabpanel` por aba, como `CashierHistoryView.vue:175-183`.

Arquivos a criar: `FP/commissionPayout.model.ts`, `commissionPayout.api.ts` (`snake_case` ↔ `camelCase`), `commissionPayout.store.ts` (`clear()` e descarte de resposta atrasada, como `F/Domain/Cashier/cashier.store.ts`), `CommissionPayoutsPanel.vue` (casca com `payouts.intro`, `<section class="space-y-4">`, sem `<main>` nem `pb-28`); `FCo/fakeCommissionPayoutApi.ts`, `commissionPayout.store.test.ts`, `commissionPayout.api.test.ts`.
Arquivos a editar: `FP/CommissionView.vue:33-41`; `F/Domain/Tenant/organization.store.ts` (`reloadUnitData`: limpar o store novo **e** o `commission.store`); `F/App.vue` (`:46`, limpar na saída da conta); `F/i18n/pt-BR.ts` (`commission.tabs.payouts`, `payouts.intro`, `errors.api.*` da Fase A); `F/types/apiErrorCode.ts`; `F/composables/useApiErrors.ts` (códigos novos e o leitor `paidOn`, ao lado de `businessDate`, `:109`); `FCo/CommissionView.test.ts`.
Não tocar: `components/ui/*`, `backend/`, os painéis de regras, ajustes e simulador.
Testes exigidos: os 3 do AC21 e os 2 do AC28; `CommissionView.test.ts` › `keeps the payouts tab in the address` (I2). Caem se: o ramo `payouts` for removido (o barbeiro veria o relatório na aba); a permissão deixar de esconder a aba; `clear` ou o descarte por geração forem removidos.
Gates: G1 (n.a.), G2 (n.a.), G3, G4 (n.a.), G5, G6 (grep de texto solto), G7 (n.a.), G8 (fica para a T14), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Finance/Commission src/Domain/Tenant`; pronto: comando de frontend.

## T10 — Front: relatório e erro ao reabrir (frontend)
Tamanho P · complexidade média · depende de: T2, T9.
Objetivo: as telas que já existem passam a falar de "pago".

ACs (literais):
- **AC22** No relatório, a comissão paga mostra "Pago em {data}" em texto; abaixo do total aparecem "A pagar" e "Já pago"; "Fechado" continua aparecendo quando há período fechado. Teste: `CommissionView.test.ts` › `tells which entries were paid and the two totals`.
- **AC26** Ao reabrir uma comanda com comissão paga, a tela da comanda mostra `errors.api.commissionPaid` com a data do pagamento. Teste: `F/Domain/Sales/__tests__/TabView.test.ts` › `shows the paid commission error with its date`.
- **AC27** `commission.subtitle` deixa de dizer "o pagamento é feito por fora" (`F/i18n/pt-BR.ts:1633`) e passa ao texto da tabela. Teste: os existentes de `CommissionView` verdes; grep de "feito por fora" = 0.

Achado que cai aqui:
- **I6 (importante):** a tela da agenda que desfaz a conclusão é `F/Dashboard/DashboardView.vue` (`:161-167`, auditoria) e traduz o erro sem dados: passar `paidOn`, como `TabView.vue:93-96`.

Arquivos a editar: `FP/commission.model.ts:64-83`, `commission.api.ts:218-223` (`paidAt`); `CommissionReportPanel.vue:102-105,126-129` ("Pago em" como `<p class="text-xs text-muted">`; os dois totais por `computed`); `F/Domain/Sales/TabView.vue:93-96`; `F/Dashboard/DashboardView.vue`; `F/i18n/pt-BR.ts`; testes `CommissionView.test.ts`, `TabView.test.ts`, `F/Dashboard/__tests__/DashboardView.test.ts`.
Atenção: a 0015 T14 altera o `undo` do `DashboardView.vue` (reabre e depois remove o pagamento). Releia; o erro da reabertura continua sendo o primeiro.
Não tocar: `components/ui/*`, `backend/`, o fluxo de concluir.
Testes exigidos: os dos ACs e `DashboardView.test.ts` › `shows the paid commission date when undo is refused` (I6; cai se `paidOn` não for passado). O do AC22 cai se "A pagar" somar as pagas.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T14), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Finance/Commission src/Domain/Sales src/Dashboard`; pronto: comando de frontend.

## T11 — Front: recibo e desfazer (frontend)
Tamanho P · complexidade média · depende de: T9.
Objetivo: `/painel/comissao/pagamentos/:id` mostra o recibo e a dona desfaz.

ACs (literais):
- **AC25** O recibo mostra o cabeçalho, cada linha com rótulo, data e valor com sinal, e os totais; a dona vê "Desfazer pagamento" com confirmação "Desfazer" / "Desistir" e, depois, o aviso de desfeito; o barbeiro vê o próprio recibo sem esse botão; recibo inexistente mostra o erro traduzido com o caminho de volta. Teste: `FCo/CommissionPayoutView.test.ts` › `shows the lines with a sign and the totals`, `undoes after confirming`, `a barber sees no undo`, `shows the not found error`.
- **AC28** (recibo) o recibo volta para `/painel/comissao`. Teste: `CommissionPayoutView.test.ts` › `leaves the receipt when the unit changes`.

Achados que caem aqui:
- **I4 (importante), parte "Desfazer":** padrão do `CashSessionView.vue:79-90,175-186` (o grupo substitui o botão `danger`, recebe o foco; "Desistir" devolve o foco); depois de desfazer, levar o foco a um alvo estável.
- **I7 (importante):** acrescentar `'commission-payout'` a `MORE_ROUTES` (`F/Dashboard/PanelNav.vue:31`).
- I2 (fim): o "Voltar" do recibo aponta para a comissão na aba "Pagamentos".
- M2: `pb-28` só aqui (página nova). M4: sinal composto com `formatBRL` do valor absoluto, em um só lugar do domínio, como `CashMovementRow.vue:13`.

Arquivos a criar: `FP/CommissionPayoutView.vue`; `FCo/CommissionPayoutView.test.ts`.
Arquivos a editar: `F/router.ts` (`/painel/comissao/pagamentos/:id(\\d+)`, `name: 'commission-payout'`, `meta: { requiresAuth: true, reportScreen: true }`, sem `requiresOwner`); `PanelNav.vue`; `commissionPayout.api.ts`, `.store.ts`, `fakeCommissionPayoutApi.ts`; `F/i18n/pt-BR.ts` (`commission.receipt.*`); `F/Dashboard/__tests__/PanelNav.test.ts`.
Layout: ver "Recibo" na auditoria (`CashSessionView.vue:126-136,166-171,203-210`).
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: os 4 do AC25, o do AC28 e `PanelNav.test.ts` › `marks more as active on the payout receipt` (I7). `a barber sees no undo` cai se o `isOwner` for removido.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T14), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Finance/Commission src/Dashboard`; pronto: comando de frontend.

## T12 — Front: prévia e registrar pagamento (frontend)
Tamanho P · complexidade média · depende de: T11.
Objetivo: a dona vê o que há a pagar e registra.

ACs (literais):
- **AC23** Na aba, a dona escolhe o profissional (a lista traz também quem está desativado ou removido) e o período e pede a prévia; a prévia mostra o nome, a quantidade e a soma das comissões, o total a pagar e, quando houver, o aviso de comissões anteriores; "Registrar pagamento" pede um segundo toque em "Registrar" (com "Desistir"), sem `window.confirm`; depois de registrar aparece "Pagamento registrado." com "Ver recibo" e a lista recarrega; nada a pagar mostra o vazio e nenhum botão de registrar; `COMMISSION_PAYOUT_STALE` aparece traduzido e a prévia é pedida de novo; os demais erros da API aparecem traduzidos e o formulário continua preenchido. Teste: `FCo/CommissionPayoutForm.test.ts` › `shows what there is to pay`, `warns about older unpaid commissions`, `registers after confirming`, `shows the empty state`, `reloads the preview when the total changed`, `shows the translated API error`. (O recarregar da lista é provado na T13.)
- **AC28** (aba) a aba, se aberta, recarrega com a unidade nova.

Achados que caem aqui:
- **I4 (importante), parte "Registrar":** padrão do `CashierCloseForm.vue:73-82,101,145-155` (grupo substitui os botões, empilhado, recebe o foco, "Desistir" devolve). Mudar profissional ou período **limpa a prévia e a pergunta**; o envio leva `staff_id`, `from`, `to` e o total **da prévia mostrada**, não dos campos. Depois de registrar, foco em alvo estável.
- M1: chaves novas `commission.payouts.previewLoading` ("Calculando") e `payouts.previewFailed` ("Não foi possível calcular o que há a pagar."). M5: travar os botões durante o envio (`CashierCloseForm.vue:84-87,147`). M7: `BaseCard` e botões `size="lg" block`; não retocar as outras abas. Não passar `hint` ao `MetricCard`.

Arquivos a criar: `FP/CommissionPayoutForm.vue`; `FCo/CommissionPayoutForm.test.ts`.
Arquivos a editar: `CommissionPayoutsPanel.vue`, `.api.ts`, `.store.ts`, `.model.ts`, `fakeCommissionPayoutApi.ts`, `F/i18n/pt-BR.ts`.
Opções do profissional: todos os membros de `useTeamStore`, como `CommissionReportPanel.vue:30-33`, sem "Todos". "De" e "Até": `CommissionReportPanel.vue:22-24,88-91`.
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: os 6 do AC23 e `clears the preview when the barber or the period changes` (I4; cai se a limpeza for removida), `reloads when the unit changes` (AC28).
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T14), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Finance/Commission`; pronto: comando de frontend.

## T13 — Front: lista de pagamentos (frontend)
Tamanho P · complexidade média · depende de: T12.
Objetivo: os recibos do período, para a dona e para o barbeiro.

ACs (literais):
- **AC24** A lista mostra período, "Pago em {data}" e total de cada recibo (com o nome, para a dona), "Desfeito" em texto nos desfeitos, "Carregar mais" enquanto houver `next_cursor`, vazio e erro com "Tentar de novo"; cada item leva ao recibo. Teste: `FCo/CommissionPayoutList.test.ts` › `lists the payouts of the period`, `loads the next slice`, `marks an undone payout in text`, `shows empty and error`.
- **AC28** (aba) a aba, se aberta, recarrega com a unidade nova.

Achado que cai aqui:
- **I3 (importante):** em vez de `divide-y`, `<ul class="grid gap-3">` de `RouterLink` em cartão, como `CashierHistoryView.vue:216-244` (classes de foco em `:220`); "Desfeito" no selo inline `rounded-full bg-raised px-3 py-1 text-xs font-bold text-ink ring-1 ring-line` (`:224`).
- M1: `payouts.loadingMore` ("Carregando") e `payouts.loadMoreFailed` ("Não foi possível carregar mais."), estados de `CashierHistoryView.vue:253-258`.

Arquivos a criar: `FP/CommissionPayoutList.vue`; `FCo/CommissionPayoutList.test.ts`.
Arquivos a editar: `CommissionPayoutsPanel.vue`, `.store.ts`, `fakeCommissionPayoutApi.ts`, `F/i18n/pt-BR.ts`.
Barbeiro: a mesma lista, sem formulário e sem nome. O período inicial usa o mês atual, como o relatório.
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: os 4 do AC24, `reloads after a payment is registered` (AC23, fim), `a barber sees the list without the form or the names` (cai se o `isOwner` for removido), `reloads when the unit changes`.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T14), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Finance/Commission`; pronto: comando de frontend.

## T14 — Fechamento da Fase A (orquestrador)
Tamanho P · complexidade baixa · depende de: T8, T10, T13.
Objetivo: gates e smoke da Fase A.

ACs (literais):
- **AC29** Todo texto novo vem de `F/i18n/pt-BR.ts` (`commission.*`, `errors.api.*`); telas sem rolagem horizontal em 375 px. Gate: G6 (grep) e G8 (smoke 375 px e desktop).
- **AC18** e **AC13**, como regressão sobre a fase.

Arquivos a criar: `docs/planos/pagamento-de-comissao/06-gates-tarefa-14.md`. Editar: `00-status.md`, seção 7 da decisão, `docs/proximos-passos.md`, e o roteiro `docs/planos/comanda/08-roteiro-mysql-travas.md` (ordem R17, Rk2). Sem código: falha vira correção na tarefa de origem.
Smoke (G8): dona paga, vê o recibo, volta para a aba "Pagamentos", desfaz, tenta reabrir comanda paga (vê a data) e desfaz conclusão pela agenda; barbeiro vê só os próprios; barbeiro sem a permissão vê só o aviso; 375 px e desktop; conferir as 4 abas da dona em 375 px (M3: "Pagamentos" pode ficar no esmaecido até rolar; a página não rola na horizontal). Sem navegador na nuvem: registrar "fechada com ressalva" e o roteiro.
Testes exigidos: suítes completas; grep de texto solto nos `.vue` do diff.
Gates: G1 a G10 sobre a Fase A (G7: k6 e Lighthouse `n.a.`, nenhuma rota pública).
Comandos: os dois de pronto; `cd backend && composer audit --no-dev`; `cd frontend && npm audit --omit=dev --audit-level=high`.

---

## Fase B — vale, bonificação e desconto no recibo

## T15 — `Finance`: avulsos, esquema e Actions (backend)
Tamanho P · complexidade alta (migration em tabela de linhas que já pode ter dados; dinheiro) · depende de: T14.
Objetivo: guardar lançamentos avulsos.

ACs (literais; a parte de HTTP é da T16):
- **AC30** (domínio) o lançamento é gravado com `created_by` e `paid_at` nulo.
- **AC31** (domínio) remove o pendente; o que já está em recibo: 409 `COMMISSION_EXTRA_SETTLED`; inexistente ou de outro tenant: 404 `COMMISSION_EXTRA_NOT_FOUND`.

Migration:
- `commission_extras`: `id`; `tenant_id` (FK `tenants`, cascata); `staff_id` `unsignedBigInteger`, sem FK; `kind` `string(10)` (`bonus` | `discount` | `advance`); `amount_in_cents` `unsignedInteger`; `description` `string(40)`; `date` `date`; `paid_at` `timestamp` anulável; `created_by` `unsignedBigInteger`, sem FK; timestamps. Índice `(tenant_id, staff_id, date, id)`.
- `commission_payout_lines.commission_extra_id`: anulável, FK `commission_extras`, `nullOnDelete`; única `(tenant_id, commission_extra_id)`.

Arquivos a criar: a migration; `B/Finance/Models/CommissionExtra.php`; `Enums/CommissionExtraKind.php`; `Data/CommissionExtraData.php` e a Data de gravação; `Actions/CreateCommissionExtra.php`, `DeleteCommissionExtra.php`, `ListCommissionExtras.php` (todas com `AssertOwner`); `Exceptions/CommissionExtraNotFoundException.php`, `CommissionExtraSettledException.php`; `Fin/Feature/CommissionExtraActionsTest.php`.
Arquivos a editar: `CommissionPayoutLine.php`; `Fin/Feature/CommissionPayoutUniqueTest.php`, `CommissionPayoutTenantTest.php`.
Não tocar: rotas, `Orchestrator/*`, `Cashier/*`, `frontend/`.
Testes exigidos: `CommissionExtraActionsTest::test_records_a_pending_extra`; `::test_a_settled_extra_is_not_removed` (cai sem o guarda de `paid_at`); `::test_other_tenant_extra_is_not_found` (cai sem o escopo); `::test_a_team_barber_is_refused` (provedor nas 3 Actions; cai sem `AssertOwner`); `CommissionPayoutUniqueTest::test_database_refuses_the_same_extra_in_two_payouts`; `CommissionPayoutTenantTest::test_models_are_scoped_by_tenant` (ganha o model).
Gates: G1, G2, G4 (n.a.), G5, G6, G7 (n.a.), G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CommissionExtra|CommissionPayout|ArchitectureTest'`; pronto: comando de backend.

## T16 — API dos avulsos e exportação (backend)
Tamanho P · complexidade alta (dinheiro, LGPD) · depende de: T15.
Objetivo: `GET`, `POST` e `DELETE finance/commission/extras`.

ACs (literais):
- **AC30** Dado a dona, quando envia `POST extras` com `staff_id`, `kind` (`bonus`, `discount` ou `advance`), `amount_in_cents` (1 a 10.000.000), `description` (1 a 40) e `date`, então o lançamento é gravado com `created_by` e `paid_at` nulo; campo fora do limite, data a mais de 366 dias do hoje da unidade ou tipo desconhecido: 422; profissional de outro tenant: 404 `STAFF_NOT_FOUND`.
- **AC31** `GET extras` devolve os lançamentos do profissional no período, com `paid_at`. `DELETE extras/{id}` remove o pendente; o que já está em recibo: 409 `COMMISSION_EXTRA_SETTLED`; inexistente ou de outro tenant: 404 `COMMISSION_EXTRA_NOT_FOUND`. Barbeiro: 403 `OWNER_REQUIRED` nas três rotas.
- **AC39** (parte) A exportação traz `commission.extras` só do tenant atual; excluir a barbearia remove os avulsos dela; `GET extras` com 1 ou 30, mesma contagem e ≤ 8.

Arquivos a criar: `B/Orchestrator/CommissionPayout/Actions/AddCommissionExtra.php` (resolve o profissional no tenant), `RemoveCommissionExtra.php`, `ListStaffCommissionExtras.php`; `Data/CommissionExtraInputData.php`, `CommissionExtraListQueryData.php`; `OPay/CommissionExtraTest.php`; em `Finance`, a leitura completa para exportação (Action própria, com `AssertOwner`).
Arquivos a editar: controller, rotas, `ExportBarbershopData.php:84-89`, `BarbershopAccountTest.php`, `QueryBudgetTest.php`.
Testes exigidos: `CommissionExtraTest::test_owner_records_an_extra`, `::test_invalid_extra_is_rejected` (provedor com os limites), `::test_staff_of_another_unit_is_not_found` (cai sem a resolução do profissional), `::test_lists_the_extras_of_the_staff`, `::test_only_a_pending_extra_is_removed`, `::test_other_tenant_extra_is_not_found`, `::test_team_barber_is_refused`; `BarbershopAccountTest::test_export_includes_the_commission_extras_of_this_barbershop_only` (inclui a exclusão); `QueryBudgetTest::test_commission_extras_take_the_same_queries_whatever_the_count` (≤ 8).
Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='CommissionExtra|BarbershopAccountTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T17 — Leitura dos vales e trava no caixa (backend)
Tamanho P · complexidade alta (cruza `Cashier` × `Finance`; `staff_id` sem FK) · depende de: T14.
Objetivo: ler os vales do profissional e impedir que um vale descontado saia do caixa. Vem antes da T18, para nunca existir vale descontado sem a trava.

ACs (literais):
- **AC32** `Cashier\ListStaffAdvances` devolve só movimentos `advance` daquele `staff_id`, deste tenant, com `occurred_on` no intervalo; um vale de **outro tenant com o mesmo número de `staff_id`** nunca vem; sangria, reposição e despesa nunca vêm. `ArchitectureTest` segue verde (`Cashier` importa só `Cashier`, `Tenant`, `Shared`).
- **AC36** Remover do caixa um vale que está em recibo: 409 `CASH_ADVANCE_SETTLED` com `data` = `{payout_id, paid_on}`; o movimento e o saldo previsto não mudam. Vale não descontado sai como hoje. Remover reposição, sangria ou despesa faz o mesmo número de consultas de antes; remover vale faz exatamente 1 a mais.
- **AC37** (parte) o vale continua sem alterar `commission_entries` (o teste do AC7 do caixa segue verde sem alterar asserts).
- **AC38** (remoção) na remoção do vale, a conferência em `Finance` é uma leitura com trava feita depois de apagar o movimento.

Passos: medir antes o número de consultas de remover cada tipo e fixar no teste; depois editar.
Arquivos a criar: `B/Cashier/Actions/ListStaffAdvances.php` (`staff_id`, `from`, `until`, ids opcionais, `lock`); `B/Finance/Actions/ListSettledCashAdvanceIds.php`, `AssertCashAdvanceNotSettled.php` (leitura com trava); `B/Finance/Exceptions/CashAdvanceSettledException.php`; `Cx/Feature/StaffAdvancesTest.php`.
Arquivos a editar: `B/Orchestrator/Cashier/Actions/RemoveCashMovement.php:29-40` (se o removido é `advance`, depois de `deleteMovement`); `OCx/CashMovementTest.php`; `Fin/Feature/CommissionPayoutTenantTest.php`; `QueryBudgetTest.php`.
Não tocar: `DeleteCashMovement.php`, `AddCashMovement.php`, `Orchestrator/Tab/*`, `frontend/`.
Testes exigidos:
| AC | Arquivo › método | Cai se |
|---|---|---|
| AC32 | `StaffAdvancesTest::test_lists_only_the_advances_of_the_staff_in_the_range` | o filtro de `kind`, `staff_id` ou datas for removido |
| AC32 | `::test_same_staff_number_of_another_tenant_never_comes` | a leitura usar `withoutTenantScope()` ou `DB::table` |
| AC36 | `CashMovementTest::test_a_settled_advance_cannot_be_removed` (linha criada pelo model) | a chamada a `AssertCashAdvanceNotSettled` for removida |
| AC36 | `::test_a_pending_advance_is_removed_as_before` | a conferência recusar vale livre |
| AC36 | `QueryBudgetTest::test_removing_an_advance_costs_one_query_more_than_another_movement` | a conferência rodar para outros tipos |
| AC38 | `CashMovementTest::test_the_settlement_check_is_a_locking_read_after_the_delete` | a trava sair ou a conferência vir antes do `delete` |
| G6 | `CommissionPayoutTenantTest::test_settled_advances_are_read_only_from_this_tenant` | as duas leituras de `Finance` perderem o escopo |

Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10 (ordem R17).
Comandos: `cd backend && php artisan test --filter='StaffAdvancesTest|CashMovementTest|CommissionPayoutTenantTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T18 — Vales e avulsos na prévia, no pagamento e no desfazer (backend, com o envio do front)
Tamanho M (≤ 1 dia) · complexidade alta (`Orchestrator` cruzando `Finance` × `Cashier`, dinheiro, travas) · depende de: T16, T17.
Não é P porque prévia e pagamento têm de mudar juntos: a prévia somando vales com o pagamento sem eles daria `STALE` em toda tentativa.

ACs (literais):
- **AC33** A prévia passa a trazer `cash_advances` (R12) e `extras` (R13), e `net_in_cents` = comissões + bonificações − descontos − vales, com tudo incluído. Vale já descontado, vale com mais de 366 dias antes de `to`, vale posterior a `to` e avulso pago não vêm.
- **AC34** `POST payouts` com `cash_advance_ids` e `extra_ids`: cada incluído vira uma linha do tipo certo com data, descrição e valor; os avulsos incluídos ganham `paid_at`; o que ficou de fora continua pendente. Id que não está pendente, é de outro profissional ou de outro tenant: 409 `COMMISSION_PAYOUT_STALE`, nada gravado. Total negativo: 422 `COMMISSION_PAYOUT_NEGATIVE`, nada gravado. Recibo só com avulsos (sem comissão) e recibo de total 0 são aceitos.
- **AC35** Um vale do caixa é descontado uma vez: o banco recusa o mesmo `cash_movement_id` em duas linhas do tenant; depois do pagamento ele some da prévia; ao desfazer o pagamento ele volta, e os avulsos voltam a `paid_at` nulo.
- **AC37** Pagamento, avulso e vale não criam despesa e não mudam `finance/month-to-date`.
- **AC38** (pagamento) No pagamento, os vales escolhidos são lidos por `id IN (...)` com `lockForUpdate`, depois das comissões.
- **AC39** (parte) a prévia faz a mesma contagem de consultas com 1 ou 20 vales e ≤ 13; pagar, ≤ 18. (Desfazer, ≤ 13, tabela da seção 5.)

Arquivos a criar: `B/Finance/Actions/ListPayableCommissionExtras.php` (e a trava por id dos escolhidos); `B/Orchestrator/CommissionPayout/Data/PayableCashAdvanceData.php`.
Arquivos a editar: `PreviewCommissionPayout.php`, `PayCommissions.php`, as Data de prévia e de pagamento (`cash_advance_ids`, `extra_ids`: obrigatórios, inteiros ≥ 1, distintos, até 200, lista vazia vale), `StoreCommissionPayout.php`, `StoreCommissionPayoutData`, `VoidCommissionPayout.php`; testes `CommissionPayoutPreviewTest`, `PayTest`, `UndoTest`, `UniqueTest`, `ConcurrencyTest`, `Fin/Feature/MonthToDateTest.php`, `QueryBudgetTest.php`; **E4:** `FP/commissionPayout.api.ts`, `.model.ts`, `.store.ts`, `fakeCommissionPayoutApi.ts` e seus testes, só para enviar todos os ids da prévia (o padrão "tudo ligado"); os interruptores são da T20.
Ordem em `PayCommissions` (E2): profissional → `LockPayableCommissionEntries` → vales com trava por id (conferindo que todos vieram, são deste profissional e não estão descontados) → avulsos com trava por id (idem) → `StoreCommissionPayout` (`UPDATE` de avulsos com `paid_at IS NULL` e contagem conferida).
Janela do vale: `occurred_on` até `to` e no máximo 366 dias antes de `to`.
Testes exigidos:
| AC | Arquivo › método | Cai se |
|---|---|---|
| AC33 | `CommissionPayoutPreviewTest::test_preview_brings_pending_advances_and_extras` | vale ou avulso não entrar no total |
| AC33 | `::test_settled_old_and_future_items_stay_out` | a janela de 366 dias, o "até `to`", o `paid_at` nulo ou o desconto dos já usados for removido |
| AC34 | `CommissionPayoutPayTest::test_chosen_advances_and_extras_become_lines`, `::test_left_out_items_stay_pending` | todos os pendentes forem incluídos à força |
| AC34 | `::test_a_foreign_or_settled_id_is_refused` (provedor: outro profissional, outro tenant, pago, inexistente) | a conferência "todos vieram e são deste profissional" for removida. O caso "já descontado" também é segurado pela única do banco |
| AC34 | `::test_negative_net_is_refused` (`expected` 0) | a ordem E1 voltar (sairia `STALE`) ou a recusa sumir |
| AC34 | `::test_a_payout_of_extras_only_is_accepted` (e total 0) | "sem comissão" virar vazio |
| AC35 | `CommissionPayoutUniqueTest::test_database_refuses_the_same_advance_in_two_payouts`; `CommissionPayoutUndoTest::test_undo_returns_advances_and_extras_to_pending` | a única sair; o desfazer não limpar `paid_at` dos avulsos |
| AC37 | `MonthToDateTest::test_payouts_and_extras_do_not_change_the_month`; `CashMovementTest::test_advance_writes_no_expense_and_no_commission` (existente) | o pagamento criar despesa |
| AC38 | `CommissionPayoutConcurrencyTest::test_advances_are_locked_by_id_after_the_entries` | a ordem inverter ou a trava sair |
| AC39 | `QueryBudgetTest::test_commission_payout_preview_takes_the_same_queries_whatever_the_advances` (≤ 13) e os de pagar (≤ 18) e desfazer (≤ 13) | consulta por vale |

Sobre os tetos: os testes de pagar e desfazer nasceram na Fase A com ≤ 14 e ≤ 12. Só suba para os números da Fase B se o medido passar do teto antigo, registrando antes e depois em `06-gates-tarefa-18.md`; é a única mudança permitida em assert existente (a tabela da seção 5 a prevê). Acima da tabela, pare.
Gates: G1, G2, G3, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10 (ordem R17).
Comandos: `cd backend && php artisan test --filter='CommissionPayout|CommissionExtra|MonthToDateTest|CashMovementTest|QueryBudgetTest|ArchitectureTest'`; `cd frontend && npx vitest run src/Domain/Finance/Commission`; pronto: os dois comandos de pronto.

## T19 — Front: painel de avulsos (frontend)
Tamanho P · complexidade média · depende de: T16.
Objetivo: lançar e remover avulsos na aba.

AC (literal):
- **AC40** O painel "Bonificações, descontos e vales" lança um avulso (tipo com rótulo, valor, data, descrição obrigatória), lista os pendentes do profissional escolhido e remove em dois toques; erro da API aparece traduzido e o formulário continua preenchido. Teste: `FCo/CommissionExtrasPanel.test.ts` › `records an extra`, `requires a description`, `removes after confirming`, `shows the translated API error`.

Achado que cai aqui: **I4 (importante), parte "Remover":** padrão do `CashMovementRow.vue:46-63` (botão de ícone `size-11`, dois botões). M1: `commission.extras.loading` ("Carregando os lançamentos") e `extras.loadFailed` ("Não foi possível carregar os lançamentos.").
Arquivos a criar: `FP/CommissionExtrasPanel.vue`; `FCo/CommissionExtrasPanel.test.ts`.
Arquivos a editar: `CommissionPayoutsPanel.vue`, `.api.ts`, `.model.ts`, `.store.ts`, `fakeCommissionPayoutApi.ts`, `F/i18n/pt-BR.ts` (`commission.extras.*`, `errors.api.commissionExtra*`), `F/types/apiErrorCode.ts`, `F/composables/useApiErrors.ts`.
Usar: `ChoiceChips` com `label` (como `CashMovementSheet.vue:147`), `TextField` `inputmode="decimal"` e `type="date"`.
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: os 4 do AC40 e `drops the extras of the previous unit` (cai se o `clear` não zerar a lista).
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T21), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Finance/Commission`; pronto: comando de frontend.

## T20 — Front: vales e avulsos na prévia, recibo e textos (frontend)
Tamanho P · complexidade média · depende de: T18, T19.
Objetivo: a dona liga e desliga cada desconto antes de registrar.

ACs (literais):
- **AC41** Na prévia, cada vale e cada avulso aparece com um `ToggleSwitch` ligado e rótulo com tipo, valor e data; desligar tira o valor do total; total negativo desabilita "Registrar pagamento" e mostra `payouts.negative`; o envio leva só os ids ligados e o total mostrado. Teste: `CommissionPayoutForm.test.ts` › `lists advances and extras switched on`, `switching one off changes the total`, `blocks a negative total`, `sends only what is switched on`.
- **AC42** O recibo mostra as linhas de vale, bonificação e desconto com rótulo e sinal; `cashier.movement.advanceHint` deixa de dizer "ainda é feito à mão" (`F/i18n/pt-BR.ts:480`); na tela do caixa, `CASH_ADVANCE_SETTLED` aparece traduzido com a data. Teste: `CommissionPayoutView.test.ts` › `shows advances bonuses and discounts with a sign`; `FCx/CashierView.test.ts` › `shows the settled advance error with its date`; grep de "feito à mão" = 0.

Detalhes da auditoria: `ToggleSwitch hide-label` com o texto visível na linha (`CommissionAdjustmentsPanel.vue:176-190`); novo total anunciado em região `aria-live="polite"` (`CashierCloseForm.vue:133`); texto do negativo em `text-ink`, na caixa de aviso; M4 (sinal). Mexer em um interruptor desfaz a pergunta de confirmação.
Arquivos a editar: `CommissionPayoutForm.vue`, `CommissionPayoutView.vue`, `commissionPayout.store.ts`, `.model.ts`, `fakeCommissionPayoutApi.ts`, `F/i18n/pt-BR.ts`, `F/types/apiErrorCode.ts`, `F/composables/useApiErrors.ts`, `F/Domain/Cashier/CashierView.vue`, testes citados.
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: os dos ACs. `sends only what is switched on` cai se voltar o "envia tudo" da T18.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T21), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Finance/Commission src/Domain/Cashier`; pronto: comando de frontend.

## T21 — Fechamento da Fase B (orquestrador)
Tamanho P · complexidade baixa · depende de: T20.
AC (literal, parte B):
- **AC51** Todo texto novo das Fases B e C vem de `F/i18n/pt-BR.ts`; telas sem rolagem horizontal em 375 px. Gate: G6 e G8.

Arquivos: `06-gates-tarefa-21.md`, `00-status.md`, seção 7 da decisão, `docs/proximos-passos.md`.
Smoke: lançar avulso de cada tipo; dar um vale no caixa; ver os dois na prévia; desligar um vale; pagar; tentar remover o vale descontado no caixa; desfazer e ver os itens voltarem; 375 px e desktop.
Testes exigidos: suítes completas; grep de texto solto. Avisar o dono do Rk5 (vales antigos aparecem como pendentes no primeiro pagamento).
Gates: G1 a G10 sobre a Fase B.
Comandos: os dois de pronto; `composer audit --no-dev`; `npm audit --omit=dev --audit-level=high`.

---

## Fase C — pagar com o dinheiro do caixa

## T22 — Caixa: tipo `payout` e recusas (backend)
Tamanho P · complexidade alta (muda enum e totais do caixa) · depende de: T21. A 0015 T14 deve estar fechada (spec, seção 10).
Objetivo: o caixa entende a saída de pagamento de comissão, sem ainda ninguém criá-la.

ACs (literais):
- **AC43** O saldo previsto do caixa subtrai o tipo `payout`, e os totais trazem `payouts_in_cents`. `POST cashier/current/movements` com `kind = payout`: 422, nada criado.
- **AC47** `DELETE cashier/current/movements/{id}` de um movimento `payout`: 409 `CASH_MOVEMENT_OF_PAYOUT`; o movimento e o recibo não mudam.
- **AC48** (parte) `GET cashier/current` faz a mesma contagem de antes, com e sem movimento `payout`; os tetos de fechamento de comanda seguem verdes sem alterar asserts.

Arquivos a criar: `B/Orchestrator/Cashier/Exceptions/CashMovementOfPayoutException.php`.
Arquivos a editar: `B/Cashier/Enums/CashMovementKind.php:9-12`; `B/Cashier/Support/CashSessionTotals.php:16-26`; `B/Cashier/Data/CashSessionTotalsData.php`; `B/Orchestrator/Cashier/Data/CashierSessionData.php` e `Actions/PresentCashierSession.php`; `Data/AddCashMovementData.php:25-26`; `Actions/RemoveCashMovement.php` (recusa sem consulta, dentro da transação); `Cx/Unit/CashSessionTotalsTest.php`; `OCx/CashMovementTest.php`; testes com JSON exato (Rk3). Conferir `ListCashierHistory` e `ListCashMovements` (`:60` usa `CashMovementKind::cases()`).
Sem migration (`cash_movements.kind` é `string(12)`).
Testes exigidos: `CashSessionTotalsTest::test_expected_subtracts_commission_payouts` (cai se a subtração sair); `CashMovementTest::test_a_payout_movement_cannot_be_typed` (cai sem a regra na Data); `CashMovementTest::test_a_payout_movement_is_only_removed_by_undoing_the_payout` (cai sem a recusa); `QueryBudgetTest::test_current_cashier_takes_the_same_queries_whatever_the_movements` (existente; acrescentar cenário com `payout`, e um vale nos dois cenários).
Gates: G1, G2, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10.
Comandos: `cd backend && php artisan test --filter='Cashier|CashMovement|CashSession|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.

## T23 — Front: tipo `payout` nas telas do caixa (frontend)
Tamanho P · complexidade média · depende de: T22. Vem antes da T24, para o movimento nunca aparecer sem rótulo.

AC (literal):
- **AC50** (frontend) Nas telas do caixa, o movimento `payout` aparece com o rótulo "Pagamento de comissão" e sinal `−`, entra em "Saídas", no total por tipo do detalhe e no filtro do histórico, não tem "Remover" e **não** aparece nos tipos de "Novo movimento". Teste: `FCx/CashierView.test.ts` › `counts commission payouts as outflows without a remove button`; `FCx/CashMovementSheet.test.ts` › `does not offer the payout kind`; `FCx/CashierHistoryView.test.ts` › `filters movements by the payout kind`.

Arquivos a editar: `F/Domain/Cashier/cashier.model.ts`, `cashier.api.ts` (`payoutsInCents`), `CashierView.vue:57-60`, `CashSessionView.vue:47-50`, `CashMovementSheet.vue:42` (filtrar), `CashMovementRow.vue`, `fakeCashierApi.ts`, `F/i18n/pt-BR.ts` (`cashier.kind.payout`, `errors.api.cashMovementOfPayout`), `F/types/apiErrorCode.ts`, `F/composables/useApiErrors.ts`, os 3 arquivos de teste.
Não tocar: `components/ui/*`, `backend/`.
Testes exigidos: os 3 do AC50; o da folha cai se o filtro sair.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T26), G9, G10.
Comandos: `cd frontend && npx vitest run src/Domain/Cashier`; pronto: comando de frontend.

## T24 — Pagar e desfazer pelo caixa (backend, com o envio do front)
Tamanho P · complexidade alta (`Orchestrator` cruzando `Finance` × `Cashier`, dinheiro, travas) · depende de: T23.

ACs (literais):
- **AC44** `POST payouts` com `source = cashier` e caixa aberto: nasce 1 movimento `payout` no caixa aberto com valor = `net`, `staff_id`, `occurred_on` = hoje da unidade e `created_by`; o recibo guarda `source = cashier` e `cash_movement_id`. Sem caixa aberto: 409 `CASH_SESSION_NOT_OPEN`. Com `net` = 0: 422. Se qualquer passo falhar, nem o movimento nem o recibo ficam gravados. Valor acima do saldo previsto é aceito. Com `source = outside`, nenhum movimento nasce e o caixa não é lido com trava.
- **AC45** A prévia traz `cashier_open`.
- **AC46** Desfazer um recibo pago pelo caixa: com o caixa dele aberto, o movimento some e o previsto volta; com o caixa fechado, 409 `CASH_SESSION_CLOSED` com `data` = `{cash_session_id, business_date}` e nada muda (o recibo continua válido e as comissões pagas); depois de reabrir o caixa, desfaz.
- **AC48** Orçamento: pagar pelo caixa, ≤ 20 e mesma contagem com 1 ou 50 comissões; desfazer, ≤ 16. No pagamento, a ordem é comissões → caixa → vales (conferida na lista de consultas). (Prévia ≤ 14, tabela da seção 5.)

Passos: `PayCommissions`: comissões travadas → (`cashier`) `FindOpenCashSession(lock: true)` → vales → avulsos → `StoreCashMovement` (`kind = payout`, `amount` = `expected_net_in_cents`, `staff_id`, hoje) → `StoreCommissionPayout` com `cash_movement_id` (qualquer recusa desfaz o movimento). `UndoCommissionPayout`: `VoidCommissionPayout`, depois `Cashier\DeleteCashMovement` se houver `cash_movement_id`. Com `source = cashier`, a Data exige `expected_net_in_cents` ≥ 1 (é o 422 do "net = 0"). O limite de 10.000.000 do movimento digitado à mão não se aplica aqui.
Arquivos a editar: `PayCommissions.php`, `UndoCommissionPayout.php`, `PreviewCommissionPayout.php`, as Data de pagamento (`source` obrigatório) e de prévia; testes `CommissionPayoutPayTest`, `UndoTest`, `PreviewTest`, `ConcurrencyTest`, `QueryBudgetTest.php`; **E4:** `FP/commissionPayout.api.ts` envia `source: 'outside'` (e a fake e os testes).
Não tocar: `StoreCashMovement.php`, `DeleteCashMovement.php`, `Finance` importando `Cashier` (proibido), `Orchestrator/Tab/*`.
Testes exigidos:
| AC | Arquivo › método | Cai se |
|---|---|---|
| AC44 | `CommissionPayoutPayTest::test_paying_from_the_cashier_records_a_movement` (com saldo menor que o valor) | o movimento não nascer ou o id não for guardado |
| AC44 | `::test_cashier_source_needs_an_open_session`, `::test_a_zero_payout_cannot_come_from_the_cashier` | o guarda correspondente sair |
| AC44 | `::test_a_failed_payout_leaves_no_movement` (`expected` errado) | `DB::transaction` sair de `PayCommissions` |
| AC44 | `::test_outside_source_ignores_the_cashier` | o caixa ser travado sempre |
| AC45 | `CommissionPayoutPreviewTest::test_preview_tells_whether_a_cash_session_is_open` (dois tenants) | `cashier_open` ignorar o tenant |
| AC46 | `CommissionPayoutUndoTest::test_undo_removes_the_cash_movement`, `::test_undo_is_refused_while_the_session_is_closed`, `::test_after_reopening_the_session_it_undoes` | a chamada a `DeleteCashMovement` sair, ou a `DB::transaction` de `UndoCommissionPayout` (o recibo ficaria desfeito) |
| AC48 | `QueryBudgetTest::test_paying_commissions_from_the_cashier_stays_within_budget` (≤ 20) e o de desfazer (≤ 16; mesma regra de teto da T18) | consulta por linha |
| AC48 | `CommissionPayoutConcurrencyTest::test_the_cash_session_is_locked_before_the_advances` | a ordem comissões → caixa → vales mudar |

Gates: G1, G2, G3, G4 (n.a.), G5, G6, G7, G8 (n.a.), G9, G10 (ordem R17).
Comandos: `cd backend && php artisan test --filter='CommissionPayout|Cashier|CashMovement|QueryBudgetTest|ArchitectureTest'`; `cd frontend && npx vitest run src/Domain/Finance/Commission`; pronto: os dois comandos de pronto.

## T25 — Front: origem do pagamento (frontend)
Tamanho P · complexidade média (altera componente compartilhado, só por acréscimo) · depende de: T24.

AC (literal):
- **AC49** (frontend) A prévia mostra "De onde sai o dinheiro" (`ChoiceChips` com rótulo) com "Por fora" marcado; sem caixa aberto, "Do caixa aberto" fica desabilitado e `payouts.cashierClosedHint` aparece; o recibo diz a origem; ao desfazer com o caixa fechado, `CASH_SESSION_CLOSED` aparece traduzido com a data do caixa. Teste: `CommissionPayoutForm.test.ts` › `offers the cashier only with an open session`, `sends the chosen source`; `CommissionPayoutView.test.ts` › `tells where the money came from`, `shows the closed cash session error with its date`.

Achado que cai aqui:
- **I5 (importante):** `ChoiceChips` não tem opção desabilitada (`F/components/ui/ChoiceChips.vue:2-5,16-30`). **Alteração do componente existente, não componente novo** (é a única em `components/ui` em todo o módulo): `disabled?: boolean` em `ChoiceOption`, `:disabled` no botão, `disabled:cursor-not-allowed disabled:opacity-40` como `BaseButton.vue:61`, sem o `hover:-translate-y-0.5`. Fazer e testar antes da prévia. Consumidores que não podem mudar de comportamento: `CashMovementSheet.vue:147`, `CashierHistoryView.vue:185`, `HistoryPeriodFilter.vue:24`, `TabDiscountForm.vue:57`, `TabPaymentForm.vue:57,60`, `AgendaSeriesCancel.vue:92`, `AppointmentSeriesForm.vue:62`, `AppearanceSettingsTab.vue:56`, `ScheduleSettingsTab.vue:131,135`.

Arquivos a editar: `ChoiceChips.vue`, `F/components/ui/__tests__/ChoiceChips.test.ts`, `CommissionPayoutForm.vue`, `CommissionPayoutView.vue`, `commissionPayout.model.ts`, `.api.ts` (`cashierOpen`, `source`), `.store.ts`, `fakeCommissionPayoutApi.ts`, `F/i18n/pt-BR.ts`, testes citados.
Testes exigidos: os 4 do AC49 e `ChoiceChips.test.ts` › `does not select a disabled option` (cai sem o `:disabled`); testes existentes do componente sem alterar asserts.
Gates: G3, G4 (n.a.), G5, G6, G7 (n.a.), G8 (na T26), G9, G10.
Comandos: `cd frontend && npx vitest run src/components/ui src/Domain/Finance/Commission`; pronto: comando de frontend.

## T26 — Fechamento da Fase C (orquestrador)
Tamanho P · complexidade baixa · depende de: T25.
ACs (literais):
- **AC51** Todo texto novo das Fases B e C vem de `F/i18n/pt-BR.ts`; telas sem rolagem horizontal em 375 px. Gate: G6 e G8.
- **AC48** como regressão (`cashier/current` e tetos de fechamento).

Arquivos: `06-gates-tarefa-26.md`, `00-status.md`, seção 7 da decisão (status "Aplicado"), `docs/proximos-passos.md`.
Smoke: abrir caixa, pagar "Do caixa aberto" e conferir o saldo e o histórico do caixa; tentar remover o movimento; fechar o caixa e tentar desfazer (vê a data); reabrir e desfazer; sem caixa aberto, a opção desabilitada; 375 px e desktop.
Testes exigidos: suítes completas; grep de texto solto.
Gates: G1 a G10 sobre a Fase C.
Comandos: os dois de pronto; `composer audit --no-dev`; `npm audit --omit=dev --audit-level=high`.

---

## AC → tarefa
| AC | Tarefa | AC | Tarefa | AC | Tarefa |
|---|---|---|---|---|---|
| AC1 | T1 | AC18 | todas de backend; T1, T14 | AC35 | T18 |
| AC2 | T4 | AC19 | T8 | AC36 | T17 |
| AC3 | T4 | AC20 | T1, T4, T5, T6, T7 | AC37 | T17, T18 |
| AC4 | T5 | AC21 | T9 | AC38 | T17, T18 |
| AC5 | T3 | AC22 | T10 | AC39 | T16, T18 |
| AC6 | T5 | AC23 | T12, T13 | AC40 | T19 |
| AC7 | T1, T3, T5 | AC24 | T13 | AC41 | T20 |
| AC8 | T6 | AC25 | T11 | AC42 | T20 |
| AC9 | T6 | AC26 | T10 | AC43 | T22 |
| AC10 | T7 | AC27 | T10 | AC44, AC45, AC46 | T24 |
| AC11 | T2, T7 | AC28 | T9, T11, T12, T13 | AC47 | T22 |
| AC12 | T2 | AC29 | T14 | AC48 | T22, T24, T26 |
| AC13 | T5, T14 | AC30, AC31 | T15, T16 | AC49 | T25 |
| AC14 | T1 | AC32 | T17 | AC50 | T23 |
| AC15 | T4, T5, T6, T7 | AC33 | T18 | AC51 | T21, T26 |
| AC16 | T6 | AC34 | T18 | AC17 | T1, T3 a T7 |

## Achados da auditoria → tarefa
I1 e I2: T9 · I3: T13 · I4: T11 (desfazer), T12 (registrar), T19 (remover) · I5: T25 · I6: T10 · I7: T11. Menores: M1 em T12, T13, T19 · M2 e M4 em T11 · M3 em T14 · M5 e M7 em T12 · M6 em T9.
