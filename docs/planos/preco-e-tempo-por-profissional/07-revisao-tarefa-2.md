# Revisão independente — 0006 T2 "API da tela do serviço" (G5, G6, G10)

Veredito: **APROVADA** (0 CRITICAL, 0 IMPORTANTE, 5 MENOR).

Fontes: leitura do diff contra origin/main dos 11 arquivos de código; reexecução de `--filter='ServiceStaffTest|ArchitectureTest|test_service_staff_list'`: 9 testes, 2 passed + 7 com warning de `file_get_contents` (leitura de arquivo de ambiente ausente, mesmo warning declarado em G2; 48 asserções executadas, nenhuma falha). A suíte inteira não foi rerodada por mim (usei a saída recebida: 649 testes, 0 falhas).

## ACs → prova

| AC | Teste (arquivo › método) | Prova o comportamento? |
|---|---|---|
| AC10 | ServiceStaffTest › test_owner_lists_active_barbers_with_their_services (:24-45) | ✅ conta 2 (inativo fora), `staff_id`, `name`, `service_ids` por barbeiro |
| AC11 | ServiceStaffTest › test_owner_sets_who_does_a_service (:47-65) | ✅ `assertExactJson` do corpo; link da Ana ao VIP some, ao Corte fica |
| AC12 | ServiceStaffTest › test_public_staff_reflects_the_change_at_once (:67-83) | ✅ GET público antes (2) e depois (1, Rafael) no mesmo teste, sem limpar cache à mão |
| AC13 | ServiceStaffTest › test_empty_list_is_refused (:85-100) | ✅ 422 e ligações do Corte inalteradas (não confere a chave do erro, MENOR 3) |
| AC14 | ServiceStaffTest › test_it_never_leaves_an_active_barber_without_services (:102-118) | ✅ 422 com `staff_ids`; `staffOf` segue `[ana]` (nada gravado) |
| AC15 | ServiceStaffTest › test_saving_twice_is_idempotent_and_keeps_inactive_barbers (:120-138) | ✅ dois PUT; `[rafael, gone]`, contagem 1 da linha, inativo mantido |
| AC16 | ServiceStaffTest › test_other_tenant_staff_and_service_are_not_found (:140-163) | ✅ staff do B: 404 `STAFF_NOT_FOUND`; serviço do B: 404; lista só traz Rafael; ligações do B iguais antes/depois |
| AC17 | ServiceStaffTest › test_non_owner_is_rejected (:165-181) | ✅ 403 `OWNER_REQUIRED` em GET e PUT |
| AC18 | QueryBudgetTest › test_service_staff_list_takes_the_same_queries_whatever_the_team_size (QueryBudgetTest.php:135-153 do diff) | ✅ `assertSame` de consultas com 1 vs 5 barbeiros; Action faz 2 consultas fixas (ListStaffWithServiceIds.php:17-22) |

Contagem: 9 ✅ / 0 ❌.

## G5 (qualidade/padrões) ✅
- Inglês no código, DTOs (Data) na entrada e saída, controller fino (ServiceStaffController.php:15-23), rotas no padrão de StaffSchedule (routes/api.php +1 linha), `declare(strict_types=1)`, `final`.
- Erros pelo envelope existente (`code` na raiz, mesmo padrão de StaffBlocksIsolationTest:58 e UpdateStaffProfileTest:144).
- Testes AAA com os nomes exigidos.

