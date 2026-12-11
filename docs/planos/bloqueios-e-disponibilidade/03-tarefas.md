# Bloqueios e disponibilidade — tarefas
Spec: `02-spec.md` (aprovada, 2026-12-05). Decisão: 0005 (`04-decisao-rascunho.md`). Executor: `linkcut-implementador`.
Cada tarefa fecha com os gates indicados de `.claude/skills/linkcut-orquestrador/references/gates.md`, um por linha em `06-gates-tarefa-<n>.md`. No máximo 2 ciclos de correção por gate.
Dependência da decisão 0004 (privacidade da agenda): nenhuma. Este módulo não lê agendamentos de colegas (a "Minha agenda" não lista agendamentos; a contagem de conflito usa só faixas do próprio staff via `ListBusySlots::forStaff`). Se a 0004 mudar `ListBusySlots` ou `Schedule`, reconferir T3 antes de começar.
Comandos de pronto (backend, em `/home/douglas/Documentos/Projeto/linkcut/backend`): `vendor/bin/pint --test` e `php artisan test` (com Docker: `docker compose exec backend ...`). Frontend (em `/home/douglas/Documentos/Projeto/linkcut/frontend`): `npx vitest run`, `npm run typecheck` (ou `make typecheck`), `VITE_API_URL=/api npm run build`.

| Tarefa | Esforço | Depende de | Status |
|---|---|---|---|
| T1 Base: migrações, models, Data, permissão | 0,5 d | nenhuma | ✅ 2538547 |
| T2 Autorização dos bloqueios e isolamento | 1 d | T1 | ✅ e9e6285 |
| T3 Aviso de conflito ao criar bloqueio | 0,5 d | T2 | ✅ 8a6543a |
| T4 Desbloqueio em lote | 1 d | T2 | ✅ e27e006 |
| T5 Serviço por dia da semana (backend) | 1 d | T1 | ✅ 6c7a2d2 |
| T6 Componente `WeekdayChips` e dias no serviço (front) | 1 d | T5 | ✅ 6586d75 |
| T7 Toggle da permissão na equipe (front) | 0,5 d | T1 | ✅ 45fb37c |
| T8 Tela "Minha agenda" do barbeiro (front) | 1 d | T2, T3, T6 | ✅ 4283d5f |

---
## T1 — Base: migrações, models, Data, permissão · ✅ (09/12, 2538547)
Esforço: 0,5 d. Depende: nenhuma.
ACs literais:
- AC1: Dado um barbeiro convidado, quando a permissão é lida, então `manage_own_blocks` é `false` (default da coluna).
- AC2: Dado a dona logada, quando ela atualiza as permissões do barbeiro com `manage_own_blocks=true`, então o valor persiste e volta no `StaffData.permissions`.
Arquivos (a criar/alterar): migração nova `staff_permissions.manage_own_blocks boolean default false`; migração nova `services.available_weekdays json nullable`; `D/Team/Models/StaffPermission.php` (fillable, casts); `D/Settings/Models/Service.php` (fillable, casts); `StaffPermissionsData`; `UpdateStaffPermissions.php`, `FindStaffPermissionsForUser.php`, `StaffDataMapper.php`; seeders e factories que listam as permissões (conferir com grep por `see_unit_agenda`).
Não tocar: migrações já existentes; telas; `ManageStaffSchedule`; qualquer coisa de `PublicBooking`.
Testes exigidos (PHPUnit, AAA): `ManageOwnBlocksPermissionTest::test_defaults_to_false`, `::test_owner_toggles_permission`; migração roda do zero (`php artisan migrate:fresh` no teste de suíte).
Gates: G1, G2, G5, G6 (a atualização de permissão continua só da dona e por tenant: um teste de que a dona de A não altera staff de B, se ainda não houver), G9, G10.

