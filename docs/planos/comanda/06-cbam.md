# CBAM: comanda (domínio `Sales`, razão por comanda)

> Benefício = soma(utilidade × peso). ROI = benefício ÷ dias. Cenários S1 a S11 em `05-atam.md`. Utilidades são
> julgamento do arquiteto (0 = pior caso, 100 = resposta ideal), ancoradas nos riscos do ATAM. Custos em dias úteis de
> desenvolvimento (testes, migration, docs e a tela da comanda inclusos), hipóteses do orquestrador.

## Pesos dos cenários (somam 1,0)

| Cenário | Peso | Por quê |
|---|---|---|
| S1 "Concluir" em um toque | 0,15 | é o uso diário do barbeiro individual |
| S2 histórico e comissão intactos | 0,15 | dinheiro já fechado; erro é visível na hora |
| S3 venda só de produto | 0,10 | F80, motivo de existir o módulo |
| S4 período fechado respeitado | 0,10 | integridade financeira |
| S5 módulos futuros sem retrabalho | 0,15 | 5 módulos dependem (8, 9, 10, 16, 17) |
| S6 isolamento entre tenants | 0,05 | já é padrão do projeto |
| S7 fechamento concorrente | 0,05 | duas telas (dona e barbeiro) |
| S8 desempenho (VPS 2 GB) | 0,05 | escrita pequena |
| S9 cobrança online futura | 0,05 | decisão do dono de 2026-12-07 |
| S10 LGPD | 0,05 | nome do cliente numa tabela nova |
| S11 conta completa | 0,10 | cortesia, desconto, gorjeta, pagamento dividido |

## Utilidade (0 a 100) por abordagem

| Cenário | Peso | A `Sales`, razão por comanda | B dentro de `Finance` | C mínimo (colunas) | D `Sales`, razão por item |
|---|---|---|---|---|---|
| S1 | 0,15 | 90 | 90 | 95 | 85 |
| S2 | 0,15 | 95 | 90 | 95 | 55 |
| S3 | 0,10 | 90 | 85 | 10 | 90 |
| S4 | 0,10 | 85 | 85 | 60 | 80 |
| S5 | 0,15 | 90 | 50 | 15 | 70 |
| S6 | 0,05 | 90 | 90 | 90 | 90 |
| S7 | 0,05 | 85 | 85 | 70 | 75 |
| S8 | 0,05 | 80 | 80 | 90 | 60 |
| S9 | 0,05 | 85 | 70 | 20 | 85 |
| S10 | 0,05 | 80 | 80 | 70 | 75 |
| S11 | 0,10 | 90 | 90 | 55 | 90 |
| **Benefício** | 1,00 | **88,75** | **80,75** | **60,25** | **76,75** |

Justificativas curtas das notas que decidem: S2-D 55 porque `count(*)` e ticket médio passam a contar itens
(`ListHistory.php:41,48`; `BuildBrandReport.php:39`); S3-C 10 porque não há linha sem agendamento (F80); S5-B 50 e S5-C 15
porque `Finance` viraria vizinho de estoque e pacote (`08-pitfalls.md:11`) ou tudo ficaria preso a `booking_requests`.

## Custo

| Abordagem | Dias de desenvolvimento | Operação por mês | Risco residual |
|---|---|---|---|
| A | 10 (igual ao "G 10" de `02-modulos.md:19`) | R$ 0: sem infra nova; ~+3 linhas por atendimento (~2 mil linhas/mês num tenant de 600 atendimentos, hipótese) | R1, R3, R4 (mitigados) |
| B | 8 | R$ 0 | `Finance` cresce; extrair depois |
| C | 5 | R$ 0 | não atende S3; refazer a cada módulo |
| D | 14 (receita por item mexe em 9 consumidores, `00-mapa-codigo.md`, Consumidores) | R$ 0, razão ~3× maior | S2 |

Retrabalho esperado quando os módulos 8, 9, 10, 16, 17 chegarem (hipótese do arquiteto, sem medição): B +4 dias
(extrair a comanda de `Finance` e reescrever as chamadas); C +8 dias (criar a comanda depois e migrar o histórico);
A e D 0.

