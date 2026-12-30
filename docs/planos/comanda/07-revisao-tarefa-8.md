# Revisão independente: 0012 T8 (front base e lista de comandas)

Data: 30/12. Gates G5, G6 e G10, sem participação na implementação. Base: `03-tarefas.md` (T8), `02-spec.md`, `.cursor/rules/`, mudança não commitada na árvore de trabalho.

## Veredito atual (ciclo 1): **APROVADA**

CRITICAL 0, IMPORTANTE 0, MENOR 2 em aberto (M4 e M5). Nenhum bloqueia a T8.

`F/` = `frontend/src/`.

## Ciclo 1: reconferência das correções

| Gate | Resultado | Motivo |
|---|---|---|
| G5 | ✅ | Os 4 itens atendidos. A largura do AC34 foi avaliada só pelo CSS e depende do smoke (passo 2) |
| G6 | ✅ | A troca de unidade está tratada na lista, na store e na "Nova venda", com teste. Textos no i18n |
| G10 | ✅ | Só entraram os arquivos autorizados; sem regressão encontrada |

**O que rodei:** `npx vitest run` em `Sales`, `Dashboard`, `Finance`, `Tenant` e `Cashier`: `34 passed (34)`, `256 passed (256)`. **O que não rodei:** suíte inteira, typecheck e build depois das correções (ficam com o verificador). Que cada teste cairia sem a correção vem da leitura; não alterei código para provar.

| # | Status | Como está agora | Teste, e por que cairia sem a correção |
|---|---|---|---|
| I1 | ✅ resolvido pelo CSS | `F/Domain/Sales/TabListView.vue:130` tem `grid-cols-1`. A coluna não cresce mais com o texto, e o `min-w-0` (:136) deixa o nome ser cortado | Não dá para medir em jsdom: smoke, passo 2 |
| I2 | ✅ resolvido | Contador `sends` (:27, :56). Sucesso, erro e destravamento só valem para o último envio (:61, :63, :65). A troca de unidade destrava o botão e limpa o erro (:72-74). Sair da tela invalida o envio (:78) | `TabListView.test.ts` › `is not locked nor shown an error by a new sale of the previous unit` (:159): sem a correção, o botão seguiria travado. `does not open the tab of a new sale answered after the screen is left` (:201): sem o :78, haveria navegação |
| I3 | ✅ resolvido | Os três casos pedidos existem | `reloads with the new unit when the unit changes` (:125) confere `X-Unit` 10, 10, 11, 11: sem o `watch`, a lista não recarrega. `drops the late list of the previous unit` (:141): sem o descarte, "Cliente Matriz" apareceria na unidade nova |
| M1 | ✅ resolvido | `clear()` em `tab.store.ts:32-37` descarta também o pedido no ar; chamado em `F/App.vue:95` e `F/Domain/Tenant/organization.store.ts:120` | `tab.store.test.ts` › `forgets the tabs when the unit changes` (:48) e `drops a load answered after the unit changes` (:65). A saída da conta ficou sem teste (M5) |
| M2 | ✅ resolvido | `tab.api.test.ts:36-70` compara o objeto inteiro, com valor diferente em cada campo de dinheiro da comanda e do item | `keeps every money value null for who may not see prices` (:73) cobre todos os campos de dinheiro |
| M3 | ✅ resolvido | Sem cliente, a segunda linha não traz o tipo (`TabListView.vue:45-52`) | `does not repeat the kind of a tab without a client` (:112) |
| M4 | Aberto | `F/router.ts:104`: a "Nova venda" continua gravando uma comanda real e abrindo a tela provisória | Cuidado de publicação: não publicar a T8 sem a T9 |

**Achado novo**

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M5 | MENOR | `F/App.vue:95` | Nenhum teste prova que a store é limpa quando a dona sai da conta: apagar a linha não derruba nada. | Um caso como `F/Domain/Cashier/__tests__/cashier.store.test.ts:56` (`is cleared when the user leaves`). Pode ir na T9, que edita a mesma store (`05-testing.md`). |

**Ordem na troca de unidade:** `organization.store.ts` limpa a store na mesma chamada que muda a unidade, e o `watch` da lista só roda depois. A limpeza não apaga a carga nova.

**Escopo:** os únicos arquivos a mais são `F/App.vue` e `F/Domain/Tenant/organization.store.ts`, autorizados pelo orquestrador, só com o necessário. Nada em `backend/`, `components/ui/`, `package.json` ou lock.

