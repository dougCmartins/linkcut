# Revisão independente da T6 (front: base do caixa, menu, caixa atual e abertura): G5, G6 e G10

**Veredito atual (rodada 2): APROVADA.** ACs: 6 ✅, 0 ❌. Achados novos: 0 CRITICAL, 0 IMPORTANTE, 3 MENOR. I1, I2, I3, M1 e M2 resolvidos; M3 adiado para a T7. Detalhe em "Rodada 2", no fim. O texto entre este ponto e a "Rodada 2" é o da rodada 1, e as linhas citadas nele são as daquela versão.

**Veredito da rodada 1: CORRIGIR (reprovada neste ciclo).** ACs: 4 ✅, 2 ❌. 0 CRITICAL, 3 IMPORTANTE, 3 MENOR.

O código cumpre os ACs por leitura. Faltam provas em dois ACs e a limpeza do store na saída da conta. As três correções são pequenas.

Revisado: mudanças não commitadas sobre `58afc8c`. `F` = `frontend/src`, `C` = `F/Domain/Cashier`, `CT` = `C/__tests__`, `OC` = `backend/src/Domain/Orchestrator/Cashier`.

**Método.** Leitura do diff, dos arquivos novos, da spec e da API. Não rodei testes nem fiz mutações: G3 é a saída recebida do verificador, e "falharia" ou "passaria" é conclusão por leitura.

## ACs (G5)

| AC | Código | Teste | Falharia sem o código? | |
|---|---|---|---|---|
| AC27 | `C/CashierView.vue:30-34,55-64,90,118-126,170-189` | `CT/CashierView.test.ts` › `shows the opening form with the suggested amount` (`:31`), `hides the hint and shows zero when nothing was left` (`:53`), `shows loading and error` (`:66`) | Sim. Valor sugerido, dica, `0,00`, vazio enviado como 0, `role="status"` e nova tentativa | ✅ |
| AC28 | `C/CashierView.vue:36-47,129-167`; `C/CashMovementRow.vue:10-23` | `shows the summary and the movements` (`:89`), `amounts carry a sign and the label, not only a color` (`:122`), `warns about a session left open` (`:142`), `a reopened session of another day shows only its own warning` (`:151`) | Em parte. Cartões, sinais, marca e avisos: sim. Os valores de "Valor inicial" e "Vendas em dinheiro registradas": não (I2) | ❌ |
| AC31 (resumo) | `C/CashierView.vue:153-155` | `explains the difference when no cash sale was recorded` (`:164`); a ausência com vendas está em `:119` | Sim | ✅ |
| AC33 | `F/Dashboard/usePanelAccess.ts:35`; `F/router.ts:76-81` | `usePanelAccess.test.ts` › `shows the cashier entry only to the owner` (`:38`); guarda: `F/Domain/Identity/__tests__/auth.guard.test.ts:97,195` | Sim. O teste novo exige `requiresOwner` nas rotas `/painel/caixa*`; a guarda que lê esse campo (`auth.guard.ts:48`) já é testada com barbeiro | ✅ |
| AC34 (store e tela atual) | `C/cashier.store.ts:24-48`; `F/Domain/Tenant/organization.store.ts:118`; `C/CashierView.vue:96-99` | `CT/cashier.store.test.ts` › `clear drops the previous unit` (`:16`), `ignores a late response of the previous unit` (`:33`); `CashierView.test.ts` › `reloads when the unit changes` (`:172`) | Em parte. Recarga e descarte na leitura: sim. Limpeza ligada à troca de unidade e descarte na abertura: não (I1) | ❌ |
| AC49 (parte) | `F/Dashboard/PanelNav.vue:31` | `PanelNav.test.ts` › `marks more as active on the cashier routes` (`:84`) | Sim, para os 3 nomes; dois usam rotas de apoio, porque as telas são da T8 | ✅ |

Todos os nomes de teste exigidos existem.

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
- **I1. A limpeza na troca de unidade e o descarte na abertura não têm prova.** `CT/cashier.store.test.ts:24,42` e `CT/CashierView.test.ts:196-200`.
  - Está: os testes do store chamam `clear()` à mão. O da tela passa mesmo sem `useCashierStore().clear()` em `organization.store.ts:118`, porque a tela recarrega ao observar a unidade. Nenhum teste cobre `if (asked === clears)` em `cashier.store.ts:38`.
  - Risco: se uma dessas linhas sair, a resposta de uma abertura na unidade A pode aparecer na tela da unidade B, com a suíte verde.
  - Deveria: um teste com `selectUnit` e `POST /cashier/sessions` retido (`holdFirstRequest`, `F/utils/testFetch.ts:81`), que confira `session` nula logo após a troca e, depois de liberar a resposta, nenhum dado de A. Molde: `F/Domain/Schedule/__tests__/agendaGrid.session.test.ts:50-78`. Regra: AC34; `gates.md`, G5 e G6.
