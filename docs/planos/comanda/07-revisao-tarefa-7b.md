# Revisão independente: 0012 T7b (pagamentos, descarte e exportação)

Data: 29/12. Gates G5, G6 e G10, sem participação na implementação. Base: `03-tarefas.md` (T7b), `02-spec.md` (D11, D12), ADR 0001, ADR 0004, `.cursor/rules/`, mudança não commitada na árvore de trabalho.

## Veredito: **APROVADA**

CRITICAL 0, IMPORTANTE 0, MENOR 5. Nenhum bloqueia a T7b.

| Gate | Resultado | Motivo |
|---|---|---|
| G5 | ✅ | 7 de 7 ACs têm teste que prova o comportamento pela rota |
| G6 | ✅ | Isolamento por tenant nas 3 rotas, no `paymentId` e na exportação; permissões testadas. Falta só um caso com duas unidades da mesma marca (M5) |
| G10 | ✅ | Escopo e fronteiras respeitados; só achados MENOR |

**O que rodei:** `TabPaymentTest`, `DiscardTabTest`, `TabApiIsolationTest`, `TabPermissionTest`, `BarbershopAccountTest`, `CloseTabConcurrencyTest`, `ReopenThroughTabTest`, `UnitIsolationTest`, `ArchitectureTest` e `QueryBudgetTest`: `OK (109 tests, 894 assertions)`, em SQLite. **O que só recebi:** pint, suíte inteira (`OK (1208 tests, 6463 assertions)`), `composer audit` e G7. Nada foi conferido em MySQL. O que cada teste pegaria vem da leitura; não alterei código para provar.

`B/` = `backend/src/Domain/`. Os testes da comanda ficam em `B/Orchestrator/Tab/Tests/Feature/`.

## ACs

| AC | Teste | O que prova | |
|---|---|---|---|
| AC24 | `TabPaymentTest` › `test_card_requires_kind_and_brand` (:28), `test_other_methods_refuse_brand` (:63), `test_amount_must_be_positive` (:88) | 422 `VALIDATION_FAILED` com o campo certo em cada caso: cartão sem tipo ou bandeira, valor fora da lista, dinheiro e Pix com bandeira ou tipo, método ausente ou desconhecido, valor 0, negativo, decimal, texto, nulo e acima do teto. Nenhum pagamento gravado. As seis bandeiras são aceitas. | ✅ |
| AC25 | `TabPaymentTest` › `test_split_payment_and_close_without_payment` (:108) | Duas linhas somam 3000 e o restante é 500; fecha com pagamento parcial, sem pagamento e com pagamento maior que o total (D11). A receita é 3500 nas três. | ✅ |
| AC26 | `TabPaymentTest` › `test_closed_tab_refuses_changes` (:134) | Incluir e remover item e pagamento: 409 `TAB_CLOSED`, e a comanda volta idêntica (:157). | ✅ |
| ACN9 | `DiscardTabTest` › `test_owner_discards_an_open_tab` (:31), `test_closed_tab_cannot_be_discarded` (:62), `test_team_barber_cannot_discard` (:81), `test_discarded_booking_tab_is_created_again_on_complete` (:99) | Comanda, itens e pagamentos somem; a comanda fechada ao lado e as linhas de receita e comissão ficam iguais. Fechada: 409 e nada muda. Barbeiro: 403 `OWNER_REQUIRED`, até na própria. Depois do descarte, "Concluir" cria outra comanda e uma linha de cada. | ✅ |
| ACN10 | `DiscardTabTest` › `test_tab_of_a_cancelled_or_past_booking_cannot_close` (:125) | 409 `INVALID_STATUS_TRANSITION` nos dois casos; comanda, razão e agendamento sem mudança; as duas podem ser descartadas. | ✅ |
| ACN11 | `BarbershopAccountTest` › `test_export_includes_the_tabs_of_this_barbershop_only`, `test_export_reads_the_tabs_in_batch` | Só as comandas do tenant, com itens e pagamentos, com linhas dos dois tenants intercaladas; mesma contagem de consultas com 1 e 5 comandas. | ✅ |
| AC13 | `TabApiIsolationTest` › `test_other_tenant_tab_is_not_found_on_every_endpoint` (:34), `test_other_tenant_payment_is_not_removed_through_an_own_tab` (:101) | As 3 rotas novas devolvem 404 `TAB_NOT_FOUND`, com venda avulsa e comanda de agendamento; todas as linhas do outro tenant ficam iguais (:66). `paymentId` de outro tenant: 404 `TAB_PAYMENT_NOT_FOUND`, intacto. | ✅ |

**Total: 7 ✅ / 0 ❌.**

## Notas obrigatórias

