# Revisão independente: 0012 T9 (tela da comanda)

Data: 30/12. Gates G5, G6 e G10, sem participação na implementação e sem ler o relatório de quem implementou. Base: `03-tarefas.md` (T9, `:319-334`), `02-spec.md` (AC32, AC34, D11, D12), `CLAUDE.md`, `.cursor/rules/`, mudança **não commitada** na árvore de trabalho (`git status`: 5 arquivos novos, 5 editados, 1 apagado).

`F/` = `frontend/src/`, `B/` = `backend/src/Domain/`.

## Veredito final (depois do ciclo 1): **APROVADA**

Primeira revisão: CRITICAL 0 · IMPORTANTE 0 · MENOR 4 (nenhum bloqueava). **Ciclo 1: os quatro menores estão fechados**, com teste cada um; sobrou 1 MENOR novo, de qualidade de teste (N1), que não muda o comportamento. Ver a seção "Ciclo 1" no fim.

| Gate | Resultado | Motivo |
|---|---|---|
| G5 | ✅ | Os 10 testes exigidos pelo plano existem com o nome pedido, em AAA, e cada um prova comportamento observável na tela. Só a largura de 375 px do AC34 fica para o G8 |
| G6 | ✅ | Troca de unidade e saída da conta limpam `current` com teste; papel decidido só por `usePanelAccess().isOwner`; nenhum texto solto em português nos `.vue` novos |
| G10 | ✅ | Só os arquivos autorizados; fronteiras respeitadas; código em inglês; DS reusado sem componente novo; nenhuma regressão encontrada |

**O que rodei:** nada. Por restrição desta execução não rodei testes nem build; uso as saídas do verificador (G3 ✅: `vue-tsc --noEmit` exit 0, `npx vitest run` → 144 arquivos / 1199 testes, 0 falhas; build ✓). Toda afirmação abaixo vem da leitura do código, com `arquivo:linha`.

## G5 — ACs e testes exigidos

Arquivo de teste: `F/Domain/Sales/__tests__/TabView.test.ts` (daqui em diante `TabView.test.ts`). Todos os casos têm os comentários `// Arrange`, `// Act`, `// Assert` (padrão AAA de `.cursor/rules/05-testing.md`). As linhas abaixo são as da primeira revisão; depois do ciclo 1 os casos desceram (quatro testes novos entraram no meio) — as linhas novas estão na seção do ciclo 1.

