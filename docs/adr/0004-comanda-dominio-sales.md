# 0004. Comanda: domínio `Sales`, com o razão financeiro gravado uma linha por comanda fechada

- **Status:** Aceito (dono, 2026-12-07: "Aceito todas"; D1-D9 resolvidas como recomendado, D9 fora do MVP)
- **Data:** 2026-12-07
- **Decisores:** dono do produto, arquiteto (Claude)
- **Análises:** [ATAM](../planos/comanda/05-atam.md), [CBAM](../planos/comanda/06-cbam.md), mapa do código em [00-mapa-codigo.md](../planos/comanda/00-mapa-codigo.md)

## Contexto

Hoje o "Concluir" grava receita e comissão direto do agendamento, uma linha de cada por `booking_request_id`, na mesma
transação (`Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:41-84`; `RecordServiceRevenue.php:21`;
`RecordCommissionEntry.php:33`). Não existe comanda: nem item, produto, desconto, cortesia, gorjeta ou forma de
pagamento. O módulo 7 (`docs/planos/concorrencia/02-modulos.md:19`) cria isso, e cinco módulos dependem dele: caixa (8),
pagamento de comissão (9), estoque (10), pacotes (16), clube (17).

Forças:
- nove consumidores leem `revenue_entries` e `commission_entries` pela forma e pelo valor (ATAM, fato 4); contar linhas
  é contar atendimentos (`ListHistory.php:41,48`, `BuildBrandReport.php:39`);
- o esquema da receita já aceita linha sem agendamento (`2026_10_21_100000_create_finance_tables.php:18,27`); o da
  comissão não (`2026_11_21_100000_create_commission_tables.php:60,71`);
- só se conclui o que é de hoje (`MarkBookingRequestCompleted.php:26-28`);
- fronteiras guardadas por teste (ADR 0001, `ArchitectureTest.php:29`); proibido god class e domínio por tabela
  (`.cursor/rules/08-pitfalls.md:11,14`); operação financeira com transação e `lockForUpdate` (`02-backend.md:39`);
- o linkcut não recebe pagamento online hoje; a cobrança futura entra por interface + adaptador (decisão do dono de
  2026-12-07, `docs/planos/_registros/decisoes.md`);
- o barbeiro individual não pode piorar: "Concluir" segue em um toque.

## Decisão

1. **Domínio novo `Sales`** (`backend/src/Domain/Sales`), dono da comanda (`Tab`), dos itens (`TabItem`) e dos
   pagamentos registrados (`TabPayment`). Não é "uma tabela": ele leva a regra de somar, ratear e fechar a conta, e é o
   ponto de encaixe dos módulos 8, 9, 10, 16, 17. `Sales` só importa a si mesmo, `Tenant` e `Shared`.
2. **`Finance` continua dono do razão** (`revenue_entries`, `commission_entries`, períodos). **Uma linha de receita por
   comanda fechada**, com as mesmas colunas de hoje. Contrato de leitura (`RevenueEntryData`, `Finance/Data/RevenueEntryData.php:12-20`)
   não muda. Só se acrescenta `tab_id` (nullable, único com o tenant) em `revenue_entries` e em `commission_entries`.
3. **Sem migração de dados.** Linhas antigas ficam com `tab_id` NULL e continuam chaveadas por `booking_request_id`.
   As Actions do `Finance` aceitam as duas chaves: `tab_id` para o que nasce de comanda, `booking_request_id` para o
   legado. Em `commission_entries`, `booking_request_id` passa a nullable (a única `(tenant_id, booking_request_id)` fica).
   Backfill de itens do histórico só se o módulo 12 pedir.
