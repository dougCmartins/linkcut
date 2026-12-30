# Revisão independente: 0012 T10 (entrada pela agenda e fechamento da F2)

Data: 30/12. Gates G5, G6 e G10, em contexto novo: sem participação na implementação e sem ler o relatório de quem implementou nem a opinião de ninguém. Base: `03-tarefas.md` (T10, `:336-348`), `02-spec.md` (AC16 `:56`, AC29 `:78`, AC33, AC34), `CLAUDE.md`, `.cursor/rules/`, `base-linkcut.md`. Diff revisado: a mudança **não commitada** na árvore de trabalho sobre o HEAD `ee5b88c` (`git status`: 4 editados, 1 novo não rastreado).

`F/` = `frontend/src/`, `B/` = `backend/src/Domain/`.

## Veredito: **APROVADA**

CRITICAL 0 · IMPORTANTE 0 · MENOR 5 (nenhum bloqueia; todos são de cobertura de teste ou de detalhe de UI, não de comportamento errado).

| Gate | Resultado | Motivo |
|---|---|---|
| G5 | ✅ | Os dois testes exigidos existem com o nome pedido, em AAA, e cairiam se a regra fosse desfeita (o caso de navegação usa `tab.id = 33` ≠ `booking.id = 5`, então não repete o defeito N1 da T9). A largura de 375 px do AC34 segue para o G8 |
| G6 | ✅ | Nenhum texto solto nas telas; papel não é gateado no botão (bate com o ACN12) e quem decide é a API; nada novo lido por tenant; nenhuma rota pública tocada |
| G10 | ✅ | Só os 5 arquivos autorizados; nada em `agenda.store.ts`, `booking.api.ts`, `AgendaGridView.vue`, `AgendaActionSheet.vue`, `backend/` ou `components/ui/`; código e testes em inglês; sem over-engineering (o diff de produção são 21 linhas) |

**O que rodei:** nada. Esta execução é somente leitura; uso as saídas dos gates já rodados (G1 ✅; G2 ✅ 1208 testes / 6463 asserções, com `ArchitectureTest` e `QueryBudgetTest` verdes; G3 ✅ typecheck, 1208 testes em 145 arquivos, build; G4 ✅ sem dependência nova; G7 e G8 `n.a.`). Toda afirmação abaixo vem da leitura do código, com `arquivo:linha`.

**Escopo conferido:** `git status --untracked-files=all` lista exatamente `F/Dashboard/TodayAgendaCard.vue`, `F/Dashboard/DashboardView.vue`, `F/Domain/Sales/tab.api.ts`, `F/i18n/pt-BR.ts` e o novo `F/Domain/Sales/__tests__/AgendaTabEntry.test.ts`. Nenhum arquivo proibido aparece; nenhum teste existente foi editado (os asserts de `DashboardView.test.ts` e `TodayAgendaCard.test.ts` estão intactos, como o plano exige).

## G5 — ACs, um a um

