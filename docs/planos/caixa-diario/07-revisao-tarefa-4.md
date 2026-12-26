# Revisão independente da T4 (API do caixa: fechar, reabrir, histórico e movimentos): G5, G6 e G10

**Veredito: APROVADA.** ACs: 10 ✅, 0 ❌. 0 CRITICAL, 0 IMPORTANTE, 2 MENOR (não bloqueiam).

Revisado: mudanças não commitadas sobre `23304e1` (7 arquivos alterados, 23 novos). `OC` = `backend/src/Domain/Orchestrator/Cashier`, `B` = `backend/src/Domain`.

**Método.** Só leitura do código, dos testes e do paginador do Laravel em `backend/vendor`. Não rodei testes nem fiz mutações: "falharia" abaixo é conclusão por leitura. G1 (pint) e G2 (1085 testes, 5661 asserções, com `ArchitectureTest` e `QueryBudgetTest`) são as saídas recebidas.

## ACs (G5)
Testes em `OC/Tests/Feature`.

| AC | Código | Teste | Falharia se quebrasse? | |
|---|---|---|---|---|
| AC10 | `OC/Actions/CloseCashier.php:34-49`; `OC/Data/CloseCashierData.php:22-28` | `CashierCloseTest › test_close_records_count_difference_and_carry_over` (`:46`), `test_carry_over_above_the_count_is_rejected` (`:96`), `test_invalid_closing_is_rejected` (`:113`) | Sim. Um movimento de cada tipo, sobra, falta e "fica" ausente ou `null` = 0; confere resposta e linha gravada, com `closed_by` e `closed_at`. 9.001 sobre 9.000: 422 e o caixa segue aberto. Contado ausente: 422 | ✅ |
| AC11 | `CloseCashier.php:36` | `CashierCloseTest › test_closing_twice_keeps_the_first_values` (`:141`) | Sim. Nunca aberto e segunda vez: 409; a linha inteira é comparada, 5 minutos depois | ✅ |
| AC14 | `B/Cashier/Actions/ListCashSessions.php:25-45`; `OC/Actions/ListCashierHistory.php:35-45`; `OC/Data/CashierPeriodData.php:24-47` | `CashierHistoryTest › test_history_lists_sessions_of_the_period` (`:38`), `test_history_is_sliced_by_cursor` (`:82`), `test_invalid_period_is_rejected` (`:107`), `test_period_of_366_days_is_accepted` (`:132`) | Sim. Bordas do período; 51 caixas, 3 por dia, com o corte no meio de um dia; 367 dias recusados e 366 aceitos. O fuso de `today` não é provado: ver M2 | ✅ |
| AC15 | `OC/Actions/ShowCashSessionDetail.php:21-23`; `OC/Actions/PresentCashierSession.php:43-46,73` | `CashierHistoryTest › test_detail_of_a_closed_session_uses_the_recorded_values` (`:144`) | Sim. Um pagamento de 9.000 ligado depois do fechamento não muda nada da resposta | ✅ |
| AC16 | `OC/Actions/ReopenCashier.php:25-29`; `B/Cashier/Actions/ReopenCashSession.php:21-52` | `CashierReopenTest › test_owner_reopens_a_closed_session` (`:29`), `test_reopen_with_another_open_is_refused` (`:61`) | Sim. Colunas limpas conferidas no banco, `reopened_at` e `reopened_by` gravados; as duas recusas deixam as linhas iguais | ✅ |
| AC17 | `B/Cashier/Actions/ListCashMovements.php:28-44,51-62`; `OC/Actions/ListCashierMovements.php:31-61` | `CashMovementReportTest › test_report_filters_by_period_and_kind_with_totals` (`:31`), `test_report_is_sliced_and_totals_cover_the_whole_period` (`:73`), `test_period_above_one_year_is_rejected` (`:104`) | Sim. Bordas do período, filtro, 51 movimentos com datas empatadas, total 5.100 na primeira fatia e `null` na segunda | ✅ |
| AC18 | `AssertCashierOperator` é a primeira linha das 5 Actions (`CloseCashier.php:32`, `ReopenCashier.php:23`, `ShowCashSessionDetail.php:21`, `ListCashierHistory.php:33`, `ListCashierMovements.php:29`) | `CashierPermissionTest › test_team_barber_is_refused_on_every_route` (`:25`), `test_routes_require_authentication` (`:50`) | Sim. O provedor tem as 9 rotas `cashier/*` (`:63-71`); nenhuma consulta toca as tabelas do caixa | ✅ |
| AC19 | Escopo de `BelongsToTenant` em `CashSession.php:16` e `CashMovement.php:14` (`B/Cashier/Models`); nenhuma leitura nova o retira | `CashierIsolationTest › test_other_tenant_session_and_movement_are_not_found` (`:76`), `test_lists_never_show_another_tenant` (`:99`) | Sim. Detalhe, reabrir e remover com id de B: 404 e B intacto. Listas e total por tipo só com dados de A | ✅ |
| AC20 | `CloseCashier.php:34-36`; `ReopenCashier.php:25-26` com `ReopenCashSession.php:21` | `CashierCloseTest › test_close_and_reopen_lock_the_session_inside_a_transaction` (`:190`) | Sim. A primeira consulta ao caixa, aos movimentos ou aos pagamentos tem de levar a trava, e todas ficam em nível de transação maior | ✅ |
| AC26 (fechamento) | `CloseCashier.php:44` | `CashierCloseTest › test_close_records_the_cash_sales` (`:161`) | Sim. Só o dinheiro deste caixa entra; Pix e dinheiro de outro caixa ficam fora; conferido na linha gravada | ✅ |

