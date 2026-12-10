# Revisão independente — T4 Desbloqueio em lote (G5, G6, G10)

Data: 2026-12-10. Revisor: `linkcut-revisor`. Diff revisado: `git diff 8a6543a..HEAD -- backend` (commit 8516607); sem alteração não commitada.
Escopo: spec `02-spec.md` (seção de lote, linhas 64-73, e contrato, linhas 105-124), `03-tarefas.md` T4 (linhas 59-75) e T2 (linhas 29-46).

Testes: **não executei** o phpunit. A restrição de Bash deste revisor só permite `git diff/log/show`, `ls` e `grep`. O ✅ abaixo vale pela leitura do teste e depende de o G1/G2 (verificador) sair verde com `--filter 'ClearStaffTimeBlocks|StaffBlocks|ClearBlocksFrees|ArchitectureTest'`.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC14 | ❌ | Caminho da dona provado por `ClearStaffTimeBlocksTest.php › test_removes_blocks_fully_inside_period` (`:33-50`, `assertExactJson removed=2` + ids restantes). O caminho do "barbeiro autorizado" não tem teste: nenhuma chamada `blocks/clear` com barbeiro com `manage_own_blocks` sobre o próprio staff (grep por `blocks/clear` em `backend/src`). Ver achado I1. |
| AC15 | ✅ | `ClearStaffTimeBlocksTest.php › test_keeps_blocks_crossing_the_edge` (`:52-67`): cruza o início e o fim, `removed=0` e os dois ids continuam. |
| AC16 | ✅ | `ClearStaffTimeBlocksTest.php › test_only_affects_chosen_staff` (`:69-85`): só o id do colega sobra. |
| AC17 | ✅ | `StaffBlocksIsolationTest.php › test_clear_does_not_touch_other_tenant_blocks` (`:117-136`): bloqueio da unidade B no mesmo período permanece. Ressalva no achado M1 (o teste não depende do TenantScope). |
| AC18 | ✅ | `ClearStaffTimeBlocksTest.php › test_recurring_blocks_are_untouched` (`:87-103`): `removed=1`, `recurring_untouched=1`, o semanal permanece. Ressalva de semântica no achado I3. |
| AC19 | ✅ | `ClearStaffTimeBlocksTest.php › test_validates_period` (`:105-132`, provider: fim antes, fim igual, formato errado, sem `ends_at`): 422. O 422 da validação do Data impede a chamada do controller, então nada é apagado (a asserção de banco é fraca, ver M2). |
| AC19b | ✅ | `ClearStaffTimeBlocksTest.php › test_rejects_period_over_366_days` (`:134-151`): 366 dias + 1 min → 422 em `ends_at`; exatamente 366 dias → 200 `removed=1`. A chamada longa roda antes e cobre o bloqueio, então o `removed=1` da segunda prova que a primeira não apagou nada. |
| AC20 | ✅ | `ClearStaffTimeBlocksTest.php › test_empty_period_returns_zero` (`:153-165`): `assertExactJson removed=0, recurring_untouched=0`. |
| AC21 | ✅ | `ClearBlocksFreesAvailabilityTest.php › test_cleared_slot_is_bookable` (`backend/src/Domain/Orchestrator/PublicBooking/Tests/Feature/ClearBlocksFreesAvailabilityTest.php:24-46`): `14:00` ausente antes, presente depois, pela rota pública. |
| AC3 (lote) | ❌ | `StaffBlocksAuthorizationTest.php › test_barber_without_permission_is_rejected` (`:26`, `:41`): 403 `OWNER_REQUIRED` provado, mas a linha `clear` manda `payload()` (`2026-10-21 10:00-11:00`, `StaffBlocksFixtures.php:54-57`), que não cobre o bloqueio de `blockFor()` (`2026-10-20 10:00-11:00`, `:28-29`). Então "nada é apagado" não é provado para o lote. Ver achado I2. |
| AC6 (lote) | ✅ | `StaffBlocksAuthorizationTest.php › test_barber_cannot_touch_another_staff` (`:102`, `:106-109`): 403 `STAFF_FORBIDDEN` com `clearPayload()`, que cobre o bloqueio do colega, e o bloqueio permanece. |
| AC8 (lote) | ✅ | `StaffBlocksIsolationTest.php › test_owner_cannot_reach_other_unit_staff` (`:106`, `:110-114`): 404 `STAFF_NOT_FOUND` com período que cobre o bloqueio de B, e o bloqueio permanece. (Também em `test_barber_cannot_reach_other_unit_staff`, `:53`.) |

