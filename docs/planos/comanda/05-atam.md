# ATAM: onde a comanda vive e como a receita e a comissão nascem dela

> Análise de arquitetura do módulo 7 (Comanda) de `docs/planos/concorrencia/02-modulos.md:19`, pela skill
> `arquiteto-software`. Antes da spec. Mapa do código em `00-mapa-codigo.md`. Data: 2026-12-07.
> Termos: **comanda** = `Tab` no código (inglês, `CLAUDE.md` regra 1); **razão** = `revenue_entries` + `commission_entries`.
> Custos e ROI em `06-cbam.md`; decisão proposta em `07-adr-rascunho.md`.

## Objetivo de negócio

A dona e o barbeiro individual fecham a conta do cliente em um só lugar (serviços, produtos, desconto, cortesia, gorjeta,
forma de pagamento registrada), inclusive a venda sem agendamento, sem que o faturamento e a comissão já gravados mudem e
sem piorar o toque único do "Concluir" de hoje. Isso destrava caixa, comissão paga, estoque, pacotes e clube
(módulos 8, 9, 10, 16, 17, `02-modulos.md:20-22,35,43`).

## Fatos do código que moldam a decisão

1. **Hoje não existe comanda.** "Concluir" lê o agendamento e grava receita e comissão na mesma transação
   (`Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:41-84`; receita l.60, comissão l.70). Não há item,
   desconto, cortesia, gorjeta nem forma de pagamento (`00-mapa-codigo.md`, Lacunas).
2. **O razão é chaveado por `booking_request_id`**, em quatro pontos: `RecordServiceRevenue.php:21` (updateOrCreate),
   `RemoveServiceRevenue.php:16`, `RecordCommissionEntry.php:33` e `AssertAppointmentNotInClosedPeriod.php:16`; a
   anonimização LGPD usa o mesmo id (`AnonymizeRevenueClients.php:18`).
3. **Uma linha de receita = um atendimento.** `ListHistory.php:41` e `BuildBrandReport.php:39` usam `count(*)` como
   número de atendimentos, e o ticket médio é `total/count` (`ListHistory.php:48`). Mudar a granularidade da linha muda
   esses números.
4. **Consumidores que só leem forma e valor:** `price_in_cents` e `cost_in_cents` somados (`ShowMonthToDate.php:28-31`,
   `ListHistory.php:41`, `BuildBrandReport.php:36-43`); `amount_in_cents`, `staff_id`, `date`, `closing_id` das comissões
   (`BuildBrandReport.php:44-60`, `ListOpenCommissionEntries.php:26-31`, `ListCommissionReport.php:20-25`,
   `CloseCommissionPeriod.php:30-33`). O contrato exposto ao front é `RevenueEntryData` (7 campos,
   `Finance/Data/RevenueEntryData.php:12-20`).
5. **O esquema já aceita linha sem agendamento na receita:** `booking_request_id` é `nullable` e a unicidade
   `(tenant_id, booking_request_id)` convive com vários NULL (`2026_10_21_100000_create_finance_tables.php:18,27`). Na
   comissão não: `booking_request_id` é `NOT NULL` e único com o tenant (`2026_11_21_100000_create_commission_tables.php:60,71`).
6. **Só se conclui o que é de hoje:** `MarkBookingRequestCompleted.php:26-28` recusa data diferente de hoje. Logo, não há
   fechamento com data passada; o período de comissão fechado só afeta a reabertura e um período que inclua hoje.
7. **A trava de período só vale na reabertura:** `ReopenAppointment.php:42` chama `AssertAppointmentNotInClosedPeriod`;
   `CompleteAppointment` não chama (l.39-85). A trava olha o `closing_id` da entrada e qualquer fechamento ativo que cubra a
   data (`AssertAppointmentNotInClosedPeriod.php:16-31`).
8. **Comissão já aceita várias linhas de serviço e preço congelado:** pesa pelo preço de catálogo
   (`CalculateCommission.php:49-60`) e a base usa `request->price_in_cents ?? soma do catálogo` (`CompleteAppointment.php:49`).
   Não há regra de comissão para produto (`00-mapa-codigo.md`, Comissão).
9. **Produto é vitrine:** `Catalog/Models/Product.php:16` tem nome, preço, imagem e posição; sem custo nem estoque.
   Único consumidor: `PresentPublicProducts` (`00-mapa-codigo.md`, Produto).
10. **Fronteiras guardadas por teste:** domínio só importa a si mesmo, `Tenant` e `Shared`; o `Orchestrator` pode importar
    todos (`tests/Feature/ArchitectureTest.php:29`); ADR 0001. `.cursor/rules/08-pitfalls.md:11,14` proíbe god class e
    "domínio por tabela"; `02-backend.md:39` exige transação + `lockForUpdate` em operação financeira.
