# Serviço exclusivo de barbeiro — spec
Status: aprovada   Data: 2026-12-05

Pasta mantida como `preco-e-tempo-por-profissional/` (o caminho já está referenciado em `docs/planos/_registros/decisoes.md:19`). Prazo do projeto: 2027-03-31. Esforço deste módulo: ~3,5 dias (T1 a T5 em `03-tarefas.md`).

Decisão do dono (2026-12-05, `docs/planos/_registros/decisoes.md:15-19`): "Não existe corte onde cada barbeiro cobra um valor diferente, todos são iguais, valor que a dona define. Quando é corte especial aí vai estar escrito em um novo tipo 'Corte vip com Fulano' valor tanto." Exemplo: corte geral R$ 65; "Corte VIP com Rafael" R$ 80, que só o Rafael faz. D2 = A: o preço do barbeiro aparece só no agendamento (no especial, é o preço do próprio serviço).

## 1. Problema e público
Problema: a dona quer um serviço especial (ex.: "Corte VIP com Rafael", R$ 80) que só alguns barbeiros fazem, ao lado do corte geral (R$ 65) que todos fazem. O serviço é comum: nome, preço e duração definidos pela dona, um valor só (`backend/src/Domain/Settings/Models/Service.php`, `price_in_cents`, `duration_minutes`). O que o torna "exclusivo" é a lista de barbeiros que o fazem, e essa lista já existe na tabela `staff_services`, mas a dona só a edita pela tela do barbeiro, nunca pela tela do serviço (F27), e o agendamento tem furos que deixam o exclusivo vazar (seção "Furos" abaixo).

Público:
- Dona (owner): cria o serviço "Corte VIP com Rafael" na Agenda e marca quais barbeiros o fazem, na própria tela do serviço.
- Cliente do link da bio: escolhe o serviço, vê o barbeiro que o faz já selecionado e agenda pelo preço do serviço.
- Barbeiro sozinho: nada muda (o bloco não aparece com menos de 2 barbeiros ativos).

### O que já atende (verificado no código)
| Necessidade | Onde já existe |
|---|---|
| Ligação serviço × barbeiro | tabela `staff_services` com `unique(staff_id, service_id)` (`backend/database/migrations/2026_11_20_140000_create_staff_schedule_and_booking_staff.php:14-21`); model `backend/src/Domain/Team/Models/StaffService.php:12-14` |
| Dona edita serviços de UM barbeiro | `UpdateStaffServices.php:17-31` (apaga e recria as linhas do barbeiro), `ManageStaffSchedule.php:68-75` (só dona, `:101-108`), rota `team/staff/{id}/services` (`Orchestrator/StaffSchedule/Routes/api.php:11-12`), tela `frontend/src/Domain/Team/StaffServicesSection.vue:12-14` |
| Barbeiros elegíveis = quem faz todos os serviços pedidos | `Team/Support/StaffServiceCoverage.php:17-36`; usado por `ListPublicStaff.php:25-31`, `ListActiveStaffForServices.php:20-22`, `ReassignAppointment.php:54-56` |
| Lista pública de barbeiros filtrada pelo serviço | `GET public/{slug}/staff?service_ids[]=` (`PublicBookingController.php:26`); teste `StaffAgendaTest.php:163-178` |
| "Qualquer um" sorteia só entre elegíveis | `RequestBooking.php:142-147` (candidatos de `ListActiveStaffForServices`), critério em `PickAnyStaff.php:15-21` (menos atendimentos no dia, menor folga, menor id; não considera preço) |
| Horários sem `staff_id` = união dos elegíveis | `ShowAvailability.php:43-45`, `:55-78` |
| Preço e duração são os do serviço, para qualquer barbeiro | `AvailableTimes::services` usado em `RequestBooking.php:80,101,107` e `ShowAvailability.php:41,73`; a lista pública de serviços vem de `ShowBookingOptions.php:33-38` com `id, name, duration, price` |
| Receita e comissão pelo preço congelado do pedido | `RequestBooking.php:107` (grava `price_in_cents`); o preço do serviço especial já é o do próprio serviço, então nada muda |
| Modal busca os elegíveis ao escolher serviço e solta o barbeiro que não faz | `frontend/src/Domain/Schedule/BookingModal.vue:121-137` (reset em `:131`), `watch` em `:186-192`; teste `BookingModalStaff.test.ts:139` |
| Seletor só com 2 ou mais barbeiros ativos | `BookingModal.vue:115` |
| Serviço novo nasce ligado a todos os barbeiros | `UpdateScheduleSettings.php:91,99-120` |
| Cache público não guarda barbeiros | `ListPublicStaff.php:21-24` consulta o banco; `ShowBookingOptions.php:33-48` (cache) só tem serviços e horários. Mudar a lista de barbeiros do serviço não exige `PublicSettingsCache::forget()` |
| Troca de barbeiro pela dona respeita quem faz o serviço | `ReassignAppointment.php:54-56` |