| AC | Teste que prova (`arquivo › caso`) | O que prova (observável) | |
|---|---|---|---|
| **AC33** — "Concluir" segue em um toque; `DashboardView` sem passo nem tela nova | `F/Dashboard/__tests__/DashboardView.test.ts:133` › `accept → agenda → conclude adds the price to the revenue, and undo takes it back` | Um único clique em "Concluir atendimento de Ana Souza às 09:00" (`:144`) já muda o faturamento do mês na tela (`:147`), o contador "1 de 1 concluídos" e o toast com "Desfazer". Teste **não alterado** por esta tarefa, e segue verde no G3: nenhum passo novo entrou no caminho de concluir | ✅ |
| **AC33** — o botão "Comanda" é opcional e **não** é o caminho de concluir | `F/Domain/Sales/__tests__/AgendaTabEntry.test.ts:43` › `opens the tab of today's appointment` | Depois do clique em "Comanda", a lista de POSTs da sessão é **exatamente** `['/sales/tabs/from-booking/5']` (`:56-57`). Concluir é `POST /schedule/requests/{id}/complete` (`F/Domain/Schedule/booking.api.ts:138-140`): se o botão novo concluísse junto, a igualdade cairia. O botão também não substitui o "Concluir", que continua no mesmo `v-else` de antes (`TodayAgendaCard.vue:85-99`, bloco intocado no diff) | ✅ |
| **AC33** — o destino é a comanda certa | mesmo caso, `AgendaTabEntry.test.ts:55` | A rota final é `/painel/comandas/33`, com `tab.id = 33` e `booking_request_id = 5` (`:19`). Como os dois números são diferentes, o teste **distingue** usar o id da comanda da resposta (`DashboardView.vue:154-155`) de usar o id do agendamento — é justamente o defeito N1 da T9, que aqui não se repete | ✅ |
| **AC34 (i18n)** — todo texto novo vem do i18n | leitura + grep | Os dois textos novos são `t('dashboard.agenda.tab')` (`TodayAgendaCard.vue:110`) e `t('dashboard.agenda.tabFor', { client, time })` (`:107`), com as chaves em `F/i18n/pt-BR.ts:368-369`. `grep -E "ã|õ|ç|á|é|í|ó|ú|â|ê|ô"` nos três arquivos de código alterados só acha dois comentários **pré-existentes** (`DashboardView.vue:69,119`); nada de literal em português em template. Typecheck verde (G3) cobre a existência das chaves no tipo do i18n | ✅ |
| **AC34 (375 px)** | — | **Não verificado** (sem navegador nesta execução; G8 `n.a.`). O que sustenta o resultado: o botão é `block` (`w-full`, `BaseButton.vue:64`) com `size="lg"` (`h-11 px-5`, `:45`) dentro do cartão `p-4` e do `main` `max-w-md px-4` (`DashboardView.vue:171`); não há largura fixa, `whitespace-nowrap`, tabela nem `grid-cols` novo. O rótulo longo vai no `aria-label`, não no texto visível. Nada no CSS novo ameaça a largura; o que muda é só a altura (44 px + 8 px por cartão confirmado) | ⏳ G8 |
| **AC29** — `GET sales/tabs?status=open` com o mesmo nº de consultas | `backend/tests/Feature/QueryBudgetTest.php:543` › `test_open_tabs_list_takes_the_same_queries_whatever_the_count` | Existe com o nome da spec e está verde no G2 (1208 testes, `QueryBudgetTest` verde). O diff não toca `backend/` nem nenhuma consulta: nada podia regredir | ✅ |
| **AC16** — fechamento de 20 itens ≤ 15 consultas e histórico sem mudança | `QueryBudgetTest.php:499` › `test_closing_a_twenty_item_tab_stays_within_budget` e `:567` › `test_history_query_count_is_unchanged` | Mesmos dois nomes da spec, verdes no G2; sem mudança no backend | ✅ |
| **ACN13** — o botão só no cartão de atendimento **confirmado de hoje** da "Agenda de hoje" | `AgendaTabEntry.test.ts:60` › `does not show the button on completed or cancelled appointments` | Com três atendimentos de hoje na mesma lista (confirmado, concluído, cancelado), só **um** botão `/^Comanda/` existe, o do confirmado (`:73-74`). Se o `v-if="request.status === AppointmentStatus.Confirmed"` (`TodayAgendaCard.vue:101`) sumisse ou virasse `!isCompleted`, apareceriam 2 ou 3 botões e o teste cairia | ✅ |
| **ACN13** — "de hoje" e "da Agenda de hoje" | prova estrutural | `TodayAgendaCard` é renderizado em um lugar só, a seção `today-agenda` (`DashboardView.vue:244-256`), alimentada por `agendaStore.todayAgenda`, que vem de `GET /schedule/today` (`F/Domain/Schedule/agenda.store.ts:29,52`) — a API é que define o "hoje" da unidade. "Próximos atendimentos" usa outro componente, sem o botão (`DashboardView.vue:326`) | ✅ |
| **ACN13** — a agenda em grade não ganha o botão | `git status` | `AgendaGridView.vue` e `AgendaActionSheet.vue` não foram tocados | ✅ |
| **ACN12 / papel** — o botão não é exclusivo da dona | `AgendaTabEntry.test.ts:44` › `lets a team barber open it too` | Com `signInAs('barber')` o botão aparece, o POST sai e a rota chega em `/painel/comandas/33`. Nada de `isOwner` em `TodayAgendaCard.vue` nem no `openTab` de `DashboardView.vue:150-158`. **Ressalva M5 abaixo:** este caso não exercita a guarda de rota | ✅ |

**Contagem: 10 ✅ / 0 ❌ / 1 pendente do G8** (a largura de 375 px do AC34, que a própria spec manda provar no G8, `02-spec.md:83`).

