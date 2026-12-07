# 07 — Revisão independente, tarefa 2 (privacidade-agenda-barbeiro, decisão 0004)

Recorte: `git diff` não commitado sobre `7e6ccba` (main com T1): `backend/routes/api.php` (M), `Schedule/Controllers/ScheduleController.php` (D), `Schedule/Routes/api.php` (D), `Orchestrator/StaffAgenda/**` (novos). Spec `02-spec.md`, plano `03-tarefas.md:53-103`.
Testes não rodados pelo revisor (Bash restrito a leitura): as evidências de execução são as saídas dos gates recebidas (StaffAgendaTest 9/32, BookingRequestsTest 5, ArchitectureTest 2, QueryBudgetTest 8, suíte 384 passed, `route:list --path=schedule` com 1x cada rota em `StaffAgendaController`).

## ACs

Caminho base dos testes novos: `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php`.

| AC | Status | Prova | AAA |
|---|---|---|---|
| AC1 | ✅ | `StaffAgendaTest › test_barber_without_the_key_gets_only_own_pending_requests` (:40-56): o pendente da dona (staff da dona, `ScheduleFixtures.php:128`) fica fora; `0.staff_id` igual ao do barbeiro | sim |
| AC2 | ✅ | `StaffAgendaTest › test_barber_without_the_key_gets_only_own_confirmed_requests` (:58-75): confirmados da dona e de colega excluídos | sim |
| AC3 | ✅ | `StaffAgendaTest › test_barber_without_the_key_gets_only_own_today_agenda` (:77-100): confirmado, concluído e cancelado dele; os 3 dos outros excluídos | sim |
| AC4 | ✅ | `StaffAgendaTest › test_barber_with_the_key_gets_the_whole_unit_requests` (:102-120): pending e confirmed, inseridos fora de ordem e devolvidos em ordem cronológica | sim |
| AC5 | ✅ | `StaffAgendaTest › test_barber_with_the_key_gets_the_whole_unit_today_agenda` (:122-137) | sim |
| AC7 | ✅ | `StaffAgendaTest › test_owner_gets_every_professional_of_the_unit` (:139-161): pending 2, confirmed 4, today 2, com bookings da dona e do barbeiro (prova por contagem) | sim |
| AC8 | ✅ | `StaffAgendaTest › test_barber_without_a_staff_record_in_the_unit_gets_an_empty_list` (:163-197): os dois casos recebem `[]` com 200 nas duas rotas. Ressalva: o 2º caso não prova a checagem de tenant (achado I1) | sim (Act/Assert dentro do `foreach`, achado M2) |
| AC9 | ❌ | `StaffAgendaTest › test_the_client_cannot_widen_the_scope_by_query_string` (:199-216) cobre só `/api/schedule/requests`; o AC diz "as rotas", e `/api/schedule/today?staff_id=…`/`?see_unit_agenda=1` não tem teste (achado I2). O código é seguro por construção (`StaffAgendaController.php:22` não recebe Data), mas sem teste não há ✅ | sim |
| AC12 | ✅ | 401: `StaffAgendaTest › test_requests_require_a_session` (:218-225) e `BookingRequestsTest › test_the_agenda_requires_a_session` (`Schedule/Tests/Feature/BookingRequestsTest.php:104-111`); corpo: `BookingRequestsTest` sem alteração (`git status` não o lista) e verde (5 passed) | sim (sem Arrange, nada a preparar) |
| AC13 | ✅ | `tests/Feature/ArchitectureTest.php` (2 passed, sem alteração); `grep "use Domain\\(Team\|Orchestrator)"` em `src/Domain/Schedule` só acha `Tests/Concerns/ScheduleFixtures.php` (testes são excluídos, `ArchitectureTest.php:68`) | sim |

Total: 9 ✅ / 1 ❌.

## Revisão do diff

