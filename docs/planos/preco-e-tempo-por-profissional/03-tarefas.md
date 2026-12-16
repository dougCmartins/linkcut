# Serviço exclusivo de barbeiro — tarefas

Spec: `docs/planos/preco-e-tempo-por-profissional/02-spec.md` (aprovada). Decisão: `docs/decisoes/0006-servico-exclusivo-de-barbeiro.md` (rascunho em `04-decisao-rascunho.md`).
Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa: até 1 dia, pare ao terminar. Ordem: T1 e T2 (backend, independentes), T3 depende de T2, T4 independe de T2/T3, T5 por último.

Comandos de pronto (backend): `cd backend && vendor/bin/pint --test && php artisan test`
Comandos de pronto (frontend): `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`

## T1 — Regras do agendamento e da equipe (backend, ~1 dia) · ✅ (15/12, 41e6015)
Status: ✅
ACs literais:
- AC1: Dado VIP ligado só ao Rafael e Ana ligada ao Corte, quando `GET public/{slug}/staff?service_ids[]=<VIP>`, então só o Rafael vem.
- AC2: Dado o mesmo cenário com Ana livre e menos carregada, quando `POST booking-requests` do VIP sem `staff_id`, então o pedido grava `staff_id` do Rafael e `price_in_cents` 8000.
- AC3: Dado Ana livre às 15:00 e Rafael ocupado às 15:00, quando `GET availability?service_ids[]=<VIP>` sem `staff_id`, então 15:00 não é oferecido.
- AC4: Quando `POST booking-requests` do VIP com `staff_id` da Ana, então 409 `STAFF_SERVICE_UNAVAILABLE` e nenhum pedido é gravado.
- AC5: Quando `GET availability?staff_id=<Ana>&service_ids[]=<VIP>`, então 200 e todos os dias vêm sem horários.
- AC6: Dado unidade onde o VIP é feito só pelo Rafael e o Corte por todos, quando a dona convida um barbeiro novo (`CreateStaffInvite`), então ele é ligado ao Corte e não ao VIP.
- AC7: Dado unidade sem nenhum outro barbeiro ativo, quando o primeiro barbeiro é criado (`CreateOwnerStaff`), então é ligado a todos os serviços.
- AC8: Quando a dona envia `PUT team/staff/{id}/services` com `service_ids: []`, então 422 e as ligações existentes seguem iguais.
- AC9 (regressão): Dado serviço feito por todos, o pedido sem `staff_id` continua sorteando por menos atendimentos no dia.
Arquivos (criar/editar):
- `backend/src/Domain/Orchestrator/PublicBooking/Actions/RequestBooking.php` (só `resolveStaffId`, ramo com `staff_id`)
- `backend/src/Domain/Orchestrator/PublicBooking/Actions/ShowAvailability.php` (só o ramo com `staff_id`)
- `backend/src/Domain/Team/Support/SeedStaffSchedule.php` (só `forStaff`)
- `backend/src/Domain/Team/Data/UpdateStaffServicesData.php` (regra `min:1`)
- Testes: `backend/src/Domain/Orchestrator/PublicBooking/Tests/Feature/StaffAgendaTest.php` (casos novos), `backend/src/Domain/Team/Tests/Feature/NewStaffServicesTest.php` (novo), `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffServicesTest.php` (novo)
Não tocar: `StaffServiceCoverage.php`, `PickAnyStaff.php`, `UpdateScheduleSettings.php`, `UpdateStaffServices.php`, migrations, qualquer arquivo de `frontend/`.
Testes exigidos (AAA): AC1 `StaffAgendaTest::test_exclusive_service_lists_only_its_barbers`; AC2 `::test_any_barber_for_exclusive_service_picks_only_among_its_barbers`; AC3 `::test_availability_for_exclusive_service_ignores_other_barbers`; AC4 `::test_booking_with_a_barber_who_does_not_do_the_service_is_refused`; AC5 `::test_availability_of_a_barber_who_does_not_do_the_service_is_empty`; AC6 `NewStaffServicesTest::test_new_barber_skips_exclusive_services`; AC7 `::test_first_barber_gets_every_service`; AC8 `StaffServicesTest::test_empty_list_is_refused`; AC9 `StaffAgendaTest::test_any_barber_goes_to_the_free_barber_with_fewer_bookings_that_day` (existente, sem alterar). `QueryBudgetTest` (`:112-132`) segue verde.
Regra de `forStaff`: com outro barbeiro ativo da unidade que tenha ao menos uma ligação, liga o novo só aos serviços que todos esses barbeiros fazem; senão liga a todos (como hoje).
Gates: G1, G2, G4 (n.a., sem dependência), G5, G6 (isolamento: leitura sempre partindo de `Staff` escopado), G7 (rota pública tocada: k6 `loadtest/public.js`), G9, G10.

