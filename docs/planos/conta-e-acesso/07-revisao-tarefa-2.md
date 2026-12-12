# Revisão independente — T2 (Lixeira: `removed_at`, backfill, remover e restaurar)

Recorte: `git diff origin/main..34fd3ac` (8 arquivos de backend). Sem alterações não commitadas (`git status --short` vazio). Gates recebidos: G1 ok, G2 ok (574 testes, inclui `ArchitectureTest` e `QueryBudgetTest`), G4 sem dependência nova, G7 ok (`QueryBudgetTest.php:135-155`).

## ACs (G5)

| AC | Status | Prova |
|---|---|---|
| AC17 | ✅ | `RemoveStaffTest.php › test_owner_removes_staff_and_it_leaves_booking` (l.33): resposta `active=false`/`removed_at`, linha no banco, some de `/api/public/rafael/staff`, aparece na lista da equipe com `removed_at` |
| AC18 | ✅ | `RemoveStaffTest.php › test_owner_restores_staff` (l.55): `active=true`, `removed_at`/`removed_by` nulos, volta ao público |
| AC19 | ✅ | `RemoveStaffTest.php › test_removing_never_deletes_rows` (l.75) e `› test_no_delete_route_for_staff` (l.92) (ressalva no achado 4) |
| AC20 | ✅ | `RemoveStaffTest.php › test_owner_cannot_remove_self` (l.105): 422 `CANNOT_DEACTIVATE_SELF`, `removed_at` nulo |
| AC23 | ✅ | `RemoveStaffTest.php › test_barber_cannot_remove_or_restore` (l.120): 403 `OWNER_REQUIRED` nos dois sentidos, nada muda |
| AC24 | ✅ | `RemoveStaffTest.php › test_staff_deactivated_by_a_move_is_not_listed_as_removed` (l.141), pelo fluxo real de movimento (ver achado 1 para o caminho PATCH) |
| AC26 | ✅ | `RemoveStaffTest.php › test_remove_and_restore_are_tenant_scoped` (l.159): 404 `STAFF_NOT_FOUND` e ficha alheia intacta (ressalva no achado 2) |
| AC27 | ✅ | `RemoveStaffTest.php › test_removed_at_backfill` (l.179): legado ganha `updated_at`, ativo e movido ficam nulos (ressalva no achado 3) |

Contagem: 8 ✅ / 0 ❌.

## Conferências pedidas

- **Não tocar:** `DeactivateStaffForMove.php:15` sem mudança; `PublicStaffData`, telas e `Schedule` fora do diff; nenhuma `Route::delete` nova (as existentes: `StaffSchedule/Routes/api.php:16` é de bloqueios). `UpdateTeamStaffActive.php` fora do diff: a revogação da T1 (l.39-45) segue intacta.
- **Fronteiras (G10):** mudanças só em `Team` (model, Data, mapper, Action) e no `StaffPhotoUrls.php:46` do orquestrador (repasse do campo). `ArchitectureTest` verde. Sem texto de UI, sem segredo, sem rota pública nova.
- **Migration** `2026_12_12_100000_add_removal_to_staff_table.php`:
  - Colunas e índice como a spec (02-spec l.153): l.26-28; `removed_by` sem FK, como pedido.
  - Backfill (l.35-45): `UPDATE staff ... WHERE active=false AND removed_at IS NULL AND NOT EXISTS (staff_moves from/to)`. SQL padrão, válido em SQLite e MySQL 8 (a subconsulta lê `staff_moves`, não a tabela atualizada); só foi executado em SQLite (`phpunit.xml:26`); em MySQL (`docker-compose.prod.yml:110`) não verificado. Idempotente pelo `whereNull('removed_at')` (l.39). `DB::table` não mexe em `updated_at`. Excluir também `to_staff_id` está certo: `CloseLoan.php:60` desliga a ficha de destino do empréstimo.
  - Isolamento: casa por `staff.id` (PK global), sem risco entre tenants.
  - `down` (l.47-53): remove índice e colunas; perde só o dado que a própria migration criou (aceitável). No MySQL a FK de `tenant_id` continua coberta por `(tenant_id, active)` e pelo unique `(tenant_id, user_id)` (`2026_11_20_130000_create_team_staff_tables.php:23-24`), então o `dropIndex` não falha. `down` não exercitado por teste.