## Smoke G8 para o dono

Em 375 px e no desktop:

1. Como dona, abrir "Mais" e tocar em "Comandas": a tela abre e "Mais" fica marcado no menu.
2. Com uma comanda aberta de cliente com nome de 60 caracteres, olhar a lista em 375 px: o nome é cortado com reticências, o valor aparece inteiro e a página não rola para o lado.
3. Alternar entre "Abertas" e "Fechadas hoje": lista e total mudam. Com as abas vazias, aparece o texto de cada uma.
4. Tocar em "Nova venda": abre a tela provisória; ao voltar à lista, a comanda nova está em "Abertas".
5. Desligar a internet e reabrir a lista: aparece o erro; religar e tocar em "Tentar de novo".
6. Com duas unidades, trocar de unidade na lista: só aparecem as comandas da unidade escolhida.
7. Como barbeiro da equipe: "Comandas" não aparece em "Mais", e o endereço `/painel/comandas` volta ao painel.
8. No relatório de comissão, uma venda avulsa com serviço aparece como "Venda avulsa #número".

## Perguntas para o dono

Nenhuma.

---

## Primeira revisão (antes das correções): CORRIGIR

CRITICAL 0, IMPORTANTE 3, MENOR 4. As linhas citadas abaixo são as do código daquele momento.

| Gate | Resultado | Motivo |
|---|---|---|
| G5 | ❌ | 3 de 4 itens provados. O AC34 falha com nome de cliente longo (I1) |
| G6 | ❌ | i18n e permissões certos. A troca de unidade não tem teste e a "Nova venda" não a trata por inteiro (I2, I3) |
| G10 | ✅ | Escopo, pastas e padrão do projeto respeitados |

**O que rodei:** nada; a revisão foi por leitura. **O que só recebi:** typecheck, vitest (`1176 passed`), build e `npm audit`. **Não verificado:** nada foi aberto no navegador; I1 vem da leitura das classes CSS.

### ACs

| AC | Teste | O que prova | Antes | Ciclo 1 |
|---|---|---|---|---|
| AC31 | `F/Domain/Sales/__tests__/TabListView.test.ts` › `shows loading, empty, error and the list`, `switches between open and closed today`, `new sale opens the tab screen`; `tab.store.test.ts` › `loads open and closed tabs`; `tab.api.test.ts` › `maps the API payload to the model` | Os quatro estados na tela, a troca de aba com a lista e o total certos, um único `POST /sales/tabs` e a ida para `/painel/comandas/9` | ✅ | ✅ |
| AC34 (parte) | typecheck recebido; busca de texto solto em `F/Domain/Sales/*.vue`: nada | Os textos vêm de `pt-BR.ts`. A lista passava da largura em 375 px com nome longo (I1); corrigido, com smoke pendente | ❌ | ✅ |
| ACN12 | `F/Dashboard/__tests__/usePanelAccess.test.ts` › `shows the tabs entry only to the owner`; `F/Domain/Identity/__tests__/auth.guard.test.ts` › `sends a barber away from an owner-only screen and lets the owner in` | Item só para a dona; lista com `requiresOwner`; `:id` só com `requiresAuth`. O segundo teste, já existente, prova que a guarda obedece a esse `meta` | ✅ | ✅ |
| M4 da T6 | `commission.api.test.ts` › `maps a walk-in sale entry, without an appointment`; `CommissionView.test.ts` › `names a walk-in sale entry by its tab in the report` | Linha sem agendamento aparece como "Venda avulsa #8", sem "Atendimento #" | ✅ | ✅ |

**Total: antes 3 ✅ / 1 ❌; no ciclo 1, 4 ✅ / 0 ❌.**

### Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| I1 | IMPORTANTE | `F/Domain/Sales/TabListView.vue:123-124` | O `ul` é `grid` sem coluna definida e o `li` não tem `min-w-0`. O nome fica em uma linha só (`truncate`, :130), então a coluna cresce até caber o nome inteiro em vez de cortá-lo. O nome vai até 60 caracteres (`CreateAppointmentData.php:34`); em 375 px sobram cerca de 230 px para ele. Resultado: rolagem horizontal. | `grid-cols-1` no `ul` (usa `minmax(0, 1fr)`), como em `F/Domain/Settings/AccountDataCard.vue:85`. AC34. Conferir no navegador com nome de 60 caracteres. |
| I2 | IMPORTANTE | `TabListView.vue:49-63` | A "Nova venda" só confere a unidade no sucesso (:57). Se a dona troca de unidade com o pedido no ar: a recusa da unidade antiga aparece na nova (:59) e o botão da nova fica travado até a resposta antiga (:61). Além disso, se ela sair da tela antes da resposta, é levada à comanda mesmo assim (:57). | Contador de envio, como em `F/Domain/Cashier/CashierView.vue:88-99` e `:177-185`: a troca de unidade destrava o botão, e resposta antiga não mexe na tela. Ao desmontar, não navegar. |
| I3 | IMPORTANTE | `tab.store.test.ts`, `TabListView.test.ts` | Nenhum teste troca de unidade. Apagar o `watch` (`TabListView.vue:65-71`) ou o descarte da resposta atrasada (`tab.store.ts:22,27`) não derruba teste algum. | Três casos: a lista recarrega com o `X-Unit` novo; a resposta atrasada da unidade antiga é descartada; a "Nova venda" antiga não trava nem mostra erro na nova (I2). Modelos: `CashierHistoryView.test.ts:187` e `CashierView.test.ts:194`. Regra: leitura por tenant exige teste de isolamento (`base-linkcut.md:15`). |
| M1 | MENOR | `tab.store.ts:36`; `F/App.vue:86-93`; `F/Domain/Tenant/organization.store.ts:114-118` | A store não tem `clear()` e não é limpa ao sair nem ao trocar de unidade fora da lista. Nomes e valores ficam na memória até a próxima carga. Nada aparece na tela hoje, porque `load` esvazia antes de buscar (:17-18), mas a T9 vai ler a mesma store. | `clear()` que também descarta pedidos no ar, chamado nos dois lugares, como `cashier.store.ts:79-86`. Os dois arquivos estão fora da lista da T8: o orquestrador autoriza aqui ou põe na T9. |
| M2 | MENOR | `tab.api.test.ts:22-24` | O teste não confere `discount`, `subtotal`, `tip`, `list_price`, `closed_by` e outros. Trocar subtotal por gorjeta passaria. Só um valor é testado como `null`. | Comparar o objeto inteiro com `toEqual`, com valores diferentes em cada campo, e um caso com todo o dinheiro nulo (`05-testing.md`). |
| M3 | MENOR | `TabListView.vue:40-47` | Comanda sem cliente repete o texto: título "Venda avulsa" e, embaixo, "Venda avulsa · 30 de dez · 1 item". É o caso de toda "Nova venda", que não pede nome. | Sem cliente, tirar o tipo da segunda linha. |
| M4 | MENOR | `F/router.ts:104`; `TabPlaceholderView.vue` | A "Nova venda" grava uma comanda de verdade e abre uma tela "em construção". Até a T9 não há como usar nem descartar essa comanda pela interface. | Não publicar a T8 sem a T9. A tarefa permite a tela provisória; o cuidado é só com a publicação. |

### Pontos pedidos

- **Contrato da API:** `tab.api.ts:6-47` tem os mesmos campos de `TabData`, `TabItemData` e `TabPaymentData`, e os valores fechados de `tab.model.ts` batem com `backend/src/Domain/Sales/Enums/`. Todo campo `_in_cents` aceita `null`, como responde `RedactMoneyForStaff.php` (prova: `TabPermissionTest.php:129`). A lista usa `?status=open` e `?status=closed` sem data, e a API assume hoje (`ListTabs.php:73`).
- **Resposta atrasada na lista:** o código estava certo desde a primeira entrega; faltava o teste (I3).
- **Unidade do pedido:** fixada no envio (`F/http/client.ts:145`), então a "Nova venda" nunca é gravada na unidade errada.
- **Erros novos:** os cinco códigos batem com `backend/src/Domain/Sales/Exceptions/`. `PRODUCT_NOT_FOUND` já existia (`apiErrorCode.ts:43`).
- **Escopo:** nada em `backend/`, `components/ui/`, `DashboardView.vue` ou `TodayAgendaCard.vue`. Em `Finance/Commission`, só o que o M4 da T6 autoriza. `PanelNav.vue` é o complemento do orquestrador, com teste (`PanelNav.test.ts:103`). Nos testes antigos do menu, só o item novo entrou nas listas.
- **Padrão:** código em inglês, store e telas na pasta do domínio, só componentes existentes do DS.
