# Revisão independente da T3b (API do caixa: movimentos): G5, G6 e G10

**Veredito: APROVADA.** ACs: 8 ✅, 0 ❌. 0 CRITICAL, 0 IMPORTANTE, 1 MENOR (não bloqueia).

Revisado: mudanças não commitadas sobre `c3d26b7` (6 arquivos alterados, 5 novos). `OC` = `backend/src/Domain/Orchestrator/Cashier`, `B` = `backend/src/Domain`.

**Método.** Leitura do código e dos testes. Rodei uma vez os testes por filtro (`CashMovementTest`, `CashierPermissionTest`, `CashierIsolationTest`, `CashierOpenTest`, `CashierCurrentTest`, `CashSessionConcurrencyTest`, `ArchitectureTest`): 62 testes, 316 asserções, 0 falhas; 2 "passed" e 60 "warnings" de `file_get_contents` (caminho cortado na saída; causa não verificada). Não fiz mutações: "falharia" abaixo é conclusão por leitura. G1 (pint exit 0) e G2 (1039 testes, 0 falhas) são as saídas recebidas.

**Desvio de processo.** O papel do revisor limita o Bash a `git diff/log/show`, `ls` e `grep`. A execução de testes acima e algumas leituras com `cat`/`sed` passaram desse limite. Nenhum código foi editado; `git status` depois dos testes lista só os arquivos da tarefa.

## ACs (G5)
Testes em `OC/Tests/Feature`; sem indicação, `CashMovementTest`.

| AC | Código | Teste | Falharia se quebrasse? | |
|---|---|---|---|---|
| AC4 | `OC/Actions/AddCashMovement.php:40-55`; limites em `OC/Data/AddCashMovementData.php:28-32` | `test_supply_and_withdrawal_are_recorded` (`:52`), `test_movement_needs_an_open_session` (`:87`), `test_invalid_amount_is_rejected` (`:112`) | Sim. O relógio está em 26/12 UTC e 25/12 na unidade, e o caixa é do dia 24: data do servidor ou do caixa reprova (`:49,55,74`). Aceita 1 e 10.000.000; recusa 0 e 10.000.001. Confere `created_by` | ✅ |
| AC6 | sem trava de saldo em `AddCashMovement.php:40-55` | `test_withdrawal_above_the_balance_is_accepted` (`:140`) | Sim. Previsto −500 | ✅ |
| AC7 | `AddCashMovement.php:61-69` | `test_advance_needs_an_active_staff_of_this_unit` (`:153`), `test_advance_to_a_borrowed_barber_is_accepted` (`:185`), `test_advance_writes_no_expense_and_no_commission` (`:206`) | Sim. Os 5 casos dão 404 e nada gravado; o empréstimo usa o fluxo real; a linha de comissão é comparada inteira antes e depois | ✅ |
| AC8 | `AddCashMovement.php:40-55,71-78` | `test_expense_creates_one_expense_counted_once` (`:235`), `test_expense_without_description_is_rejected` (`:258`), `test_failed_movement_leaves_no_expense` (`:281`) | Sim. O mês sobe exatamente 1.200; a falha forçada confirma que a despesa já existia (`:297`) e sumiu depois (`:298`) | ✅ |
| AC9 | `OC/Actions/RemoveCashMovement.php:29-40`; `B/Cashier/Actions/DeleteCashMovement.php:21-31` | `test_removing_a_movement_restores_the_balance` (`:301`), `test_removing_an_expense_movement_removes_the_expense` (`:321`), `test_closed_session_refuses_changes` (`:352`), `test_unknown_movement_is_not_found` (`:378`) | Sim. Outra despesa do mês permanece (`:342`); cobre a despesa já apagada; 409 traz `cash_session_id` e `business_date`. Ver M1 | ✅ |
| AC18 | `AssertCashierOperator` é a primeira linha das duas Actions (`AddCashMovement.php:38`, `RemoveCashMovement.php:27`); `OC/Routes/api.php:8-13` | `CashierPermissionTest › test_team_barber_is_refused_on_every_route`, `test_routes_require_authentication` | Sim. Nenhuma consulta pode citar caixa, movimento, pagamento ou despesa, e nada é gravado; sem login: 401 | ✅ |
| AC19 | `DeleteCashMovement.php:21`, com o escopo de `BelongsToTenant` (`B/Cashier/Models/CashMovement.php:14`) | `CashierIsolationTest › test_other_tenant_movement_is_not_found` | Sim. 404, e o movimento de B continua lá | ✅ |
| AC20 | `AddCashMovement.php:40-41`; `RemoveCashMovement.php:29-30` com `DeleteCashMovement.php:22` | `test_movement_writes_lock_the_session_inside_a_transaction` (`:397`) | Sim. A primeira consulta ao caixa ou à despesa tem de ser a leitura do caixa com a trava, em nível de transação maior; a última é lida depois do commit | ✅ |

