## Novas

Fontes abreviadas: Assinatura = relatorio-appbarber-assinatura.md; Pacotes = relatorio-appbarber-pacotes.md; Fidelidade = relatorio-appbarber-fidelidade.md; Mensagem = relatorio-appbarber-mensagem-noticia.md. A coluna final traz o título da seção do relatório.

| ID | Área | Funcionalidade | Como o concorrente faz (1 linha) | Regra/limite citado | Fonte (arquivo, seção) |
|---|---|---|---|---|---|
| C001 | Assinaturas e pacotes | Plano de assinatura comum (pagamento manual) | Cria o plano com Descrição, Tipo de Vencimento, Periodicidade e Dia de Vencimento | Vencimento: Data Fixa, Base na Contratação ou Base na Contratação Fixa | Assinatura, 5. Tudo sobre o Clube de Assinatura |
| C002 | Assinaturas e pacotes | Plano de assinatura recorrente com link de contratação | Mesmo cadastro com "Criar plano de recorrência = Sim"; gera link de contratação; cobrança automática no cartão | Link de contratação exclusivo por cliente | Assinatura, 5. Tudo sobre o Clube de Assinatura |
| C003 | Assinaturas e pacotes | Itens do plano com desconto e limite de usos | Escolhe serviços/produtos do plano, desconto e quantidade de usos | Desconto de 0% a 100%; 50 usos equivale a ilimitado | Assinatura, 5. Tudo sobre o Clube de Assinatura |
| C004 | Assinaturas e pacotes | Trava de remoção de item com fatura em aberto | Não deixa remover item vinculado a assinatura que tem fatura em aberto | — | Assinatura, 5. Tudo sobre o Clube de Assinatura (Inventário) |
| C005 | Assinaturas e pacotes | Venda de plano pela lista de assinantes | Informa plano comum, informa plano recorrente (link) ou deixa o cliente escolher (link) | — | Assinatura, 5. Tudo sobre o Clube de Assinatura |
| C006 | Assinaturas e pacotes | Pagamento manual da fatura de plano comum | O gestor registra o pagamento da fatura no sistema | Plano comum não tem cobrança automática | Assinatura, 5. Tudo sobre o Clube de Assinatura |
| C007 | Assinaturas e pacotes | Bloqueio de agendamento do assinante (fora dos dias e inadimplente) | Dois parâmetros do plano: "Bloquear agendamento fora dos dias designados" e "Bloquear agendamento de inadimplentes" | Impacto prático não detalhado no artigo | Assinatura, 4. Parâmetros do Clubes de Assinatura |
| C008 | Assinaturas e pacotes | Renovação e compra via PIX no plano recorrente | Parâmetros "Habilitar renovação via PIX" e "Habilitar compra via PIX" | Só planos recorrentes | Assinatura, 4. Parâmetros do Clubes de Assinatura |
| C009 | Assinaturas e pacotes | Contratação e cancelamento pelo cliente no app | Parâmetros "Permitir contratação pelo App" e "Permitir cancelamento pelo cliente no app" | Só planos recorrentes; fluxo de cancelamento não detalhado | Assinatura, 4. Parâmetros do Clubes de Assinatura |
| C010 | Assinaturas e pacotes | Retentativa de pagamento via cartão | Parâmetro "Permitir retentativa de pagamento via cartão" | Só planos recorrentes | Assinatura, 4. Parâmetros do Clubes de Assinatura |
| C011 | Assinaturas e pacotes | Visibilidade da assinatura (dias da semana e hint) | Parâmetros "Mostrar opção de assinatura por dias da semana" e "Não mostrar hint de assinatura" | — | Assinatura, 4. Parâmetros do Clubes de Assinatura |
| C012 | Assinaturas e pacotes | Associação automática da assinatura à comanda | Zera o valor e mostra a "estrelinha" se serviço, fatura, data, limite de usos e cadastro conferem | Cinco critérios; serviço igual ao do plano; cadastro único (sem duplicidade) | Assinatura, 2. Assinatura não associou na comanda |
| C013 | Assinaturas e pacotes | Alterar plano / atualizar valores de assinatura ativa | "Alterar plano" na fatura troca por plano existente ou por novo plano com valor atualizado; recomenda pausar a fatura | Disponível até 9 dias antes do vencimento da próxima fatura | Assinatura, 9. Atualizando Valores dos Planos de Assinatura |
| C014 | Assinaturas e pacotes | Cadastro de pacote | Cadastros > Pacotes > Meus Pacotes: nome, observação, imagem, expiração em dias, itens com quantidade e valor, total automático | Imagem JPG/PNG, máx. 500 KB; máximo de parcelas configurável | Pacotes, 2.1. Como Criar um Pacote no Sistema? |
| C015 | Assinaturas e pacotes | Pacote visível no app e vendável online | Campos "Disponível no App" e "Disponível p/ Pagamento Online" | — | Pacotes, 2.1. Como Criar um Pacote no Sistema? |
| C016 | Assinaturas e pacotes | Venda de pacote com pagamento integral | Cadastros > Pacotes > Venda de Pacotes > "+Venda"; valor vai ao caixa | Data de expiração do pacote deve estar em dia | Pacotes, 2.2. Como Vender o Pacote no Sistema |
| C017 | Assinaturas e pacotes | Venda de pacote com pagamento posterior | Registra a venda com R$ 0,00 e forma simbólica; depois usa "Pagar" em "Ver" | — | Pacotes, 2.2. Como Vender o Pacote no Sistema |
| C018 | Assinaturas e pacotes | Venda de pacote com pagamento parcial | Valor restante vira débito na Conta do Cliente; o pagamento posterior é lançado como crédito manual | Compensação do débito é manual | Pacotes, 2.2. Como Vender o Pacote no Sistema |
| C019 | Assinaturas e pacotes | Associação da comanda ao pacote | A comanda zera o item igual ao do pacote e mostra ícone de presente com "x" | Item deve ser exatamente o mesmo serviço/produto | Pacotes, 2.2. Como Vender o Pacote no Sistema |
| C020 | Assinaturas e pacotes | Cancelamento de pacote com estorno | Desassocia comandas, reabre o caixa da venda e usa CANCELAR > ESTORNAR VALOR; a movimentação sai do caixa | Sem desassociar, o estorno é parcial pelos itens consumidos | Pacotes, 2.3. Cancelamento de Pacote no Sistema |
| C021 | Assinaturas e pacotes | Cancelamento de pacote com crédito ao cliente | CANCELAR > CRÉDITO CLIENTE leva o valor para a Conta do Cliente | Não precisa abrir o caixa da venda | Pacotes, 2.3. Cancelamento de Pacote no Sistema |
| C022 | Multi-unidades | Gestão de assinantes multi-unidades | Cadastros > Clubes de Assinaturas > Assinantes > Assinantes Multi-Unidades, com Usos, Faturas, Cancelar e Pausar/Retomar | Cancelar é irreversível; Pausar/Retomar só em recorrente; fatura única (paga ou não paga) | Assinatura, 3. Gerenciando as Faturas do Clube de Assinatura Multi-Unidades |
| C023 | Multi-unidades | Ações sobre a fatura do assinante multi-unidades | Botões Pagar, Pular Fatura, Estornar, Documento de Estorno, Trocar Plano, Renovar, Recobrar | — | Assinatura, 3. Gerenciando as Faturas do Clube de Assinatura Multi-Unidades |
| C024 | Comissão | Comissão por produtividade em assinaturas (padrão) | % do valor da fatura dividido pelo total de atendimentos; cada profissional recebe pela sua quantidade | Gerada à mão, só após o fechamento da fatura; não pesa duração do serviço | Assinatura, 8. Comissão por Produtividade (divisão)… Multi-Unidades |
| C025 | Comissão | Comissão por minutos em assinaturas | % do faturamento do clube dividido pelos minutos atendidos, gerando valor por minuto | Habilitada pelo suporte; vale para todos os planos; gerada em Financeiro > Comissões > Assinaturas | Assinatura, 7. Comissão Dividida por Minutos nos Clubes de Assinatura |
| C026 | Comissão | Comissão fixa (%) por serviço em assinaturas multi-unidades | Define % por serviço no cadastro do plano; gera em Assinantes Multi-Unidades > Comissões com data de lançamento | Habilitada pelo suporte; geração manual | Assinatura, 6. Comissão Fixa (porcentagem)… Multi-Unidades |
| C027 | Comissão | Comissão sobre o valor original do serviço (assinatura) | Parâmetro "Gerar comissão com base no valor original do serviço" | Detalhe do cálculo não explicado | Assinatura, 4. Parâmetros do Clubes de Assinatura |
| C028 | Comissão | Comissão do pacote: pela venda, pela realização ou ambas | % da venda no cadastro do pacote e/ou % do serviço em cada comanda finalizada | Venda e realização juntas exigem o parâmetro 46 desabilitado | Pacotes, 2.1. Como Criar um Pacote no Sistema? |
| C029 | Relatórios | Relatório de novas contratações de assinatura | Relatório > Gerencial > Assinaturas, por período, separado em recorrente (app) e comum (balcão), com total | Sem exportação nem filtro por unidade documentados | Assinatura, 1. Relatório de Assinatura - Novas Contratações no Período |
| C030 | Financeiro | Conta do Cliente (crédito e débito) | Financeiro > Conta do Cliente recebe débito de venda parcial e crédito de cancelamento de pacote | Prazo de uso do crédito não definido | Pacotes, 2.2 e 2.3 |
| C031 | Fidelidade | Pontos de fidelidade por serviço/produto | No cadastro do item: "Incluir no programa de fidelidade?", "Pontos para Resgate" e "Pontos para Acumular" | "Pontos para Resgate seja sempre MAIOR que a quantidade de Pontos para Acumular" | Fidelidade, 2.1. Como faço para configurar os pontos |
| C032 | Fidelidade | Tela Fidelidade no app do cliente | Menu "Fidelidade" no estabelecimento mostra saldo e pontos necessários por item | — | Fidelidade, 2.1. Como faço para configurar os pontos |
| C033 | Fidelidade | Resgate pelo cliente no app com token | Cliente escolhe o item, recebe token por e-mail (também em "Ver histórico") e informa ao estabelecimento | Só resgata com pontos suficientes | Fidelidade, 2.2. Como fazer a gestão do Programa de Fidelidade? |
| C034 | Fidelidade | Validação do token na comanda | Token digitado no campo Token do item (ícone de lápis) zera o valor | Item da comanda deve ser exatamente o do resgate | Fidelidade, 2.2. Como fazer a gestão do Programa de Fidelidade? |
| C035 | Fidelidade | Aviso ao gestor quando o cliente resgata | O sistema notifica o gestor por sistema, aplicativo e e-mail a cada resgate | — | Fidelidade, 2.2. Como fazer a gestão do Programa de Fidelidade? |
| C036 | Fidelidade | Token gerado pelo estabelecimento (cliente sem app) | Cadastros > Clientes > Editar > aba Pontos do Usuário > Gerar Token, escolhe o item e copia | Validade do token e cancelamento não documentados | Fidelidade, 2.3. Meu cliente não tem o aplicativo… |
| C037 | Fidelidade | Ajuste manual de pontos do cliente | Na aba Pontos do Usuário, adiciona ou remove pontos | Sem auditoria nem limite documentados | Fidelidade, 2.4. Como adicionar pontos manuais |
| C038 | Fidelidade | Expiração de pontos (parâmetro global) | Validade dos pontos definida em parâmetro geral do sistema | citada de passagem | Fidelidade, 3. Leitura consolidada (Acoplamentos) |
| C039 | Fidelidade | Pontos gerados por itens de assinatura e de pacote | Plano e pacote têm opção para gerar pontos do programa de fidelidade | Pacote: campo "Gera Pontos" | Assinatura, 5. Tudo sobre o Clube de Assinatura; Pacotes, 2.1 |
| C040 | Notificações | Lembrete automático de agendamento (app, e-mail, SMS) | Disparado quando o cliente agenda pelo app, ligado em Configurações > Parâmetros | SMS exige créditos; automação só para agendamento pelo app | Mensagem, 2.1. Mensagem de lembrete: como funciona? |
| C041 | Notificações | Lembrete manual no agendamento | Cliente (app) ou gestor (WebAdmin) marca "Adicionar lembrete" e define a antecedência | — | Mensagem, 2.1. Mensagem de lembrete: como funciona? |
| C042 | Notificações | Lembretes extras | Cadastros > Lembretes envia lembrete pontual para qualquer agendamento futuro | — | Mensagem, 2.1. Mensagem de lembrete: como funciona? |
| C043 | Notificações | Edição dos textos de mensagem com tags | Cadastros > Tipos > Mensagens edita os textos e usa tags de personalização | — | Mensagem, 2.1. Mensagem de lembrete: como funciona? |
| C044 | Notificações | Mensagem de aniversário (manual ou automática) | Envio manual ou automático, inclusive por WhatsApp; passo a passo em sub-artigos | O artigo é só um índice; régua e custo não documentados | Mensagem, 2.3. Cadastro e Automatização das Mensagens de Aniversário |
| C045 | Notificações | Mensagem agendada para clientes | Cadastros > Mensagens p/ Usuários > "+Mensagem": descrição, data, hora, SMS opcional e clientes | Mensagem só pode ser lida uma vez; SMS consome créditos | Mensagem, 2.5. Qual a diferença entre Envio de Notícias e Envio de Mensagem? |
| C046 | Notificações | Compra de SMS | Existe artigo "Como compro SMS?" | citada de passagem | Mensagem, 5. Status |
| C047 | Notificações | Lembretes por WhatsApp Business | Existe artigo sobre enviar lembretes pelo WhatsApp Business | citada de passagem | Mensagem, 5. Status |

