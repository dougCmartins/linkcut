# 07 - Performance, tarefa 2 (0005 T2, listar bloqueios)

G7: ✅ (sem N+1; custo extra fixo de 2 consultas só para barbeiro, que antes era 403).
Medido em SQLite em memória (phpunit.xml:26-27), commit ee19728. Base: `docs/performance.md` (regra: consultas não crescem com os dados, testes em `tests/Feature/QueryBudgetTest.php`).

## Tabela

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Consultas, GET `/api/team/staff/{id}/blocks`, dona, 1 bloqueio | 5 (0 de `ensureOwner` + 2 de `FindStaffById` + 1 lista + 2 de tenant; derivado do diff, não rodado no código antigo) | 5 (medido) | ✅ igual |
| Consultas, mesma rota, dona, 10 bloqueios | n.a. | 5 (medido) | ✅ não cresce com os dados |
| Consultas, mesma rota, barbeiro com `manage_own_blocks`, 10 bloqueios | n.a. (era 403 `OWNER_REQUIRED`, só dona entrava: ManageStaffSchedule.php, diff `ensureOwner` removido) | 9 (medido) | ✅ aceitável |
| Consultas extras do `authorizeBlocks` para barbeiro | n.a. | 2: `staff` por `user_id` + `staff_permissions` (FindStaffByUserInCurrentUnit.php:16-21, `with('permissions')`) | ✅ fixas, sem laço |
| N+1 no diff | n.a. | não: `ListStaffTimeBlocks.php:15-30` é 1 consulta + `map` sem relação; `authorizeBlocks` (ManageStaffSchedule.php:102-122) não tem laço | ✅ |
| `QueryBudgetTest` | n.a. | `vendor/bin/phpunit --filter=QueryBudgetTest`: OK (10 tests, 43 assertions) | ✅ |
| Rota coberta pelo `QueryBudgetTest`? | n.a. | não (grep "block" só acha um comentário, linha 109) | ⚠️ ver achado 1 |
| k6 `loadtest/public.js` | n.a. | n.a.: rota autenticada, sem rota pública nova ou tocada | n.a. |
| Lighthouse | n.a. | n.a.: sem página pública tocada | n.a. |

## Detalhe das consultas (medido com `DB::enableQueryLog` em teste temporário fora do repositório)

Dona (5): `tenants` (organização) , `tenants` (id), `staff` por id + tenant, `staff_permissions`, `staff_time_blocks`.

Barbeiro (9): 2 de `tenants`, `staff` por `user_id` (autorização própria), `staff_permissions`, `staff` por id (`FindStaffById`), `staff_permissions`, `staff_time_blocks`, mais 2 no fim (`staff` por `user_id` sem escopo de tenant + `staff_permissions`).

Essas 2 finais não vêm do `authorizeBlocks` (a consulta dele tem `tenant_id` no filtro). Provável origem, não confirmada rodando: o middleware `app/Http/Middleware/RedactMoneyForStaff.php`, que usa `FindStaffPermissionsForUser` e já existia. Custo de todas as rotas de barbeiro, não da tarefa.

## Achados

1. (baixo) A rota de bloqueios não tem budget no `QueryBudgetTest`. Sugestão: um teste "dona e barbeiro listam bloqueios com o mesmo número de consultas para 1 ou 10 bloqueios". Não editei o repositório.
2. (baixo, otimização opcional) No caminho do barbeiro, `FindStaffById` (staff + permissions) repete a leitura que `FindStaffByUserInCurrentUnit` já fez do mesmo staff quando `$own->id === $staff->id`. Poupa 2 consultas, mas a ordem atual (404 antes de 403) é intencional (ManageStaffSchedule.php:117); não vale mudar sem necessidade.

## Reprodução

Teste temporário: `/tmp/claude-0/-home-user-linkcut/62560414-5f06-5d72-a7bd-1e134d58416c/scratchpad/BlocksQueryCountTest.php`, rodado com
`cd backend && APP_KEY=... APP_ENV=testing APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR vendor/bin/phpunit <caminho do teste>`.
Observação: `php artisan test --filter=QueryBudgetTest` neste ambiente deu 10 warnings de `file_get_contents` (ambiente sem `.env`, o teste não executou); o `vendor/bin/phpunit` direto passou. O dono pode rodar `docker compose exec backend php artisan test --filter=QueryBudgetTest`.
