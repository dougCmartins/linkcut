# Bloqueios e disponibilidade — spec
Status: aprovada   Data: 2026-12-05 (decisões D1 a D6 fechadas pelo dono em 2026-12-05)

Convenções: caminhos de backend relativos a `backend/src/Domain/` (abreviado `D/`) e de frontend a `frontend/src/` (abreviado `F/`). Afirmações sobre código trazem arquivo:linha, conferidos em 2026-12-05.

## 1. Problema e público
- Só a dona bloqueia a agenda de um barbeiro: todos os métodos de bloqueio de `D/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php` começam em `ensureOwner()` (linhas 80, 88, 96; definição 101-108, exige `UserRole::Owner`).
- Não há desbloqueio em lote: `D/Team/Actions/DeleteStaffTimeBlock.php:15-27` remove um bloqueio por id.
- Serviço não tem restrição de dia da semana: `D/Settings/Models/Service.php:21` só tem name, duração, preço, custo e posição; o dia vem apenas do horário do profissional (`ShowAvailability.php:56`).
- Público: o barbeiro, que cuida da própria agenda pelo celular, e a dona, que decide o que cada barbeiro pode fazer.
- Resultado esperado: (1) o barbeiro cria, lista e remove os próprios bloqueios se a dona permitir, numa tela "Minha agenda"; (2) desbloquear de uma vez os bloqueios de um período de um profissional; (3) serviço com dias da semana permitidos, respeitado na página pública.
- Muda a 0002: a regra "o barbeiro não trava a agenda dele" (`docs/decisoes/0002-filiais-e-equipe-telas.md:34`) deixa de valer para quem a dona liga a chave `manage_own_blocks` (registro em `docs/planos/_registros/decisoes.md`, P3).

## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza, F05 | Aba "Desbloquear horário": datas inicial/final, horários de início/fim e profissional; remove os bloqueios do período só do profissional escolhido | Lote por período e por profissional | Não verificado se remove bloqueios que cruzam a borda do período | "Como bloquear e desbloquear… .pdf", p.5 (via 01-concorrencia.md) |
| AppBarber PRO / AppBeleza PRO, F49 | Artigo "Como bloquear horários pelo aplicativo" | Barbeiro bloqueia pelo celular | Não verificado: regras e se há permissão do dono (citada de passagem) | idem, p.5 |
| AppBarber/AppBeleza, F55 | Artigo "Como disponibilizar serviços apenas em determinados dias da semana?" | Restrição por serviço | Não verificado: regras (citada de passagem) | idem, p.6 |

Diferencial do linkcut: a dona liga ou desliga o bloqueio por barbeiro (permissões por profissional já existem em `D/Team/Models/StaffPermission.php:11-27`); o desbloqueio em lote e a restrição de dia valem para a página pública sem passos extras (as faixas bloqueadas já entram no cálculo de horários livres, `ShowAvailability.php:67-74`).

## 3. Escopo
MVP:
1. Permissão nova `manage_own_blocks` por profissional (default false), editável pela dona (D1 = A).
2. Autorização dos endpoints de bloqueio existentes (listar, criar, remover) passa a aceitar o barbeiro dono do próprio staff com a permissão; a dona segue podendo tudo na própria unidade.
3. Criar bloqueio informa quantos agendamentos já marcados caem no período, sem impedir (D2 = A).
4. Endpoint de desbloqueio em lote de um período para um profissional: só bloqueios pontuais inteiramente dentro do período, recorrentes ficam e são contados, período máximo 366 dias (D3 = A).
5. Serviço com `available_weekdays` (coluna JSON, nulo = todos os dias; D4 = A), editável no formulário de serviços e respeitado em `ShowAvailability` e `RequestBooking`.
6. Front: toggle da permissão na equipe, seletor de dias no serviço (componente `WeekdayChips`) e tela mínima "Minha agenda" do barbeiro (D5 = B).