- **Escolhas do executor:**
  - (a) Remover ficha já removida mantém o `removed_at`/`removed_by` originais (`UpdateStaffActive.php:30`): não contraria a spec; é idempotente.
  - (b) Remover ficha inativa por movimento a marca como removida (`UpdateStaffActive.php:27-30`): **contraria** a intenção da spec (02-spec l.47 "marca de remoção para não confundir com movimento de filial"; AC24). Ver achado 1.
  - (c) `COALESCE(updated_at, created_at, CURRENT_TIMESTAMP)` (migration l.44): não contraria; quando `updated_at` existe o valor é exatamente o do AC27, e o fallback só cobre linhas com `updated_at` nulo.
  - (d) `test_no_delete_route_for_staff` ignora URIs com `blocks` (`RemoveStaffTest.php:98-99`): não contraria; a única DELETE com `staff` hoje é de bloqueio de agenda. Uma rota DELETE de ficha (`.../staff/{id}`) ainda seria pega.

## Achados

### 1. IMPORTANTE — ficha inativa por movimento/empréstimo vira "removida" e pode voltar ativa com `removed_at`
- **Onde:** `backend/src/Domain/Team/Actions/UpdateStaffActive.php:27-30`.
- **O que está:** `{active:false}` grava `removed_at` em qualquer ficha, inclusive a que já estava inativa por movimento (`removed_at` nulo). Ela passa a aparecer em "Removidos", que é o que o AC24 proíbe. Além disso, quem reativa fichas por movimento não zera a marca: `PlaceStaffInUnit.php:22` e `CloseLoan.php:59` fazem `update(['active' => true])`. Resultado possível: `active=true` com `removed_at` preenchido, e o front (que separa por `removed_at`, 03-tarefas l.68) mostra um profissional ativo em "Removidos". Exemplo: empréstimo A→B, a dona de A manda `{active:false}` na ficha de origem, o empréstimo termina e `CloseLoan` religa a ficha de A, que continua com `removed_at`. Nenhum teste cobre isso.
- **O que deveria:** manter a regra "removido ⇔ `removed_at`" e o AC24 (02-spec l.47, l.96). Duas saídas: (i) só marcar na transição ativo→inativo, a mesma regra que a T1 já usa em `UpdateTeamStaffActive.php:39-43`, devolvendo a ficha sem mudança quando já está inativa sem `removed_at`; ou (ii) zerar `removed_at`/`removed_by` em `PlaceStaffInUnit` e `CloseLoan` ao religar. A (i) é a mais simples. Nos dois casos, acrescentar um teste em `RemoveStaffTest` que faça `PATCH {active:false}` numa ficha de origem de movimento e prove que ela não aparece como removida.

### 2. MENOR — AC26 testado só com outra organização, não com filial da mesma marca
- **Onde:** `backend/src/Domain/Team/Tests/Feature/RemoveStaffTest.php:159-177`.
- **O que está:** usa `barbershop('outra')`. O caso realista de "outra unidade" (dona da marca na matriz tentando o id de uma ficha da filial, ou com `X-Unit`, `StaffMoveFixtures.php:56`) não é exercitado.
- **O que deveria:** cobrir também a filial da mesma organização (03-tarefas l.8: "tenta o dado de outro tenant/unidade").

