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

## Ciclo 1

Revisão por leitura (código de produção sem mudança; só testes novos). Testes não reexecutados por mim.

### IMPORTANTE do ciclo 0: NÃO resolvido
- `backend/src/Domain/Team/Tests/Feature/NewStaffServicesTest.php:240-257` (`test_barber_of_another_tenant_does_not_change_the_links_of_a_new_barber`) passaria mesmo sem o filtro `staff.tenant_id` (`SeedStaffSchedule.php:60`). Raciocínio: no tenant A só existe Rafael com todos os serviços (`barbershop()`, ScheduleFixtures.php:49-66) e a nova Ana; nenhum serviço é exclusivo. Sem o filtro, `$links` inclui o barbeiro de B com 1 serviço de B (teste :246-249). Ids de `services` são globais e disjuntos entre tenants, então `array_intersect` (SeedStaffSchedule.php:71) dá `[]` e o fallback (:74) devolve `$all`. Com o filtro, Rafael tem tudo e o resultado também é `$all`. Resultado idêntico com ou sem o vazamento; o assert (:256) não distingue. O fallback, que foi o que se acrescentou, mascara o vazamento.
- Correção: no tenant A, criar um serviço exclusivo (só Rafael, como em NewStaffServicesTest.php:196-210) e uma Ana sem ele; manter o barbeiro ativo do tenant B; chamar `forStaff` para um terceiro barbeiro de A e afirmar que o exclusivo NÃO está ligado. Sem o filtro, o ramo vazio devolveria `$all` e o teste falharia. Regra: gates.md:20 (G6, isolamento com teste que falha sem o filtro).

### Testes novos conferidos
- `NewStaffServicesTest.php:259-282` (fallback, interseção vazia): prova. Rafael sem Corte, Ana sem Barba, novo barbeiro recebe todos (:281). Sem o fallback o resultado seria `[]` e o teste falharia. MENOR 1 do ciclo 0 resolvido (assume que o catálogo padrão tem só Corte e Barba; se tiver mais serviços, a interseção deixa de ser vazia; ver MENOR 6).
- `StaffAgendaTest.php:117-133` (`staff_id` de outro tenant na disponibilidade): prova a barreira a jusante. Os vínculos do barbeiro de B são apagados (:123), então `StaffServiceCoverage::filter` (StaffServiceCoverage.php:23-40, "sem vínculo = faz tudo") o deixa passar; ShowAvailability.php:48-49 segue com ele e o teste exige `times` vazio (:130-132); só o escopo de tenant das horas pode zerar isso. MENOR 3 do ciclo 0 resolvido. Ressalva abaixo (MENOR 7).

### Achados
IMPORTANTE (1): acima, `NewStaffServicesTest.php:240-257` não protege `SeedStaffSchedule.php:60`.

MENOR em aberto:
2. `AcceptOwnershipTransfer.php:129` continua recebendo só a interseção via `forStaff`, sem teste nem nota na decisão (inalterado).
4. G7: ramo com `staff_id` fora do QueryBudgetTest e k6 `n.a.` com rota pública tocada: fecha "com ressalva" (gates.md:21), comando k6 pendente no `00-status.md` (inalterado).
5. `NewStaffServicesTest.php:205-207` acopla o Arrange à função testada (aceitável).
6. `NewStaffServicesTest.php:259-282` depende implicitamente de o catálogo padrão ter exatamente 2 serviços; explicitar no Arrange (criar os serviços ou afirmar `count`) para não quebrar ao crescer o seed.
7. `StaffAgendaTest.php:130-132` o `foreach` é vacuoso se `days` vier vazio; acrescentar `assertNotEmpty($response->json('days'))` como em :111.

Contagem do ciclo: CRITICAL 0, IMPORTANTE 1, MENOR 5 (2, 4, 5, 6, 7).

### Gates do ciclo 1
- G5: ✅ (9/9 ACs; sem mudança de comportamento)
- G6: ❌ (IMPORTANTE de isolamento segue sem teste efetivo)
- G10: ❌

### Veredito do ciclo 1: REPROVADA

## Ciclo 2

Só testes mudaram. Rodei `phpunit --filter 'NewStaffServicesTest|StaffAgendaTest|StaffServicesTest'`: OK, 34 testes, 170 asserts.

### IMPORTANTE do ciclo 0/1: RESOLVIDO
- `backend/src/Domain/Team/Tests/Feature/NewStaffServicesTest.php:73-102` (`test_barber_of_another_tenant_does_not_change_the_links_of_a_new_barber`). O tenant A tem o serviço exclusivo VIP (:80-91), ligado só ao Rafael. Ana tem Corte e Barba, sem VIP (:90). O tenant B tem barbeiro ativo com vínculos (`barbershop('outra')`, :76; confirmado em :101).
- Sem o filtro `staff.tenant_id` (`SeedStaffSchedule.php:60`), `$links` incluiria o Rafael de B com os serviços de B. Os ids de `services` são globais e disjuntos, então a interseção em `SeedStaffSchedule.php:71` dá `[]` e o fallback (:74) devolve `$all`, que inclui o VIP. O `assertNotContains($vip, ...)` em :98 falharia.
- Com o filtro, a interseção de Rafael e Ana é Corte e Barba. O VIP fica de fora e os asserts de :98-100 passam. O teste distingue as duas situações.

### MENOR 7 (ciclo 1): RESOLVIDO
- `backend/src/Domain/Orchestrator/PublicBooking/Tests/Feature/StaffAgendaTest.php:277` tem `assertNotEmpty($response->json('days'))` antes do `foreach`. O laço já não é vacuoso.

### Achados do ciclo
- CRITICAL: 0
- IMPORTANTE: 0
- MENOR em aberto (inalterados, nenhum bloqueia):
  - 2: `AcceptOwnershipTransfer.php:129` recebe só a interseção via `forStaff`, sem teste nem nota na decisão.
  - 4: G7 fecha com ressalva (gates.md:21). O ramo com `staff_id` está fora do QueryBudgetTest e o k6 está `n.a.`. O comando k6 está pendente no `00-status.md`.
  - 5: `NewStaffServicesTest.php:205-207` acopla o Arrange à função testada. Aceitável.
  - 6: `NewStaffServicesTest.php:259-282` depende de o catálogo padrão ter só Corte e Barba.

### Gates do ciclo 2
- G5: ✅ (9/9 ACs)
- G6: ✅ (isolamento com teste que falha sem o filtro; sem rota pública nova, cache nem texto de UI)
- G10: ✅ (sem CRITICAL nem IMPORTANTE)

### Veredito do ciclo 2: APROVADA
