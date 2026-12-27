# Revisão independente da T5 (exportação, exclusão, orçamento de consultas e docs): G5, G6 e G10

**Veredito: APROVADA.** ACs: 3 ✅, 0 ❌. Itens da revisão da T4: 3 ✅. 0 CRITICAL, 0 IMPORTANTE, 2 MENOR (não bloqueiam).

Revisado: mudanças não commitadas sobre `b906674`. `B` = `backend/src/Domain`, `OC` = `B/Orchestrator/Cashier`, `BA` = `B/Orchestrator/BarbershopAccount`.

**Método.** Leitura do diff, do código e do paginador do Laravel. Rodei o filtro `BarbershopAccountTest|QueryBudgetTest|CashierHistoryTest|CashMovementReportTest|ArchitectureTest`: 78 testes, 415 asserções, nenhuma falha; 76 saem como "warning" de `file_get_contents`. Não fiz mutações: "falharia" é conclusão por leitura.

## ACs e itens da T4 (G5)

| Item | Código | Teste | Falharia sem o código? | |
|---|---|---|---|---|
| AC22 | `BA/Actions/ExportBarbershopData.php:89`; `B/Cashier/Actions/ListAllCashSessions.php:19-34` | `BarbershopAccountTest › test_export_includes_the_cashier_of_this_barbershop_only` (`:269`) | Sim. Dois tenants com linhas alternadas; lista exata de ids de caixa e movimento; texto e valores de B ausentes do arquivo inteiro (`:298-299`) | ✅ |
| AC23 | Cascata por tenant em `backend/database/migrations/2026_12_26_100000_create_cashier_tables.php:22,48` | `BarbershopAccountTest › test_deleting_the_barbershop_removes_its_cashier` (`:302`) | Sim, se a cascata sumir. Contagem sem escopo: A com 0, B com 1 caixa e 2 movimentos | ✅ |
| AC24 | `OC/Actions/PresentCashierSession.php:56`; `OC/Actions/ListCashierHistory.php:35-37` | `QueryBudgetTest › test_current_cashier_takes_the_same_queries_whatever_the_movements` (`:544`), `test_cashier_history_takes_the_same_queries_whatever_the_count` (`:560`) | Sim. Igualdade exata, 1 × 50 e 1 × 30; vales a dois profissionais; os dois cenários do histórico com um caixa aberto | ✅ |
| G7, movimentos | `OC/Actions/ListCashierMovements.php:31-39` | `QueryBudgetTest › test_cashier_movements_take_the_same_queries_whatever_the_count` (`:576`) | Sim. 1 × 50, igualdade exata | ✅ |
| M1 da T4 | `B/Cashier/Support/SliceCursor.php:19-35`; `OC/Data/CashierPeriodData.php:36`; `OC/Data/CashMovementQueryData.php:37` | `test_forged_cursor_is_rejected` em `CashierHistoryTest` (`:125`) e `CashMovementReportTest` (`:134`) | Sim. 11 casos em cada rota; 422 `VALIDATION_FAILED`, só com `cursor` em `errors`. Resta a borda do achado M1 | ✅ |
| M2 da T4 | `OC/Actions/ListCashierHistory.php:40` | `CashierHistoryTest › test_today_is_the_day_of_the_unit_near_midnight` (`:106`) | Sim. 23:30 em São Paulo; o teste confere que em UTC já é dia 27 | ✅ |
| `kind` na segunda fatia | `B/Cashier/Actions/ListCashMovements.php:31-34` | `CashMovementReportTest › test_second_slice_keeps_the_kind` (`:103`) | Sim. 51 reposições e 51 sangrias intercaladas; lista final exata | ✅ |

Todos os nomes exigidos existem. O diff dos quatro arquivos de teste só acrescenta linhas: nenhum assert alterado, nenhum teto afrouxado.

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
Nenhum.