### Tentativas de derrubar os testes novos (desconfiança do G5)

- Trocar `tab.id` por `requestId` na navegação: cai (`/painel/comandas/5` ≠ `/painel/comandas/33`).
- Chamar `openWalkInTab()` (`POST /sales/tabs`) no lugar de `openTabFromBooking`: cai duas vezes (a igualdade de POSTs e a rota, porque `POST /sales/tabs` não está nas rotas do fake e vira 404).
- Fazer o botão concluir junto: cai (POST extra na igualdade).
- Tirar o `v-if` de status, ou afrouxá-lo para `!isCompleted`: cai no segundo caso de teste.
- Tirar o botão só para o barbeiro: cai no caso `lets a team barber open it too`.
- Além disso, o teste pré-existente `TodayAgendaCard.test.ts:62` (`expect(screen.queryByRole('button')).toBeNull()` no cartão concluído) é uma segunda rede para a parte "não aparece no concluído".

## G6 — fronteiras, isolamento, i18n e segurança: ✅

- **Fronteira `Dashboard` × `Domain/Sales`:** `DashboardView.vue:21` importa só a função `openTabFromBooking` de `F/Domain/Sales/tab.api.ts`, sem tocar `tab.store` nem `tab.model`. É o que o plano manda (`03-tarefas.md:344`) e segue o padrão de componente "inteligente" das regras de front (`.cursor/rules/09-frontend.md`, seção 2): componente de tela chama API, componente de apresentação (`TodayAgendaCard`) só recebe prop e emite evento (`:19,26,106-108`), fluxo de dados unidirecional. O `Dashboard` já cruzava para `Domain/Schedule` e `Domain/Finance` pelas stores (`:19-20`). A regra "domínio não importa domínio" é do backend (`base-linkcut.md`), e o backend não foi tocado.
- **Contrato da rota:** `requestTab('from-booking/{id}', 'POST')` (`tab.api.ts:129`) bate com `B/Orchestrator/Tab/Routes/api.php:11`, e o corpo de sucesso é o `TabData` no topo, não um envelope nem `{tab, already_existed}` — o controller desembrulha (`B/Orchestrator/Tab/Controllers/TabController.php:48-53`), então o `toTab(data)` do front está certo. 201 na criação e 200 quando já existia: os dois caem no mesmo caminho do cliente.
- **Permissão real do backend (ACN8):** `B/Orchestrator/Tab/Actions/OpenTabFromAgenda.php:31-47` trava a linha, chama `AssertCanActOnBooking` e exige `status = confirmed` **e** `date = hoje` do `TenantClock`, senão `InvalidStatusTransitionException` (409) — a mesma condição do "Concluir". Atendimento de outro barbeiro: `BookingForbiddenException` (403) em `B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:39-41`. Os dois códigos estão mapeados no front (`F/composables/useApiErrors.ts:24,62`) e têm texto (`F/i18n/pt-BR.ts:1277` e `errors.api.bookingForbidden`). Ou seja: a UI mostra o botão, mas quem decide é a API — a regra não depende da tela.
- **Papel:** a rota `/painel/comandas/:id` segue sem `requiresOwner` de propósito (`F/router.ts:100-106`), enquanto `/painel/comandas` é da dona (`:95-99`). Bate com o ACN12, e o botão novo corretamente **não** é gateado por `isOwner`.
- **Tenant / unidade:** nenhuma leitura nova por tenant. A chamada passa pelo `http` de sempre, que fixa unidade e conta do pedido na saída (`F/http/client.ts:138-156`), então uma resposta atrasada nunca é lida na unidade errada. O isolamento do `from-booking` tem teste no backend (`B/Orchestrator/Tab/Tests/Feature/TabApiIsolationTest.php:127,153`).
- **Envelope de erro:** lido só pelo `useApiErrors().messageKey` dentro do `attempt` já existente (`DashboardView.vue:124-132`); a tela nova não parseia envelope.
- **i18n:** duas chaves novas, usadas por `t(...)`; nenhum texto fixo (grep acima).
- **Rota pública, throttle, cache, N+1, migração, segredo:** nada disso aparece no diff (frontend puro, sem dependência nova, sem `.env`).

## G10 — padrão do projeto: ✅

