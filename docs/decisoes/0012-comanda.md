# 0012. Comanda: venda, produtos e conta completa em um domínio `Sales`

- **Status:** Em execução
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-07
- **Origem:** chat do arquiteto (resumo da conversa com o dono); resposta do dono: "Aceito todas" (ADR 0004 e D1 a D9)
- **Base:** `docs/adr/0004-comanda-dominio-sales.md` (Aceito). Análises: `docs/planos/comanda/05-atam.md`, `06-cbam.md`. Relacionadas: `docs/adr/0001-monolito-modular-e-fronteiras.md` (fronteiras). D10 a D12 confirmados pelo dono em 2026-12-07 com os padrões da spec: o barbeiro não abre venda avulsa (só as comandas dos próprios atendimentos); pagamento acima do total é aceito; comanda fechada não recebe pagamento (a dona reabre).

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
Hoje o "Concluir" do atendimento grava receita e comissão direto do agendamento, uma linha de cada (`Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:39-85`). Não existe comanda: nem produto, desconto, cortesia, gorjeta, forma de pagamento nem venda sem agendamento. O módulo 7 do plano de concorrência cria isso e cinco módulos dependem dele (caixa, pagamento de comissão, estoque, pacotes, clube).
O dono aceitou o ADR 0004 e as decisões D1 a D9 como recomendado (registro em `docs/planos/_registros/decisoes.md`, entrada de 2026-12-07). O barbeiro individual não pode piorar: "Concluir" segue em um toque, e histórico, faturamento, ticket médio e comissão já gravados não mudam.
Spec aprovada: `docs/planos/comanda/02-spec.md`. Tarefas: `docs/planos/comanda/03-tarefas.md` (T1 a T15). MVP = fases F1 + F2 (P1 a P10); F3 (P11 a P15) vem depois.

## 2. Decisões do dono
- Domínio novo `Sales` (`backend/src/Domain/Sales`) dono da comanda, dos itens e dos pagamentos; o `Finance` continua dono do razão; quem cruza domínios é o `Orchestrator/Tab`.
- Uma linha de receita por comanda fechada, com as mesmas colunas de hoje; só se acrescenta `tab_id` (nullable) em `revenue_entries` e `commission_entries`; `commission_entries.booking_request_id` passa a nullable. Sem migração de dados: linhas antigas ficam com `tab_id` NULL.
- `CompleteAppointment` e `ReopenAppointment` mantêm assinatura e retorno e passam pela comanda por dentro; o teste de paridade com ≥ 20 fixtures é a porta da F1.
- D1: gorjeta fora da receita. D2: cortesia sem comissão. D3: desconto reduz a base da comissão. D4: só a dona dá desconto, cortesia e altera valor. D5: fechar a comanda não exige pagamento no MVP. D6: bandeiras em lista fixa (visa, mastercard, elo, amex, hipercard, other). D7: cliente opcional na venda avulsa ("Avulso"). D8: bloquear fechar comanda em período de comissão fechado (entra na F3). D9: consumo do profissional fora do MVP, decidido no módulo 9.
- Pagamento é só registro (`cash`, `pix`, `card` com bandeira e tipo); pagamento dividido = várias linhas; sem `PaymentGateway` agora.
- Exclusão de conta do cliente anonimiza também `tabs.client_name`.
- Verificável: `ArchitectureTest` verde com `Sales` importando só `Sales`, `Tenant`, `Shared`; fechar a mesma comanda 10 vezes gera 1 linha de receita e 1 de comissão; fechar comanda de 20 itens ≤ 15 consultas; reabrir em período fechado devolve `PERIOD_CLOSED` sem alterar linhas.

## 3. Referências
- **`barber-saas`:** não se aplica.
- **Planos:** `docs/planos/comanda/` (`02-spec.md` com os ACs, `03-tarefas.md`, `01-concorrencia.md`, `00-mapa-codigo.md`). Catálogo: `docs/planos/concorrencia/00-catalogo.md` (F36, F37, F41, F64, F80, F81, F84 a F89, F95, F98). Módulo 7 em `docs/planos/concorrencia/02-modulos.md:19`.
- **Figma, telas e prints:** nenhum. Telas novas (painel): `/painel/comandas` (abas Abertas e Fechadas hoje, "Nova venda") e `/painel/comandas/:id` (itens, produto, pagamentos, total e restante, fechar, reabrir), compostas só de componentes do design system existentes; botão opcional "Comanda" no atendimento de hoje da agenda.

## 4. Como aplicar
Passos em ordem; detalhes, arquivos, "não tocar" e comandos em `docs/planos/comanda/03-tarefas.md`. Cada passo pára ao terminar e só segue após revisão.

**Fase F1 — Fundação e paridade (sem tela nova)**
- [ ] **P1 — Migrations e models (T1).** Tabelas `tabs`, `tab_items`, `tab_payments`; `tab_id` em `revenue_entries` e `commission_entries`; `commission_entries.booking_request_id` nullable.
  - **Aceite:** AC11 e AC13 (modelos) com `MigrationTest` e `TabModelTenantTest`; `php artisan test` e `vendor/bin/pint --test` verdes.