Contagem: 10 ✅ / 2 ❌.

## Conferências pedidas

- **Recorrentes nunca apagados:** sim. O delete filtra `recurrence IS NULL OR recurrence != 'weekly'` (`backend/src/Domain/Team/Actions/ClearStaffTimeBlocks.php:32`), e o enum só tem `Weekly` (`backend/src/Domain/Team/Enums/StaffTimeBlockRecurrence.php`). Provado em `test_recurring_blocks_are_untouched`.
- **Delete escopado por staff E tenant:** sim. `where('staff_id', …)` (`ClearStaffTimeBlocks.php:27`) e TenantScope global do model (`backend/src/Domain/Team/Models/StaffTimeBlock.php:14`, `backend/src/Domain/Tenant/Models/Concerns/TenantScope.php:17-20`), que o `Eloquent\Builder::delete` aplica. Antes disso o staff é procurado no tenant atual (`ClearStaffTimeBlocks.php:21`) e de novo no `authorizeBlocks` (`ManageStaffSchedule.php:121-139`). Um staff de outra unidade dá 404, o que está provado em AC8.
- **AC17 falharia sem o escopo de tenant?** Não. Os ids de staff são globais, e o bloqueio de B tem `staff_id` de B. O filtro `staff_id` sozinho já o preserva (ver M1). Quem prova a guarda de tenant no lote é a extensão de AC8 (`StaffBlocksIsolationTest.php:106`): sem a busca do staff no tenant, a resposta seria 200 e não 404; sem a busca e sem o TenantScope, o bloqueio de B seria apagado.
- **Autorização igual à T2:** sim. `clearBlocks` chama `authorizeBlocks` antes da action (`backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:112-117`), como `createBlock` e `deleteBlock` (`:100`, `:108`).
- **Rota:** `POST team/staff/{id}/blocks/clear` dentro do grupo `auth:api`, `tenant` (`backend/src/Domain/Orchestrator/StaffSchedule/Routes/api.php:8,15`). É autenticada, não pública. Throttle: n.a. (as rotas autenticadas de equipe não usam throttle). A rota pública não foi tocada.
- **Envelope:** sucesso = a Data sem envelope (`StaffScheduleController.php:57-61`). O `response()->json` existe só para responder 200 em vez de 201, com precedente em `BarberReviewsController.php:26`. O erro sai pelo handler global (422 e `OWNER_REQUIRED`/`STAFF_FORBIDDEN`/`STAFF_NOT_FOUND`).
- **Cache:** a disponibilidade pública não usa cache de bloqueios (grep por `Cache::`/`remember(` sem uso em PublicBooking). AC21 prova pela rota pública.
- **N+1 / consultas:** uma contagem e um delete em `staff_time_blocks`, provado por `ClearStaffTimeBlocksTest.php › test_batch_uses_one_count_and_one_delete_query` (`:167-185`).
- **Fronteiras:** `Team\Actions\ClearStaffTimeBlocks` importa só `Team` e Carbon (`ClearStaffTimeBlocks.php:7-14`). O Orchestrator importa Team. Sem import de outro domínio.
- **Inglês / i18n:** código e comentários em inglês. A mensagem de validação é o código `period_too_long` (`ClearStaffTimeBlocksData.php:46`), mesma convenção de `Finance/Support/PeriodWithinOneYear.php:40`. Não há texto de UI.
- **Migração / segredo:** nenhuma migração e nenhum segredo no diff.
- **AAA:** todos os testes novos têm Arrange, Act e Assert marcados.

## Achados

### IMPORTANTE

