# 0015. Caixa diário: abertura, movimentos, fechamento e histórico no domínio `Cashier`

- **Status:** Decidido
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-25
- **Origem:** rotina diária do linkcut (projeto do módulo 8). Nada aqui foi aceito pelo dono: as escolhas são "decidido pela rotina (revisável)".
- **Base:** `docs/adr/0004-comanda-dominio-sales.md` (item 7, linha "8 Caixa"), `docs/adr/0001-monolito-modular-e-fronteiras.md`. Plano: [spec](../planos/caixa-diario/02-spec.md), [tarefas](../planos/caixa-diario/03-tarefas.md).

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
A barbearia com gaveta de dinheiro não consegue registrar no linkcut quanto havia ao abrir, o que saiu (sangria, vale, conta paga na hora) nem conferir o que sobrou no fim do dia. É o módulo 8 do plano de concorrência. Público: a dona e o barbeiro individual.

Condição herdada da 0012: o "Concluir" de um toque não ganha passo, não muda de resposta e não fica mais lento; nenhuma regra do caixa bloqueia concluir, fechar comanda ou registrar pagamento.

Limite: o caixa só enxerga dinheiro registrado como pagamento na comanda. O "Concluir" de um toque não registra pagamento, então quem só usa o "Concluir" vê na diferença do fechamento o dinheiro vendido. A tela avisa.

## 2. Decisões do dono
Nenhuma até agora. Todas as linhas abaixo foram **decididas pela rotina (revisáveis)**.
- Domínio novo `Cashier` (importa só `Cashier`, `Tenant`, `Shared`); o que cruza domínios fica em `Orchestrator/Cashier`.
- Um caixa aberto por unidade, garantido pelo banco (`open_guard` + única por tenant).
- Só a dona opera e vê o caixa; o barbeiro da equipe recebe 403 `OWNER_REQUIRED`.
- Movimentos: reposição, sangria, despesa (cria a despesa avulsa na mesma transação; é o único tipo que chega ao resultado) e vale a profissional ativo e não removido da unidade. O caixa não calcula nem desconta comissão.
- Saída maior que o saldo é aceita, com confirmação na tela.
- Fechamento grava contado, diferença e o que fica; nada vira receita ou despesa. Reabrir só sem outro caixa aberto.
- Sem fechamento automático; a data de referência é a da abertura, pelo relógio da unidade.
- Histórico e movimentos por cursor, 50 por fatia, período de até 366 dias.
- Cor de entrada e saída só como marca decorativa; valor em `text-ink` com sinal.
- `expenses.subtitle` passa a "Despesas fixas e avulsas entram no lucro e na margem."
- Esc com `SelectField` aberto dentro do `BaseSheet` fecha só a lista.
- "Último caixa fechado" (sugestão de abertura) é o fechado de maior `id`.
- **Do dono (26/12, chat):** "Concluir" informando dinheiro, Pix ou cartão vira a tarefa seguinte ao MVP do caixa. O como (Fase C) foi decidido pela rotina (revisável): `docs/planos/_registros/decisoes.md`, entrada de 28/12.

## 3. Referências
- **`barber-saas`:** não se aplica.
- **Planos:** [spec](../planos/caixa-diario/02-spec.md) (ACs, regras R1 a R11, textos de tela), [design system](../planos/caixa-diario/02b-design-system.md), [mapa](../planos/caixa-diario/00-mapa-codigo.md), [concorrência](../planos/caixa-diario/01-concorrencia.md), [rascunho de ADR para a pergunta do dono](../planos/caixa-diario/07-adr-rascunho.md).
- **Figma, telas e prints:** nenhum. Telas novas: `/painel/caixa`, `/painel/caixa/historico`, `/painel/caixa/historico/:id`, só com componentes existentes do design system.

## 4. Como aplicar
Passos em ordem; detalhes, arquivos, "não tocar" e comandos em [03-tarefas.md](../planos/caixa-diario/03-tarefas.md). Cada passo para ao terminar e só segue após revisão.

**Fase A — caixa manual (não espera a 0012 nem o dono)**
- [x] **P1 — Domínio Cashier (T1).** Migration, models, totais e Actions.
  - **Aceite:** AC2, AC5, AC19 (modelos), AC20 e AC21 com `CashSessionUniqueTest`, `CashSessionTotalsTest`, `CashModelTenantTest`, `CashSessionConcurrencyTest` e `ArchitectureTest`.
- [x] **P2 — Sales com o caixa (T2).** `tab_payments.cash_session_id` e soma por caixa.
  - **Aceite:** AC25 com `CashSessionPaymentsTest`; testes de `Sales` sem alterar asserts.
- [x] **P3 — API de abertura, caixa atual e movimentos (T3 e T3b).**
  - **Aceite:** AC1 a AC4, AC6 a AC9, AC12, AC13, AC26 e, nas rotas deste passo, AC18 e AC19.
