# Caixa diário — decisão R6 × R7 no caixa reaberto, errata da spec e tarefa T11b

Data: 2026-12-31 · **decidido pela rotina (revisável pelo dono)** · origem: achado 2 de `07-revisao-tarefa-11.md:55-63`.
Caminhos: `B/` = `backend/src/Domain/`, `OCx` = `B/Orchestrator/Cashier/Tests/Feature`.

**Estado de aplicação.** Este arquivo traz os textos prontos. `00-status.md` já recebeu a linha da decisão. Os blocos das
seções 2 e 3 **ainda precisam ser colados** em `02-spec.md` e `03-tarefas.md` pelo orquestrador: o projetista só tinha
escrita de arquivo inteiro (sem edição parcial) e não reescreveu de memória uma spec aprovada de 380 linhas nem o arquivo de
tarefas, cujos ACs são literais. Cada bloco diz a linha e o começo do texto a trocar.

## 1. Decisão: **A** — o "fora do caixa" respeita a R6

**Regra.** O resumo `unassigned` e "Incluir no caixa" alcançam exatamente o dinheiro que a R6 deixaria entrar no caixa aberto
se o pagamento fosse registrado agora:
- caixa **nunca reaberto**: comandas com data ≥ `business_date` (como hoje; nada muda);
- caixa **reaberto**: só comandas com data **igual** a `business_date`.

É o mesmo predicado de `B/Orchestrator/Tab/Actions/RecordTabPayment.php:68`
(`$session->reopened_at !== null && $session->business_date !== $tabDate` → sem caixa). Por isso a condição é
"foi reaberto", não "é de outro dia": não precisa de relógio e não cria uma segunda definição da mesma regra.

**Fatos que sustentam.**
1. A R6 já está no código e provada (`RecordTabPayment.php:68`; AC38, `02-spec.md:129`). Com `>=` no "fora do caixa"
   (`B/Sales/Support/UnassignedCashPayments.php:28`, chamado em `B/Orchestrator/Cashier/Actions/ShowCurrentCashier.php:53` e
   `IncludeUnassignedCashPayments.php:35`), o mesmo pagamento que a R6 recusa no registro entra no mesmo caixa um toque depois.
   A R6 vira regra sem efeito.
2. A D9 da spec dá o motivo da R6: "sem a R6, as vendas de hoje cairiam em silêncio no caixa de ontem" (`02-spec.md:328`).
   O botão "Incluir no caixa" faria exatamente isso, só que com um toque.
3. O texto de tela aprovado diz "As vendas de hoje não entram nele." (`02-spec.md:252`). Com B, a tela teria de dizer o
   contrário logo abaixo.
4. O saldo previsto soma as vendas em dinheiro do caixa (R2, `02-spec.md:70`). Dinheiro de 21/12 em diante dentro do caixa
   de 20/12 infla o previsto de um dia em que esse dinheiro não estava na gaveta, e o fechamento acusa uma "falta" que não
   existe (R3, `02-spec.md:71`).
5. Não contraria o ADR 0005: o dinheiro continua entrando no registro do pagamento (item 1), `CloseTab` e vizinhos não são
   tocados (item 2) e a ordem de travas não muda (item 4) (`docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md:22-25`).
   Não envolve preço nem cobrança.

Concordo com a recomendação A do painel.

**Os três casos pedidos.**
- **Caixa reaberto que é o de hoje:** a comanda de hoje tem data igual à `business_date`; entra como antes. A única diferença
  é a comanda com data **posterior** a hoje, que deixa de ser oferecida — o mesmo que o `RecordTabPayment.php:68` já faz com ela.
- **Dinheiro posterior que fica de fora:** continua com `cash_session_id` nulo, sem erro e sem perda. Volta a ser oferecido
  quando o caixa aberto for um que a R6 aceitaria: um caixa nunca reaberto com data de referência ≤ data da comanda, ou o
  caixa daquela mesma data, reaberto.
- **Errata da R7:** necessária (seção 2). O AC44 também, e entra a D25.

**Limite que já existia e fica visível (para o dono, não decidido aqui).** Dinheiro recebido num dia em que não houve caixa
e que é anterior à `business_date` do caixa de hoje não é oferecido por caixa nenhum: a R7 já excluía "data anterior"
(AC44, `02-spec.md:135`; teste em `OCx/CashierUnassignedTest.php:111,132`). Com a regra antiga, reabrir um caixa mais velho
"varria" esse dinheiro para dentro dele, no dia errado; com a A, isso deixa de acontecer. Se o dono quiser um destino para
esse dinheiro (por exemplo, o caixa de hoje aceitar os dias sem caixa), é regra nova, fora desta tarefa.

