# Revisão independente da T3 (API do caixa: abrir e caixa atual): G5, G6 e G10

**Veredito: APROVADA.** ACs: 8 ✅, 0 ❌. 0 CRÍTICO, 0 IMPORTANTE, 4 MENOR (não bloqueiam; o A1 deve ser resolvido na T4).

Revisado: mudanças não commitadas sobre `2d87f65` (1 linha em `backend/routes/api.php:40`, 14 arquivos novos). `OC` = `backend/src/Domain/Orchestrator/Cashier`.

Método: leitura. **Este revisor não rodou testes nem mutações**, porque o papel limita o Bash a leitura. G1 (pint exit 0) e G2 (999 testes, 0 falhas) são as saídas recebidas. "Falharia" abaixo é conclusão por leitura.

## ACs (G5)
| AC | Teste (`OC/Tests/Feature`) | Falharia sem o comportamento? | |
|---|---|---|---|
| AC1 | `CashierOpenTest › test_owner_opens_on_the_unit_today` | Sim. São 01:30 UTC do dia 26 e 22:30 do dia 25 na unidade; o app roda em UTC por padrão (`backend/config/app.php:71`). Com a data do servidor daria 26 (`:35-38,45`). Confere `opened_by` (`:46`) | ✅ |
| AC2 | `CashierOpenTest › test_second_open_is_refused` | Sim. 409, código, 1 caixa e valor do primeiro intacto (`:60-63`) | ✅ |
| AC3 | `CashierOpenTest › test_invalid_opening_is_rejected` | Sim, nos 3 casos exigidos, com o campo do erro e nada criado (`:78-79`). Ver A3 | ✅ |
| AC12 | `CashierCurrentTest › test_without_session_suggests_the_last_carry_over` | Sim. O de maior id tem data mais antiga: ordenar por data daria 3000, não 1200 (`:42-50`) | ✅ |
| AC13 | `CashierCurrentTest › test_open_session_shows_summary_and_movements`, `test_session_left_open_overnight_is_flagged` | Sim. Totais por tipo, previsto 11400 e ordem dos ids (`:78-91`); marca do dia anterior (`:112`). Ver A2 | ✅ |
| AC18 | `CashierPermissionTest › test_team_barber_is_refused_on_every_route`, `test_routes_require_authentication` | Sim. O log de consultas não pode citar `cash_sessions`, `cash_movements` nem `tab_payments` (`:36-38`); sem login: 401 (`:49`) | ✅ |
| AC19 | `CashierIsolationTest › test_current_never_shows_another_tenant` | Sim. B tem caixa aberto, movimento, fechado com 2000 e pagamento apontando para o id do caixa de A (`:52-59`); A recebe `null`, 0 e listas vazias (`:64-70`) | ✅ |
| AC26 (leitura) | `CashierCurrentTest › test_cash_payments_of_the_session_enter_the_expected_balance` | Sim. Pix, outro caixa e sem caixa ficam fora: 4000 e 14000 (`:121-135`) | ✅ |

