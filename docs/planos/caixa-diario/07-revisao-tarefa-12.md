# Revisão da T12 — Front da Fase B (31/12)

Revisão independente (G5, G6, G10) feita sobre o diff não commitado (11 arquivos, todos em `frontend/src/`), o código vizinho e os testes. **Sem o relato de quem implementou** (`06-gates-tarefa-12.md` existe, não rastreado, e **não foi lido** de propósito) e sem a opinião do orquestrador.

**Testes executados:** `cd frontend && npx vitest run src/Domain/Cashier src/Domain/Sales` → **12 arquivos, 120 testes, todos verdes** (7,94 s). Além disso, cada linha nova de produção foi **desfeita numa cópia fora do repositório** (`/tmp/claude-0/-home-user-linkcut/5b8db4bc-2e6d-5caf-afb6-a53929a30bc4/scratchpad/fe`, cópia de `frontend/` com `node_modules` ligado por symlink) para medir se o teste cai. O repositório não foi alterado em momento nenhum; nenhum comando git de escrita foi usado.

**Arquivos tocados** (`git status --short`): exatamente os 11 previstos em `03-tarefas.md` (T12) — `CashierView.vue`, `CashSessionView.vue`, `cashier.model.ts`, `cashier.api.ts`, `cashier.store.ts`, `__tests__/fakeCashierApi.ts`, `__tests__/CashierView.test.ts`, `__tests__/CashSessionView.test.ts`, `Sales/TabView.vue`, `Sales/__tests__/TabView.test.ts`, `i18n/pt-BR.ts`. `git diff --stat -- backend/` vazio; `components/ui/*` intocado. Fora do código, dois não rastreados em `docs/`: `06-gates-tarefa-12.md` (pedido pela tarefa) e `docs/planos/pagamento-de-comissao/` (documentos de outro módulo, nada de código — fora deste recorte, só registrado aqui).

## 1. Parecer

**APROVADA COM MENORES** — os três ACs estão provados por teste que cai quando a linha de produção é desfeita, nenhuma asserção existente foi removida ou afrouxada, a tela não calcula nem filtra nada do "fora do caixa" (D25 respeitada) e o nome do cliente só é exibido, nunca guardado. **Ficam 2 IMPORTANTES de texto/condição** (itens I1 e I2), ambos de uma linha, que a rotina precisa **corrigir ou registrar como decisão** antes de fechar a Fase B: os dois aparecem exatamente no momento do fechamento, que é onde o dinheiro é conferido. Não bloqueiam o merge: nenhum dado fica errado e os dois são reversíveis pela própria dona (desistir do fechamento).

## 2. Bloqueantes

Nenhum.

## 3. Importantes

**I1 — `noCashSalesHint` e o aviso novo lado a lado se desmentem.** `frontend/src/Domain/Cashier/CashierView.vue:254` mostra `cashier.noCashSalesHint` quando `cashSalesInCents === 0`, e `:258` mostra o aviso novo quando `unassigned.count > 0`. Com `cash_sales` = 0 **e** dinheiro fora do caixa — que é o arranjo do próprio teste `CashierView.test.ts:178-195` (`sessionBody()` tem `cash_sales_in_cents: 0` e o teste passa `count: 2`) — a dona lê, um embaixo do outro:

> "Nenhuma venda em dinheiro foi registrada em comanda neste caixa. Se você recebeu dinheiro, a diferença do fechamento vai incluir esse valor." (`i18n/pt-BR.ts:449-450`)
> "Há R$ 45,00 em dinheiro de comandas fora do caixa." + "Incluir no caixa" (`i18n/pt-BR.ts:454-455`)

São duas frases que se anulam para quem lê rápido: a primeira diz que **nenhuma** venda em dinheiro foi registrada **em comanda**, a segunda diz que há R$ 45,00 **de comandas**; e a primeira promete que "a diferença do fechamento vai incluir esse valor" justamente quando existe um botão ao lado para que ela **não** inclua. O que devia ser: a nota da T11b (`03-tarefas.md`, seção T12) autoriza a convivência do aviso novo **com o `reopenedWarning`**, não com o `noCashSalesHint`; e o texto que a spec escreveu para a chave (`02-spec.md:277`: "{amount} em dinheiro recebido fora do caixa.") evita de propósito dizer "de comandas". Proposta (não editada): ou esconder o `noCashSalesHint` enquanto houver dinheiro fora (`v-if="store.session.cashSalesInCents === 0 && store.unassigned.count === 0 && !isClosing"` em `:254`), ou voltar ao texto da spec em `i18n/pt-BR.ts:454`. Nenhum teste cobre a combinação: o único arranjo que a produz (`CashierView.test.ts:180`) não assere nada sobre os dois textos juntos.

**I2 — No fechamento o aviso e o botão somem, e nada no lugar deles fala do dinheiro de fora.** `CashierView.vue:258` traz `&& !isClosing`: ao tocar "Fechar caixa" o aviso **e** o botão desaparecem. O `noCashSalesHint` não desaparece — ele migra para dentro do formulário (`CashierCloseForm.vue:124`); o aviso do "fora do caixa" não tem equivalente lá. Efeito para a dona: o dinheiro de fora **está fisicamente na gaveta** (foi recebido em comanda), entra no "Dinheiro contado" e **não** entra no previsto (R2, `02-spec.md:71`), então o fechamento acusa "Sobra de R$ 45,00" (R3, `:72`) sem explicação na tela e sem como incluir — ela precisa adivinhar que deve "Desistir", incluir e fechar de novo. O que devia ser: o item 12 do escopo (`02-spec.md:52`) e a R7 (`:75`) existem para que esse dinheiro entre "com um toque"; esconder o toque na hora de contar a gaveta é o oposto. Correção possível fora do recorte: mostrar o aviso (sem botão) dentro do `CashierCloseForm.vue`, que **não está** na lista de arquivos permitidos da T12 (`03-tarefas.md`, "Arquivos") — por isso aqui vai como decisão a tomar, não como conserto imediato. Alternativa dentro do recorte: tirar o `&& !isClosing` de `CashierView.vue:258` e deixar o aviso visível (com ou sem o botão) durante o fechamento.