### Furos (o que falta)
| # | Furo | Evidência |
|---|---|---|
| F1 | Tela do serviço não mostra nem edita barbeiros (F27) | `frontend/src/Domain/Settings/ServiceRow.vue:9-13,47-101` (nome, duração, preço, custo); `ScheduleSettingsTab.vue:62-70`; só há rotas por barbeiro (`Orchestrator/StaffSchedule/Routes/api.php:8-16`) |
| F2 | Pedido com `staff_id` explícito não confere se o barbeiro faz o serviço: um cliente (ou página aberta antes da dona restringir) agenda "Corte VIP" com outro barbeiro | `RequestBooking.php:135-140` e `candidate` `:151-197` não chamam `StaffServiceCoverage`; `ShowAvailability.php:43-44` idem |
| F3 | Barbeiro novo entra em todos os serviços, inclusive no exclusivo | `SeedStaffSchedule.php:32-44`, chamado por `CreateStaffInvite.php:40` e `CreateOwnerStaff.php:40` |
| F4 | Barbeiro sem nenhuma ligação "faz tudo" (inclusive o exclusivo); a API aceita salvar lista vazia; o texto da tela diz o contrário | `StaffServiceCoverage.php:9,34` (sem linha = mantido); `UpdateStaffServicesData.php:17-25` (sem `min`); `frontend/src/i18n/pt-BR.ts:1031` ("sem serviço, o barbeiro some do agendamento"). A tela já bloqueia o salvar vazio (`StaffAgendaView.vue:34`), a API não |
| F5 | Com um só barbeiro elegível, o seletor ainda oferece "Qualquer um" ao lado dele e não o pré-seleciona | `StaffPicker.vue:30-40` (chip "Qualquer um" sempre), `BookingModal.vue:98` (`staffId` nulo por padrão) |

Achado fora do MVP: `UpdateStaffServices.php:23-28` cria a ligação com qualquer `service_id` inteiro, sem conferir se o serviço é da unidade (a FK só garante que existe, migration `:16-17`). Se é explorável: não verificado.

## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza (F27) | Cadastros > Serviços > Editar > aba "Associar Profissional", edita as mesmas informações pelo lápis; "útil para alterar valores de UM serviço" | Associação feita a partir do serviço | não verificado | `01-concorrencia.md` linha F27 (p.5-6) |

F25 (tempo por profissional) e F26 (valor por profissional) deixaram de ser objetivo: ver "Fora do produto, decisão do dono".

Diferencial do linkcut: o especial é um serviço próprio com preço visível e honesto para o cliente ("Corte VIP com Rafael" R$ 80), sem preço escondido por barbeiro; o cliente cai direto no barbeiro certo. Fonte: seção 1 e decisão do dono.