- Fronteira: `ResolveAgendaScope.php:7-11` importa Identity, Schedule, Team e Tenant a partir de Orchestrator (permitido, `ArchitectureTest.php:29`). `Schedule` não ganhou import de Team/Orchestrator. `Domain/Team/**`, `RedactMoneyForStaff`, `AnswerBookingRequest/**`, `CompleteAppointment/**` intocados (fora do `git status`).
- Escopo nunca vem do cliente: `PresentBookingRequests.php:22` passa só `ResolveAgendaScope::handle()`; `BookingRequestQueryData` não mudou.
- Middlewares: `StaffAgenda/Routes/api.php:8` mantém `auth:api` + `tenant`, prefixo `schedule`, mesmos paths; registro em `backend/routes/api.php:16` no lugar do antigo.
- Falha fechada: sem usuário → `none()` (`ResolveAgendaScope.php:29-31`); sem staff ou tenant diferente → `none()` (`:37-40`); chave lida de `StaffData.permissions` sem segunda consulta na action (`:42-44`).
- Controller fino (`StaffAgendaController.php:16-25`). Rota não é pública (throttle n.a.); sem texto de UI (i18n n.a.); sem migração; sem segredo; sem N+1 (G7: 7 consultas constantes com 3 ou 30 itens).
- Isolamento entre tenants do barbeiro com a chave (AC6) é da T3 por plano; o isolamento da lista pelo `TenantScope` foi provado na T1 (`AgendaScopeTest › test_whole_unit_scope_lists_every_staff_of_the_current_unit_only`).

### Origem da 2ª busca de staff (G7)

`App\Http\Middleware\RedactMoneyForStaff::handle` (`backend/app/Http/Middleware/RedactMoneyForStaff.php:57`) chama `FindStaffPermissionsForUser::handle` (`backend/src/Domain/Team/Actions/FindStaffPermissionsForUser.php:15-21`) para todo usuário `Barber` com resposta JSON (`RedactMoneyForStaff.php:50-53`). O SQL é idêntico ao de `FindStaffByUser.php:15-21` (`withoutTenantScope()->with('permissions')->where('user_id')->orderByDesc('active')->orderByDesc('id')->first()`), por isso as duas aparecem iguais no log. O middleware é anexado a todo o grupo `api` em `backend/bootstrap/app.php:50`. É pré-existente (último commit do arquivo: `8ec8058`, merge da decisão 0003) e está fora do escopo da T2 (`03-tarefas.md:83` proíbe tocar `RedactMoneyForStaff.php` e `Domain/Team/**`). O custo extra do barbeiro fica em +4 consultas constantes: 2 da T2 (staff + permissions) e 2 do middleware, que já existiam antes para o barbeiro nessas rotas. Então a T2 acrescenta só 2, o que bate com o "1-2" do plano.

## Achados

CRITICAL: nenhum.

IMPORTANTE
- **I1** `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php:174-184`: o caso "staff de outra unidade" cria o `Staff` em outro tenant sem `StaffPermission` (logo `see_unit_agenda = false`, `StaffDataMapper.php:29`). Sem a checagem `$staff->tenant_id !== $this->currentTenant->id()` (`ResolveAgendaScope.php:38`), o resolvedor cairia em `ofStaff(<id de outra unidade>)`, que também devolve `[]` porque nenhum booking da unidade tem esse `staff_id`. O teste passa com ou sem a checagem de tenant: não prova a regra de falha fechada da spec (`02-spec.md:29,59`; `03-tarefas.md:67`). O correto é criar o `StaffPermission` desse staff com `see_unit_agenda = true` (sem a checagem, ele viraria `wholeUnit()` e veria os 2 bookings), para que o teste falhe se a checagem sumir. A regra vem do CLAUDE.md (regra 4: teste de código crítico) e do item "teste que não prova nada" da revisão.
- **I2** `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php:209-215`: o AC9 literal ("quando chama as rotas com `?staff_id=<colega>` (ou `?see_unit_agenda=1`)", `03-tarefas.md:63`) só é exercido em `/api/schedule/requests`. O correto é acrescentar `getJson('/api/schedule/today?staff_id=…')` e `?see_unit_agenda=1`, com bookings de hoje do colega e do barbeiro, e verificar que só os dele voltam.