## 4. Menores

1. **Chave e texto divergem da tabela da spec.** `i18n/pt-BR.ts:454` usa `cashier.unassigned.warning` = "Há {amount} em dinheiro de comandas fora do caixa."; `02-spec.md:277` prescreve `unassigned.notice` = "{amount} em dinheiro recebido fora do caixa." O AC46 continua satisfeito (aviso com "fora do caixa", o total e "Incluir no caixa"), mas a tabela de textos do plano ficou desatualizada: alinhar a chave/texto ou registrar a mudança na errata.
2. **`cashier.sales.*` são textos que a spec nunca escreveu** (`i18n/pt-BR.ts:461-465`: "Vendas em dinheiro", "Nenhuma venda em dinheiro neste caixa.", "Comanda nº {number} · {time}", "Cliente não informado"). É o buraco já conhecido (`03-tarefas.md`, "Achados", item 8: "não há AC de tela ... para a lista de vendas no detalhe"). Tom e nomes batem com as chaves irmãs; falta só registrar como decidido pela rotina.
3. **Formatador de hora dentro do componente e no fuso do aparelho.** `CashSessionView.vue:37-38` cria `new Intl.DateTimeFormat('pt-BR', { hour, minute })` e formata `new Date(payment.paidAt)`. Dois desvios de padrão: (a) todo formato de data do projeto mora em `utils/date.ts:31-62`, com `locale = 'pt-BR'` como parâmetro, não com a locale fixa no componente; (b) o resto do projeto recebe horas **já no fuso da unidade** como "HH:mm" (`Domain/Schedule/agendaGrid.model.ts:3`, `Domain/Client/client.model.ts:52`), enquanto aqui o backend manda um instante ISO (`backend/src/Domain/Sales/Actions/ListCashPaymentsBySession.php:40`, `toIso8601String`) e a tela o converte no fuso do aparelho — o front nem sequer mapeia o `timezone` do tenant (`grep -rn timezone src/Domain/Tenant src/Domain/Settings` → nada). Num aparelho em fuso diferente da unidade (marca com filial em Manaus, dona viajando) a hora sai deslocada ao lado de uma `business_date` que veio da unidade. O projeto já assume "o celular está onde fica a barbearia" (`utils/calendar.ts:3`), e o teste foi escrito de propósito independente de fuso (`CashSessionView.test.ts:91-93`), então **nenhum teste pode pegar esse deslocamento**. Fica como limite conhecido.
4. **`cashPayments` nulo é mostrado como "nenhuma venda".** `CashSessionView.vue:203` e `:212-214`: `null` ("não veio na resposta") e `[]` ("não houve venda") caem no mesmo texto. Hoje não acontece nessa rota (o detalhe sempre preenche a lista: `ShowCashSessionDetail.php:23`, `PresentCashierSession.php:98`), e o `null` **não quebra a tela** — é o valor padrão de `fakeCashierApi.ts:45`, logo todos os outros 6 testes do arquivo renderizam com `null`. Só não existe asserção com essa intenção.
5. **Fidelidade do fake nas listas.** `fakeCashierApi.ts:212` zera `movements` nos itens do histórico, mas deixa `cash_payments` como veio; a API real zera os dois fora do detalhe. Nenhum teste depende disso hoje (o padrão já é `null`).
6. **Tipo inline no corpo da API.** `cashier.api.ts:93` declara `unassigned: { total_in_cents: number; count: number }` no meio do `CashierBody`, enquanto todo bloco irmão tem a própria interface `*Body` (`CashPaymentBody`, `:57`). Cosmético.
7. **`cashier.api.test.ts` não foi estendido.** O mapeamento novo (`unassigned` → camelCase, `cash_payments` → `cashPayments`) é exercido de verdade pelas telas (que passam pelo mapeador real via fake `fetch`), mas o arquivo de teste da API (`__tests__/cashier.api.test.ts:13-25`) continua sem citar os dois campos.
8. **`clear()` não tem teste para o campo novo.** Desfazendo `cashier.store.ts:89` (`unassigned.value = { totalInCents: 0, count: 0 }`), os **77 testes de `src/Domain/Cashier` seguem verdes** (medido na cópia). Não há vazamento observável hoje: depois do `clear` o status é Idle/Loading e a tela mostra o esqueleto (`CashierView.vue:223-226`), e `apply` sobrescreve o campo (`cashier.store.ts:38`); mas, para esse campo, a garantia de troca de unidade (D22/AC34) está provada só por construção.
9. **Fallback só para `null`.** `CashSessionView.vue:206` usa `?? t('cashier.sales.noClient')`: um `client_name` vazio (`''`) renderia uma linha em branco. Impossível pelo backend atual (`ListCashPaymentsBySession.php:40` devolve `null` ou o nome).

## 5. AC por AC