- [x] **P4 — API de fechamento, reabertura, histórico e movimentos (T4).**
  - **Aceite:** AC10, AC11 e AC14 a AC17; AC18 a AC20 em todas as rotas.
- [x] **P5 — Exportação, exclusão, orçamento e docs (T5).**
  - **Aceite:** AC22 a AC24 com `BarbershopAccountTest` e `QueryBudgetTest`; linha de `Cashier` em `docs/arquitetura.md`.
- [x] **P6 — Front: base, menu, caixa atual e abertura (T6).**
  - **Aceite:** AC27, AC28, AC31, AC33, AC34 e AC49 (parte) com Vitest; typecheck e build verdes.
- [x] **P7 — Front: Esc no BaseSheet, movimento e fechamento (T7).**
  - **Aceite:** AC29, AC30, AC31 e AC47; testes existentes do `BaseSheet` sem alterar asserts.
- [x] **P8 — Front: histórico, detalhe, reabrir e texto de Despesas (T8).**
  - **Aceite:** AC32, AC34, AC48 e AC49.
- [x] **P9 — Fechamento da Fase A (T9).**
  - **Aceite:** AC35 e AC21; `06-gates-tarefa-9.md` com G1 a G10 e smoke em 375 px e desktop.

**Fase B — ligação com a comanda (bloqueada pela pergunta P1 do dono, seção 6, e pelas T7b e T9 da 0012)**
- [x] **P10 — Dinheiro da comanda no caixa (T10).** ✅ 30/12 (`267050e`). A 0012 T7b fechou em 29/12 e a P1 do dono foi respondida (A, 26/12): ADR 0005.
  - **Aceite:** AC36 a AC43 com `TabPaymentCashierTest`, paridade e `QueryBudgetTest`; `CloseTab` sem consulta a mais.
- [x] **P11 — Fora do caixa e vendas no detalhe (T11).** ✅ 31/12, `101f3b4`
  - **Aceite:** AC44 e AC45 com `CashierUnassignedTest` e `QueryBudgetTest`.
- [x] **P11b — "Fora do caixa" respeita a R6 no caixa reaberto (T11b).** ✅ 31/12, `6d546e6`
  - **Aceite:** R7 e AC44 com a errata de 31/12 (D25); 4 testes em `CashierUnassignedTest`, provados caindo com a condição desfeita.
- [x] **P12 — Front da Fase B (T12).** Depende da T11b. ✅ 31/12/2026 (`59388c0`): fecha a Fase B.
  - **Aceite:** AC46; `06-gates-tarefa-12.md` com G1 a G10.

**Fase C — "Concluir" informando a forma de pagamento (pedido do dono de 26/12; espera a 0012 T7b e o P10)**
- [x] **P13 — "Concluir" com pagamento: rota e Action (T13).** ✅ 02/01, `6d57c9b`. `POST schedule/requests/{id}/complete-with-payment` registra o que falta pagar pelo `RecordTabPayment` e conclui pelo `CompleteAppointment`, em uma transação. `CompleteAppointment`, `ReopenAppointment`, `CloseTab` e `ReopenTab` não são editados (ADR 0005).
  - **Aceite:** AC50 a AC62 com `PaidCompletionTest` e `QueryBudgetTest`; paridade e testes existentes do "Concluir" sem alterar asserts; `ArchitectureTest` verde.
- [ ] **P14 — Front: "Concluir com pagamento" e fechamento da Fase C (T14).** Botão opcional no cartão de hoje, folha com "Dinheiro", "Pix" e "Cartão", "Desfazer" que remove o pagamento e texto novo do aviso do caixa.
  - **Aceite:** AC63 a AC66, AC31 (texto) e AC35 com Vitest; "Concluir atendimento" de um toque sem mudança; `06-gates-tarefa-14.md` com G1 a G10 e smoke em 375 px e desktop.

## 5. Fora do escopo
- Barbeiro operando o caixa; um caixa por usuário; exigir pagamento igual ao total.
- Saldo de Pix e cartão no caixa; contas a receber por bandeira.
- Desconto do vale na comissão, comissão paga e "Desfazer pagamento", consumo do profissional (módulo 9); vale a profissional desativado ou emprestado para fora na origem.
- Fechamento automático, troco, contagem por cédula, justificativa da diferença, travar em Despesas a despesa do caixa, exportação CSV, impressão, visão somando unidades.
- Componentes e tokens novos de design system; desenho do menu (0014).
- Preço ou cobrança do módulo (do dono). Editar `.env*`, tokens ou configuração.

- Pagamento dividido, valor diferente do total e troco pela folha da agenda; exigir a forma de pagamento para concluir.