Fora do MVP:
- Tela de grade (clique/arrasto para bloquear e desbloquear): módulo "Agenda em grade" (`docs/planos/agenda-em-grade/`).
- Tela de desbloqueio em lote (formulário de período): só a função de API no front.
- Na "Minha agenda", horários de trabalho e serviços do barbeiro (continuam só da dona).
- Cancelar ou remanejar automaticamente agendamentos que caem num bloqueio; notificar cliente.
- Bloqueio de dia inteiro com um clique, bloqueio de todos os profissionais de uma vez.
- Restrição de dia por serviço e por profissional (a restrição é do serviço, na unidade).
- Ajuste visual na página pública para dia restrito (D6: só fica sem horários).
- Desbloqueio em lote de bloqueios recorrentes semanais (D3 = A).
- Restrição de dias para agendamentos já existentes (continuam válidos).
- Conflito calculado para bloqueio recorrente semanal (o campo vem `null`).

## 4. Critérios de aceite
Permissão e autorização (F49)
- AC1: Dado um barbeiro convidado, quando a permissão é lida, então `manage_own_blocks` é `false` (default da coluna). Teste: `ManageOwnBlocksPermissionTest::test_defaults_to_false`.
- AC2: Dado a dona logada, quando ela atualiza as permissões do barbeiro com `manage_own_blocks=true`, então o valor persiste e volta no `StaffData.permissions`. Teste: `ManageOwnBlocksPermissionTest::test_owner_toggles_permission`.
- AC3: Dado um barbeiro sem a permissão, quando ele chama listar, criar, remover ou desbloquear em lote, então recebe 403 `OWNER_REQUIRED` e nada é gravado ou apagado. Teste: `StaffBlocksAuthorizationTest::test_barber_without_permission_is_rejected` (provider com as 4 chamadas).
- AC4: Dado um barbeiro com a permissão, quando ele cria um bloqueio no próprio staff, então o bloqueio é gravado com o `staff_id` e o `tenant_id` dele. Teste: `StaffBlocksAuthorizationTest::test_barber_with_permission_creates_own_block`.
- AC5: Dado um barbeiro com a permissão, quando ele lista e remove um bloqueio do próprio staff, então a lista traz só os bloqueios dele e a remoção responde 204. Teste: `StaffBlocksAuthorizationTest::test_barber_with_permission_lists_and_deletes_own_block`.
- AC6: Dado um barbeiro com a permissão, quando ele aponta o `id` de outro profissional da mesma unidade (criar, listar, remover, lote), então recebe 403 `STAFF_FORBIDDEN` e nada muda. Teste: `StaffBlocksAuthorizationTest::test_barber_cannot_touch_another_staff` (provider).
- AC7: Dado um barbeiro com a permissão, quando ele aponta o `id` de um profissional de outra unidade, então recebe 404 (`StaffNotFoundException`) e nada muda. Teste: `StaffBlocksIsolationTest::test_barber_cannot_reach_other_unit_staff`.
- AC7b: Dado um usuário barbeiro com staff em duas unidades (A com a permissão, B sem), quando ele chama a API com o tenant B, então recebe 403 `OWNER_REQUIRED` e o staff de A não é usado (a busca por usuário confere o `tenant_id`; `FindStaffByUser.php:15-18` ignora o TenantScope e usa `first()`). Teste: `StaffBlocksIsolationTest::test_user_with_staff_in_two_units_uses_current_tenant`.
- AC8: Dado a dona da unidade A, quando ela cria, lista, remove ou desbloqueia em lote para um profissional da unidade B, então recebe 404 e nenhum bloqueio de B muda. Teste: `StaffBlocksIsolationTest::test_owner_cannot_reach_other_unit_staff` (provider).
- AC9: Dado a dona, quando ela opera qualquer profissional da própria unidade, então tudo segue funcionando como hoje (regressão). Teste: `StaffBlocksAuthorizationTest::test_owner_keeps_full_access`.
- AC10: Dado um bloqueio de outro profissional da mesma unidade, quando se tenta removê-lo pelo `id` do profissional errado, então 404 e o bloqueio permanece (comportamento atual de `DeleteStaffTimeBlock.php:19-27`). Teste: `StaffBlocksAuthorizationTest::test_delete_with_wrong_staff_keeps_block`.
- AC10b: Dado um barbeiro com a permissão, quando ele chama horários ou serviços do próprio staff (`hours`, `services`, `updateHours`, `updateServices`), então continua recebendo 403 `OWNER_REQUIRED`. Teste: `StaffBlocksAuthorizationTest::test_barber_keeps_no_access_to_hours_and_services`.