| AC | Produção | Teste que prova | Veredito |
|---|---|---|---|
| **AC46**, parte da tela do caixa ("aviso 'fora do caixa' com o total e 'Incluir no caixa'" com `count > 0`) | `frontend/src/Domain/Cashier/CashierView.vue:258` (condição `store.unassigned.count > 0`), `:260` (total **da API**, `store.unassigned.totalInCents`), `:262-264` (botão) | `CashierView.test.ts:178-195` › `includes the cash received outside the session` (aviso com `money(4_500)`, `:183`); `:221-228` › `offers no inclusion when no cash is outside the session` (some com `count` = 0); `:230-250` › `a reopened session offers only what the API reports as outside` (`cash_sales` = 2.000 e `unassigned` = 1.700: o total exibido é 1.700) | ✅ |
| **AC46**, parte da comanda (`CASH_SESSION_CLOSED` traduzido **com a data**) | `Domain/Sales/TabView.vue:25` (`businessDate` do `useApiErrors`), `:55-59` (`errorText` passa `{ date: formatDayMonth(fromIsoDate(date)) }`) | `Sales/__tests__/TabView.test.ts:218-229` › `shows the closed cash session error with its date`, com a frase **inteira e exata** ("Esse dinheiro está no caixa de 26 de dez, que já foi fechado. Reabra esse caixa primeiro.") | ✅ |
| **AC44**, parte de tela (POST liga e devolve o resumo; repetir não muda nada) | `cashier.api.ts:189-193` (`POST /cashier/current/include-unassigned`), `cashier.store.ts:64` + `:54-58` + `:38` (a resposta vira o estado da tela), `CashierView.vue:136-143` (um envio por vez e foco) | `CashierView.test.ts:193` (exatamente um `POST` nessa rota), `:191-192` (previsto 14.500 e "Vendas em dinheiro registradas" 4.500 vindos da resposta), `:189-190` (aviso e botão somem), `:197-219` › `sends the inclusion only once while it is on its way` | ✅ (ver ressalva abaixo) |
| **AC45**, parte de tela (comanda, cliente, valor, hora) | `CashSessionView.vue:201-215`: cliente `:206` (com `?? noClient`), comanda **e** hora `:207`, valor `:209` | `CashSessionView.test.ts:90-105` › `lists the cash sales`: 1ª linha "Ana", "Comanda nº 12 · 14:30", `money(2_000)`; 2ª "Cliente não informado", "Comanda nº 11 · 09:05", `money(500)`, isoladas por `within(section)` | ✅ |

Ressalva do AC44: "repetir não muda nada" **não é exercível pela tela** — com `count` = 0 o botão deixa de existir (`CashierView.vue:258`, provado em `CashierView.test.ts:190`), então não há segundo toque possível depois do sucesso. O duplo toque *durante* o envio está provado (`:197-219`). A idempotência em si é do backend (AC44, `CashierUnassignedTest::test_include_attaches_once`).

Pontos específicos pedidos na revisão:
- **Total é o da API, não recalculado nem confundido com `cashSalesInCents`:** provado por mutação (ver §6, M2) — trocar `store.unassigned.totalInCents` por `store.session.cashSalesInCents` derruba 2 testes, porque `:230-250` arranja `cash_sales` = 2.000 ≠ `unassigned` = 1.700 de propósito.
- **A tela não filtra nem calcula nada (D25):** `grep -rn "unassigned" frontend/src` dá só mapeamento (`cashier.api.ts:155`), estado (`cashier.store.ts:27,38,89`) e leitura (`CashierView.vue:258,260`). Nenhuma condição sobre `business_date`, `reopened_at` ou data de comanda; nenhum texto novo promete incluir dinheiro de outros dias (`i18n/pt-BR.ts:454` fala só em "fora do caixa"). O `reopenedWarning` continua intocado.
- **`cash_payments` nulo em `cashier/current` e nas listas:** `cashier.api.ts:148` (`?? null`) e `fakeCashierApi.ts:45` (padrão `null`); `CashierView.vue` e `CashierHistoryView.vue` nem leem o campo (`grep`), e os 26 testes da tela do caixa rodam com `null`. Ver menor 4 para o detalhe.

## 6. Veredito sobre os testes (o item mais importante)

Nenhum dos 5 casos novos passa por acidente. Cada linha de produção foi desfeita numa cópia fora do repositório e o teste **caiu**:

| # | Mutação (na cópia) | O que caiu |
|---|---|---|
| M1 | `CashierView.vue:258` → `v-if="!isClosing"` (sem a condição `count > 0`) | 3 testes: `includes the cash received outside the session`, `sends the inclusion only once…`, `offers no inclusion when no cash is outside the session` |
| M2 | `CashierView.vue:260` → `formatBRL(store.session.cashSalesInCents)` | 2 testes: `includes the cash received…`, `a reopened session offers only what the API reports as outside` |
| M3 | `CashierView.vue:262` sem `:disabled="isSending"` | `sends the inclusion only once while it is on its way` |
| M4 | `CashierView.vue:137` sem `if (isSending.value) return` | `sends the inclusion only once while it is on its way` (o `fireEvent.click` do testing-library despacha o evento mesmo no botão desabilitado: **as duas** proteções do duplo toque estão provadas, não só o atributo) |
| M5 | `CashSessionView.vue:207` → `time: payment.paidAt` (ISO cru) | `lists the cash sales` |
| M6 | `CashSessionView.vue:206` → `{{ payment.clientName }}` (sem o fallback) | `lists the cash sales` |
| M7 | `TabView.vue:56-59` → `t(\`errors.api.${messageKey(caught)}\`)` (sem a data) | `shows the closed cash session error with its date` — recebido "Esse dinheiro está no caixa de **,** que já foi fechado." |
| M8 | `CashierView.vue:139-142` sem o `nextTick` + devolução de foco | `includes the cash received outside the session` |
| M9 | `cashier.store.ts:89` sem o reset de `unassigned` no `clear` | **nada cai** (77 verdes) → menor 8 |