| AC / teste exigido | Teste que prova | Onde | O que prova (observável) | |
|---|---|---|---|---|
| AC32 adicionar produto do catálogo | `TabView` › `adds a product and shows the total` | `TabView.test.ts:67-82` | Produto inativo fora do seletor (`:72`), escolha + "Adicionar produto" → linha "Pomada" na comanda, Total `R$ 30,00` no `MetricCard` e um `POST` com `{kind:'product',ref_id:4,quantity:1}` | ✅ |
| AC32 remover item | `removes an item` | `TabView.test.ts:84-96` | Lista fica com "Nenhum item na comanda.", Total `R$ 0,00` e um único `DELETE /sales/tabs/1/items/10` | ✅ |
| AC32 pagamento dinheiro/Pix + total e restante | `records a split payment and shows what is left` | `TabView.test.ts:112-129` | Dois pagamentos (`cash` 1000, `pix` 2500), Restante `R$ 20,00` e depois `-R$ 5,00` (D11: negativo não bloqueia, "Fechar comanda" segue habilitado, `:128`) | ✅ |
| AC32 cartão com bandeira e tipo | `card asks for brand and kind` | `TabView.test.ts:131-153` | Sem tipo/bandeira: dois erros na tela e **0** POSTs (`:143`); com Débito + Elo: `{method:'card',amount_in_cents:3000,card_kind:'debit',card_brand:'elo'}` e a linha "Cartão · Débito · Elo" | ✅ |
| AC32 fechar | `closes the tab and shows the summary` | `TabView.test.ts:155-169` | Depois do fechamento aparece "Comanda fechada", os itens, os pagamentos e os dois `MetricCard` | ✅ |
| AC32 erros da API traduzidos | `shows the translated API error` | `TabView.test.ts:171-182` | `TAB_EMPTY` 422 vira "Adicione pelo menos um item antes de fechar a comanda." em `role="alert"`, e o botão destrava | ✅ |
| AC32 erro de carga + repetir | `shows the translated error when the tab cannot be loaded, and retries` | `TabView.test.ts:184-201` | `TAB_NOT_FOUND` 404 → "Esta comanda não existe mais."; "Tentar de novo" recarrega e mostra o item | ✅ |
| D12 / comanda fechada sem edição | `closed tab has no edit controls` | `TabView.test.ts:203-218` | Em `closed` não há remover, `combobox`, `radio`, "Adicionar produto", "Registrar pagamento", "Fechar comanda" nem "Descartar comanda" — ou seja, nenhum pagamento em comanda fechada | ✅ |
| "Reabrir" só para a dona | `only the owner sees reopen` | `TabView.test.ts:220-233` | Barbeiro não vê "Reabrir comanda"; a dona reabre e a tela volta a oferecer "Fechar comanda" | ✅ |
| Item de serviço de agendamento sem remover | `does not offer to remove the service of an appointment` | `TabView.test.ts:98-110` | Com `booking_request_id`, "Corte" aparece sem botão de remover e o produto continua removível | ✅ |
| ACN9 descartar com confirmação | `owner discards an open tab after confirming` | `TabView.test.ts:235-256` | `confirm` falso → nenhum `DELETE`; verdadeiro → `DELETE /sales/tabs/1` e a rota vai para `/painel/comandas` | ✅ |
| ACN9 barbeiro não vê descartar | `team barber has no discard` | `TabView.test.ts:258-268` | Barbeiro vê "Fechar comanda" e não vê "Descartar comanda" | ✅ |
| M4 da T8 (usar e descartar a comanda de "Nova venda") | os dois acima + `adds a product...` sobre `emptyTab()` | `TabView.test.ts:16,67,235` | A comanda vazia recém-criada recebe produto, pagamento e pode ser descartada pela tela | ✅ |
| M5 da T8 (limpeza ao sair da conta) | `is cleared from the store when the user leaves` | `TabView.test.ts:308-322` | Com `App.vue` montado, `useAuthStore().forget()` zera `store.current` e `store.openTabs` (a linha provada é `F/App.vue:95`) | ✅ |
| Resposta atrasada (contador de envio) | `leaves the tab of the previous unit and drops its late answer`; `does not leave for the list when the discard is answered after the screen is left` | `TabView.test.ts:270-287`, `:289-306` | Troca de unidade com `close` no ar: vai para a lista, **sem** alerta e com `current` nulo; descarte respondido depois do `unmount` não navega | ✅ |
| AC34 (i18n) | grep nos 4 `.vue` novos: nenhuma literal em português fora de `t(...)`; chaves novas em `F/i18n/pt-BR.ts:544-590`; typecheck verde (G3) | — | Todo texto vem do i18n | ✅ |
| AC34 (375 px) | — | — | **Não provado**: sem navegador nesta execução (G8 `n.a.`). Na leitura não achei o padrão que gerou o I1 da T8: o `main` é `max-w-2xl px-4` (`TabView.vue:116`), as grades são `grid-cols-1` (`:145,159,175`), os textos longos têm `min-w-0`/`truncate`/`break-words` (`:127-131,180`, `TabItemRow.vue:14`) e os dois `MetricCard` ficam em `grid-cols-2` como no caixa (`F/Domain/Cashier/CashierView.vue:225-227`), cujo valor quebra linha em vez de estourar (`F/components/ui/MetricCard.vue:16`) | ⏳ G8 |

**Contagem: 17 ✅ / 0 ❌ / 1 pendente do G8** (a largura do AC34, que a própria spec manda provar pelo gate G8, `02-spec.md:83`).

## G6 — isolamento, segurança e i18n: ✅

