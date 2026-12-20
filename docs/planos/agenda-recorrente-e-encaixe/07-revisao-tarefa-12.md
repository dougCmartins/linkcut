# Revisão da T12: exceção de jornada (backend)

Data: 20/12/2026. Escopo: alterações não commitadas no working tree (`git status --short` / `git diff`), 15 arquivos (5 editados, 10 novos).
Gates recebidos: G1 pint ✅; G2 phpunit completo com 792 testes e 0 falhas (inclui `ArchitectureTest` e `QueryBudgetTest`); G3, G4 e G8 n.a.

## ACs

Prefixo dos testes: `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffHourOverridesTest.php`.

| AC | Status | Prova |
|---|---|---|
| AC63: dona cria (201) e lista ordenada por `starts_on`; barbeiro 403 `OWNER_REQUIRED`; outra unidade 404 | ✅ | `StaffHourOverridesTest › test_owner_manages_and_barber_is_refused`: cria a mais tardia antes e confere a ordem `0.starts_on`/`1.starts_on`. O barbeiro **com `manage_own_blocks` ligada** (`grantOwnBlocks`) recebe 403 `OWNER_REQUIRED` em GET, POST e DELETE, e a contagem continua 2. O POST no staff de outra unidade dá 404 `STAFF_NOT_FOUND` e a outra unidade fica com 0 exceções. |
| AC64: período invertido, maior que 366 dias, `opens_at >= closes_at`, intervalo fora do horário, formato errado: 422; fechado sem horários passa | ✅ | `StaffHourOverridesTest › test_validates_the_period_and_hours` (provider com 12 casos, inclusive o limite `2027-10-22` com diferença de 367 dias) e `› test_closed_period_and_a_full_year_need_no_hours` (fechado e sem horários, diferença de 366 dias: 201). Usa a mesma regra de `ClearStaffTimeBlocksData.php:45` (`end > start + 366`), como a spec pede ("como na 0005"). |
| AC65: sobreposição 422 `HOUR_OVERRIDE_OVERLAP`; adjacentes passam | ✅ | `StaffHourOverridesTest › test_overlapping_periods_are_refused`: cobre cruzamento no início, no fim e período contido. Os adjacentes antes e depois passam, e o mesmo período em outro profissional também passa. A checagem roda em `DB::transaction` com `lockForUpdate` na linha do staff (`CreateStaffHourOverride.php:28-52`), sem restrição de exclusividade no banco, como a spec pede. |
| AC69: `conflicting_bookings` = bloqueantes fora do novo horário; fechado = todos | ✅ | `StaffHourOverridesTest › test_counts_bookings_left_outside_the_new_hours`: 4 contados (antes da abertura, depois do fechamento, no intervalo, cruzando o fechamento). Ficam de fora: dentro do horário, cancelado, outro profissional e fora do período. Fechado: 1. Não vaza `client_name`. |
| AC70: DELETE 204; staff errado ou de outra unidade 404 e a exceção permanece | ✅ | `StaffHourOverridesTest › test_delete_restores_the_weekly_hours`: staff errado 404, staff de outra unidade 404 `STAFF_NOT_FOUND`, override de outra unidade por staff próprio 404. Depois das falhas a contagem é 1 e a exceção estrangeira continua lá. Depois disso vem o 204, com a lista vazia. A volta à jornada semanal na disponibilidade fica com a T13, como a tarefa prevê. |
| AC73: exceções de outra unidade não influenciam | ✅ | `StaffHourOverridesTest › test_overrides_of_another_tenant_are_ignored`: a lista própria vem vazia, criar o mesmo período não colide com a exceção estrangeira e o GET no staff estrangeiro dá 404. |
| AC15 (parte): três rotas novas sem login, 401 | ✅ | `StaffHourOverridesTest › test_requires_authentication` (provider GET/POST/DELETE; nada é gravado). |

Total: 7 ✅ / 0 ❌.

## Checagens do diff

