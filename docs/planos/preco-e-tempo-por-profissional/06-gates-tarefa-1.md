# Gates da tarefa 0006 T1 — Regras do agendamento e da equipe (commits f6c3017, f17ae1b, 6708b83, 41e6015 wip)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed (depois do ciclo 2) |
| G2 testes backend | ✅ | `vendor/bin/phpunit` (APP_LOCALE=pt_BR, APP_KEY efêmera só por variável): 640 testes, 3322 assertions, 0 falhas; `ArchitectureTest` e `QueryBudgetTest` dentro da suíte. `php artisan test` também 0 falhas, com warnings de `file_get_contents` do `.env` inexistente (ambiente) |
| G3 frontend | n.a. | `git diff --name-only origin/main -- frontend/` vazio |
| G4 dependências | ✅ | sem dependência nova (composer.json/lock intocados); 13 advisories pré-existentes (guzzle, laravel/framework, pulse, lcobucci/jwt, livewire, phpseclib), já nas perguntas ao dono |
| G5 ACs | ✅ | AC1-AC5 e AC9 em `StaffAgendaTest`, AC6-AC7 em `NewStaffServicesTest`, AC8 em `StaffServicesTest` (nomes exigidos no plano); revisão 9/9 |
| G6 isolamento | ✅ | ciclo 2: `NewStaffServicesTest::test_barber_of_another_tenant_does_not_change_the_links_of_a_new_barber` falha sem o filtro `staff.tenant_id` (`SeedStaffSchedule.php:60`; prova do executor: "Failed asserting that an array does not contain 5", filtro restaurado, arquivo sem diferença); `StaffAgendaTest::test_availability_ignores_a_barber_of_another_tenant` |
| G7 performance | n.a. (ressalva) | `QueryBudgetTest` verde (12 testes); ramo com `staff_id` +1 SELECT em `staff_services` sem N+1 (`06-gates-tarefa-1-g7.md`); k6 n.a. (sem Docker/k6 na nuvem). Comando para o dono: `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js` (p95 21 ms página, 15 ms horários) |
| G8 smoke | n.a. | sem tela nesta tarefa |
| G9 escopo | ✅ | 7 arquivos de backend da lista da tarefa + docs desta pasta; nenhum "Não tocar" alterado |
| G10 revisão | ✅ | sonnet; ciclo 0 REPROVADA (1 IMPORTANTE: isolamento sem teste), ciclo 1 REPROVADA (teste não falharia sem o filtro), ciclo 2 APROVADA (`07-revisao-tarefa-1.md`) |

## MENOR aberto
2. `AcceptOwnershipTransfer.php:129` também chama `forStaff`: a ex-dona mantida como barbeiro passa a receber só a interseção dos serviços dos outros barbeiros (antes, todos). Sem teste nem nota na decisão: pergunta ao dono no painel.
4. Ramo com `staff_id` fora do `QueryBudgetTest`; k6 com o dono.
5. `NewStaffServicesTest.php:205-207` acopla o Arrange à função testada (aceitável).
6. Teste do fallback depende do catálogo padrão (executor diz que já compara com `tenantServiceIds()`).
- Desvio do plano, aceito pela revisão como seguro: barbeiros sem nenhum serviço em comum → o novo é ligado a todos (`SeedStaffSchedule.php:73-74`), porque lista vazia já significa "faz tudo" (`StaffServiceCoverage.php:34`). Coberto por `test_new_barber_gets_every_service_when_the_others_share_none`.