- **Troca de unidade:** `F/Domain/Tenant/organization.store.ts:120` chama `useTabStore().clear()`, e o `clear()` agora derruba também a comanda da tela e o pedido no ar (`F/Domain/Sales/tab.store.ts:54-62`: `views++`, `current = null`). A tela ainda sai da comanda por conta própria (`TabView.vue:101-110`). Provado por `TabView.test.ts` › `leaves the tab of the previous unit and drops its late answer`.
- **Saída da conta:** `F/App.vue:95` + teste `is cleared from the store when the user leaves` (fecha o menor M5 da T8).
- **Papel:** só `usePanelAccess().isOwner` (`TabView.vue:14,24,119,194,198`); nenhum `user.role` nos arquivos da tarefa. A rota `:id` segue sem `requiresOwner` de propósito (`F/router.ts:100-105`), e quem decide de fato é a API (`B/Orchestrator/Tab/Actions/AssertCanManageTab.php:27-41`).
- **Barbeiro não alcança o que é da dona:** "Descartar" e "Reabrir" escondidos, e o backend recusa de qualquer forma — `DiscardTab.php:31-35` (`OwnerRequiredException`) e `AssertCanManageTab.php:33` para venda avulsa.
- **Valores de quem não vê preço:** `money()` (`TabView.vue:36`), `TabItemRow.vue:19` e, depois do ciclo 1, `ProductPicker.vue:20-22` tratam `null` com `sales.hiddenValue`.
- **i18n:** grep em `TabView.vue`, `TabItemRow.vue`, `TabPaymentForm.vue` e `ProductPicker.vue` por acentuação (`ã|õ|ç|á|é|í|ó|ú|â|ê|ô`) e por palavras sem acento (`nao`, `comanda`, `pagamento`, `produto`, `valor`, `cartao`…): **zero** ocorrências; só comentários em inglês. O provisório sumiu por inteiro: `grep -rn "TabPlaceholder|sales.placeholder|em construção" frontend/src` → nada; a rota aponta para `TabView.vue` (`F/router.ts:104`).

## G10 — revisão independente

**Conferido e correto**

- **Escopo:** `git status` lista só os arquivos da tarefa. Nada em `backend/`, `F/components/ui/`, `F/Dashboard/`, `F/Domain/Finance/`, `F/Domain/Catalog/` (os dois últimos só importados). Nenhuma dependência nova.
- **Fronteiras:** `Sales` do front importa `components/ui`, `Domain/Catalog` (leitura), `Domain/Tenant/organization.store` e `Dashboard/usePanelAccess` — os dois últimos com o mesmo padrão já aceito em `TabListView.vue:12,20`, e o `usePanelAccess` é o que o plano manda usar (`03-tarefas.md:329`). Nenhuma chamada a `Finance`.
- **Produtos sem duplicar a chamada:** `ProductPicker.vue:6` usa `fetchProducts()` de `F/Domain/Catalog/catalog.api.ts:43-46` (`GET /products`) e o tipo `CatalogProduct`; só os ativos entram no seletor (`ProductPicker.vue:34`), provado em `TabView.test.ts` › `adds a product and shows the total`. A rota é legível pela equipe (`B/Orchestrator/Catalog/Routes/api.php:9`, só `auth:api` + `tenant`).
- **DS:** `BaseCard`, `BaseButton`, `MetricCard`, `TextField`, `SelectField`, `ChoiceChips` e `utils/currency.ts`; nenhum arquivo novo em `components/ui`. As variantes usadas existem (`BaseButton.vue:6`).
- **Contrato da API:** `tab.api.ts:120-148` bate com as rotas (`B/Orchestrator/Tab/Routes/api.php:11-19`), inclusive o `DELETE /sales/tabs/{id}` do descarte. Campos de cartão só vão no método `card` (`tab.api.ts:134-141`), como a validação exige (`B/.../Data/RecordTabPaymentData.php:29-32`, `ProhibitedUnless`). O teto de `R$ 100.000,00` do formulário (`TabPaymentForm.vue:18`) é o mesmo do `Between(1, 10_000_000)`.
- **Concorrência da tela:** `act()` (`TabView.vue:75-88`) é uma ação por vez, com contador de envio como `TabListView.vue:27,56-78`; `onBeforeUnmount` invalida o envio (`:111`); a store tem o seu próprio contador (`tab.store.ts:17-22`) para não escrever a comanda de um pedido velho.
- **Erros:** sempre pelo `useApiErrors().messageKey` (`TabView.vue:55`), nunca lendo o envelope na tela; os códigos `TAB_*` já estão mapeados (`F/composables/useApiErrors.ts`).
- **Código em inglês**, comentários explicando o porquê, funções curtas; `window.confirm` é o padrão do projeto para confirmação destrutiva (`F/Domain/Catalog/ProductsPanelView.vue:162`, `F/Domain/Team/StaffAgendaView.vue:65`).