Aviso de conflito (D2 = A)
- AC11: Dado um agendamento bloqueante do profissional dentro do período, quando um bloqueio pontual é criado sobre ele, então o bloqueio é criado e a resposta traz `conflicting_bookings = n` com n igual ao número de agendamentos sobrepostos. Teste: `CreateBlockConflictTest::test_counts_overlapping_bookings`.
- AC12: Dado agendamentos de outro profissional, de status não bloqueante ou fora do horário do bloqueio, quando o bloqueio é criado, então `conflicting_bookings = 0`. Teste: `CreateBlockConflictTest::test_ignores_other_staff_and_non_overlapping`.
- AC13: Dado um bloqueio semanal recorrente, quando criado, então `conflicting_bookings` vem `null`. Teste: `CreateBlockConflictTest::test_weekly_block_has_null_conflicts`.

Desbloqueio em lote (F05, D3 = A)
- AC14: Dado bloqueios pontuais de um profissional, quando a dona (ou o barbeiro autorizado) chama o desbloqueio de `starts_at` a `ends_at`, então só os bloqueios inteiramente dentro do período são removidos e a resposta traz `removed`. Teste: `ClearStaffTimeBlocksTest::test_removes_blocks_fully_inside_period`.
- AC15: Dado bloqueios que cruzam a borda do período, quando o lote roda, então eles permanecem. Teste: `ClearStaffTimeBlocksTest::test_keeps_blocks_crossing_the_edge`.
- AC16: Dado bloqueios de outro profissional da mesma unidade no mesmo período, quando o lote roda para o profissional A, então os de B permanecem. Teste: `ClearStaffTimeBlocksTest::test_only_affects_chosen_staff`.
- AC17: Dado bloqueios de outra unidade no mesmo período, quando o lote roda na unidade A, então os da unidade B permanecem (TenantScope de `StaffTimeBlock`, `D/Team/Models/StaffTimeBlock.php:14`). Teste: `StaffBlocksIsolationTest::test_clear_does_not_touch_other_tenant_blocks`.
- AC18: Dado bloqueios semanais recorrentes dentro do período, quando o lote roda, então eles não são removidos e a resposta traz `recurring_untouched` com a contagem. Teste: `ClearStaffTimeBlocksTest::test_recurring_blocks_are_untouched`.
- AC19: Dado `ends_at` igual ou anterior a `starts_at`, ou formato diferente de `Y-m-d H:i`, quando o lote é chamado, então 422 e nada é apagado. Teste: `ClearStaffTimeBlocksTest::test_validates_period`.
- AC19b: Dado um período maior que 366 dias (de `starts_at` a `ends_at`), quando o lote é chamado, então 422 e nada é apagado; com exatamente 366 dias, passa. Teste: `ClearStaffTimeBlocksTest::test_rejects_period_over_366_days`.
- AC20: Dado um período sem bloqueios, quando o lote roda, então 200 com `removed = 0`. Teste: `ClearStaffTimeBlocksTest::test_empty_period_returns_zero`.
- AC21: Dado um horário que estava bloqueado, quando o lote o remove, então a disponibilidade pública volta a listar esse horário. Teste: `ClearBlocksFreesAvailabilityTest::test_cleared_slot_is_bookable` (em `D/Orchestrator/PublicBooking/Tests/Feature/`).

