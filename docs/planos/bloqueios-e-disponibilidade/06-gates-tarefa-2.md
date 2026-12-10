# Gates — 0005 T2 (autorização dos bloqueios e isolamento)
Rotina 2026-12-10 08:45 · branch `claude/rotina-linkcut-qkas0w` · commits `ee19728` (wip), `e9e6285` (testes corrigidos).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` em `StaffSchedule/` e `FindStaffByUserInCurrentUnit.php`: passed (`linkcut-verificador`) |
| G2 PHPUnit | ✅ | `vendor/bin/phpunit`: OK (518 tests, 2588 assertions); `--filter StaffBlocks`: OK (12 tests, 65 assertions); `ArchitectureTest` verde |
| G3/G4 | n.a. | sem front nem dependência nova |
| G5 ACs | ✅ | AC3-AC10b provados (`08-revisao-tarefa-2.md`, ciclo 1); lote (AC3/AC6/AC8) fica para a T4 pelo provider `blockRoutes` |
| G6 isolamento | ✅ | ciclo 1: teste do AC7b agora falha sem o escopo de tenant (staff de B inativo e sem a chave) |
| G7 performance | ✅ | lista: dona 5 queries, barbeiro 9 (+2 fixas), sem N+1; `QueryBudgetTest` OK (`07-performance-tarefa-2.md`) |
| G8 navegador | n.a. | sem navegador na nuvem; tarefa só de API (smoke junto com a T8, "Minha agenda") |
| G9 registros | ✅ | este arquivo, `00-status.md`, decisão 0005 seção 7, painel, feitos |
| G10 revisão | ✅ | `linkcut-revisor` (modelo padrão, por ser isolamento): ciclo 0 reprovado (1 MAIOR, 3 MENOR em testes), ciclo 1 aprovado |

Nota: `php artisan test` mostra WARN em todos os testes por falta de `.env` na nuvem; o resultado limpo vem do `vendor/bin/phpunit`.
Pendência para o dono (MENOR 4): `02-spec.md:104` descreve `findStaff` antes da permissão; o código confere a permissão do barbeiro antes (exigido pelo AC7b, mais seguro). Ajustar o texto da spec.