## 6. Perguntas abertas
- **P1 do dono (não é o passo P1) — O dinheiro entra no caixa quando o pagamento é registrado, e não no fechamento da comanda?** O ADR 0004 aceito diz "`CloseTab` anexa à sessão aberta" (`docs/adr/0004-comanda-dominio-sales.md:71`).
  - A) No registro do pagamento: 0 consulta no fechamento e 1 no pagamento em dinheiro. Muda o texto do ADR ([rascunho](../planos/caixa-diario/07-adr-rascunho.md)).
  - B) Manter a letra do ADR: 2 consultas a mais no `CloseTab`, que já usa 15 de 15 (`backend/tests/Feature/QueryBudgetTest.php:509`), e um 7º passo; o dono decide o teto e os AC36 a AC43 são reescritos.
  - A rotina recomenda A pelos fatos acima, mas não decide. P10 a P12 esperam; P1 a P9 não dependem.
- As decisões da seção 2 são revisáveis; o dono troca quando quiser.

## 7. Execução

### 2027-01-02 (rotina 08:45) — T13 (fecha o P13): concluir informando a forma de pagamento
- **Feito:** `6d57c9b`, só backend. Rota nova `POST schedule/requests/{id}/complete-with-payment`: conclui o atendimento e
  registra, **na mesma transação**, um pagamento do que falta pagar na comanda (`total_in_cents − paid_in_cents`, calculado
  pela API; `amount_in_cents` enviado no corpo é ignorado). O "Concluir" de um toque **não mudou**. Ainda **sem tela**: a
  interface é a T14, agora liberada.
- **Por que existiu:** quem concluía com um toque e recebia em dinheiro via, no fechamento do caixa, uma diferença igual a
  tudo o que vendeu no dia (AC31, `planos/caixa-diario/02-spec.md:15`).
- **O bloqueio declarado da tarefa não era real, e isso foi medido.** O `00-status.md` dizia que a T13 esperava a decisão do
  dono sobre o teto de 15 consultas do ADR 0004. O teto é do `CloseTab`, que **não ganhou passo nem consulta**: 14 com 20
  itens, 14 com e sem caixa aberto, 15 com desconto na comanda — dentro do teto. A consulta a mais do dinheiro fica na rota
  nova, fora do teto. A decisão do dono segue aberta, mas **para a 0012 T13**, que é outra tarefa.
- **Gates:** G1 ✅, **G2 ✅ suíte backend inteira: 1315 testes / 7246 asserções / 0 falhas** (base 1279/7005), G3 n.a. (`git
  status --short frontend/` vazio), G4 ✅ (nenhuma dependência nova; `composer audit --no-dev` exit 0), G5 ✅, G6 ✅,
  **G7 ✅** (pix 40 × dinheiro 41, diferença exata de 1), G8 n.a. (sem tela e sem navegador na nuvem), G9 ✅ (os 4 arquivos
  do AC61 fora do diff; `grep -c 'Domain\Cashier'` na Action = 0), G10 ✅. Detalhe em
  `planos/caixa-diario/06-gates-tarefa-13.md` e `planos/caixa-diario/08-performance-tarefa-13.md`.
- **Revisão APROVADA** (`planos/caixa-diario/07-revisao-tarefa-13.md`): 13/13 ACs, **0 bloqueantes, 0 importantes**, 4
  menores — 2 fechados no ciclo 1, 2 que não são código da T13.
- **Os 2 menores fechados eram buracos na própria prova**, que é o motivo de terem virado ciclo em vez de pendência:
  - um `assertSame` usava o status **observado** da 1ª chamada como a própria expectativa, então aquela posição **nunca
    podia falhar** — a 1ª chamada podia devolver 500 e o teste passava. Agora fixa **201**.
  - as 11 recusas do AC53 conferiam só `422`, sem `code` nem qual campo falhou: uma regra no campo errado passaria. Agora
    exigem `code = VALIDATION_FAILED` e **exatamente um** campo, nos casos de cartão **e** nos de `method`.
- **Prova executada, não lida.** A revisão não tem ferramenta de escrita, então as duas guardas que ela rastreou por leitura
  foram mutadas e rodadas por um **implementador em contexto novo**, que não implementou a tarefa: sem a guarda do restante
  mínimo caem 4 casos (500, `Payment amount must be at least 1 cent.`); sem os `ProhibitedUnless` da Data caem 4 casos que
  deixam de ser 422 e viram 500. Os arquivos voltaram ao original com sha256 conferido.
- **Decidido pela rotina (revisável):** o status de sucesso da rota é **201**, não 200 — contrato do `ResponsableData` para
  todo POST que devolve `Data` no projeto (`backend/vendor/spatie/laravel-data/src/Concerns/ResponsableData.php:66-68`), a
  rota `complete` inclusive.
- **Pendente:** **P14 (T14)**, o front da Fase C, agora liberado. Smoke da Fase A, da Fase B e da T13 com o dono (roteiros
  em `planos/caixa-diario/00-status.md`). **MySQL:** a espera real de trava entre conexões segue sem prova (a suíte roda em
  SQLite).

