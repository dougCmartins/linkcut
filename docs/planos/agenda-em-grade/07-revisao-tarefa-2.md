# Revisão independente — 0007 T2 (Backend `Team`: jornada do dia e bloqueios em lote)
Data: 2026-12-21. Revisor: subagente de revisão (não implementou). Base: `03-tarefas.md` seção "## T2." e R1, R4; `02-spec.md:113-117`; `CLAUDE.md`; `.claude/skills/linkcut-projetar-modulo/references/base-linkcut.md:12-14`.
Escopo lido: alterações não commitadas na branch `claude/rotina-linkcut-qzpkr1` (`git status --short`: só os 7 arquivos da tarefa em `backend/src/Domain/Team/`):
- `Actions/ListStaffBlockRangesForDate.php` (M)
- `Actions/ListStaffDaySchedules.php`, `Support/StaffBlockDayRange.php`, `Data/StaffDayScheduleData.php`, `Data/StaffDayBlockData.php` (novos)
- `Tests/Feature/ListStaffDaySchedulesTest.php`, `Tests/Unit/StaffBlockDayRangeTest.php` (novos)

Não recebi as saídas dos gates (G1/G2/G7 estão com outro agente), e as regras desta revisão não me deixam rodar testes. Os ✅ abaixo vêm da leitura do teste que prova o AC e só valem se o G2 passar verde.

## ACs
| AC | Status | Prova |
|---|---|---|
| AC8 (base) | ✅ | `ListStaffDaySchedulesTest › test_weekly_block_is_expanded_for_the_requested_day` (bloqueio semanal com `id`, `15:00`/`16:00`, `recurring = true`), `› test_one_off_block_of_another_day_is_ignored` (outro dia e o que termina exatamente em `00:00` do dia) |
| AC9 (base) | ✅ | `ListStaffDaySchedulesTest › test_break_is_returned` |
| AC7 (base) | ✅ | `ListStaffDaySchedulesTest › test_never_returns_another_tenant_data`: jornada, exceção, bloqueio único e semanal da outra unidade, pedindo o `staff_id` dela, vêm com `hours = null` e `blocks` vazio. Sem o escopo global de tenant, `hours` viria preenchido e o teste falharia |
| AC-T2a | ✅ | `ListStaffDaySchedulesTest › test_hour_override_wins_over_the_weekly_row`: o provider cobre o primeiro e o último dia do período, um dia aberto que a semana fecha (domingo), um fechado que a semana abre, fora do período e sem linha semanal (`null`) |
| AC-T2b | ✅ | `ListStaffDaySchedulesTest › test_block_edges` (antes do início semanal, última ocorrência, depois dela, virada da meia-noite `22:00-23:59` / `00:00-02:00` com `multi_day = true`, dia do meio de vários dias `00:00-23:59`, dentro do dia `multi_day = false`), mais `StaffBlockDayRangeTest › test_the_range_of_the_block_on_the_day` (11 casos) |
| AC-T2c | ✅ | `ListStaffDaySchedulesTest › test_matches_the_single_staff_rules`: exceção, bloqueio semanal, único e único vindo do dia anterior; compara com `HoursForDate::resolve(ListStaffBusinessHours, ListStaffHourOverridesInRange)` e com `ListStaffBlockRangesForDate` |
| AC-T2d | ✅ | `ListStaffDaySchedulesTest › test_takes_three_queries_whatever_the_staff_count` (provider 1/5 profissionais x 0/5 exceções, `assertCount(3, $queries)`) |
| AC-T2e | ❌ | Faltam as duas saídas de `php artisan test --filter=PublicBooking` (antes e depois) que o AC pede para anotar. Pela leitura do diff, a extração é literal: o corpo de `StaffBlockDayRange::of` é o laço de `main:ListStaffBlockRangesForDate.php:32-58`, com as mesmas comparações, os mesmos `startOfDay`/`endOfDay` e o mesmo formato `H:i`, e a consulta de `ListStaffBlockRangesForDate` não mudou. Nada aponta para uma regressão, mas falta a prova |

