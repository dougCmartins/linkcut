# 0004 · T1 — gates (rotina 2026-12-07, 13:45)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | `{"tool":"pint","result":"passed"}` (linkcut-verificador, após a correção) |
| G2 | `php artisan test` (+ `--filter` AgendaScopeTest, BookingRequestsTest, ArchitectureTest, QueryBudgetTest) | ✅ | completo 375 passed (1905 assertions); AgendaScopeTest 5 passed; BookingRequestsTest 5; ArchitectureTest 2; QueryBudgetTest 8 |
| G3 | `git status --short frontend` | n.a. | saída vazia: front intocado |
| G4 | `git status` de composer.*/package*.json | n.a. | sem dependência nova |
| G5 | ACs × testes | ✅ | `07-revisao-tarefa-1.md` (1º ciclo ❌: faltava teste do teto de 200 e da ordem; corrigido por `AgendaScopeTest › test_the_cap_and_chronological_order_hold_after_the_filter`) |
| G6 | isolamento | ✅ | `AgendaScopeTest › test_whole_unit_scope_lists_every_staff_of_the_current_unit_only` (barbearia `navalha` não aparece) |
| G7 | — | n.a. | sem endpoint novo nem rota pública; só um `where` na mesma consulta |
| G8 | — | n.a. | sem tela; smoke na T3 |
| G9 | `git status --short`, `git diff --stat` | ✅ | só os 7 arquivos de `backend/src/Domain/Schedule/` da tarefa |
| G10 | linkcut-revisor (sonnet, contexto novo) | ✅ | `07-revisao-tarefa-1.md`, reavaliação: 0 CRITICAL, 0 IMPORTANTE |

Commit: `ad23053` · merge na `main`: `7e6ccba`.