- [ ] **P2 — `Finance` aceita `tab_id` (T2).** As Actions de receita e comissão e a trava de período aceitam `tab_id` além de `booking_request_id`.
  - **Aceite:** AC43 a AC46 e AC15 com `TabLedgerTest`; testes existentes de `Finance` sem alterar asserts.
- [ ] **P3 — Domínio `Sales` (T3).** `AllocateCents`, `TabTotals`, Actions de comanda, item, pagamento, selar e desselar.
  - **Aceite:** AC17, AC47, AC13 e AC15 com `AllocateCentsTest`, `TabLifecycleTest`, `TabIsolationTest`.
- [x] **P4 — `Orchestrator/Tab` e paridade (T4 e T4b).** `OpenTabForBooking`, `CloseTab`, `ReopenTab`; `CompleteAppointment` e `ReopenAppointment` passam por ela.
  - **Aceite:** AC1 a AC5, AC7 a AC10, AC12 com `CompleteParityTest` (≥ 20 fixtures), `CompleteThroughTabTest`, `ReopenThroughTabTest`, `LedgerConsumersParityTest`; testes existentes sem alterar asserts.
- [x] **P5 — LGPD, concorrência, desempenho e docs (T5).** Anonimização de `tabs` no fluxo de exclusão de conta; teste de 10 fechamentos; `QueryBudgetTest`; linha de `Sales` em `docs/arquitetura.md`.
  - **Aceite:** AC6, AC14, AC16; conferência em produção do dono (soma e contagem do histórico de um tenant antes e depois, diferença 0) antes de abrir o P6.

**Fase F2 — Venda avulsa e produtos (fecha o MVP)**
- [x] **P6 — Venda avulsa e itens (T6).** `OpenWalkInTab`, `AddTabItem`, `RemoveTabItem`, `Catalog\ShowActiveProduct`; `CloseTab` para comanda sem agendamento.
  - **Aceite:** AC18 a AC23 e AC27 com `WalkInTabTest` e `CompleteThroughTabTest`.
- [ ] **P7 — Pagamentos, API e permissões (T7 e T7b).** `RecordTabPayment`, `RemoveTabPayment`, `ListTabs`, `ShowTab`, rotas `sales/tabs/*`, regra de quem pode.
  - **Aceite:** AC24 a AC26, AC28 a AC30 e AC13 (por API) com `TabPaymentTest`, `TabPermissionTest`, `TabApiIsolationTest` e o caso novo do `QueryBudgetTest`.
- [x] **P8 — Front base e lista (T8).** Model, API, store, rota e `TabListView` com estados.
  - **Aceite:** AC31 e AC34 (parte) com `TabListView.test.ts`; `npm run typecheck`, `npx vitest run`, `npm run build` verdes; conferência no navegador em 375 px e desktop.
- [x] **P9 — Tela da comanda (T9).** `TabView` com produto, pagamentos, total, restante, fechar e reabrir.
  - **Aceite:** AC32 e AC34 (parte) com `TabView.test.ts`; conferência no navegador do fluxo completo.
- [x] **P10 — Entrada pela agenda e fechamento da F2 (T10).** Botão "Comanda" no atendimento de hoje; suítes completas; smoke.
  - **Aceite:** AC33 e AC34; `06-gates-tarefa-10.md` com G1 a G10; o barbeiro individual conclui em um toque e vê o mesmo valor.

**Fase F3 — Conta completa (depois do MVP)**
- [x] **P11 — `Sales`: cortesia, desconto, valor, gorjeta (T11).** Feito em 31/12 (`2b6d168`), sem rota; rateio do desconto em uma consulta constante; isolamento por tenant provado na escrita do rateio.
  - **Aceite:** AC35 a AC39 (parte `Sales`) com `TabItemPricingTest`.
- [x] **P12 — `Orchestrator/Tab`: conta completa (T12).** Ações e rotas de item e desconto, só a dona; regras de receita e comissão. Feito em 01/01 (`8007757`); provado em `TabCommissionRulesTest`, `FullTabTest`, `TabPermissionTest` e `TabApiIsolationTest`.
  - **Aceite:** AC35, AC37, AC39, AC40 com `TabPermissionTest`, `TabCommissionRulesTest`, `FullTabTest`; paridade da F1 segue verde.
- [ ] **P13 — Período fechado ao fechar a comanda, D8 (T13).**
  - **Aceite:** AC41 com `ClosedPeriodOnCloseTest`.
- [ ] **P14 — Front: controles da conta completa (T14).**
  - **Aceite:** AC42 e AC34 com `TabView.test.ts`; conferência no navegador.
- [ ] **P15 — Fechamento da F3 (T15).**
  - **Aceite:** `06-gates-tarefa-15.md` com G1 a G10; AC40 no navegador; paridade, `ArchitectureTest` e `QueryBudgetTest` verdes.

