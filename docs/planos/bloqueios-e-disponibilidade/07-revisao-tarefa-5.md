# Revisão T5 — Serviço por dia da semana (backend)

Veredito: **CORRIGIR** (1 MAIOR, 3 MENOR). Testes rodados: ServiceWeekdaysTest, ServiceAvailabilityWeekdaysTest, CloneUnitSettingsTest = OK (15 testes, 49 asserts).

G5 ✅ · G6 ❌ (AC29 fraco) · G10 ✅ (fronteiras, inglês, envelope, sem segredo).

## ACs
| AC | Prova | Status |
|---|---|---|
| AC22 | ServiceWeekdaysTest › test_owner_saves_weekdays (PUT, GET /api/settings, banco) | ✅ |
| AC23 | test_null_means_every_day + `$unrestricted` em ServiceAvailabilityWeekdaysTest › test_only_allowed_weekdays_have_times (nulo = igual) | ✅ |
| AC24 | ServiceWeekdaysTest › test_validates_weekdays (7, -1, repetido, vazio, não inteiro) | ✅ |
| AC25 | ServiceAvailabilityWeekdaysTest › test_only_allowed_weekdays_have_times | ✅ |
| AC26 | › test_multi_service_uses_intersection (interseção e vazia) | ✅ |
| AC27 | › test_booking_on_disallowed_weekday_is_rejected (409 SLOT_UNAVAILABLE, 0 criados) | ✅ |
| AC28 | › test_booking_on_allowed_weekday_works | ✅ |
| AC29 | › test_restriction_is_tenant_scoped: passaria sem escopo (ver achado 1) | ❌ |
| AC30 | › test_cache_is_invalidated (cache aquecido, PUT via API, nova leitura) | ✅ |
| AC31 | CloneUnitSettingsTest › test_copies_available_weekdays (Corte copia, Barba nulo) | ✅ |
| AC32 | ServiceWeekdaysTest › test_public_service_has_no_cost | ✅ |

Contagem: 10 ✅ / 1 ❌. Nomes dos testes exigidos: todos presentes.

## Achados
1. **MAIOR** — `backend/src/Domain/Orchestrator/PublicBooking/Tests/Feature/ServiceAvailabilityWeekdaysTest.php:129-143` (AC29, regra G6 tenant). O teste restringe o "Corte" de A e só consulta B. O cache de A nunca é aquecido, e B usa o id do próprio serviço. Sem o global scope de tenant em `Service`, ou com chave de cache compartilhada, B continuaria passando. Deveria aquecer a leitura pública de A (e de B) antes e depois da restrição e afirmar que A fica vazio na segunda e B não muda. Chave atual: `PublicSettingsCache.php:52` (`settings:{tenant}:{part}`), correta, mas sem teste que a proteja.
2. **MENOR** — `backend/src/Domain/Orchestrator/PublicBooking/Actions/ShowAvailability.php:64-66`. `allowsWeekday` é avaliado dentro do laço de barbeiros, para cada barbeiro e dia, e depende só de serviço e dia. Deveria ficar antes do `foreach` (`if (! allows) { $days[] = ...times: []; continue; }`), poupando as consultas de horário e ocupação. Comportamento correto, custo desnecessário (KISS/performance).
3. **MENOR** — Nenhum teste prova que o dia da semana usa o fuso da barbearia. O código usa `TenantClock` (`ShowAvailability.php:48-49`, `RequestBooking.php:160`), então está correto. Mas `freezeMondayMorning` usa 08:00 em São Paulo, que em UTC cai no mesmo dia, e uma regressão para UTC passaria. Sugestão: caso a 23:30 local, quando UTC já é o dia seguinte.
4. **MENOR** — `backend/src/Domain/Orchestrator/PublicBooking/Support/AvailableTimes.php:68-73`. O docblock "intersection; null when none is restricted" descreve `commonWeekdays`, não `allowsWeekday`. Está no método errado.

## Verificado sem achado
- Interseção vazia: `array_intersect` devolve `[]`, `allowsWeekday` dá false em todos os dias (AvailableTimes.php:72-86).
- Agendamento em dia vetado: `candidate()` devolve null, depois `SlotUnavailableException` (RequestBooking.php:164-166, 126-136). Nada é criado, provado pelo `count()` do teste.
- Validação 422: `ServiceInputData.php:35-45` (`Min(1)`, `integer|between:0,6|distinct`).
- Clone: `CloneUnitSettings.php:104`. `PublicServiceData` não tem `cost_in_cents`.
- Invalidação: `UpdateScheduleSettings.php:67` chama `cache->forget()`.
- Não verificado: mutação real do código, para não alterar o repo.

## Ciclo 1

Veredito: **APROVADA** (0 CRITICAL, 0 IMPORTANTE, 0 MENOR). G5 ✅ · G6 ✅ · G10 ✅.

Testes: `ServiceAvailabilityWeekdaysTest`, `ServiceWeekdaysTest`, `CloneUnitSettingsTest` = OK (16 testes, 55 asserts). Com `ArchitectureTest` e `QueryBudgetTest`: OK (19 testes, 75 asserts). A contagem de ACs sobe para 11 ✅ / 0 ❌.

| Achado anterior | Estado | Prova |
|---|---|---|
| 1 MAIOR, AC29 | Resolvido | `ServiceAvailabilityWeekdaysTest.php:133-159` aquece o cache de A (linha 138), lê A e B depois da restrição e afirma A vazio e B intacto. Mutação 1: chave de cache sem tenant em `PublicSettingsCache.php:52`, e o teste falha com `ErrorException: Undefined array key "2026-10-19"`. Mutação 2: `static::addGlobalScope(...)` removido de `BelongsToTenant.php:22`, e o teste falha em `ServiceAvailabilityWeekdaysTest.php:147` (`assertNotEmpty`). |
| 2 MENOR, `allowsWeekday` no laço | Resolvido | `ShowAvailability.php:62-67` agora fica antes do `foreach` e devolve `times: []`. O comportamento é o mesmo e os testes de AC25 e AC26 continuam verdes. |
| 3 MENOR, fuso | Resolvido | `test_weekday_uses_the_barbershop_timezone` (Auckland, 20:00 UTC = terça 09:00 local). Mutação 3: `$now = CarbonImmutable::now("UTC")` em `ShowAvailability.php:~48`, e o teste falha em `assertSame('2026-10-20', array_key_first(...))`. |
| 4 MENOR, docblock | Resolvido | `AvailableTimes.php:69` descreve `allowsWeekday`. O texto de interseção foi para `commonWeekdays`. |

Todas as mutações foram feitas no lugar, com backup no scratchpad, e desfeitas. `git status --short backend` saiu vazio depois. Também rodei um `git checkout -q --` sem caminho por engano. É um no-op e não mudou nada.

Achados restantes: nenhum. Não achei regressão nova no diff da correção (`bdbf824..43a805a`).