- **I2. O teste do resumo não confere os valores de duas linhas.** `CT/CashierView.test.ts:114-115`.
  - Está: confere só os rótulos "Valor inicial" e "Vendas em dinheiro registradas". O cenário informa R$ 40,00 de vendas (`:92`), que nunca é conferido. Trocar os dois valores em `CashierView.vue:145,149`, ou apagá-los, passaria.
  - Deveria: conferir `money(10_000)` e `money(4_000)` na linha de cada rótulo. Regra: AC28; G5.
- **I3. O caixa não é limpo quando a conta sai.** `F/App.vue:84-90`.
  - Está: ao sair, o painel limpa configurações, barbearia, organização, equipe e agenda, mas não o caixa. Saldo e movimentos ficam na memória da aba.
  - Risco: uma abertura ainda em voo passa pela conferência de `cashier.store.ts:38`, porque `clear()` não rodou, e pode aparecer para a próxima conta que entrar na mesma aba. A leitura tem proteção parcial: a tela seguinte pede de novo e descarta a anterior (`:26,29`).
  - Deveria: `useCashierStore().clear()` nesse bloco, com teste como `is cleared when the user leaves` (`agendaGrid.session.test.ts:19-48`). Regra: G6 e o padrão dos demais stores.
  - Escopo: `App.vue` não está na lista da T6 (`03-tarefas.md:346`) nem na da spec (`02-spec.md:227`). O orquestrador precisa incluí-lo.

### MENOR
- **M1. Com caixa já aberto em outra aba, a tela não sai do lugar.** `C/CashierView.vue:79-80`.
  - Está: o 409 `CASH_SESSION_ALREADY_OPEN` mostra "Já existe um caixa aberto. Feche-o antes.", mas mantém o formulário, sem exibir o caixa aberto. Nenhum teste cobre erro da API na abertura; `CT/fakeCashierApi.ts:56-61` sempre aceita abrir, ao contrário da API.
  - Deveria: recarregar o caixa nesse código; a API falsa devolver 409 quando já há caixa; um teste do erro na tela. Regra: `.cursor/rules/09-frontend.md:15,27`.
- **M2. Uma abertura em voo bloqueia o botão da unidade nova.** `C/CashierView.vue:67,185`.
  - Está: `isSending` só volta a falso quando a resposta da unidade anterior chega.
  - Deveria: zerar `isSending` na troca de unidade, sem que a resposta antiga mexa no envio novo. Regra: AC34, a tela recarrega com a unidade nova.
- **M3. A mensagem com data não é testada como texto.** `C/CashierView.vue:49-52`; `CT/cashier.api.test.ts:39-50`.
  - Está: o teste confere a data crua e a chave, não a frase com a data formatada. A abertura não devolve esse código, então o efeito só aparece na T7.
  - Deveria: conferir a frase final quando a remoção de movimento entrar. Regra: regra de erro da T6 (`03-tarefas.md:350`).

## Pontos pedidos

**G6 ❌, por I1 e I3**
- Rota e menu: só a dona; o barbeiro é barrado pela guarda, não só pelo menu.
- Ordem na troca: `selectUnit` limpa o store de forma síncrona (`organization.store.ts:104-118`), e a recarga da tela vem depois. A leitura nova não é descartada.
- A unidade de cada pedido é lida uma vez, no envio (`F/http/client.ts:145`).
- Textos conferidos com a tabela da spec (`02-spec.md:240-276`). Só `cashier.validation.amountRange` (`F/i18n/pt-BR.ts:462`) não está nela: registrar.

**Contrato com a API ✅**
- `C/cashier.api.ts:6-44` espelha todos os campos de `OC/Data/CashierData.php`, `CashierSessionData.php` e `CashierMovementData.php`, inclusive `movements` nulo.
- Os 5 códigos batem com `backend/src/Domain/Cashier/Exceptions/`. `business_date` vem de `CashSessionClosedException.php:29`.

**Valores ✅**
- Entradas = reposições; Saídas = sangrias + despesas + vales (`CashierView.vue:36-39,135`). O valor inicial e as vendas têm linha própria. O previsto vem pronto da API, sem conta no front.
- Limites iguais aos da API: 0 a 10.000.000 centavos e nota de 120 (`C/cashier.model.ts:15`; `OC/Data/OpenCashierData.php:19-22`).

