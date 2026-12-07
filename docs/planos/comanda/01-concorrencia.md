# Comanda — concorrência (recorte do catálogo)

Data: 2026-12-07. Fonte única: `docs/planos/concorrencia/00-catalogo.md` (linhas citadas por id e linha do arquivo). Nada aqui vem de fora do catálogo. O catálogo trata um concorrente de referência; as siglas da coluna "Fonte" (PRO, COM, PROF, SER, GER, FIN, PESO) são as dele.

## Linhas do catálogo usadas

| Id | Tema | Como o concorrente resolve | Limite que o catálogo registra | Fonte (catálogo) | Entra no MVP? |
|---|---|---|---|---|---|
| F37 | Fluxo comanda > caixa > financeiro | Ao finalizar a comanda o valor vai ao caixa; ao fechar o caixa vai ao Financeiro. Detalhe: finalizar registra faturamento e baixa estoque; vai ao Caixa ou a Contas a Receber conforme as bandeiras | — | `00-catalogo.md:43`, `:287` (FIN, "7. Como funciona o Financeiro?") | Parcial: finalizar registra receita e comissão (F1). Caixa e estoque são os módulos 8 e 10 |
| F41 | Reabrir comanda bloqueada | Não reabre comanda "em movimentação baixada"; contorno: Entrada/Saída > "Desfazer Baixa" > reabrir | citada de passagem | `:47`, `:291` (FIN, "3. Bloqueios de reabertura de comanda") | Sim, equivalente: reabrir recusa com `PERIOD_CLOSED` (período de comissão fechado) |
| F64 | Encaixe criado pela comanda | Adicionar serviço na comanda cria agendamento tipo ENCAIXE | Não considera choques de horário | `:77` (PRO, 2.5; 2.9) | Não: a comanda não cria agendamento. Encaixe é outro módulo |
| F80 | Comanda só de produtos | "+Comanda", escolhe cliente, "+Produtos"; controla caixa e estoque | Cliente vinculado à comanda; venda a não cadastrado não documentada | `:93` (COM, "13. O cliente consumiu apenas produtos") | Sim (F2), com cliente opcional (D7) |
| F81 | Comanda de consumo de profissional | Abre com "Profissional" no lugar do cliente; consumo descontado da comissão ou pago no caixa | Pagar no caixa exige parâmetro 14; "Inserir no Caixa" desmarcado desconta da comissão | `:94` (PROF, "17.") | Fora do MVP (D9) |
| F84 | Cortesia | Lápis no item > Cortesia zera o valor; profissional recebe comissão, salvo parâmetro 57 | Parâmetro 57: "Não gerar comissões para itens que forem cortesias" | `:97` (SER, 3.) | F3, sem comissão (D2) |
| F85 | Abrir comanda automática ou manual | Abre ao marcar agendamento ou manualmente; campos Data, Cliente (opcional), Nº card | Nº card serve para comandas físicas | `:98` (PRO, 2.5) | Sim: automática ao concluir/abrir pela agenda; manual na venda avulsa. Sem Nº card |
| F86 | Produto "Para uso" e "Cortesia" | Ao adicionar produto marca Para uso ou Cortesia | — | `:99` (PRO, 2.5) | Cortesia sim (F3); "Para uso" fora (estoque, módulo 10) |
| F87 | Duas formas de pagamento | Pagamento dividido em duas formas na comanda | — | `:100` (PRO, 2.5) | Sim (F2), com N linhas |
| F88 | Editar valor unitário e comissão no item | Altera valor e comissão do item na comanda | — | `:101` (PRO, 2.5) | Valor sim (F3, só dona). Comissão por item não: segue a regra do `Finance` |
| F89 | Desconto manual | Desconto por porcentagem sobre o valor total | — | `:102` (GER, 2.7) | Sim (F3): em valor ou em porcentagem, na comanda e no item |
| F36 | Gorjeta | "+Gorjeta" na comanda com valor e profissional, editável; no relatório de comissões vira produto com comissão de 100%. "Usar caixinha" no pagamento (PESO, 2.7) | citada de passagem | `:42`, `:284-286` (PROF, "5."; PESO, 2.7; PRO, 2.5) | Gorjeta como item (F3); **fora da receita** (D1) e sem comissão até o módulo 9 |
| F95 | Desconto por tipo de pagamento | Em Tipos > Pagamento > Desconto define % e escopo; a comanda aplica sozinha; opção de incidir ou não na comissão | — | `:108` (FIN, 4.; GER, 2.7) | Não. A base da comissão com desconto segue D3 (reduz a base); a opção "não incide" vira parâmetro depois |
| F98 | Contas a Receber por bandeira | Comanda finalizada vai ao Caixa (dinheiro ou bandeira sem dias) ou a Contas a Receber (bandeira com dias) | Depende da configuração das bandeiras | `:111` (FIN, 7.) | Só a bandeira registrada (lista fixa, D6). Prazo e taxa: módulo 11 |

## Leitura para o linkcut

- O concorrente separa comanda, caixa e financeiro em etapas (F37). O linkcut grava a receita no fechamento da comanda e deixa o caixa (módulo 8) como conferência posterior; o barbeiro individual não pode ganhar passo novo no "Concluir".
- Gorjeta, cortesia e valor editável têm regras de comissão por parâmetro no concorrente (F36, F84). No linkcut o MVP escolhe uma regra por decisão (D1 a D3) e a comanda guarda o preço de catálogo para a regra paramétrica entrar depois sem refazer.
- O catálogo não documenta venda para cliente não cadastrado (F80). O linkcut aceita nome livre opcional (D7).

## Fora do recorte

Demais linhas do catálogo (caixa, contas a pagar e a receber, estoque, relatórios): pertencem aos módulos 8 a 12 e não foram lidas para esta spec. Não informado aqui.
