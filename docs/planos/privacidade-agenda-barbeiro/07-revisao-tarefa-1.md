# Revisão T1 — Escopo de leitura no Schedule

## ACs
| AC | Status | Prova |
|---|---|---|
| AC11 (só X / unidade toda / nenhum) | ✅ | `AgendaScopeTest › test_scope_of_one_staff_lists_only_that_staff`, `› test_whole_unit_scope_lists_every_staff_of_the_current_unit_only`, `› test_empty_scope_lists_nothing` (todos AAA) |
| AC11 (filtro antes do teto de 200) | ✅ | `AgendaScopeTest › test_the_filter_comes_before_the_200_cap` (AAA): 201 do A + 1 do B, `ofStaff(B)` devolve o do B |
| AC11 (teto de 200 e ordem cronológica mantidos depois do filtro) | ❌ | Nenhum teste prova que, com escopo, o resultado é limitado a 200 nem que sai em ordem cronológica. A ordem só é provada para unidade toda via `BookingRequestsTest › test_lists_the_pending_requests_from_today_on_in_date_and_time_order` (BookingRequestsTest:23). Código correto (ListBookingRequests.php:28-30), mas sem teste. |
| AC12 (parte) | ✅ | `BookingRequestsTest` (5) passa sem edição; controller passa `wholeUnit()` (ScheduleController.php:19,25). Gates recebidos: 374 passed. |

Contagem: 3 ✅ / 1 ❌ (AC11 dividido em 3 linhas: 2 ✅, 1 ❌; AC12: 1 ✅).

## Revisão do diff
Conferido: `Schedule` de produção sem `use Domain\Team`/`Domain\Orchestrator` (grep sem ocorrências fora de Tests); escopo obrigatório sem padrão (ListBookingRequests.php:23, ShowTodayAgenda.php:20); `BookingRequestQueryData` intocado; `visibleTo` antes de `chronological/limit` (ListBookingRequests.php:27-30, ShowTodayAgenda.php:25-26); isolamento por tenant continua via `BelongsToTenant` e é testado (AgendaScopeTest, 2º teste; a checagem `assertNotContains('12:00')` é válida pois `starts_at` é string "HH:MM", BookingRequestData.php:21); sem texto solto, sem migração, sem segredo, sem N+1 novo, sem rota nova.

## Achados
- IMPORTANTE — `backend/src/Domain/Schedule/Tests/Feature/AgendaScopeTest.php` (ausência; ao lado de :88-104): falta teste do teto de 200 e da ordem cronológica com escopo `ofStaff`. O AC11 pede explicitamente "o teto de 200 e a ordem cronológica se mantêm depois do filtro". Deveria haver, por exemplo, 201 do A e `ofStaff(A)` devolvendo 200, e horários fora de ordem de inserção saindo ordenados. Regra: AC literal + CLAUDE.md (testes AAA para código crítico).
- MENOR — `backend/src/Domain/Schedule/Data/AgendaScopeData.php:12-15`: o construtor público permite estado incoerente (`whole_unit=true` com `staff_id` preenchido; `scopeVisibleTo` ignora o staff_id nesse caso, Models/BookingRequest.php:55-57). Falha para o lado mais permissivo. Não bloqueia (o plano pede esse formato), mas vale tornar o construtor privado ou documentar.
- MENOR — `backend/src/Domain/Schedule/Models/BookingRequest.php:68`: `whereRaw('1 = 0')` é o que o plano pede; sem objeção.

## Veredito
- G5 (ACs cobertos): CORRIGIR (AC11, parte teto/ordem sem teste)
- G6 (isolamento e segurança): APROVADO (tenant coberto por teste; sem rota/endpoint novo)
- G10 (revisão): CORRIGIR (1 IMPORTANTE)

**Veredito geral: CORRIGIR**

## Reavaliação
- IMPORTANTE resolvido: `AgendaScopeTest › test_the_cap_and_chronological_order_hold_after_the_filter` (AgendaScopeTest.php:107-135), AAA. O A tem 201 pendentes (3 + 198, linhas 113-118) e o B tem 2 (119-120). O teste exige `assertCount(200)` (130), só do A (131) e os 3 primeiros em ordem 10:00/13:00/16:00 inseridos fora de ordem (132). Em `ShowTodayAgenda` exige ordem 09:00/11:00/15:00 só do A (133-134). Prova o teto e a ordem depois do filtro. AC11 passa a ✅.
- MENOR resolvido: construtor de `AgendaScopeData` agora `private` (AgendaScopeData.php:12); só se constroem os 3 estados válidos.
- Gates recebidos: pint ok; AgendaScopeTest 5; ArchitectureTest 2; QueryBudgetTest 8; suíte 375 passed.

Contagem final de ACs: 4 ✅ / 0 ❌.

## Veredito final
- G5: APROVADO
- G6: APROVADO
- G10: APROVADO (0 CRITICAL, 0 IMPORTANTE; resta só o MENOR informativo de `whereRaw`, BookingRequest.php:68)

**Veredito geral: APROVADA**