## 3. Escopo
MVP (só o que falta):
1. Escolher os barbeiros na tela do serviço (F27): bloco "Quem faz este serviço" no serviço salvo, com um interruptor por barbeiro ativo, salvando por endpoint próprio (T2, T3).
2. Agendamento recusa barbeiro que não faz o serviço: `staff_id` explícito sem cobertura devolve 409 `STAFF_SERVICE_UNAVAILABLE` no pedido e horários vazios na disponibilidade (T1).
3. Barbeiro novo não entra nos serviços exclusivos (T1).
4. API não aceita deixar barbeiro ativo sem nenhum serviço (fecha o furo do "faz tudo") (T1, T2).
5. No link da bio, serviço com um só barbeiro leva direto a ele: seletor mostra só esse barbeiro, já selecionado, sem "Qualquer um"; com 2 ou mais, "Qualquer um" sorteia só entre eles (T4; o sorteio entre elegíveis já existe, ganha teste de regressão em T1).
6. Identificação do exclusivo na página pública: pelo próprio nome do serviço ("Corte VIP com Rafael"), como o dono decidiu; sem campo, selo ou preço novo por barbeiro (nenhuma tarefa de código além do teste que garante o preço do serviço).

Fora do MVP:
- Selo "só com Rafael" calculado na lista pública de serviços (exigiria mexer no cache `booking-options`).
- Aviso ou migração de atendimentos já agendados quando a dona tira um barbeiro de um serviço (o pedido existente segue; `ReassignAppointment` continua para a troca manual).
- Criar o serviço já com a lista de barbeiros (hoje: salva a Agenda, depois restringe; entre os dois passos o serviço vale para todos, `UpdateScheduleSettings.php:91`).
- Validar na API de equipe que `service_ids` são da unidade (achado acima).
- Mudar a regra de `StaffServiceCoverage.php:34` (sem linha = faz tudo); só se impede chegar nesse estado.

Fora do produto, decisão do dono (2026-12-05):
- F25: tempo do serviço por profissional.
- F26: valor do serviço por profissional.
- Qualquer coluna de preço ou duração em `staff_services`; qualquer custo ou comissão por barbeiro nesta frente.

## 4. Critérios de aceite
Convenção: "elegível" = barbeiro ativo que faz todos os serviços pedidos (`StaffServiceCoverage`); "VIP" = serviço "Corte VIP com Rafael", R$ 80, só do Rafael; "Corte" = serviço feito por todos.

T1, regras do agendamento e da equipe
- AC1: Dado VIP ligado só ao Rafael e Ana ligada ao Corte, quando `GET public/{slug}/staff?service_ids[]=<VIP>`, então só o Rafael vem. Teste: `Domain/Orchestrator/PublicBooking/Tests/Feature/StaffAgendaTest::test_exclusive_service_lists_only_its_barbers`.
- AC2: Dado o mesmo cenário com Ana livre e menos carregada, quando `POST booking-requests` do VIP sem `staff_id`, então o pedido grava `staff_id` do Rafael e `price_in_cents` 8000. Teste: `StaffAgendaTest::test_any_barber_for_exclusive_service_picks_only_among_its_barbers`.
- AC3: Dado Ana livre às 15:00 e Rafael ocupado às 15:00, quando `GET availability?service_ids[]=<VIP>` sem `staff_id`, então 15:00 não é oferecido. Teste: `StaffAgendaTest::test_availability_for_exclusive_service_ignores_other_barbers`.
- AC4: Quando `POST booking-requests` do VIP com `staff_id` da Ana, então 409 `STAFF_SERVICE_UNAVAILABLE` e nenhum pedido é gravado. Teste: `StaffAgendaTest::test_booking_with_a_barber_who_does_not_do_the_service_is_refused`.
- AC5: Quando `GET availability?staff_id=<Ana>&service_ids[]=<VIP>`, então 200 e todos os dias vêm sem horários. Teste: `StaffAgendaTest::test_availability_of_a_barber_who_does_not_do_the_service_is_empty`.
- AC6: Dado unidade onde o VIP é feito só pelo Rafael e o Corte por todos, quando a dona convida um barbeiro novo (`CreateStaffInvite`), então ele é ligado ao Corte e não ao VIP. Teste: `Domain/Team/Tests/Feature/NewStaffServicesTest::test_new_barber_skips_exclusive_services`.
- AC7: Dado unidade sem nenhum outro barbeiro ativo, quando o primeiro barbeiro é criado (`CreateOwnerStaff`), então é ligado a todos os serviços. Teste: `NewStaffServicesTest::test_first_barber_gets_every_service`.
- AC8: Quando a dona envia `PUT team/staff/{id}/services` com `service_ids: []`, então 422 e as ligações existentes seguem iguais. Teste: `Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffServicesTest::test_empty_list_is_refused`.
- AC9 (regressão): Dado serviço feito por todos, o pedido sem `staff_id` continua sorteando por menos atendimentos no dia. Teste: `StaffAgendaTest::test_any_barber_goes_to_the_free_barber_with_fewer_bookings_that_day` (já existe, passa sem alteração).