## T2 — Autorização dos bloqueios e isolamento · ✅ (10/12, e9e6285)
Esforço: 1 d. Depende: T1.
ACs literais:
- AC3: Dado um barbeiro sem a permissão, quando ele chama listar, criar, remover ou desbloquear em lote, então recebe 403 `OWNER_REQUIRED` e nada é gravado ou apagado.
- AC4: Dado um barbeiro com a permissão, quando ele cria um bloqueio no próprio staff, então o bloqueio é gravado com o `staff_id` e o `tenant_id` dele.
- AC5: Dado um barbeiro com a permissão, quando ele lista e remove um bloqueio do próprio staff, então a lista traz só os bloqueios dele e a remoção responde 204.
- AC6: Dado um barbeiro com a permissão, quando ele aponta o `id` de outro profissional da mesma unidade (criar, listar, remover, lote), então recebe 403 `STAFF_FORBIDDEN` e nada muda.
- AC7: Dado um barbeiro com a permissão, quando ele aponta o `id` de um profissional de outra unidade, então recebe 404 (`StaffNotFoundException`) e nada muda.
- AC7b: Dado um usuário barbeiro com staff em duas unidades (A com a permissão, B sem), quando ele chama a API com o tenant B, então recebe 403 `OWNER_REQUIRED` e o staff de A não é usado.
- AC8: Dado a dona da unidade A, quando ela cria, lista, remove ou desbloqueia em lote para um profissional da unidade B, então recebe 404 e nenhum bloqueio de B muda.
- AC9: Dado a dona, quando ela opera qualquer profissional da própria unidade, então tudo segue funcionando como hoje (regressão).
- AC10: Dado um bloqueio de outro profissional da mesma unidade, quando se tenta removê-lo pelo `id` do profissional errado, então 404 e o bloqueio permanece.
- AC10b: Dado um barbeiro com a permissão, quando ele chama horários ou serviços do próprio staff, então continua recebendo 403 `OWNER_REQUIRED`.
Observação: as chamadas de lote em AC3, AC6 e AC8 só podem ser testadas depois da T4; nesta tarefa o provider cobre listar, criar e remover, e a T4 acrescenta a chamada de lote ao mesmo provider (a T4 lista isso nos seus ACs).
Arquivos: `D/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php` (`authorizeBlocks` nos três métodos de bloqueio; `ensureOwner` fica em horas e serviços); busca do staff do usuário na unidade atual (nova Action em `D/Team/Actions/` ou ajuste de `FindStaffByUser.php:13-18`, sem quebrar os usos atuais: conferir com grep); testes em `D/Orchestrator/StaffSchedule/Tests/Feature/`.
Não tocar: rotas (nenhuma nova nesta tarefa); `CreateStaffTimeBlock`/`DeleteStaffTimeBlock` (regras de gravação); `see_unit_agenda`; front.
Testes exigidos (AAA): `StaffBlocksAuthorizationTest` (`test_barber_without_permission_is_rejected` com provider, `test_barber_with_permission_creates_own_block`, `test_barber_with_permission_lists_and_deletes_own_block`, `test_barber_cannot_touch_another_staff`, `test_owner_keeps_full_access`, `test_delete_with_wrong_staff_keeps_block`, `test_barber_keeps_no_access_to_hours_and_services`); `StaffBlocksIsolationTest` (`test_barber_cannot_reach_other_unit_staff`, `test_user_with_staff_in_two_units_uses_current_tenant`, `test_owner_cannot_reach_other_unit_staff`). Cada teste de negação verifica no banco que nada mudou.
Gates: G1, G2 (inclui `ArchitectureTest`), G5, G6 (central: isolamento), G7 (endpoint de lista tocado: `QueryBudgetTest` ou justificativa), G9, G10.

## T3 — Aviso de conflito ao criar bloqueio · ✅ (10/12, 8a6543a)
Esforço: 0,5 d. Depende: T2.
ACs literais:
- AC11: Dado um agendamento bloqueante do profissional dentro do período, quando um bloqueio pontual é criado sobre ele, então o bloqueio é criado e a resposta traz `conflicting_bookings = n` com n igual ao número de agendamentos sobrepostos.
- AC12: Dado agendamentos de outro profissional, de status não bloqueante ou fora do horário do bloqueio, quando o bloqueio é criado, então `conflicting_bookings = 0`.
- AC13: Dado um bloqueio semanal recorrente, quando criado, então `conflicting_bookings` vem `null`.
Arquivos: `ManageStaffSchedule::createBlock`; novo `CreatedStaffTimeBlockData` (em `D/Team/Data/`); testes em `D/Orchestrator/StaffSchedule/Tests/Feature/CreateBlockConflictTest.php`.
Não tocar: a listagem (`StaffTimeBlockData` continua igual); `Schedule` (só ler `ListBusySlots::forStaff`); cancelamento ou remanejamento de agendamentos.
Testes exigidos (AAA): `CreateBlockConflictTest::test_counts_overlapping_bookings`, `::test_ignores_other_staff_and_non_overlapping`, `::test_weekly_block_has_null_conflicts`; mais um teste de que a resposta não traz dados de cliente.
Gates: G1, G2, G5, G6 (agendamento de outra unidade não conta), G7 (uma consulta de agendamentos, sem N+1), G9, G10.