Observações sobre a força das asserções:
- Nenhuma asserção grande demais: `TabView.test.ts:227-229` e `CashSessionView.test.ts:101-103` comparam a frase inteira ou trechos com o valor formatado, não um `toContain` de ISO cru; a hora é comparada como "14:30"/"09:05" (M5 prova).
- `CashSessionView.test.ts:99-100` isola a seção por `getByRole('region', { name: 'Vendas em dinheiro' })` + `within`, então os `listitem` da lista de movimentos não podem satisfazer o teste por acidente (o `PAST` tem 1 movimento, `:20`).
- `CashierView.test.ts:183` usa `getByText(/fora do caixa/)` — não casa com `noCashSalesHint` nem com `reopenedWarning`, que não contêm essa expressão; o total é verificado dentro do mesmo elemento.
- **Único ponto fraco:** nenhum teste separa `count` de `total_in_cents` como condição do aviso. Com `v-if="store.unassigned.totalInCents > 0 && !isClosing"` os 120 testes continuariam verdes, porque não existe arranjo `count > 0` com total 0 (nem a API o produz). O AC46 fala em `count`; a produção usa `count`. Se a rotina quiser a prova literal, basta um caso com `unassigned: { total_in_cents: 0, count: 1 }` exigindo o aviso.
- **Nenhuma asserção existente foi removida ou afrouxada** (diff lido linha a linha): `CashSessionView.test.ts` mudou **só** o import (`within`) mais os 2 casos novos; `CashierView.test.ts` só acrescenta 4 casos; `TabView.test.ts` só acrescenta 1; `fakeCashierApi.ts` acrescenta `cash_payments: null` (`:45`), o `unassigned` padrão (`:51-52`) e a rota nova (`:189-199`), sem tirar nada. O `unassigned` entra **antes** do `...overrides` (`:52`), então os testes podem sobrescrevê-lo.
- A rota falsa (`fakeCashierApi.ts:189-199`) é fiel ao contrato: soma o total em `cash_sales_in_cents` e em `expected_in_cents`, zera `unassigned`, e devolve `CASH_SESSION_NOT_OPEN` sem caixa aberto.

## 7. G6 — padrão do projeto e i18n

- **Nenhum texto fixo nos componentes:** todo texto novo passa por `t()` (`CashierView.vue:260,263`; `CashSessionView.vue:202,206,207,213`). Chaves novas no bloco `cashier.*` certo e na ordem dos irmãos (`i18n/pt-BR.ts:453-456` logo depois de `reopenedWarning`; `:461-466` ao lado de `movements`). Ver menores 1 e 2 para a divergência com a tabela da spec.
- **Código em inglês** (regra 1 do `CLAUDE.md`): `includeUnassigned`, `CashPayment`, `UnassignedCash`, `toCashPayment`, `timeOf`, `cashPayments` — nada em português fora do i18n. Comentários em inglês, no tom dos vizinhos (`CashierView.vue:141`, `cashier.model.ts:29,38,67`, `cashier.api.ts:189`).
- **Markup e acessibilidade iguais aos vizinhos:** o aviso usa `bg-raised` + `ring-1 ring-line` com `role="status"` no `<p>`, exatamente como o `dayWarning` (`CashierView.vue:229` vs `:258-261`), como manda `02-spec.md:230` ("aviso em `bg-raised` + `ring-line` com `role="status"`; não usar `danger`"); o botão é `BaseButton variant="secondary" size="lg" block :disabled="isSending"`, igual ao "Fechar caixa" (`:270`); o foco volta para o título "Movimentos" quando o aviso some (`:140-142`), mesmo tratamento de `removeMovement` (`:131-133`), provado por M8. A seção nova do detalhe copia a de movimentos (`CashSessionView.vue:189-199` vs `:201-215`), com `aria-labelledby` apontando para o `h2`.
- **Fronteiras no front:** `Cashier` não importa `Sales` e `Sales` não importa `Cashier` em produção (`grep -rn "Domain/Cashier" src/Domain/Sales` só acha `useTwoUnits` em 3 **testes**, uso que já existia). `TabView.vue` lê a data do erro pelo composable compartilhado (`useApiErrors.businessDate`, `:106-110`), nunca desembrulhando o envelope dentro do componente — é o padrão que o próprio `CashierView.vue:70-73` já usa.
- **DS intocado:** `components/ui/*` não aparece no `git status`; nenhum componente novo.

## 8. G10 — isolamento, segurança, LGPD, efeitos fora do recorte