- Código e comentários em inglês; os comentários explicam o porquê (`DashboardView.vue:144,146`; `TodayAgendaCard.vue:18`; `tab.api.ts:128`).
- Testes em inglês, com `// Arrange`, `// Act`, `// Assert` nos três casos (`AgendaTabEntry.test.ts:46-57,66-74,87-100`), e `it.each` com nomes vindos da tupla — os dois nomes exigidos pelo plano saem exatamente como pedidos.
- Nenhum teste "que não prova nada": todos olham o que o usuário vê (botão por `aria-label`, `role="alert"`, rota final) e as chamadas de rede reais do fake; nenhum espia estado interno do componente e nada do que está sob teste é mockado.
- DS reusado: `BaseButton` com `variant="secondary"` e `size="lg"`, variantes que existem (`BaseButton.vue:6-7`) e no mesmo estilo dos secundários do módulo (`F/Domain/Sales/ProductPicker.vue:61`, `TabPaymentForm.vue:80`). Nenhum arquivo novo em `components/ui`.
- Sem over-engineering: 21 linhas de produção no total, uma função, um `ref` e um `let`, reaproveitando o `attempt()` que já existia.

## Comportamento de erro e de concorrência

| Situação | O que acontece | Deixa a tela errada? |
|---|---|---|
| Toque duplo | Duas defesas: o botão fica `:disabled` enquanto abre (`TodayAgendaCard.vue:106`) e a função sai cedo se já há um pedido no ar (`DashboardView.vue:151`). Do lado da API, a trava de linha faz o segundo toque achar a comanda do primeiro (`OpenTabFromAgenda.php:34-35`) | Não (mas sem teste: M3) |
| Resposta atrasada depois de sair da tela | `isLeft` vira `true` no `onBeforeUnmount` e a navegação é pulada (`DashboardView.vue:147-148,155`). Não há `<KeepAlive>` no app (grep: nenhuma ocorrência), então o `onBeforeUnmount` roda mesmo na troca de rota. A comanda criada no servidor fica aberta, e o próximo toque devolve a mesma (`OpenTabFromAgenda.php:41-46`) | Não (mas sem teste: M4) |
| 409 da API (atendimento já concluído/cancelado, ou de outro dia) | `AgendaTabEntry.test.ts:78` prova: alerta com "Este pedido já foi atualizado. Atualize a página." (`F/i18n/pt-BR.ts:1277`), rota **inalterada** e botão destravado (`:98-100`). O `attempt` ainda recarrega a agenda, então o cartão some ou muda de estado sozinho (`DashboardView.vue:130`) | Não |
| Falha de rede | `AgendaTabEntry.test.ts:80-85` prova alerta, rota inalterada e botão destravado. `ApiError.network()` (`F/http/client.ts:95-97`) leva a `errors.api.network` | Não (mas o texto não é conferido: M2) |
| 403 em atendimento de colega | Barbeiro com `see_unit_agenda` enxerga o colega na agenda de hoje (`B/.../ResolveAgendaScope.php:42-44`) e vê o botão; a API recusa com `BOOKING_FORBIDDEN`, traduzido. Exposição **idêntica à do "Concluir"**, que tem a mesma condição de exibição desde antes | Não (observação, não regressão) |

## Achados