T2, API da tela do serviço (dona)
- AC10: Dona chama `GET team/service-staff` e recebe os barbeiros ativos da unidade, cada um com `staff_id`, `name` e `service_ids` (lista de ids dos serviços que faz). Teste: `Domain/Orchestrator/ServiceStaff/Tests/Feature/ServiceStaffTest::test_owner_lists_active_barbers_with_their_services`.
- AC11: Dona chama `PUT team/service-staff/{serviceId}` com `{"staff_ids":[<Rafael>]}`, então 200 com `{service_id, staff_ids:[<Rafael>]}`; as ligações dos outros barbeiros ativos com esse serviço somem e as ligações deles com os demais serviços ficam. Teste: `ServiceStaffTest::test_owner_sets_who_does_a_service`.
- AC12: Depois do AC11, `GET public/{slug}/staff?service_ids[]=<serviceId>` lista só o Rafael (sem esperar cache). Teste: `ServiceStaffTest::test_public_staff_reflects_the_change_at_once`.
- AC13: `PUT` com `staff_ids: []` devolve 422 e nada muda. Teste: `ServiceStaffTest::test_empty_list_is_refused`.
- AC14: `PUT` que deixaria um barbeiro ativo sem nenhum serviço devolve 422 (chave `staff_ids`) e nada muda. Teste: `ServiceStaffTest::test_it_never_leaves_an_active_barber_without_services`.
- AC15: `PUT` repetido com os mesmos dados não duplica linhas; barbeiro inativo mantém as próprias ligações. Teste: `ServiceStaffTest::test_saving_twice_is_idempotent_and_keeps_inactive_barbers`.
- AC16 (isolamento): Dona do tenant A usa `staff_id` do tenant B no `PUT`: 404 `STAFF_NOT_FOUND`, nada gravado no B; usa `serviceId` do B: 404; `GET team/service-staff` não traz barbeiros do B. Teste: `ServiceStaffTest::test_other_tenant_staff_and_service_are_not_found` (padrão `CurrentTenant::run` de `StaffAgendaTest.php:169`).
- AC17: Barbeiro (não dona) recebe 403 `OWNER_REQUIRED` nos dois endpoints. Teste: `ServiceStaffTest::test_non_owner_is_rejected`.
- AC18 (consultas): `GET team/service-staff` faz o mesmo número de consultas com 1 ou 5 barbeiros. Teste: `backend/tests/Feature/QueryBudgetTest::test_service_staff_list_takes_the_same_queries_whatever_the_team_size`.