4. **Fluxo no `Orchestrator/Tab`** (ADR 0001: quem cruza domínios é o Orchestrator, em uma transação, com `lockForUpdate`
   na comanda):
   - `OpenTabForBooking`: acha ou cria a comanda do agendamento, com um item de serviço por serviço (`Settings\ShowService`,
     como hoje em `CompleteAppointment.php:47-58`). O preço congelado do agendamento (`:49`) é rateado entre os itens por
     peso do catálogo (mesma regra de `CalculateCommission.php:49-54`), de modo que a soma dos itens é exatamente o preço de hoje.
   - `OpenWalkInTab`: comanda sem agendamento (só produtos, ou serviço com profissional).
   - `AddTabItem` (produto via `Catalog`, serviço via `Settings`, gorjeta), `RecordTabPayment`.
   - `CloseTab`: trava a comanda; se já fechada, devolve o resultado (idempotente); calcula totais em `Sales`;
     grava a receita (`Finance\RecordServiceRevenue` com `tab_id`); grava a comissão (`RecordCommissionEntry`) só se houver
     item de serviço e profissional; marca o agendamento como concluído (`Schedule\MarkBookingRequestCompleted`) quando há agendamento.
   - `ReopenTab`: só o dono (`ReopenAppointment.php:36`); recusa com `PERIOD_CLOSED` se o período estiver fechado
     (`AssertAppointmentNotInClosedPeriod`, que passa a receber `tab_id` além da data); apaga receita e comissão da
     comanda; a comanda volta a `open` com itens e pagamentos; reabre o agendamento.
   - `CompleteAppointment` e `ReopenAppointment` ficam com a mesma assinatura e o mesmo `CompletedAppointmentData`;
     por dentro chamam `OpenTabForBooking` + `CloseTab` e `ReopenTab`. Agendamento concluído antes da migração (sem
     comanda) reabre pelo caminho antigo.
5. **Regras de valor (MVP):**
   - receita = soma dos itens cobrados de serviço e produto; **gorjeta fora da receita** (D1);
   - custo = custo dos serviços (`CompleteAppointment.php:50`); produto sem custo até o módulo 10;
   - comissão calculada como hoje (`CalculateCommission`), só sobre os itens de serviço e pelo valor cobrado (D2, D3);
     produto e gorjeta sem comissão até o módulo 9;
   - toda soma em centavos inteiros; desconto da comanda rateado entre itens com soma exata (função pura em
     `Sales/Support`, testada como `CommissionCalculatorTest`).
6. **Pagamento é só registro.** `TabPayment` guarda método (`cash`, `pix`, `card`), bandeira e tipo (crédito/débito) e
   valor. Pagamento dividido = várias linhas. A cobrança online futura entra por interface + adaptador no módulo 24 e,
   ao confirmar, chama a mesma Action `RecordTabPayment`. **Não se cria a interface agora** (`08-pitfalls.md:13`).
7. **Ganchos para os módulos seguintes, todos aditivos** (colunas nullable, valores novos de string, uma Action do
   domínio novo e uma chamada no `Orchestrator/Tab`):

   | Módulo | Como pluga | Mexe em `Sales` / `Finance`? |
   |---|---|---|
   | 8 Caixa | domínio `Cashier` com sessões; `tab_payments.cash_session_id` nullable; `CloseTab` anexa à sessão aberta; leitura de pagamentos por contrato (Action de `Sales` que devolve Data) | 1 coluna nullable |
   | 9 Pagamento de comissão | `commission_entries.paid_at` nullable; gorjeta lida de `TabItem` por contrato; regra de comissão de produto no `Finance` | 1 coluna nullable em `Finance` |
   | 10 Estoque | domínio `Inventory`; passo `RecordStockExit` no `CloseTab` e reverso no `ReopenTab`; reserva ao adicionar item | 0 colunas (usa `ref_id` e `quantity`) |
   | 16 Pacotes | item com `kind` novo e `source` (crédito de pacote), valor cobrado 0 e preço de catálogo guardado (peso da comissão) | `kind` é string, 0 migration de tipo |
   | 17 Clube | cobrança do mês = item `kind` assinatura pago em `manual`; benefícios entram como desconto | idem |
   | 24 Cobrança online | interface `PaymentGateway` + adaptador; confirmação chama `RecordTabPayment` | 0 |

