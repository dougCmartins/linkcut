# Gates da tarefa 13 (0011) — 20/12

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | `passed` (verificador) |
| G2 | `vendor/bin/phpunit` (APP_LOCALE=pt_BR) | ✅ | 809 testes, 4159 asserções, 0 falhas; `ArchitectureTest` e `QueryBudgetTest` incluídos; `--filter=PublicBooking` 49/212 antes, 54/252 depois |
| G3 | — | n.a. | frontend não tocado |
| G4 | `composer audit --no-dev` | n.a. (sem dependência nova) | advisories antigos de symfony/* já nas Perguntas para o dono e B-0002 |
| G5 | revisão | ✅ | 9 ACs ✅ (`07-revisao-tarefa-13.md`) |
| G6 | revisão | ✅ | `test_other_tenant_override_is_ignored` (AC73) |
| G7 | `QueryBudgetTest` + k6 | ✅ com ressalva | budget verde, contagem constante com 0/1/5 exceções; teto do pedido público 24→25 (1 leitura de exceções); k6 pendente: `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js` (p95 base 21 ms página, 15 ms horários) |
| G8 | — | n.a. | só backend |
| G9 | `git status`/`git diff --stat` | ✅ | só arquivos da tarefa |
| G10 | `linkcut-revisor` (opus) | ✅ | APROVADA, 0 CRITICAL, 0 IMPORTANTE, 4 MENOR (leitura de exceções dentro do loop memoizada; +1 consulta por `forDay` na série; saídas de PublicBooking e k6 não anexadas) |
