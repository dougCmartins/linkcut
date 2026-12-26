# Gates — 0015 T4 (26/12, rotina 18:45)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | exit 0, `{"tool":"pint","result":"passed"}` |
| G2 | `vendor/bin/phpunit`, suíte completa | ✅ | `OK (1085 tests, 5661 assertions)`; inclui `ArchitectureTest` e `QueryBudgetTest` |
| G3 | — | n.a. | só backend |
| G4 | `composer audit --no-dev` | n.a. | exit 1 por 3 avisos (2 em `nesbot/carbon`, de 26/12; 1 em `spomky-labs/pki-framework`, o B-0010); `composer.lock` fora do diff, a tarefa não adicionou dependência |
| G5 | revisão | ✅ | 10 ACs provados (`07-revisao-tarefa-4.md`) |
| G6 | revisão | ✅ | detalhe e reabrir com id de outro tenant dão 404; listas não trazem dado de outro tenant, com teste; sem rota pública |
| G7 | — | n.a. | orçamento de consultas destas rotas é da T5 (AC24); a revisão não achou consulta por linha |
| G8 | — | n.a. | sem tela |
| G9 | `git status --short` | ✅ | só `backend/src/Domain/Cashier` (arquivos novos) e `backend/src/Domain/Orchestrator/Cashier` |
| G10 | `linkcut-revisor` (opus) | ✅ | APROVADA na 1ª rodada, 2 MENOR levados para a T5 em `03-tarefas.md`; por leitura, sem rodar testes |

## Não verificado
- Espera real de trava entre duas conexões em MySQL: a suíte roda em SQLite.
- O 500 do cursor forjado foi lido no código, não executado.
