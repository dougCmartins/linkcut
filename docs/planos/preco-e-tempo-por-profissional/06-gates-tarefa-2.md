# Gates da tarefa 0006 T2 — API da tela do serviço (commits 8852b29, 248a179 wip; 5532051)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed (depois do ciclo de correção dos testes) |
| G2 testes backend | ✅ | `php artisan test` (APP_LOCALE=pt_BR, APP_KEY efêmera só por variável): 651 testes (620 com warning de `file_get_contents` do `.env` inexistente, 31 passed), 3379 asserções, 0 falhas/erros (JUnit); `ArchitectureTest` e `QueryBudgetTest` dentro da suíte |
| G3 frontend | n.a. | `git diff --stat origin/main -- frontend` vazio |
| G4 dependências | ✅ | composer.json/lock intocados; advisories pré-existentes (já nas perguntas ao dono) |
| G5 ACs | ✅ | AC10-AC17 em `backend/src/Domain/Orchestrator/ServiceStaff/Tests/Feature/ServiceStaffTest.php` (nomes exigidos no plano), AC18 em `backend/tests/Feature/QueryBudgetTest.php:135-153`; revisão 9/9 |
| G6 isolamento | ✅ | `ServiceStaffTest::test_other_tenant_staff_and_service_are_not_found` (staff_id e serviceId do outro tenant → 404, nada gravado, lista sem vazamento); `test_non_owner_is_rejected` (403 `OWNER_REQUIRED`); sem cache a invalidar (spec seção 1) |
| G7 performance | ✅ | `06-gates-tarefa-2-g7.md`: 2 consultas fixas em `ListStaffWithServiceIds.php:17-22`; QueryBudget 1 vs 5 barbeiros verde; nenhuma rota/página pública tocada (k6/Lighthouse n.a.) |
| G8 smoke | n.a. | sem tela nesta tarefa |
| G9 escopo | ✅ | 11 arquivos de backend da lista da tarefa (+ `routes/api.php:35`, `require` das rotas novas, mesmo padrão do StaffSchedule) e docs desta pasta; nenhum "Não tocar" alterado |
| G10 revisão | ✅ | sonnet, ciclo 0 APROVADA, 0 IMPORTANTE, 5 MENOR (`07-revisao-tarefa-2.md`); MENOR 1-3 (testes) corrigidos no ciclo de correção |

## Desvios aceitos pela revisão
- `staff_id` de barbeiro inativo no `PUT` → 404 `STAFF_NOT_FOUND` (coberto por `test_inactive_barber_of_the_unit_is_not_found`).
- Barbeiro ativo sem ligação ("faz tudo") deixado fora da lista → 422 em `staff_ids` (regra R3 da spec; `test_active_barber_with_no_links_left_out_of_the_list_is_refused`). Efeito: enquanto houver barbeiro "faz tudo", a dona precisa incluí-lo ao restringir um serviço.
- Código de erro em `code` na raiz do envelope (padrão dos testes existentes).

## MENOR aberto
4. `UpdateServiceStaff.php:26-57` sem `lockForUpdate`: dois `PUT` simultâneos podem deixar barbeiro com 0 ligações ou dar 500 no índice único. Risco baixo (só a dona edita).
5. `UpdateServiceStaff.php:41` devolve a chave crua `last_service`: a T3 (tela) precisa traduzir.
