# 0005 (rascunho). Caixa: o dinheiro entra no caixa quando o pagamento é registrado

- **Status:** Aplicado em 2026-12-27: virou o [ADR 0005](../../adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md), aceito pelo dono (opção A da P1 de `02-spec.md`, 26/12/2026, pelo chat; `docs/planos/_registros/decisoes.md:175`). Este arquivo fica como histórico do rascunho.
- **Data:** 2026-12-25
- **Decisores:** dono do produto, arquiteto (Claude)
- **Análises:** sem ATAM nem CBAM próprios. A comparação abaixo é curta; se o dono quiser a análise completa, ela passa pela skill `arquiteto-software`.
- **Relação com o ADR 0004:** complementa. Troca só o texto de um gancho do item 7 (linha "8 Caixa"). O resto do 0004 fica como está. Um ADR aceito não se edita (`docs/adr/README.md:10`), por isso este rascunho.

## Contexto
O ADR 0004 aceito define, para o módulo 8: "domínio `Cashier` com sessões; `tab_payments.cash_session_id` nullable; `CloseTab` anexa à sessão aberta; leitura de pagamentos por contrato" (`docs/adr/0004-comanda-dominio-sales.md:71`).

Três partes disso a spec do caixa segue sem mudança: o domínio `Cashier`, a coluna anulável e a leitura por contrato. A quarta bate em dois limites do próprio 0004:
- **Teto de 15 consultas no fechamento da comanda** (`0004:198`). O `CloseTab` já está em 15 no cenário do teste (`backend/tests/Feature/QueryBudgetTest.php:491-510`); com 2 serviços dá 17, e a T13 soma até 2 (`docs/planos/comanda/00-status.md:42`, pergunta já aberta no painel). Anexar no `CloseTab` custa mais 2 em toda comanda com dinheiro: ler o caixa aberto com trava e gravar o vínculo.
- **Teto de 6 passos no `CloseTab`** (`0004:177`). A T13 leva a 6 (`docs/planos/comanda/03-tarefas.md:386`). Anexar ao caixa seria o 7º.

Outras forças:
- o "Concluir" de um toque não registra pagamento (`backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:41-42`), então não tem o que anexar em nenhuma das opções;
- o `FindTab` já lê os pagamentos da comanda (`backend/src/Domain/Sales/Actions/FindTab.php:23-26`), então saber se um pagamento tem caixa não custa consulta;
- as Actions `RecordTabPayment`, `RemoveTabPayment` e `DiscardTab` ainda não existem; nascem na T7b (`03-tarefas.md:293`). Não há código a refazer em nenhuma das opções.

## Decisão (proposta)
1. O pagamento em dinheiro recebe `cash_session_id` **no `Orchestrator/Tab/RecordTabPayment`**, na mesma transação, depois de travar a comanda e o caixa aberto. Sem caixa aberto, o pagamento é gravado sem caixa e sem erro.
2. `CloseTab`, `ReopenTab`, `CompleteAppointment` e `ReopenAppointment` não conhecem o caixa.
3. Pagamento em dinheiro de caixa fechado não pode ser removido, nem a comanda descartada, sem reabrir o caixa. Reabrir a comanda continua permitido, porque mantém os pagamentos (`backend/src/Domain/Orchestrator/Tab/Actions/ReopenTab.php:55`).
4. Ordem de travas: agendamento → comanda → caixa.
5. O restante do item 7 do ADR 0004 vale como está.

## Alternativas descartadas
| Alternativa | Por que não |
|---|---|
| Anexar no `CloseTab` (letra do 0004) | +2 consultas em toda comanda com dinheiro, sobre um teto já atingido; 7º passo do `CloseTab`. Ganho: só dinheiro de comanda fechada entra no caixa |
| Não gravar vínculo; calcular por janela de tempo entre abertura e fechamento do caixa | 0 consulta na escrita, mas reabrir um caixa antigo ou reabrir uma comanda mudaria os números de um caixa já fechado; também diverge do 0004 (sem a coluna) |
| Anexar em lote ao fechar o caixa | 0 consulta na comanda, mas o caixa aberto dependeria de janela de tempo para mostrar o saldo, com o mesmo problema acima |

## Consequências
- **Técnicas:** o fechamento da comanda custa 0 consulta a mais; registrar pagamento em dinheiro custa 1; remover pagamento ou descartar comanda custa 1 só quando há dinheiro ligado a um caixa. A trava de caixa fechado fica no pagamento, não na comanda.
- **De produto:** dinheiro registrado em comanda ainda aberta já aparece no caixa. Se o caixa fechar antes de a comanda fechar, o dinheiro fica contado nele, o que corresponde à gaveta.
- **Econômicas:** nenhuma diferença de esforço medida entre as opções (as Actions ainda não existem).
- **Riscos aceitos:** comanda aberta com dinheiro em caixa fechado só é descartada depois de reabrir o caixa; a ordem de travas não foi provada em MySQL (a suíte roda em SQLite, `docs/planos/comanda/00-status.md:52`).

## Como validar
- `QueryBudgetTest`: fechar a comanda de 20 itens com caixa aberto e um pagamento em dinheiro faz o mesmo número de consultas que sem caixa, e ≤ 15 (AC42 da spec).
- Paridade do "Concluir" (`CompleteParityTest`) verde sem alterar asserts, com e sem caixa aberto (AC41).
- Teste da ordem de travas e do caixa fechado no meio do registro (AC43).
- `ArchitectureTest` verde: `Cashier` não importa `Sales`; `Sales` não importa `Cashier`.
