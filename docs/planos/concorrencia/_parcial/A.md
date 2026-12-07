## Novas

| ID | Área | Funcionalidade | Como o concorrente faz (1 linha) | Regra/limite citado | Fonte (arquivo, seção) |
|---|---|---|---|---|---|
| A001 | Agenda | Encaixe (agendamento forçado) | Botão próprio no WebAdmin (e no app AppBarber PRO) agenda ignorando choque de horário e jornada; aparece em marrom | O encaixe reserva o horário, indisponível ao cliente no app | Comandas_Agendamentos.md, "2. Como faço um encaixe na minha agenda?" |
| A002 | Agenda | Tempo padrão da agenda | Parâmetro em minutos define linhas da agenda, duração permitida dos serviços, blocos da jornada e horários no app | Ao alterar, revisar tempos dos serviços para evitar "buracos"; o sistema não ajusta sozinho | Comandas_Agendamentos.md, "14. O que é o tempo padrão da agenda?" |
| A003 | Agenda | Horário de trabalho por período (exceção) | Em Horário de Trabalho > "Por Período", define data início/fim e horários que sobrescrevem a jornada fixa só naquele intervalo | Um único dia: clicar duas vezes no mesmo dia | Profissionais.md, "16. Quero um horário de trabalho diferente… data específica" |
| A004 | Comissão | Auxiliares nos serviços | Parâmetro 34 libera aba "Auxiliar" no serviço: "Usa Auxiliar" e base de pagamento (valor do serviço ou % do profissional principal) | Exige parâmetro "34 - Habilitar configuração de auxiliar" | Comandas_Agendamentos.md, "8. Tenho auxiliares nos meus serviços, como proceder?" |
| A005 | Comanda e caixa | Bloqueio de reabertura por comissão paga e "Desfazer Pagamento" | Comanda com comissão paga não reabre; em Financeiro > Comissões > Extratos usa "Desfazer Pagamento" e só então reabre | Evita inconsistência na comissão já recebida | Comandas_Agendamentos.md, "6. Não é possível reabrir essa comanda… pagamento de comissão" |
| A006 | Comanda e caixa | Comanda só de produtos | Em Comandas > Abertas, "+Comanda", escolhe cliente, "+Produtos"; controla caixa e estoque | Cliente é vinculado à comanda; venda a não cadastrado não documentada | Comandas_Agendamentos.md, "13. O cliente consumiu apenas produtos, como proceder?" |
| A007 | Comanda e caixa | Comanda de consumo de profissional | Abre comanda com "Profissional" no lugar do cliente; consumo descontado da comissão ou pago no caixa | Pagar no caixa exige parâmetro 14; "Inserir no Caixa" desmarcado desconta da comissão | Profissionais.md, "17. Como abrir uma Comanda de Consumo de Profissional?" |
| A008 | Produtos e estoque | Valor de venda diferenciado para profissionais | Campo "Valor de Venda (Profissionais)" no cadastro do produto | — | Profissionais.md, "17. Como abrir uma Comanda de Consumo de Profissional?" |
| A009 | Financeiro | Caixinha dos profissionais | Financeiro > Caixinha dos Profissionais com +Crédito e -Débito; excedente da comanda e saldo entram no pagamento de comissões | Exige parâmetro "41 - Habilitar Caixinha" | Profissionais.md, "12. Como funciona o Caixinha" |
| A010 | Notificações | Notificação de agendamento ao profissional | Aviso no app e depois no WebAdmin quando horário é agendado; gestor recebe de todos, não-gestor só os seus | Autor do agendamento não é notificado; parâmetro 6 ativo; profissional conectado ao app | Comandas_Agendamentos.md, "7. Notificações de Agendamento, como elas funcionam?" |
| A011 | Profissionais e equipe | Excluir/desativar profissional (soft delete) | Lixeira em Cadastros > Profissionais move para aba "Removidos"; histórico preservado | Bloqueia se houver comandas abertas associadas | Profissionais.md, "1. Como excluir/desativar um profissional?" |
| A012 | Configurações | Parâmetros numerados que ligam recursos | Configurações > Parâmetros ativa recursos opcionais (6, 14, 34, 37, 41) | Recursos avançados só funcionam com o parâmetro ligado | Profissionais.md, "Leitura consolidada do módulo" (padrão 3); Comandas_Agendamentos.md, "8." |
| A013 | Integrações | Pixel do Facebook no site | Código do Pixel instalado no site do estabelecimento (acesso em Perfil > Conta > aba Empresa) | Exige conta e Pixel no Gerenciador de Negócios do Facebook; campo de colagem não detalhado | Profissionais.md, "2. PIXEL do Facebook: para que serve e como instalo?" |
| A014 | Agendamento online | Cadastro do cliente no app (manual ou redes sociais) | Cadastro manual (nome, e-mail, celular, senha) ou via Facebook, Google ou Apple ID; confirma e-mail | Confirmação de e-mail obrigatória | relatorio-appbarber-clientes.md, "1. Como meu cliente pode usar o aplicativo?" |
| A015 | Agendamento online | Aprovação manual do cliente pelo estabelecimento | Se exigida, o cliente solicita aprovação ao localizar o estabelecimento no app | Só agenda após aprovação | relatorio-appbarber-clientes.md, "1. Como meu cliente pode usar o aplicativo?" |
| A016 | Clientes/CRM | Vinculação de contas do cliente pelo celular | Contas antigas são vinculadas pelo número de celular | — | relatorio-appbarber-clientes.md, "1. Como meu cliente pode usar o aplicativo?" |

