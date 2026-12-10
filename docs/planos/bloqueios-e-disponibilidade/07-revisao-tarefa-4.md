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

## Ciclo 1

Data: 2026-12-10. Revisor: `linkcut-revisor`. Diff da correção: `git diff 8516607..e27e006 -- backend` (commit e27e006, 3 arquivos de teste, +31/-11). Diff completo da tarefa reconferido: `git diff 8a6543a..HEAD -- backend` (11 arquivos). Nenhuma alteração não commitada em `backend` (`git diff HEAD` vazio). O código de produção não mudou desde o ciclo 0 (`ClearStaffTimeBlocks.php`, `ClearStaffTimeBlocksData.php`, `ManageStaffSchedule.php`, controller e rota iguais), então as conferências do ciclo 0 (fronteiras, envelope, rota autenticada, cache, N+1, i18n, migração, segredo) continuam valendo.

Testes: continuo sem executar o phpunit, pela mesma restrição do ciclo 0. O ✅ vale pela leitura e depende do G1/G2 do ciclo 1 (re-rodado em paralelo pelo verificador).

### Achados do ciclo 0

| Achado | Status | Evidência |
|---|---|---|
| I1 | Resolvido | `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffBlocksAuthorizationTest.php:91-108` › `test_barber_with_permission_clears_own_blocks`: `grantOwnBlocks` sobre o próprio staff, `actingAsOwner($barber)`, `POST blocks/clear` com `clearPayload()` → `assertExactJson removed=1, recurring_untouched=0`, e só o bloqueio do colega sobra (`assertSame([$colleagueBlock->id], …)`). |
| I2 | Resolvido | `StaffBlocksAuthorizationTest.php:41-45`: para `'/clear'` o corpo agora é `clearPayload()` (`StaffBlocksFixtures.php:60-63`, 20/10 00:00 a 21/10 00:00), que cobre o bloqueio de `blockFor()` (`StaffBlocksFixtures.php:28-29`). Com isso, `assertSame([$block->id], …)` (`:49`) só passa se o lote não apagou nada antes do 403. |
| I3 | Pendência do dono | Por decisão do orquestrador, `recurring_untouched` mantém a leitura literal do AC18 (`ClearStaffTimeBlocks.php:26-31`: semanais com a linha inteira dentro do período). A alternativa (contar os semanais cuja vigência cruza o período) vai como pergunta ao dono. Não há risco de dado, porque nenhum semanal é apagado em nenhuma das leituras (`ClearStaffTimeBlocks.php:32`). Não bloqueia o veredito. |
| M1 | Resolvido | `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffBlocksIsolationTest.php:123-125`: o bloqueio da unidade B agora usa o mesmo `staff_id` de A (`blockFor($otherOwner, $staffId)`), criado no contexto de B (`StaffBlocksFixtures.php:26`, o `BelongsToTenant` grava o `tenant_id` de B), e o comentário diz que só o escopo de tenant o protege. O FK `staff_id` só referencia `staff.id`, sem tenant, então a linha é aceita. Asserções `removed=1` (`:132`) e `[$foreign->id]` em B (`:134`). |
| M2 | Resolvido | `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/ClearStaffTimeBlocksTest.php:110`: o caso `'seconds in format, covering the block'` (`2026-10-20 00:00:00` a `2026-10-21 00:00:00`) é rejeitado por `DateFormat('Y-m-d H:i')` (`backend/src/Domain/Team/Data/ClearStaffTimeBlocksData.php:21`) e cobre o bloqueio de 20/10 10:00. Então `assertSame([$block->id], …)` (`:130`) prova que nada foi apagado. |
| M3 | Resolvido | As quatro asserções vazias foram removidas, e as variáveis sem uso também (`$edge`, `$oneOff`, `$block`, `$own`). `grep assertNotSame\|assertNotNull` nos três arquivos de teste não encontra nada. |

### Mutação relatada pelo implementador (plausível)