### 2026-12-31 (rotina 18:45) — T12 (fecha o P12) e **a Fase B inteira**
- **Feito:** `59388c0`, só frontend (nenhum arquivo de `backend/` mudou). A tela do caixa mostra o dinheiro em espécie
  recebido **sem caixa aberto** — total e botão "Incluir no caixa", pela contagem que a API informa — e o detalhe do caixa
  lista as vendas em dinheiro (comanda, cliente, valor, hora). Na tela da comanda, o 409 `CASH_SESSION_CLOSED` passou a
  aparecer traduzido **com a data** do caixa que guarda o pagamento (AC46, AC44 e AC45 na parte de tela).
- **Gates:** G1 n.a. (o front não tem lint: provado pelos scripts e pelas devDependencies), **G2 ✅ suíte inteira, 145
  arquivos e 1224 testes, 0 falhas** (eram 1218 antes), G3 ✅, G4 ✅, G5 ✅, G6 ✅, G7 n.a. (backend intocado; o custo das
  duas rotas foi medido na T11), G8 n.a. (sem navegador na nuvem; roteiro de smoke no `00-status.md`), G9 ✅, G10 ✅.
  Detalhe em `planos/caixa-diario/06-gates-tarefa-12.md`.
- **Revisão APROVADA COM MENORES** (0 bloqueante, 2 IMPORTANTES, 9 menores), e o adendo da rodada de correção voltou
  **CONFIRMADA COM MENORES** (0 bloqueante, 0 importante): `planos/caixa-diario/07-revisao-tarefa-12.md`.
- **Os 2 IMPORTANTES viraram decisão da rotina e foram corrigidos no mesmo disparo** (D26 e D27,
  `planos/caixa-diario/09-decisao-aviso-fora-do-caixa-t12.md`, revisáveis pelo dono):
  - **D26:** com dinheiro fora do caixa, o aviso "nenhuma venda em dinheiro" sumia de vez? Não: ele e o aviso novo
    apareciam **juntos** e se desmentiam ("nenhuma venda em dinheiro de comanda" × "dinheiro de comandas"). Agora é um de
    cada vez, e o texto voltou ao da spec, sem "de comandas".
  - **D27:** ao tocar "Fechar caixa", o aviso **e** o botão sumiam, e o formulário não falava desse dinheiro. Como ele está
    na gaveta, entra no contado e não no previsto, o fechamento acusava **"Sobra" sem explicação** e não havia como incluir
    sem desistir. Agora o aviso fica, com texto próprio e sem o botão, dizendo o que fazer.
- **Mais 4 menores fechados** e **2 linhas que não tinham teste nenhum** ganharam um: o reset de `unassigned` no `clear()`
  do store (isolamento por conta/unidade — removê-la deixava os 77 testes do Cashier verdes) e a guarda `!isClosing` do
  aviso de "nenhuma venda". **6 testes novos nesta rodada, cada um provado caindo** com a linha de produção desfeita.