### 3. MENOR — teste do backfill não cobre `to_staff_id` nem o `down`
- **Onde:** `backend/src/Domain/Team/Tests/Feature/RemoveStaffTest.php:179-201`; migration l.43 e l.47-53.
- **O que está:** só a ficha de origem de um movimento é conferida; o ramo `orWhereColumn('staff_moves.to_staff_id', ...)` (destino de empréstimo encerrado, `CloseLoan.php:60`) não tem caso. O backfill roda sobre o esquema já migrado; `down` nunca roda.
- **O que deveria:** acrescentar uma ficha inativa que só aparece como `to_staff_id`, que deve ficar sem `removed_at` (AC27 cita `from_staff_id`/`to_staff_id`, 02-spec l.99).

### 4. MENOR — `commission_entries` contada sem nenhuma linha
- **Onde:** `backend/src/Domain/Team/Tests/Feature/RemoveStaffTest.php:75-90` e `:208-216`.
- **O que está:** o Arrange não cria lançamento de comissão; `0 == 0` não prova nada sobre essa tabela (a contagem de `staff` cobre o cascade de forma indireta).
- **O que deveria:** criar um `commission_entries` do profissional no Arrange (AC19, 02-spec l.92 e l.192: o risco é justamente o cascade).

## Veredito

- G5: ok (8/8 ACs com teste AAA).
- G6: ok com ressalva (achado 2).
- G10: ok nas fronteiras. O achado 1 é uma falha de regra de domínio dentro de `Team`.

**CORRIGIR**: o achado 1 (IMPORTANTE) quebra o invariante do AC24 por um caminho da própria API. Os MENORES podem entrar junto.

---

## Ciclo 1

Recorte: `git diff 34fd3ac..f4ecb20` (`UpdateStaffActive.php`, `RemoveStaffTest.php`) e `git diff origin/main..f4ecb20 -- backend` (8 arquivos, mesmos do ciclo 0). `git status --short` vazio. Gates: G2 reportado pelo executor com 578 testes OK (574 + 4 novos); G1/G2 sendo rerodados em paralelo, resultado não recebido por este revisor (não verificado).

### Correção do achado 1

- `backend/src/Domain/Team/Actions/UpdateStaffActive.php:28-32`: `{active:true}` zera `removed_at`/`removed_by`; `{active:false}` só grava `removed_at = now()` e `removed_by` quando `$staff->active` é verdadeiro (transição ativo→inativo). Ficha já inativa (por movimento ou já removida) não é tocada e a resposta devolve o estado atual (l.34). É a saída (i) do ciclo 0 e bate com a regra de transição da T1 (`UpdateTeamStaffActive.php:41-45`), que também não revoga sessões nesse caso.
- Ficha inativa por movimento não recebe a marca: provado por `RemoveStaffTest.php › test_removing_staff_already_off_by_a_move_does_not_stamp_removed_at` (l.203). Com o código antigo o teste falharia em `assertJsonPath('removed_at', null)` (l.216).
- A escolha (a) do ciclo 0 continua valendo: remover de novo mantém o `removed_at` original (`› test_removing_already_removed_staff_keeps_original_removed_at`, l.224).
- O caminho do exemplo do ciclo 0 (empréstimo A→B, PATCH `{active:false}` na origem, `CloseLoan` religa) está fechado: a origem está inativa durante o empréstimo (`MoveStaff.php:112`, `DeactivateStaffForMove`), então o PATCH não marca mais nada.

### `active=true` com `removed_at` ainda é possível? Sim, por `PlaceStaffInUnit`

`PlaceStaffInUnit.php:20-22` acha a ficha da unidade de destino por `user_id` e faz só `update(['active' => true])`; `ShowMovableStaff.php:19` só exige a origem ativa, nada olha a ficha de destino. Caminho real, todo pela API/tela atual (a tela já tem o interruptor ativo/inativo em toda ficha não pendente, `frontend/src/Domain/Team/TeamView.vue:200-205`):

1. Transferência A→B: ficha A1 inativa por movimento (sem marca), B1 ativa.
2. A dona remove B1 em B (ativa→inativa: `removed_at` gravado, `UpdateStaffActive.php:31`).
3. A dona restaura A1 em A (`UpdateStaffActive.php:29`). O AC25 da T3 (03-tarefas l.83, `STAFF_ACTIVE_ELSEWHERE`) não barra: B1 já está inativa.
4. A dona move o barbeiro A→B de novo: `PlaceStaffInUnit.php:22` religa B1 com `removed_at`/`removed_by` preenchidos.

