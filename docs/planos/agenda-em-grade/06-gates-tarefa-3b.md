# Gates — 0007 T3b (`GET schedule/grid` para o barbeiro)

Rotina 21/12, 18:45. Executor: `linkcut-implementador` (opus: dado pessoal e permissão). Commit `a9a9c90`.

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` → passed |
| G2 PHPUnit | ✅ | `vendor/bin/phpunit` → OK (884 tests, 4391 assertions), repetida depois do último ajuste de teste; inclui `ArchitectureTest` e `QueryBudgetTest` |
| G3/G4 | n.a. | sem frontend e sem dependência nova |
| G5/G6/G10 revisão | ✅ | `07-revisao-tarefa-3b.md`: APROVADA, 10/10 ACs, 3 MENOR |
| G7 performance | ✅ | barbeiro 13 consultas constantes (1/5 barbeiros; sonda com 21 atendimentos e 5 exceções), dona segue em 7; sem N+1. k6/Lighthouse n.a. (rota autenticada) |
| G8 navegador | n.a. | sem tela |
| G9 | ✅ | só os 3 arquivos da tarefa; sem migração nem rota nova |

- **MENOR da revisão:** M1 (barbeiro com `manage_own_blocks` e sem `see_unit_agenda`) coberto em `test_flags_match_what_the_write_routes_accept`; M2 (metade "cancelar" do AC-T3g) escrita na T4; M3 (nota da própria coluna) em "Perguntas para o dono".
- **Risco baixo:** `ShowAgendaGrid.php:55` relê a ficha que `ResolveAgendaScope.php:37` já leu (+2 consultas fixas, só barbeiro). Evitar exige mudar o `ResolveAgendaScope`, fora desta tarefa.
