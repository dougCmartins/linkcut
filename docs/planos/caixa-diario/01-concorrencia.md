# Caixa diário — concorrência (recorte do catálogo)

Data: 2026-12-25. Fonte única: `docs/planos/concorrencia/00-catalogo.md` (linhas citadas por id e linha do arquivo). Nada aqui vem de fora do catálogo. O catálogo trata um concorrente de referência (AppBarber/AppBeleza, `00-catalogo.md:1-3`); as siglas da coluna "Fonte" (FIN, COM, PRO, PAC, COMIS, REL) são as dele. O que o catálogo não diz fica como "não verificado".

## Linhas do catálogo usadas

| Id | Tema | Como o concorrente resolve | Limite que o catálogo registra | Fonte (catálogo) | Entra no MVP? |
|---|---|---|---|---|---|
| F83 | Abertura, sangria e painel | Caixa abre com valor inicial, data de referência e observação; recebe comandas sozinho; aceita entradas e saídas manuais (despesa ou sangria) e "Para o próximo caixa"; no app, "VER DIA" e painel por cores (verde entradas, vermelho saídas, cinza fora do caixa, azul inicial) | "Saída manual exige saldo positivo no caixa"; fechar caixa e sangria não detalhados no app | `:96` (FIN, 8.; PRO, 2.5) | Sim. Diferença: a saída não é bloqueada por saldo (D5 desta spec) |
| F42 | Como funciona o Caixa | Abertura com valor inicial, recebimento automático, sangria, "Para o próximo caixa" e conferência no fechamento; no app, saldo total e por forma de pagamento | Mecânica exata de "Para o próximo caixa" e da conferência: não verificado | `:48`, `:292`, `:293` (FIN, 8.; PRO, 2.5) | Sim: abrir, receber dinheiro da comanda, fechar com contagem, diferença e valor que fica. Saldo por forma de pagamento: fora |
| F40 | Um caixa aberto por usuário | Para reabrir um caixa antigo, o atual do usuário precisa ser finalizado | "não é possível manter dois caixas abertos simultaneamente para o mesmo usuário" | `:46`, `:364` (Como reabrir uma comanda, p.2) | Sim, com outra chave: um caixa aberto por unidade (D2) |
| F38 | Bloqueio de reabertura com caixa fechado | Impede reabrir a comanda e informa o usuário e a data do caixa a reabrir; o caminho é reabrir o caixa, ajustar a comanda e fechar de novo | "é necessário reabrir esse caixa primeiro" | `:44`, `:288`, `:289` (FIN, 3.; COM, 10.) | Sim, na Fase B, com a trava no pagamento em dinheiro e não na comanda inteira (D8) |
| F39 | Reabrir caixa pelo histórico | Em Financeiro > Histórico de caixa localiza o caixa por data e usuário e reabre; cancelar pacote com estorno também passa por aí | — | `:45`, `:290` (COM, 10.; PAC, 2.3) | Sim (só a dona). Pacote: módulo 16 |
| F43 | Histórico de caixa | Tela em Financeiro > Histórico de caixa, com busca por data e usuário | — | `:49`, `:294` | Sim, por data. Busca por usuário: fora (só a dona opera, D3) |
| F69 | Vale pelo Caixa | Botão "Vale" com Valor, Tipo de Vale, Forma de Pagamento e Profissional; desconta das comissões | "Desconto ocorre na data do caixa, sem alteração" | `:82` (COMIS, 4.) | Parte: o caixa registra a saída em dinheiro com o profissional. O desconto na comissão é do módulo 9 (D10) |
| F79 | Comissão paga bloqueia reabrir; "Desfazer Pagamento" | Comanda com comissão paga não reabre; em Financeiro > Comissões > Extratos usa "Desfazer Pagamento" | "Evita inconsistência na comissão já recebida" | `:92` (COM, 6.) | Não. É inteira do módulo 9 (D11) |
| F161 | Relatórios de sangrias, retiradas e reposições | Citados como relatórios individuais | Conteúdo e filtros: não verificado ("passagem") | `:174` (REL, 2.4) | Sim, mínimo: lista de movimentos por período e tipo, com total por tipo |

Linhas vizinhas lidas só para fixar o corte (não entram): F37 comanda > caixa > financeiro (`:43`, `:287`: "vai ao Caixa ou a Contas a Receber conforme as bandeiras"), F70 vale pelo Financeiro com data (`:83`), F77 origem do pagamento de comissão caixa ou financeiro (`:90`), F81 consumo do profissional "Inserir no Caixa" (`:94`), F93 fluxo de caixa gerencial (`:106`).

## No linkcut hoje (de `../concorrencia/01-lacunas.md`)

| Id | linkcut | Evidência | Observação |
|---|---|---|---|
| F38 | parcial | `01-lacunas.md:67` | trava só por período de comissão |
| F39 | falta | `:68` | só reabre período de comissão |
| F40 | falta | `:69` | sem caixa |
| F42 | parcial | `:71` | só período de comissão |
| F43 | parcial | `:72` | filtro por data, sem usuário |
| F69 | falta | `:128` | sem caixa e sem vale |
| F79 | parcial | `:138` | falta estado "paga" e "Desfazer Pagamento" |
| F83 | falta | `:142` | busca caixa/cash/sangria/register: nada |
| F161 | falta | `:186` | sem caixa |

Conferido em 25/12: nada de caixa, sangria ou vale no backend nem no front (`00-mapa-codigo.md:33,42`).

## Leitura para o linkcut

- O concorrente manda toda comanda finalizada ao caixa (F37). No linkcut o "Concluir" de um toque não registra pagamento (`backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:41-42`; ADR 0004, D5), então o caixa só enxerga o dinheiro registrado como pagamento na comanda. É o maior limite do módulo e está escrito na tela.
- O concorrente bloqueia saída sem saldo (F83). Com o limite acima, o saldo previsto do linkcut pode estar abaixo do dinheiro real; bloquear impediria uma sangria legítima.
- O concorrente trava a comanda inteira quando o caixa está fechado (F38). No linkcut a trava fica no pagamento em dinheiro que pertence ao caixa fechado; reabrir a comanda não muda dinheiro (`backend/src/Domain/Orchestrator/Tab/Actions/ReopenTab.php:55`).
- Um caixa por usuário (F40) supõe vários operadores com gaveta própria. O linkcut só tem dois papéis, dona e barbeiro, sem recepção (`01-lacunas.md:34`).

## Não verificado no catálogo

Como o concorrente trata: caixa aberto que passa da meia-noite; diferença na conferência (se exige justificativa); o que acontece com a venda em dinheiro sem caixa aberto (o painel tem a cor "cinza fora do caixa", sem regra descrita); "Tipo de Vale"; conteúdo dos relatórios de F161; quem pode operar o caixa além do gestor.