Resultado: profissional ativo e reservável em B que a T4 vai listar em "Removidos" (o front separa por `removed_at`, 03-tarefas l.68). Variante pelo empréstimo: com o empréstimo A→B ativo, remover B1, restaurar A1, remover A1 (agora marcada) e o fim do empréstimo `CloseLoan.php:59` religa A1 com a marca. É mais forçado (4 passos); não verifiquei se algo encerra o empréstimo quando B1 é removida.

De quem é: da T2. A T2 introduz o invariante "removido ⇔ `removed_at`" (02-spec l.47) e o "Não tocar" da T2 só cita `DeactivateStaffForMove` (03-tarefas l.76), não `PlaceStaffInUnit` nem `CloseLoan`. Nenhuma tarefa seguinte (T3-T11, 03-tarefas l.79-204) mexe nessas duas Actions. O AC25 da T3 fecha só o caminho "restaurar ficha movida enquanto o barbeiro está ativo em outra unidade", não o passo 4. Isto é a metade (ii) do achado 1 do ciclo 0. Lá eu disse que a (i) bastava, e isso estava errado: a (i) não cobre a ficha que foi removida **enquanto ativa** e depois é religada por movimento.

### Testes novos (AAA)

| Teste | AAA | Prova o quê |
|---|---|---|
| `RemoveStaffTest.php › test_removing_staff_already_off_by_a_move_does_not_stamp_removed_at` (l.203) | ok (Arrange l.205-210, Act l.213, Assert l.216-221) | resposta, linha no banco (`removed_at`/`removed_by` nulos) e lista da equipe: AC24 pelo caminho PATCH |
| `› test_removing_already_removed_staff_keeps_original_removed_at` (l.224) | ok (o PATCH do Arrange, l.230, é preparação) | `removed_at` original mantido após 2 h (`travel`); não confere `removed_by` (sem impacto) |
| `› test_remove_and_restore_do_not_reach_staff_of_another_unit_of_the_same_brand` (l.241) | ok | 404 `STAFF_NOT_FOUND` nos dois sentidos para a ficha da filial da mesma marca, ficha intacta: resolve o achado 2 |
| `› test_removed_at_backfill_skips_staff_that_is_the_target_of_a_move` (l.261) | ok | ficha só como `to_staff_id` fica sem `removed_at`; falharia sem o ramo `orWhereColumn('staff_moves.to_staff_id', ...)` (migration l.37): resolve a parte `to_staff_id` do achado 3 |

### ACs (G5), ciclo 1

| AC | Status | Prova |
|---|---|---|
| AC17 | ✅ | `RemoveStaffTest.php › test_owner_removes_staff_and_it_leaves_booking` (l.33); a ficha da fixture está ativa, então a transição continua gravando `removed_at` (`UpdateStaffActive.php:30-31`) |
| AC18 | ✅ | `› test_owner_restores_staff` (l.55); ramo `UpdateStaffActive.php:28-29` não mudou de efeito |
| AC19 | ✅ | `› test_removing_never_deletes_rows` (l.75), `› test_no_delete_route_for_staff` (l.92) (achado 4 segue) |
| AC20 | ✅ | `› test_owner_cannot_remove_self` (l.105); o `throw` (l.23-24) vem antes da nova condição |
| AC23 | ✅ | `› test_barber_cannot_remove_or_restore` (l.120) |
| AC24 | ✅ | `› test_staff_deactivated_by_a_move_is_not_listed_as_removed` (l.141) e `› test_removing_staff_already_off_by_a_move_does_not_stamp_removed_at` (l.203). O caminho "removida enquanto ativa e religada por movimento" fica no achado 5 |
| AC26 | ✅ | `› test_remove_and_restore_are_tenant_scoped` (l.159) e `› test_remove_and_restore_do_not_reach_staff_of_another_unit_of_the_same_brand` (l.241) |
| AC27 | ✅ | `› test_removed_at_backfill` (l.179) e `› test_removed_at_backfill_skips_staff_that_is_the_target_of_a_move` (l.261) |