- **Troca de unidade e logout:** `cashier.store.ts:83-91` (`clear`) zera `unassigned` junto com o resto, e é chamado tanto na troca de unidade (`Domain/Tenant/organization.store.ts:119`) quanto na saída da conta (`App.vue:94`, dentro do `watch(() => authStore.user)` que limpa 7 stores). O descarte de resposta atrasada continua pelos contadores `clears`/`loads` (`:43-47,55-57`), que o `includeUnassigned` herda por usar `applyAnswer` (`:64`). Nada de outra unidade sobrevive visível: depois do `clear` o status é Idle e a tela mostra o esqueleto (`CashierView.vue:223-226`). Ressalva de teste no menor 8.
- **LGPD — nome do cliente:** só exibido. A lista vive em `session` (`CashSessionView.vue:26`, `shallowRef` local), descartada ao desmontar; o store **nunca** recebe `cashPayments` populado (em `cashier/current` o campo é `null`, `cashier.api.ts:148`), não há plugin de persistência de Pinia nem `localStorage.setItem` em nada do caixa (`grep`). A rota é só da dona (`requiresOwner`, AC33). Coerente com `02-spec.md` §8 ("o caixa não guarda dado de cliente") e com o comentário do backend em `PresentCashierSession.php:102-104`.
- **Segurança:** nenhuma rota pública nova, nenhum segredo, nenhum dado sensível em log (não há `console` novo). A tela confia na API, como manda `02-spec.md:236` ("o front nunca calcula 'hoje'"): `today`, `business_date` e `unassigned` vêm prontos.
- **Envelope:** `includeUnassignedCash` usa `http<CashierBody>` e lê `data` (`cashier.api.ts:190-192`), igual às irmãs.
- **Efeitos fora do recorte:** nenhum. `backend/` intocado; `cashier.model.ts` só ganha campos; `CashierHistoryView.vue`, `CashMovementSheet.vue` e `CashierCloseForm.vue` não foram tocados (e o I2 é consequência disso).
- **N+1, cache, throttle:** não se aplicam (front sem cache; a lista do detalhe vem num payload só, orçamento provado no backend pelo AC45/`QueryBudgetTest`).

## 9. Decisões que a tarefa tomou e a spec não previa (registrar como "decidido pela rotina, revisável")

1. **Chave `cashier.unassigned.warning`** (em vez de `unassigned.notice`) com o texto "Há {amount} em dinheiro de comandas fora do caixa." no lugar de "{amount} em dinheiro recebido fora do caixa." (`i18n/pt-BR.ts:454` × `02-spec.md:277`).
2. **Textos da lista de vendas do detalhe**, que a spec não escreveu: `cashier.sales.title/empty/line/noClient` (`i18n/pt-BR.ts:461-465`), com a linha no formato "Comanda nº {number} · {time}" e o cliente como linha principal do item.
3. **O aviso e o botão somem durante o fechamento** (`CashierView.vue:258`, `&& !isClosing`) — ver I2.
4. **A hora da venda é formatada no fuso do aparelho**, a partir do instante ISO da API (`CashSessionView.vue:37-38`) — ver menor 3.
5. **Um envio por vez compartilhado:** a inclusão entra no mesmo `send`/`showRefusal` das outras ações (`CashierView.vue:136-143`), então uma recusa recarrega a tela e mostra a mensagem traduzida, sem teste próprio de recusa da inclusão (o caminho já é provado pelas outras ações, `:379-396`).
6. **Sem marca decorativa `muted` ao lado do aviso**, embora D21 (`02-spec.md:232`) cite "fora do caixa `muted`" na lista de cores; o aviso é texto puro em `text-ink`, o que é o lado seguro da própria D21.

## 10. Não verificado

- **Navegador e smoke visual** (G8): 375 px, desktop, rolagem horizontal, foco real com teclado — nada executado em navegador.
- **Fuso de verdade:** o deslocamento do menor 3 foi deduzido do código (`ListCashPaymentsBySession.php:40` + `CashSessionView.vue:37-38`), não medido com o relógio do sistema em outro fuso. O teste é, por construção, independente de fuso.
- **Backend:** não reexecutado (intocado neste diff); o formato do JSON foi conferido por leitura (`CashierData.php`, `UnassignedCashData.php`, `CashPaymentLineData.php`, `ListCashPaymentsBySession.php`, `ShowCashSessionDetail.php`, `PresentCashierSession.php:98`).
- **G1 a G4** (lint, tipos, contagem, dependências): declarados verdes por quem chamou; **não** reexecutados aqui (só a suíte de `src/Domain/Cashier` e `src/Domain/Sales`).
- **`06-gates-tarefa-12.md`**: existe, não rastreado, e **não foi lido** para manter esta revisão independente — a conferência da prova de mutação registrada ali fica para quem fecha a tarefa (as mutações da §6 foram refeitas aqui do zero).

---

## Adendo — confirmação da rodada de correção (31/12)

Recorte: **só a rodada de correção** dos achados I1 e I2 (decisões **D26** e **D27**,
`09-decisao-aviso-fora-do-caixa-t12.md`). Nada acima desta linha foi alterado. Contexto novo, sem o relato de quem
implementou e sem `06-gates-tarefa-12.md` (continua não lido).

**Como foi verificado.** O delta exato desta rodada foi isolado comparando o diretório de trabalho com a **cópia
pré-correção** deixada fora do repositório na revisão anterior
(`/tmp/claude-0/-home-user-linkcut/5b8db4bc-2e6d-5caf-afb6-a53929a30bc4/scratchpad/fe`, `node_modules` por symlink):
`git diff --no-index` entre a cópia e `frontend/src`. As mutações abaixo foram feitas **nessa cópia**, nunca no
repositório; `git status --short` continua com os mesmos 12 arquivos modificados e nenhum comando git de escrita foi
usado. Suítes executadas na cópia já com o código corrigido: `npx vitest run src/Domain/Cashier src/Domain/Sales` →
**12 arquivos, 126 testes, verdes** (eram 120; +6); e `npx vitest run` (front inteiro) → **145 arquivos, 1224 testes,
verdes** (67,7 s).

