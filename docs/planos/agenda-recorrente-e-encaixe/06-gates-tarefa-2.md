# Gates da tarefa 0011 T2 — `StaffSlotCheck` e `GET schedule/free-times` (commit e71ee84)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed |
| G2 testes backend | ✅ | `vendor/bin/phpunit` (APP_KEY efêmera, APP_LOCALE=pt_BR por variável): OK (664 tests, 3430 assertions); `--filter=PanelFreeTimesTest` 8 tests; `--filter=QueryBudgetTest` 14 tests; `ArchitectureTest` dentro |
| G3 frontend | n.a. | sem arquivo de frontend |
| G4 dependências | n.a. | `composer.json`/`composer.lock` sem mudança |
| G5 ACs | ✅ | AC39-AC42, AC6/AC7 (base), AC15 em `PanelFreeTimesTest.php`; AC43 em `QueryBudgetTest.php:177-198`; AC-T2a: `--filter=PublicBooking` OK (49 tests, 212 assertions) antes e depois da extração, nenhum teste existente editado |
| G6 isolamento | ✅ | `PanelFreeTimesTest::test_scope_and_tenant` (barbeiro → colega 403 `BOOKING_FORBIDDEN`; outra unidade 404) |
| G7 performance | com ressalva | QueryBudget: contagem igual com 1 e 5 profissionais; extração sem consulta nova no público (`StaffSlotCheck.php:41-59`, mesmas 3 leituras na mesma ordem). k6 não rodado (stack fora): `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js`, base `docs/performance.md` (p95 21 ms página, 15 ms horários) |
| G8 smoke | n.a. | sem tela |
| G9 escopo | ✅ | 10 arquivos de backend da lista da tarefa + `backend/routes/api.php` (1 `require`, necessário: as rotas do Orchestrator entram por `require`); nada de "Não tocar" |
| G10 revisão | ✅ | `07-revisao-tarefa-2.md`: APROVADA no ciclo 0 (sonnet), 0 IMPORTANTE, 3 MENOR |

## MENOR aberto
1. `ListPanelFreeTimes.php:38` sem `bookableOn` (o público usa em `RequestBooking.php:130`): conferir na T3.
2. `PanelFreeTimesTest.php:104,110`: o 404 de outra unidade só confere o status; falta teste do barbeiro sem registro de equipe.
3. `QueryBudgetTest.php:185-197`: sem aquecimento próprio para a medição com 5 profissionais.