## Já no catálogo (fonte nova)

| ID existente | O que o relatório acrescenta (1 linha) | Fonte |
|---|---|---|
| F01-F05 | Bloqueio único e recorrente; desbloqueio em massa fica só no WebAdmin e o app tem artigo próprio; sem limites ou efeito sobre agendamentos existentes | Comandas_Agendamentos.md, "1. Como bloquear e desbloquear horários na agenda" |
| F06 | Cinza/preta indica ausência de jornada; correção em Horário de Trabalho > Fixo, com Período 2 se houver intervalo | Comandas_Agendamentos.md, "5. A agenda está aparecendo toda cinza/preta" |
| F08 | Detalha: aba "Agenda Recorrente"; campos Data início, Hora, Profissional, Serviço, Cliente, Periodicidade, Quantidade; cliente obrigatório; relata sucesso/falha por ocorrência | Comandas_Agendamentos.md, "3. Como crio um agendamento recorrente?" |
| F09 | Detalha: mesma aba, "Tipo" = Cancelar, informa Dia Início/Fim; cancela parcial ou total | Comandas_Agendamentos.md, "4. Como cancelo um agendamento recorrente?" |
| F10 | Preto = limites/intervalos da jornada (sem agendar, exceto encaixe, invisível ao cliente); marrom = encaixe; legenda completa não listada | Comandas_Agendamentos.md, "12. Qual é o significado das cores dos agendamentos" |
| F11, F19-F21 | Rodízio: ordem, agendamentos do dia, status Livre/Ausente/Em atendimento e categorias; relatório aponta sem critério de desempate | Profissionais.md, "9. Rodízio de profissionais: como funciona?" |
| F12 | Detalha: cancelar agendamento exige motivo obrigatório; cancelar comanda (Comandas > Abertas) cancela o agendamento; o inverso não exclui a comanda com outros itens | Comandas_Agendamentos.md, "9. Como faço para cancelar um agendamento? E uma comanda?" |
| F38-F40 | Reabrir comanda de caixa fechado: mensagem com usuário e data, finalizar caixa atual, reabrir em Histórico de caixa | Comandas_Agendamentos.md, "10. Como reabrir uma comanda de um caixa fechado?" |
| F13, F15, F18 | Recepção: "Disponível no Aplicativo" e "Disponível na Apresentação" = NÃO, associação MANUAL, sem horário de trabalho | Profissionais.md, "8. Como cadastrar um profissional/usuário para a recepção?" |
| F16 | Gestor: acesso total, imune a edição por não-gestores, exclusivo para Conta Digital, recursos financeiros e criação de perfis de acesso | Profissionais.md, "13. Gestor ou não gestor, como definir?" |
| F17 | Criação de perfis de acesso é exclusiva de gestor | Profissionais.md, "13. Gestor ou não gestor, como definir?" |
| F22 | Detalha: em aba Dados Usuário > Acesso, bloqueia Módulo Web e Aplicativo de forma independente; exige usuário criado | Profissionais.md, "7. Acessos do profissional: Módulo Web e Aplicativo" |
| F23 | Detalha: aba Removidos > "+Reativar"; valida vaga no plano e e-mail único; histórico permanece | Profissionais.md, "10. Como posso reativar um profissional que já foi excluído?" |
| F24-F27 | Confirma comissão, tempo e valor por profissional e serviço, com dois caminhos (pelo profissional ou pelo serviço) | Profissionais.md, "3. Associação de Profissional" |
| F28-F33 | Confirma deduções: tipo (só descrição), % por profissional, aplicação manual via "Contabilizar Deduções"; mudança vale só para o futuro | Profissionais.md, "4. O que são as Deduções?" |
| F34 | Detalha: tipo em Cadastros > Tipos > Remunerações, valor na aba Remunerações do profissional, pago em Financeiro > Comissões com "Contabilizar Remunerações"; gera recibo | Profissionais.md, "14. O que são Remunerações (salários)?" |
| F36 | Detalha: "+Gorjeta" na comanda com valor e profissional; editável; no relatório de comissões vira produto com comissão de 100% | Profissionais.md, "5. Meu profissional recebeu uma gorjeta, como lanço isso no sistema?" |
| F47, F48 | Cadastro e acesso são separados; profissional novo ou já cadastrado cria senha na aba Dados do Usuário | Profissionais.md, "6. Como meus profissionais podem usar o Aplicativo?" |
| F49 | Encaixe também disponível no app AppBarber PRO (Profissionais); desbloqueio em massa só no WebAdmin | Comandas_Agendamentos.md, "2. Como faço um encaixe na minha agenda?" |
| F55 | Detalha: parâmetro 37, aba Horário de Trabalho > "Para Serviços" (dia da semana + serviço); vale só no app do cliente | Profissionais.md, "11. Como disponibilizar serviços apenas em determinados dias da semana?" |

## Observações

- relatorio-appbarber-clientes.md termina truncado no meio da frase do artigo 1; só esse artigo foi lido (artigo 2 e seguintes, incluindo Tags e recuperação de senha, não constam do arquivo).
- Artigos sem conteúdo no relatório (não entram): "Se eu desmarcar a opção inserir no caixa" e "Profissional não aparece na Agenda".
- Nenhum texto dirigido ao assistente encontrado nos três arquivos.
