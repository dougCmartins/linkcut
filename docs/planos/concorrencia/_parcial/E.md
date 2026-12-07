# Parcial E: relatórios do dono sobre o AppBarber (lote 07/12/2026)

Fontes (anotações do dono sobre o Help Center). Abreviações na coluna Fonte: REL = relatorio-appbarber-relatorios.md; GER = relatorio-appbarber-geral.md; PRO = relatorio-appbarber-app-pro.md; MOD = Módulos e Integrações.md. Seção = título numerado do relatório. Linhas "passagem" aparecem só como menção/título, sem detalhe.

## Novas
| ID | Área | Funcionalidade | Como o concorrente faz (1 linha) | Regra/limite citado | Fonte (arquivo, seção) |
|---|---|---|---|---|---|
| E001 | Agenda | Lista de Espera (modelo de atendimento) | Cliente entra em uma lista e é chamado quando há disponibilidade | passagem; relatório diz que o artigo é muito curto | GER, 2.4 Modelos de Atendimento e Fila |
| E002 | Agenda | Cadastro de equipamentos | Limita agendamentos simultâneos de serviços que dependem de um recurso físico | Ex.: apenas 3 equipamentos disponíveis | GER, 2.5 Cadastros Auxiliares |
| E003 | Agenda | Encaixe criado pela comanda | Ao adicionar serviço na comanda cria agendamento do tipo ENCAIXE | Não considera choques de horário | PRO, 2.5 Operações no Aplicativo; 2.9 Encaixe na Agenda |
| E004 | Comanda e caixa | Abrir comanda automática ou manual | Abre ao marcar agendamento ou manualmente (Caixa ou aba Comandas); campos Data, Cliente (opcional), Nº card | Nº card serve para comandas físicas | PRO, 2.5 Operações no Aplicativo |
| E005 | Comanda e caixa | Produto "Para uso" e "Cortesia" na comanda | Ao adicionar produto marca as opções Para uso ou Cortesia | — | PRO, 2.5 Operações no Aplicativo |
| E006 | Comanda e caixa | Duas formas de pagamento na mesma comanda | Registra pagamento dividido em duas formas na comanda | — | PRO, 2.5 Operações no Aplicativo |
| E007 | Comanda e caixa | Editar valor unitário e comissão na comanda | Altera valor unitário e comissão do item direto na comanda | — | PRO, 2.5 Operações no Aplicativo |
| E008 | Comanda e caixa | Abertura de caixa com valor inicial e painel por cores | Abre com data de referência, valor inicial e observação; botão "VER DIA"; verde entradas, vermelho saídas, cinza fora do caixa, azul inicial | Fechar caixa e sangria não detalhados | PRO, 2.5 Operações no Aplicativo |
| E009 | Comanda e caixa | Desconto manual na comanda | Aplica desconto por porcentagem sobre o valor total | — | GER, 2.7 Descontos, Cupons e Promoções |
| E010 | Comanda e caixa | Desconto automático por tipo de pagamento | Configurado em Cadastros > Tipos > Pagamento | — | GER, 2.7 Descontos, Cupons e Promoções |
| E011 | Comanda e caixa | Comanda paga online com item travado | Pagamento online atualiza a comanda: serviço não pode ser editado nem removido; forma "Pagamento Online" | Itens adicionais exigem outra forma de pagamento | MOD, 2.7 Confirmação de Comandas e Recebimento por Pagamento Online |
| E012 | Financeiro | Conta Digital: saldos e transações | Financeiro > Conta Digital mostra Disponível, a Receber e Bloqueado; lista transações (Aprovada, Recusada, Estornada) | A receber: processamento de 30 dias pelas bandeiras | MOD, 2.2 Gestão da Conta Digital |
| E013 | Financeiro | Transferências e contas bancárias da Conta Digital | Transferências manuais ou automáticas para conta bancária cadastrada | Cadastro de conta é obrigatório para receber | MOD, 2.2 Gestão da Conta Digital |
| E014 | Financeiro | Antecipação de valores | Recebimento adiantado com taxas descontadas | Taxas e limites não informados | MOD, 2.2 Gestão da Conta Digital |
| E015 | Financeiro | Troca de titularidade da Conta Digital | Pedido ao atendimento por e-mail; depois o formulário é liberado no sistema | Exige conta ativa sem restrições e documentos da empresa e dos sócios | MOD, 2.3 Transferência de Titularidade |
| E016 | Clientes/CRM | Lista de Restrições | Impede o cliente de agendar pelo app ou site (Configurações > Lista de Restrições) | Validade e aviso ao cliente não detalhados | GER, 2.1 Segurança e Controle de Acesso |
| E017 | Clientes/CRM | Prontuário | Registra procedimentos, materiais, observações e fotos; acesso pelo cliente ou pela comanda | — | GER, 2.6 Prontuário e Anamnese |
| E018 | Clientes/CRM | Cadastro de Documentos | Modelos com campos dinâmicos (Cliente, Profissional, Agendamento), ligados a prontuários, impressos ou exportados em PDF | — | GER, 2.5 Cadastros Auxiliares |
| E019 | Clientes/CRM | Sorteios entre clientes | Relatórios > Clientes > Sorteio, botão "Sortear" entre os cadastrados | Aviso ao vencedor não explicado | GER, 2.8 Engajamento e Marketing |
| E020 | Clientes/CRM | Pesquisa de Satisfação | Questionário de resposta única, ativado em configurações com "HABILITADO" | Visualização de resultados não detalhada | GER, 2.8 Engajamento e Marketing |
| E021 | Agendamento online | Pagamento online no app do cliente (PIX e cartão) | Cliente paga agendamento, pacote ou plano; PIX por QR code, cartão cadastrado em Menu > Meus Cartões | Serviço "A consultar" ou "A partir de" não paga online; cancelamento gera crédito, não reembolso | MOD, 2.6 Pagamento Online no Aplicativo do cliente |
| E022 | Agendamento online | Página de links, QR Codes e mapa | Página pública com endereço (rota) e redes sociais; config em Perfil > Conta > Empresa, abas Localização e Social | — | GER, 2.10 Divulgação, Links e QR Codes |
| E023 | Agendamento online | Informações do site alimentadas pelo cadastro | Edição em Perfil > Conta > Empresa > Editar Informações; site usa dados do sistema | Logo principal 623x400 px | GER, 2.2 Personalização da Identidade Visual e do Site |
| E024 | Agendamento online | Aplicativo Prime (app do cliente com marca própria) | Licença para personalizar app com nome e logomarca; agendamento, histórico, perfil, pesquisa, fidelidade, dark mode, lista de espera | Módulo contratável; preço não informado | MOD, 2.1 Módulos disponíveis no sistema |
| E025 | App do profissional | Link personalizado de agendamento | Gera link de um serviço com um profissional para WhatsApp ou bio do Instagram | Exige serviço e profissional; só no app, não no WebAdmin | PRO, 2.2 Gerar Link Personalizado de Agendamento |
| E026 | App do profissional | Cadastro de serviço pelo app | Descrição, valor, duração, comissão, "Disponível no app", "Disponível na apresentação" e fidelidade | Sem categorias nem tempo de retorno no app | PRO, 2.4 Cadastros no Aplicativo |
| E027 | App do profissional | Cadastro de cliente pelo app | Nome completo e celular obrigatórios; CPF, aniversário, e-mail e senha opcionais | Cliente só acessa o app se houver e-mail e senha | PRO, 2.4 Cadastros no Aplicativo |
| E028 | App do profissional | Acesso ao WebAdmin pelo menu do app | Botão "Web Admin" abre o navegador já logado | Funções avançadas só no WebAdmin | PRO, 2.3 Módulo WebAdmin: como acessar pelo celular |
| E029 | App do profissional | Ver pacotes pelo app | Existe artigo sobre visualizar pacotes no aplicativo | passagem; relatório não leu o artigo | PRO, 2.7 Pacotes: visualização pelo Aplicativo |
| E030 | App do profissional | Trocar senha pelo app | Existe artigo sobre mudar a senha pelo aplicativo | passagem; relatório não leu o artigo | PRO, 2.8 Senha pelo Aplicativo |
| E031 | Notificações | Disparo a partir de relatório (app e WhatsApp) | No relatório de Agendamentos: Informações, "Enviar Para Todos" por notificação no app ou mensagem individual por WhatsApp | Custo, limites e opt-out não informados | REL, 2.8 Relatório de Agendamentos: Informações |
| E032 | Notificações | Alertas de funcionamento | Aviso sobre mudanças no estabelecimento, com descrição e "visível até" | Local de exibição não informado | GER, 2.3 Configuração de Funcionamento e Parâmetros |
| E033 | Produtos e estoque | Estoque no app só para consulta | App mostra nome, valor e quantidade dos produtos | Não cadastra nem edita produtos pelo app | PRO, 2.5 Operações no Aplicativo |
| E034 | Produtos e estoque | Combos de produtos | Agrupa produtos com valor promocional; é entidade de venda, não de estoque | Exibição na comanda não detalhada | GER, 2.7 Descontos, Cupons e Promoções |
| E035 | Relatórios | Dashboard Geral (regime de caixa) | Mostra o efetivamente recebido pela data da baixa; recebimentos fora do período em "outras datas" | Descontos e serviços de pacote não entram; serviço pela data da agenda | REL, 2.1 Dashboard Geral |
| E036 | Relatórios | Fluxo de Caixa (regime de competência) | Três totais: Movimentado, Disponível e a Receber | Serviço pela data da agenda, produto pela data da comanda | REL, 2.2 Fluxo de Caixa |
| E037 | Relatórios | Relatório Detalhado de Movimentações | Por item: Total Unitário, Total Vendido (Item) sem desconto e Total Vendido (Comanda) pago | Inclui valores ainda não recebidos; exportação não documentada | REL, 2.3 Relatório Detalhado de Movimentações |
| E038 | Relatórios | Clientes Únicos Atendidos no Período | Conta cada cliente uma vez; filtros data e profissional; lista nome, celular, serviços, último agendamento | Só clientes cadastrados que compareceram | REL, 2.5 Clientes Únicos Atendidos |
| E039 | Relatórios | Clientes Novos Cadastrados no Período | Lista data de cadastro, dias sem vir, último agendamento e ícone de WhatsApp | Definição de "novo" não explicada | REL, 2.6 Clientes Novos Cadastrados |
| E040 | Relatórios | Retorno por Período (taxa de retorno) | Cruza período do primeiro agendamento com período de retorno; gráfico verde (voltou) e vermelho (não voltou) | Filtros opcionais de serviço e profissional | REL, 2.7 Retorno por Período |
| E041 | Relatórios | Dias Sem Vir | Dois relatórios: por profissional e pelo último agendamento | — | REL, 2.8 Relatório de Agendamentos: Informações |
| E042 | Relatórios | Clientes sem agendamento e com apenas 1 agendamento | Lista clientes que nunca agendaram e os com 1 agendamento no período | — | REL, 2.8 Relatório de Agendamentos: Informações |
| E043 | Relatórios | Agendamentos por Plataforma | Filtra por status (Agendado, Realizado, Cancelado, Ausente), em gráfico ou lista | — | REL, 2.8 Relatório de Agendamentos: Informações |
| E044 | Relatórios | Taxa de Ocupação por Profissional | Por dia: jornada, tempo em atendimento, tempo bloqueado e duas taxas (com e sem bloqueios) | Relatórios > Resumo > Profissionais | REL, 2.9 Taxa de Ocupação e Média de Ocupação |
| E045 | Relatórios | Média de Ocupação do Estabelecimento | Percentual médio da jornada ocupada por atendimentos e bloqueios | Profissional precisa de ao menos 1 agendamento no período | REL, 2.9 Taxa de Ocupação e Média de Ocupação |
| E046 | Relatórios | Ticket Médio (3 tipos) | Por profissional, por comanda (opção "Contabilizar Assinaturas") e por cliente | Ticket por serviço não existe | REL, 2.10 Tipos de Ticket Médio |
| E047 | Relatórios | Agendamentos Geral, Clientes e Profissionais | Geral filtra por status, incluindo Bloqueados; Profissionais tem coluna "Forma de Pgto" | — | REL, 2.11 Relatório de Agendamentos: Geral, Clientes, Profissionais |
| E048 | Relatórios | Relatórios de cartões | Movimentações, Total e Bandeira, alinhados ao Dashboard Geral | passagem | REL, 2.4 Comparações entre os Relatórios Financeiros |
| E049 | Relatórios | Rankings e lucro por serviços e produtos | Alinhados ao Detalhado de Movimentações | passagem | REL, 2.4 Comparações entre os Relatórios Financeiros |
| E050 | Relatórios | Relatórios de sangrias, retiradas e reposições | Citados como relatórios individuais, sem comparação direta | passagem | REL, 2.4 Comparações entre os Relatórios Financeiros |
| E051 | Relatórios | Dashboard Profissional | Citado como relatório individual | passagem | REL, 2.4 Comparações entre os Relatórios Financeiros |
| E052 | Relatórios | Mapa de Calor e Vendas de Profissional | Listados na seção, sem página localizada | passagem; sem detalhe | REL, 1. Escopo e 5. Status |
| E053 | Configurações | Autenticação em duas etapas | Camada extra de segurança para a conta | Métodos suportados não informados | GER, 2.1 Segurança e Controle de Acesso |
| E054 | Configurações | Alterar senha do WebAdmin | Perfil > Conta > Alterar Senha, senha do profissional logado | — | GER, 2.1 Segurança e Controle de Acesso |
| E055 | Configurações | Parâmetros do sistema | Dezenas de parâmetros numerados globais (ex.: agendamento no mesmo horário, controle de jornada) | Sem indicação de quais são críticos | GER, 2.3 Configuração de Funcionamento e Parâmetros |
| E056 | Configurações | Tipo de Atendimento do estabelecimento | Escolhe Agendamento, Ordem de Chegada ou Lista de Espera em Perfil > Conta > Empresa | Muda a lógica da agenda | GER, 2.3 Configuração de Funcionamento e Parâmetros |
| E057 | Configurações | Categorias de profissional, produto e serviço | Escolhe o tipo e preenche os detalhes | — | GER, 2.5 Cadastros Auxiliares |
| E058 | Configurações | Combos de serviços | Agrupa serviços com valor promocional | Exibição na comanda não detalhada | GER, 2.7 Descontos, Cupons e Promoções |
| E059 | Assinaturas e pacotes | Clube de Assinaturas (módulo) | Planos comuns (pagos no local) ou recorrentes (cartão automático); integra agenda, financeiro e comissões | Módulo contratável | MOD, 2.1 Módulos disponíveis no sistema |
| E060 | Assinaturas e pacotes | Clube de Clientes | Grupo que recebe descontos em serviços e produtos | Cliente com pacote não participa do Clube e vice-versa; comanda zera só com 100% de desconto | GER, 2.9 Clube de Clientes e Fidelidade |
| E061 | Assinaturas e pacotes | Compra de pacotes por pagamento online | Com Conta Digital ativa, gestor habilita compra de pacotes; no app há botão de compra e parcelamento | Artigo específico não lido pelo relatório | MOD, 2.5 Pagamento Online para Pacotes |
| E062 | Assinaturas e pacotes | Venda de Pacotes com vínculo à comanda | Confirma em Cadastros > Pacotes > Venda de Pacotes; ícone de presente com X vermelho indica vínculo | — | MOD, 2.7 Confirmação de Comandas |
| E063 | Assinaturas e pacotes | Vincular assinatura a fatura externa | Cadastra plano comum, paga a 1ª fatura à mão e usa "Integrar Galax Pay" no cliente | Vinculação manual por assinatura | MOD, 2.9 Integrando e Vinculando Assinaturas com GalaxPay |
| E064 | Fidelidade | Pontos e resgate por serviço | Serviço marcado "Disponível no Programa de Fidelidade", com Pontos e Resgate | — | PRO, 2.4 Cadastros no Aplicativo |
| E065 | Fidelidade | Token de fidelidade na comanda | Insere Token na comanda pelo app | Validação do token não explicada | PRO, 2.5 Operações no Aplicativo |
| E066 | Integrações | Integração com gateway GalaxPay | Espelha vendas e assinaturas; instala WebService no portal Cel_Cash e copia Galax ID e HASH; configura webhook | Exige acesso ativo ao portal antes de contratar | MOD, 2.8 Como Configurar a Integração com GalaxPay |
| E067 | Integrações | Facebook Pixel | Mapeia eventos do sistema, como Agendamento | Sem relatório nativo de conversão | GER, 2.8 Engajamento e Marketing |
| E068 | Integrações | ChatBot no WhatsApp | Recepcionista virtual ligada ao WhatsApp e à agenda, 24h, com controle humano | Módulo contratável | MOD, 2.1 Módulos disponíveis no sistema |
| E069 | Integrações | API do sistema | Integra sites e apps externos para consultar serviços, profissionais, estoque e financeiro | Módulo contratável | MOD, 2.1 Módulos disponíveis no sistema |
| E070 | Outros | Totem no tablet | Autoatendimento: check-in, agendamento e pagamento por Pix; exibe vídeos e promoções | Módulo contratável | MOD, 2.1 Módulos disponíveis no sistema |
| E071 | Outros | Cupons de desconto | Campos descrição, código, desconto, quantidade por cliente, vencimento e tipo de cupom | Sem limite global de uso documentado | GER, 2.7 Descontos, Cupons e Promoções |
| E072 | Outros | Planos e preços do sistema | Preço por número de profissionais; renovação e migração em Perfil > Conta | 1 profissional R$ 79,90/mês; 6 a 15 profissionais R$ 164,50 | GER, 2.11 Gestão da Conta e Planos |
| E073 | Outros | Troca de titularidade da conta do sistema | Pedida em Perfil > Conta > Troca de Titularidade | Titularidade ligada ao documento cadastrado | GER, 2.11 Gestão da Conta e Planos |
| E074 | Outros | Wizard de cadastro inicial | Wizards guiam o novo usuário no onboarding | O que é configurado automaticamente não informado | GER, 2.12 Onboarding, WebAdmin e Troubleshooting |