## Pendências das revisões anteriores
- **A1 da T3, resolvida.** Caixa sem movimentos e sem somas lança `InvalidArgumentException` (`PresentCashierSession.php:38-40`), com teste para aberto e fechado (`CashierHistoryTest.php:192`). O ramo do caixa fechado é provado pelo AC15.
- **M1 da T3b, resolvida.** `CashMovementTest › test_movement_of_an_older_closed_session_is_refused_while_another_is_open` (`:378`): 409 `CASH_SESSION_CLOSED` com os dados do caixa antigo.
- **`CloseCashierData`, atendida.** `counted_in_cents` não tem valor padrão (`CloseCashierData.php:23`), e o caso "ausente" tem teste (`CashierCloseTest.php:132`).

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
Nenhum.

### MENOR
- **M1. Cursor forjado dá 500, e cursor ilegível devolve a primeira fatia sem totais.** `OC/Data/CashierPeriodData.php:28` e `OC/Data/CashMovementQueryData.php:29` só validam texto de até 500 caracteres; o valor segue direto para `cursorPaginate` (`B/Cashier/Actions/ListCashSessions.php:29`, `ListCashMovements.php:34`).
  - JSON válido sem a chave esperada, como `cursor=e30` (`{}`): `Cursor::fromEncoded` lê `$parameters['_pointsToNextItems']` sem conferir (`backend/vendor/laravel/framework/src/Illuminate/Pagination/Cursor.php:128`). Com a chave, mas sem `id` ou a data, `parameter()` lança `UnexpectedValueException` (`:48-50`). Os dois casos viram erro 500.
  - Texto que não é JSON: o cursor vira `null` (`Cursor.php:124-126`) e volta a primeira fatia, mas com `totals: null`, porque `ListCashMovements.php:42` olha o texto recebido.
  - Não vaza dado: tenant e período continuam na consulta, e só a dona chega aqui. O padrão já existe em `B/Finance/Actions/ListHistory.php:28,32`, que a tarefa mandou reusar.
  - Deveria: responder 422 em `cursor` quando ele não tiver a data, o `id` e a direção, com teste. Regra: `.cursor/rules/02-backend.md:38` (validar toda entrada na fronteira). Melhor corrigir junto com `ListHistory`, em tarefa própria.