### A1. Veredito da rodada

**CONFIRMADA COM MENORES** — D26 e D27 estão no código exatamente como decididas, os seis testes novos **provam** (cada
um cai com a linha de produção correspondente desfeita, medido), nenhuma asserção existente foi removida ou afrouxada
(a comparação com a cópia pré-correção mostra que a rodada é **só adição**) e nada fora do recorte foi tocado. Os dois
IMPORTANTES estão **fechados**. Fica **1 MENOR novo**, de redação/altura de tela, que é justamente o ponto (a) que a
própria D27 já marcou como revisável pelo dono. **0 BLOQUEANTE, 0 IMPORTANTE.**

### A2. D26 e D27 estão no código como decididas? **Sim, as seis mudanças.**

| # | O que a decisão mandou | Onde está | Confere? |
|---|---|---|---|
| 1 | D26: a condição do hint ganha `&& store.unassigned.count === 0` (`09-decisao…:101`) | `frontend/src/Domain/Cashier/CashierView.vue:254` — `v-if="store.session.cashSalesInCents === 0 && store.unassigned.count === 0 && !isClosing"` | ✅ idêntico à decisão, na ordem prescrita |
| 2 | D27: o bloco do aviso perde o `&& !isClosing` (`:102`) | `CashierView.vue:258` — `v-if="store.unassigned.count > 0"` | ✅ |
| 3 | D27: `closingWarning` quando `isClosing`, `warning` senão, com o mesmo `amount` (`:102`) | `CashierView.vue:260` — `t(isClosing ? 'cashier.unassigned.closingWarning' : 'cashier.unassigned.warning', { amount: formatBRL(store.unassigned.totalInCents) })` | ✅ mesmo `amount`, ainda o total **da API** (`store.unassigned.totalInCents`), não recalculado |
| 4 | D27: o `BaseButton` ganha `v-if="!isClosing"` (`:102`) | `CashierView.vue:262` — `<BaseButton v-if="!isClosing" variant="secondary" size="lg" block :disabled="isSending" …>` | ✅ só o botão some; `:disabled="isSending"` preservado |
| 5 | D26: `warning` volta ao texto da spec (`:88`) | `frontend/src/i18n/pt-BR.ts:454` | ✅ **caractere a caractere** |
| 6 | D27: nasce `closingWarning` antes de `include` (`:89`, `:103`) | `frontend/src/i18n/pt-BR.ts:455-456`, entre `warning` (`:454`) e `include` (`:457`), dentro do bloco `unassigned` aberto em `:453` logo depois de `reopenedWarning` (`:452`) | ✅ **caractere a caractere**, na posição pedida |

**Prova dos dois textos (itens 5 e 6).** Comparação por *string* fixa (`grep -c -F`), não por leitura: o texto
`{amount} em dinheiro recebido fora do caixa.` casa em `frontend/src/i18n/pt-BR.ts`, em
`09-decisao-aviso-fora-do-caixa-t12.md` e em `02-spec.md`; o texto de três frases
`{amount} em dinheiro recebido fora do caixa não entra no saldo previsto. Se estiver na gaveta, a diferença do
fechamento vai incluir esse valor. Para incluir, desista do fechamento e toque em "Incluir no caixa".` casa em
`pt-BR.ts` e na decisão. **Nenhuma divergência** — incluídas as aspas retas em `"Incluir no caixa"`, o ponto final e a
ausência do antigo "Há" / "de comandas". O "Desistir" citado em espírito pelo texto existe com esse rótulo
(`pt-BR.ts:497`, `cashier.close.cancel`).

**Fechamento dos achados.** I1 (`07-revisao-tarefa-12.md:19-24`): as **duas** metades foram aplicadas — esconder o hint
(item 1) e voltar ao texto da spec (item 5); o menor 1 (`:30`) fica fechado na parte do texto (a chave segue
`unassigned.warning` por decisão expressa, `09-decisao…:44-46`). I2 (`:26`): o aviso **não** some mais no fechamento
(item 2), com texto próprio (item 3) e sem o botão (item 4). `CashierCloseForm.vue` não foi tocado, como a decisão
exigia — logo **não houve T12b**.

### A3. Os testes provam? Veredito um a um (por mutação medida na cópia)

Baseline da cópia com o código corrigido: 126 verdes. Cada mutação foi aplicada isolada e revertida em seguida.