T3, tela do serviço (Agenda)
- AC19: Na aba Agenda, serviço salvo (id numérico) em unidade com 2 ou mais barbeiros ativos mostra "Quem faz este serviço" com um interruptor por barbeiro, ligado conforme `GET team/service-staff`. Teste: `frontend/src/Domain/Settings/__tests__/ServiceStaffPicker.test.ts › shows one switch per active barber, on for those who do the service`.
- AC20: Serviço novo (id com prefixo `new-`, `settings.model.ts:49`) mostra o aviso "Salve a agenda para escolher os barbeiros" e nenhum interruptor. Teste: mesmo arquivo, `a new service asks to save first`.
- AC21: Unidade com 1 barbeiro ativo não mostra o bloco; o `OnboardingView` segue sem ele. Teste: mesmo arquivo, `a unit with one barber shows no block`.
- AC22: Tocar nos interruptores habilita "Salvar barbeiros"; clicar envia `PUT team/service-staff/{id}` com `{staff_ids}` e mostra "Barbeiros salvos"; o botão da barra de salvar da Agenda não é usado. Teste: mesmo arquivo, `saves the chosen barbers with its own request`.
- AC23: Com nenhum interruptor ligado, "Salvar barbeiros" fica desabilitado e a dica "Ligue pelo menos um barbeiro" aparece. Teste: mesmo arquivo, `at least one barber must stay on`.
- AC24: Resposta 422 (barbeiro ficaria sem serviço) mostra o erro no bloco e mantém as escolhas; falha de rede mostra erro e não perde as escolhas; carregando mostra estado de espera. Teste: mesmo arquivo, `shows the error and keeps the choices`, `shows a loading state`.
- AC25: A linha do serviço mostra o resumo "Todos os barbeiros" quando todos o fazem e "Só Rafael" / "Rafael e Ana" nos demais casos. Teste: mesmo arquivo, `summarises who does the service`.
- AC26: Todo texto novo vem de `frontend/src/i18n/pt-BR.ts`. Teste: `npm run typecheck` e grep por texto solto nos `.vue` do diff (G6).

T4, link da bio
- AC27: Ao escolher um serviço feito por um só barbeiro, o seletor mostra só esse barbeiro, já selecionado, sem "Qualquer um"; os horários e o pedido saem com o `staff_id` dele. Teste: `frontend/src/Domain/Schedule/__tests__/BookingModalStaff.test.ts › a service with one barber goes straight to him`.
- AC28: Ao escolher um serviço feito por 2 ou mais, "Qualquer um" aparece e fica escolhido, e o pedido sai sem `staff_id`. Teste: mesmo arquivo, `a service with several barbers keeps "Qualquer um"`.
- AC29: Se a seleção do barbeiro foi automática (AC27) e o cliente tira o serviço exclusivo, a escolha volta a "Qualquer um"; se o cliente escolheu o barbeiro com a mão e ele ainda faz os serviços, a escolha fica. Teste: mesmo arquivo, `automatic choice goes back to "any" when the exclusive service is removed`, `a manual choice stays`.
- AC30: Falha ao carregar a lista de barbeiros mantém o comportamento de hoje (`BookingModal.vue:132-133`) e não seleciona ninguém sozinho. Teste: mesmo arquivo, `a failed staff list selects nobody`.
- AC31: O cartão do serviço e o total mostram o preço do serviço (ex.: R$ 80,00 no VIP) e o seletor de barbeiros não mostra preço. Teste: mesmo arquivo, `the price shown is the service's and the picker shows none`.
- AC32: Se o servidor responde 409 `STAFF_SERVICE_UNAVAILABLE` no envio (dona mexeu depois que a página abriu), a mensagem de erro existente é mostrada (`useApiErrors.ts:42`) e a lista de barbeiros é recarregada. Teste: mesmo arquivo, `shows the error and reloads the barbers when the barber stopped doing the service`.

Guardas
- AC33: `ArchitectureTest` e `QueryBudgetTest` seguem verdes (gates G2).
- AC34 (smoke G8): No navegador, dona cria "Corte VIP com Rafael" R$ 80 e liga só o Rafael; o link da bio mostra o serviço, leva ao Rafael já selecionado, agenda por R$ 80; a lista do Corte (R$ 65) continua com todos. Evidência no `06-gates-tarefa-5.md`.