Serviço por dia da semana (F55, D4 = A, D6)
- AC22: Dado a dona, quando ela salva um serviço com `available_weekdays=[1,3,5]`, então o valor persiste e volta na leitura da aba Agenda. Teste: `ServiceWeekdaysTest::test_owner_saves_weekdays`.
- AC23: Dado um serviço com `available_weekdays` nulo (inclusive os existentes após a migração), quando a disponibilidade é consultada, então o resultado é igual ao de hoje (regressão). Teste: `ServiceWeekdaysTest::test_null_means_every_day`.
- AC24: Dado `available_weekdays` com valor fora de 0 a 6, repetido ou lista vazia, quando salvo, então 422. Teste: `ServiceWeekdaysTest::test_validates_weekdays` (provider).
- AC25: Dado um serviço só nas terças (2), quando a disponibilidade é consultada, então os dias que não são terça trazem `times = []` e as terças trazem os horários normais (sem ajuste visual na página, D6). Teste: `ServiceAvailabilityWeekdaysTest::test_only_allowed_weekdays_have_times` (em PublicBooking).
- AC26: Dado uma visita com dois serviços, quando a disponibilidade é consultada, então só os dias permitidos por ambos têm horários; se a interseção é vazia, todos os dias vêm vazios. Teste: `ServiceAvailabilityWeekdaysTest::test_multi_service_uses_intersection`.
- AC27: Dado um serviço restrito, quando um cliente pede agendamento num dia não permitido, então o pedido é recusado com o erro de horário indisponível já usado (`SlotUnavailableException`, `RequestBooking.php:139,147`) e nada é criado. Teste: `ServiceAvailabilityWeekdaysTest::test_booking_on_disallowed_weekday_is_rejected`.
- AC28: Dado o mesmo serviço, quando o pedido é num dia permitido com horário livre, então é criado. Teste: `ServiceAvailabilityWeekdaysTest::test_booking_on_allowed_weekday_works`.
- AC29: Dado dois tenants com serviços de mesmo nome, quando só o do tenant A tem restrição, então a consulta pública do tenant B (slug de B) não é afetada. Teste: `ServiceAvailabilityWeekdaysTest::test_restriction_is_tenant_scoped`.
- AC30: Dado a dona que muda os dias de um serviço, quando consulta a disponibilidade logo depois, então já vale a regra nova (cache público invalidado, `UpdateScheduleSettings.php:65`). Teste: `ServiceAvailabilityWeekdaysTest::test_cache_is_invalidated`.
- AC31: Dado a clonagem de configurações para nova unidade, quando o snapshot de serviços é copiado, então `available_weekdays` é copiado junto (`CloneUnitSettings.php:103-104`). Teste: `CloneUnitSettingsTest::test_copies_available_weekdays` (ou o teste existente da clonagem, se houver; não localizado).
- AC32: Dado o payload público de serviços, quando serializado, então continua sem `cost_in_cents` (`PublicServiceData.php:9`). Teste: `ServiceWeekdaysTest::test_public_service_has_no_cost`.

Front
- AC33: Dado a dona na equipe, quando liga "Pode gerenciar os próprios bloqueios" para um barbeiro, então a store envia `manage_own_blocks` e o toggle reflete o valor salvo. Teste: `F/Domain/Team/__tests__/TeamView.test.ts` e `team.api.test.ts` (estender).
- AC34: Dado o formulário de serviços, quando a dona marca dias, então o payload leva `available_weekdays` ordenado; sem nenhum dia marcado vai `null` e o rótulo mostra "todos os dias". Teste: `F/Domain/Settings/__tests__/ServiceRow.test.ts` (novo) e `settings.api.test.ts` (estender).
- AC35: Dado qualquer texto novo, quando a tela é renderizada, então vem de `i18n/pt-BR.ts` (nenhum texto fixo). Teste: revisão no gate G6 (grep de string solta nos `.vue` do diff) + os testes acima usando `t()`.
- AC36: Dado o componente `WeekdayChips`, quando renderizado, então cada chip é `role="checkbox"` com `aria-checked`, tem altura de toque de pelo menos 44 px (classe `min-h-11`), anel de foco visível por teclado (`focus-visible`) e emite os dias marcados ordenados (segunda a domingo na exibição, valores 0 a 6). Teste: `F/components/ui/__tests__/WeekdayChips.test.ts` (novo; verifica papéis, classes de altura e foco, e o evento).
- AC37: Dado o formulário de bloqueio semanal, quando renderizado, então usa `WeekdayChips` e o comportamento atual se mantém (marcar, desmarcar, validar "escolha ao menos um dia"). Teste: `F/Domain/Team/__tests__/StaffBlocksSection.test.ts` (estender ou criar).
- AC38: Dado um barbeiro com `manageOwnBlocks`, quando abre `/painel/minha-agenda`, então vê só a seção de bloqueios do próprio staff (listar, adicionar, desbloquear) e a tela busca só os bloqueios (não chama horários nem serviços, que são só da dona). A rota não tem `requiresOwner`. Teste: `F/Domain/Team/__tests__/MyAgendaView.test.ts` (novo) e `staffSchedule.store.test.ts` (`loadBlocks`).
- AC39: Dado um barbeiro sem a chave, ou a dona, quando abre `/painel/minha-agenda`, então é levado ao painel; e o link "Minha agenda" só aparece no painel para o barbeiro com a chave. Teste: `MyAgendaView.test.ts` (redirecionamento) e `F/Dashboard/__tests__/DashboardTeam.test.ts` (estender, link).
- AC40: Dado um bloqueio criado com `conflicting_bookings > 0`, quando a resposta chega, então a tela mostra o aviso com a contagem (também na tela da dona); com 0 ou `null`, nenhum aviso. Teste: `StaffBlocksSection.test.ts` e `staffSchedule.store.test.ts`.