## G6 (segurança e isolamento) ✅
- Leitura: `Staff` usa `BelongsToTenant` (Staff.php:15-17); `StaffService` não tem `tenant_id`, mas todas as consultas dele são filtradas por ids de `Staff` já escopado (ListStaffWithServiceIds.php:19; UpdateServiceStaff.php:32, 52). Sem vazamento.
- Escrita: `staff_ids` fora dos ativos do tenant → `StaffNotFoundException` antes de qualquer gravação (UpdateServiceStaff.php:28-30); `serviceId` de outro tenant → `ShowService` 404 (ManageServiceStaff.php:39), executado depois de `ensureOwner` (:38). Testado em AC16.
- Dona: `ensureOwner` nos dois métodos (ManageServiceStaff.php:31, 38). Testado em AC17. Rota com `auth:api` + `tenant` (Routes/api.php:8).
- Atomicidade AC13/AC14: toda validação (ids, "último serviço") roda antes de delete/create, dentro de `DB::transaction` (UpdateServiceStaff.php:26-57); falha não grava nada. Testado.
- Validação da entrada: `Required, ArrayType, Min(1)` + itens `integer|min:1|distinct` (UpdateServiceStaffData.php:16, 24); `whereNumber` na rota (Routes/api.php:10).
- Sem cache a invalidar (spec seção 1); AC12 prova leitura imediata. Sem rota pública tocada, sem segredo no diff.

## G10 (fronteiras e escopo) ✅
- Team não importa outro domínio: grep dos `use Domain` nos arquivos de Team do diff só mostra `Domain\Team` (nenhuma linha fora). `ArchitectureTest` PASS (2 testes).
- Orchestrator usa só `ShowService` e `ServiceIdData` de Settings (ManageServiceStaff.php:9-10), sem editar `Settings/*`.
- "Não tocar" respeitado: `git diff origin/main --name-only` não lista Settings, StaffServiceCoverage, UpdateStaffServices, ManageStaffSchedule, migrations nem frontend.
- Sem migration; sem tabela nova.

## Desvios declarados
- (a) `staff_id` de inativo no PUT → 404 `STAFF_NOT_FOUND` (UpdateServiceStaff.php:27-30). Aceito: o spec manda checar contra o `Staff` escopado e "não tocar linhas de inativos" (02-spec.md:126); recusar o inativo mantém a invariante e não vaza nada. Falta teste (MENOR 1).
- (b) Ativo sem ligação ("faz tudo") fora da lista → 422 `last_service` (UpdateServiceStaff.php:39-42). Aceito: é a leitura literal do spec ("algum barbeiro ativo ficaria sem nenhum serviço", 02-spec.md:126; R3, :165). Efeito prático: enquanto existir ativo sem linha nenhuma, a dona não consegue restringir nenhum serviço sem incluí-lo. Falta teste (MENOR 2).
- (c) `code` na raiz do envelope: consistente com os testes existentes (ver G5). Aceito.

## Achados

CRITICAL: nenhum.
IMPORTANTE: nenhum.

MENOR
1. ServiceStaffTest.php (sem caso): desvio (a) sem teste. Deveria haver um PUT com `staff_id` de barbeiro inativo esperando 404 `STAFF_NOT_FOUND` e linhas do inativo intactas (regra: G10, comportamento declarado precisa de prova).
2. ServiceStaffTest.php (sem caso): desvio (b) sem teste (barbeiro ativo sem linhas, fora da lista → 422 `staff_ids`, nada gravado). Se o caso ficar sem teste, uma mudança em UpdateServiceStaff.php:39 passa despercebida.
3. ServiceStaffTest.php:98 e :159: AC13 só confere o 422, sem `assertJsonValidationErrors(['staff_ids'])`; AC16 do serviço do B só confere 404, sem `code`. Asserções mais fortes pegariam troca de causa do erro.
4. UpdateServiceStaff.php:26-57: leitura e escrita na transação sem `lockForUpdate`; dois PUT simultâneos (ex.: tirar a Ana do serviço X e do Y quando ela só tem os dois) podem deixá-la com 0 ligações, ou colidir no índice único (staff_id, service_id) e dar 500. Risco baixo (só a dona escreve), mas reabre o "faz tudo" que a tarefa fecha. Sugestão: `lockForUpdate` nos `Staff` ativos ou capturar a colisão.
5. UpdateServiceStaff.php:41: a mensagem do erro é a chave crua `last_service`; vale a T3 mapear o texto no i18n do front (mesmo padrão citado no spec, UpdateScheduleSettings). Não verificado se já existe tradução no front (fora do diff).