11. **Cobrança online fica para depois** (decisão do dono 2026-12-07, `docs/planos/_registros/decisoes.md`): a comanda só
    registra a forma; o provedor entra por interface + adaptador (ADR 0001, item 5).
12. **Só dono ou o barbeiro dono do atendimento conclui; só o dono reabre**
    (`CompleteAppointment.php:87-101`, `ReopenAppointment.php:36`). A comanda herda essas regras.

## Árvore de utilidade

| Atributo | Refinamento | Cenário | Importância | Dificuldade |
|---|---|---|---|---|
| Usabilidade do barbeiro individual | "Concluir" continua em um toque | S1 | Alta | Média |
| Integridade do histórico (compatibilidade) | faturamento, ticket médio e comissão já gravados não mudam | S2 | Alta | Alta |
| Cobertura funcional | venda só de produto, sem agendamento | S3 | Alta | Média |
| Integridade financeira | período de comissão fechado não é violado | S4 | Alta | Média |
| Modificabilidade | caixa, estoque, pacotes, clube plugam sem retrabalho | S5 | Alta | Alta |
| Isolamento entre tenants | comanda, itens e pagamentos por tenant | S6 | Alta | Baixa |
| Consistência / concorrência | fechar duas vezes não duplica dinheiro | S7 | Alta | Média |
| Desempenho e custo de operação (VPS 2 GB) | fechar comanda e listar histórico sem queries a mais | S8 | Média | Média |
| Extensibilidade a serviço externo | cobrança online entra por interface + adaptador | S9 | Média | Baixa |
| Privacidade (LGPD) | exclusão de conta anonimiza também a comanda | S10 | Média | Baixa |
| Cobertura funcional | conta completa: produto, cortesia, desconto, gorjeta, pagamento dividido | S11 | Alta | Média |

## Cenários

| # | Estímulo | Ambiente | Resposta | Medida |
|---|---|---|---|---|
| S1 | barbeiro individual toca "Concluir" num atendimento de hoje | produção, 1 tenant, sem mexer na comanda | cria a comanda com os serviços do agendamento, fecha e grava receita e comissão como hoje | 1 requisição, 0 passos novos na tela; mesmos valores do "Concluir" atual em ≥ 20 fixtures (teste de paridade) |
| S2 | a migration roda num tenant com histórico | produção, linhas antigas existentes | linhas antigas não são tocadas; histórico, mês até hoje, relatório da marca e exportação devolvem os mesmos números | diferença 0 em soma, contagem e ticket médio; `HistoryTest`, `MonthToDateTest`, `CommissionClosingTest`, `CompleteAppointmentTest`, `CommissionOnCompleteTest`, `ServiceRevenueTest` passam sem alterar asserts |
| S3 | a dona vende 2 produtos a um cliente sem agendamento | produção | abre a comanda avulsa, soma, fecha; entra 1 linha de receita sem `booking_request_id` e nenhuma comissão | 1 linha em `revenue_entries` com `booking_request_id` NULL; 0 em `commission_entries`; aparece no histórico e no mês até hoje |
| S4 | a dona tenta reabrir (ou alguém fechar) uma comanda cujo período de comissão está fechado | período fechado ativo | recusa com `PERIOD_CLOSED`, sem alterar comanda, receita nem comissão | 100% das tentativas barradas nos testes; 0 linhas alteradas |
| S5 | o time implementa caixa, estoque, pacotes ou clube | desenvolvimento | cada módulo só adiciona: coluna nullable, valor novo de `kind`, uma Action do domínio novo e uma chamada no `Orchestrator` | alterações em `Finance` e em `tab_items` ≤ 1 coluna nullable por módulo; 0 mudança no contrato `RevenueEntryData`; `ArchitectureTest` verde |
| S6 | usuário do tenant A lista ou fecha comanda | produção, 2 tenants | só vê e muda comandas do tenant A | 0 registro do tenant B nos testes de isolamento de comanda, item e pagamento |
| S7 | dona e barbeiro fecham a mesma comanda ao mesmo tempo, ou o app repete a requisição | produção | uma fecha, a outra recebe o resultado já fechado (idempotente) | 1 linha de receita e 1 de comissão após N=10 fechamentos concorrentes (teste) |
| S8 | fechar comanda de 20 itens; abrir o histórico de 12 meses | produção, VPS 2 GB | fechamento em uma transação; histórico lê só `revenue_entries` | fechamento ≤ 15 queries e < 300 ms p95 (`QueryBudgetTest`); listagem do histórico com o mesmo número de queries de hoje |
| S9 | entra o provedor de pagamento online (módulo 24) | desenvolvimento | só um adaptador novo chama a mesma Action de registrar pagamento | 0 mudança em `Sales` e `Finance`; adaptador falso nos testes |
| S10 | cliente exclui a conta | produção | nome some também da comanda e do item de histórico, valores ficam | 0 ocorrências do nome do cliente em `tabs` e `revenue_entries` após a exclusão |
| S11 | a dona fecha uma conta com serviço + produto, cortesia num item, desconto de 10% e gorjeta, paga em 2 formas | produção | total, receita, comissão e pagamentos batem em centavos | soma dos itens = total = soma dos pagamentos; receita = itens cobrados sem gorjeta (D1); 0 centavo de diferença em teste de rateio |