| Teste | Mutação que o derruba | Veredito |
|---|---|---|
| `CashierView.test.ts:189` › `shows only the outside cash warning while cash is outside the session` | **Ma** (tirar `&& store.unassigned.count === 0` de `:254`) → cai; **Me** (texto sempre `closingWarning`) → cai; **Mi** (voltar o texto antigo "Há … de comandas" em `pt-BR.ts:454`) → cai | **prova de verdade** — é o caso do I1; a asserção é `…textContent).trim()).toBe(outsideWarning(4_500))`, igualdade exata do texto inteiro, não `toContain` nem regex larga |
| `CashierView.test.ts:199` › `keeps the outside cash warning without the button while closing` | **Mb** (devolver `&& !isClosing` a `:258`) → cai; **Mc** (botão sem `v-if="!isClosing"`) → cai; **Md** (texto sempre `warning`) → cai | **prova de verdade** — derruba as **três** linhas de D27, uma a uma, como a decisão exigia (`09-decisao…:123-124`) |
| `CashierView.test.ts:214` › `offers the inclusion again after giving up the closing` | **Ma** → cai; **Me** → cai; **Mi** → cai (não cai com **Mb**, e não deve: depois de "Desistir" o aviso volta de qualquer jeito) | **prova de verdade** do caminho que o texto manda seguir |
| `CashierView.test.ts:229` › `warns about cash outside the session by its count, not its total` | **Mf** (`v-if="store.unassigned.totalInCents > 0"`) → cai, **e só ele cai** | **prova de verdade** — fecha o "único ponto fraco" registrado em `07-revisao-tarefa-12.md:76` |
| `CashierView.test.ts:242` › `shows the no-cash hint only once while closing` | **Mg** (tirar `!isClosing` de `:254`) → cai, e só ele cai | **prova de verdade** do `&& !isClosing` do hint |
| `cashier.store.test.ts:38` › `clear drops the cash outside the session of the previous unit` | **Mh** (tirar `unassigned.value = { totalInCents: 0, count: 0 }` de `cashier.store.ts:89`) → cai | **prova de verdade** — fecha o menor 8 (`:37`), onde antes "nada caía" |

Por que nenhum passa por acidente, além da mutação:
- as asserções de texto usam `toBe` com a frase **inteira** montada a partir das constantes `outsideWarning` /
  `closingOutsideWarning` (`CashierView.test.ts:17-20`), que repetem o texto do i18n; uma regex `/fora do caixa/`
  casaria os dois textos, por isso ela só serve para **achar** o elemento — quem julga é o `toBe`;
- `screen.getByText(/fora do caixa/)` (singular) **lança** se houvesse mais de um elemento com a expressão, então os
  testes também garantem que não há aviso duplicado;
- a separação "resumo × formulário" não é por texto, é por nó: `noSales[0]!.closest('form')` (`:210-211`, `:252-253`)
  exige que o único `noCashSalesHint` esteja dentro do `<form>` do `CashierCloseForm.vue:123-124`, e `toHaveLength(1)`
  exige que não haja um segundo;
- o teste do `count` usa um arranjo que a API não produz de propósito (`total_in_cents: 0, count: 1`) e exige o aviso
  com `R$ 0,00` — é a única forma de separar as duas condições;
- o teste do `clear()` assere o estado **antes** (`toEqual({ totalInCents: 4_500, count: 2 })`) e **depois**, então não
  passaria com um store que nunca recebeu o campo.

### A4. Regressão

- **Delta da rodada (cópia pré-correção × `frontend/src`): só adição nos testes.**
  `CashierView.test.ts` ganhou **77 linhas e nenhuma alteração ou remoção** (4 linhas de constantes `:17-20`, o helper
  `renderWithCashOutside` `:29-34` e os 5 casos novos `:189-253`); `cashier.store.test.ts` ganhou **14 linhas**
  (`:38-51`) e nada mais. Os quatro casos da rodada anterior (`includes the cash received outside the session`,
  `sends the inclusion only once while it is on its way`, `offers no inclusion when no cash is outside the session`,
  `a reopened session offers only what the API reports as outside`) estão **byte a byte iguais**, apenas deslocados de
  `:178/:197/:221/:230` para `:255/:274/:298/:307`. `CashSessionView.test.ts` e `TabView.test.ts` **não** foram tocados
  nesta rodada. **Nenhuma asserção existente removida ou afrouxada** — agora verificado contra o estado real de antes,
  não por leitura.
- **Produção:** além das quatro linhas de D26/D27, a rodada mexeu só nos dois menores combinados —
  `frontend/src/Domain/Cashier/cashier.api.ts:87-90` (tipo nomeado `UnassignedCashBody` no lugar do inline, menor 6) e
  `frontend/src/Domain/Cashier/__tests__/fakeCashierApi.ts:212` (`cash_payments: null` também nos itens de
  `GET /cashier/sessions`, menor 5; o detalhe `GET /cashier/sessions/:id` segue devolvendo a lista).
- **Arquivos alterados: exatamente os 12 previstos** (`git status --short`) — os 5 de `Domain/Cashier`, os 4 de
  `Domain/Cashier/__tests__`, `Domain/Sales/TabView.vue`, `Domain/Sales/__tests__/TabView.test.ts`, `i18n/pt-BR.ts`.
  `git diff --stat -- backend/` **vazio**. `CashierCloseForm.vue`, `CashierCloseForm.test.ts` e `components/ui/*` não
  aparecem no diff. Fora do código, os mesmos não rastreados em `docs/`.
- **i18n:** `pt-BR.ts` é o único catálogo de mensagens (`frontend/src/i18n/`: `index.ts`, `pt-BR.ts` e os dois textos
  legais), então não há locale sem a chave nova. `grep -rn "unassigned.warning\|closingWarning" frontend/src` só acha
  `CashierView.vue:260` e `pt-BR.ts:455` — nenhum outro consumidor ficou com o texto antigo, nenhum texto solto fora do
  `t()`.
- **Suíte inteira do front verde** (1224 testes), isto é, a mudança de texto não derrubou nenhuma asserção de outro
  domínio.

### A5. O que a dona lê na tela, de cima para baixo (fechamento aberto, dinheiro fora do caixa)

Com `cash_sales` = 0, `unassigned` = R$ 45,00 em 2 comandas e "Fechar caixa" tocado, a ordem de leitura é a do template
(`CashierView.vue:228-267` → `CashierCloseForm.vue:106-156`):