## Pontos de atenção pedidos
- **Refatoração de `ListStaffBlockRangesForDate`:** a assinatura, a consulta (1 por chamada, `where staff_id`), a ordem e o resultado continuam iguais. Os ramos semanal e único foram copiados sem mudar nada (`StaffBlockDayRange.php:20-51`). `StaffSlotCheck` e `Orchestrator/PublicBooking/**` não foram tocados. O orçamento de consultas do público não muda (mesma consulta).
- **Paridade com `HoursForDate`:** a jornada sai de `HoursForDate::resolve` (`ListStaffDaySchedules.php:99`). As exceções usam o mesmo filtro e a mesma ordem de `ListStaffHourOverridesInRange.php:16-20`, com `from = to = date` (`ListStaffDaySchedules.php:135-139`).
- **Filtro SQL dos bloqueios únicos** (`ListStaffDaySchedules.php:169-173`): `starts_at < início do dia seguinte AND ends_at >= início do dia` cobre tudo o que o filtro em PHP aceita (`ends_at > dayStart AND starts_at <= 23:59:59.999999`). Com isso não perde bloqueio que atravessa a meia-noite nem bloqueio de vários dias, que é o caso `starts_at` antes do dia e `ends_at` depois. O PHP descarta o caso de borda `ends_at = 00:00` (o teste cobre). Os semanais vêm todos e o PHP decide. As strings de data seguem o fuso do app, igual ao valor gravado pelo cast `immutable_datetime`.
- **Isolamento:** os três modelos usam `BelongsToTenant` (escopo global). O teste do AC7 pede o id da outra unidade.
- **N+1:** são 3 consultas fixas com `whereIn`. O resto é `groupBy`/`map` em memória.
- **Fronteiras:** `Team` só importa `Team`, `Spatie` e `Illuminate`. O teste importa `Domain\Schedule\Tests\Concerns\ScheduleFixtures`, que é permitido: o `ArchitectureTest` ignora `/Tests/` (`tests/Feature/ArchitectureTest.php:68`) e outros testes do `Team` já fazem o mesmo (`UpdateStaffProfileTest`, `RemoveStaffTest`).
- **Padrão:** o código está em inglês, usa `Data` do Spatie com `DataCollectionOf`, os testes seguem AAA, não há texto de tela nem migração, e nenhuma rota foi criada (não se aplicam throttle, cache nem envelope).
- **R4 (horas nulas quando fechado):** não vale aqui. A exceção fechada sai com `00:00`, igual a `HoursForDate`, e é o que o teste do AC-T2a espera. Anular as horas é do AC-T3b (`03-tarefas.md:158`).

## Achados
| # | Severidade | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| 1 | MENOR | `backend/src/Domain/Team/Actions/ListStaffDaySchedules.php:117-124` e `:142-153` | O mapeamento modelo → `StaffBusinessHourData` e modelo → `StaffHourOverrideData` foi copiado de `ListStaffBusinessHours.php:18-25` e `ListStaffHourOverridesInRange.php:21-32`. Se uma das cópias mudar e a outra não, a paridade quebra sem aviso. Hoje só `test_matches_the_single_staff_rules` segura isso. | Um construtor nomeado (`StaffBusinessHourData::fromModel`, `StaffHourOverrideData::fromModel`) usado pelos dois lados, numa tarefa que possa tocar esses arquivos. A T2 proíbe editar as duas Actions, então fica registrado para depois e não bloqueia (KISS/SoC, `CLAUDE.md` regras 2 e 3; `.cursor/rules/01-philosophy.md`). |
| 2 | MENOR | `backend/src/Domain/Team/Actions/ListStaffDaySchedules.php:88` | `createFromFormat('!Y-m-d', ...)` aceita data que estoura o mês (`2026-02-30` vira `2026-03-02`). O dia dos bloqueios e o dia da semana em `HoursForDate` ficam em 02/03, mas o filtro das exceções usa a string crua `2026-02-30`. É o mesmo comportamento da leitura de um profissional só, então a paridade se mantém. | Validar data real (`date_format:Y-m-d` + `date`) no `AgendaGridQueryData` da T3, antes de chamar a Action. Fica como nota para a T3 (`base-linkcut.md:12`: entrada como Data validada). |