8. **Isolamento e LGPD.** Modelos de `Sales` com `BelongsToTenant`. `tabs.client_name` entra na anonimização de exclusão
   de conta (hoje só `revenue_entries`, `AnonymizeRevenueClients.php:18`): uma Action de `Sales` chamada pelo mesmo
   fluxo de exclusão.
9. **Migration mínima (aditiva):** `tabs`, `tab_items`, `tab_payments`; `revenue_entries.tab_id`; `commission_entries.tab_id`
   e `booking_request_id` nullable. Nenhuma coluna removida, nenhuma linha reescrita.

### Esboço do modelo (nomes finais ficam para a spec)

- `tabs`: `tenant_id`, `booking_request_id` nullable (único com o tenant), `staff_id` nullable, `client_name` nullable,
  `status` (`open`|`closed`), `date`, `closed_at`, `closed_by`, totais gravados no fechamento (`subtotal`, `discount`,
  `tip`, `total`, em centavos).
- `tab_items`: `tab_id`, `kind` (`service`|`product`|`tip`; string), `ref_id` nullable (id de serviço ou produto, sem FK
  entre domínios), `name` (foto), `quantity`, `list_price_in_cents`, `charged_in_cents`, `is_courtesy`, `discount_in_cents`,
  `cost_in_cents`.
- `tab_payments`: `tab_id`, `method`, `card_brand` nullable, `card_kind` nullable, `amount_in_cents`.

### Impacto nos consumidores do razão

| Consumidor | Muda? |
|---|---|
| `ShowMonthToDate.php:28`, `ListHistory.php:26`, `WriteHistoryCsv.php:36`, `ListFinanceRecords.php:22` | não (mesmas colunas e uma linha por comanda) |
| `BuildBrandReport.php:36,44,54` | não |
| `ListOpenCommissionEntries.php:26`, `ListCommissionReport.php:20`, `CloseCommissionPeriod.php:30-33`, `ReopenCommissionPeriod.php:23`, `CommissionController.php:88` | não (leem `staff_id`, `date`, `amount_in_cents`, `closing_id`) |
| `AnonymizeRevenueClients.php:18` | acrescentar a anonimização de `tabs` (Action nova de `Sales`, chamada no mesmo fluxo) |
| `RecordServiceRevenue`, `RemoveServiceRevenue`, `RecordCommissionEntry`, `RemoveCommissionEntry`, `AssertAppointmentNotInClosedPeriod` | sim: aceitam `tab_id` além de `booking_request_id` (Data com campo novo nullable) |
| `CompleteAppointment`, `ReopenAppointment` | sim por dentro; assinatura e retorno iguais |

(Os consumidores marcados "não" não foram lidos linha a linha em `ReopenCommissionPeriod` e `CommissionController`; a spec
confere antes de afirmar.)

## Decisões que são do dono (`[DECIDIR]`)

- **[DECIDIR D1] A gorjeta entra na receita da barbearia?**
  A: não; é repasse ao profissional, fica na comanda e vai ao módulo 9 (a linha de receita fica só com serviço e produto).
  B: sim, com comissão de 100% (como o concorrente, F36).
  Recomendação: **A**. Fato: `ShowMonthToDate.php:28-31` e `ListHistory.php:41` somam `price_in_cents` como faturamento;
  entrar gorjeta inflaria faturamento e ticket médio, e exigiria comissão de 100% já no módulo 7.
- **[DECIDIR D2] Item em cortesia gera comissão?**
  A: não; cortesia vale 0 cobrado e a comissão é calculada sobre o cobrado.
  B: sim, sobre o preço de catálogo, por parâmetro da barbearia (concorrente: parâmetro 57).
  Recomendação: **A** para o MVP. Sem fato de código que decida; é política da barbearia. A B cabe depois, porque a
  comanda já guarda o preço de catálogo do item (`list_price_in_cents`) e o peso por catálogo já existe (`CalculateCommission.php:49`).
