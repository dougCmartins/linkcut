## Novas

Fontes (nomes abreviados): FIN = relatorio-appbarber-financeiro.md; EST = relatorio-appbarber-estoque.md; SER = relatorio-appbarber-servicos.md. O arquivo FIN termina cortado no título do tópico 10 ("Como funcion..."); só os tópicos 1 a 9 foram lidos.

| ID | Área | Funcionalidade | Como o concorrente faz (1 linha) | Regra/limite citado | Fonte (arquivo, seção) |
|---|---|---|---|---|---|
| D001 | Financeiro | Fluxo de Caixa (visão gerencial) | Mostra Total Movimentado, Total Disponível e Total a Receber, mais Valor Pago e Valor Total | "Serviços são contabilizados pela data do agendamento; produtos, pela data da comanda" | FIN, 1. O que é e como funciona o Fluxo de Caixa? |
| D002 | Financeiro | Menu Transações da Conta Digital | Em Financeiro > Transações, consulta os pagamentos online dos clientes; a recepção acessa se o gestor liberar em Perfil > Acessos | Tela só de consulta, sem estornos | FIN, 2. Menu Transações da Conta Digital |
| D003 | Comanda e caixa | Trava de reabertura por emissão fiscal | Comanda com nota emitida não reabre até a nota ser cancelada (pelo sistema ou manualmente) | Depende de a prefeitura permitir o cancelamento pelo sistema | FIN, 3. Bloqueios de reabertura de comanda |
| D004 | Financeiro | Desconto por tipo de pagamento | Em Cadastros > Tipos > Pagamento > aba Desconto define % e escopo (produtos, serviços ou todos); a comanda aplica sozinha | Opção de o desconto incidir ou não sobre a comissão | FIN, 4. Desconto por tipo de pagamento |
| D005 | Financeiro | Conta do Cliente (crédito e débito) | Lança crédito em Financeiro > Conta do Cliente > +Crédito; ao pagar a comanda o saldo é abatido e o restante pode virar débito | Ao finalizar, o sistema pergunta se o restante vira débito | FIN, 5. Como utilizo o crédito do cliente para pagar uma comanda? |
| D006 | Financeiro | Tipos de despesa e lançamento de despesas | Tipos em Cadastros > Tipos > Despesas; lança pelo Caixa (à vista) ou pelo Contas a Pagar (com vencimento) | Despesa pelo caixa exige saldo suficiente | FIN, 6. Lançamento de Despesas |
| D007 | Financeiro | Contas a Pagar | Em Financeiro > Entrada/Saída > Contas a Pagar, +Movimentação com descrição, valor, vencimento, nota, conta, fornecedor, tipo e profissional (vale) | Status Atrasada, Normal ou Paga hoje; ao dar baixa sai da lista e vai para Entrada/Saída | FIN, 9. Como funcionam as Contas a Pagar |
| D008 | Financeiro | Contas a Receber por bandeira de cartão | Comanda finalizada vai ao Caixa (dinheiro ou bandeira sem dias) ou a Contas a Receber (bandeira com dias para recebimento) | O caminho depende da configuração das bandeiras | FIN, 7. Como funciona o Financeiro? |
| D009 | Comanda e caixa | Abertura de caixa com valor inicial, sangria e troco | Caixa abre com valor inicial e data; recebe comandas sozinho; aceita entradas/saídas manuais (despesa ou sangria) e "Para o próximo caixa" | Saída manual exige saldo positivo no caixa | FIN, 8. Como funciona o Caixa? |
| D010 | Produtos e estoque | Cadastro de produto | Em Cadastros > Produtos > +Produto: descrição, marca, categoria, valor de venda, limite mínimo, comissão, fornecedor, preço para profissionais, imagem | "A quantidade inicial não é informada no cadastro" (vai por movimentação de entrada) | EST, 2.2. Como cadastrar um produto? |
| D011 | Produtos e estoque | Produto "Apenas para Uso" (consumo interno) | Marca "Apenas para Uso" = Sim; vincula o produto ao serviço em Serviços > Editar > Produtos e o estoque baixa ao lançar o serviço na comanda | Não fica disponível para venda direta em comandas | EST, 2.1. Produtos "Para uso" |
| D012 | Produtos e estoque | Entrada de estoque com opções financeiras | Em Financeiro > Estoque, entrada com fornecedor, nota, quantidade, custo unitário e validade; opções: Contas a pagar, Caixa, Parcelado ou Ajuste | Ajuste lança a quantidade "sem qualquer operação financeira" | EST, 2.3. Como gerar movimentação de Entrada |
| D013 | Produtos e estoque | Saída manual de estoque (ajuste ou perda) | Em Financeiro > Estoque, botão "-" com quantidade, Ajuste (sim/não) e observação | Saída manual não é venda; sem Ajuste (quebra/extravio) o custo entra nos relatórios de lucro | EST, 2.4. Como gerar movimentação de saída |
| D014 | Produtos e estoque | Reserva de estoque na comanda aberta | Produto inserido em comanda aberta fica reservado e só baixa na finalização | Bloqueia quando estoque somado às reservas chega a zero | EST, 2.5. Unidades em estoque mas não consigo inserir na comanda |
| D015 | Produtos e estoque | Produto consignado (fluxo por movimentações) | Sem módulo próprio: entrada sem financeiro, venda normal, devolução como saída com Ajuste, pagamento manual em Entrada/Saída | Relatório de consignados não existe (lacuna do relatório) | EST, 2.6. Como cadastro um Produto Consignado? |
| D016 | Produtos e estoque | Combos de produtos | Em Financeiro > Estoque > aba Combos > +Combo define produtos, quantidades e valor; na comanda os itens entram separados | Comissão calculada por produto; quantidade disponível vem do estoque dos componentes | EST, 2.8. Como crio combos de produtos |
| D017 | Produtos e estoque | Leitor de código de barras | Lê o código para cadastrar no produto, inserir na comanda ou consultar os dados do produto | Sem correspondência, exibe mensagem de aviso | EST, 2.9. Utilizar Leitor de Código de Barras |
| D018 | Agendamento online | Serviços em Destaque | Em Cadastros > Destaques seleciona serviços exibidos em destaque no app e no site | "só irá constar em destaques os serviços configurados como disponível para agendamento" | SER, 1. Serviços em Destaque |
| D019 | Agendamento online | Cross-selling: itens extras no agendamento | Em Serviços > Editar > Itens Extras escolhe serviços/produtos que o cliente adiciona ao agendar no site e no app | "Os itens extras não ocupam tempo adicional na agenda" | SER, 2. Cross-selling no Agendamento -> Itens Extras |
| D020 | Agendamento online | Combos de serviço | Em Serviços > Combos > + Combo agrupa serviços com valor e tempo por item; o cliente vê "Combos" no app | Na agenda os serviços aparecem como agendamentos sequenciais individuais | SER, 7. Como faço para criar Combos de Serviço? |
| D021 | Comanda e caixa | Cortesia na comanda | Lápis ao lado do item > Cortesia zera o valor; o profissional recebe comissão, salvo parâmetro 57 | Parâmetro 57: "Não gerar comissões para itens que forem cortesias" | SER, 3. Como funciona a cortesia no sistema? |
| D022 | Relatórios | Relatório de Cortesias | Relatório em Relatórios > Gerencial > Financeiro > Cortesias | Campos e filtros não detalhados | SER, 3. Como funciona a cortesia no sistema? |
| D023 | Clientes/CRM | Tempo de serviço personalizado por cliente | Em Cadastros > Clientes > Editar, "Tempo dos serviços"; o agendamento usa esse tempo no lugar do padrão | Pode ser alterado ou removido a qualquer momento | SER, 4. Como configurar um tempo de serviço diferente para um cliente? |
| D024 | Configurações | Programar alteração de valor do serviço | Em Serviços > Editar > aba "Programar alteração" define novo valor e data; botão verde aplica no dia; botão azul para valores por profissional | Agendamentos anteriores à data mantêm o valor antigo | SER, 5. Como programar uma alteração de valores |
| D025 | Configurações | Desconto do serviço por dia da semana e horário | Em Serviços > Editar > aba Desconto: dias, valor com desconto, dia todo ou hora início/fim; engrenagem para desconto por profissional | A porcentagem é "apenas visual"; agendamentos anteriores não mudam | SER, 6. Valores diferentes conforme o dia da semana |
| D026 | Configurações | Cadastro de serviço (campos) | Em Cadastros > Serviços > + SERVIÇO: nome, tempo padrão, valor, comissão fixa, tempo de retorno e programa fidelidade; depois associa ao profissional | Comissão diferenciada por profissional definida após a associação | SER, 8. Como cadastro novos serviços? |

