# 0011 T10 — gates (19/12, rotina 13:45)

| Gate | Resultado | Evidência |
|---|---|---|
| G1 | ✅ | `vendor/bin/pint --test` passou |
| G2 | ✅ | `vendor/bin/phpunit`: 770 testes, 3976 assertions, 0 falhas (ArchitectureTest e QueryBudgetTest dentro) |
| G3/G4 | n.a. | sem frontend |
| G5/G6 | ✅ | revisão `07-revisao-tarefa-10.md` |
| G7 | n.a. | sem lista, rota pública nem página; até 12 ocorrências em laço |
| G8 | n.a. | sem tela (a cancelar série na folha é a T16) |
| G9 | ✅ | diff só em `backend/src/Domain` dentro do escopo |
| G10 | ✅ | ciclo 0 CORRIGIR (IMPORTANTE 1: barbeiro cancelava ocorrência reatribuída a colega); ciclo 1 APROVADA |

- MENOR 1: `to_date` sem `from_date` dá 422, não escrito na spec; registrar antes da T16.
- MENOR 2 (concorrência): lock do tenant sem teste real, pois o SQLite não trava.
