# G7 Performance - tarefa 2 (0010, lixeira de profissionais)

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Rota/página pública tocada (k6, Lighthouse) | p95 21 ms; LH >= 93 | n.a. | n.a.: diff não toca rota pública (`git diff --stat origin/main`: Team, StaffPhotoUrls, migration, QueryBudgetTest, RemoveStaffTest). Dono, se quiser: `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js` |
| QueryBudget (`phpunit --filter=QueryBudget`) | 10 testes | 11 testes, 47 asserções, OK | ✅ |
| Caso novo da lista da equipe | sem budget para `/api/team/staff` | `backend/tests/Feature/QueryBudgetTest.php:135-155` | ✅ |
| Orçamentos existentes afrouxados | - | diff só adiciona 22 linhas (`QueryBudgetTest.php:135-156`), nenhuma remoção | ✅ |
| Índice `(tenant_id, active, removed_at)` | - | criado em `backend/database/migrations/2026_12_12_100000_add_removal_to_staff_table.php:22` | irrelevante para a lista (abaixo) |

## Evidências
- O teste mede 1 membro (`:139`) e depois 5 (1 + 4 removidos com `active=false`, `removed_at=now()`, `:140-147`) pelo mesmo `GET /api/team/staff`, via `countQueries` (`:342-352`, `DB::listen`), e compara com `assertSame` (`:152`); também confere 5 itens (`assertJsonCount(5)`, `:150`).
- Limite do teste: removidos não têm permissões nem foto, então só prova o `with('permissions')` (`src/Domain/Team/Actions/ListStaff.php:17`) sem N+1 para eles. `removed_at` no mapper é só campo (`StaffDataMapper.php:33`), sem consulta extra. Em `StaffPhotoUrls` a mudança é uma linha (`removed_at: $member->removed_at`), sem consulta.
- Índice: a lista é `Staff::query()->with('permissions')->orderBy('id')` (`ListStaff.php:17`), filtrada só pelo escopo de tenant (não verificado o SQL do escopo) e, opcionalmente, por `user_id` (`:18-20`). Não filtra `active` nem `removed_at`, então o índice não serve a esta consulta. Ele só ajudaria uma consulta futura filtrando por `active`/`removed_at`; custa escrita em `staff`, tabela pequena. Sem EXPLAIN e sem carga rodados: não verificado em plano real.

## Veredito: G7 ✅ (k6 e Lighthouse n.a.)
