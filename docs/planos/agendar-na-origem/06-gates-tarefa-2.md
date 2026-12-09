# 0009 T2 — gates (rotina 09/12 08:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test` passed no projeto todo (linkcut-verificador) |
| G2 testes + arquitetura | ✅ | suíte completa 493 testes, 2457 asserções, 0 falhas (com os 2 testes de borda); `LoanOriginGuardTest` 8/48; `ArchitectureTest` ✅; `QueryBudgetTest` 9/38 ✅. Warnings só do dotenv sem `backend/.env` (ambiente) |
| G3 front | n.a. | front intocado |
| G4 dependências | n.a. | sem dependência nova |
| G5 ACs | ✅ | 7/7 (`07-revisao-tarefa-2.md`) |
| G6 isolamento/segurança | ✅ | consulta na origem em `currentTenant->run(from_tenant_id)` (`ManageLoan.php:78`); `loan()` com `owner()` antes da trava; AC6 provado |
| G7 performance | n.a. | rota de dono, sem rota pública; 1 consulta a mais por estender/tornar definitivo, sem entrada nova no `QueryBudgetTest` |
| G8 navegador | n.a. | sem tela; smoke na T4 |
| G9 escopo | ✅ | `git diff --stat` só com os 4 arquivos permitidos |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet): APROVADA COM RESSALVAS, 0 bloqueante, 0 maior, 3 MENOR |

Ciclos de correção: 1 (M1 e M2 da revisão: testes da ordem Q4 e da borda `date == nova data`). M3 sem ação (AC diz "como hoje").
