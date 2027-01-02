# Pagamento de comissão — concorrência (recorte do catálogo)

Data: 2027-01-02. Fonte única: `docs/planos/concorrencia/00-catalogo.md` (linhas citadas por id e linha do arquivo). Nada aqui vem de fora do catálogo. O catálogo trata um concorrente de referência (AppBarber/AppBeleza, `00-catalogo.md:1-3`, citado como em `../caixa-diario/01-concorrencia.md:3`); as siglas da coluna "Fonte" (COMIS, COM, PROF, PESO, PROD, FIN) são as dele. O que o catálogo não diz fica como "não verificado".

## Linhas do catálogo usadas

| Id | Tema | Como o concorrente resolve | Limite que o catálogo registra | Fonte (catálogo) | Entra no MVP? |
|---|---|---|---|---|---|
| F31 | Pagamento de comissões por profissional e período | "Em Financeiro > Comissões escolhe profissional e período e clica 'Pesquisar' para acessar o pagamento". Detalhe: "o relatório Financeiro > Comissões é o ponto central; o sistema calcula a comissão, o gestor seleciona período e profissional e gera o pagamento manualmente" | — | `:37` (O que são as Deduções… .pdf, p.5-6); `:280` (COMIS, Visão geral do módulo) | Sim, Fase A: pagar por profissional e período, com data de pagamento e estado "pago" |
| F32 | Recibo de pagamento com deduções | "Ao selecionar a dedução, ela entra na lista de pagamentos do recibo e é subtraída do total" | — | `:38` (O que são as Deduções… .pdf, p.7) | Sim. Fase A: recibo com uma linha por comissão. Fase B: linhas de vale, bonificação e desconto, selecionáveis, subtraídas do total |
| F34 | Remunerações (salários) | Tipo em Cadastros > Tipos > Remunerações, valor na aba Remunerações do profissional, pago em Financeiro > Comissões com "Contabilizar Remunerações"; gera recibo | A linha original é "citada de passagem" (`:40`) | `:40`; `:281` (PROF, "14. O que são Remunerações (salários)?"); `:282` (PESO, 2.7; PROD, 2.7) | Não como cadastro. Contorno na Fase B: bonificação com descrição entra no recibo (D20) |
| F66 | Auxiliares nos serviços | Parâmetro 34 libera aba "Auxiliar" no serviço: "Usa Auxiliar" e base de pagamento (valor do serviço ou % do profissional principal) | "Exige parâmetro '34 - Habilitar configuração de auxiliar'" | `:79` (COM, "8. Tenho auxiliares nos meus serviços, como proceder?") | Não (D23) |
| F68 | Bonificações e descontos manuais | "Em Financeiro > Comissões, escolhe período e profissional e lança bonificação ou desconto com valor e data" | "Editar/excluir filtrando por tipo e data" | `:81` (COMIS, 2. Bonificações e Descontos) | Sim, Fase B: lançar e remover; editar fica fora (D13) |
| F70 | Vale/adiantamento pelo Financeiro com data escolhida | "Em Financeiro > Entrada/Saída > 'Vale', permite selecionar a data do desconto" | "Data específica do desconto selecionável" | `:83` (COMIS, 4. Como lanço um adiantamento e/ou vale) | Sim, Fase B: lançamento do tipo "vale por fora do caixa", com data (D13) |
| F71 | Comissão de venda de produtos por item | "Em Cadastros > Produtos, campo 'Comissão (%)' de cada produto" | "Configuração item a item (trecho parcial no relatório)" | `:84` (COMIS, 6. Como faço para cadastrar comissão de venda de Produtos?) | Não: depende do módulo 10 (D22) |
| F72 | Valor bruto, líquido e descontado | O relatório de comissões mostra bruto (cheio), líquido (após taxa da bandeira dividida entre as partes) e descontado | "Regra do rateio da taxa não detalhada" | `:85` (COMIS, 8. Valor bruto, líquido e descontado) | Parte: base, descontos e valor final já aparecem. O "líquido da taxa da bandeira" não (D24; pergunta P1) |
| F77 | Clube: pagar comissões selecionadas | No relatório Totais - Analíticos seleciona e escolhe origem (caixa/financeiro) e valor bruto, líquido ou descontado | "Remunerações, deduções e caixinha são opções no pagamento (deduções e caixinha citadas em Peso; produtividade cita só remunerações)" | `:90` (PESO, 2.7; PROD, 2.7) | Parte, Fase C: origem "por fora" ou "do caixa aberto". Seleção linha a linha e o clube: fora |
| F79 | Bloqueio de reabertura por comissão paga e "Desfazer Pagamento" | "Comanda com comissão paga não reabre; em Financeiro > Comissões > Extratos usa 'Desfazer Pagamento' e só então reabre" | "Evita inconsistência na comissão já recebida" | `:92` (COM, "6. Não é possível reabrir essa comanda… pagamento de comissão") | Sim, Fase A, inteira |
| F91 | Caixinha dos profissionais | "Financeiro > Caixinha dos Profissionais com +Crédito e -Débito; excedente da comanda e saldo entram no pagamento de comissões" | "Exige parâmetro '41 - Habilitar Caixinha'" | `:104` (PROF, "12. Como funciona o Caixinha") | Não (D21) |