**Achados da primeira revisão**

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `F/Domain/Sales/ProductPicker.vue:23` (e `:30`) | O rótulo da opção formata `product.priceInCents` sem tratar nulo. Para o barbeiro sem `see_prices`, o middleware global apaga todo campo de dinheiro de **qualquer** resposta, `price_in_cents` incluído (`backend/app/Http/Middleware/RedactMoneyForStaff.php:118-127`, registrado em `backend/bootstrap/app.php:50`), e `formatBRL(null)` devolve "R$ 0,00" (`F/utils/currency.ts:4-6`). Esse barbeiro chega à tela (rota sem `requiresOwner`, `F/router.ts:100-105`) e pode somar produto na comanda do próprio atendimento (`AssertCanManageTab.php:27-41`). Resultado: todo produto aparece valendo R$ 0,00, enquanto o resto da tela mostra "—". | Espelhar o `money()` de `TabView.vue:36`: sem preço, usar `sales.hiddenValue` (ou só o nome). Regra: a tela nunca inventa valor de dinheiro (decisão 0001 P3, a mesma que criou o middleware). |
| M2 | MENOR | `F/Domain/Sales/TabView.vue:107` | Na troca de unidade a tela manda todo mundo para `{ name: 'tabs' }`, que é só da dona (`F/router.ts:94-99`); o barbeiro é jogado de lá para `/painel` pela guarda (`F/Domain/Identity/auth.guard.ts:48`), em dois saltos. | Usar o mesmo destino do botão de voltar (`TabView.vue:119`): `isOwner ? { name: 'tabs' } : '/painel'`. |
| M3 | MENOR | `F/Domain/Sales/tab.store.ts:34` | `discard` só repassa a chamada: a comanda descartada (com o nome do cliente) fica em `current` até o próximo `loadTab` ou `clear`. Hoje não aparece em tela porque `loadTab` zera antes de buscar (`:25-28`), mas é estado de um registro que não existe mais. | Depois do sucesso, zerar `current`, como faz o `clear()` (`:54-62`). |
| M4 | MENOR | `F/Domain/Sales/ProductPicker.vue:45-50` | Não há estado de carregando: enquanto `LoadStatus.Loading`, nenhum dos três ramos casa e o cartão de itens fica sem controle nenhum nem aviso. A spec pede carregando, vazio e erro (`02-spec.md:158`); vazio e erro existem. | Um esqueleto ou o `SelectField` desabilitado enquanto carrega. |

**Observações (não são achados)**

- `sales.tab.quantity` e o `v-if="item.quantity > 1"` (`TabItemRow.vue:15`) são hoje código morto: a tela sempre manda `quantity: 1` (`tab.api.ts:129`) e não há controle de quantidade. Nenhum teste passa por aí. Fica como defesa para dados da API; se não for usado na F3, pode sair.
- Não há como remover um pagamento pela tela, embora a API tenha a rota. O AC32 só pede remover **item**, então está dentro do recorte.
- `TabView` carrega a comanda no `onMounted` e de novo quando `activeUnitId` sai de `null` (`:101-112`). É o mesmo padrão já aceito em `TabListView.vue:69-79`, e o contador de envio descarta a resposta velha; só custa um GET a mais na primeira visita de uma sessão sem unidade guardada.
- `fakeSalesApi.ts:48-100` virou um fake com estado (recalcula total e pago a cada mudança): é o que deixa os testes provarem total e restante de verdade, em vez de mock de tudo.

## O que não deu para provar sem navegador (G8)

1. 375 px e desktop: comanda com 1 serviço + 2 produtos, nome de cliente longo e Total de R$ 100.000,00 — conferir que nada rola para o lado e que os dois `MetricCard` cabem lado a lado.
2. Fluxo completo da dona: "Nova venda" → 2 produtos → pagamento dividido (dinheiro + cartão com bandeira) → "Fechar comanda" → a venda aparece no histórico.
3. Descartar uma venda vazia: a confirmação do navegador aparece, "Cancelar" não apaga nada e "OK" volta para a lista sem a comanda.
4. Barbeiro da equipe na comanda do próprio atendimento: sem "Descartar" e sem "Reabrir"; conferir de passagem que o seletor de produto mostra "—" no lugar do preço (correção M1).
5. Comanda fechada: resumo sem nenhum controle de edição e "Reabrir" só para a dona.

## Perguntas para o dono

Nenhuma.

---

## Ciclo 1 — correção dos menores

Reconferência por leitura dos arquivos atuais (ainda não commitados). Não rodei a suíte; o G3 pós-correção é do verificador.

