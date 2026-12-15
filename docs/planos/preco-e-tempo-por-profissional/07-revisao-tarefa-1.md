# Revisão independente - tarefa 1 (G5, G6, G10)

Caminho dos testes: `backend/src/Domain/...`. Revisão por leitura do diff `origin/main` e do código; testes não foram reexecutados (usei as saídas dos gates recebidas: 637 testes OK).

## ACs (G5)

| AC | Teste (arquivo › método) | Prova? |
|---|---|---|
| AC1 | Orchestrator/PublicBooking/Tests/Feature/StaffAgendaTest.php › test_exclusive_service_lists_only_its_barbers | ✅ GET staff com service_ids do VIP, 1 item, id = Rafael |
| AC2 | StaffAgendaTest › test_any_barber_for_exclusive_service_picks_only_among_its_barbers | ✅ Rafael com 3 pedidos, Ana livre; grava staff_id Rafael e 8000 |
| AC3 | StaffAgendaTest › test_availability_for_exclusive_service_ignores_other_barbers | ✅ 15:00 ausente, 10:00 presente (sem a correção Ana ofereceria 15:00) |
| AC4 | StaffAgendaTest › test_booking_with_a_barber_who_does_not_do_the_service_is_refused | ✅ 409, code STAFF_SERVICE_UNAVAILABLE, `booking_requests` count 0 |
| AC5 | StaffAgendaTest › test_availability_of_a_barber_who_does_not_do_the_service_is_empty | ✅ 200, days não vazio, todos `times` = [] |
| AC6 | Team/Tests/Feature/NewStaffServicesTest.php › test_new_barber_skips_exclusive_services | ✅ via CreateStaffInvite: Corte ligado, VIP não |
| AC7 | NewStaffServicesTest › test_first_barber_gets_every_service | ✅ (o "Act" é só ler o staff criado por `barbershop()` -> CreateOwnerStaff; fraco em forma, prova o comportamento) |
| AC8 | Orchestrator/StaffSchedule/Tests/Feature/StaffServicesTest.php › test_empty_list_is_refused | ✅ 422 e ligações iguais (com `assertNotEmpty($before)`) |
| AC9 | StaffAgendaTest › test_any_barber_goes_to_the_free_barber_with_fewer_bookings_that_day | ✅ existente, não alterado no diff |

Contagem: 9 ✅ / 0 ❌.

## Fronteiras e regra
- Orchestrator (RequestBooking.php:45,48,140-142; ShowAvailability.php:24,49) usa `Domain\Team\Support\StaffServiceCoverage` e `Domain\Team\Exceptions\StaffServiceUnavailableException`, já usados por outras Actions de Orchestrator (ReassignAppointment.php:20, MoveStaff.php:37). Sem violação nova.
- 409/código: StaffServiceUnavailableException.php (getHttpStatus 409, código `STAFF_SERVICE_UNAVAILABLE`). A ordem em RequestBooking.php:139-142 (findStaff escopado, depois cobertura, depois slot) grava nada antes do throw.
- Arquivos: os 7 do diff são exatamente os permitidos; nenhum "Não tocar" alterado.
- Regra de `forStaff` (SeedStaffSchedule.php:59-75): ramo literal OK (outros ativos do tenant, com ao menos uma ligação, via join; interseção). Sem outro ativo com ligação, todos (SeedStaffSchedule.php:70-72). Escopo: `services.tenant_id` (:56) e `staff.tenant_id` (:63).

## Achados

### IMPORTANTE
1. `backend/src/Domain/Team/Support/SeedStaffSchedule.php:60-66` - leitura nova por tenant (barbeiros ativos da unidade, via `DB::table` cru) sem teste que tente incluir um barbeiro de outra unidade/tenant. Deveria ter teste: tenant B com barbeiro que faz só um serviço, convite no tenant A não é afetado pela interseção (G6, gates.md:20; spec do plano "leitura sempre partindo de Staff escopado"). O filtro `staff.tenant_id` está correto no código, mas nada o protege de regressão; hoje removê-lo manteria todos os testes verdes. Em `DB::table` não há global scope de tenant, então o `where` é a única barreira.

### MENOR
1. `SeedStaffSchedule.php:73-74` - vai além da regra literal: se a interseção é vazia, liga a todos os serviços (a regra literal ligaria a nenhum). Seguro (ausência de ligação já significa "faz tudo", StaffServiceCoverage.php:34, e evita barbeiro sem serviço), mas é decisão não escrita no plano e sem teste. Registrar na regra ou cobrir com teste.
2. `SeedStaffSchedule.php` também é chamado em AcceptOwnershipTransfer.php:129 (ex-dona mantida como barbeira): agora recebe só a interseção, não todos. Efeito colateral coerente com a regra, sem teste e fora dos ACs; avisar a dona/registrar na decisão.
3. `ShowAvailability.php:48-49` - `staff_id` de outra unidade passa por `StaffServiceCoverage::filter` sem teste cross-tenant (StaffService não tem scope). Sem vazamento novo (serviços são do tenant atual, então ligações de outro tenant nunca cobrem; o comportamento anterior para staff sem ligações é mantido), mas falta teste de isolamento do ramo.
4. G7 (06-gates-tarefa-1-g7.md): ramo com `staff_id` não está no QueryBudgetTest (lacuna já registrada) e k6 `n.a.` com rota pública tocada: pela regra de gates.md:21 a tarefa fecha "com ressalva" com o comando k6 pendente no `00-status.md`.
5. `NewStaffServicesTest.php:30-34` - Arrange cria a Ana com `forStaff` e apaga o vínculo para simular exclusivo; funciona, mas acopla o teste à própria função testada. Aceitável.

Contagem: CRITICAL 0, IMPORTANTE 1, MENOR 5.

## Gates desta revisão
- G5: ✅ (9/9)
- G6: ❌ (achado IMPORTANTE 1: falta teste de isolamento da leitura nova em `forStaff`; sem rota pública nova, sem cache a invalidar, sem texto de UI)
- G10: ❌ (há IMPORTANTE confirmado, vira tarefa de correção)

## Veredito: REPROVADA

Correção pedida: um teste em `NewStaffServicesTest` com outro tenant (barbeiro do tenant B com vínculos diferentes não altera as ligações do novo barbeiro do tenant A). Os MENOR 1-2 podem virar uma linha na decisão.
