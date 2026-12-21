# Gates — 0007 T3 (`GET schedule/grid` para a dona)

Rotina 21/12, 13:45. Executor: `linkcut-implementador` (opus: rota nova que cruza Schedule e Team).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` → passed |
| G2 PHPUnit | ✅ | `vendor/bin/phpunit` → OK (874 tests, 4328 assertions), com `ArchitectureTest` e `QueryBudgetTest`; filtro da tarefa OK (21 tests, 92 assertions) |
| G3/G4 front | n.a. | sem frontend |
| G5/G6/G10 revisão | ✅ | `07-revisao-tarefa-3.md`: APROVADA, 17/17 ACs, 2 MENOR (vão para a T3b) |
| G7 performance | ✅ | `linkcut-performance`: **7 consultas** para a dona com 1/5 barbeiros, 1/20 atendimentos e 0/5 exceções (Q1-Q2 tenant, Q3 `booking_requests`, Q4 `staff` + subselects `staff_moves`, Q5-Q7 horas/exceções/bloqueios); sem N+1; índices existentes. Risco baixo: `staff_moves.from_staff_id`/`to_staff_id` sem índice próprio (já está em "Perguntas para o dono"). k6/Lighthouse n.a. (rota autenticada) |
| G8 navegador | n.a. | sem tela |
| G9 | ✅ | sem migração; 1 `require` em `backend/routes/api.php:17` |

Desvios aceitos pela revisão: barbeiro barrado antes de resolver o escopo (falha fechada até a T3b, `ShowAgendaGrid.php:47`); coluna extra para atendimento em qualquer status (R2 ampliada, ver `03-tarefas.md`); AC4 com `2026-02-30` e `21/10/2026` a mais.
Para a T3b: M1 (caso de teste com barbeiro desativado que só tem atendimento cancelado) e M2 (`DB::listen` provando que o barbeiro não lê `booking_requests`, ou o equivalente no caminho novo) e um caso de orçamento de consultas para o barbeiro.
