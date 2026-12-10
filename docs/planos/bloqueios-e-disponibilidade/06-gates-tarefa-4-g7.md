# G7 (performance) - tarefa 4 (0005 T4): POST team/staff/{id}/blocks/clear

Veredito geral: G7 aprovado.

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Queries do POST com 1 bloqueio | n.a. (endpoint novo) | 7 no total (2 em tenants, 2 em staff, 1 em staff_permissions, 1 count e 1 delete em staff_time_blocks) | ok |
| Queries do POST com 20 bloqueios | n.a. | 7 no total, mesmas 7 consultas | ok, sem N+1 |
| Consultas em staff_time_blocks | n.a. | 1 `count(*)` (só recorrentes) + 1 `delete` (únicos), com 1 e com 20 | ok |
| Teste do orçamento do lote | n.a. | `test_batch_uses_one_count_and_one_delete_query` ClearStaffTimeBlocksTest.php:167-185 passa | ok |
| ClearStaffTimeBlocksTest + QueryBudgetTest + ArchitectureTest (filtro) | verde | 23 testes, 80 asserções, OK | ok |
| Rota pública alterada | n.a. | nenhuma (o diff 8a6543a..HEAD toca Routes/api.php:15 do StaffSchedule, autenticado, e um teste em PublicBooking/Tests) | ok |
| k6 `public.js` p95 | 21 ms (docs/performance.md:103) | n.a., nenhuma rota pública mudou | n.a. |
| k6 horários livres p95 | 15 ms (docs/performance.md:104) | n.a., idem | n.a. |
| Lighthouse celular / LCP / CLS | >= 93 / CLS ~ 0 | n.a., nenhuma página pública mudou | n.a. |

## Evidência
- O `count` e o `delete` estão em ClearStaffTimeBlocks.php:31-32. As duas queries usam a mesma closure `$inside` (linhas 26-29), então o filtro e o escopo de tenant são os mesmos. Não há loop nem relação acessada, logo não há N+1 por construção.
- Medido com teste temporário em `/tmp/claude-0/-home-user-linkcut/c07f1df3-3b94-5b35-839f-08831c833988/scratchpad/ClearQueryCountTmpTest.php`, fora do repositório e com `DB::enableQueryLog`. Foram 7 queries com N=1 e 7 com N=20 (`removed` = N nos dois casos). As 5 consultas fora de staff_time_blocks são a resolução de tenant (2), a busca de staff em `Staff::first()` (ClearStaffTimeBlocks.php:21), a autorização (`authorizeBlocks`, ManageStaffSchedule.php:114) e as permissões.
- A busca de `staff` aparece duas vezes (uma na autorização e outra em ClearStaffTimeBlocks.php:21). É custo fixo e não cresce com N. Dá para tirar uma, mas não bloqueia o gate.
- O `count` conta só os recorrentes (`recurring_untouched`), não os removidos. Isso é correto para o contrato, e o `delete` devolve o número de linhas removidas.
- `QueryBudgetTest` (backend/tests/Feature/QueryBudgetTest.php) cobre rotas públicas, e o endpoint novo é autenticado e fora dele. O orçamento do lote está no teste de feature indicado acima. Não houve alteração em `QueryBudgetTest` nem em `ArchitectureTest`.
- Uma rota pública foi tocada só por teste: PublicBooking/Tests/Feature/ClearBlocksFreesAvailabilityTest.php (arquivo novo, sem mudança de código de produção público).

Comando para o dono, se quiser reconfirmar: `cd backend && APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR APP_KEY=base64:$(head -c32 /dev/urandom | base64) vendor/bin/phpunit --filter 'ClearStaffTimeBlocksTest|QueryBudgetTest|ArchitectureTest'`