## 5. Backend (Laravel, padrão de base-linkcut.md)
Domínios: `Team` (leitura e escrita de `staff_services`), `Orchestrator/ServiceStaff` (novo; cruza Team + Settings: dona, serviço da unidade), `Orchestrator/PublicBooking` (conferir cobertura). `Team` e `Settings` não se importam; fronteiras em `backend/tests/Feature/ArchitectureTest.php`. Sem migration: a tabela não muda.

Actions
- `Team\Actions\ListStaffWithServiceIds` (novo): sem entrada → lista de `StaffServicesData` (barbeiros ativos da unidade, `staff_id`, `name`, `service_ids`), em 2 consultas (staff escopado + `staff_services` por `whereIn staff_id`).
- `Team\Actions\UpdateServiceStaff` (novo): `service_id` (int) + `UpdateServiceStaffData` → `ServiceStaffData`. Dentro de `DB::transaction`: confere que todos os `staff_ids` são de `Staff` escopado (senão `StaffNotFoundException`, 404); calcula as ligações finais dos barbeiros ativos; se algum barbeiro ativo ficaria sem nenhum serviço, `ValidationException::withMessages(['staff_ids' => 'last_service'])` (padrão de `UpdateScheduleSettings.php:129,134`); apaga as linhas dos ativos fora da lista e cria as que faltam. Não toca nas linhas de inativos.
- `Orchestrator\ServiceStaff\Actions\ManageServiceStaff` (novo): métodos `list` e `update`; ambos `ensureOwner` (padrão `ManageStaffSchedule.php:101-108`); `update` confere o serviço com `Settings\Actions\ShowService` (`findOrFail` escopado, 404) antes de chamar `UpdateServiceStaff`.
- `Team\Actions\UpdateStaffServices` (alterar só a validação): a regra vai em `UpdateStaffServicesData::rules()` (`service_ids` com `min:1`); o corpo da Action não muda.
- `Team\Support\SeedStaffSchedule::forStaff` (alterar): quando já há outro barbeiro ativo na unidade com pelo menos uma ligação, só liga o novo barbeiro aos serviços que todos esses barbeiros fazem; sem outro barbeiro (ou só com barbeiros sem ligação), liga a todos como hoje. `attachServiceToAllStaff` e `UpdateScheduleSettings::attachServiceToStaff` não mudam (serviço novo continua nascendo para todos).
- `Orchestrator\PublicBooking\Actions\RequestBooking::resolveStaffId` (alterar): no ramo com `staff_id` (`:135-140`), conferir `StaffServiceCoverage::filter([$staffId], $serviceIds)`; vazio → `StaffServiceUnavailableException`. Fica antes do `candidate`.
- `Orchestrator\PublicBooking\Actions\ShowAvailability::handle` (alterar): com `staff_id` (`:43-44`), se o barbeiro não cobre os serviços, `staffIds = []` (dias sem horários).

Data (Spatie)
- `Team/Data/StaffServicesData`: `staff_id int`, `name string`, `service_ids list<int>`.
- `Team/Data/UpdateServiceStaffData`: `staff_ids` `#[Required, ArrayType, Min(1)]`, itens `integer|min:1|distinct`.
- `Team/Data/ServiceStaffData`: `service_id int`, `staff_ids list<int>`.

Rotas/API (`Orchestrator/ServiceStaff/Routes/api.php`; `auth:api` + `tenant`; sucesso devolve o Data, erro pelo envelope de `bootstrap/app.php`; controller fino)
- `GET team/service-staff` → lista de `StaffServicesData`.
- `PUT team/service-staff/{serviceId}` (`whereNumber`) → `ServiceStaffData`.
- Rotas públicas existentes não mudam de forma; só passam a recusar barbeiro sem cobertura.