## Abordagens candidatas

- **A. Domínio novo `Sales` (comanda própria), razão por comanda.** `Sales` guarda `tabs`, `tab_items`, `tab_payments`.
  Um `Orchestrator/Tab` cruza `Schedule`, `Sales` e `Finance`. O razão continua com **uma linha por comanda fechada**,
  mesmas colunas, com `tab_id` nullable novo (aditivo). Linhas antigas ficam como estão (sem backfill).
- **B. Comanda dentro de `Finance`.** Tabelas de comanda ao lado do razão; sem domínio novo.
- **C. O mínimo que resolve: sem comanda.** Acrescentar colunas (desconto, gorjeta, forma de pagamento) em
  `booking_requests` e `revenue_entries`; produtos como JSON no agendamento.
- **D. Domínio `Sales`, razão por item.** Igual a A, mas a receita vira uma linha por item da comanda.
- **Variante descartada de A:** comanda dentro de `Schedule`. Fica fora da análise numérica: `Schedule` é o agendamento
  (`MarkBookingRequestCompleted` só conclui o de hoje, `:26`); a comanda avulsa não tem agendamento (S3) e `Schedule`
  passaria a conhecer produto e pagamento.

## Análise por abordagem

| Cenário | Abordagem | Pontos de sensibilidade | Trade-off | Risco | Não-risco |
|---|---|---|---|---|---|
| S1 | A | passos novos no "Concluir"; criação implícita da comanda | ganha estrutura sem pedir toque a mais | média: se a criação implícita errar o preço congelado (`CompleteAppointment.php:49`), muda o valor | contrato do `CompleteAppointment` (entrada e `CompletedAppointmentData`) fica igual |
| S1 | C | nenhum | mais simples | baixa | idem |
| S2 | A | granularidade da linha do razão (fato 3); chave do razão | ganha zero migração de dados; perde detalhe por item no histórico antigo | baixa: colunas novas são nullable; consumidores leem as mesmas colunas | `ListHistory`, `ShowMonthToDate`, `BuildBrandReport`, CSV, `ListFinanceRecords` não mudam (fato 4) |
| S2 | D | `count(*)` vira número de itens | ganha receita por item direto no razão | **alta**: ticket médio e contagem da marca mudam (`ListHistory.php:41,48`, `BuildBrandReport.php:39`) | — |
| S3 | A, B, D | `booking_request_id` NULL na receita (já nullable, fato 5) e na comissão (precisa virar nullable) | — | baixa; `ALTER` em `commission_entries` precisa de teste de migration | — |
| S3 | C | não existe linha sem agendamento | — | **não atende** (F80) | — |
| S4 | A | chave do razão migra de `booking_request_id` para `tab_id` | trava passa a olhar por comanda | média: trava antiga só olha por agendamento (`AssertAppointmentNotInClosedPeriod.php:16`); linhas antigas continuam por `booking_request_id` | regra de período (`:24-31`) é reaproveitada |
| S4 | B | igual a A | — | média | — |
| S5 | A | `kind` como string (enum só no PHP); 1 chamada por módulo no Orchestrator | cada módulo novo vira nova Action + 1 passo; perde: Orchestrator cresce | média: `CloseTab` vira god orchestrator se passar de ~6 passos | `ArchitectureTest` já impede o acoplamento direto |
| S5 | B | `Finance` passa a ter comanda, estoque e pacote por vizinhança | menos arquivos agora | **alta**: god domain (`08-pitfalls.md:11`); `Finance` ainda precisaria de `Catalog`/`Settings` via Orchestrator para preço e nome | — |
| S5 | C | tudo preso a `booking_requests` | — | **alta**: refazer em todos os 5 módulos | — |
| S6 | A, B, C, D | `BelongsToTenant` nos modelos novos (`RevenueEntry.php:14` é o padrão) | — | baixa | mesmo padrão dos modelos atuais |
| S7 | A | `lockForUpdate` na comanda no fechamento + únicas `(tenant_id, tab_id)` | — | média sem o lock: dupla gravação | `updateOrCreate` idempotente já existe (`RecordServiceRevenue.php:20`) |
| S8 | A | itens por comanda; 1 linha no razão | custo só na escrita | baixa | leitura do histórico não muda (índice `2026_10_28_100000_add_performance_indexes.php:30-32`) |
| S8 | D | N linhas por comanda no histórico paginado por cursor | — | média: tabela do razão cresce ~3× | — |
| S9 | A | pagamento é só registro em `tab_payments` | online depois chama a mesma Action de registro | baixa | interface + adaptador só nasce no módulo 24 (sem camada morta, `08-pitfalls.md:13`) |
| S10 | A | `tabs.client_name` precisa entrar na anonimização | — | média: esquecer `tabs` vaza nome; hoje só `revenue_entries` é anonimizada (`AnonymizeRevenueClients.php:18`) | — |
| S11 | A, D | rateio do desconto da comanda entre itens, em centavos inteiros | soma exata exige função pura testada | média: arredondamento (R7) | `CommissionCalculator` já trabalha em inteiros (`CommissionCalculator.php:27`) |
| S11 | C | produtos e pagamento dividido em JSON | — | **alta**: dado sem estrutura, sem consulta por item | — |