## 2. Errata de `02-spec.md` (3 trocas)

**2.1 — linha 75 inteira** (começa com `- **R7 Fora do caixa (Fase B).**`). Trocar por:

```
- **R7 Fora do caixa (Fase B).** "Incluir no caixa" liga ao caixa aberto os pagamentos em dinheiro sem caixa que a R6 deixaria entrar nele: se o caixa nunca foi reaberto, os de comandas com data ≥ data de referência dele; se foi reaberto, só os de comandas com data **igual** à data de referência dele. O resumo `unassigned` mostra exatamente o que a inclusão ligaria. O pagamento de outra data continua sem caixa, sem erro, e só é oferecido a um caixa que a R6 aceitaria. A R6 decide na hora do registro; a R7 responde a mesma pergunta depois, para o dinheiro que ficou sem caixa, e a resposta é a mesma. **Errata de 31/12/2026, decidida pela rotina (revisável):** o texto anterior dizia "data ≥ data de referência" para qualquer caixa aberto, o que deixava um caixa reaberto de outro dia puxar o dinheiro dos dias seguintes, contra a R6 (D25; `09-decisao-r6-r7-t11b.md`).
```

**2.2 — linha 135 inteira** (começa com `- **AC44** `cashier/current` traz `unassigned``). Trocar por:

```
- **AC44** `cashier/current` traz `unassigned` (total e quantidade) dos pagamentos em dinheiro sem caixa de comandas com data ≥ `business_date` se o caixa aberto nunca foi reaberto, e com data **igual** a `business_date` se foi reaberto (R6, R7); `POST cashier/current/include-unassigned` liga esses mesmos pagamentos ao caixa aberto e devolve o resumo; repetir não muda nada; não pega Pix, cartão, data anterior, data posterior em caixa reaberto, nem outro tenant. Teste: `OCx/CashierUnassignedTest` › `test_unassigned_cash_is_reported`, `::test_include_attaches_once`, `::test_include_skips_other_methods_dates_and_tenants`, `::test_reopened_session_reports_only_the_cash_of_its_own_date`, `::test_reopened_session_includes_only_the_cash_of_its_own_date`. **Errata de 31/12/2026, decidida pela rotina (revisável):** entrou a condição do caixa reaberto e os dois últimos testes (T11b).
```

**2.3 — nova linha depois da linha 343** (a da D24, última da tabela de decisões). Acrescentar:

```
| D25 | "Fora do caixa" em caixa reaberto (R6 × R7) | O resumo e "Incluir no caixa" seguem a R6: caixa reaberto só alcança o dinheiro de comandas da própria data de referência; o nunca reaberto segue com data ≥. Decidida pela rotina em 31/12/2026, revisável | A R6 já recusa esse dinheiro no registro (`B/Orchestrator/Tab/Actions/RecordTabPayment.php:68`, AC38); sem isso o botão desfaria a R6 com um toque, o previsto do caixa antigo incharia (R2) e o aviso `reopenedWarning` ("As vendas de hoje não entram nele.") ficaria falso. Achado 2 de `07-revisao-tarefa-11.md` |
```

Não muda: R6, AC38, `reopenedWarning`, `unassigned.notice`, a tabela de custos (`02-spec.md:184`: a consulta do "fora do caixa"
continua uma só) e o contrato da API. A linha 162 fala em "data mínima" para `SummarizeUnassignedCashPayments` e
`AttachUnassignedCashPayments`: com a T11b as duas recebem também se a data é exata; ajuste opcional do texto, sem efeito em AC.

## 3. Trocas em `03-tarefas.md` (3)

**3.1 — inserir o bloco abaixo antes da linha 457** (`## T12 — Front da Fase B e fechamento`), com uma linha em branco depois:

```
## T11b — "Fora do caixa" respeita a R6 no caixa reaberto · ⏳ (backend, ~0,5 dia)
Tamanho P · complexidade baixa · depende de: T11 (✅ 31/12, `101f3b4`). Vem **antes da T12**. Não depende do dono: decisão **A** da rotina em 31/12/2026, revisável (`09-decisao-r6-r7-t11b.md`; D25 da spec).
**Da revisão da T11 (31/12), achado 2:** o "fora do caixa" usa `tabs.date >= business_date` também em caixa reaberto (`B/Sales/Support/UnassignedCashPayments.php:28`, chamado em `B/Orchestrator/Cashier/Actions/ShowCurrentCashier.php:53` e `IncludeUnassignedCashPayments.php:35`); num caixa reaberto de 20/12, "Incluir no caixa" puxa o dinheiro de 21/12 em diante. A R6 já recusa esse dinheiro no registro (`B/Orchestrator/Tab/Actions/RecordTabPayment.php:68`, AC38). O código seguiu o texto antigo da R7; a errata de 31/12 mudou o texto.
ACs (texto da spec, com a errata de 31/12):
- R7: "Incluir no caixa" liga ao caixa aberto os pagamentos em dinheiro sem caixa que a R6 deixaria entrar nele: se o caixa nunca foi reaberto, os de comandas com data ≥ data de referência dele; se foi reaberto, só os de comandas com data **igual** à data de referência dele. O resumo `unassigned` mostra exatamente o que a inclusão ligaria. O pagamento de outra data continua sem caixa, sem erro, e só é oferecido a um caixa que a R6 aceitaria.
- AC44: `cashier/current` traz `unassigned` (total e quantidade) dos pagamentos em dinheiro sem caixa de comandas com data ≥ `business_date` se o caixa aberto nunca foi reaberto, e com data **igual** a `business_date` se foi reaberto (R6, R7); `POST cashier/current/include-unassigned` liga esses mesmos pagamentos ao caixa aberto e devolve o resumo; repetir não muda nada; não pega Pix, cartão, data anterior, data posterior em caixa reaberto, nem outro tenant.
- AC24 e AC42 seguem verdes sem alterar teste: o número de consultas de `GET cashier/current` (9 com caixa aberto) e de `POST include-unassigned` (11) não muda, porque a condição troca só o operador da mesma consulta.

Arquivos:
- Editar: `B/Sales/Support/UnassignedCashPayments.php`, `B/Sales/Actions/SummarizeUnassignedCashPayments.php`, `B/Sales/Actions/AttachUnassignedCashPayments.php`, `B/Orchestrator/Cashier/Actions/ShowCurrentCashier.php`, `B/Orchestrator/Cashier/Actions/IncludeUnassignedCashPayments.php`, `OCx/CashierUnassignedTest.php`.
- Novos: nenhum. Sem migration, sem rota, sem Data nova, sem mudança no contrato da API.

Passos:
1. `UnassignedCashPayments::query` (`:20`) ganha um segundo parâmetro booleano (sugestão: `bool $onlyThatDate`): verdadeiro → `tabs.date = data`; falso → `tabs.date >= data` (a linha `:28` de hoje). Continua sendo o **único** lugar da condição, para o resumo e a ligação não divergirem (`:13-15`).
2. `SummarizeUnassignedCashPayments::handle` (`:13`) e `AttachUnassignedCashPayments::handle` (`:20`) recebem e repassam o mesmo booleano. `Sales` recebe um primitivo e **não importa `Cashier`** (`ArchitectureTest`).
3. `ShowCurrentCashier::unassignedOf` (`:47-56`) e `IncludeUnassignedCashPayments::handle` (`:34-35`) passam `$open->reopened_at !== null` (`B/Cashier/Data/CashSessionData.php:32`). É o mesmo predicado de `RecordTabPayment.php:68`; não usar o `TenantClock` nem `is_from_previous_day` para isto.
4. Atualizar os docblocks que dizem "on or after the business date" (`UnassignedCashPayments.php:13-14`, `ShowCurrentCashier.php:44`, `CashierUnassignedTest.php:26-27`) e acrescentar `'reopened' => bool` ao log `cashier_unassigned_cash_included` (`IncludeUnassignedCashPayments.php:37-42`).
5. Escrever os dois testes novos e **provar que caem**: desfazer a passagem do booleano em cada um dos dois chamadores (ou a condição em `UnassignedCashPayments`), rodar, anotar a falha em `06-gates-tarefa-11b.md`, refazer.

Não tocar: `B/Orchestrator/Tab/*` (o `RecordTabPayment` já aplica a R6; ADR 0005, itens 1 e 2), `B/Cashier/*`, `CloseTab`, `ReopenTab`, `CompleteAppointment`, `ReopenAppointment`, controller, rotas e Data de `Orchestrator/Cashier`, `Finance/*`, migrations, `frontend/`, e **nenhum assert existente** (os 5 testes atuais de `CashierUnassignedTest` usam caixa nunca reaberto e continuam verdes como estão; `test_unassigned_cash_is_reported`, `:45-70`, é o que guarda o `>=` do caixa nunca reaberto com a comanda de 27/12).
Testes exigidos (em `OCx/CashierUnassignedTest.php`, AAA; "hoje" do arquivo é 26/12, `:42`):
- `CashierUnassignedTest::test_reopened_session_reports_only_the_cash_of_its_own_date` — arranjo: caixa aberto com `business_date` 2026-12-20 e `reopened_at` preenchido; dinheiro sem caixa em comandas de 19/12 (900), 20/12 (3.000), 21/12 (1.500) e 26/12 (2.500). `GET cashier/current` → `unassigned` = `{total_in_cents: 3000, count: 1}`. **Tem de cair se a condição for removida** (com `>=` daria 7.000 e 3).
- `CashierUnassignedTest::test_reopened_session_includes_only_the_cash_of_its_own_date` — mesmo arranjo. `POST cashier/current/include-unassigned` → `session.cash_sales_in_cents` = 3.000, `unassigned` = `{0, 0}`, e as linhas ficam `[[900, null], [3000, id do caixa], [1500, null], [2500, null]]`. **Tem de cair se a condição for removida** (as de 21/12 e 26/12 ganhariam o id do caixa). São dois testes porque os dois chamadores passam o booleano separadamente: um só não pegaria o esquecimento no outro.
- Regressão: os 5 testes existentes do arquivo, `CashierCurrentTest`, `CashierIsolationTest`, `CashierPermissionTest`, `TabPaymentCashierTest` (AC38), `QueryBudgetTest` e `ArchitectureTest` verdes sem alteração.
- Não verificado: se o `cashSession()` de `OCx/../Concerns/CashierFixtures.php:14` aceita `reopened_at` em `$attributes` (depende do `fillable` de `CashSession`); se não aceitar, reabrir pela rota `POST cashier/sessions/{id}/reopen`, sem mudar o fixture dos outros testes.
Gates: G1, G2, G3 (n.a., sem frontend), G4 (n.a., sem dependência), G5 (os dois testes novos, com a prova de que caem), G6 (o isolamento por tenant já é provado por `test_include_skips_other_methods_dates_and_tenants` e `CashierIsolationTest`; a consulta não perde o `TenantScope`), G7 (`QueryBudgetTest` sem alteração; `cashier/current` segue em 9 e a inclusão em 11), G8 (n.a.), G9, G10.
Comandos: `cd backend && vendor/bin/pint --test && php artisan test --filter='CashierUnassignedTest|CashierCurrentTest|CashierIsolationTest|CashierPermissionTest|TabPaymentCashierTest|QueryBudgetTest|ArchitectureTest'`; pronto: comando de backend.
```

**3.2 — linha 458** (a segunda da T12, começa com `Tamanho M · complexidade média · depende de: T11;`): trocar `depende de: T11;` por
`depende de: T11b;` e acrescentar, logo abaixo, a linha:

```
**Da T11b (31/12, decisão A da rotina, revisável):** em caixa reaberto, `unassigned` traz só o dinheiro de comandas da própria data de referência do caixa (R6, R7 com errata). A tela não calcula nem filtra nada: mostra `unassigned.total_in_cents` e esconde o aviso com `unassigned.count` = 0. O `reopenedWarning` ("As vendas de hoje não entram nele.") fica como está na spec e os dois avisos podem aparecer juntos sem se contradizer. Não escrever texto que prometa incluir dinheiro de outros dias. Acrescentar o caso `CashierView.test.ts` › `a reopened session offers only what the API reports as outside` (caixa reaberto de outro dia com `unassigned.count` = 1: os dois avisos aparecem e o total é o da API).
```

**3.3 — tabela "AC → tarefa", linha 484**: na célula de `AC44`, trocar `T11, T12` por `T11, T11b, T12`.

## 4. Depois de colar
- `00-status.md`: o contador "12/15 tarefas" passa a ter 16 no total; a seção "Próximo passo" passa a apontar a T11b antes da T12 (não alterados aqui: o pedido foi de uma linha na seção do achado).
- A decisão `docs/decisoes/0015-caixa-diario.md` ganha o passo da T11b (fora de `docs/planos`, fica com o orquestrador).
