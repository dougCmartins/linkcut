# Módulos: das lacunas ao backlog

Gerado em 2026-12-07 pelo orquestrador, a partir de `01-lacunas.md` (232 funcionalidades). Cada linha `falta`, `parcial`
ou `fora?` cai em **um** módulo. O módulo é a unidade que vira spec em `docs/planos/<modulo>/`, depois uma decisão em
`docs/decisoes/` e só então entra na rotina. A ordem e o esforço são **propostas**: o dono confirma no painel.

Esforço: P 1-2 · M 3-5 · G 6-10 dias úteis (estimativa do orquestrador; a spec de cada módulo confirma).

## Onda 1: operação do dia a dia

Fecha o ciclo **agenda → comanda → caixa → comissão → estoque**: o que a barbearia usa todo dia e o motivo mais comum
para não trocar de sistema.

| # | Módulo | Cobre | Esforço | Depende de | Observação |
|---|---|---|---|---|---|
| — | Decisões 0004 a 0009 (já decididas) | P2 F01 F04-F07 F10 F12 F27 F47 F49 F55 | ~22 | — | na fila da rotina |
| 5 | Conta e acesso | F13 F65 F123 F169 F231 | 9 (spec) | — | trocar senha (dona e barbeiro), trocar o dono da conta, lixeira de profissional, ficha do profissional |
| 6 | Agenda: criar pelo painel, recorrente, encaixe e exceções | F08 F09 F59 F60 F61 F124 | 13 (spec) | 0005, 0007 | **base: a dona cria agendamento pelo painel (hoje não cria)**; série, encaixe, jornada por período, push ao barbeiro |
| 7 | Comanda | F36 F37 F41 F64 F80 F81 F84 F85 F86 F87 F88 F89 F95 F98 | G 10 | 0007 | **domínio novo**: `arquiteto-software` (ATAM/CBAM/ADR) antes da spec. Itens (serviço e produto), cortesia, desconto, gorjeta, formas de pagamento registradas (sem receber online) |
| 8 | Caixa diário | F38 F39 F40 F42 F43 F69 F83 F161 | 9,5 (tarefas de 25/12) | 7 (só a Fase B) | abrir com valor inicial, sangria, vale, fechar, reabrir pelo histórico |
| 9 | Pagamento de comissão | F31 F32 F34 F66 F68 F70 F71 F72 F77 F79 F91 | G 7 | 7, 8 | status "pago" e desfazer, recibo com deduções, salário fixo, vale, bônus, auxiliar, caixinha, comissão de produto |
| 10 | Produtos e estoque | F135-F144 | G 6 | 7 | entrada e saída, reserva na comanda aberta, uso interno, consignado, combos, código de barras |

Onda 1: ~22 + 49 = **~71 dias de tarefa** (módulos 5 e 6 revistos pelas specs de 07/12).

## Onda 2: gestão

| # | Módulo | Cobre | Esforço | Depende de | Observação |
|---|---|---|---|---|---|
| 11 | Financeiro | F92 F93 F96 F97 | M 5 | 7, 8 | conta do cliente (crédito e débito), fluxo de caixa, tipos de despesa, contas a pagar |
| 12 | Relatórios gerenciais | F146-F148 F154-F160 F162 F163 | G 8 | 7, 8, 10 | ocupação, ticket médio, ranking, lucro por item, painel do barbeiro, mapa de calor |
| 13 | CRM: ficha e clientes | F45 F102-F108 F149-F153 | G 7 | — | prontuário/anamnese, restrições, vínculo por celular, tempo por cliente, retorno, dias sem vir |
| 14 | Mensagens e campanhas | F50 F51 F53 F54 F125-F130 F133 F134 | G 6 | 13 | por e-mail, push e `wa.me` (SMS e WhatsApp oficial seguem fora); aniversário, retorno, textos editáveis |
| 15 | Equipe: recepção, perfis, rodízio e fila | F11 F15 F17 F19 F20 F21 F62 F170 | G 8 | 0004, 0008 | usuário de recepção, perfil por menus, ordem de chegada, lista de espera |
| 16 | Pacotes de serviços | F67 F122 F198 F199 F200-F205 | G 7 | 7, 11 | venda à vista, depois ou parcial, consumo na comanda, cancelamento com estorno ou crédito |

Onda 2: **~41 dias de tarefa**.

## Onda 3: fidelização e crescimento

| # | Módulo | Cobre | Esforço | Depende de | Observação |
|---|---|---|---|---|---|
| 17 | Clube de assinatura | F73-F76 F78 F145 F172-F178 F180-F185 F187-F191 F193 F195-F197 F206 | G 10 | 7, 9, 16 | **estrutural** (`arquiteto-software`). Q1 (07/12): fatura manual paga na barbearia agora; a cobrança fica atrás de uma porta para o provedor online do item 24 |
| 18 | Clube multi-unidades | F219-F223 | M 4 | 17 | matriz define planos, filiais atendem, rateio entre unidades |
| 19 | Fidelidade | F210-F218 | M 5 | 7 | pontos por serviço/produto, resgate com código, expiração |
| 20 | Vitrine e catálogo | F63 F109-F113 F115 F118 F164-F167 F171 F207 F224 F229 | G 7 | — | destaque, extras, combos, link com serviço e barbeiro, QR, categorias, preço programado, desconto por horário, cupom, pixel |
| 21 | App do profissional | F119-F121 | P 2 | 0008 | barbeiro cadastra cliente e serviço pelo celular |
| 22 | Importação de dados | F57 | M 5 | 13 | planilha de clientes, serviços e profissionais |
| 23 | Integrações | F227 F228 | M 5 | — | API pública e totem; baixa prioridade |
| 24 | Estudo: cobrança online (Mercado Pago) | F179 F186 F192 F194 F208 + parte online de F173 F184 F193 F199 | M 3 | 16, 17 | estudo + ADR (`arquiteto-software`): cada barbearia vincula a própria conta (OAuth), o dinheiro não passa pelo linkcut |

Onda 3: **~38 dias de tarefa** + estudo (~3).

**Total do foco:** ~136 dias de tarefa + o estudo. Sem data-alvo (Q2, 07/12): a rotina roda 3 vezes por dia e o painel
mostra a previsão pelo ritmo real, com margem de 30%.

## Fora (não entra no backlog)

| Motivo | Linhas |
|---|---|
| Descartado pelo dono (05/12) | F25 F26 |
| Receber pagamento online avulso / conta digital | F56 F90 F94 F99 F100 F101 F114 F209 F225 |
| SMS e WhatsApp oficial | F52 F131 F132 F226 |
| Módulo fiscal, zerar financeiro, app nativo de loja | F22 F44 F58 F82 F117 |
| Billing do linkcut (fora do foco) | F230 |
| Cobrança online de clube e pacote | F179 F186 F192 F194 F208 e a parte online de F173 F184 F193 F199: **não é fora**, vai para o estudo (item 24) |