## Já no catálogo (fonte nova)

| ID existente | O que o relatório acrescenta (1 linha) | Fonte |
|---|---|---|
| F24 | Comissão diferenciada por colaborador é definida ao associar o serviço ao profissional, depois do cadastro do serviço | SER, 8. Como cadastro novos serviços? |
| F26 | Valor diferenciado por profissional também pode ter reajuste programado (botão azul na aba "Programar alteração") | SER, 5. Como programar uma alteração de valores |
| F36 | Sem detalhe de gorjeta no lote D; nada a acrescentar | (nenhuma) |
| F37 | Detalha o roteamento: comanda finalizada vai ao Caixa ou a Contas a Receber conforme as bandeiras; finalizar a comanda registra faturamento e baixa estoque | FIN, 7. Como funciona o Financeiro? |
| F38 | Procedimento: reabrir o caixa em Financeiro > Histórico de Caixa, ajustar a comanda e fechar o caixa de novo | FIN, 3. Bloqueios de reabertura de comanda |
| F41 | Detalha o contorno: em Financeiro > Entrada/Saída localizar a comanda, "Desfazer Baixa" e depois reabrir a comanda | FIN, 3. Bloqueios de reabertura de comanda |
| F42 | Detalha o Caixa: abertura com valor inicial, recebimento automático, sangria, "Para o próximo caixa" e conferência no fechamento | FIN, 8. Como funciona o Caixa? |
| F43 | Histórico de Caixa é o caminho para reabrir o caixa correspondente quando a comanda está em caixa fechado | FIN, 3. Bloqueios de reabertura de comanda |
| F58 | Módulo fiscal liga-se à comanda: nota emitida impede reabrir a comanda até o cancelamento da nota | FIN, 3. Bloqueios de reabertura de comanda |
| F17 | A permissão para ver Financeiro > Transações é liberada pelo gestor em Perfil > Acessos > Editar | FIN, 2. Menu Transações da Conta Digital |

## Observações

- Nenhum texto dirigido a quem processa o material foi encontrado nos três relatórios.
- Tópico "Tenho produtos fracionados" (EST, 2.7) não entrou: o relatório diz que o sistema não tem a funcionalidade, só orienta cálculo manual.
- A linha da F36 acima não acrescenta nada; descartar na consolidação.
