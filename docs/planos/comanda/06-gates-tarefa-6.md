# Gates — 0012 T6 (venda avulsa e itens) — 29/12, 08:45

Commit `72ac5f8`. Executor: `linkcut-implementador` (opus). Dois ciclos de correção: G7 (teto) e G10 (I1).

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | ✅ | exit 0 |
| G2 | `php artisan test` | ✅ | exit 0, `1111 warnings, 41 passed (5923 assertions)`, nenhuma linha FAIL (os avisos são `file_get_contents`, da falta do `.env`); filtro da tarefa com paridade, `QueryBudgetTest`, `ArchitectureTest` e `CloseTabConcurrencyTest`: exit 0, 469 asserções |
| G3 | — | n.a. | só backend |
| G4 | `composer audit --no-dev` | ✅ | exit 0, sem avisos (depois do B-0042); sem dependência nova |
| G5 | revisão | ✅ | 11 de 11: AC18 a AC23, AC27, ACN4, ACN5, ACN6 e D10 (`07-revisao-tarefa-6.md`) |
| G6 | revisão | ✅ | produto, serviço e profissional de outro tenant recusados sem gravar, com teste; barbeiro recusado em venda avulsa e em agendamento alheio; sem rota nova |
| G7 | `linkcut-performance` + `QueryBudgetTest` | ✅ | ver "Consultas"; caso novo `test_closing_the_tab_of_a_reassigned_appointment_stays_within_budget`. k6 e Lighthouse n.a. (sem rota nem página) |
| G8 | — | n.a. | sem rota nem tela nesta tarefa |
| G9 | `git status --short` | ✅ | arquivos da tarefa, mais `Sales/Actions/SealTab.php` e `FindTab.php`, autorizados pelo orquestrador nas correções; `UpdateTabStaff.php` do plano não existe |
| G10 | `linkcut-revisor` (opus) | ✅ | ciclo 0 CORRIGIR (1 importante), ciclo 1 APROVADA (0 crítico, 0 importante, 4 menores) |

## Consultas (`CloseTab`, 1 serviço + 19 produtos)
| Caso | 1ª entrega | Final |
|---|---|---|
| Agendamento | 15 | 15 |
| Venda avulsa com serviço e profissional | 12 | 12 |
| Agendamento reatribuído | 16 | 15 |

`AddTabItem`: 9 (produto, avulsa), 10 (produto, agendamento), 16 (serviço, avulsa). `OpenWalkInTab`: 2 sem profissional, 4 com. Nenhuma cresce com 0, 19 ou 50 itens na comanda. Medidas da 1ª entrega; `RemoveTabItem` não foi medido.

## Correções
- **G7, ciclo 1:** o ACN4 gravava o `staff_id` num UPDATE separado, a 16ª consulta. Agora o `SealTab` recebe o profissional e grava no mesmo UPDATE do fechamento.
- **G10, ciclo 1 (I1):** o "Concluir" lia a comanda sem trava antes de o `CloseTab` travá-la; em MySQL os itens lidos depois podiam ser os antigos, e a receita divergir dos itens. Agora a leitura com trava do `FindTab` trava também itens e pagamentos, com teste que falha se a trava sair.

## Desvios do plano (aceitos pela revisão)
- ACN5 devolve **409** `STAFF_SERVICE_UNAVAILABLE`, não 422: é o status da exceção existente de `Team`, a mesma da reatribuição.
- Serviço removido ou de outro tenant: 404 `SERVICE_NOT_FOUND`.
- Profissional inativo ou que não faz o serviço é recusado ao adicionar o serviço, não ao abrir a venda.

## Não verificado
- **MySQL:** as travas só rodaram em SQLite. Os testes provam que a trava é pedida, não que duas conexões esperam uma pela outra.
- **Deadlock (M6):** em MySQL, a trava em itens e pagamentos de uma comanda ainda sem linhas pega o intervalo do índice; dois `AddTabItem` simultâneos em comandas novas podem se cruzar (erro 1213, transação desfeita, sem dado errado). Nenhuma rota chama essas Actions hoje. O "Concluir", que já está em uso, passa a pedir as mesmas travas; a revisão não vê o mesmo ciclo nele se o MySQL usar o índice de `tab_id` (não verificado). Exigência da T7, antes de expor as rotas.

## Menores que ficam
- M3: serviço somado a comanda de agendamento não confere se o barbeiro o faz (`AddTabItem.php:97-99`); decidir antes da T7.
- M4: o relatório de comissão do front não prevê agendamento nulo (`frontend/src/Domain/Finance/Commission/commission.api.ts:59`, `CommissionReportPanel.vue:110`); anotado na T8.
- M5: errata do plano (422 e `UpdateTabStaff`), feita em `03-tarefas.md`.
- Venda avulsa aberta num dia e fechada em outro: receita e comissão usam o dia do fechamento, mas `tabs.date` fica no dia da abertura; anotado na T7.