Linhas vizinhas lidas só para fixar o corte (não entram): F33 alteração de dedução vale só para o futuro (`:39`; o linkcut já tem `starts_on` nos ajustes); F35 como funcionam as comissões (`:41`, `:283`: "efetivada só na finalização"); F36 gorjeta (`:42`, `:284`: "no relatório de comissões vira produto com comissão de 100%"; `:285`: "Usar caixinha" no pagamento); F67 comissão de pacotes (`:80`, módulo 16); F69 vale pelo Caixa (`:82`: "desconta das comissões", "Desconto ocorre na data do caixa, sem alteração"), cuja saída de dinheiro o módulo 8 já entregou e cujo desconto é deste módulo; F81 comanda de consumo do profissional (`:94`); F95 desconto por tipo de pagamento incidir ou não sobre a comissão (`:108`).

## No linkcut hoje (de `../concorrencia/01-lacunas.md`)

| Id | linkcut | Evidência | Observação |
|---|---|---|---|
| F31 | parcial | `01-lacunas.md:56` | fecha período; sem estado "pago" |
| F32 | falta | `:57` | só CSV, sem deduções |
| F34 | falta | `:59` | profissional sem campo de salário |
| F66 | falta | `:125` | sem auxiliar |
| F68 | falta | `:127` | só deduções por regra; sem lançamento avulso |
| F70 | falta | `:129` | despesa avulsa tem data, mas não desconta comissão |
| F71 | falta | `:130` | produto sem campo de comissão |
| F72 | parcial | `:131` | mostra base, percentual e descontos; falta bruto/líquido e rateio da taxa |
| F77 | parcial | `:136` | fecha o período inteiro, sem seleção nem origem |
| F79 | parcial | `:138` | bloqueio só por período fechado; falta "paga" e "Desfazer Pagamento" |
| F91 | falta | `:159` | sem saldo de caixinha |

Conferido em 02/01/2027 no código (`00-mapa-codigo.md`, seção "Reconferência de 2027-01-02"): não há estado "pago", data de pagamento nem recibo (`00-mapa-codigo.md:27-32,150`); o vale existe no caixa e não desconta comissão (`:115-119`); o período fechado já bloqueia reabrir (`:125`); a tela diz que "o pagamento é feito por fora" (`frontend/src/i18n/pt-BR.ts:1633`).

## Leitura para o linkcut

- O concorrente paga "por profissional e período" (F31). O linkcut já tem o relatório com esse mesmo filtro (`backend/src/Domain/Finance/Data/CommissionReportQueryData.php:20-27`); falta só o ato de pagar.
- O fechamento de período do linkcut vale para a unidade inteira, todos os profissionais de uma vez (`backend/src/Domain/Finance/Actions/CloseCommissionPeriod.php:30-33`). O pagamento do concorrente é por profissional. São duas coisas e continuam duas (D3).
- No concorrente a dedução é escolhida na hora do pagamento ("Contabilizar Deduções", `00-catalogo.md:278`). No linkcut os ajustes já entram no cálculo de cada comissão ao fechar a comanda (`backend/src/Domain/Finance/Actions/RecordCommissionEntry.php:19-43`); por isso o recibo do linkcut só escolhe, na hora de pagar, o que é avulso: vale, bonificação e desconto.
- O concorrente desconta o vale "na data do caixa, sem alteração" (F69). No linkcut o vale do caixa tem `occurred_on` e `staff_id` (`backend/database/migrations/2026_12_26_100000_create_cashier_tables.php:53,55`) e nenhuma ligação com `Finance` (`00-mapa-codigo.md:118`): a ligação nasce aqui, do lado de `Finance`.
- F72 mistura dinheiro da barbearia com taxa de terceiro (a bandeira). O linkcut não guarda taxa de bandeira; o ADR 0004 deixou taxa e prazo para o módulo 11 (`docs/adr/0004-comanda-dominio-sales.md:135-139`). Sem o dado, não há "líquido" a calcular.

## Não verificado no catálogo

A regra do rateio da taxa da bandeira (F72, "não detalhada"); se o concorrente permite pagamento parcial de uma comissão; se o "Desfazer Pagamento" tem prazo ou exige permissão; o que acontece com o vale maior que a comissão do período; o conteúdo exato do recibo (campos, assinatura, impressão); se a remuneração (F34) é mensal, por período ou avulsa; como a caixinha (F91) é dividida entre os profissionais além de "dividido entre os profissionais" (`:285`); a mecânica do "financeiro" como origem do pagamento (F77).
