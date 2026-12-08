# 0009 T1 — gates (rotina 08/12 18:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test` passed (linkcut-verificador) |
| G2 testes + arquitetura | ✅ | suíte completa 485 testes, 2409 asserções, 0 falhas (após a correção do M1); `LoanReturnAvailabilityTest` 8 testes/51 asserções; `ArchitectureTest` ✅; `QueryBudgetTest` 9/38 ✅. Warnings só do dotenv sem `.env` |
| G3 front | n.a. | front intocado |
| G4 dependências | n.a. | sem dependência nova |
| G5 ACs | ✅ | 9/9 após a reavaliação (`07-revisao-tarefa-1.md`, "Reavaliação M1"); AC7 "definitivo" provado por "qualquer um", ressalva pelo `staff_id` (Q2, anterior à T1) |
| G6 isolamento/segurança | ✅ | leituras novas partem de `Staff` (escopo de tenant); AC6 em `LoanReturnAvailabilityTest` |
| G7 performance | ⚠️ | `06-gates-tarefa-1-g7.md`: sem N+1 (`QueryBudgetTest` novo); sem índice em `staff_moves.from_staff_id`/`to_staff_id` (anterior); k6 n.a. (stack fora) |
| G8 navegador | n.a. | sem tela; smoke na T4 |
| G9 escopo | ✅ | `git diff --stat` só com os arquivos permitidos |
| G10 revisão independente | ✅ | `linkcut-revisor` (modelo padrão; reavaliação em sonnet): APROVADA, 1 MAIOR corrigido, 6 MENOR |

Ciclos de correção: 1 (M1: faltava o teste do "tornado definitivo").