MENOR
- **M1** `docs/planos/privacidade-agenda-barbeiro/03-tarefas.md:99` e `02-spec.md:115`: o risco cita "FindStaffByUser e FindStaffPermissionsForUser repetem a mesma busca" como se as duas estivessem no resolvedor. A 2ª vem do middleware `RedactMoneyForStaff.php:57`, que é pré-existente. O relatório da T2 deve registrar "+2 da T2, +2 pré-existentes do middleware" (gates.md G7, justificativa no relatório). Sem mudança de código nesta tarefa.
- **M2** `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php:186-196`: os comentários `// Act` e `// Assert` estão dentro de um `foreach` com `actingAsUser` no meio, então os blocos AAA se misturam (CLAUDE.md regra 4). O correto é separar em dois testes ou usar um data provider (um caso "sem staff", outro "staff de outra unidade").

Observação (sem achado, fora do diff versionado): `backend/vendor/composer/autoload_static.php:1577` ainda mapeia o `ScheduleController` removido. `/vendor` é ignorado (`backend/.gitignore:8`) e o classmap só é usado sob demanda, então não há efeito. Um `composer dump-autoload` limpa.

## Veredito

- **G5 (ACs cobertos):** ❌, 9/10. O AC9 não está coberto em `/today` (I2).
- **G6 (isolamento e segurança):** ❌. O código está correto (escopo só do servidor, falha fechada, `auth:api` + `tenant`, fronteira respeitada), mas a falha fechada por tenant diferente não é provada por teste (I1).
- **G10 (revisão):** CORRIGIR. Ajustar só os testes de `StaffAgendaTest.php` (I1, I2; M2 opcional). Não é preciso mudar código de produção.

**Veredito: CORRIGIR**

## Reavaliação (após correção dos testes)

Mudou só `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php`. Nenhum código de produção mudou: `git status --short` mostra os mesmos arquivos de antes, e os novos em `StaffAgenda/` são só esse teste. Gates recebidos do verificador: pint passed; StaffAgendaTest 10 passed (36 assertions); ArchitectureTest 2; QueryBudgetTest 8; suíte 385 passed (1941 assertions). O revisor não rodou os testes.

- **I1, resolvido.** `StaffAgendaTest.php:186-217` (`test_barber_with_a_staff_record_in_another_unit_gets_an_empty_list`) cria o staff no tenant `outra` com `StaffPermission.see_unit_agenda = true` (`:199-207`). Sem a checagem de `ResolveAgendaScope.php:38`, o resolvedor devolveria `wholeUnit()` e os bookings da unidade (`:190-191`) apareceriam, então o `assertExactJson([])` de `:215-216` falharia. Agora o teste prova a falha fechada por tenant.
- **I2, resolvido.** `StaffAgendaTest.php:219-242` acrescenta bookings de hoje do colega e do barbeiro (`:227-228`) e chama `/api/schedule/today?staff_id=<colega>` e `?see_unit_agenda=1` (`:234-235`). Os asserts de `:240-241` exigem só o `2026-10-19 10:00` do barbeiro.
- **M2, resolvido.** O AC8 virou dois testes com um bloco AAA cada: `test_barber_without_a_staff_record_in_the_unit_gets_an_empty_list` (`:164-184`) e `test_barber_with_a_staff_record_in_another_unit_gets_an_empty_list` (`:186-217`). O import de `StaffPermission` está em `:12`.
- **M1, sem mudança.** É documentação (`03-tarefas.md:99`). Fica para o relatório da T2 registrar "+2 consultas da T2 e +2 pré-existentes do `RedactMoneyForStaff.php:57`". Não bloqueia.

| AC | Status | Prova |
|---|---|---|
| AC8 | ✅ | `StaffAgendaTest › test_barber_without_a_staff_record_in_the_unit_gets_an_empty_list` e `› test_barber_with_a_staff_record_in_another_unit_gets_an_empty_list` |
| AC9 | ✅ | `StaffAgendaTest › test_the_client_cannot_widen_the_scope_by_query_string` (as duas rotas) |

ACs: 10 ✅ / 0 ❌ (AC1-5, AC7 e AC12-13 continuam com as mesmas provas, sem mudança nesses testes).
Achados em aberto: CRITICAL 0, IMPORTANTE 0, MENOR 1 (M1, documentação).

**Veredito final:** G5 ✅ (10/10) · G6 ✅ · G10 **APROVADA**