## Já no catálogo (fonte nova)

| ID existente | O que o relatório acrescenta (1 linha) | Fonte |
|---|---|---|
| F50 | Detalhe: botão "Enviar Lembrete" no agendamento abre o WhatsApp Web com texto pronto; sem custo extra; exige WhatsApp Web conectado; envio imediato, não programável | Mensagem, 2.4. Lembretes via WhatsApp |
| F53 | Detalhe: campo "Tempo de Retorno (dias)" no serviço; texto personalizável por serviço; enviada por app e e-mail; exemplo corte com retorno após 20 dias | Mensagem, 2.2. Mensagens de Retorno |
| F54 | Detalhe: notícia é para grupos grandes; mensagem é para poucos clientes e só pode ser lida uma vez; fluxo de envio de notícia não documentado | Mensagem, 2.5. Qual a diferença entre Envio de Notícias e Envio de Mensagem? |
| F39 | Cancelar pacote com estorno exige reabrir o caixa da venda em Financeiro > Histórico de Caixa > REABRIR | Pacotes, 2.3. Cancelamento de Pacote no Sistema |
| F43 | Mesmo caminho Histórico de Caixa citado no fluxo de cancelamento de pacote | Pacotes, 2.3. Cancelamento de Pacote no Sistema |
| F51 | Só reaparece o título do artigo de personalização de modelos, sem detalhe (não acessado pelo autor do relatório) | Mensagem, 5. Status |
| F52 | Só reaparece o título "Como compro créditos WhatsApp?", sem detalhe | Mensagem, 5. Status |

## Observações

- Nenhuma instrução dirigida ao leitor foi encontrada nos relatórios.
- Os relatórios trazem URL de seção e um e-mail de suporte; não foram reproduzidos.
- O relatório de Mensagem avisa que 4 dos 9 artigos não foram lidos pelo autor; só entram como "citada de passagem" ou como F51/F52.