Jobs/eventos/filas: nenhum. Cache público: nada a invalidar (a lista de barbeiros não é cacheada, ver seção 1).

Testes (PHPUnit, AAA, dentro de `Domain/<X>/Tests/`): um por AC, conforme a seção 4. Isolamento: AC16. Orçamento de consultas: AC18.

## 6. Frontend (Vue)
Telas/rotas (nenhuma rota nova):
- Aba Agenda: `frontend/src/Domain/Settings/ScheduleSettingsTab.vue:62-70` passa o novo bloco para dentro de cada `ServiceRow` por um slot; `ServiceRow.vue` ganha um `<slot />` ao fim do card (o `OnboardingView.vue:160` não usa o slot e fica igual).
- Link da bio: `frontend/src/Domain/Schedule/BookingModal.vue` (`:115-137`, `:186-193`) e `StaffPicker.vue` (prop nova `showAny`, padrão `true`).

Componentes do DS reutilizados: `ToggleSwitch` (usado em `StaffServicesSection.vue:3`), `BaseButton` (`ScheduleSettingsTab.vue:4`), `http` de `@/http/client` (padrão de `staffSchedule.api.ts:1`).

Componentes novos (de domínio, não do DS; não passam por linkcut-evoluir-design-system):
- `Domain/Settings/ServiceStaffPicker.vue` + `serviceStaff.api.ts` (`fetchServiceStaff`, `saveServiceStaff`) + store ou estado local carregado uma vez por aba (uma chamada `GET team/service-staff` para todos os serviços).

Estados do bloco: vazio (serviço novo: aviso para salvar; unidade com 1 barbeiro: não aparece), carregando, erro (rede e 422), sucesso ("Barbeiros salvos").

Testes (vitest): `ServiceStaffPicker.test.ts` (novo), `BookingModalStaff.test.ts` (casos novos), fake de API em `Settings/__tests__/fakeSettingsApi.ts`. Comandos de `base-linkcut.md`.

## 7. Riscos e decisões
Riscos:
- R1 Entre salvar a Agenda e restringir o serviço, o VIP vale para todos os barbeiros (`UpdateScheduleSettings.php:91`). Mitigação: a tela mostra o bloco logo após salvar; criar já restrito fica fora do MVP.
- R2 Atendimentos já agendados de um barbeiro retirado do serviço seguem no calendário dele (nada é cancelado). A dona usa "passar para outro barbeiro" (`ReassignAppointment`).
- R3 Hipótese técnica registrada (não é preferência de produto): barbeiro ativo sem nenhum serviço passa a ser recusado pela API (AC8, AC14). Motivo: hoje, sem nenhuma linha, ele "faz tudo" (`StaffServiceCoverage.php:34`) e apareceria no serviço exclusivo. Se a dona quiser barbeiro "parado", o caminho é desativá-lo (`active`).
- R4 `SeedStaffSchedule::forStaff` muda o padrão para barbeiro novo; o `QueryBudgetTest.php:119-123` e `StaffAgendaTest.php:322` criam barbeiros com todos os serviços em comum e devem seguir verdes.
- R5 Serviço removido da Agenda é apagado de forma lógica (`UpdateScheduleSettings.php:96`); as ligações ficam. Sem efeito aqui.
- R6 `BookingModal` já é grande; a lógica de seleção automática vai em função pura testável (T4).

Decisões do dono já tomadas e usadas aqui: o especial é um serviço próprio, sem preço por barbeiro, identificado pelo nome (2026-12-05).

Nenhum `[DECIDIR]` aberto.

## 8. Tarefas sugeridas
T1 backend: regras do agendamento e da equipe (AC1-AC9) · T2 backend: API da tela do serviço (AC10-AC18) · T3 frontend: tela do serviço (AC19-AC26) · T4 frontend: link da bio (AC27-AC32) · T5 fechamento: smoke e gates (AC33-AC34). Detalhes em `03-tarefas.md`. Cada uma: pare ao terminar.
