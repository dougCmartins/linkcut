# Gates — 0005 T3 (aviso de conflito ao criar bloqueio)
Rotina 2026-12-10 13:45 · branch `claude/rotina-linkcut-bwzdxi` · commit `1897c59`.

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` no backend inteiro: passed (`linkcut-verificador`) |
| G2 PHPUnit | ✅ | `vendor/bin/phpunit`: OK (524 tests, 2606 assertions), inclui `CreateBlockConflictTest` (6 testes) e `ArchitectureTest` |
| G3/G4 | n.a. | sem front nem dependência nova |
| G5 ACs | ✅ | AC11, AC12, AC13, resposta sem dados de cliente (`07-revisao-tarefa-3.md`) |
| G6 isolamento | ✅ | agendamento de outra unidade com o mesmo `staff_id` não conta (`test_booking_of_another_unit_is_not_counted`) |
| G7 performance | ✅ | 7 queries com 1 e com 10 conflitos, 1 em `booking_requests` (`06-gates-tarefa-3-g7.md`); rota pública não tocada |
| G8 navegador | n.a. | sem navegador na nuvem; tarefa só de API (smoke junto com a T8, "Minha agenda") |
| G9 registros | ✅ | este arquivo, `00-status.md`, decisão 0005 seção 7, painel, feitos |
| G10 revisão | ✅ | `linkcut-revisor` (sonnet): aprovada no ciclo 0, 3 MENOR |

MENOR (não bloqueiam, registrados): 1) falta teste de adjacência exata na borda (`ManageStaffSchedule.php:147`); 2) comparação por string depende do formato `H:i` (`:143-148`), sem comentário; 3) `StaffScheduleController.php:50` mudou só o tipo de retorno, fora da lista literal de arquivos da tarefa (necessário).