**Acessibilidade ✅ por leitura.** Carregando e avisos com `role="status"`; erros com `role="alert"`; foco no campo inválido (`CashierView.vue:72`); cor só em marca `aria-hidden`.

**Escopo ✅.** Só arquivos da lista da T6. Sem folha de movimento, fechamento, remoção, histórico ou `expenses.subtitle` antes da hora.

**Para a T7.** Os campos da abertura só são preenchidos quando `status` muda para pronto (`CashierView.vue:86-95`). Se o fechamento atualizar o caixa sem passar por "carregando", "Abrir novo caixa" mostrará valor e observação antigos.

**Observação, fora da tarefa.** `F/utils/currency.ts` lê "1.500", sem vírgula, como R$ 1,50. O defeito é anterior e afeta todo campo de dinheiro.

## Não verificado
- Testes, typecheck e build: usei as saídas recebidas.
- Tela em navegador, 375 px, contraste e leitor de tela (G8).
- Valores muito altos na meia coluna de Entradas e Saídas em 375 px.

## Roteiro de smoke (G8), em 375 px e no desktop
1. Entrar como dona. Abrir "Mais" e tocar em "Caixa": o item aparece depois de "Despesas" e "Mais" fica ativo.
2. Sem caixa aberto: o formulário mostra o valor sugerido, ou `0,00` sem a dica.
3. Digitar 100.000,01 e enviar: aparece o erro do limite e o foco vai para o campo.
4. Abrir com o campo vazio: o caixa abre com R$ 0,00 e mostra o aviso de nenhuma venda em dinheiro.
5. Lançar uma reposição e uma sangria pela API (a tela é da T7) e recarregar: conferir sinais, rótulos, Entradas, Saídas e saldo.
6. Cortar a rede e recarregar o caixa pelo menu: aparece "Tentar de novo". Religar e tocar no botão.
7. Com duas unidades, trocar de unidade na tela do caixa: nenhum valor da anterior permanece. Repetir com a rede lenta, logo depois de tocar em "Abrir caixa".
8. Abrir o caixa em duas abas e enviar nas duas: conferir a mensagem na segunda.
9. Sair e entrar com outra conta na mesma aba: nenhum valor da conta anterior aparece.
10. Entrar como barbeiro: sem o item "Caixa"; `/painel/caixa` digitado no endereço volta para `/painel`.
11. Em 375 px: sem rolagem horizontal, e o menu flutuante não cobre o fim da lista.

---

# Rodada 2 (após o ciclo de correção)

**Veredito: APROVADA.** G5 ✅, G6 ✅, G10 ✅. ACs: 6 ✅, 0 ❌. Achados novos: 0 CRITICAL, 0 IMPORTANTE, 3 MENOR.

**Método.** Reli o diff não commitado sobre `58afc8c` e a pasta `C` inteira. Não rodei testes nem fiz mutações: "quebraria" é conclusão por leitura. As linhas abaixo são as do código atual. Saída recebida do implementador: typecheck sem erros; `npx vitest run` com 136 arquivos, 1112 testes e 0 falhas.

## Achados da rodada 1

| Achado | Status | Prova |
|---|---|---|
| I1, limpeza na troca | Resolvido | `CT/cashier.store.test.ts:87-104` usa `selectUnit(11)` de verdade, sem a tela montada, e confere `session` nula logo após a chamada. Sem `organization.store.ts:118`, a sessão carregada continuaria lá e o teste quebraria |
| I1, abertura atrasada | Resolvido | `CT/cashier.store.test.ts:106-127` retém `POST /cashier/sessions`, troca a unidade e só então libera. Sem a conferência de `C/cashier.store.ts:38`, `session` e `today` seriam preenchidos e `:125-126` quebrariam |
| I2 | Resolvido | `CT/CashierView.test.ts:112-117` confere R$ 100,00 e R$ 40,00 na linha de cada rótulo. Trocar ou apagar os valores de `C/CashierView.vue:166,170` quebraria o teste |
| I3 | Resolvido | `F/App.vue:92` limpa o caixa quando `user` fica nulo. `CT/cashier.store.test.ts:56-85` monta o `App` e chama `forget()`; sem a linha, `today` continuaria preenchido |
| M1 | Resolvido | `C/CashierView.vue:89-96` recarrega no 409. A API falsa recusa como a real (`CT/fakeCashierApi.ts:58`). `CT/CashierView.test.ts:174-188` confere o caixa aberto, o alerta e a ausência do formulário |
| M2 | Resolvido | `C/CashierView.vue:108-116` libera o botão na troca. `CT/CashierView.test.ts:190-209` confere com a abertura ainda retida. Fica uma lacuna de teste (N1) |
| M3 | Adiado para a T7 | Decisão do orquestrador |