- **[DECIDIR D3] Desconto reduz a base da comissão?**
  A: sim; comissão sobre o valor cobrado.
  B: não; comissão sobre o preço cheio e a barbearia arca (opção do concorrente, F95).
  Recomendação: **A**. Fato: hoje a base já é o preço congelado do agendamento, que pode diferir do catálogo
  (`CompleteAppointment.php:49`); a B é um parâmetro novo.
- **[DECIDIR D4] Quem pode dar desconto, cortesia e alterar o valor de um item?**
  A: só o dono da conta (inclui o barbeiro individual).
  B: o barbeiro também, nas próprias comandas.
  Recomendação: **A**. Fato: a regra de hoje é só o dono reabre (`ReopenAppointment.php:36`) e o barbeiro da equipe
  não altera telas da dona (`docs/planos/_registros/decisoes.md`, 0008); a B pode vir como permissão depois sem refazer.
- **[DECIDIR D5] Fechar a comanda exige pagamento registrado?**
  A: não no MVP; o pagamento pode ficar em branco e o "Concluir" de um toque segue.
  B: sim, soma dos pagamentos = total.
  Recomendação: **A**. Fato: o "Concluir" de hoje não pede pagamento (`CompleteAppointment.php:39-85`); exigir
  pioraria o barbeiro individual. A B entra com o caixa (módulo 8), que é quem confere o dinheiro.
- **[DECIDIR D6] Bandeira de cartão: lista fixa ou cadastro da barbearia?**
  A: lista fixa no sistema (Visa, Mastercard, Elo, Amex, Hipercard, outra).
  B: a barbearia cadastra as bandeiras (preparando taxa e dias de recebimento, F98).
  Recomendação: **A** no MVP; taxa e prazo pertencem ao módulo 11 (financeiro). A coluna é texto, então ir da A para a B
  não exige migration de tipo.
- **[DECIDIR D7] Venda avulsa: o cliente é obrigatório?**
  A: opcional, com nome livre ("Avulso" quando vazio).
  B: obrigatório e cadastrado.
  Recomendação: **A**. Fato: a coluna `client_name` da receita é texto livre de até 80 caracteres
  (`2026_10_21_100000_create_finance_tables.php:21`) e o balcão de produto não pede cadastro; a B bloquearia a venda rápida.
  Efeito LGPD: o nome livre entra na anonimização de exclusão só quando há conta vinculada.
- **[DECIDIR D8] Período de comissão fechado que inclui hoje: bloquear o fechamento da comanda?**
  A: sim, `PERIOD_CLOSED` também ao fechar (fecha a brecha do fato 7 do ATAM, `CompleteAppointment` não confere hoje).
  B: não; a comissão nasce aberta e cai no próximo fechamento que cubra a data.
  Recomendação: **A**. Fato: `AssertAppointmentNotInClosedPeriod.php:24-31` já trata o período fechado como trancado
  para quem desfaz; sem a A, uma comissão fica com `closing_id` nulo dentro de um período já fechado.
  Muda comportamento existente: avisar a dona na tela.
- **[DECIDIR D9] Comanda de consumo do profissional (F81): gera receita ou desconta da comissão?**
  A: paga no caixa vira receita normal.
  B: descontada da comissão (ajuste negativo no módulo 9), sem receita.
  Sem recomendação agora: depende do módulo 9 (vale, desconto em folha) e do caixa (parâmetro do concorrente).
  O MVP guarda só um campo de tipo de cliente aberto a esse caso; o fluxo fica **fora do MVP**.

## Alternativas descartadas

