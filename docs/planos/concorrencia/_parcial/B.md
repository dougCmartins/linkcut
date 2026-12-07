## Novas

Fontes (pasta Modulos App Barber): relatorio-appbarber-comissoes.md (Comissões); Multi-Unidades.md; Comissão Fixa (porcentagem) nos Clubes de Assinatura Multi-Unidades.md; Peso nos Clubes de Assinatura Multi-Unidades.md; Comissão por Produtividade.md; Como cadastrar os Planos de Assinatura no Multi-Unidades.md; Introdução do Módulo de Multi-Unidades no Clube de Assinaturas.md. Nomes abreviados na coluna Fonte.

| ID | Área | Funcionalidade | Como o concorrente faz (1 linha) | Regra/limite citado | Fonte (arquivo, seção) |
|---|---|---|---|---|---|
| B001 | Comissão | Comissão de pacotes (venda, realização ou dupla) | No cadastro do pacote, o campo "Comissão pela venda" define o modelo: preenchido, vazio ou preenchido com parâmetro 46 desabilitado | Parâmetro 46 habilitado = só venda; vazio = % normal sobre cada serviço do pacote | relatorio-appbarber-comissoes.md, 1. Como funciona a comissão dos pacotes? |
| B002 | Comissão | Bonificações e descontos manuais | Em Financeiro > Comissões, escolhe período e profissional e lança bonificação ou desconto com valor e data | Editar/excluir filtrando por tipo e data | relatorio-appbarber-comissoes.md, 2. Bonificações e Descontos |
| B003 | Comissão | Vale/adiantamento pelo Caixa | No Caixa, botão "Vale" com Valor, Tipo de Vale, Forma de Pagamento e Profissional; desconta das comissões | Desconto ocorre na data do caixa, sem alteração | relatorio-appbarber-comissoes.md, 4. Como lanço um adiantamento e/ou vale |
| B004 | Comissão | Vale/adiantamento pelo Financeiro com data escolhida | Em Financeiro > Entrada/Saída > "Vale", permite selecionar a data do desconto | Data específica do desconto selecionável | relatorio-appbarber-comissoes.md, 4. Como lanço um adiantamento e/ou vale |
| B005 | Comissão | Comissão de venda de produtos por item | Em Cadastros > Produtos, campo "Comissão (%)" de cada produto | Configuração item a item (trecho parcial no relatório) | relatorio-appbarber-comissoes.md, 6. Como faço para cadastrar comissão de venda de Produtos? |
| B006 | Comissão | Valor bruto, líquido e descontado | O relatório de comissões mostra bruto (cheio), líquido (após taxa da bandeira dividida entre as partes) e descontado | Regra do rateio da taxa não detalhada | relatorio-appbarber-comissoes.md, 8. Valor bruto, líquido e descontado |
| B007 | Comissão | Clube: comissão fixa (%) por serviço do plano | Percentual definido serviço a serviço na aba "Serviços do Plano"; campo Comissão do plano fica em branco | Habilitada por e-mail ao suporte, não é self-service; exemplo: barba R$ 30 a 20% = R$ 6 | Comissão Fixa (porcentagem)… .md, 2.1 a 2.3 |
| B008 | Comissão | Clube: comissão dividida por minutos com peso | Percentual do faturamento do clube vira bolo dividido pelo total de minutos; peso por serviço substitui o tempo bruto | Ativação por e-mail; ao ativar, comissões em aberto do modelo anterior são desconsideradas | Peso nos Clubes… .md, 2.1 a 2.3 |
| B009 | Comissão | Clube: comissão por produtividade (divisão por atendimentos) | Percentual da fatura é rateado pelo número de atendimentos de cada profissional; é o modelo padrão, definido no campo Comissão do plano | Só gerada após o fechamento da fatura; exemplo R$ 100 a 50% e 4 atendimentos = R$ 12,50 cada | Comissão por Produtividade.md, 2.1 a 2.4 |
| B010 | Comissão | Clube: geração manual de comissões com data de lançamento | Em Assinantes Multi-Unidades > Comissões, "Gerar Comissões" informando Data de Lançamento que define o período nos relatórios | Data dentro do período da comissão; na produtividade não pode ser desfeita, na minutos/peso só estorno via suporte | Comissão por Produtividade.md, 2.5; Peso nos Clubes… .md, 2.5 |
| B011 | Comissão | Clube: pagar comissões selecionadas | No relatório Totais - Analíticos seleciona e escolhe origem (caixa/financeiro) e valor bruto, líquido ou descontado | Remunerações, deduções e caixinha são opções no pagamento (deduções e caixinha citadas em Peso; produtividade cita só remunerações) | Peso nos Clubes… .md, 2.7; Comissão por Produtividade.md, 2.7 |
| B012 | Multi-unidades | Gestão centralizada Matriz x Filial no clube | Matriz cria planos, controla recebimentos, gera e distribui; filial executa serviços e aparece como "Empresa" | Módulo próprio para redes com mais de uma filial (CNPJ); Matriz precisa ter o módulo habilitado | Introdução do Módulo… .md, 2.1 a 2.3 |
| B013 | Multi-unidades | Distribuição de valores entre unidades | Em Assinantes Multi-Unidades > Valores > Distribuição de Valores, igualitária ou detalhada por unidade | Registra saída no financeiro da Matriz e entrada detalhada na unidade recebedora | Peso nos Clubes… .md, 2.6; Comissão por Produtividade.md, 2.6 |
| B014 | Multi-unidades | Serviço do plano por filial (abrangência) | Cada linha do plano define Empresa (filial) e Item; o cliente usa o serviço onde ele foi cadastrado | Serviço cadastrado em só uma filial só pode ser usado nela | Como cadastrar os Planos… .md, 2.3 |
| B015 | Assinaturas e pacotes | Cadastro de plano de assinatura multi-unidades | Em Cadastros > Clubes de Assinatura > Planos de assinatura, pela Matriz: nome, valor, comissão, vencimento, serviços, vendedores, apresentação | Só serviços, sem produtos; feito exclusivamente pela Matriz | Como cadastrar os Planos… .md, 1 e 2.1 a 2.4 |
| B016 | Assinaturas e pacotes | Plano comum x plano recorrente | Comum: cliente paga por fora e gestor registra manualmente; recorrente: link de contratação com cartão e cobrança automática | — | Como cadastrar os Planos… .md, 2.2 |
| B017 | Assinaturas e pacotes | Tipo de vencimento do plano | Data Fixa (dia do mês) ou Base na Contratação (primeira fatura = contratação + periodicidade, seguintes pelo pagamento) | Dia de vencimento só vale para Data Fixa | Como cadastrar os Planos… .md, 2.2 |
| B018 | Assinaturas e pacotes | Desconto por serviço no plano | Por serviço, define 100% gratuito ou desconto parcial | Sem 100% de desconto, o item é tratado como avulso para comissão | Como cadastrar os Planos… .md, 2.3 |
| B019 | Assinaturas e pacotes | Limite de uso por serviço (ilimitado ou mensal) | Campo "Ilimitado" por serviço; sem ele, define número de utilizações | — | Como cadastrar os Planos… .md, 2.3 |
| B020 | Assinaturas e pacotes | Dias da semana de uso da assinatura | Campo "Dias da semana" restringe em quais dias o plano é usado | Em branco = qualquer dia; cita "Parâmetro 68" para habilitar | Como cadastrar os Planos… .md, 2.3 |
| B021 | Assinaturas e pacotes | Plataformas de venda e apresentação do plano | Etapa "Vendedores" define onde o plano é vendido (site, app) e "Apresentação" traz benefícios e regras | — | Como cadastrar os Planos… .md, 2.4 |
| B022 | Assinaturas e pacotes | Venda por link de contratação (exclusivo ou geral) | Em +Assinante, gera link exclusivo para cliente e plano, ou link geral para o cliente escolher | Link exclusivo: se enviado a outro cliente, a contratação vincula ao cliente original | Como cadastrar os Planos… .md, 2.5 |
| B023 | Assinaturas e pacotes | Cobrança recorrente só no cartão | Cobrança mensal automática no cartão; acompanha em Financeiro > Conta Digital > Transações | "PIX ainda não está disponível" para multi-unidades | Como cadastrar os Planos… .md, 2.6 |
| B024 | Assinaturas e pacotes | Fatura única paga/não paga (sem vencimento em aberto) | Fatura mostra apenas status paga ou não paga; sem faturas em aberto com vencimento | Vale para o módulo multi-unidades | Multi-Unidades.md, 2.1 |
| B025 | Assinaturas e pacotes | Pular fatura | Plano comum: fatura desconsiderada sem cobrança; recorrente: gera nova fatura em aberto | Regras distintas por tipo de plano | Multi-Unidades.md, 2.2 |
| B026 | Assinaturas e pacotes | Estornar fatura com documento de estorno | Devolve o valor ao cliente e o botão vira "Documento de Estorno" com o comprovante | Só estorno total citado (lacuna sobre parcial) | Multi-Unidades.md, 2.2 |
| B027 | Assinaturas e pacotes | Trocar plano do assinante | Altera o valor do plano na operadora e o nome do plano no sistema | — | Multi-Unidades.md, 2.2 |
| B028 | Assinaturas e pacotes | Recobrar fatura recusada (inadimplência) | Status "Recobrar" quando a última tentativa foi recusada pela operadora | — | Multi-Unidades.md, 2.2 |
| B029 | Assinaturas e pacotes | Renovar fatura após pulo e pagamento manual | "Renovar" indica fatura anterior pulada e paga manualmente, sem vínculo com a operadora | — | Multi-Unidades.md, 2.2 |
| B030 | Assinaturas e pacotes | Pausar e retomar cobrança | Pausa e retoma as cobranças na operadora responsável | Exclusivo de planos recorrentes | Multi-Unidades.md, 2.3 |
| B031 | Assinaturas e pacotes | Cancelar assinatura | Botão CANCELAR encerra a fatura imediatamente | Cancelamento irreversível | Multi-Unidades.md, 2.1 |
| B032 | Assinaturas e pacotes | Histórico de usos do plano | Ação USOS exibe utilizações do assinante, por assinatura e por fatura | — | Multi-Unidades.md, 2.1 e 2.2 |
| B033 | Fidelidade | Gerar pontos por serviço do plano | Campo "Gerar pontos" por serviço define se gera pontos no programa de fidelidade | — | Como cadastrar os Planos… .md, 2.3 |