Contagem: 8 ✅ / 0 ❌. Ressalva: o "verde" depende do G2 do executor (578 OK). A reexecução em paralelo não chegou até mim.

### Situação dos achados

- Achado 1: **resolvido** no caminho PATCH. Sobra a metade (ii), registrada como achado 5.
- Achado 2: **resolvido** (l.241).
- Achado 3: **parcial**. `to_staff_id` coberto (l.261); `down` (migration l.41-47) segue sem teste. Continua MENOR.
- Achado 4: **aberto**. `RemoveStaffTest.php:75-90` não mudou no diff `34fd3ac..f4ecb20`. Continua MENOR.

### 5. IMPORTANTE — religar por movimento deixa `active=true` com `removed_at`
- **Onde:** `backend/src/Domain/Team/Actions/PlaceStaffInUnit.php:22` (caminho principal) e `backend/src/Domain/Team/Actions/CloseLoan.php:59` (variante).
- **O que está:** as duas fazem só `update(['active' => true])` e mantêm `removed_at`/`removed_by` de uma remoção anterior. O caminho real é o descrito acima (transferir, remover no destino, restaurar a origem, mover de volta). Nenhum teste cobre.
- **O que deveria:** manter "removido ⇔ `removed_at`" (02-spec l.47; AC18 define religar como `removed_at` nulo). A correção mínima, dentro de `Team`, é gravar `['active' => true, 'removed_at' => null, 'removed_by' => null]` em `PlaceStaffInUnit.php:22` e `CloseLoan.php:59`, com um teste em `RemoveStaffTest` (ou nos testes de `StaffMove`) que faça transferência A→B, remoção de B1, restauração de A1 e nova transferência A→B, e prove que B1 volta com `removed_at` nulo. Se o produto preferir recusar o movimento para uma unidade onde a ficha foi removida, isso é decisão do dono, fora deste parecer.

### Veredito (ciclo 1)

- G5: ok (8/8 ACs com teste AAA; G2 do executor 578 OK).
- G6: ok (achado 2 resolvido; isolamento de filial da mesma marca testado).
- G10: ok nas fronteiras. A correção e o achado 5 ficam dentro de `Team`, sem chamada nova entre domínios. O achado 5 é uma regra de domínio incompleta.

**CORRIGIR**: achado 5 (IMPORTANTE). MENORES abertos: 3 (`down`) e 4 (`commission_entries`).

---

## Ciclo 2

Recorte: `git diff f4ecb20..4710eee` (`PlaceStaffInUnit.php`, `CloseLoan.php`, `RemoveStaffTest.php` e este arquivo). `git diff --stat HEAD` vazio (nada não commitado). Gates: o executor reporta a suíte completa com 579 testes OK (578 + 1 novo), StaffMove 36 OK e Loan 24 OK; G1/G2 rerodados em paralelo, resultado não recebido por este revisor (não verificado).

### Correção do achado 5

- `backend/src/Domain/Team/Actions/PlaceStaffInUnit.php:22`: religar ficha existente agora grava `['active' => true, 'removed_at' => null, 'removed_by' => null]`. O ramo `create` (l.24) não precisa: ficha nova nasce sem marca.
- `backend/src/Domain/Team/Actions/CloseLoan.php:22`: a ficha de origem do empréstimo volta com `removed_at`/`removed_by` nulos. A ficha de destino (l.23) continua só `active=false`: se a dona a removeu durante o empréstimo, a marca fica e a ficha segue em "Removidos", o que está certo (inativa e removida). `update` via query builder não depende de `$fillable`, mas `removed_at`/`removed_by` já estão em `Staff.php:29-30`.
- Regra 0003/0009 (movimentos e empréstimos): a mudança só acrescenta colunas ao `update` que já existia. Quem decide se pode mover (`ShowMovableStaff.php:19`), quem desliga (`DeactivateStaffForMove.php:15`) e quem chama (`MoveStaff.php:66`, `ReturnFromLoan.php:36`) não mudaram. Religar uma ficha removida por movimento já acontecia antes da T2. Agora a ficha só deixa de carregar a marca. Isso bate com o AC18 (religar = `removed_at` nulo). Também atende a T10, que usa `PlaceStaffInUnit` para a ficha da dona antiga (02-spec l.142).