## ACs

| AC | Prova atual | |
|---|---|---|
| AC27 | `CT/CashierView.test.ts:30,52,65` | ✅ |
| AC28 | `CT/CashierView.test.ts:88,124,144,153` | ✅ |
| AC31 (resumo) | `CT/CashierView.test.ts:166`; a ausência com vendas está em `:121` | ✅ |
| AC33 | `F/Dashboard/__tests__/usePanelAccess.test.ts` › `shows the cashier entry only to the owner` | ✅ |
| AC34 (store e tela atual) | `CT/cashier.store.test.ts:21,38,87,106`; `CT/CashierView.test.ts:190,211` | ✅ |
| AC49 (parte) | `F/Dashboard/__tests__/PanelNav.test.ts` › `marks more as active on the cashier routes` | ✅ |

## Regressão

- **Alerta no topo** (`C/CashierView.vue:135-137`). Agora fica fora do formulário, o que permite mostrá-lo com o caixa já aberto. Só aparece com `status` pronto, então não divide a tela com o alerta de falha ao carregar (`:139-142`).
- **Contador `sends`** (`:27,77,82,84,90,95,111`). A resposta de um envio antigo não mostra erro nem libera o botão do envio novo. No 409, o botão só é liberado depois da recarga.
- **409 com recarga que também falha.** `load()` não lança erro (`C/cashier.store.ts:28-31`): a tela mostra "Tentar de novo", e a mensagem do 409 fica guardada sem aparecer. Quando a nova tentativa dá certo, `:98-107` apaga a mensagem e o caixa aberto aparece. O usuário não fica preso.
- **Sobras.** Nenhum código comentado, `.only`, `.skip`, `console` ou TODO em `C`. Nenhuma mutação esquecida.
- **Escopo.** Só os arquivos da T6 e `F/App.vue`, autorizado.
- **G6.** Limpeza e descarte provados na troca de unidade; limpeza provada na saída da conta. Rotas só da dona. Nenhum texto solto nos `.vue` de `C`.

## Achados novos

### MENOR
- **N1. A resposta atrasada não é conferida na tela.** `CT/CashierView.test.ts:206-208`.
  - Está: o teste libera a abertura antiga na última linha e não confere nada depois. Remover `send === sends` de `C/CashierView.vue:82,84` passaria: um erro da unidade anterior poderia aparecer na nova, ou o botão ser liberado no meio de outro envio.
  - Deveria: liberar uma recusa da unidade anterior e conferir que não há alerta e que um envio novo segue bloqueado. Regra: AC34; `.cursor/rules/09-frontend.md:27`. O dado do caixa já está protegido e testado no store.
- **N2. O 409 seguido de falha na recarga não tem teste.** `C/CashierView.vue:91-95`.
  - Está: o comportamento está certo por leitura, sem prova.
  - Deveria: um teste com o 409, `GET /cashier/current` fora do ar e nova tentativa. Regra: `.cursor/rules/09-frontend.md:27`.
- **N3. O teste da tela não limpa o `localStorage`.** `CT/CashierView.test.ts:24-28`.
  - Está: `selectUnit(11)` grava a unidade (`organization.store.ts:105`), e o teste seguinte começa com ela. Hoje não altera o resultado, porque `useTwoUnits` redefine a unidade.
  - Deveria: `localStorage.clear()` no `afterEach`, como em `CT/cashier.store.test.ts:18`. Regra: isolamento entre testes.

## Pendências a anotar

**T7**
- M3: conferir a frase final de `cashSessionClosed` com a data formatada.
- N1, N2 e N3, já que a T7 edita `CashierView.vue` e os testes dela.
- Preencher de novo os campos da abertura depois do fechamento: `C/CashierView.vue:98-107` só reage quando `status` muda.
- Apagar `actionError` no início de cada ação nova. Hoje só `open()`, a troca de unidade e a recarga o apagam, e o alerta do topo passa a valer para todas as ações.

**T9**
- Registrar na spec o texto `cashier.validation.amountRange` (`F/i18n/pt-BR.ts:462`) e a inclusão de `F/App.vue` na lista de arquivos.

## Não verificado
- Testes, typecheck e build: usei as saídas recebidas; a nova execução do verificador não chegou a esta revisão.
- Mutações: não executadas.
- Tela em navegador, 375 px, contraste e leitor de tela (G8). O roteiro da rodada 1 continua valendo; no passo 8, a segunda aba deve mostrar a mensagem e o caixa já aberto.