- **M2. Nenhum teste prova que o `today` do histórico é o da unidade.** `OC/Tests/Feature/CashierHistoryTest.php:35,64` usa 10:00 em São Paulo, que é o mesmo dia em UTC. Trocar o `TenantClock` de `OC/Actions/ListCashierHistory.php:40` pela data do servidor não reprovaria. O código está certo.
  - Deveria: um caso perto da virada do dia, como `CashierOpenTest › test_owner_opens_on_the_unit_today`. Regra: G5 e o texto do AC14 ("`today` da unidade").

## Pontos pedidos na revisão
- **Cursor montado à mão:** correto para cursor emitido pela API. A ordenação é data e `id` decrescentes, e o cursor leva os dois, então empates de data não repetem nem pulam. A data vai em `Y-m-d`, como está gravada (`ListCashSessions.php:41-45`, `ListCashMovements.php:64-68`).
- **Totais × filtro `kind` (AC17):** o total ignora o filtro e traz os 4 tipos (`ListCashMovements.php:42`). É a leitura literal de "o total por tipo do período inteiro"; está no comentário da classe (`:19-20`) e no teste (`CashMovementReportTest.php:67`). A T8 precisa saber disso ao mostrar o filtro.
- **`movements` nulo:** só nas listas (`PresentCashierSession.php:78`). Caixa atual, detalhe, fechar e reabrir passam por `ShowCashSession`, que sempre carrega os movimentos. `null` ("não lido") fica distinto de lista vazia. O front da T8 deve aceitar `null`.
- **N+1:** não há consulta por linha. Histórico: 1 lista, 1 soma agrupada e mais 1 se o caixa aberto estiver na fatia; `ListStaffNames` não consulta com lista vazia (`B/Team/Actions/ListStaffNames.php:18-20`). Movimentos: lista, totais só na primeira fatia e nomes em uma consulta.

## G5, G6 e G10
- **G5 ✅** Todos os testes exigidos na seção T4 existem e seguem AAA.
- **G6 ✅** Isolamento com teste em detalhe, reabrir e nas duas listas. `ListStaffNames` lê sem escopo, mas só recebe ids de movimentos do tenant atual (`ListCashierMovements.php:38-39`). Sem rota pública nova, sem segredo no diff.
- **G10 ✅** Conferido também:
  - Fronteiras: os arquivos novos de `B/Cashier` só importam `Cashier`. `CashierPeriodData.php:8` usa `Finance\Support\PeriodWithinOneYear`; o `Orchestrator` já usa `Support` de outros domínios (`B/Orchestrator/Tab/Actions/OpenTabForBooking.php:14`).
  - Trava antes das somas no fechamento, como pede o comentário de `B/Cashier/Actions/CloseCashSession.php:17-21`.
  - Logs: nenhum novo nesta tarefa; os de fechar e reabrir levam só ids, centavos e a data de fechamento.
  - Nada tocado em `Finance`, `Sales`, `Team`, `frontend/` ou nos arquivos de `Cashier` da T1.

## Não verificado
- Espera real entre duas conexões em MySQL: o SQLite ignora a trava (`CashierCloseTest.php:185-188`).
- O erro 500 do M1 foi lido no código do Laravel, não executado.
- Segunda fatia de `cashier/movements` com `kind` informado: sem teste; por leitura, o filtro vale em toda fatia (`ListCashMovements.php:31-34`).
- Orçamento de consultas (G7): fica para a T5; a contagem acima é por leitura.
- G4: `composer audit` saiu com erro por avisos em `nesbot/carbon` e `spomky-labs/pki-framework`. A tarefa não mudou `composer.lock`, então não bloqueia pela regra do gate; os avisos não foram analisados aqui.
