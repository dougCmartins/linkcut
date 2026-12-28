# Gates da T9 (fechamento da Fase A) — 2026-12-28, rotina 18:45

Commit: `2943de9`.

| Gate | Resultado | Evidência |
|---|---|---|
| G1 | ✅ | `pint --test` nos PHP alterados, exit 0 |
| G2 | ✅ | `php artisan test` completo: 0 falhas, 5814 asserções (1086 "warnings"; causa não investigada, os visíveis são de `file_get_contents`, sem `.env`) |
| G3 | ✅ | typecheck ok; Vitest 140 arquivos, 1165 testes, 0 falhas; build ok |
| G4 | ✅ com registro | `npm audit --omit=dev` 0; `composer audit --no-dev` sai 1 (`egulias/email-validator` high, `league/commonmark`, `nette/utils`), lock sem mudança na tarefa: vira B-0040 |
| G5 | ✅ | `07-revisao-tarefa-9.md` |
| G6 | ✅ | idem |
| G7 | ✅ | `QueryBudgetTest` verde, com o caso novo da exportação; k6 n.a. (nenhuma rota pública) |
| G8 | n.a. | sem navegador na nuvem; AC35 (375 px) fica com o smoke do dono |
| G9 | ✅ | `ArchitectureTest` verde, sem alteração |
| G10 | ✅ | `07-revisao-tarefa-9.md`: APROVADA, 2 MENOR |

## Pendências MENOR (não bloqueiam)
- N1: falta teste que aceite cursor com data igual a `to` (`SliceCursor.php:59`).
- N2: `'0,00'` literal no script de `CashierView.vue:169`.
