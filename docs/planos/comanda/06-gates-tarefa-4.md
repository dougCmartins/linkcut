# Gates — 0012 T4 (`Orchestrator/Tab`, "Concluir/Reabrir" por dentro) — 24/12, 18:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | exit 0, passed |
| G2 | `vendor/bin/phpunit`, 4 partes em paralelo cobrindo os 128 `*Test.php` | ✅ | 949 testes, 0 falhas, 0 pulados (ciclo 1); inclui `ArchitectureTest` e `QueryBudgetTest` |
| G3, G4 | — | n.a. | só PHP, sem dependência nova |
| G5 | revisão | ✅ | AC1 a AC5, AC7 a AC10, AC15, ACN1, ACN2 e ACN15 (`07-revisao-tarefa-4.md`) |
| G6 | revisão | ✅ | outro tenant não vê nem reabre a comanda; permissões iguais às de antes |
| G7 | — | n.a. | sem lista nem rota nova; o orçamento do fechamento é a T5 (AC16) |
| G8 | — | n.a. | sem tela |
| G9 | `git status --short` | ✅ | só `Orchestrator/Tab` e as 2 Actions de `CompleteAppointment` |
| G10 | `linkcut-revisor` | ✅ | ciclo 0 CORRIGIR (I1: reabrir e concluir de novo; I2: paridade sem ajuste de custo), ciclo 1 APROVADA |

- **Paridade:** 26 cenários iguais ao caminho antigo, linha a linha. Mutação no custo (`RecordTabLedger.php:45`) derruba o cenário 25 e um teste de reabertura.
- **Consultas medidas pelo executor (1 serviço):** "Concluir" 28 (antes 12), das quais `CloseTab` 18; "Reabrir" 18. O teto do AC16 é 15: a T5 precisa enxugar.
- **Não verificado:** travas em MySQL (os testes usam SQLite).