- **Fronteiras (seção 1 do `arquiteto-software`):** modelo, Actions, DTOs e exceção ficam em `Team`. A orquestração com `Schedule` (`ListBusySlots::forStaff`) fica em `Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:196-221`, no molde de `countConflicts`. `Team` não importa nada de `Schedule`. `ArchitectureTest` passou no G2.
- **Tenant:** `StaffHourOverride` usa `BelongsToTenant` (`Models/StaffHourOverride.php:13`), a migration tem `tenant_id` com FK e índice `(tenant_id, staff_id, starts_on)`. O `findStaff` vem antes de cada operação, e o DELETE filtra por `staff_id` e id. Os testes cobrem as duas unidades.
- **Só dona:** cada método chama `ensureOwner()` antes de `findStaff` (`ManageStaffSchedule.php:129-151`), na ordem de `hours()`. `authorizeBlocks` e os métodos de bloqueio não foram tocados. O caso do barbeiro com `manage_own_blocks` está testado.
- **Envelope / erros:** `HourOverrideOverlapException` tem `getErrorCode`/`getHttpStatus` e é tratada por `bootstrap/app.php:104-109`. O 404 do DELETE usa `NotFoundHttpException`, como `DeleteStaffTimeBlock.php:25`. A mensagem está em inglês e o texto de UI fica com a T14 (chave da T6).
- **i18n:** não há texto de UI no backend. As chaves de validação (`after`, `required_with`, `within_hours`, `period_too_long`) seguem o padrão de `UpdateStaffBusinessHours.php:50-74`.
- **N+1 / G7:** a listagem é uma consulta só (`ListStaffHourOverrides.php:18-34`). `QueryBudgetTest › test_hour_overrides_list_takes_the_same_queries_for_one_or_five_overrides` mostra a mesma contagem com 1 e com 5 exceções. `conflicting_bookings` faz uma consulta.
- **Throttle:** as rotas são autenticadas (`auth:api`, `tenant`) e nenhuma é pública. Ficam no mesmo grupo das de bloqueio, de modo que não há exigência nova.
- **Cache:** nenhuma leitura cacheada de `staff_hour_overrides`. O residual do `PublicSettingsCache` é da T13 (AC71).
- **Migração:** só cria tabela, com `down` simétrico. Não há perda de dado.
- **Segredos:** nenhum.
- **"Não tocar":** `ShowAvailability.php`, `RequestBooking.php`, `StaffSlotCheck`, `StaffBusinessHour`, `authorizeBlocks` e o frontend ficaram intactos.
- **`RemoveStaffTest.php:103-104` (fora da lista):** é aceitável. O teste garante que não existe rota para *remover um profissional*, e o filtro já excluía a sub-rota `blocks/{blockId}`. A nova `hour-overrides/{overrideId}` é outro sub-recurso do mesmo tipo, e a mudança é a mínima para manter a intenção do teste.

## Achados

| # | Severidade | Local | O que está | O que deveria |
|---|---|---|---|---|
| 1 | MENOR | `backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:129` | O método de leitura se chama `hourOverrides`. | A tarefa (`03-tarefas.md:372`) pede `listHourOverrides`. O nome escolhido segue o padrão do arquivo (`hours()`, `blocks()`), então basta registrar o nome em `03-tarefas.md` / `04-progresso`, sem mexer no código. |
| 2 | MENOR | `docs/planos/agenda-recorrente-e-encaixe/03-tarefas.md:359` | O item "Revisão da T9" (acrescentar ao `CreateAppointmentSeriesTest` o caso de uma ocorrência só caindo em dia fechado por exceção) está na seção da T12, mas não foi feito. `backend/src/Domain/Orchestrator/AppointmentSeries/Tests/Feature/CreateAppointmentSeriesTest.php` não aparece no diff. | O caso só pode passar quando a série ler a exceção (`HoursForDate`, T13). Mover o item para a T13, ou registrar como pendente da T13 no progresso, para não se perder. |

Nenhum achado CRITICAL ou IMPORTANTE.

## Veredito

**APROVADA**. Os dois achados são MENOR e ambos são de registro no plano. Nenhum exige mudança de código na T12.