| # | Status | Como está agora | Teste, e por que cairia sem a correção |
|---|---|---|---|
| M1 | **fechado** | `F/Domain/Sales/ProductPicker.vue:20-22` ganhou `priceOf()`, que devolve `t('sales.hiddenValue')` quando `priceInCents` é nulo, e o rótulo passou a usá-lo (`:27`) | `TabView.test.ts:84-95` › `shows a hidden price, not zero, to who may not see prices`: produto com `price_in_cents: null` para um `barber`, e a opção tem de ser exatamente `Pomada · —` (`:94`). Sem a correção viria `Pomada · R$ 0,00` (`F/utils/currency.ts:4-6`) |
| M2 | **fechado** | `F/Domain/Sales/TabView.vue:107`: `router.replace(isOwner.value ? { name: 'tabs' } : '/painel')` — o barbeiro não passa mais pela rota da dona | `TabView.test.ts:323-333` › `sends a team barber to the panel when the unit changes`. **Ressalva N1 abaixo:** esse teste não distingue a correção |
| M3 | **fechado** | `F/Domain/Sales/tab.store.ts:34-37`: `discard` virou `async`, aguarda a API e zera `current` quando é a comanda da tela (`if (current.value?.id === tabId)`) | `TabView.test.ts:335-347` › `forgets the discarded tab in the store`: carrega a comanda, descarta e exige `current === null`. Sem a linha nova, `current` seguiria com a comanda apagada |
| M4 | **fechado** | `F/Domain/Sales/ProductPicker.vue:65-68`: ramo `v-else` com `role="status"`, `aria-busy`, texto só para leitor de tela (`sales.tab.loadingProducts`, `F/i18n/pt-BR.ts:564`) e esqueleto animado | `TabView.test.ts:97-116` › `shows that the products are loading`: segura o `GET /products`, exige o `status` com "Carregando os produtos" e **nenhum** `combobox`; depois de liberar, o `combobox` aparece e o `status` some. Sem o ramo novo não haveria `role="status"` (o da comanda já saiu da tela, porque `renderTab` espera o "Total") |

**Qualidade dos quatro testes novos:** nomes em inglês, `// Arrange / Act / Assert` nos quatro, e todos olham para o que o usuário vê (texto da opção, presença do `combobox`, `role="status"`) ou para o estado público da store — nenhum espia estado interno do componente nem mocka o que está sendo testado. Três dos quatro cairiam sem a correção; a exceção é o N1.

**Defeito novo trazido pela correção**

| # | Sev. | Onde | O que está | O que deveria |
|---|---|---|---|---|
| N1 | MENOR | `F/Domain/Sales/__tests__/TabView.test.ts:332` | O teste de M2 só confere o endereço final (`fullPath === '/painel'`). Com o código **antigo** o barbeiro também terminava em `/painel`, porque a guarda devolve `HOME_AFTER_LOGIN = '/painel'` para a rota da dona (`F/Domain/Identity/auth.guard.ts:14,48`): apagar a correção de `TabView.vue:107` não derruba o teste. | Provar o salto único: `expect(router.currentRoute.value.redirectedFrom).toBeUndefined()` (com o código antigo seria o registro `/painel/comandas`), ou espiar `router.replace` e conferir o argumento. Regra: o teste tem de cair sem a correção (`.cursor/rules/05-testing.md`). |

**Sem quebra encontrada nas correções**

- O `=== null` de `ProductPicker.vue:21` sobre um campo tipado `number` (`F/Domain/Catalog/catalog.model.ts:7`) **não** quebra o `vue-tsc`: comparação com `null`/`undefined` é sempre permitida pelo compilador. O tipo é que segue mentindo (`catalog.api.ts:10-14` declara `price_in_cents: number`), e consertá-lo exige uma tarefa autorizada a tocar `Domain/Catalog` — fica a nota para quando isso acontecer; a defesa no consumidor é o certo agora.
- `discard` não incrementa `views` (`tab.store.ts:34-37`), mas o `act()` da tela só deixa uma ação por vez (`TabView.vue:76`), então não há resposta no ar capaz de reescrever `current` depois do descarte.
- Os dois `role="status"` (comanda, `TabView.vue:140`, e produtos, `ProductPicker.vue:65`) nunca convivem: o seletor só existe com a comanda já carregada; os `getByRole('status')` dos testes seguem únicos.
- `TabView.vue`, `TabItemRow.vue` e `TabPaymentForm.vue` continuam com 203, 33 e 82 linhas; a correção mexeu em uma linha do primeiro. Nenhum acento em nenhum dos quatro `.vue` — a chave nova entrou no i18n (`F/i18n/pt-BR.ts:564`) e é usada por `t(...)`.

**Veredito final da T9: APROVADA.** CRITICAL 0 · IMPORTANTE 0 · MENOR 1 em aberto (N1, só o teste). Pendência que não é da tarefa: o smoke do G8 (lista acima), que o dono ainda precisa rodar antes de publicar a F2.