- **Pendente:** Fase C (P13 e P14). A **T13 espera a resposta do dono sobre o teto de 15 consultas do ADR 0004**. Smoke da
  Fase A e da Fase B com o dono (roteiros em `planos/caixa-diario/00-status.md`).
  *(Atualizado em 02/01: o P13 fechou e **o bloqueio não se materializou** — a T13 não acrescenta consulta ao `CloseTab`. Ver a entrada de 02/01.)*
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-31 (rotina 13:45, 2ª tarefa) — T11b (fecha o P11b)
- **Feito:** o "fora do caixa" passou a respeitar a regra **R6**. Caixa **nunca reaberto** alcança comandas com data ≥ `business_date` (como antes); caixa **reaberto** só alcança comandas da **própria** data de referência. Commit `6d546e6`.
- **Por que existiu esta tarefa:** foi o achado 2 da revisão da T11, no mesmo disparo. Como estava, reabrir o caixa de 20/12 fazia "Incluir no caixa" oferecer o dinheiro de 21/12 em diante para dentro dele — **desfazendo com um toque a R6**, que o `RecordTabPayment.php:68` já aplica no registro do pagamento (AC38). O efeito seria inflar o saldo previsto de um dia em que o dinheiro não esteve na gaveta (R2) e fazer o fechamento acusar uma falta que não existe (R3), além de desmentir o aviso de tela já aprovado ("As vendas de hoje não entram nele.").
- **Decisão:** opção **A**, tomada pelo `linkcut-projetista` em `fable` (decisão do dono de 2026-12-18 autoriza a rotina a decidir regra de negócio); **revisável pelo dono**. Registrada como **D25** da spec, com errata na R7 (`02-spec.md:75`) e no AC44 (`:135`). R6, AC38, `reopenedWarning`, a tabela de custos e o contrato da API **não mudaram**.
- **Forma:** a condição ficou num **lugar só** (`Sales/Support/UnassignedCashPayments.php:29`), com os dois chamadores repassando um booleano, para o resumo e a ligação nunca divergirem. `Sales` recebe um **primitivo** e segue sem importar `Cashier` (conferido por `grep`, além do `ArchitectureTest`). O predicado é o mesmo do `RecordTabPayment.php:68` (`reopened_at !== null`), **não um relógio**, para a regra não ganhar uma segunda definição.
- **Provas:** suíte completa com **1236 testes e 0 falhas (6679 asserções)**, de 1232 antes da tarefa; `pint --test` limpo; `ArchitectureTest` e `QueryBudgetTest` verdes e **sem diff**. Gates em `planos/caixa-diario/06-gates-tarefa-11b.md`, revisão em `07-revisao-tarefa-11b.md` (**APROVADA COM MENORES**, 0 bloqueante), decisão em `09-decisao-r6-r7-t11b.md`.
- **4 testes, cada um provado caindo com a correção desfeita** (6 quebras no total, uma linha de produção por vez): os dois da regra (`::test_reopened_session_reports_only_the_cash_of_its_own_date`, `::test_reopened_session_includes_only_the_cash_of_its_own_date`) e os dois de borda pedidos pela revisão (`::test_reopened_session_of_today_still_reports_and_takes_the_cash_of_today`, `::test_reopened_session_of_today_leaves_the_cash_dated_ahead_outside`). **Nenhum assert existente mudou.**
- **Orçamento:** inalterado. A tarefa troca só o **operador** da mesma consulta, e o `QueryBudgetTest` não tem diff.
- **Pendente:** só a **T12** (front) fecha a Fase B.
- **Perguntas:** uma nova, que **não bloqueia**: dinheiro recebido num dia **sem caixa**, anterior à data do caixa de hoje, não é oferecido por caixa nenhum. Antes da T11b, reabrir um caixa velho "varria" esse dinheiro para o dia errado; agora ele fica parado. Dar um destino a ele é regra nova. Segue pendente também o **teto de 15 consultas** do ADR 0004, antes da T13.
- **Riscos ou desvios:** nada rodou em MySQL (`phpunit.xml:26` força SQLite): a igualdade de data é comparada em PHP no `RecordTabPayment` e em SQL aqui, com o mesmo predicado de reabertura, mas a comparação de data em si não foi conferida em MySQL. A revisão **não executou testes** (somente leitura, por limite de ferramentas); quem executou foi o `linkcut-verificador`.

### 2026-12-31 (rotina 13:45) — T11 (fecha o P11)
- **Feito:** o dinheiro recebido **sem caixa aberto** deixou de sumir do controle. `GET cashier/current` passou a trazer `unassigned` (total e quantidade dos pagamentos em dinheiro sem caixa, de comandas com data ≥ `business_date`) e a rota nova `POST cashier/current/include-unassigned` liga esses pagamentos ao caixa aberto da unidade, devolvendo o resumo atualizado; repetir não muda nada (AC44). O detalhe do caixa passou a listar as vendas em dinheiro (comanda, cliente, valor, hora) em **1 consulta, para 1 ou 30 vendas** (AC45). Pix, cartão, data anterior e outro tenant nunca entram. Commit `101f3b4`.
- **Provas:** suíte completa de backend com **1232 testes e 0 falhas (6662 asserções)**, de uma base de 1208 (+24 da tarefa), com `ArchitectureTest` e `QueryBudgetTest` verdes; `pint --test`, `composer audit --no-dev` e `npm audit --omit=dev` limpos; frontend intocado, typecheck, 1211 testes e build verdes. Gates em `planos/caixa-diario/06-gates-tarefa-11.md`, performance em `08-performance-tarefa-11.md`, revisão em `07-revisao-tarefa-11.md` (**APROVADA**, 0 achado bloqueante).
- **Orçamento (G7), medido:** o detalhe do caixa custa **6 consultas com 0, 1 e 30 vendas** (provado com `assertSame` entre as contagens, não com teto frouxo); `include-unassigned` custa 11 com 1 e com 30 pagamentos soltos. `GET cashier/current` **subiu de 8 para 9** com caixa aberto, por causa do `unassigned`, e segue em 4 sem caixa. Fechar comanda de 20 itens segue em **15**, Pix 10, dinheiro 11: nada piorou.
- **Quatro achados da revisão, todos fechados antes do commit,** cada um provado desfazendo a correção: (1) o `UPDATE` da ligação não tinha a guarda `cash_session_id IS NULL` que a spec pede literalmente (`02-spec.md:162`); (2) a ordem de travas e o `UPDATE` sem subconsulta em `tabs` não tinham teste que os guardasse — quem pusesse um join amanhã seguiria com a suíte verde; (3) o nome do log fugia do prefixo `cashier_*`; (4) um docblock dizia "one by one" onde é 1 consulta. No (2), a lição da T10 foi aplicada: o assert não casa SQL com as aspas do SQLite, então vale também em MySQL.
- **Testes antigos alterados, conferidos linha a linha pela revisão:** `CashierCurrentTest`, `CashierIsolationTest` e `CashierPermissionTest` só **ganharam** asserção; em `CashierHistoryTest` um `assertExactJson` virou `assertSame` do JSON sem a chave `cash_payments` mais dois asserts da lista, porque a lista é lida ao vivo da comanda. **Nenhuma asserção foi removida ou afrouxada.**
- **LGPD:** o nome do cliente na lista de vendas é lido ao vivo de `tabs.client_name` e **nunca copiado** para o caixa, que é a mesma coluna que `AnonymizeTabClients` anonimiza na exclusão de conta.
- **Pendente:** só a **T12** (front da Fase B) para fechar a Fase B; depois a Fase C (T13 e T14).
- **Perguntas:** duas, nenhuma bloqueia a T12 em si. (a) **R6 × R7 no caixa reaberto:** o "fora do caixa" usa `tabs.date >= business_date` mesmo em caixa reaberto de outro dia, então um caixa reaberto de 20/12 puxaria o dinheiro de 21/12 em diante — contraria a R6 que o `RecordTabPayment` já aplica (AC38) e o texto `reopenedWarning` da spec, mas segue o texto literal da R7 e do AC44. **A T12 precisa saber disso antes de escrever o aviso na tela.** (b) O **teto de 15 consultas** do ADR 0004 segue sem folga e a T13 soma até 2: resposta do dono **antes da T13**.
- **Riscos ou desvios:** nada rodou em MySQL — a ordem de travas foi provada por leitura e pelos asserts de SQL, não pela espera real entre conexões. A lista do detalhe e o `IN (...)` da ligação não têm paginação: crescem com volume muito acima de 30. Um arquivo fora da lista do plano foi criado, `Sales/Support/UnassignedCashPayments.php`, para o resumo e a ligação usarem a mesma consulta; a revisão conferiu que não é acoplamento novo.

