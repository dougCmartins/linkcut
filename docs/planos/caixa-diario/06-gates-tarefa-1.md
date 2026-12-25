# Gates — 0015 T1 (domínio Cashier) — 25/12, 18:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | exit 0, depois do ciclo 1 |
| G2 | `vendor/bin/phpunit`, 4 partes em paralelo, 136 arquivos | ✅ | 981 testes, 5075 asserções, 0 falhas (`main` antes: 960 testes, 131 arquivos); inclui `ArchitectureTest` e `QueryBudgetTest` |
| G3, G4 | — | n.a. | só backend, sem dependência nova |
| G5 | revisão | ✅ | AC2, AC5, AC19 (modelos), AC20 e AC21 (`07-revisao-tarefa-1.md`) |
| G6 | revisão | ✅ | `CashModelTenantTest`, 2 métodos; sem rota |
| G7 | — | n.a. | sem endpoint |
| G8 | — | n.a. | sem tela |
| G9 | `git status --short` | ✅ | arquivos da tarefa, mais 2 mappers em `Cashier/Support/` pedidos pela revisão |
| G10 | `linkcut-revisor` | ✅ | REPROVADA na 1ª rodada (1 importante, 4 menores); APROVADA na 2ª, os 5 resolvidos |

## Não verificado
- **MySQL:** migration, índice único com nulo e travas só rodaram em SQLite. Os testes provam que a trava é pedida, não que duas conexões esperam uma pela outra.
- Remoção dupla e simultânea do mesmo movimento: o ramo existe em `DeleteCashMovement`, sem teste.