## Já no catálogo (fonte nova)

| ID existente | O que o relatório acrescenta (1 linha) | Fonte |
|---|---|---|
| F24 / F27 | Detalhe: comissão geral no serviço e comissão específica na relação Profissional x Serviço; cálculo automático (trecho parcial, sem caminho de menu nem prioridade) | relatorio-appbarber-comissoes.md, 5. Como faço para cadastrar comissão de Serviços |
| F30 | Detalhe: no pagamento de comissões há "Contabilizar deduções" (taxas do estabelecimento ou % de contrato) | Peso nos Clubes… .md, 2.7 |
| F31 | Detalhe: o relatório Financeiro > Comissões é o ponto central; o sistema calcula a comissão, o gestor seleciona período e profissional e gera o pagamento manualmente | relatorio-appbarber-comissoes.md, Visão geral do módulo |
| F34 | Detalhe: no pagamento há "Contabilizar remunerações" (salário fixo do profissional entra no cálculo) | Peso nos Clubes… .md, 2.7; Comissão por Produtividade.md, 2.7 |
| F35 | Detalhe: comissão gerada no agendamento ou ao adicionar o produto na comanda, efetivada só na finalização, depois disponível em Financeiro > Comissões; artigo traz também diagnóstico de comissão zerada (verificar associação profissional-serviço, percentual e finalização da comanda) | relatorio-appbarber-comissoes.md, 3 e 7 |
| F36 | Detalhe: "Usar caixinha" no pagamento, valor acumulado de bonificações/gorjetas dividido entre os profissionais | Peso nos Clubes… .md, 2.7 |
| F58 | Detalhe: ação NOTA na fatura do clube, só para quem tem Módulo Fiscal (emite e visualiza a nota) | Multi-Unidades.md, 2.2 |

## Observações

- Os relatórios terminam com frases dirigidas ao leitor ("diga próximo", "posso consolidar em CSV"); ignoradas.
- No relatório de Comissões, 5 dos 8 artigos têm só trechos (B005, B006 e as linhas de F24/F27, F35); as linhas respeitam isso.
- Os relatórios têm e-mails de suporte do concorrente e seções "Leitura estratégica" e "Implicação para o LinkCut" (interpretação do autor); não foram usadas como fonte.