## T4 — Desbloqueio em lote · ✅ (10/12, e27e006)
Esforço: 1 d. Depende: T2.
ACs literais:
- AC14: Dado bloqueios pontuais de um profissional, quando a dona (ou o barbeiro autorizado) chama o desbloqueio de `starts_at` a `ends_at`, então só os bloqueios inteiramente dentro do período são removidos e a resposta traz `removed`.
- AC15: Dado bloqueios que cruzam a borda do período, quando o lote roda, então eles permanecem.
- AC16: Dado bloqueios de outro profissional da mesma unidade no mesmo período, quando o lote roda para o profissional A, então os de B permanecem.
- AC17: Dado bloqueios de outra unidade no mesmo período, quando o lote roda na unidade A, então os da unidade B permanecem.
- AC18: Dado bloqueios semanais recorrentes dentro do período, quando o lote roda, então eles não são removidos e a resposta traz `recurring_untouched` com a contagem.
- AC19: Dado `ends_at` igual ou anterior a `starts_at`, ou formato diferente de `Y-m-d H:i`, quando o lote é chamado, então 422 e nada é apagado.
- AC19b: Dado um período maior que 366 dias (de `starts_at` a `ends_at`), quando o lote é chamado, então 422 e nada é apagado; com exatamente 366 dias, passa.
- AC20: Dado um período sem bloqueios, quando o lote roda, então 200 com `removed = 0`.
- AC21: Dado um horário que estava bloqueado, quando o lote o remove, então a disponibilidade pública volta a listar esse horário.
- Também (herdados da T2): AC3, AC6 e AC8 passam a incluir a chamada `POST team/staff/{id}/blocks/clear` no provider dos testes da T2.
Arquivos: `D/Team/Actions/ClearStaffTimeBlocks.php` (novo); `ClearStaffTimeBlocksData`, `ClearStaffTimeBlocksResultData` (novos, `D/Team/Data/`); `ManageStaffSchedule::clearBlocks`; `D/Orchestrator/StaffSchedule/Routes/api.php` (rota `POST team/staff/{id}/blocks/clear`); testes em `StaffSchedule/Tests/Feature/` e `PublicBooking/Tests/Feature/ClearBlocksFreesAvailabilityTest.php`; estender os providers de `StaffBlocksAuthorizationTest` e `StaffBlocksIsolationTest`.
Não tocar: bloqueios recorrentes (nunca apagar); front; `DeleteStaffTimeBlock`.
Testes exigidos (AAA): `ClearStaffTimeBlocksTest` (`test_removes_blocks_fully_inside_period`, `test_keeps_blocks_crossing_the_edge`, `test_only_affects_chosen_staff`, `test_recurring_blocks_are_untouched`, `test_validates_period`, `test_rejects_period_over_366_days`, `test_empty_period_returns_zero`); `StaffBlocksIsolationTest::test_clear_does_not_touch_other_tenant_blocks`; `ClearBlocksFreesAvailabilityTest::test_cleared_slot_is_bookable`.
Gates: G1, G2, G5, G6 (isolamento; rota autenticada, não pública), G7 (lote = uma consulta de delete e uma de contagem; QueryBudget ou justificativa; rota pública não tocada), G9, G10.