## 5. Fora do escopo
- Consumo do profissional (F81, D9); caixa e sessão de caixa (módulo 8); comissão paga, comissão de produto e de gorjeta (módulo 9); estoque e "Para uso" (módulo 10); pacotes (16) e clube (17); cobrança online e `PaymentGateway` (módulo 24, sem interface agora).
- Backfill de itens do histórico antigo; Nº card; encaixe criado pela comanda (F64); desconto por tipo de pagamento (F95); taxa e prazo da bandeira (módulo 11); parâmetro de comissão de cortesia e de desconto (a comanda já guarda o preço de catálogo para isso).
- Mudar `RevenueEntryData`, histórico, relatório da marca ou comissão (contrato de leitura não muda).
- Editar `.env*`, tokens ou configuração.

## 6. Perguntas abertas
Padrão provisório para o executor não parar; o dono confirma ou troca (spec, seção 7).
- **D10 — Barbeiro da equipe abre venda avulsa e vende produto?** Padrão provisório A: não; só a dona e o barbeiro individual; o barbeiro da equipe age só nas comandas dos próprios agendamentos. Afeta P7 (regra de quem pode).
- **D11 — Pagamento maior que o total.** Padrão provisório A: aceita (conferir é do caixa). Afeta P7 e P9.
- **D12 — Pagamento em comanda já fechada.** Padrão provisório A: não; a dona reabre. Afeta P7 e P9.
- O executor não decide por ele: se a resposta do dono for B em alguma delas, o passo correspondente é reaberto pelo arquiteto antes de seguir.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2027-01-01 (rotina 13:46) — T12 (conta completa pelo orquestrador)
- **Feito:** a conta completa da F3 ganhou rota (`8007757`). `PATCH sales/tabs/{id}/items/{itemId}` (cortesia, desconto de item, valor editável) e `PUT sales/tabs/{id}/discount` (desconto da comanda em valor ou porcentagem), **as duas só da dona** — barbeiro da equipe leva 403 `OWNER_REQUIRED`, e cada uma **toma a trava da comanda antes de escrever**. Gorjeta como `kind` novo em `AddTabItem`: sem item de catálogo, valor informado ≥ 1, nome em `lang/pt_BR/sales.php:9`, fora da receita e sem comissão. `RecordTabLedger` calcula a base da comissão como `charged_in_cents − tab_discount_share_in_cents` dos serviços e aplica a **ACN14** (serviço em cortesia fora das `service_lines` quando há outro serviço cobrado, para a linha de graça não puxar o percentual ponderado da cobrada; se todos forem cortesia, as linhas vão como estão e a base é 0). `PATCH items` recusa com 404 um item que pertence a **outra comanda do mesmo tenant** — o `TenantScope` separa barbearias, não duas comandas de uma.
- **Evidência:** suíte **1279 testes, 7005 asserções, 0 falhas** (base da tarefa 1263/6824), reconferida em contexto novo pelo `linkcut-verificador`; `pint`, `ArchitectureTest`, `QueryBudgetTest` e `composer audit --no-dev` verdes. **G7 medido em contexto novo, antes × depois:** fechar comanda de 20 itens segue em **14 consultas sem desconto e 15 com desconto da comanda** — o teto de 15 do ADR 0004 **continua de pé, com folga 0** — e as rotas novas são constantes no número de itens (11/11/11 e 10/10/10 com 2, 20 e 50). Gates em `planos/comanda/06-gates-tarefa-12.md`, performance em `08-performance-tarefa-12.md`, revisão em `07-revisao-tarefa-12.md`. Implementador em **opus**, por ser caminho de dinheiro e comissão.
- **O achado que valeu a tarefa (revisão, ciclo 0 CORRIGIR):** a primeira versão tirava a linha de cortesia da base e das `service_lines`, mas mandava à comissão o **custo de todos** os serviços (`SealTab.php:63` soma todo item `Service` sem olhar `is_courtesy`). Com o ajuste "Custo do serviço" ativo (`Finance/Actions/EnsureServiceCostAdjustment.php:19-30`, que nasce inativo e a dona liga), `CommissionCalculator.php:84-86` deduz esse custo **antes** da base — então o custo do serviço **dado de graça** baixava a base do serviço **cobrado**, e o item em cortesia voltava a entrar na base, contra o literal do AC35/D2. **Nenhum teste do repositório cruzava cortesia com esse ajuste.** Corrigido em `RecordTabLedger.php:91`: o custo mandado à comissão sai das **mesmas** linhas que formam a base; o custo da **receita** fica com todos os serviços de propósito, porque o produto foi consumido e o custo da venda é da receita, não da comissão.
- **Mais quatro propriedades que não eram guardadas por teste nenhum** (todas fechadas no ciclo 1, com mutação que prova a queda): os dois códigos de erro da gorjeta chegavam ao cliente como `errors.kind = ["closure_validation_rule"]`, porque a regra era Closure e o handler descarta a mensagem de classes `Illuminate\` — virou classe `Rule` (`Support/TipLineShape.php`), afirmada por rota, e agora a T14 tem o que traduzir; **trocar `lock: true` por `false` nas duas escritas novas deixava a suíte inteira verde** (o provedor de `CloseTabConcurrencyTest` não as listava); as rotas novas não tinham prova de 409 `TAB_CLOSED` nem de 422 `INVALID_DISCOUNT` pela rota; e o caso `'tip is not offered yet'` de `WalkInTabTest` tinha virado mentira, porque a gorjeta passou a ser oferecida.
- **Revisão:** ciclo 0 **CORRIGIR** (0 bloqueante, 1 importante, 6 menores) → ciclo 1 **APROVADA COM MENORES**, **8 de 8 ACs provados**, 0 bloqueante e 0 importante. Menores abertos: **M8** (o texto do ajuste "Custo do serviço" aparece no `adjustments_json` ao lado de base 0 numa comanda só de cortesia — dinheiro gravado certo, descasamento só do texto, pré-existente do calculador e alcançável por qualquer dedução maior que o preço); **M7** (as rotas novas leem a comanda duas vezes, 11 instruções para mudar um campo: custo, não defeito, anotado para a T15); `amount_in_cents` segue aceito e ignorado em item de catálogo (pôr `prohibited` exigiria alterar um teste pré-existente, que é decisão do dono).
- **Perguntas para o dono:** a **gorjeta não ficou owner-only** — o AC37 enumera valor, cortesia e desconto, e a T14 prevê "Adicionar gorjeta" na tela do barbeiro, mas **nenhum teste fixa essa decisão**. E o teto de 15 **continua travando a T13**.
- **Não verificado:** nada rodou em **MySQL** (o `phpunit.xml` força SQLite, que descarta `FOR UPDATE`): os casos novos provam **qual trava é pedida**, não que uma conexão espera a outra — entra no roteiro `08-roteiro-mysql-travas.md`. Nada foi visto em **navegador** (não há na nuvem) e a T12 não tem tela: a parte de tela da F3 é a T14, então **não há smoke próprio**.
- **Status:** T12 ✅. A 0012 está **15/18**, faltando T13 (travada pelo teto), T14 e T15.

### 2027-01-01 (rotina 08:46) — T11c (folga no teto de consultas, destrava a T12)
- **Feito:** o fechamento da comanda lia `booking_requests` **duas vezes pelo mesmo id**; agora lê **uma vez, com trava** (`58ea4aa`). A leitura simples de `MarkBookingRequestCompleted`, que só servia para comparar a data, saiu, e a data passou a ser conferida na linha já travada por `ChangeBookingStatus`, **dentro da transação e antes do `update`**, por um 4º parâmetro opcional. `CloseTab.php` não foi tocado. Tarefa **de custo, sem funcionalidade**: ACN16 a ACN19, todos de comportamento inalterado.
- **Por que:** o teto de 15 consultas do ADR 0004 bloqueava a T12 (gate "fechamento de 20 itens ≤ 15") desde que a T11 mediu 16 com desconto da comanda. Das três saídas da pergunta ao dono, a rotina tomou a **(b), enxugar para caber no teto** — ela respeita o ADR, enquanto subir o teto (a) é parada obrigatória. **O ADR 0004 não foi alterado.**
- **Evidência:** suíte **1263 testes, 6824 asserções, 0 falhas** (base do disparo 1262/6815); `pint`, `ArchitectureTest` e `composer audit --no-dev` verdes; **0 deleções em `backend/tests/`**, nenhum teste existente alterado. **G7 medido por dois agentes em separado**, seis cenários: sem desconto e reatribuído **15 → 14**; os quatro com desconto **16 → 15**. Lista das 14 instruções SQL na ordem e confirmação de que a leitura que ficou é a travada em `planos/comanda/06-gates-tarefa-11c.md`; revisão em `07-revisao-tarefa-11c.md` (**APROVADA COM MENORES**, 0 bloqueante, 0 importante, 5 menores).
- **O ponto que a revisão atacou certo:** a ordem das conferências inverteu (antes data, depois status; agora o contrário). Conferido que os dois ramos lançam a mesma exceção, com o mesmo código HTTP e sem payload que os distinga, que o log só sai no sucesso e que `date` não tem cast — então a comparação é a mesma string. Os 4 outros chamadores (aceitar, recusar, cancelar, reabrir) não passam o parâmetro e **não há um quinto**.
- **3 menores fechados antes do commit.** O que valeu: o teste de contagem **não guardava que a conferência está dentro da transação** — tirar o `DB::transaction` não era pego por teste nenhum. Agora o teste registra o `transactionLevel` de cada instrução e acusa `[1,1]` contra `[2,2]` com a mutação.
- **Pendente:** T12 (agora **aberta**), T13, T14 e T15. A **T13 segue bloqueada**: a conferência de período soma 2 ou 3 consultas, o que daria 16/17 sem desconto e 17/18 com.
- **Perguntas:** a pergunta do teto **continua aberta, porém mais estreita** — vale para a **T13**, não mais para a T12. O `[DECIDIR D13]`, escrito na T11c, lista as três saídas: o dono sobe o teto; uma tarefa no `Finance` que resolve o percentual em uma consulta; ou a T13 conferir o período só pela data. Com folga 0 no caminho com desconto, **a T12 não pode acrescentar consulta ao `handle`**.
- **Riscos ou desvios:** nada rodou em **MySQL** (o `phpunit.xml` força SQLite) — a leitura removida era a primeira leitura **sem trava** do `handle`, então em REPEATABLE READ o snapshot passa a nascer depois e as leituras seguintes enxergam dado igual ou mais novo, nunca mais velho; fica para `08-roteiro-mysql-travas.md`. Com o fuso fora do contexto, um id inexistente paga 1 consulta de fuso antes do 404 (mesma resposta). O menor 4 (caso "outro dia **e** não confirmado") entrou por completude e **não cai sozinho**: o `||` curto-circuita no status, e o caso já era coberto. Ponteiros vencidos corrigidos em 4 lugares (B-0044 e três linhas do `03-tarefas.md` apontavam `MarkBookingRequestCompleted.php:26`).

### 2026-12-31 (rotina 18:46) — T11 (abre a Fase 3)
- **Feito:** cortesia por item, desconto por item, valor de item editável, desconto da comanda (em valor ou porcentagem, com rateio exato em centavos) e gorjeta fora da receita, tudo no domínio `Sales` e **ainda sem rota** (`2b6d168`). AC35 a AC39 na parte que cabe ao `Sales`; a permissão, as rotas e a base da comissão são a T12.
- **Evidência:** suíte **1254 testes, 6772 asserções, 0 falhas** (base do disparo 1236/6679); `pint`, `ArchitectureTest`, `QueryBudgetTest` e `composer audit --no-dev` verdes; **+18 testes e nenhum existente alterado** (`git diff --stat -- '*Test.php'` vazio, fixtures do `CompleteParityTest` intocadas). Gates em `planos/comanda/06-gates-tarefa-11.md`; revisão em `07-revisao-tarefa-11.md` (ciclo 0 CORRIGIR → adendo CONFIRMADA COM MENORES, 0 bloqueante e 0 importante).
- **Dois gates reprovaram antes de fechar, e os dois achados eram reais.** O **G7**: o rateio era gravado com um `UPDATE` por valor de cota, então com preços distintos saía **1 por item** e o fechamento de 20 itens ia a **35 consultas**; virou uma instrução em lote só, **16 no pior caso e constante**, com teste que compara a contagem de 5 e de 20 itens entre si. O **G6**: a bateria rodava com um tenant só, e o `upsert` do rateio é a **única escrita do módulo fora do `TenantScope`** (INSERT não tem `WHERE`), com alvo escolhido só pelo `id` — a mutação provou que apontá-lo para o id vizinho **grava mesmo na linha do outro tenant**, sem nada acusar. Fechado com dois testes de isolamento, um deles com sentinela próprio na linha de B.
- **Pendente:** T12 a T15 da F3. A **T12 está bloqueada** (ver Perguntas).
- **Perguntas:** o **teto de 15 consultas do ADR 0004**, que já estava no painel, agora tem um segundo caminho que passa dele: fechar **com desconto da comanda** custa **16**. Inalcançável hoje (não existe rota de desconto, conferido no código), mas o gate da T12 exige ≤ 15, então **bloqueia a T12**. Ou o teto sobe (decisão do dono, é do ADR) ou entra uma tarefa de enxugar uma consulta **fora do escopo da T11** (as duas leituras de `booking_requests` ficam em `Orchestrator/Tab/CloseTab.php`).
- **Riscos ou desvios:** nada rodou em **MySQL** (o `phpunit.xml` força SQLite) — e isso pesa mais que de hábito aqui, porque o `upsert` muda de gramática entre os dois bancos: em MySQL o `uniqueBy` é ignorado e vale qualquer índice único, enquanto o SQLite escreve `on conflict ("id")`; os dois só concordam porque `tab_items` não tem índice único além da PK, fato agora registrado em comentário no próprio `SealTab`. Decisões da rotina (revisáveis): uma mudança por chamada em `ChangeTabItem` (cortesia, desconto e valor se sobrescreveriam); porcentagem fora de 1 a 100 e valor negativo recusados com 422 `INVALID_DISCOUNT`; desconto ou valor editado desmarcam a cortesia. Menor pré-existente fora de escopo: `DeleteTabItem.php:20-26` não filtra o item pelo `tab_id` da comanda e não tem teste do cruzamento dentro do mesmo tenant.

### 2026-12-30 (rotina 18:45) — T10 (fecha o P10, a Fase 2 e o MVP)
- **Feito:** o cartão de atendimento **confirmado de hoje** da "Agenda de hoje" do painel ganhou um botão secundário "Comanda", que abre (ou reaproveita) a comanda daquele atendimento e navega para `/painel/comandas/:id`. O "Concluir" de um toque ficou intocado (AC33) e a agenda em grade não ganhou botão nesta fase (ACN13). O barbeiro da equipe também chega à comanda do próprio atendimento por este botão (ACN12), com a permissão conferida no backend (`OpenTabFromAgenda.php:31-47` = confirmado e de hoje, senão 409; `AssertCanActOnBooking.php:39-41` = 403 em atendimento alheio). Commit `8d58f2a`. **Com isso a Fase 2 e o MVP do módulo fecham: 11 das 17 tarefas ✅; resta a F3 (T11 a T15).**
- **Provas:** suíte **completa dos dois lados**, não só do escopo — backend `php artisan test` com **1208 testes e 0 falhas (6463 asserções)**, incluindo `ArchitectureTest` (AC15) e `QueryBudgetTest` (AC16 e AC29); frontend `npx vitest run` com **1211 testes e 0 falhas**, typecheck e build verdes; `pint --test`, `composer audit` e `npm audit` limpos. Gates em `planos/comanda/06-gates-tarefa-10.md`, revisão em `07-revisao-tarefa-10.md` (**APROVADA** no ciclo 0, 0 achado bloqueante, 5 menores; 4 fechados antes do commit).
- **Ambiente, para o próximo disparo:** o G1 e o G2 estavam `n.a.` na T8 e na T9 por falta de backend na nuvem, e voltaram a rodar aqui. Faltavam `apt-get update` antes do `php8.3-gmp` (sem ele o pacote "não existe") e, sobretudo, `cp .env.example .env && php artisan key:generate`: sem o `.env` a suíte dá 996 falhas de chave e, com uma chave só no processo, mais 50 falhas de texto (e-mail, anonimização, "Avulso") que **não são regressão** — o backend não foi tocado nesta tarefa.
- **Pendente:** F3 (T11 a T15, conta completa: cortesia, desconto, valor, gorjeta e período fechado). O MVP não depende dela.
- **Perguntas:** nenhuma que bloqueie. Os dois textos novos (`dashboard.agenda.tab` = "Comanda" e `dashboard.agenda.tabFor` = "Comanda de {client} às {time}", rótulo acessível) são rascunho da rotina (painel).
- **Riscos ou desvios:** 375 px e o fluxo de ponta a ponta não foram vistos em navegador (não há navegador na nuvem): smoke de 6 passos com o dono. Com o bloqueio de toque duplo por atendimento, dá para tocar "Comanda" em dois cartões antes da primeira resposta: a primeira resposta navega e a outra é ignorada, mas a segunda comanda é criada no servidor mesmo assim (comanda vazia, que a dona descarta pela lista). Nada rodou em MySQL.

### 2026-12-30 (rotina 13:45) — T9 (fecha o P9)
- **Feito:** tela da comanda em `/painel/comandas/:id`, no lugar da provisória. Adicionar produto do catálogo (só os ativos, por `GET /api/products`), remover item, registrar pagamento (dinheiro, Pix ou cartão com tipo e bandeira), ver total e restante, fechar, reabrir (só a dona) e descartar com confirmação (só a dona). Comanda fechada vira resumo, sem edição; o item de serviço de um agendamento não tem botão de remover; restante negativo não bloqueia (D11); preço escondido pela redação de valores aparece oculto, não como R$ 0,00. Commit `5c96d0d`.
- **Provas:** `npx vitest run` com 1203 testes e 0 falhas, typecheck e build verdes; gates em `planos/comanda/06-gates-tarefa-9.md`, revisão em `07-revisao-tarefa-9.md` (ciclo 0 APROVADA com 4 menores; ciclos 1 e 2 fecharam os 4 e mais um achado de teste).
- **Pendente:** T10 fecha a F2 e o MVP; depois a F3.
- **Perguntas:** nenhuma que bloqueie. Textos novos da tela (`sales.tab.*`) são rascunho da rotina (painel).
- **Riscos ou desvios:** a tela não oferece remover pagamento (a rota existe desde a T7b; o AC32 só pede registrar), então pagamento errado em comanda aberta só se desfaz descartando a comanda; `Domain/Catalog/catalog.model.ts:7` tipa o preço do produto como `number`, mas a API devolve nulo para quem não pode ver valores (a T9 não podia tocar `Domain/Catalog`); 375 px e o fluxo completo não foram vistos em navegador (smoke do dono).

### 2026-12-30 (rotina 08:45) — T8 (fecha o P8)
- **Feito:** primeira tela da comanda. Lista em `/painel/comandas` (só a dona) com as abas "Abertas" e "Fechadas hoje", total da aba, estados carregando, vazio e erro, e "Nova venda"; item "Comandas" no menu "Mais"; rota `/painel/comandas/:id` com tela provisória até a T9; o relatório de comissão passou a mostrar a comissão de venda avulsa (linha sem agendamento). Commit `6c4b671`.
- **Provas:** `npx vitest run` com 1184 testes e 0 falhas, typecheck e build verdes; gates em `planos/comanda/06-gates-tarefa-8.md`, revisão em `07-revisao-tarefa-8.md` (ciclo 0 CORRIGIR com 3 importantes, ciclo 1 APROVADA, 2 menores).
- **Pendente:** T9 (tela da comanda) e T10 fecham a F2 e o MVP; depois a F3.
- **Perguntas:** nenhuma que bloqueie. Textos novos da lista são rascunho da rotina (painel).
- **Riscos ou desvios:** não publicar a T8 sem a T9 ("Nova venda" cria comanda real e a tela dela é provisória); largura em 375 px corrigida por CSS e não medida em navegador (smoke do dono); a mais que o plano, com ok do orquestrador: `PanelNav.vue`, `App.vue`, `organization.store.ts` e `commission.model.ts`.

### 2026-12-29 (rotina 18:45) — T7b (fecha o P7)
- **Feito:** pagamentos da comanda (`POST sales/tabs/{id}/payments`, `DELETE sales/tabs/{id}/payments/{paymentId}`: dinheiro, Pix ou cartão com tipo e bandeira; dividido em várias linhas; só com a comanda aberta), descarte de comanda aberta pela dona (`DELETE sales/tabs/{id}`, sem tocar receita nem comissão) e comandas na exportação de dados da barbearia (chave `sales`). `Orchestrator/Tab` deixou de ler o model `Tab` direto (leitura em Actions de `Sales`). Commit `bc37ce7`.
- **Provas:** `vendor/bin/phpunit` com 1208 testes e 0 falhas; gates em `planos/comanda/06-gates-tarefa-7b.md`, revisão em `07-revisao-tarefa-7b.md` (APROVADA, 0 crítico, 0 importante, 5 menores), consultas em `08-performance-tarefa-7b.md`.
- **Pendente:** T8 a T10 (telas) fecham a F2 e o MVP; depois a F3.
- **Perguntas:** nenhuma nova. Decidido pela rotina (revisável): teto de R$ 100.000,00 por pagamento, igual ao do caixa.
- **Riscos ou desvios:** nada rodou em MySQL; a rota de pagamento é mais uma entrada do B-0028 (ordem de travas com a reatribuição); descarte e remoção de pagamento não deixam log; um ciclo de correção no G7 (a lista do barbeiro carregava itens e pagamentos da unidade inteira; corrigido antes do commit).

### 2026-12-29 (rotina 13:45) — T7 (parte do P7)
- **Feito:** rotas `sales/tabs` (lista de abertas e fechadas, detalhe, venda avulsa, abrir pela agenda, somar e tirar item, fechar, reabrir), com `auth:api` + `tenant`. Permissão: a dona age em qualquer comanda; o barbeiro da equipe só nas de agendamento cujo barbeiro atual é ele (senão 404 `TAB_NOT_FOUND`); venda avulsa só da dona. Itens e pagamentos travados só no fechamento; fechar e reabrir pela rota travam o agendamento antes da comanda. Commit `476d418`.
- **Provas:** `vendor/bin/phpunit` com 1185 testes e 0 falhas; gates em `planos/comanda/06-gates-tarefa-7.md`, revisão em `07-revisao-tarefa-7.md` (APROVADA no ciclo 1), consultas em `08-performance-tarefa-7.md` (lista: 5 consultas como dona e 10 como barbeiro, com 1 ou 30 comandas).
- **Pendente:** T7b (pagamentos, descarte e exportação) fecha o P7.
- **Perguntas:** reatribuição quando a comanda já tem serviço extra que o novo barbeiro não faz; alcance do teto de 15 consultas (só o passo de fechar ou a rota inteira: a rota dá 18 e 23); barbeiro sem `see_prices` fechando a própria comanda sem ver o total; índice em `closed_at`. Todas no painel, nenhuma bloqueia a T7b.
- **Riscos ou desvios:** nada rodou em MySQL (roteiro com duas conexões em `planos/comanda/08-roteiro-mysql-travas.md`); `Orchestrator/Tab` lê o model `Tab` direto na lista, no fechar e no reabrir (a arrumar na T7b).

### 2026-12-29 (rotina 08:45) — T6 (fecha o P6)
- **Feito:** venda avulsa (`OpenWalkInTab`), itens de produto e de serviço (`AddTabItem`, `RemoveTabItem`, `Catalog\ShowActiveProduct`), fechamento de comanda sem agendamento com receita de todos os itens e comissão só dos serviços; atendimento reatribuído paga o barbeiro atual; relatório de comissão leva `tab_id` (`72ac5f8`).
- **Evidência:** suíte com 0 falhas (5923 asserções); `CloseTab` de 20 itens: 15 consultas com agendamento (também reatribuído), 12 em venda avulsa; revisão APROVADA no ciclo 1 (`planos/comanda/07-revisao-tarefa-6.md`, gates em `06-gates-tarefa-6.md`).
- **Pendente:** P7 em diante (T7).
- **Perguntas:** nenhuma nova que bloqueie.
- **Riscos ou desvios:** ACN5 devolve 409, não 422; `UpdateTabStaff` não existe (o `SealTab` grava o profissional no fechamento); a leitura com trava passou a travar itens e pagamentos, não testada em MySQL, com risco de deadlock a tratar na T7 antes de expor as rotas.
- **Branch / PR:** `claude/rotina-linkcut-xxgy5u`, merge na `main`.

### 2026-12-27 (rotina 08:45) — ensaio local da conferência da F1
- **Feito:** conferência antes da T6, delegada pelo dono em 26/12: banco SQLite no commit anterior às tabelas de `Sales` (`5667bac6`), dados de demonstração e comissão gerada pelas rotas do app antigo; depois `migrate` com a `main` (`6e3a71e`). Contagem e soma de receita e de comissão, `finance/history`, `finance/month-to-date` e relatório de comissão: diferença 0 em 4 tenants. Evidência: `docs/planos/comanda/08-ensaio-conferencia-f1.md`. Nenhum código alterado.
- **Pendente:** P6 em diante (T6 aberta).
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** não é produção; não cobre MySQL, volume nem dado real. O `PerformanceSeeder` pedido não roda em SQLite e foi trocado por dados gerados pelas rotas.
- **Branch / PR:** `claude/rotina-linkcut-r4opv1`, merge na `main`.

### 2026-12-25 (rotina 08:45) — T4b e T5 (fecham P4, P5 e a F1)
- **Feito:** paridade de quem lê receita e comissão (`1d442e7`); exclusão de conta tira o nome das comandas, inclusive das contas já excluídas (migration de dados), e fechamento com menos consultas (`7baa03c`, corrige o B-0029).
- **Evidência:** suíte 960, 0 falhas; `CloseTab` de 20 itens foi de 19 para 15 consultas; revisões APROVADAS (`planos/comanda/07-revisao-tarefa-4b.md` e `-5.md`).
- **Pendente:** conferência em produção do dono antes da T6.
- **Perguntas:** teto de 15 consultas para atendimento com 2 ou mais serviços, no painel.
- **Riscos ou desvios:** trava e migration só rodaram em SQLite; conta excluída entre a migration e a troca do código ainda deixa o nome na comanda (conferir depois de publicar).

### 2026-12-24 (rotina 18:45) — T4 (parte do P4)
- **Feito:** "Concluir" e "Reabrir" passam pela comanda, sem mudar resposta nem permissão (`4a4c269`).
- **Evidência:** 26 cenários de paridade iguais ao caminho antigo; suíte 949, 0 falhas; revisão APROVADA no ciclo 1 (`planos/comanda/07-revisao-tarefa-4.md`).
- **Pendente:** T4b fecha o P4. Conferência em produção do dono antes da T6.
- **Perguntas:** ACN15 e ACN1 (revisáveis) e o teto de 15 consultas, no painel.
- **Riscos ou desvios:** ao reabrir e concluir de novo, valem o preço e o custo da 1ª conclusão; antes o sistema relia o catálogo. "Concluir" faz 28 consultas (antes 12), a enxugar na T5.

### 2026-12-07 — revisão do Claude (modo B da delegação)
- **Revisado:** T1, T2 e T3 conferidos no código contra AC11, AC13, AC15, AC17, AC43-AC47. Tudo na `main` (merge de `cursor/aceleracao` + correções em `d38fe77`).
- **Corrigido:** (1) a nota do Cursor estava errada: `ListOpenCommissionEntries` existe (`Finance/Actions/ListOpenCommissionEntries.php`); o `TabLedgerTest` agora prova o AC46 também nela. (2) `CommissionEntryMapper` devolvia `booking_request_id` NULL como `0` e não levava `tab_id`; agora passa `null` e `tab_id`. (3) `AllocateCents` usava divisão em ponto flutuante; passou a usar só inteiros (`intdiv` e resto), para o AC17 ficar exato em qualquer valor.
- **Para a T7:** `StoreTabPayment` lança `InvalidArgumentException` (500) como guarda; o 422 do AC24 tem de vir do `RecordTabPaymentData` no `Orchestrator`, antes de chegar aqui.
- **Checagens:** pint OK; `php artisan test` 402 testes OK.
- **Status:** T1, T2, T3 ✅. Próxima da 0012 é a T4 (paridade), pela rotina, na vez da 0012.

### 2026-12-07 — execução Cursor (aceleração)
- **Feito:** P1 / T1 migrations+models `Sales`; P3 / T3 Support+Actions (`AllocateCents`, selar/desselar, isolamento); P2 / T2 `Finance` aceita `tab_id` (idempotência, remoção, período fechado, report/closing). Evidência: `MigrationTest`, `TabModelTenantTest`, `AllocateCentsTest`, `TabLifecycleTest`, `TabIsolationTest`, `TabLedgerTest`; commits `f20d210`, `4cbd43d`, `6ab5ec9`. Executado pelo Cursor na branch `cursor/aceleracao`, **NÃO REVISADO**, fora da main.
- **Pendente:** P4–P15 (T4+; paridade Concluir/Reabrir e restante F1–F3).
- **Perguntas:** nenhuma. Nota: `ListOpenCommissionEntries` não existe no código; AC46 coberto por `ListCommissionReport` + `CloseCommissionPeriod`.
- **Riscos ou desvios:** `CommissionEntryMapper` fora da lista de arquivos da T2 — `booking_request_id` null pode aparecer como `0` no Data de leitura do relatório; números de total/fechamento ok.
- **Branch / PR:** `cursor/aceleracao` (sem push).

