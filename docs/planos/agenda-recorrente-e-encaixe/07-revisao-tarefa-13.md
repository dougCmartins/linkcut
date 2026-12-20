# Revisão da T13 (0011): `HoursForDate` na disponibilidade, no pedido público e no painel

Escopo revisado: diff não commitado sobre `dc8d07f` (`git status`/`git diff`). Arquivos:
`backend/src/Domain/Team/Support/HoursForDate.php` (novo), `Team/Actions/ListStaffHourOverridesInRange.php` (novo),
`Team/Tests/Unit/HoursForDateTest.php` (novo), `Orchestrator/PublicBooking/Actions/ShowAvailability.php`,
`Orchestrator/PublicBooking/Support/StaffSlotCheck.php`, `Orchestrator/PublicBooking/Tests/Feature/HourOverrideAvailabilityTest.php` (novo),
`CreateAppointment/Tests/Feature/PanelFreeTimesTest.php`, `CreateAppointmentByStaffTest.php`,
`AppointmentSeries/Tests/Feature/CreateAppointmentSeriesTest.php`, `backend/tests/Feature/QueryBudgetTest.php`.

Gates recebidos: pint ok; phpunit 809 testes, 0 falhas. Não recebidos: as saídas de `--filter=PublicBooking` antes e depois (AC-T13a) e o k6 do G7.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC66 | ✅ | `PublicBooking/Tests/Feature/HourOverrideAvailabilityTest.php:72` › `test_override_replaces_the_weekly_hours_only_inside_the_period`: período de 2 dias com intervalo próprio 13–14 (linhas 85-87; 12:30/13:00/13:30 somem, o que a jornada semanal sem intervalo ofereceria), dia fechado `[]` (88), domingo aberto pela exceção (89), terça e sábado fora do período seguem a semana (90-92). |
| AC67 | ✅ | `HourOverrideAvailabilityTest.php:95` › `test_public_request_follows_the_override`: aceito no domingo aberto, com e sem `staff_id` (110-111); 409 `SLOT_UNAVAILABLE` às 09:00 e 17:00 da quarta estreitada para 10–16, com e sem `staff_id` (112-113). |
| AC68 | ✅ | Lista: `CreateAppointment/Tests/Feature/PanelFreeTimesTest.php:96` › `test_panel_follows_the_override` (domingo aberto, quarta fechada `is_open=false`/`times=[]`, terça semanal). Criação: `CreateAppointmentByStaffTest.php:187` › `test_creation_follows_the_override` (201 dentro da exceção no domingo; 409 às 09:00 na quarta estreitada; contagem 1). As duas rotas passam por `StaffSlotCheck::forDay` (`ListPanelFreeTimes.php:50`, `CreateAppointmentByStaff.php:91`), por isso não precisaram de edição. |
| AC71 | ✅ | `HourOverrideAvailabilityTest.php:116` › `test_changes_show_up_immediately`: cria e exclui pela rota real da T12 e a página pública reflete nas duas pontas. Residual conferido: nenhum arquivo de `src/Domain/Settings` lê `staff_hour_overrides`/`StaffHourOverride`, e não há `Cache::`/`remember` em `PublicBooking` nem em `Team`; não há cache a invalidar. |
| AC72 | ✅ | `tests/Feature/QueryBudgetTest.php:301` › `test_availability_query_count_with_overrides`: equipe de 3, contagem igual com 0, 1 e 5 exceções e com 1 e 3 profissionais com exceção (338-342). Ver achado M1 sobre o "fora do loop". |
| AC70 (parte) | ✅ | `HourOverrideAvailabilityTest.php:142` › `test_delete_restores_the_weekly_availability`: fechado durante a exceção (161) e, após a exclusão, a janela inteira igual à de antes (163). |
| AC73 (leitura) | ✅ | `HourOverrideAvailabilityTest.php:166` › `test_other_tenant_override_is_ignored`: linha da unidade B apontando para o profissional da A não muda a disponibilidade da A (181); a da B na própria unidade vale (182), então o teste não é vazio. Isolamento vem do `BelongsToTenant` de `StaffHourOverride` usado em `ListStaffHourOverridesInRange.php:18`. |
| AC-T13a | ✅ | Nenhum teste existente de `PublicBooking` foi editado (o diff só acrescenta `HourOverrideAvailabilityTest.php`) e a suíte está verde (809/0). Sem exceção, `HoursForDate::resolve` devolve a própria linha semanal (`HoursForDate.php:42-46`; provado em `HoursForDateTest.php:85` › `test_the_weekly_hours_hold_outside_the_period` com `assertSame` da instância). A única diferença observável é +1 consulta (ver M2). Ver M3 sobre a anotação antes/depois. |
| AC47 (pendente da série) | ✅ | `AppointmentSeries/Tests/Feature/CreateAppointmentSeriesTest.php:177` (caso `day closed by an hours override` do data provider) › `test_conflicting_occurrences_are_skipped_and_reported`: 28/10 fechado por exceção é pulado com `SLOT_UNAVAILABLE` e as outras 2 ocorrências são criadas (222-225). |