### 2026-12-30 (rotina 18:45) — T10 (fecha o P10, abre a Fase B)
- **Feito:** um pagamento **em dinheiro** registrado numa comanda passa a guardar o `cash_session_id` do caixa aberto da unidade; Pix e cartão ficam NULL (AC36). Sem caixa aberto o pagamento é gravado assim mesmo, com NULL, e a resposta é a de hoje (AC37/D4); caixa reaberto de outra data não recebe venda nova (AC38/R6). Remover esse pagamento, ou descartar a comanda, passa a ser recusado com 409 `CASH_SESSION_CLOSED` enquanto o caixa estiver fechado, e volta a funcionar depois de reabrir (AC39). Reabrir comanda ou atendimento não mexe nos valores do caixa (AC40/D8) e o "Concluir" de um toque **não lê nem grava** `cash_sessions` (AC41). Ordem de travas agendamento → comanda → caixa (AC43). Action nova `Cashier/Actions/AssertCashSessionsOpen.php`. Commit `267050e`.
- **Provas:** suíte completa de backend com **1222 testes e 0 falhas (6601 asserções)**, de uma base de 1208, com `ArchitectureTest` e `QueryBudgetTest` verdes; `pint --test`, `composer audit` e `npm audit` limpos; frontend intocado e verde (1211). Gates em `planos/caixa-diario/06-gates-tarefa-10.md`, performance em `08-performance-tarefa-10.md`, revisão em `07-revisao-tarefa-10.md` (**APROVADA** no ciclo 0, 0 achado bloqueante, 6 menores; 3 fechados antes do commit).
- **Orçamento (AC42), medido:** fechar a comanda de 20 itens custa **15 consultas com caixa aberto e 15 sem** — iguais e dentro do teto de 15 do ADR 0004, mas **sem folga**; registrar pagamento custa **Pix 10, dinheiro 11**, exatamente 1 a mais. Nenhuma das 57 contagens anteriores do `QueryBudgetTest` piorou.
- **Desvio consciente, conferido pela revisão:** no **remover**, a trava confere só o caixa do pagamento que está sendo removido, não o de todos os pagamentos da comanda (no descarte confere todos, porque a comanda some). A revisão confirmou que isso é o que o ADR 0005 manda ("a trava fica no pagamento, não na comanda", item 3) e que o dinheiro do caixa fechado não sofre nada; o **texto do passo** em `03-tarefas.md:437` é que estava ambíguo e foi corrigido.
- **Pendente:** T11 (fora do caixa e vendas no detalhe) e T12 (front da Fase B, que liga a tradução do 409 na tela, AC46) fecham a Fase B; depois a Fase C (T13 e T14).
- **Perguntas:** nenhuma que bloqueie. **Mas o teto de 15 consultas está sem folga** e a T13 ainda soma até 2 ao fechamento: isso precisa de resposta do dono **antes da T13** (já está em "Perguntas para o dono").
- **Riscos ou desvios:** nada rodou em MySQL — os testes de trava provam **quais** leituras travadas são pedidas e em que ordem, não a espera entre conexões nem o InnoDB (risco aceito no ADR 0005). Dois menores ficaram abertos: a ligação comanda → caixa não tem teste de isolamento próprio (garantido por construção pelo `TenantScope`) e `AssertCashSessionsOpen` **falha aberta** para um id que a consulta não enxerga (teórico hoje: não há `delete` de `cash_sessions`).