## Pontos de sensibilidade (resumo)

1. **Chave e granularidade do razão** (S2, S4): uma linha por comanda, com `tab_id` ao lado de `booking_request_id`.
2. **Rateio do preço entre itens**: o preço congelado do agendamento (`CompleteAppointment.php:49`) e o desconto da
   comanda viram valor por item, em centavos inteiros e com a soma exata (mesma regra de pesos de
   `CalculateCommission.php:49-54`); erro aqui muda comissão.
3. **Base da comissão**: só itens de serviço, pelo valor cobrado; produto e gorjeta ficam fora no MVP (fato 8).
4. **Quem fecha** (S7): bloqueio pessimista na comanda mais as únicas do razão.

## Trade-offs (A, a abordagem recomendada)

- Ganha: fronteira limpa, zero migração de dado, contrato do histórico intacto, módulos futuros só somam.
- Perde: um domínio, três tabelas e um Orchestrator a mais; o histórico anterior à migração não tem itens (um backfill só
  entra se o módulo 12, relatórios por item, pedir).
- Perde: dois lugares para o mesmo número (total da comanda e linha do razão); mitigado por gravar o razão **só** no
  fechamento, na mesma transação, e por teste de igualdade.

## Riscos

| # | Risco | Prob. | Impacto | Mitigação |
|---|---|---|---|---|
| R1 | `CompleteAppointment` refeito sobre comanda muda valor ou comissão em algum caso | média | alto | teste de paridade (S1) com fixtures de 1 e vários serviços, preço congelado diferente do catálogo e preço zero |
| R2 | `commission_entries.booking_request_id` virar nullable quebra a única `(tenant, booking)` em algum banco | baixa | médio | migration `->change()` testada; manter a única; adicionar `tab_id` único nullable |
| R3 | `CloseTab` acumular passos de 5 módulos (god orchestrator) | média | médio | cada módulo entra como Action própria em `Orchestrator/Tab/Actions`; revisar ao passar de 6 passos |
| R4 | `tabs.client_name` fora da anonimização LGPD | média | alto | incluir `tabs` na anonimização (Action de `Sales` chamada pelo mesmo fluxo de exclusão); teste S10 |
| R5 | fechar comanda com período de comissão fechado cobrindo hoje deixa comissão órfã (`closing_id` nulo num período já fechado; hoje possível em `CompleteAppointment`, fato 7) | baixa | médio | `[DECIDIR D8]` no ADR; no mínimo, o mesmo assert nos dois fluxos |
| R6 | duplo fechamento concorrente | média | alto | `lockForUpdate` na comanda + únicas `(tenant_id, tab_id)` (S7) |
| R7 | desvio de arredondamento ao ratear desconto de comanda | média | médio | função pura em `Sales/Support` com teste de soma exata (como `CommissionCalculatorTest`) |

## Temas de risco

1. **Compatibilidade do razão** (R1, R2, R7): quem mexe na forma de gravar receita e comissão mexe em dinheiro já
   fechado. Resposta: razão aditivo, paridade e sem backfill.
2. **Orchestrator inchado** (R3): a comanda é o ponto de encontro de 5 módulos. Resposta: um passo = uma Action; gatilho
   de revisão em 6 passos.
3. **Privacidade e período** (R4, R5): dois dados novos (nome na comanda, comissão em período fechado) precisam entrar
   nas travas que já existem.
