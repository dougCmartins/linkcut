# G7 Performance - tarefa 2 (API team/service-staff)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G7 AC18 caso existe | `grep -n service_staff backend/tests/Feature/QueryBudgetTest.php` | ok | QueryBudgetTest.php:135-153: mede `countQueries` com 1 barbeiro e com 5 (assertJsonCount 1 e 5) e exige `assertSame`. |
| G7 AC18 passa | `cd backend && APP_KEY=<aleatória> APP_LOCALE=pt_BR APP_FALLBACK_LOCALE=pt_BR vendor/bin/phpunit tests/Feature/QueryBudgetTest.php` | ✅ | `OK (13 tests, 57 assertions)`; filtrado: `OK (1 test, 5 assertions)`. Via `php artisan test` os testes aparecem como WARN só porque o artisan tenta ler um arquivo de ambiente ausente (aviso `file_get_contents ... Failed to open stream`); nenhuma falha de asserção. |
| G7 sem N+1 | leitura de código | ✅ | ListStaffWithServiceIds.php:17 (1 consulta: barbeiros ativos); :18-22 (1 consulta `whereIn staff_id` + `groupBy` em memória); :24-28 `map` só usa coleções já carregadas, sem acesso a relação nem query no loop. Total 2 consultas fixas. |
| G7 rota/página pública não tocada | `git diff --stat origin/main` | ✅ | 11 arquivos, todos novos/alterados em `routes/api.php` (+1, grupo autenticado team), Orchestrator/ServiceStaff, Domain/Team e QueryBudgetTest; nenhum arquivo de rota/controller/ação de `public/{slug}`, nem frontend. O AC12 só lê `public/{slug}/staff` sem mudá-lo. |
| G7 k6 (loadtest/public.js) | `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js` | n.a. | Nenhuma rota pública alterada (linha acima) e Docker indisponível na nuvem. Dono roda o comando se quiser confirmar a base (p95 21 ms). |
| G7 Lighthouse | `npx --yes lighthouse@12 <url local> --preset=perf --form-factor=mobile ...` | n.a. | Nenhuma página pública tocada; stack local indisponível. Base: Lighthouse celular >= 93, CLS ~ 0. |

Medida | Base | Agora | Veredito
---|---|---|---
Consultas GET team/service-staff, 1 vs 5 barbeiros | iguais (AC18) | iguais, teste passa | ✅
p95 página pública | 21 ms | n.a. (não medido) | n.a.
Lighthouse celular | >= 93 | n.a. (não medido) | n.a.

Veredito G7: ✅ (k6 e Lighthouse n.a.).