Trocar `StaffTimeBlock::query()` por `StaffTimeBlock::withoutGlobalScopes()` em `backend/src/Domain/Team/Actions/ClearStaffTimeBlocks.php:26` tira o TenantScope do count e do delete. A linha de B, que tem o mesmo `staff_id` e está no período (`StaffBlocksIsolationTest.php:125`), entraria no delete. O teste falharia duas vezes: `removed` seria 2, contra o esperado 1 (`:132`), e `blockIds($otherOwner)` seria `[]`, contra `[$foreign->id]` (`:134`). A busca do staff (`ClearStaffTimeBlocks.php:21`) usa outra query e continua escopada, então a requisição chega ao delete. A falha relatada é coerente com a leitura do teste.

### ACs (ciclo 1)

| AC | Status | Prova |
|---|---|---|
| AC14 | ✅ | Dona: `ClearStaffTimeBlocksTest.php › test_removes_blocks_fully_inside_period` (`:33-49`). Barbeiro autorizado: `StaffBlocksAuthorizationTest.php › test_barber_with_permission_clears_own_blocks` (`:91-108`). |
| AC15 | ✅ | `ClearStaffTimeBlocksTest.php › test_keeps_blocks_crossing_the_edge`. |
| AC16 | ✅ | `ClearStaffTimeBlocksTest.php › test_only_affects_chosen_staff`. |
| AC17 | ✅ | `StaffBlocksIsolationTest.php › test_clear_does_not_touch_other_tenant_blocks` (`:117-135`). Agora depende do TenantScope (M1 resolvido). |
| AC18 | ✅ | `ClearStaffTimeBlocksTest.php › test_recurring_blocks_are_untouched` (`:85-101`), pela leitura literal. A semântica alternativa fica para o dono (I3). |
| AC19 | ✅ | `ClearStaffTimeBlocksTest.php › test_validates_period` (`:115-131`, provider `:104-113`). Um caso inválido cobre o bloqueio. |
| AC19b | ✅ | `ClearStaffTimeBlocksTest.php › test_rejects_period_over_366_days`. |
| AC20 | ✅ | `ClearStaffTimeBlocksTest.php › test_empty_period_returns_zero`. |
| AC21 | ✅ | `ClearBlocksFreesAvailabilityTest.php › test_cleared_slot_is_bookable`. |
| AC3 (lote) | ✅ | `StaffBlocksAuthorizationTest.php › test_barber_without_permission_is_rejected` [clear] (`:26`, `:41-49`), com o corpo que cobre o bloqueio. |
| AC6 (lote) | ✅ | `StaffBlocksAuthorizationTest.php › test_barber_cannot_touch_another_staff`. |
| AC8 (lote) | ✅ | `StaffBlocksIsolationTest.php › test_owner_cannot_reach_other_unit_staff`. |

Contagem: 12 ✅ / 0 ❌.

### Achados novos

Nenhum. O diff da correção só mexe em testes, mantém AAA marcado e não toca `ArchitectureTest` nem `QueryBudgetTest`.

### Pendência do dono

- **I3** (`backend/src/Domain/Team/Actions/ClearStaffTimeBlocks.php:26-31`): confirmar se `recurring_untouched` deve contar só os semanais com a linha inteira dentro do período (implementado) ou todos os semanais do staff que continuam bloqueando dias do período. Se a resposta for a segunda, a mudança fica na contagem e no teste de AC18, e a spec (`02-spec.md:28,144`) precisa registrar a escolha.

### Veredito do ciclo 1

**APROVADA**, condicionada ao G1/G2 do ciclo 1 sair verde. G5 ✅ (12/12 ACs com teste; I3 registrado como pendência do dono, por decisão do orquestrador). G6 ✅ (o isolamento por tenant do lote agora é provado direto pelo TenantScope, e a negação de AC3 prova que nada foi apagado). G10 ✅ (M1, M2 e M3 resolvidos, sem achado novo).