1. o aviso do dia, se houver (`CashierView.vue:229`: "aberto desde…" ou "Você reabriu o caixa de…");
2. os cartões "Saldo previsto", "Entradas", "Saídas" (`:233-237`);
3. "Valor inicial" e "Vendas em dinheiro registradas R$ 0,00" (`:239-251`);
4. **o aviso de fechamento, sem botão** (`:258-261`): *"R$ 45,00 em dinheiro recebido fora do caixa não entra no saldo
   previsto. Se estiver na gaveta, a diferença do fechamento vai incluir esse valor. Para incluir, desista do
   fechamento e toque em 'Incluir no caixa'."*;
5. o título "Fechar caixa", que recebe o foco (`CashierCloseForm.vue:103,108`);
6. logo abaixo, **dentro** do formulário, o `noCashSalesHint` (`CashierCloseForm.vue:124`): *"Nenhuma venda em dinheiro
   foi registrada em comanda neste caixa. Se você recebeu dinheiro, a diferença do fechamento vai incluir esse
   valor."*;
7. "Dinheiro contado", a diferença ao vivo, "Fica para o próximo caixa", observação e os botões "Fechar caixa" /
   "Desistir".

**Contradizem-se?** Não, e era exatamente isso o I1. Sem o "de comandas", a primeira frase fala do dinheiro **registrado
fora do caixa** e a segunda do dinheiro **nunca registrado em comanda**: são dois conjuntos diferentes, e nenhuma delas
nega a outra. A promessa "a diferença do fechamento vai incluir esse valor" agora aparece nas duas com a mesma
consequência, em vez de brigar com um botão ao lado — no fechamento o botão não existe (`:262`). A dona sai sabendo o
que fazer: a "Sobra" que vai aparecer tem nome, e o caminho para evitá-la ("desista do fechamento") está escrito, com o
rótulo real do botão (`pt-BR.ts:497`).

**Vira muro de texto?** Quase. São 4 frases e ~370 caracteres em dois blocos empilhados antes do campo "Dinheiro
contado", com a oração "a diferença do fechamento vai incluir esse valor" repetida quase literalmente nas duas — ver o
MENOR 1 de A6. Também vale registrar, sem ser achado: no **passo de confirmação** o "Desistir" de
`CashierCloseForm.vue:148` só volta um passo, então "desista do fechamento" pode custar dois toques; a decisão já
escolheu a redação justamente por isso (`09-decisao…:95-97`) e o texto não promete um toque só.

### A6. Achados novos

**BLOQUEANTE:** nenhum. **IMPORTANTE:** nenhum.

**MENOR 1 — dois parágrafos repetem a mesma oração logo acima do campo que a dona precisa preencher.**
`frontend/src/i18n/pt-BR.ts:455-456` (`closingWarning`, três frases) renderizado em
`frontend/src/Domain/Cashier/CashierView.vue:258-261`, imediatamente acima de `CashierCloseForm.vue:124`
(`noCashSalesHint`) e de `CashierCloseForm.vue:126-132` ("Dinheiro contado"). **O que está:** quando `cash_sales` = 0 e
há dinheiro fora, os dois blocos aparecem colados e ambos terminam em "…a diferença do fechamento vai incluir esse
valor", empurrando o campo da contagem para baixo. **O que deveria:** é a redação **decidida** (a repetição é
proposital, `09-decisao…:93-95`), então não há desvio de regra a corrigir aqui — mas é o ponto (a) que a própria D27
deixou explicitamente para o dono (`09-decisao…:167-169`) e a altura em 375 px continua sem medir (`09-decisao…:174-175`).
Uma saída de uma linha, se o dono quiser: encurtar a 2ª frase do `closingWarning` para não repetir o hint. Não bloqueia:
nenhum dado fica errado e o texto é verdadeiro.

**Nenhum menor anterior virou bloqueante.** Os quatro que a rotina decidiu deixar como estão continuam intactos e sem
contato com esta correção: formatador de hora e fuso (`CashSessionView.vue:37-38`), `cashPayments` nulo mostrado como
"nenhuma venda" (`CashSessionView.vue:203,212-214`), `cashier.api.test.ts` não estendido, fallback só para `null`
(`CashSessionView.vue:206`) — nenhum deles foi tocado pela rodada, e os dois menores que ela fechou
(`cashier.api.ts:87-90`, `fakeCashierApi.ts:212`) não os alcançam.

### A7. Não verificado neste adendo

- **Navegador** (G8): nada rodado em 375 px nem com leitor de tela — a altura do bloco de fechamento e a pergunta do
  anúncio do `role="status"` ao trocar o texto (`CashierView.vue:259`) seguem abertas, como a própria decisão registrou
  (`09-decisao…:174-177`).
- **G1 a G4** (lint, tipos, contagem, dependências): não reexecutados; só as suítes de teste do front.
- **Backend:** não reexecutado — `git diff --stat -- backend/` vazio, e a rodada não encosta nele.
- **`06-gates-tarefa-12.md`:** continua não lido, de propósito; a prova de mutação de A3 foi refeita do zero.
- **`02-spec.md`, `03-tarefas.md` e `00-status.md`:** não foi conferido se o orquestrador já colou as erratas e os
  blocos das seções 5 e 6 de `09-decisao-aviso-fora-do-caixa-t12.md` (D26/D27, tabela de textos, AC31 e AC46) — este
  adendo julga só o código e os testes.