## 5. Backend (Laravel, padrão de base-linkcut.md)
- Domínios/pastas:
  - `Team` (Models, Data, Actions de bloqueio e permissões) e `Settings` (Service) recebem os campos novos.
  - `Orchestrator/StaffSchedule` (autorização, lote, contagem de conflito: cruza Team e Schedule, por isso fica no Orchestrator; `ListBusySlots::forStaff` em `D/Schedule/Actions/ListBusySlots.php:39` já devolve faixas sem dados de cliente).
  - `Orchestrator/PublicBooking` aplica a regra de dia.
- Actions:
  - `ManageStaffSchedule` (existente): trocar `ensureOwner()` nos métodos `blocks`, `createBlock`, `deleteBlock` por `authorizeBlocks(StaffIdData)`: primeiro `findStaff` (404 por TenantScope), depois dona = ok; barbeiro = precisa de busca do staff do usuário na unidade atual (hoje `FindStaffByUser`, `D/Team/Actions/FindStaffByUser.php:13`, lê sem TenantScope e usa `first()`: criar variante que filtra por `tenant_id` atual, ou conferir `tenant_id` do `StaffData`; AC7b prova) com `id` igual ao pedido (senão `StaffForbiddenException`, `D/Team/Exceptions/StaffForbiddenException.php`) e `permissions.manage_own_blocks` (senão `OwnerRequiredException`). `hours`, `services`, `updateHours`, `updateServices` continuam só da dona (AC10b).
  - `ManageStaffSchedule::clearBlocks(StaffIdData, ClearStaffTimeBlocksData): ClearStaffTimeBlocksResultData` (novo método, mesma autorização).
  - `Team\Actions\ClearStaffTimeBlocks` (novo): apaga bloqueios pontuais do staff inteiramente dentro do período e conta os recorrentes intocados; sem import de outro domínio.
  - `CreateStaffTimeBlock` (existente, `D/Team/Actions/CreateStaffTimeBlock.php:19-45`) segue gravando; a contagem de conflito é calculada em `ManageStaffSchedule::createBlock` com `ListBusySlots::forStaff` e devolvida num Data novo `CreatedStaffTimeBlockData` (StaffTimeBlockData + `conflicting_bookings: ?int`) para não mudar a listagem.
  - `AvailableTimes::services` (`PublicBooking/Support/AvailableTimes.php:48-66`): passa a calcular `available_weekdays` da visita (interseção; nulo se todos nulos).
  - `ShowAvailability::handle` (loop em `ShowAvailability.php:52-81`) e `RequestBooking::candidate` (`RequestBooking.php:151-197`): dia fora de `available_weekdays` da visita = sem horários / candidato nulo.
  - `UpdateScheduleSettings::syncServices` (`UpdateScheduleSettings.php:72-97`) grava `available_weekdays`.
  - `UpdateStaffPermissions` (`UpdateStaffPermissions.php:24-31`), `FindStaffPermissionsForUser` (`:23-27`), `StaffDataMapper` (`:25-29`) passam o campo novo.
- Data (Spatie):
  - `StaffPermissionsData`: `+ bool manage_own_blocks = false` (`BooleanType`).
  - `ClearStaffTimeBlocksData`: `starts_at`, `ends_at` (`Required`, `DateFormat('Y-m-d H:i')`, regra `ends_at after:starts_at`, mesmo padrão de `CreateStaffTimeBlockData.php:23-41`) e período máximo de 366 dias (validação no Data).
  - `ClearStaffTimeBlocksResultData`: `int removed`, `int recurring_untouched`.
  - `CreatedStaffTimeBlockData`: ver acima.
  - `ServiceInputData`, `ServiceData`, `PublicServiceData`: `+ ?array available_weekdays` (nulo ou lista de 1 a 7 inteiros distintos entre 0 e 6, regras `weekdays.*`/`min:1` como em `CreateStaffTimeBlockData.php:39`).