| Alternativa | Por que não (ATAM/CBAM) |
|---|---|
| B. Comanda dentro de `Finance` | ROI imediato maior (10,09 contra 8,88), mas `Finance` viraria vizinho de caixa, estoque, pacote e clube (god domain, `08-pitfalls.md:11`) e o retrabalho esperado (+4 dias, hipótese) leva o ROI a 6,73 (CBAM). Utilidade de S5 50. |
| C. Mínimo: colunas em `booking_requests` e `revenue_entries` | Não há venda sem agendamento (S3 = 10); produtos e pagamento dividido em JSON sem estrutura (S11); refazer em cada um dos 5 módulos (+8 dias, hipótese). |
| D. `Sales` com receita por item | `count(*)` e ticket médio passam a contar itens (`ListHistory.php:41,48`, `BuildBrandReport.php:39`): S2 = 55; 14 dias; razão ~3× maior. |
| Comanda dentro de `Schedule` | A comanda avulsa não tem agendamento; `Schedule` passaria a conhecer produto e pagamento; `MarkBookingRequestCompleted` só trata o de hoje (`:26`). |
| Réplica por evento para o `Finance` | Dinheiro pede consistência imediata e transação única (ADR 0001, item 4: evento só com justificativa); o `Orchestrator` já dá ACID. |
| Backfill do histórico em comandas antigas | 1,5 a 2 dias e risco sobre dinheiro fechado, sem leitor que precise hoje; reavaliar no módulo 12. |
| Criar já a interface `PaymentGateway` | Sem adaptador não há uso; camada morta (`08-pitfalls.md:13`). Nasce no módulo 24. |

## Consequências

- **Técnicas:**
  - um domínio e um conjunto de Actions no `Orchestrator/Tab`; `docs/arquitetura.md` ganha a linha de `Sales`
    (tabela de domínios, `docs/arquitetura.md:64`);
  - `Finance` ganha o campo `tab_id` e deixa de exigir `booking_request_id` na comissão;
  - o histórico antigo não tem itens (aparece só como linha de atendimento);
  - o `CloseTab` concentra os passos de 5 módulos: cada passo é uma Action própria e revisamos o desenho se passar de 6.
- **Econômicas:** 10 dias de desenvolvimento (F1 3, F2 3,5, F3 3,5), infra R$ 0, ~+3 linhas por atendimento
  (hipótese). Evita o retrabalho esperado de 4 a 8 dias dos módulos seguintes (hipótese).
- **Riscos aceitos:**
  - R1 (valor muda no "Concluir"): aceito com teste de paridade como porta da F1;
  - o mesmo número em dois lugares (total da comanda e linha do razão), mitigado por gravar o razão só no fechamento,
    na mesma transação;
  - D8 muda um comportamento existente (a dona pode ver erro ao concluir dentro de período fechado).

## Como validar

- **Arquitetura:** `backend/tests/Feature/ArchitectureTest.php` continua verde (`Sales` importa só `Sales`, `Tenant` e
  `Shared`; só `Orchestrator` cruza). Nada de `use Domain\Finance` dentro de `Sales`.
- **Paridade (F1, porta de entrada):** teste novo que roda o "Concluir" antigo e o novo sobre ≥ 20 fixtures (1 e vários
  serviços, preço congelado diferente do catálogo, preço zero, com e sem ajuste de comissão) e exige receita e comissão
  idênticas. Os testes existentes passam sem mudar asserts: `Finance/Tests/Feature/*`, `CompleteAppointmentTest`,
  `CommissionOnCompleteTest`, `CatalogTest`, `ClientAccountTest`.
- **Isolamento por tenant:** teste de comanda, item e pagamento entre dois tenants.
- **Concorrência:** 10 fechamentos simultâneos da mesma comanda geram 1 linha de receita e 1 de comissão.
- **Período fechado:** reabrir e (por D8) fechar com período fechado devolvem `PERIOD_CLOSED` sem alterar linhas.
- **LGPD:** exclusão de conta deixa 0 ocorrências do nome em `tabs` e `revenue_entries`.
- **Desempenho:** `QueryBudgetTest` com fechamento de comanda de 20 itens ≤ 15 queries; histórico com o mesmo orçamento de hoje.
- **Migration:** teste de que linhas existentes sobrevivem (`tab_id` NULL) e de que a única `(tenant_id, booking_request_id)` segue valendo.
- **Em produção (depois da F1):** soma e contagem do histórico de um tenant real antes e depois, diferença 0.
- Enquanto a paridade e o isolamento não passarem, o ADR fica `Proposto`; vira `Aceito` ao concluir a F1.