## Conferência dirigida
- **Papel antes de ler: ✅.** `AssertCashierOperator` é a primeira linha das três Actions (`OpenCashier.php:27`, `ShowCurrentCashier.php:27`, `PresentCashierSession.php:33`). Corpo inválido do barbeiro dá 422 antes do 403, como a tarefa já prevê (`03-tarefas.md:234`), sem ler o caixa.
- **Isolamento (G6): ✅.** Os três modelos lidos têm escopo de tenant. `ListStaffNames` não tem (`ListStaffNames.php:22`), mas só recebe `staff_id` de movimentos já lidos do tenant atual (`PresentCashierSession.php:49`). A T3b precisa recusar `staff_id` de outro tenant na gravação (AC7), senão o nome vazaria por aqui.
- **Fuso: ✅.** `business_date`, `today` e `is_from_previous_day` saem do `TenantClock`.
- **Corrida: ✅ por leitura.** Não há consulta prévia: a única `(tenant_id, open_guard)` decide e `OpenCashSession.php:32-33` converte em 409. O AC2 passa por esse mesmo caminho, dentro da transação. MySQL real: não verificado.
- **Último fechado: ✅.** `ShowLastCarryOver.php:15-18` filtra `closed` e ordena por `id`.
- **N+1: ✅.** Nomes em uma consulta, provado em `CashierCurrentTest.php:92-96`; nenhuma consulta em laço. `FindOpenCashSession` e `ShowCashSession` leem a mesma linha: 1 consulta fixa a mais, vinda do desenho. Orçamento na T5 (AC24).
- **Exposição: ✅.** Os campos são os da spec, seção 6. `opened_by`, `closed_by`, `reopened_by`, `created_by` e `one_off_expense_id` não saem.
- **Fronteiras: ✅.** O `Orchestrator` só chama Actions, Data e Support dos domínios; `User` é usado só para o papel, como em `ReopenTab.php:41`.
- **Rota pública, cache, migration, texto fora do i18n, segredo:** não há no diff.

## Achados
### A1 (MENOR): caixa sem movimentos carregados vira totais zerados, em silêncio
- **Onde:** `OC/Actions/PresentCashierSession.php:35`.
- **O que está:** `$session->movements?->toCollection() ?? collect()`. `movements` é `null` em todo `CashSessionData` que não venha de `ShowCashSession` (`CashSessionData.php:12`). Nesse caso a resposta sai com reposições, sangrias, despesas e vales em 0 e, se aberto, previsto errado.
- **Por que não bloqueia:** hoje o único chamador passa por `ShowCashSession` (`ShowCurrentCashier.php:33`).
- **Deveria:** distinguir "não carregado" de "sem movimentos" e falhar no primeiro caso. A T4 reutiliza esta Action, e `CloseCashSession` e a lista do histórico são os candidatos a cair nisso (`03-tarefas.md:289,293,295`).

### A2 (MENOR): o teste não prova que cada vale traz o nome certo
- **Onde:** `OC/Tests/Feature/CashierCurrentTest.php:87-88`.
- **O que está:** os dois profissionais se chamam "Barber" (`ScheduleFixtures.php:79`). Nomes trocados entre os vales passariam.
- **Deveria:** nomes diferentes e um `staff_name` nulo conferido em movimento sem profissional (AC13; `03-tarefas.md:232`).

### A3 (MENOR): os limites válidos da abertura não são testados
- **Onde:** `OC/Tests/Feature/CashierOpenTest.php:84-90`.
- **O que está:** só valores fora da faixa. Um teto menor que 10.000.000 por engano, ou a recusa do 0, passaria.
- **Deveria:** um caso aceito com 0, um com 10.000.000 e `note` de 120 (AC3). Os testes exigidos pela tarefa foram cumpridos.

### A4 (MENOR): fábrica de caixa repetida nos testes
- **Onde:** `OC/Tests/Feature/CashierCurrentTest.php:139-151` e `CashierIsolationTest.php:74-86`.
- **O que está:** o mesmo `cashSession()` em dois arquivos; a T3b e a T4 criam mais cinco arquivos de teste nesta pasta.
- **Deveria:** um trait em `OC/Tests/Concerns`, como `ScheduleFixtures`, já na T3b (`CLAUDE.md`, regra 2).

## Para a T4 (não são achados)
- O ramo de caixa fechado (`PresentCashierSession.php:39,66`) segue o passo 2 da tarefa e usa os valores gravados, mas nenhuma rota atual o alcança e nenhum teste o exercita. A prova é o AC15.
- `is_from_previous_day` (`PresentCashierSession.php:55`) será verdadeiro em todo caixa fechado de dia anterior. A spec só define o campo para `cashier/current`; decidir ao montar o histórico.

## Não verificado
- Execução dos testes e mutações por este revisor.
- Abertura simultânea em MySQL: a suíte roda em SQLite (`00-status.md:18`).
