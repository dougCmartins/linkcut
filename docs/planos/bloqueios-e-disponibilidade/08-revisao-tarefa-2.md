# Revisão T2 (decisão 0005): autorização dos bloqueios e isolamento

Veredito: **CORRIGIR**. 1 IMPORTANTE, 4 MENOR, nenhum CRITICAL. G5 ❌ (AC7b sem prova discriminante), G6 ❌ (mesmo item: o isolamento entre duas unidades está certo no código, mas o teste não prova isso), G10 ✅ com ressalvas.

Base: `git diff origin/main...HEAD -- backend/` (commits ee19728 e eccda4a). Não há nada sem commit em `backend/`. Gates recebidos: G1 pint ✅; G2 phpunit OK (516 tests), filtro StaffBlocks OK (10 tests, 54 assertions), ArchitectureTest verde; G7 ✅ (`07-performance-tarefa-2.md`). Não rodei os testes de novo: o papel de revisor só permite git, ls e grep no Bash.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC3 sem permissão → 403 `OWNER_REQUIRED`, nada gravado/apagado | ✅ | `StaffBlocksAuthorizationTest › test_barber_without_permission_is_rejected` (:18-38): listar, criar e remover com o código `OWNER_REQUIRED`; o banco continua com 1 bloqueio (:37). O lote fica para a T4 (03-tarefas.md:42). |
| AC4 cria no próprio staff com `staff_id` e `tenant_id` dele | ✅ | `StaffBlocksAuthorizationTest › test_barber_with_permission_creates_own_block` (:40-56): `sole()` no banco, com `staff_id` e `tenant_id` conferidos. |
| AC5 lista só os dele e remove com 204 | ✅ | `StaffBlocksAuthorizationTest › test_barber_with_permission_lists_and_deletes_own_block` (:58-77): há um bloqueio de um colega, a lista traz 1 item com o id próprio, `assertNoContent` e sobra 1 no banco. |
| AC6 outro staff da mesma unidade → 403 `STAFF_FORBIDDEN` | ✅ | `StaffBlocksAuthorizationTest › test_barber_cannot_touch_another_staff` (:79-101): as 3 chamadas recebem `STAFF_FORBIDDEN` e o banco fica com 1 bloqueio. Ver MENOR 2. |
| AC7 barbeiro → staff de outra unidade → 404 | ✅ | `StaffBlocksIsolationTest › test_barber_cannot_reach_other_unit_staff` (:37-60): 3× `assertNotFound` e o bloqueio de B continua lá (:59). Ver MENOR 2. |
| AC7b staff em duas unidades usa o tenant corrente | ❌ | `StaffBlocksIsolationTest › test_user_with_staff_in_two_units_uses_current_tenant` (:62-87) passa, mas passaria também sem o escopo de tenant. Ver IMPORTANTE 1. |
| AC8 dona de A → staff de B → 404, nada muda em B | ✅ | `StaffBlocksIsolationTest › test_owner_cannot_reach_other_unit_staff` (:89-110): 3× 404 e B continua com 1 bloqueio. |
| AC9 dona segue com acesso total | ✅ | `StaffBlocksAuthorizationTest › test_owner_keeps_full_access` (:103-120): criar, listar e remover, terminando com 0 no banco. O ramo da dona em `ManageStaffSchedule.php:106-110` é o `findStaff` de antes; a suíte completa verde cobre os testes antigos da dona. |
| AC10 remover pelo staff errado → 404, bloqueio fica | ✅ | `StaffBlocksAuthorizationTest › test_delete_with_wrong_staff_keeps_block` (:122-137), testado como dona. |
| AC10b barbeiro com permissão → horas/serviços → 403 `OWNER_REQUIRED` | ✅ | `StaffBlocksAuthorizationTest › test_barber_keeps_no_access_to_hours_and_services` (:139-159): GET e PUT de horas e serviços. O código continua com `ensureOwner` em `ManageStaffSchedule.php:45-78`. Ver MENOR 1. |

Contagem: 9 ✅ / 1 ❌.

## Achados