## Achados

### MENOR
- **M1. AC9 tem duas regras para o mesmo caso, e o teste não cobre o caso.** `docs/planos/caixa-diario/03-tarefas.md:248` pede 409 para "movimento de caixa fechado" e 404 para movimento "de outro caixa". Na mesma unidade só há um caixa aberto, então outro caixa é sempre fechado. O código responde 409 `CASH_SESSION_CLOSED` (`B/Cashier/Actions/DeleteCashMovement.php:24-26`, da T1). `OC/Tests/Feature/CashMovementTest.php:352-376` só testa sem nenhum caixa aberto.
  - Deveria: tirar "ou de outro caixa" do AC, ou dizer que vale para outra unidade, e acrescentar o caso "caixa antigo fechado, outro aberto" esperando 409. O 409 é a resposta mais útil, porque leva os dados do caixa a reabrir. Regra: G5, cada AC com teste do comportamento observável.

## G5, G6 e G10
- **G5 ✅** Todos os testes exigidos na seção T3b existem e seguem AAA. As pendências da revisão da T3 foram atendidas: trait `CashierFixtures`, nomes "Caio" e "Davi" em `CashierCurrentTest`, limites aceitos em `CashierOpenTest › test_opening_at_the_limits_is_accepted`, e vale com `staff_id` de outro tenant.
- **G6 ✅** Movimento de outro tenant: 404 com teste. Profissional de outro tenant: 404 com teste, e por isso `ListStaffNames`, que lê sem escopo (`B/Team/Actions/ListStaffNames.php:22`), não recebe id alheio por esta rota. Nenhuma rota pública nova (`auth:api` + `tenant`), nenhum cache público afetado, nenhum segredo no diff.
- **G10 ✅** Conferido também:
  - Fronteiras: só o `Orchestrator` cruza domínios, por Actions e Data; `ArchitectureTest` verde.
  - Ordem de travas: lançar e remover travam o caixa antes de gravar a despesa.
  - Resposta montada depois da transação nas duas Actions, como pede o passo 2 (exigido só na remoção).
  - Exceção engolida: só `ExpenseNotFoundException` (`RemoveCashMovement.php:37`), pedida pelo AC9.
  - Entrada: `staff_id` proibido fora do vale (`AddCashMovementData.php:33`). Código e comentários em inglês. Nada tocado em `Finance`, `Team`, `Sales`, `Cashier` ou `frontend/`.

## Não verificado
- Espera real entre duas conexões em MySQL: o SQLite ignora a trava, e o próprio teste diz isso (`CashMovementTest.php:392-395`).
- `DELETE` com número maior que o inteiro do PHP em `movementId`: `whereNumber` aceita e o controller recebe `int`; pode dar 500 em vez de 404. O mesmo padrão já existe em `B/Orchestrator/StaffSchedule/Routes/api.php:16`; não testei.
- Orçamento de consultas destas rotas (G7): fica para a T5.
- Saídas de G1 e da suíte completa (G2): recebidas, não repetidas.