Nenhum CRITICAL. Nenhum IMPORTANTE.

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `F/Dashboard/DashboardView.vue:145` e `:260` (consumido em `TodayAgendaCard.vue:106`) | `isOpeningTab` é um `ref` único para a agenda inteira e desce igual para todos os cartões: enquanto uma comanda abre, o botão "Comanda" de **todos** os outros atendimentos fica desabilitado | Seguir o padrão vizinho do próprio arquivo, que é por atendimento (`busyRequestId`, `:91` e `:259`): `openingRequestId: number | null` e `:is-opening-tab="openingRequestId === request.id"`. Regra: estado de UI de um cartão não bloqueia os outros (KISS/SoC do `CLAUDE.md`); hoje numa agenda de 10 horários a tela parece travada inteira |
| M2 | MENOR | `F/Domain/Sales/__tests__/AgendaTabEntry.test.ts:84` (e `:98`) | No caso de falha de rede o teste passa `message: null`, então só confere que existe um `role="alert"` — não confere o texto. Se o erro degradasse para `errors.api.unexpected` ("Não foi possível continuar agora.") em vez de `network` ("Sem conexão com o servidor…"), o teste seguiria verde | Afirmar a frase, como no caso do 409: `'Sem conexão com o servidor. Verifique a internet e tente de novo.'` (`F/i18n/pt-BR.ts:1325`). Regra: o teste tem de cair sem a correção (`.cursor/rules/05-testing.md`) |
| M3 | MENOR | `F/Dashboard/DashboardView.vue:151` | A guarda de toque duplo (`if (isOpeningTab.value) return`) não tem teste: nenhum caso segura o pedido no ar e toca de novo | Um caso com `holdFirstRequest('/sales/tabs/from-booking/5')` (`F/utils/testFetch.ts:81`, já usado na T9) provando **um** POST depois de dois cliques. Sem ele, apagar a linha 151 não derruba nada |
| M4 | MENOR | `F/Dashboard/DashboardView.vue:147-148,155` | O `isLeft`/`onBeforeUnmount` (resposta que chega depois de a pessoa sair do painel) não tem teste; a T9 cobriu o caso equivalente (`TabView.test.ts:289-306` › `does not leave for the list when the discard is answered after the screen is left`) | Mesmo molde: segurar o POST, `unmount()` (ou navegar para outra rota), liberar e exigir que a rota não vire `/painel/comandas/33`. Sem ele, apagar as três linhas não derruba nada |
| M5 | MENOR | `F/Domain/Sales/__tests__/AgendaTabEntry.test.ts:44,48` | O caso `lets a team barber open it too` chega em `/painel/comandas/33` porque `renderWithPlugins` monta um router **sem as guardas** (`F/utils/testRender.ts:21` usa só `routes`; as guardas são penduradas no router de produção, fora de `router.ts:290`). Ele prova que a UI não esconde o botão do barbeiro, mas **não** prova que a guarda deixa o barbeiro entrar em `/painel/comandas/:id` | Ou deixar claro no nome/comentário que o caso é sobre o botão (ex.: `shows the button to a team barber too`), ou provar a guarda com `requiresOwner` de verdade, como fazem os testes de `auth.guard`. A evidência real do ACN12 hoje é só estrutural: `F/router.ts:102-106`, rota sem `requiresOwner` |

## Observações (não são achados)

- O botão novo não usa `elevated`, diferente do "Concluir" (`TodayAgendaCard.vue:88` vs `:102-105`): é coerente com a documentação da prop ("Main button", `BaseButton.vue:12`) e com os secundários do módulo `Sales`. Não há regra escrita sobre isso no DS (grep por `elevated` em `.cursor/rules/` e nas referências das skills: nada).
- O cartão de atendimento confirmado passa a ter três ações empilhadas (Concluir, Comanda, Lembrar no WhatsApp). É só altura, não largura; se a agenda de hoje ficar longa demais, é assunto de produto, não da tarefa.
- A chave `dashboard.agenda.tab` ("Comanda") convive no projeto com `BaseTabs`/"abas", que também são "tabs" em inglês. Nome ambíguo na leitura, sem efeito no comportamento.
- `openTabFromBooking` cria a comanda mesmo que a pessoa desista (saia da tela antes da resposta): fica uma comanda `open` vazia no atendimento, que o próximo toque reaproveita e que o "Concluir" fecha normalmente (`CompleteThroughTabTest.php:221`). Está dentro do desenho da F2.
- `docs/planos/comanda/06-gates-tarefa-10.md` ainda não existe, e a T10 segue `⏳` em `03-tarefas.md:337` — é a parte do orquestrador, depois desta revisão.

## O que não deu para verificar

1. **375 px (AC34)** e qualquer coisa visual: sem navegador nesta execução. Conferir no G8 que o cartão de atendimento confirmado, com nome de cliente longo e preço de 5 dígitos, não rola para o lado em 375 px, e que os três botões empilhados cabem sem empurrar o "Lembrar no WhatsApp" para fora.
2. **Suíte**: não rodei nada; AC29, AC16 e o verde geral vêm das saídas dos gates G2 e G3 que me foram passadas.
3. Os seis roteiros de navegador do plano (`03-tarefas.md:346`), em especial (2) dona soma produto e conclui em um toque (receita serviço + produto, comissão só do serviço), (5) barbeiro da equipe na comanda do próprio atendimento e (6) cancelar atendimento com comanda aberta.

## Perguntas para o dono

Nenhuma.