### MENOR
- **M1. Um cursor bem formado, mas que a API não emitiria neste período, ainda passa.** `B/Cashier/Support/SliceCursor.php:29-32` confere formato, dia real, `id` inteiro e direção, mas não o período nem o sinal do `id`.
  - Data posterior a `to` (ex.: `2099-01-01`): a condição do cursor vale para todas as linhas do período, então volta a primeira fatia, com `totals: null` em `cashier/movements` (`B/Cashier/Actions/ListCashMovements.php:28,34,42`). O mesmo ocorre ao reusar um cursor legítimo em outro período.
  - `id` 0 ou negativo: passa e só produz um corte diferente, sem 500.
  - Não vaza dado: tenant e período continuam na consulta, e a rota é só da dona.
  - Deveria: recusar data fora de `from`/`to` e `id` menor que 1 (a regra pode ler o período como `B/Finance/Support/PeriodWithinOneYear.php:16-29`). Regra: `.cursor/rules/02-backend.md`, seção 4, "Validação Antecipada".
- **M2. O provedor de cursores não cobre `id` enorme nem `cursor` como array.** `OC/Tests/Feature/CashierHistoryTest.php:139-157` e `CashMovementReportTest.php:148-166`. Por leitura, os dois dão 422: inteiro acima do limite vira `float` no `json_decode` e cai em `is_int` (`SliceCursor.php:31`); array cai em `StringType` (`CashierPeriodData.php:29`).
  - Deveria: um caso para cada, para fixar o comportamento. Regra: G5.

## Pontos pedidos

**G6 ✅**
- `ListAllCashSessions` não retira escopo; `CashSession` e `CashMovement` usam `BelongsToTenant`, que filtra a consulta e também o `with('movements')` (`B/Tenant/Models/Concerns/BelongsToTenant.php:24`). São duas consultas.
- A Action não confere a dona, como as demais do `Cashier`. O único chamador confere antes de ler (`BA/Actions/ExportBarbershopData.php:63-66`).
- Fronteiras: os arquivos novos do `Cashier` só importam `Cashier`. `ArchitectureTest.php:22-37` cobre e passou.
- 422 do cursor: envelope padrão, com o código `invalid_cursor` em `errors.cursor` (`backend/bootstrap/app.php:85-100`). Mesma convenção de `period_too_long`, sem texto solto.
- Código em inglês; dados entre camadas em `CashSessionData` e `CashMovementData`.

**G10 ✅**
- Recusados sem 500: base64 inválido, JSON que não é objeto, chave ausente, coluna da outra lista, dia impossível, byte nulo, data em array, `id` em texto e direção para trás.
- Cursor legítimo passa: a API o monta com `toDateString()` e o `id` do model (`ListCashSessions.php:44`, `ListCashMovements.php:67`), e a direção padrão é para a frente. A regra decodifica como o Laravel (`SliceCursor.php:26`). A segunda fatia é provada nas duas rotas, com datas empatadas.
- Dado pessoal: a chave leva nota, descrição livre e ids internos (`opened_by`, `closed_by`, `reopened_by`, `created_by`, `staff_id`), sem nome, telefone ou e-mail próprios. Segue o padrão: `commission.closings` já leva `closed_by` (`B/Finance/Data/CommissionClosingData.php:16`). A descrição pode citar terceiros, mas é texto da própria dona, e o arquivo é só dela.
- Sem migração, rota pública ou segredo no diff.

**Não tocar ✅** `DeleteBarbershopAccount.php` e `DeleteTenant.php` fora do diff.

**Observação, sem ação pedida.** Um caixa aberto sai na exportação com os valores gravados, não com os calculados na tela: as vendas em dinheiro e o previsto só são gravados no fechamento (`PresentCashierSession.php:44-46,73`). É coerente com "as recorded" em `CashSessionData.php:12`.

## Não verificado
- Suíte inteira e pint: com outro agente.
- Comportamento em MySQL: os testes que rodei não foram conferidos fora do banco de teste.
- As bordas de M1 e M2 foram concluídas por leitura, não executadas.
- Tela do front para `invalid_cursor`: não há menção ao código em `frontend/src`; o front do caixa é das tarefas seguintes.