### Invariante "ficha ativa nunca tem `removed_at`/`removed_by`": quem grava `active=true` no backend

| Caminho | Situação |
|---|---|
| `Team/Actions/UpdateStaffActive.php:29` | zera a marca (ciclo 1) |
| `Team/Actions/PlaceStaffInUnit.php:22` | zera a marca (este ciclo) |
| `Team/Actions/PlaceStaffInUnit.php:24`, `CreateStaffInvite.php:28-32`, `CreateOwnerStaff.php:28-32` | `create` de ficha nova, sem marca. `CreateOwnerStaff.php:23-25` devolve a ficha existente sem gravar nada |
| `Team/Actions/CloseLoan.php:22` | zera a marca (este ciclo) |
| `Team/Support/BackfillOwnerStaff.php:29-34`, `BackfillStaffSchedule.php:51-56` | `insertGetId` de ficha nova, sem marca |
| `database/seeders/BranchDemoSeeder.php:59`, `DatabaseSeeder.php:116`, `PerformanceSeeder.php:85` | só seed (`firstOrCreate`/insert), fora do runtime |
| **`Team/Actions/LinkStaffUser.php:22-26`** | **mantém a marca**: `update(['user_id', 'name', 'active' => true])`. Ver achado 6 |

`Tenant/Actions/CreateTenant.php:29`, `SetTenantActive.php:23` e `Finance/Actions/*CommissionAdjustment.php` gravam `active` de outras tabelas, não de `staff`.

### Teste novo (AAA)

| Teste | AAA | Prova o quê |
|---|---|---|
| `RemoveStaffTest.php › test_move_back_to_a_removed_row_clears_the_removal_mark` (l.278) | ok: Arrange l.280-289 (transferência, remoção de B1 com `X-Unit`, restauração de A1, e a guarda `assertNotNull(removed_at)` na l.289 mostra que a marca existia), Act l.292 (nova transferência pela API), Assert l.295-298 (linha no banco: `active` true, `removed_at` e `removed_by` nulos) | é exatamente o caminho do achado 5, só pela API, com `move()` de `kind: transfer` (`StaffMoveFixtures.php:58-60`). Com o código de `f4ecb20` falharia na l.297. Detalhe sem impacto: `$barber` (l.283) não é usado |

### ACs (G5), ciclo 2

| AC | Status | Prova |
|---|---|---|
| AC17 | ✅ | `RemoveStaffTest.php › test_owner_removes_staff_and_it_leaves_booking` (l.33); `UpdateStaffActive.php` fora do diff deste ciclo |
| AC18 | ✅ | `› test_owner_restores_staff` (l.55); religar por movimento agora também deixa `removed_at` nulo (`› test_move_back_to_a_removed_row_clears_the_removal_mark`, l.278) |
| AC19 | ✅ | `› test_removing_never_deletes_rows` (l.75), `› test_no_delete_route_for_staff` (l.92) (achado 4 segue) |
| AC20 | ✅ | `› test_owner_cannot_remove_self` (l.105) |
| AC23 | ✅ | `› test_barber_cannot_remove_or_restore` (l.120) |
| AC24 | ✅ | `› test_staff_deactivated_by_a_move_is_not_listed_as_removed` (l.141), `› test_removing_staff_already_off_by_a_move_does_not_stamp_removed_at` (l.203) e `› test_move_back_to_a_removed_row_clears_the_removal_mark` (l.278) |
| AC26 | ✅ | `› test_remove_and_restore_are_tenant_scoped` (l.159), `› test_remove_and_restore_do_not_reach_staff_of_another_unit_of_the_same_brand` (l.241) |
| AC27 | ✅ | `› test_removed_at_backfill` (l.179), `› test_removed_at_backfill_skips_staff_that_is_the_target_of_a_move` (l.261) |