## ROI

| Abordagem | Benefício | Dias | ROI imediato | Dias com retrabalho | ROI com retrabalho |
|---|---|---|---|---|---|
| A | 88,75 | 10 | 8,88 | 10 | **8,88** |
| B | 80,75 | 8 | 10,09 | 12 | 6,73 |
| C | 60,25 | 5 | 12,05 | 13 | 4,63 |
| D | 76,75 | 14 | 5,48 | 14 | 5,48 |

Leitura honesta: no ROI imediato, C e B vencem A. C é eliminada porque falha S3 (utilidade 10, a venda só de produto é
requisito do módulo). B perde para A só quando se conta o retrabalho dos cinco módulos que dependem da comanda (hipótese
de +4 dias); se o dono duvidar dessa hipótese, a diferença entre A e B é pequena (10,09 contra 8,88) e o desempate
passa a ser S5 (modificabilidade) e a regra de `08-pitfalls.md:11`. Recomendação: **A**.

## Retorno financeiro (hipóteses)

- A comanda não cobra nada sozinha: é o que "a barbearia usa todo dia e o motivo mais comum para não trocar de sistema"
  (`02-modulos.md:11`). O retorno vem de manter e converter pagantes.
- Hipótese: plano Pro de R$ 29 a R$ 39 por mês (`docs/ideias-cobranca.md:26`). Cada barbearia que passe a usar o linkcut
  como sistema completo graças à comanda vale ~R$ 34/mês. Para pagar 10 dias de desenvolvimento não há número de
  conversão medido; o retorno só se mede em produção (barbearias com ≥ 1 comanda por semana). Sem esse dado, não
  se declara tempo de retorno.
- Custo de operação: R$ 0/mês de infra; suporte: sem estimativa.

## Fases ordenadas por ROI (cada uma é uma PR e entrega algo)

Regra de alocação: cada cenário conta na fase que o satisfaz; os parciais são divididos pela metade ou em terços.

| Fase | Entrega (1 PR) | Dias | Benefício da fase | ROI |
|---|---|---|---|---|
| F1 Fundação e paridade | domínio `Sales` (comanda e itens de serviço), migrations aditivas (`tab_id` nullable no razão), `Orchestrator/Tab` (abrir, fechar, reabrir), `CompleteAppointment` e `ReopenAppointment` passam por ela sem mudança visível, trava de período por comanda, anonimização, bloqueio concorrente. **Sem tela nova.** | 3 | S1 13,5 + S2 14,25 + S4 8,5 + S6 4,5 + S7 4,25 + S8 4 + S10 4 + S5 (metade) 6,75 = **59,75** | **19,9** |
| F2 Venda avulsa e produtos | item de produto (preço do `Catalog` congelado), comanda sem agendamento, cliente opcional, formas de pagamento registradas e dividido (`tab_payments`), tela da comanda | 3,5 | S3 9 + S9 4,25 + S11 (um terço) 3 + S5 (um quarto) 3,375 = **19,625** | 5,6 |
| F3 Conta completa | cortesia, desconto da comanda e do item, valor do item editável, gorjeta, rateio exato em centavos, regra do período que inclui hoje (D8), tela de reabertura | 3,5 | S11 (dois terços) 6 + S5 (resto) 3,375 = **9,375** | 2,7 |
| **Total** | | **10** | **88,75** | 8,88 |

**MVP recomendado:** F1 + F2 (6,5 dias): o "Concluir" passa pela comanda sem o barbeiro perceber, e a dona já vende
produto sem agendamento. A F3 vem depois (dependência da F2 e menor ROI); o módulo 8 (caixa) só precisa de F2.
Ordem por ROI coincide com a ordem de dependência (F1 → F2 → F3), então não há conflito.

Fora destas fases (módulos próprios, sem retrabalho por causa do desenho de ganchos em `07-adr-rascunho.md`):
caixa (8), pagamento de comissão com gorjeta e comissão de produto (9), estoque (10), pacotes (16), clube (17), cobrança
online (24), consumo do profissional (F81, `[DECIDIR D9]`), encaixe pela comanda (F64, módulo 6), preço por item com
comissão própria (F88).