Unitário de `HoursForDate` (pedido no arquivo da tarefa): `Team/Tests/Unit/HoursForDateTest.php` cobre o primeiro, o do meio e o último dia (54-56), antes e depois (79-80), fechado sem intervalo (98), abrir um domingo fechado (113), sem linha nem exceção dá `null` (129). Teste puro, AAA.

**Contagem: 9 ✅ / 0 ❌.**

## Revisão do diff

- Fronteiras: `Team\Support\HoursForDate` importa só `Team\Data` e Carbon; `ListStaffHourOverridesInRange` fica em `Team\Actions`; quem cruza domínios é só `Orchestrator` (`ShowAvailability`, `StaffSlotCheck`). Está de acordo com `tests/Feature/ArchitectureTest.php:13-15,29`.
- Tenant: as leituras passam pelo escopo global (`BelongsToTenant`) e há teste com dados de outra unidade (AC73).
- Rota pública: não há rota nova, e o throttle não mudou. Não há cache a invalidar (AC71).
- i18n e envelope: sem texto de UI novo; os erros reaproveitam `SLOT_UNAVAILABLE` no envelope atual.
- Migração e segredos: nenhuma migração nesta tarefa e nenhum segredo no código.
- Código e comentários estão em inglês, e todos os testes novos seguem o AAA.
- Formato de hora: as colunas da T12 são `string(5)` (`2026_12_20_100000_create_staff_hour_overrides_table.php:24-27`). Por isso o `opens_at` da exceção chega em `HH:MM` sem precisar do `substr` que `ListStaffBusinessHours` usa nas colunas `time`.
- Teto de 24 para 25 no pedido público (`QueryBudgetTest.php:111-112`): **justificado**. O payload não traz `staff_id` e a barbearia do teste tem um só profissional, então `RequestBooking` chama `StaffSlotCheck::forDay` uma vez, e isso soma exatamente uma leitura de `staff_hour_overrides` (`StaffSlotCheck.php:48-53`). O comentário aponta a origem. Com N candidatos o custo seria +N, no mesmo molde (por candidato) das leituras de jornada e de bloqueio que já existiam (ver M2).

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
Nenhum.

### MENOR
- **M1.** `backend/src/Domain/Orchestrator/PublicBooking/Actions/ShowAvailability.php:83`. Hoje a leitura de exceções fica **dentro** do loop de dias, memoizada com `??=`. A redação do AC72 e da R2 (`02-spec.md:156,235`) pede a leitura "por profissional, fora do loop de dias". O efeito é o mesmo (uma consulta por profissional; o `QueryBudgetTest` prova), e a forma preguiçosa ainda evita a leitura de quem é pulado em todos os dias por empréstimo. O que deveria acontecer: aceitar como está e registrar o desvio de forma no relatório da tarefa, ou carregar antes do `for` (`foreach ($staffIds ...)`) para seguir a letra do AC. Não bloqueia.
- **M2.** `backend/src/Domain/Orchestrator/PublicBooking/Support/StaffSlotCheck.php:48-53`. Agora cada `forDay` faz 1 consulta a mais, e quem chama em laço paga isso por iteração. A série chega a 12 ocorrências (`CreateAppointmentSeries.php:86`), o que dá até +12 consultas sob o lock da série. O objetivo da T13 diz "sem somar consultas" (`03-tarefas.md:383`), e `02-spec.md:215` pede "medir no teste da série", mas nenhum teste conta as consultas da série. A jornada e os bloqueios já eram lidos por data nesse mesmo caminho, então isso não é regressão de forma. O que deveria acontecer: registrar no relatório como dívida conhecida, junto da 0007 T2 (leituras em lote), ou criar um teto no `QueryBudgetTest` para a criação de série.
- **M3.** `backend/src/Domain/Orchestrator/PublicBooking/Tests/Feature/HourOverrideAvailabilityTest.php:1`. O AC-T13a pede para rodar `php artisan test --filter=PublicBooking` antes e depois e **anotar as duas saídas** (base da T4: 49 testes, 212 asserções). Essas saídas não chegaram na entrada da revisão. O comportamento está provado pelos testes não editados e verdes, mas falta o registro. O que deveria acontecer: anotar as duas saídas no relatório da tarefa (a de depois inclui os 5 testes novos desta classe).
- **M4.** G7 (`03-tarefas.md:399`). O k6 `loadtest/public.js` contra a base de `docs/performance.md` (p95 de 21 ms na página e 15 ms nos horários) não foi recebido. A disponibilidade pública ganhou +1 consulta por profissional. O que deveria acontecer: rodar o k6 ou, se a stack estiver fora, fechar "com ressalva" com o comando pendente, como a tarefa prevê.

## Veredito

**APROVADA**, com ressalvas: registrar M3 e M4 no fechamento; M1 e M2 são opcionais ou ficam como dívida registrada.