- **I1** — `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/ClearStaffTimeBlocksTest.php:33-50` (e o arquivo todo). **O que está:** todos os testes de sucesso do lote rodam como dona (`actingAsOwner($owner)`). Nenhum teste mostra o barbeiro com `manage_own_blocks` limpando o próprio staff. **O que deveria:** AC14 diz literalmente "a dona (ou o barbeiro autorizado)" (`03-tarefas.md:62`), e a regra 1 da revisão exige teste para cada comportamento do AC. Falta um teste, por exemplo `test_barber_with_permission_clears_own_blocks`: `grantOwnBlocks` + `actingAsOwner($barber)` + `blocks/clear` → 200 com `removed=1` e o bloqueio do colega intacto. Pode ficar em `StaffBlocksAuthorizationTest`, junto de `test_barber_with_permission_lists_and_deletes_own_block` (`:66-85`).
- **I2** — `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffBlocksAuthorizationTest.php:41` (com a linha do provider `:26`). **O que está:** para `POST /clear` o corpo é `payload()` (`StaffBlocksFixtures.php:54-57`, 21/10), que não cobre o bloqueio criado em 20/10. A asserção `assertSame([$block->id], …)` (`:45`) passaria mesmo se o lote apagasse antes de checar a permissão. **O que deveria:** AC3 pede "nada é gravado ou apagado" (`03-tarefas.md:32`), e T2 pede que "cada teste de negação verifique no banco que nada mudou" (`03-tarefas.md:45`). Para a linha `clear`, mande `clearPayload()`, por exemplo `$suffix === '/clear' ? $this->clearPayload() : $this->payload()`, ou um terceiro campo no provider com o corpo.
- **I3** — `backend/src/Domain/Team/Actions/ClearStaffTimeBlocks.php:26-31`. **O que está:** `recurring_untouched` conta só os semanais com `starts_at >= from` e `ends_at <= to`. Num semanal, `starts_at` é a primeira ocorrência, e `ends_at` no mesmo dia significa sem fim (`backend/src/Domain/Team/Actions/ListStaffBlockRangesForDate.php:37-43`). Um semanal criado antes do período, que continua bloqueando os dias do período (o caso comum, como almoço toda terça), devolve `recurring_untouched=0`. **O que deveria:** a spec D3 diz "recorrentes ficam e são contados" (`02-spec.md:28,144`), e o propósito da contagem é avisar que horários continuam bloqueados. Contar os semanais do staff cuja vigência cruza o período: `starts_at <= to` e (sem fim ou data de `ends_at >= from`). Se a leitura literal "linha inteira dentro do período" foi intencional, o dono precisa confirmar e a spec precisa registrar isso. Os recorrentes continuam sem ser apagados nos dois casos, então não há risco de dado.

### MENOR

- **M1** — `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffBlocksIsolationTest.php:117-136`. **O que está:** o teste de AC17 passa mesmo sem o TenantScope, porque o filtro `staff_id` (`ClearStaffTimeBlocks.php:27`) já exclui o bloqueio de B. A spec atribui a prova ao TenantScope (`02-spec.md:68`). **O que deveria:** registrar na spec ou no teste que a guarda de tenant do lote é provada pela extensão de AC8 (`StaffBlocksIsolationTest.php:106`). Se quiser prova direta do escopo, criar uma linha de B com o mesmo `staff_id` (dado inconsistente, via `DB::table`) e afirmar que ela permanece.
- **M2** — `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/ClearStaffTimeBlocksTest.php:131`. **O que está:** nenhum período inválido do provider (`:107-112`) cobre o bloqueio de 20/10 10:00, então a asserção "nada apagado" seria verdadeira mesmo se o lote rodasse. **O que deveria:** pelo menos um caso inválido que cubra o bloqueio, por exemplo `starts_at 2026-10-20 00:00`, `ends_at 2026-10-21` (formato errado com período abrangente). Assim a asserção de banco prova algo além do 422 (regra "teste que não prova nada", `.cursor/rules/05-testing.md`).
- **M3** — `ClearStaffTimeBlocksTest.php:49`, `:102`, `:150` e `StaffBlocksIsolationTest.php:135`. **O que está:** `assertNotSame($edge->id, $outside->id)`, `assertNotSame($oneOff->id, $weekly->id)`, `assertNotNull($block->id)` e `assertNotSame($own->id, $foreign->id)` são asserções vazias, só para usar a variável. **O que deveria:** ou remover a variável, ou afirmar algo com ela, por exemplo `assertNotContains($edge->id, $this->blockIds($owner))` (AAA com Assert que prova comportamento, `CLAUDE.md` regra 4).

## Veredito

**CORRIGIR.** G5 ❌ (AC14 e AC3 sem prova completa; I3 de semântica). G6 ❌ (o código de isolamento está correto, staff + tenant + autorização antes do delete, mas a negação de AC3 para o lote não prova "nada apagado", I2). G10 ✅ com os MENOR acima.

Correções mínimas para aprovar: I1 e I2 (só testes). Para I3, corrigir a contagem ou registrar a decisão do dono na spec.