- Models/migrations:
  - `staff_permissions`: `+ manage_own_blocks boolean default false` (tabela criada em `database/migrations/2026_11_20_130000_create_team_staff_tables.php:31-32`). Atualizar `fillable` e `casts` de `StaffPermission.php:13-27`.
  - `services`: `+ available_weekdays json nullable` (mesmo formato de `staff_time_blocks.weekdays`, `2026_11_20_140000_create_staff_schedule_and_booking_staff.php:44`); atualizar `fillable` e `casts` de `Service.php:21-31` e o snapshot de `CloneUnitSettings.php:103-104`.
  - Sem tabela nova, sem índice novo (consulta de lote usa o índice existente `tenant_id, staff_id, starts_at`, `...:48`).
- Rotas/API (todas `auth:api` + `tenant`, em `D/Orchestrator/StaffSchedule/Routes/api.php:8-16`):
  - existentes: `GET|POST team/staff/{id}/blocks`, `DELETE team/staff/{id}/blocks/{blockId}`; criar passa a responder `CreatedStaffTimeBlockData`.
  - nova: `POST team/staff/{id}/blocks/clear` com `ClearStaffTimeBlocksData` → `ClearStaffTimeBlocksResultData` (POST por levar corpo).
  - permissões: rota existente de `UpdateTeamStaffPermissions` ganha o campo.
  - serviços: rota existente da aba Agenda (`UpdateScheduleSettings`) ganha o campo.
  - erros pelo envelope de `bootstrap/app.php` (`OWNER_REQUIRED`, `STAFF_FORBIDDEN`, 404, 422); sucesso sem envelope.
- Jobs/eventos/filas: nenhum. Ao salvar serviços o cache público já é invalidado (`UpdateScheduleSettings.php:65`); bloqueios já entram direto no cálculo sem cache (`ListStaffBlockRangesForDate.php:30`; não verificado se há cache em outro ponto).
- Testes (PHPUnit 11, AAA, em `D/Orchestrator/StaffSchedule/Tests/Feature/`, `D/Team/Tests/Feature/`, `D/Orchestrator/PublicBooking/Tests/Feature/`, `D/Settings/Tests/Feature/`): um teste por AC acima. Não encontrei testes de backend dos endpoints de bloqueio hoje (pasta `StaffSchedule` sem `Tests/`). Guardas existentes a manter verdes: `tests/Feature/ArchitectureTest.php` e `QueryBudgetTest` (o lote deve ser uma consulta de delete, sem N+1; a contagem de conflito usa uma consulta de agendamentos do intervalo).

## 6. Frontend (Vue)
- Telas/rotas: nova `/painel/minha-agenda` (`name: 'my-agenda'`, `meta: { requiresAuth: true }`, sem `requiresOwner`; o guard global só barra `requiresOwner`, `F/Domain/Identity/auth.guard.ts:48`, então a própria `MyAgendaView.vue` redireciona ao painel quem não é barbeiro com a chave). Rota da dona `staff-agenda` segue com `requiresOwner` (`router.ts:92-97`). Alterações em `F/Domain/Team/TeamView.vue:122-139` (toggle), `F/Domain/Settings/ServiceRow.vue` (dias da semana) e link "Minha agenda" em `F/Dashboard/DashboardView.vue` (o painel já acha o staff do usuário em `:48` e já usa `permissions` em `:49-50`).
- Componentes do DS reutilizados: `ToggleSwitch`, `SettingsCard`, `StaffBlocksSection.vue` (reuso integral na "Minha agenda").
- Componente novo (passa por linkcut-evoluir-design-system): `WeekdayChips` em `F/components/ui/`, extraído do inline de `StaffBlocksSection.vue:80-93`; foco visível e altura de toque ≥ 44 px (referência: `docs/planos/agenda-em-grade/02b-design-system.md`); usado por `StaffBlocksSection` e `ServiceRow`.
- Camada de dados: `F/Domain/Team/team.api.ts:9,35,79` e `team.model.ts:4` (+ `manageOwnBlocks`); `F/Domain/Team/staffSchedule.api.ts:79-99` (criar devolve `conflictingBookings`; + função `clearStaffBlocks`, sem tela no MVP); `staffSchedule.store.ts` (+ `loadBlocks(id)` que busca só bloqueios, pois `load` em `:24-36` também chama horários e serviços, que são só da dona; `addBlock` expõe a contagem de conflito); `F/Domain/Settings/settings.api.ts:82,177,256` e `settings.model.ts:148` (+ `availableWeekdays`).
- Estados: vazio (nenhum dia marcado = todos os dias; sem bloqueios), carregando e erro (reuso do padrão de `StaffAgendaView.vue:90-91`), sucesso (SaveBar existente no serviço; bloqueios salvam na hora), aviso de conflito.
- Barbeiro: recebe a própria linha da equipe via `PresentStaffList` (`D/Orchestrator/StaffInvite/Actions/PresentStaffList.php:27-28`), então tem o próprio `staff_id` e a permissão.
- Testes (Vitest): `TeamView.test.ts`, `team.api.test.ts`, `settings.api.test.ts`, `DashboardTeam.test.ts` estendidos; `ServiceRow.test.ts`, `WeekdayChips.test.ts`, `MyAgendaView.test.ts`, `StaffBlocksSection.test.ts`, `staffSchedule.store.test.ts` novos ou estendidos.