## T2 — API da tela do serviço (backend, ~1 dia) · ✅ (16/12, 5532051)
Status: ✅
ACs literais:
- AC10: Dona chama `GET team/service-staff` e recebe os barbeiros ativos da unidade, cada um com `staff_id`, `name` e `service_ids` (lista de ids dos serviços que faz).
- AC11: Dona chama `PUT team/service-staff/{serviceId}` com `{"staff_ids":[<Rafael>]}`, então 200 com `{service_id, staff_ids:[<Rafael>]}`; as ligações dos outros barbeiros ativos com esse serviço somem e as ligações deles com os demais serviços ficam.
- AC12: Depois do AC11, `GET public/{slug}/staff?service_ids[]=<serviceId>` lista só o Rafael (sem esperar cache).
- AC13: `PUT` com `staff_ids: []` devolve 422 e nada muda.
- AC14: `PUT` que deixaria um barbeiro ativo sem nenhum serviço devolve 422 (chave `staff_ids`) e nada muda.
- AC15: `PUT` repetido com os mesmos dados não duplica linhas; barbeiro inativo mantém as próprias ligações.
- AC16 (isolamento): Dona do tenant A usa `staff_id` do tenant B no `PUT`: 404 `STAFF_NOT_FOUND`, nada gravado no B; usa `serviceId` do B: 404; `GET team/service-staff` não traz barbeiros do B.
- AC17: Barbeiro (não dona) recebe 403 `OWNER_REQUIRED` nos dois endpoints.
- AC18: `GET team/service-staff` faz o mesmo número de consultas com 1 ou 5 barbeiros.
Arquivos (criar):
- `backend/src/Domain/Team/Actions/ListStaffWithServiceIds.php`, `backend/src/Domain/Team/Actions/UpdateServiceStaff.php`
- `backend/src/Domain/Team/Data/StaffServicesData.php`, `UpdateServiceStaffData.php`, `ServiceStaffData.php`
- `backend/src/Domain/Orchestrator/ServiceStaff/Actions/ManageServiceStaff.php`, `Controllers/ServiceStaffController.php`, `Routes/api.php` (confira como as rotas de `Orchestrator/StaffSchedule/Routes/api.php` são carregadas e siga o mesmo padrão)
- Testes: `backend/src/Domain/Orchestrator/ServiceStaff/Tests/Feature/ServiceStaffTest.php`; caso novo em `backend/tests/Feature/QueryBudgetTest.php`
Não tocar: `StaffServiceCoverage.php`, `UpdateStaffServices.php`, `ManageStaffSchedule.php`, `Settings/*` (use só `ShowService` já existente), `frontend/`, migrations.
Testes exigidos (AAA): AC10 `ServiceStaffTest::test_owner_lists_active_barbers_with_their_services`; AC11 `::test_owner_sets_who_does_a_service`; AC12 `::test_public_staff_reflects_the_change_at_once`; AC13 `::test_empty_list_is_refused`; AC14 `::test_it_never_leaves_an_active_barber_without_services`; AC15 `::test_saving_twice_is_idempotent_and_keeps_inactive_barbers`; AC16 `::test_other_tenant_staff_and_service_are_not_found`; AC17 `::test_non_owner_is_rejected`; AC18 `QueryBudgetTest::test_service_staff_list_takes_the_same_queries_whatever_the_team_size`. `ArchitectureTest` verde.
Gates: G1, G2, G4 (n.a.), G5, G6 (isolamento AC16; sem cache a invalidar, ver spec seção 1), G7 (endpoint novo entra no `QueryBudgetTest`), G9, G10.

## T3 — Tela do serviço (frontend, ~1 dia; depois de T2) · ✅ (16/12, b8ef1f5)
Status: ✅
ACs literais:
- AC19: Na aba Agenda, serviço salvo (id numérico) em unidade com 2 ou mais barbeiros ativos mostra "Quem faz este serviço" com um interruptor por barbeiro, ligado conforme `GET team/service-staff`.
- AC20: Serviço novo (id com prefixo `new-`) mostra o aviso "Salve a agenda para escolher os barbeiros" e nenhum interruptor.
- AC21: Unidade com 1 barbeiro ativo não mostra o bloco; o `OnboardingView` segue sem ele.
- AC22: Tocar nos interruptores habilita "Salvar barbeiros"; clicar envia `PUT team/service-staff/{id}` com `{staff_ids}` e mostra "Barbeiros salvos"; o botão da barra de salvar da Agenda não é usado.
- AC23: Com nenhum interruptor ligado, "Salvar barbeiros" fica desabilitado e a dica "Ligue pelo menos um barbeiro" aparece.
- AC24: Resposta 422 (barbeiro ficaria sem serviço) mostra o erro no bloco e mantém as escolhas; falha de rede mostra erro e não perde as escolhas; carregando mostra estado de espera.
- AC25: A linha do serviço mostra o resumo "Todos os barbeiros" quando todos o fazem e "Só Rafael" / "Rafael e Ana" nos demais casos.
- AC26: Todo texto novo vem de `frontend/src/i18n/pt-BR.ts`.
Arquivos (criar/editar):
- criar `frontend/src/Domain/Settings/ServiceStaffPicker.vue`, `frontend/src/Domain/Settings/serviceStaff.api.ts`, `frontend/src/Domain/Settings/__tests__/ServiceStaffPicker.test.ts`
- editar `frontend/src/Domain/Settings/ServiceRow.vue` (só um `<slot />` ao fim do card), `frontend/src/Domain/Settings/ScheduleSettingsTab.vue`, `frontend/src/i18n/pt-BR.ts`, `frontend/src/Domain/Settings/__tests__/fakeSettingsApi.ts` (rotas do fake)
Não tocar: `backend/`, `OnboardingView.vue`, `components/ui/*` (nenhum componente do DS novo), `Domain/Team/*`, `Domain/Schedule/*`.
Testes exigidos (AAA, `ServiceStaffPicker.test.ts`): AC19 `shows one switch per active barber, on for those who do the service`; AC20 `a new service asks to save first`; AC21 `a unit with one barber shows no block`; AC22 `saves the chosen barbers with its own request`; AC23 `at least one barber must stay on`; AC24 `shows the error and keeps the choices` e `shows a loading state`; AC25 `summarises who does the service`; AC26 typecheck + grep de texto solto nos `.vue` do diff.
Gates: G1 (n.a., sem PHP), G3, G5, G6 (i18n), G8 (smoke: dona em 375 px e desktop), G9, G10.