### 2026-12-28 (rotina 18:45) — T9 (P9), Fase A fechada
- **Feito:** cursor com data fora do período ou `id` menor que 1 responde 422; o detalhe do caixa volta para `/painel/caixa` quando a API recusa a unidade; textos da tela registrados na spec; teste de orçamento da exportação (`2943de9`).
- **Evidência:** backend 0 falhas; Vitest 1165, 0 falhas; typecheck e build ok; revisão APROVADA (`planos/caixa-diario/07-revisao-tarefa-9.md`; gates em `06-gates-tarefa-9.md`).
- **Pendente:** Fase B (P11 e P12; o P10 fechou em 30/12). Smoke da Fase A com o dono.
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** nada rodou em MySQL nem em navegador (AC35, 375 px, só no smoke). 2 MENOR anotados nos gates.

### 2026-12-28 (rotina 13:45) — T8 (P8)
- **Feito:** histórico de caixas e de movimentos, detalhe e reabrir pela tela; o texto de Despesas foi corrigido (`9ec1747`).
- **Evidência:** vitest 1164, 0 falhas; revisão APROVADA na 2ª rodada (`planos/caixa-diario/07-revisao-tarefa-8.md`).
- **Pendente:** T9 (fechamento da Fase A). A Fase B espera a 0012 T7b.
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** nada visto em navegador (smoke com o dono). `CashMovementSheet.vue` entrou na tarefa para a pendência N1.

### 2026-12-28 (rotina 08:45) — T7 (P7)
- **Feito:** a dona lança reposição, sangria, despesa e vale, remove um movimento e fecha o caixa pela tela (`6bd6ff5`). O fechamento mostra a diferença ao digitar e, depois, o resumo com "Abrir novo caixa". No `BaseSheet`, o primeiro Esc fecha só a lista aberta dentro da folha.
- **Evidência:** typecheck e build verdes; Vitest 138 arquivos, 1149 testes, 0 falhas; `npm audit` de produção 0; revisão APROVADA na 2ª rodada (`planos/caixa-diario/07-revisao-tarefa-7.md`; gates em `06-gates-tarefa-7.md`).
- **Pendente:** T8 e T9 da Fase A. A Fase B espera só a 0012 (T7b; a T12 também a T9). Smoke no navegador com o dono (roteiro em `planos/caixa-diario/00-status.md`).
- **Perguntas:** textos e limites novos da tela, decididos pela rotina (revisáveis; ver o painel).
- **Riscos ou desvios:** a 1ª rodada da revisão reprovou: o descarte da resposta atrasada do fechamento não tinha teste e a folha podia ser fechada durante o envio, perdendo a recusa. Corrigido em 1 ciclo. Sobra um caso menor, anotado na T8: o botão voltar do navegador ainda fecha a folha durante o envio. Nada visto em navegador; a lista de profissionais dentro da folha com 6 ou mais ativos não foi conferida.

### 2026-12-27 (rotina 18:45) — T6 (P6)
- **Feito:** primeira tela do caixa (`2a5045a`): a dona entra em "Mais" → "Caixa" (`/painel/caixa`), abre o caixa com o valor sugerido e vê o saldo previsto, entradas, saídas, vendas em dinheiro e os movimentos. Ainda não lança movimento nem fecha pela tela (T7). O barbeiro não vê o item e é barrado na rota.
- **Evidência:** typecheck e build verdes; Vitest 136 arquivos, 1112 testes, 0 falhas; revisão APROVADA na 2ª rodada (`planos/caixa-diario/07-revisao-tarefa-6.md`; gates em `06-gates-tarefa-6.md`).
- **Pendente:** T7 a T9 da Fase A. A Fase B espera só a 0012 (T7b; a T12 também a T9). Smoke no navegador com o dono (roteiro em `planos/caixa-diario/00-status.md`).
- **Perguntas:** composição dos cartões e limite de R$ 100.000,00 na abertura, decididos pela rotina (revisáveis; ver o painel).
- **Riscos ou desvios:** a 1ª rodada da revisão reprovou por prova fraca em dois ACs e pela falta de limpeza do caixa na saída da conta; corrigido em 1 ciclo. `frontend/src/App.vue` entrou na tarefa (fora da lista da spec). Nada visto em navegador; os testes usam uma API falsa espelhada no backend. 3 MENOR de teste ficaram para a T7.