| Nota | Conferência | |
|---|---|---|
| M1 da T7 | `ListTabs`, `CloseTab` e `ReopenTab` não importam mais o model `Tab`. Fora dos testes, ninguém fora de `Sales` importa `Domain\Sales\Models`. `Sales/Actions/ShowTab.php` foi removido e `Sales/Actions/ListTabs.php` voltou a ter uso. | ✅ |
| M4 da T7, ordem de travas | `CloseTabConcurrencyTest` › `test_payment_and_discard_routes_lock_the_appointment_before_the_tab` (:155): exatamente agendamento e depois comanda, na mesma transação, sem travar itens nem pagamentos | ✅ |
| Barbeiro só na própria comanda | `TabPermissionTest` › `test_team_barber_records_payments_only_on_own_booking_tabs` (:156): comanda do colega 404, venda avulsa 403, pagamento do colega pela própria comanda 404; nada gravado nem apagado (:192) | ✅ |
| Barbeiro sem `see_prices` | `TabPermissionTest` › `test_barber_without_see_prices_gets_no_money_values_from_the_payment_routes` (:196): valores nulos ao incluir e ao remover; o valor gravado está certo (:219) | ✅ |
| 401 sem login | `TabApiIsolationTest` › `test_every_route_needs_a_login` (:136), com as 3 rotas novas | ✅ |

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `B/Orchestrator/Tab/Actions/RecordTabPayment.php:34,39` | Mais uma entrada do B-0028. A rota trava o agendamento e depois insere uma linha com chave estrangeira para `tenants`; no MySQL, isso pede trava na unidade. A reatribuição trava a unidade e depois o agendamento (`B/Schedule/Actions/ReassignBookingRequest.php:32-33`). Ao mesmo tempo, uma das duas pode falhar. Por leitura, não reproduzido. | Citar esta rota no B-0028 e somar o caso "reatribuir com registrar pagamento" ao roteiro MySQL. A correção é do bug, não da T7b. |
| M2 | MENOR | `RecordTabPayment.php:33-36`, `RemoveTabPayment.php:31-34`, `DiscardTab.php:42-45` (mesma pasta) | O bloco "trava o agendamento, depois a comanda" está copiado nos três arquivos novos, além de `CloseTab.php:51` e `ReopenTab.php:60`, e lê o model `BookingRequest` no Orchestrator. A ordem de travas passa a depender de cinco cópias iguais. | O Orchestrator só chama Actions (`02-backend.md:12`; `laravel-backend.md:8`). Um passo único que trave os dois e devolva a comanda resolve os dois pontos. É padrão anterior à tarefa; bom momento: T10 do caixa, que edita os três arquivos. |
| M3 | MENOR | `B/Sales/Actions/DeleteTab.php:22`; `B/Sales/Actions/DeleteTabPayment.php:27` | Descartar comanda e remover pagamento apagam registro de dinheiro sem deixar rastro. | Log estruturado com os ids e o valor, no formato de `02-backend.md:35`, como já faz `B/Cashier/Actions/DeleteCashMovement.php:33`. `DeleteTabPayment` estava em "Não tocar": fazer no Orchestrator ou em tarefa seguinte. |
| M4 | MENOR | `TabPaymentTest.php:96` | O teste recusa 0 e 10.000.001, mas nenhum prova que 1 e 10.000.000 são aceitos. Um limite mais apertado por engano passaria. | Incluir os dois valores aceitos (`05-testing.md:10`, testes robustos nos caminhos críticos). |
| M5 | MENOR | `TabApiIsolationTest.php:37`; `B/Tenant/Tests/Feature/UnitIsolationTest.php:21` | O isolamento é provado entre barbearias diferentes. Não há caso de comanda, pagamento ou exportação entre duas unidades da mesma marca, e o `UnitIsolationTest` não cita `Sales`. | Um caso com a dona de duas unidades. Risco baixo: a unidade é o próprio tenant e o filtro é o mesmo (`BelongsToTenant`). |

Seguem abertos da T7, fora do escopo daqui: M3 (serviço extra na reatribuição) e M6 (teto de consultas da rota de fechar). O M7 (roteiro MySQL) está corrigido: `08-roteiro-mysql-travas.md` já usa `->tab->id`.

## Pontos pedidos

- **`FindTabBookingId.php` e `CloseTabConcurrencyTest.php` fora da lista:** cabem. O primeiro é a leitura que a nota M1 manda levar para `Sales`; o segundo é o teste da nota M4.
- **`Closure` em `Sales/Actions/ListTabs.php:29`:** respeita as fronteiras. `Sales` não importa outro domínio, recebe e devolve ids, e não sabe quem é o barbeiro. O projeto já faz isso em `ReassignBookingRequest.php:28`. Filtrar só depois da leitura carregaria itens e pagamentos da unidade inteira, o problema achado no G7. `TabPermissionTest.php:80` prova que o barbeiro não lê as linhas dos outros.
- **Teto de R$ 100.000,00 (`RecordTabPaymentData.php:28`):** coerente. É o mesmo do caixa (`AddCashMovementData.php:28`) e cabe na coluna. Não está na spec: registrar como decidido pela rotina.
- **Validação do AC24:** nasce em `RecordTabPaymentData`, antes de `StoreTabPayment`, como a tarefa pede. Os campos sem valor padrão são intencionais e o motivo está no comentário (:20).
- **Descarte e dinheiro:** `DeleteTab` recusa comanda fechada, e só a fechada tem linha no razão. Itens e pagamentos saem pela cascata do banco (`2026_12_07_100000_create_sales_tables.php`).
- **Caixa:** nenhuma rota preenche `cash_session_id` ainda, então remover ou descartar não altera caixa fechado. A proteção é a T10 do caixa (AC39), que depende desta tarefa.
- **Teto do ADR 0004:** `CloseTab::handle` manteve os passos; o caso de 20 itens do `QueryBudgetTest` passa, sem mudança no arquivo.
- **Padrões:** Action + Data, sucesso com a Data, 204 no descarte como em outras exclusões do projeto, erro pelo handler global, código em inglês.
- **"Não tocar":** nada em `Finance/`, `frontend/` ou nas rotas de agendamento. Em `Sales`, além de `DeleteTab` e `ListAllTabs`, só o que a nota M1 autoriza.
- **Rota pública, cache, i18n e migration:** a tarefa não tem.

## Perguntas para o dono

Nenhuma nova. As três da T7 (`07-revisao-tarefa-7.md`) continuam valendo se ainda não foram respondidas.