Contagem: 8 ✅ / 0 ❌. Ressalva: o verde vem do G2 do executor (579 OK); a reexecução paralela não chegou até mim.

### Situação dos achados

- Achado 5: **resolvido** no caminho de transferência (`PlaceStaffInUnit.php:22` + teste l.278). O ramo do empréstimo (`CloseLoan.php:22`) está corrigido, mas sem teste: achado 7.
- Achado 3: **parcial**, sem mudança (`down` sem teste). MENOR.
- Achado 4: **aberto**, sem mudança (`RemoveStaffTest.php:75-90`). MENOR.

### 6. MENOR — aceitar convite religa ficha pendente removida com a marca
- **Onde:** `backend/src/Domain/Team/Actions/LinkStaffUser.php:22-26` (chamado por `Orchestrator/StaffInvite/Actions/AcceptStaffInvite.php:45-49`).
- **O que está:** a ficha de convite pendente nasce `active=true` (`CreateStaffInvite.php:32`). O `PATCH {active:false}` não barra ficha pendente (`UpdateStaffActive.php:19-31` não olha `user_id`) e grava a marca. `ConsumeStaffInvite.php:30-33` só exige `user_id` nulo, não olha `active`. O aceite então grava `active=true` e mantém `removed_at`/`removed_by`. A tela não mostra o interruptor para pendente (`frontend/src/Domain/Team/TeamView.vue:200-201`), então só dá para chegar nisso chamando a API direto. Por isso é MENOR. Antes da T2 o aceite já religava a ficha desativada; a T2 só acrescenta a marca que fica para trás.
- **O que deveria:** pela mesma regra do achado 5 (02-spec l.47; AC18), gravar `'removed_at' => null, 'removed_by' => null` junto com `active => true` em `LinkStaffUser.php:25`. A outra saída, decisão de produto, é recusar o aceite de convite cuja ficha foi removida, em `ConsumeStaffInvite.php:31`. Pode ficar para a T3/T4 se o dono preferir, mas precisa ficar registrado.

### 7. MENOR — ramo do empréstimo corrigido sem teste
- **Onde:** `backend/src/Domain/Team/Actions/CloseLoan.php:22`.
- **O que está:** a mudança é a mesma linha da transferência, mas nenhum teste chega a `CloseLoan` com uma ficha de origem marcada. O teste l.278 só passa por `PlaceStaffInUnit`. As suítes Loan (24 OK, segundo o executor) mostram que nada quebrou, mas não provam a limpeza.
- **O que deveria:** um caso em `RemoveStaffTest` ou nos testes de empréstimo: empréstimo A→B, restaurar A1, remover A1 (marca gravada, `UpdateStaffActive.php:31`), encerrar o empréstimo (`ReturnFromLoan`), e conferir A1 com `active=true` e `removed_at`/`removed_by` nulos. Como MENOR é aceitável: o caminho tem 4 passos fora do fluxo normal, e a correção é uma linha idêntica à que já tem teste.

### Veredito (ciclo 2)

- G5: ok (8/8 ACs com teste AAA; G2 do executor 579 OK).
- G6: ok (sem mudança de escopo de tenant; `CloseLoan.php:22` continua `withoutTenantScope()->whereKey(...)` sobre o id que vem do empréstimo, como antes).
- G10: ok. As duas mudanças ficam em `Team/Actions`, sem import novo entre domínios.

**APROVADA**: nenhum CRITICAL ou IMPORTANTE aberto. MENORES abertos: 3 (`down`), 4 (`commission_entries`), 6 (`LinkStaffUser`) e 7 (teste do empréstimo).