## 7. Riscos e decisões
Decisões (todas do dono, 2026-12-05):
- D1 = A. Decidido em 2026-12-05: permissão nova `manage_own_blocks` (default false) com toggle na equipe; o barbeiro com a chave cria e remove os próprios bloqueios. Substitui, só neste ponto, a regra da 0002 (`0002...:34`).
- D2 = A. Decidido em 2026-12-05: bloquear sobre horário com agendamento cria e avisa a contagem (`conflicting_bookings`).
- D3 = A. Decidido em 2026-12-05: lote remove só bloqueios pontuais inteiramente dentro do período; recorrentes ficam e são contados; período máximo 366 dias.
- D4 = A. Decidido em 2026-12-05: coluna JSON `available_weekdays` em `services` (nulo = todos os dias).
- D5 = B. Decidido em 2026-12-05: tela mínima "Minha agenda" do barbeiro (rota própria sem `requiresOwner`, reaproveitando `StaffBlocksSection.vue`), visível só com a chave.
- D6. Decidido em 2026-12-05: na página pública, dia restrito só fica sem horários, sem ajuste visual.

Riscos:
- `FindStaffByUser` ignora o TenantScope (`FindStaffByUser.php:15-18`) e usa `first()`: se um usuário tiver staff em mais de uma unidade (o dono tem, por unidade; não verificado), pode devolver o staff errado. Mitigação obrigatória: busca por usuário e unidade atual, com teste (AC7, AC7b).
- `see_unit_agenda` é gravada e exibida (`StaffPermission.php:17`, `TeamView.vue:135`) mas nenhum código de backend a consulta (busca em `backend/` sem testes: só mapeamentos); a privacidade da agenda é tratada em `docs/planos/privacidade-agenda-barbeiro/` e este módulo não mexe nela. A "Minha agenda" não lista agendamentos, e a contagem de conflito só usa faixas do próprio staff (sem dados de cliente), então não depende desse módulo.
- A restrição de dia usa o dia da semana na data do tenant (`TenantClock`, `ShowAvailability.php:47`); manter a convenção 0=domingo de `ListStaffBlockRangesForDate.php:34`.
- Sem `service_ids`, a disponibilidade usa o serviço mais curto (`AvailableTimes.php:52`): se esse serviço for restrito, a grade de dias genérica pode sair vazia. Aceitar no MVP e anotar.
- Dois módulos mexem em bloqueios (este e "Agenda em grade"): a grade deve chamar os mesmos endpoints e a mesma autorização (`POST blocks`, `POST blocks/clear`); combinar os contratos antes de a grade começar.
- Timezone: `CreateStaffTimeBlock.php:29` cria datas com o fuso padrão do PHP, não o do tenant; o lote deve usar a mesma convenção (não verificado se divergem).

## 8. Rodadas
Substituídas pelas tarefas T1 a T8 em `03-tarefas.md`.
Estimativa: cerca de 7 dias de trabalho, dentro da meta do projeto (2027-03-31).
