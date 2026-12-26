# Gates — 0015 T3b (26/12, rotina 13:45)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | exit 0, `passed` |
| G2 | `vendor/bin/phpunit`, 4 partes em paralelo, 142 arquivos | ✅ | 1039 testes, 5370 asserções, 0 falhas; inclui `ArchitectureTest` e `QueryBudgetTest` |
| G3, G4 | — | n.a. | só backend, sem dependência nova |
| G5 | revisão | ✅ | 8 ACs provados (`07-revisao-tarefa-3b.md`) |
| G6 | revisão | ✅ | movimento e profissional de outro tenant dão 404, com teste; sem rota pública |
| G7 | — | n.a. | orçamento de consultas destas rotas é da T5 (AC24) |
| G8 | — | n.a. | sem tela |
| G9 | `git status --short` | ✅ | só arquivos da tarefa |
| G10 | `linkcut-revisor` (opus) | ✅ | APROVADA, 1 MENOR, levado para a T4 em `03-tarefas.md`; por leitura, sem mutações |

## Não verificado
- Espera real de trava entre duas conexões em MySQL: a suíte roda em SQLite.