## Já no catálogo (fonte nova)
| ID existente | O que o relatório acrescenta (1 linha) | Fonte |
|---|---|---|
| F03 | Bloqueio recorrente e desbloqueio em massa só existem no WebAdmin, não no app | PRO, 2.6 Bloqueio de Horários no Aplicativo |
| F11 | Ordem de Chegada é para barbearias sem horário marcado; cliente entra na fila e é atendido por ordem | GER, 2.4 Modelos de Atendimento e Fila |
| F13 | Cadastro de profissional também pelo app (Nome, DDI, Celular, Apelido, Aniversário, E-mail, Senha) | PRO, 2.4 Cadastros no Aplicativo |
| F14 | No app o horário de trabalho é definido por dia da semana após salvar | PRO, 2.4 Cadastros no Aplicativo |
| F17 | Perfil de Acesso tem abas "Web Admin" e "App Profissionais" | GER, 2.1 Segurança e Controle de Acesso |
| F18 | No app a associação de serviços é Automática (todos) ou Manual | PRO, 2.4 Cadastros no Aplicativo |
| F19 | Rodízio confirma status Livre, Ausente e Em Atendimento; prioridades não explicadas | GER, 2.4 Modelos de Atendimento e Fila |
| F22 | App Profissionais usa o mesmo e-mail e senha do sistema web; sem custo extra | PRO, 2.1 O que é o AppBarber PRO |
| F36 | Gorjeta é item que se adiciona na comanda pelo app | PRO, 2.5 Operações no Aplicativo |
| F42 | App mostra painel do caixa (saldo total, por forma de pagamento, "VER DIA") | PRO, 2.5 Operações no Aplicativo |
| F45 | Anamnese com formulário próprio, caixas de seleção e assinatura digital; pode ser feita pelo app | GER, 2.6 Prontuário e Anamnese; PRO, 2.10 Anamnese no Aplicativo |
| F49 | Bloqueio pelo app: toca no espaço vazio, "Bloquear Horário", início e fim; desbloqueia tocando e confirmando | PRO, 2.6 Bloqueio de Horários no Aplicativo |
| F52 | Créditos de WhatsApp aparecem como dependência de API externa | MOD, 3. Leitura consolidada |
| F56 | Pagamento Online é ativado sob demanda por interesse e documentos; operadora responde em até 2 dias úteis; taxas fixas da operadora | MOD, 2.4 Introdução ao Sistema de Pagamento Online |
| F57 | Importação não inclui agendamentos, relatórios, caixas nem comissões; envio por planilha e análise manual | GER, 2.11 Gestão da Conta e Planos |
| F58 | Nota de serviço liberada na contratação; nota de produto exige NCM, ICMS, PIS, COFINS e CFOP por produto; emissão na finalização da comanda | MOD, 2.10 Como configurar e utilizar o módulo fiscal |
| F58 | Módulo fiscal emite NFS-e e NF-e, exporta PDF/XML e tem cancelamento e modelo Salão Parceiro | MOD, 2.1 Módulos disponíveis no sistema |

## Observações
- Nenhum texto dirigido ao assistente (instruções) foi encontrado nos quatro relatórios.
- Os relatórios têm URLs públicas do Help Center, um endereço de login e e-mails de atendimento; nada disso foi reproduzido.
- Os relatórios PRO e MOD declaram que alguns artigos não foram lidos pelo autor; essas linhas estão marcadas "passagem" ou com a ressalva na coluna de regra.