### IMPORTANTE
1. `backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/StaffBlocksIsolationTest.php:66-75`: o teste não distingue uma busca com escopo de uma sem escopo.
   - O que acontece: o staff de B é criado depois do de A (:69-74), então tem o `id` maior, e os dois estão `active=true`. Suponha que `FindStaffByUserInCurrentUnit` perca o escopo de tenant, como o `FindStaffByUser.php:15` antigo com `withoutTenantScope()`. O `orderByDesc('active')->orderByDesc('id')` (`FindStaffByUserInCurrentUnit.php:19-20`) devolveria o staff de B do mesmo jeito. B não tem a permissão, então as duas chamadas continuariam dando `OWNER_REQUIRED` e o teste ficaria verde. Ou seja, nada prova a parte "o staff de A não é usado".
   - O código está correto: `Staff` usa `BelongsToTenant` (`Team/Models/Staff.php:18`), e o tenant do barbeiro vem de `users.tenant_id` (`Tenant/Middleware/ResolveTenant.php:41-52`).
   - O que deveria ser: arrumar os dados para que a busca sem escopo escolha A. Duas opções: criar a linha de B com `active=false`, ou criar a linha de B antes da de A. Com isso, a versão sem escopo devolveria `STAFF_FORBIDDEN` ou 201, e o teste quebraria.
   - Regra: 03-tarefas.md:37 (AC7b) e 02-spec.md:104 ("AC7b prova"); "teste que não prova nada" (revisão G5/G6).

### MENOR
1. `StaffBlocksAuthorizationTest.php:139-159`: os PUT de horas e serviços negados não conferem o banco (horas e serviços do staff sem mudança). Deveria ter um assert de estado depois das chamadas. Regra: 03-tarefas.md:45 ("Cada teste de negação verifica no banco que nada mudou").
2. `StaffBlocksAuthorizationTest.php:100`, `StaffBlocksIsolationTest.php:59` e `:109`: a conferência no banco é só uma contagem, depois de um criar e de um remover feitos na mesma rodada.
   - Em AC6, um criar e um remover indevidos se anulariam na contagem; hoje só o `assertForbidden` pega isso.
   - Em AC7/AC8, um criar indevido cairia no tenant A, e só se conta B.
   - Os 404 não conferem `code` = `STAFF_NOT_FOUND`. O `DeleteStaffTimeBlock.php:25` também dá 404 (`NotFoundHttpException`), então o status sozinho não separa as duas causas.
   - O que deveria ser: `assertDatabaseHas` pelo id do bloqueio, contagem nas duas unidades e `assertJsonPath('code', 'STAFF_NOT_FOUND')`. Regra: AC7 (03-tarefas.md:36) cita `StaffNotFoundException`.
3. `StaffBlocksAuthorizationTest.php:18`: o plano pede "com provider" (03-tarefas.md:45), mas a implementação é um array de respostas dentro de um só teste. Funciona, porém a T4 precisa estender "o mesmo provider" (03-tarefas.md:71-72). O que deveria ser: `#[DataProvider]` com uma linha por rota, ou um registro em 03-tarefas.md de que a T4 vai estender o array.
4. `backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:112-117` contra `docs/planos/bloqueios-e-disponibilidade/02-spec.md:104`. A spec manda fazer primeiro `findStaff` (404) e só depois o resto. O código, para o barbeiro, confere a permissão antes (`OWNER_REQUIRED`) e só então faz o `findStaff`. Essa ordem é a exigida pelo AC7b literal (403 apontando para o staff de A) e é mais segura, porque o barbeiro sem permissão não consegue sondar se um id existe. O que deveria ser: atualizar o texto da spec (:104) para a ordem que foi implementada.

## Verificado sem achado
- **Ordem 404/403 e vazamento.** Um barbeiro com permissão recebe 404 para um id de outra unidade e para um id inexistente (o `FindStaffById` usa o escopo de tenant, `FindStaffById.php:18-21`). O 403 `STAFF_FORBIDDEN` só aparece para colegas da própria unidade (`ManageStaffSchedule.php:117-121`). Não há sinal de existência entre unidades. O barbeiro sem permissão recebe sempre `OWNER_REQUIRED`, sem tocar o id (:112-115).
- **Escopo de tenant na Action nova.** `FindStaffByUserInCurrentUnit.php:16-21` usa `Staff::query()`, com o global scope `TenantScope` (`Tenant/Models/Concerns/TenantScope.php:17-20`), que falha fechado quando não há tenant. A remoção continua filtrando por `staff_id` e pelo escopo (`DeleteStaffTimeBlock.php:17-22`).
- **`FindStaffByUser` antigo intacto.** Não aparece no diff. Os usos atuais (CommissionReport, CompleteAppointment, StaffAgenda) não mudaram.
- **Fronteiras.** O Orchestrator compõe Actions de Team e já importava `User`/`UserRole` (`ensureOwner`). Team não importa outros domínios. O ArchitectureTest está verde (G2).
- **Envelope e códigos.** As exceções já existentes (`OwnerRequiredException`, `StaffForbiddenException`, `StaffNotFoundException` de `Domain\Team\Exceptions`) saem pelo envelope global. Não há código de erro novo nem texto de UI.
- **Fora de escopo.** Não há rota nova (`StaffSchedule/Routes/api.php` não mudou). `CreateStaffTimeBlock`/`DeleteStaffTimeBlock`, `see_unit_agenda` e o front não foram tocados.
- **Outros pontos.** Sem migração, sem segredo, sem N+1 (G7). O arquivo `Tests/Concerns/StaffBlocksFixtures.php` não estava no plano, mas segue a convenção de `Schedule/Tests/Concerns/ScheduleFixtures.php`, e os nomes dos testes batem com 03-tarefas.md:45.
- **G8.** Não se aplica (sem tela). O roteiro de smoke fica para a T8.

