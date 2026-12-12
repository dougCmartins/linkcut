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