Nenhum achado CRITICAL ou IMPORTANTE.

## Veredito
**CORRIGIR**, só pela falta de evidência do AC-T2e. Não precisa mudar código. Basta anexar as saídas de `php artisan test --filter=PublicBooking` antes e depois da extração (base: 54 testes), o G2 completo verde (`ArchitectureTest` e `QueryBudgetTest` sem edição) e o G7 (k6 ou "com ressalva" com o comando registrado). Com essas saídas verdes, a T2 passa a **APROVADA**. Os achados 1 e 2 são MENOR e não bloqueiam.

## Ciclo 1
Data: 2026-12-21. Escopo: só a pendência do ciclo 0 (evidência do AC-T2e) e a confirmação de que nenhum teste existente mudou.

Evidência recebida (`06-gates-tarefa-2.md`, seção "G1-G2 e evidência do AC-T2e" e tabela G7):
- G1 `vendor/bin/pint --test`: passou.
- G2 `phpunit` completo: OK, 837 testes, 4208 asserções, com `ArchitectureTest` e `QueryBudgetTest` sem edição.
- `PublicBooking` antes da extração, no HEAD limpo: OK, 54 testes, 252 asserções. Bate com a base de 54 testes da 0011 T13.
- `PublicBooking` depois: OK, 54 testes, 252 asserções. O G7 repetiu a rodada com `--filter 'QueryBudget|PublicBooking|ListStaffDaySchedules'`: OK, 86 testes, 361 asserções.
- G7: k6 e Lighthouse ficaram pendentes por falta de stack, com os comandos para o dono registrados (`06-gates-tarefa-2.md:18-20`). É o "com ressalva" que o ciclo 0 aceitou. A tarefa não toca o front, e a rota pública mantém a mesma consulta única.

O que eu mesmo conferi (não rodei o phpunit, porque as regras desta revisão limitam o Bash a `git diff`/`log`/`show`/`ls`/`grep`):
- `git diff --name-status HEAD`: o único arquivo rastreado modificado é `backend/src/Domain/Team/Actions/ListStaffBlockRangesForDate.php`. `git diff --stat HEAD -- backend/tests backend/src/Orchestrator 'backend/src/**/Tests/**'` sai vazio. Nenhum teste existente foi editado, e `StaffSlotCheck`/`Orchestrator/PublicBooking/**` não foram tocados.
- `git diff --name-status main...HEAD`: só documentos em `docs/planos/agenda-em-grade/`, sem código commitado na branch.
- Os dois testes novos existem e não são rastreados (`ListStaffDaySchedulesTest.php`, `StaffBlockDayRangeTest.php`).
- O diff de `ListStaffBlockRangesForDate.php` não mudou desde o ciclo 0. A consulta `where('staff_id')` é a mesma e o laço só delega a `StaffBlockDayRange::of`.

| AC | Status | Prova |
|---|---|---|
| AC-T2e | ✅ | A suíte existente `PublicBooking` (54 testes, sem edição, como mostra o `git diff` vazio em testes) deu OK com 54/252 antes e depois da extração (`06-gates-tarefa-2.md:24-25`). O G2 completo deu 837 OK. |

Os outros ACs (AC8, AC9, AC7, AC-T2a a AC-T2d) continuam ✅, agora com o G2 verde que o ciclo 0 pedia como condição. Total: **8 ✅ / 0 ❌**.

Achados novos: nenhum. Os achados 1 e 2 do ciclo 0 continuam MENOR e não bloqueiam.

### Veredito do ciclo 1
**APROVADA.**
