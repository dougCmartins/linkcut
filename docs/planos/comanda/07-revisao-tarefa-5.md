# Revisão independente: 0012 T5 (LGPD, concorrência, desempenho) e B-0029

Data: 25/12. Gates G5, G6 e G10, sem participação na implementação. Base: `03-tarefas.md` (T5), `02-spec.md`, ADR 0004, `.cursor/rules/`.

## Veredito: **APROVADA**

CRITICAL 0, IMPORTANTE 0, MENOR 6. Revisão só por leitura: não executei testes nem recebi saídas de G1, G2 e G7 (rodam à parte). Os ✅ dizem que o teste prova o AC se passar.

`B/` = `backend/src/Domain/`.

## ACs

| AC | Teste | O que prova | |
|---|---|---|---|
| AC6 | `CloseTabConcurrencyTest` › `test_ten_closings_write_one_row_each` (:38), `test_close_reads_the_tab_with_a_lock` (:63) | 10 fechamentos, 1 receita e 1 comissão; a primeira consulta é a leitura da comanda com trava e filtro de tenant. Não prova espera entre duas conexões (SQLite; o teste declara o limite). | ✅ |
| AC14 | `ClientAccountTest` › `test_account_deletion_anonymizes_tabs_and_revenue_names` (:151) | Duas barbearias, nome some de `tabs` e `revenue_entries`, outro cliente intacto, valores iguais. | ✅ |
| AC16 | `QueryBudgetTest` › `test_closing_a_twenty_item_tab_stays_within_budget` (:491), `test_history_query_count_is_unchanged` (:512) | Até 15 consultas com 1 serviço e 19 produtos, cenário fixado na tarefa; histórico igual com 1 linha antiga e 20 de comanda. Ver M1. | ✅ |
| ACN3 | `BarbershopAccountTest` › `test_deleting_the_barbershop_removes_its_tabs` (:232) | 0 linhas nas três tabelas; a outra barbearia mantém as suas. | ✅ |
| B-0029 | `AnonymizeDeletedClientTabsMigrationTest` › `test_only_the_tab_of_an_anonymized_appointment_loses_the_name` (:27), `test_running_twice_or_rolling_back_changes_nothing_more` (:48) | Só a comanda do agendamento anonimizado muda, e só o nome; repetir não muda nada. | ✅ |

**Total: 5 ✅ / 0 ❌.**

## Pontos pedidos

- **`SealTab`, dado velho:** em produção só `CloseTab` chama (`B/Orchestrator/Tab/Actions/CloseTab.php:44`), com a comanda lida com trava na mesma transação (:38) e já fechada tratada antes (:39). Os demais usos são de `TabLifecycleTest`, por id.
- **`SealTab`, tenant e retorno:** o UPDATE passa pelo `TenantScope` (`B/Sales/Actions/SealTab.php:75`) e lança `TabNotFoundException` se não alcançar linha (:81). `TabEmptyException` e os campos devolvidos são os mesmos. Pelo id, continua sem trava, como antes.
- **Migration, alcance:** exige nome de conta removida e também WhatsApp e e-mail vazios, sem conta e sem distância (`2026_12_25_100000_anonymize_tabs_of_deleted_clients.php:30-34`). Os três formulários exigem WhatsApp válido de 10 ou 11 dígitos (`BookingRequestInputData.php:29`, `CreateAppointmentData.php:36`, `CreateSeriesData.php:42`; regra em `WhatsappNumberRule.php:18`). O único código que grava vazio é `AnonymizeClientBookings.php:29`. Não achei caminho que alcance cliente ativo.
- **Migration, bancos:** SQL comum a MySQL e SQLite, idempotente (:25). É um UPDATE único que varre `tabs`; a tabela só é preenchida desde a T4 (24/12), então o custo é baixo agora. Não executado em MySQL.
- **AC14, outras colunas:** em `Sales`, só `tabs.client_name` guarda dado pessoal do cliente (`2026_12_07_100000_create_sales_tables.php:13-64`). `tab_items.name` é serviço ou produto; o pagamento guarda método, bandeira, tipo e valor.
- **Concluir e excluir conta ao mesmo tempo:** "Concluir" trava o agendamento primeiro (`CompleteAppointment.php:38`) e a exclusão também começa por ele. Pela leitura, o nome não reaparece.
- **Fronteiras:** `Sales` não importa outro domínio; o cruzamento fica no `Orchestrator`.
- **Testes existentes:** nenhum assert removido ou alterado no `git diff`.

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `backend/tests/Feature/QueryBudgetTest.php:491-509`; `B/Finance/Actions/CalculateCommission.php:58` | O percentual é buscado por linha de serviço, até 2 consultas cada (`ResolveCommissionPercent.php:17-34`). Minha contagem por leitura dá cerca de 15 com 1 serviço; com 2 ou mais, sem exceção do profissional, passaria do teto. O teste não cobre isso. | `.cursor/rules/03-performance.md` (N+1). Levar ao dono que o teto vale para 1 serviço, ou buscar os percentuais em lote antes da T13, que soma até 2 consultas. |
| M2 | MENOR | `backend/tests/Feature/QueryBudgetTest.php:491-536` | Falta a medida do "Concluir" completo com 1 e 3 serviços, pedida na abertura da T5 (`03-tarefas.md:220`). Não recebi os números. | Registrar a medida em `00-status.md` ou no arquivo de gates da T5. |
| M3 | MENOR | `B/Sales/Actions/AnonymizeTabClients.php:21` | Filtra só por `booking_request_id`, e o índice começa por `tenant_id` (`create_sales_tables.php:30`). No MySQL tende a varrer `tabs` e travar linhas de outras barbearias até o fim da exclusão. É o padrão pedido pela tarefa e já usado em `AnonymizeRevenueClients.php:18`. | `.cursor/rules/03-performance.md`. Índice em `booking_request_id` nas duas tabelas, em tarefa própria, quando o volume crescer. |
| M4 | MENOR | `B/Sales/Actions/SealTab.php:75-83` | Não confere se a comanda está aberta. Repetir direto numa fechada, no mesmo segundo e pelo mesmo usuário, pode dar 0 linhas no MySQL (conta só as alteradas) e virar `TAB_NOT_FOUND`. Ninguém chama assim hoje. | Recusar comanda fechada com `TabClosedException`, se surgir outro chamador (T7). |
| M5 | MENOR | `backend/docker/entrypoint.sh:62`; a migration nova | A migration roda na subida do contêiner. Se o antigo ainda atender, uma exclusão nesse intervalo deixa o nome na comanda. | LGPD (`.cursor/rules/06-security.md`). Depois da publicação, repetir o critério como consulta de contagem e esperar 0. |
| M6 | MENOR | `docs/privacidade.md:56`, `:59` | Lista agendamentos e financeiro nas duas exclusões, sem citar as comandas. | Acrescentar as comandas nas duas linhas (documento de LGPD do projeto). |

Segue aberto da T4 (M1 de `07-revisao-tarefa-4.md`): `CloseTab` chamado direto trava a comanda antes do agendamento. A exclusão de conta agora percorre a ordem inversa, o que reforça a nota já registrada para a T7.