## T4 — Link da bio (frontend, ~0,5 dia) · ✅ (16/12, 9bfdbc1)
Status: ✅
ACs literais:
- AC27: Ao escolher um serviço feito por um só barbeiro, o seletor mostra só esse barbeiro, já selecionado, sem "Qualquer um"; os horários e o pedido saem com o `staff_id` dele.
- AC28: Ao escolher um serviço feito por 2 ou mais, "Qualquer um" aparece e fica escolhido, e o pedido sai sem `staff_id`.
- AC29: Se a seleção do barbeiro foi automática (AC27) e o cliente tira o serviço exclusivo, a escolha volta a "Qualquer um"; se o cliente escolheu o barbeiro com a mão e ele ainda faz os serviços, a escolha fica.
- AC30: Falha ao carregar a lista de barbeiros mantém o comportamento de hoje (`BookingModal.vue:132-133`) e não seleciona ninguém sozinho.
- AC31: O cartão do serviço e o total mostram o preço do serviço (ex.: R$ 80,00 no VIP) e o seletor de barbeiros não mostra preço.
- AC32: Se o servidor responde 409 `STAFF_SERVICE_UNAVAILABLE` no envio, a mensagem de erro existente é mostrada (`useApiErrors.ts:42`) e a lista de barbeiros é recarregada.
Nota (2026-12-08): a decisão 0013 (`docs/planos/escolha-do-barbeiro/03-tarefas.md`, T4) reescreve o `StaffPicker.vue` em cards com foto (`StaffCard.vue`); se ela já estiver aplicada, a prop `showAny` entra no componente novo e esconde o card "Qualquer um".
Arquivos (editar): `frontend/src/Domain/Schedule/BookingModal.vue`, `frontend/src/Domain/Schedule/StaffPicker.vue` (prop `showAny`, padrão `true`), `frontend/src/Domain/Schedule/__tests__/BookingModalStaff.test.ts`. Lógica de seleção automática em função pura testável (R6 da spec); se criar arquivo para ela, `frontend/src/Domain/Schedule/staffSelection.ts` e seu teste.
Não tocar: `backend/`, `Domain/Settings/*`, `Domain/Team/*`, `booking.api.ts` e `PublicStaff` (sem campo de preço), `components/ui/*`.
Testes exigidos (AAA, `BookingModalStaff.test.ts`): AC27 `a service with one barber goes straight to him`; AC28 `a service with several barbers keeps "Qualquer um"`; AC29 `automatic choice goes back to "any" when the exclusive service is removed` e `a manual choice stays`; AC30 `a failed staff list selects nobody`; AC31 `the price shown is the service's and the picker shows none`; AC32 `shows the error and reloads the barbers when the barber stopped doing the service`. Casos existentes (`:84-153`) passam sem alteração.
Gates: G3, G5, G6 (i18n, sem texto novo esperado), G7 (página pública tocada: Lighthouse celular ≥ 90 e CLS ≤ 0,1; o seletor mantém a altura), G8, G9, G10.

## T5 — Fechamento: smoke e gates (orquestrador, ~0,5 dia) · ✅ (16/12, gates; AC34 com o dono)
Status: ✅ (AC34 smoke com o dono)
ACs literais:
- AC33: `ArchitectureTest` e `QueryBudgetTest` seguem verdes.
- AC34: No navegador, dona cria "Corte VIP com Rafael" R$ 80 e liga só o Rafael; o link da bio mostra o serviço, leva ao Rafael já selecionado, agenda por R$ 80; a lista do Corte (R$ 65) continua com todos.
Arquivos: nenhum de código. Escreve `docs/planos/preco-e-tempo-por-profissional/06-gates-tarefa-5.md`.
Não tocar: código.
Testes exigidos: suíte completa de backend e frontend (comandos de pronto); passos do AC34 com resultado anotado (G8, logins do `make seed`: `dona@cortefino.app`).
Gates: G1 a G10 sobre o conjunto do módulo; G7 com k6 se a stack estiver de pé, senão "fechada com ressalva".