## T5 — Serviço por dia da semana (backend) · ✅ (10/12, 6c7a2d2)
Esforço: 1 d. Depende: T1.
ACs literais:
- AC22: Dado a dona, quando ela salva um serviço com `available_weekdays=[1,3,5]`, então o valor persiste e volta na leitura da aba Agenda.
- AC23: Dado um serviço com `available_weekdays` nulo (inclusive os existentes após a migração), quando a disponibilidade é consultada, então o resultado é igual ao de hoje (regressão).
- AC24: Dado `available_weekdays` com valor fora de 0 a 6, repetido ou lista vazia, quando salvo, então 422.
- AC25: Dado um serviço só nas terças (2), quando a disponibilidade é consultada, então os dias que não são terça trazem `times = []` e as terças trazem os horários normais.
- AC26: Dado uma visita com dois serviços, quando a disponibilidade é consultada, então só os dias permitidos por ambos têm horários; se a interseção é vazia, todos os dias vêm vazios.
- AC27: Dado um serviço restrito, quando um cliente pede agendamento num dia não permitido, então o pedido é recusado com o erro de horário indisponível já usado (`SlotUnavailableException`) e nada é criado.
- AC28: Dado o mesmo serviço, quando o pedido é num dia permitido com horário livre, então é criado.
- AC29: Dado dois tenants com serviços de mesmo nome, quando só o do tenant A tem restrição, então a consulta pública do tenant B (slug de B) não é afetada.
- AC30: Dado a dona que muda os dias de um serviço, quando consulta a disponibilidade logo depois, então já vale a regra nova (cache público invalidado).
- AC31: Dado a clonagem de configurações para nova unidade, quando o snapshot de serviços é copiado, então `available_weekdays` é copiado junto.
- AC32: Dado o payload público de serviços, quando serializado, então continua sem `cost_in_cents`.
Arquivos: `ServiceInputData`, `ServiceData`, `PublicServiceData`; `UpdateScheduleSettings.php` (`syncServices`); `D/Orchestrator/PublicBooking/Support/AvailableTimes.php`; `ShowAvailability.php`; `RequestBooking.php`; `CloneUnitSettings.php`; testes em `D/Settings/Tests/Feature/` e `D/Orchestrator/PublicBooking/Tests/Feature/`.
Não tocar: o front; horário do profissional; nenhuma mudança no visual da página pública (D6); cálculo de bloqueios.
Testes exigidos (AAA): `ServiceWeekdaysTest` (`test_owner_saves_weekdays`, `test_null_means_every_day`, `test_validates_weekdays` com provider, `test_public_service_has_no_cost`); `ServiceAvailabilityWeekdaysTest` (`test_only_allowed_weekdays_have_times`, `test_multi_service_uses_intersection`, `test_booking_on_disallowed_weekday_is_rejected`, `test_booking_on_allowed_weekday_works`, `test_restriction_is_tenant_scoped`, `test_cache_is_invalidated`); `CloneUnitSettingsTest::test_copies_available_weekdays`.
Gates: G1, G2, G5, G6 (tenant e cache), G7 (rota pública tocada: k6 `loadtest/public.js` contra `docs/performance.md`; stack fora = fecha com ressalva), G9, G10. Lighthouse não se aplica (sem mudança de página).

## T6 — Componente `WeekdayChips` e dias no serviço (front) · ✅ (11/12, 6586d75)
Esforço: 1 d. Depende: T5.
ACs literais:
- AC34: Dado o formulário de serviços, quando a dona marca dias, então o payload leva `available_weekdays` ordenado; sem nenhum dia marcado vai `null` e o rótulo mostra "todos os dias".
- AC36: Dado o componente `WeekdayChips`, quando renderizado, então cada chip é `role="checkbox"` com `aria-checked`, tem altura de toque de pelo menos 44 px (classe `min-h-11`), anel de foco visível por teclado (`focus-visible`) e emite os dias marcados ordenados (segunda a domingo na exibição, valores 0 a 6).
- AC37: Dado o formulário de bloqueio semanal, quando renderizado, então usa `WeekdayChips` e o comportamento atual se mantém (marcar, desmarcar, validar "escolha ao menos um dia").
- AC35 (parte): todo texto novo vem de `i18n/pt-BR.ts`.
Arquivos: `F/components/ui/WeekdayChips.vue` (novo; passa por `linkcut-evoluir-design-system`, ler `docs/planos/agenda-em-grade/02b-design-system.md`); `F/Domain/Team/StaffBlocksSection.vue` (trocar o inline de `:80-93`; manter o `WEEK_ORDER`/`formatWeekdayLong` num só lugar); `F/Domain/Settings/ServiceRow.vue`; `F/Domain/Settings/settings.api.ts` e `settings.model.ts` (`availableWeekdays`); `F/i18n/pt-BR.ts`.
Não tocar: `StaffAgendaView.vue`; `staffSchedule.store.ts`; rotas; backend.
Testes exigidos (Vitest, AAA): `F/components/ui/__tests__/WeekdayChips.test.ts`; `F/Domain/Settings/__tests__/ServiceRow.test.ts` (novo); `settings.api.test.ts` (estender); `F/Domain/Team/__tests__/StaffBlocksSection.test.ts` (criar ou estender, AC37).
Gates: G1 (n.a.: sem PHP; motivo registrado), G3, G5, G6 (grep de string solta nos `.vue` do diff), G8 (celular 375 px e desktop: marcar dias no serviço, tamanho do toque, foco por teclado), G9, G10.