### 2026-12-27 (rotina 13:45) — P1 do dono aplicada e T5 (P5)
- **Feito:** a resposta A do dono virou o ADR 0005 (`docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md`, `b906674`); a spec e as tarefas T10 a T12 deixaram de esperar a P1. T5 (`f4eacef`): a exportação de dados da barbearia traz os caixas e os movimentos; `cursor` adulterado em `cashier/sessions` e `cashier/movements` responde 422; testes de orçamento de consultas das três listas do caixa.
- **Evidência:** suíte 1114, 0 falhas; `pint` ok; G7 ✅ (`cashier/current` 8 consultas com 1 ou 50 movimentos; `cashier/sessions` e `cashier/movements` 5; `planos/caixa-diario/06-gates-tarefa-5.md`); revisão APROVADA na 1ª rodada, 2 MENOR (`planos/caixa-diario/07-revisao-tarefa-5.md`).
- **Pendente:** T6 a T9 da Fase A. A Fase B espera só a 0012 (T7b; a T12 também a T9).
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** nada rodou em MySQL. O ADR 0004 não foi editado (ADR aceito não se edita): o 0005 complementa a linha 71. Os 2 MENOR da revisão foram para a T9: cursor bem formado com data fora do período ou `id` menor que 1 ainda devolve a primeira fatia (sem erro 500 e sem vazar dado), e faltam dois casos de teste. A exportação não tem teste de orçamento de consultas (medida à mão: 36 consultas com 1 ou 30 caixas).

### 2026-12-26 (rotina 18:45) — T4 (P4)
- **Feito:** a dona fecha o caixa com o valor contado e o que fica na gaveta, reabre um caixa fechado, vê o histórico e o detalhe de cada caixa e a lista de movimentos por período, pela API (`43dbde8`).
- **Evidência:** suíte 1085, 0 falhas; revisão APROVADA na 1ª rodada (`planos/caixa-diario/07-revisao-tarefa-4.md`).
- **Pendente:** T5 a T9 da Fase A. A Fase B espera a P1 do dono e a 0012.
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** nada rodou em MySQL. Os totais da lista de movimentos ignoram o filtro de tipo (leitura literal do AC17, revisável). Um `cursor` adulterado nas listas dá erro 500 em vez de 422; a correção entra na T5.

### 2026-12-26 (rotina 13:45) — T3b (fecha o P3)
- **Feito:** a dona lança reposição, sangria, vale e despesa no caixa aberto e remove um movimento, pela API (`18f5a8e`). A despesa do caixa entra uma vez no mês e sai junto com o movimento.
- **Evidência:** suíte 1039, 0 falhas; revisão APROVADA na 1ª rodada (`planos/caixa-diario/07-revisao-tarefa-3b.md`).
- **Pendente:** T4 a T9 da Fase A. A Fase B espera a P1 do dono e a 0012.
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** nada rodou em MySQL. Movimento de caixa antigo já fechado responde 409, não 404 (o AC9 dizia as duas coisas); o teste desse caso vai na T4.

### 2026-12-26 (rotina 08:45) — T2 (P2) e T3 (metade do P3)
- **Feito:** o pagamento da comanda pode guardar o caixa, e o `Sales` soma o dinheiro por caixa (`e001ccc`). `GET cashier/current` e `POST cashier/sessions`, só para a dona (`2ddf4d6`).
- **Evidência:** suíte 999, 0 falhas; as duas revisões APROVADAS na 1ª rodada (`planos/caixa-diario/07-revisao-tarefa-2.md` e `-3.md`).
- **Pendente:** T3b (movimentos), que fecha o P3, e T4 a T9. A Fase B espera a P1 do dono e a 0012.
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** nada rodou em MySQL. O ramo do caixa fechado na apresentação só terá teste na T4.

### 2026-12-25 (rotina 18:45) — T1 (P1)
- **Feito:** domínio `Cashier` com um caixa aberto por unidade, movimentos, fechamento e reabertura, ainda sem API nem tela (`1a26899`). O Fable revisou as tarefas antes: a T3 virou T3 e T3b, e a Fase A passou de 7,5 para 8 dias.
- **Evidência:** suíte 981, 0 falhas; revisão APROVADA no ciclo 1 (`planos/caixa-diario/07-revisao-tarefa-1.md`).
- **Pendente:** T2 a T9 da Fase A. A Fase B espera a P1 do dono e a 0012.
- **Perguntas:** nenhuma nova.
- **Riscos ou desvios:** nada rodou em MySQL. `DeleteCashMovement` passou a receber quem remove, para o log (decidido pela rotina, revisável).