## Ciclo 1

Veredito: **APROVADA**. G5 ✅, G6 ✅, G10 ✅. Restam 0 IMPORTANTE e 0 CRITICAL. O MENOR 4 (texto da spec, 02-spec.md:104) continua como nota para o dono.

Base: `git diff` sem commit em `backend/src/Domain/Orchestrator/StaffSchedule/Tests/` (3 arquivos, só testes). O código de produção não mudou desde o ciclo 0. Não recebi saídas novas de G1/G2 para estes testes, e o papel de revisor não permite rodá-los. O orquestrador precisa confirmar o phpunit verde antes do commit.

### IMPORTANTE 1 (AC7b): resolvido
- `StaffBlocksIsolationTest.php:72`: a linha de B agora é criada com `'active' => false`, sem permissão (o `StaffPermission` não tem `manage_own_blocks`). A linha de A é `active=true` e tem `manage_own_blocks` (`:68`, `StaffBlocksFixtures.php:19-22`).
- Simulei a versão sem escopo: uma busca global igual à de `FindStaffByUser.php:15-21` (`withoutTenantScope()->orderByDesc('active')->orderByDesc('id')`) escolheria a linha de A, porque `active` desc vem antes de `id`. O eager load de `permissions` também atravessaria o tenant, já que `StaffPermission` não usa `BelongsToTenant` (`Team/Models/StaffPermission.php:11`). Assim, `$own` seria A com permissão e passaria do `OWNER_REQUIRED` (`ManageStaffSchedule.php:112-115`). Depois disso:
  - POST no `staffIdB` (`:81`): o `findStaff(B)` acha B no tenant B, e como `own.id (A) !== B` a resposta seria 403 `STAFF_FORBIDDEN` (`ManageStaffSchedule.php:118-121`). Isso quebra o `assertJsonPath('code', 'OWNER_REQUIRED')` em `:85`.
  - POST no `staffIdA` (`:82`): o `findStaff(A)` roda com escopo de B (`FindStaffById.php:18`), e a resposta seria 404 `STAFF_NOT_FOUND`. Isso quebra `:86`.
- Com o escopo (`FindStaffByUserInCurrentUnit.php:16-21`), só a linha de B é visível, e ela não tem permissão. As duas chamadas dão `OWNER_REQUIRED`, e `:87-88` confirma que nada foi gravado nas duas unidades. Agora o teste separa as duas versões. AC7b ✅.

### MENOR 1: resolvido
`StaffBlocksAuthorizationTest.php:152` tira um retrato das horas e dos serviços antes das chamadas e `:167` compara com o estado depois (`staffSnapshot`, `StaffBlocksFixtures.php:45-51`, que lê as linhas completas ordenadas por id).

### MENOR 2: resolvido
- Na conferência pelo conjunto exato de ids (`blockIds`, `StaffBlocksFixtures.php:39-42`), criar e remover não se anulam mais: `StaffBlocksAuthorizationTest.php:44`, `:83`, `:107`, `:143`.
- AC7/AC8 conferem as duas unidades (`StaffBlocksIsolationTest.php:59-60` e `:111-112`) e o código `STAFF_NOT_FOUND` (`:57` e `:109`). O código vem de `Team/Exceptions/StaffNotFoundException.php:18`.

### MENOR 3: resolvido
`StaffBlocksAuthorizationTest.php:20-27` tem o provider `blockRoutes`, com uma linha por rota e o comentário de que a T4 acrescenta a do lote. O `#[DataProvider('blockRoutes')]` está em `:29-30`.

### MENOR 4: nota para o dono
Sem mudança: a ordem implementada (permissão antes do `findStaff`) é a do AC7b e é a mais segura. Falta só ajustar o texto de 02-spec.md:104.

### ACs depois do ciclo 1
10 ✅ / 0 ❌ (o AC7b passou para ✅; os outros seguem como na tabela acima, agora com asserts mais fortes).