## T7 — Toggle da permissão na equipe (front) · ✅ (09/12, 45fb37c)
Esforço: 0,5 d. Depende: T1.
ACs literais:
- AC33: Dado a dona na equipe, quando liga "Pode gerenciar os próprios bloqueios" para um barbeiro, então a store envia `manage_own_blocks` e o toggle reflete o valor salvo.
- AC35 (parte): todo texto novo vem de `i18n/pt-BR.ts`.
Arquivos: `F/Domain/Team/TeamView.vue` (perto de `:122-139`), `team.api.ts`, `team.model.ts` (`manageOwnBlocks`), `F/i18n/pt-BR.ts`; fixtures dos testes que montam `permissions` (`DashboardTeam.test.ts`, `CommissionView.test.ts`, `team.api.test.ts`).
Não tocar: `see_unit_agenda` (tratada em outro módulo); backend.
Testes exigidos (Vitest, AAA): `TeamView.test.ts` e `team.api.test.ts` estendidos; fixtures atualizadas sem quebrar os demais.
Gates: G3, G5, G6, G8 (dona liga o toggle, recarrega a tela, valor persiste), G9, G10.

## T8 — Tela "Minha agenda" do barbeiro (front) · ✅ (11/12, 4283d5f)
Esforço: 1 d. Depende: T2, T3, T6.
ACs literais:
- AC38: Dado um barbeiro com `manageOwnBlocks`, quando abre `/painel/minha-agenda`, então vê só a seção de bloqueios do próprio staff (listar, adicionar, desbloquear) e a tela busca só os bloqueios (não chama horários nem serviços, que são só da dona). A rota não tem `requiresOwner`.
- AC39: Dado um barbeiro sem a chave, ou a dona, quando abre `/painel/minha-agenda`, então é levado ao painel; e o link "Minha agenda" só aparece no painel para o barbeiro com a chave.
- AC40: Dado um bloqueio criado com `conflicting_bookings > 0`, quando a resposta chega, então a tela mostra o aviso com a contagem (também na tela da dona); com 0 ou `null`, nenhum aviso.
- AC35 (parte): todo texto novo vem de `i18n/pt-BR.ts`.
Arquivos: `F/Domain/Team/MyAgendaView.vue` (novo, reaproveita `StaffBlocksSection.vue`); `F/router.ts` (rota `my-agenda`, sem `requiresOwner`); `F/Domain/Team/staffSchedule.store.ts` (`loadBlocks(id)`; `addBlock` guarda a contagem de conflito); `staffSchedule.api.ts` (criar devolve `conflictingBookings`; `clearStaffBlocks` sem tela); `StaffBlocksSection.vue` (aviso de conflito); `F/Dashboard/DashboardView.vue` (link só com a chave); `F/i18n/pt-BR.ts`.
Não tocar: `StaffAgendaView.vue` (continua só da dona); `requiresOwner` da rota `staff-agenda`; horários e serviços do barbeiro; o guard global.
Testes exigidos (Vitest, AAA): `MyAgendaView.test.ts` (carrega só bloqueios; redireciona dona e barbeiro sem chave); `staffSchedule.store.test.ts` (`loadBlocks` não chama horários/serviços; contagem de conflito); `StaffBlocksSection.test.ts` (aviso); `DashboardTeam.test.ts` (link).
Gates: G3, G5, G6, G8 (login `barbeiro@cortefino.app` com a chave ligada pela `dona@cortefino.app`: cria, vê o aviso, desbloqueia, no celular e no desktop; sem a chave a rota volta ao painel), G9, G10. Ao fechar T8, o módulo fecha: registrar a decisão 0005 como Aplicada (seção 7) e atualizar `docs/proximos-passos.md`.
