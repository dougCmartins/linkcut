# Revisão independente da T8 (front: histórico, detalhe, reabrir e texto de Despesas): G5, G6 e G10

**Veredito atual: APROVADA (2ª rodada, no fim do arquivo).** O texto a seguir é o da 1ª rodada.

**Veredito: CORRIGIR.** ACs: 3 ✅, 1 ❌ (AC32, só por falta de prova). 0 BLOQUEANTE, 1 IMPORTANTE, 5 MENOR. G5 ❌ (I1), G6 ✅, G10 ❌ (I1).

O código cumpre os quatro ACs por leitura. Falta um teste: nada confere os valores do resumo no detalhe do caixa. A correção é só no teste.

Revisado: mudanças não commitadas sobre `48bae37`. `F` = `frontend/src`, `C` = `F/Domain/Cashier`, `CT` = `C/__tests__`, `OC` = `backend/src/Domain/Orchestrator/Cashier`.

**Método.** Leitura do diff, dos arquivos novos, da spec e da API. Não rodei testes nem fiz mutações, e não recebi a saída do G3 (roda em paralelo). "Falharia" e "passaria" são conclusões por leitura. A aprovação depende também do G3 verde.

## ACs (G5)

| AC | Código | Teste | O que prova | |
|---|---|---|---|---|
| AC32, histórico | `C/CashierHistoryView.vue` | `CT/CashierHistoryView.test.ts` › `lists sessions and movements of the period` (`:35`), `loads the next slice` (`:65`), `filters movements by kind` (`:80`), `starts the period from the API today` (`:105`), `shows empty and error` (`:123`) | Abas e painéis, "Aberto"/"Fechado", valores, total por tipo, cursor, "Todos", período do `today` da API, vazio e erro | ✅ |
| AC32, reabrir | `C/CashSessionView.vue:75-100,163-176` | `CT/CashSessionView.test.ts` › `reopens after confirming` (`:48`), `shows the already open error` (`:71`) | Dois passos, "Desistir" não envia, vai para o caixa, 409 traduzido | ✅ |
| AC32, "o detalhe mostra o resumo" | `C/CashSessionView.vue:42-61,151-161` | nenhum | Ver I1 | ❌ |
| AC34 (parte) | `C/CashierHistoryView.vue:136-142`; `C/CashSessionView.vue:102-110` | `CT/CashierHistoryView.test.ts` › `reloads when the unit changes` (`:152`); `CT/CashSessionView.test.ts` › `leaves the detail when the unit changes` (`:84`) | Recarga com `X-Unit` 11 e descarte da resposta retida da unidade 10; o detalhe volta para `/painel/caixa` | ✅ |
| AC48 | `F/i18n/pt-BR.ts:529` | grep do texto antigo em `frontend/src`: 0 resultados | Texto novo igual ao da spec. Os testes de `ExpensesView` dependem do G3 | ✅ |
| AC49 (fim) | `F/Dashboard/PanelNav.vue:31`; `F/router.ts:82-93` | `F/Dashboard/__tests__/PanelNav.test.ts` › `marks more as active on the cashier routes` (`:84`) | Usa as três rotas reais no lugar das provisórias | ✅ |

Na contagem, o AC32 vale como um AC, ❌. Todos os nomes de teste exigidos existem.

### Pendências recebidas

| Pendência | Prova | |
|---|---|---|
| N1 da T7, voltar durante o envio | `C/CashierView.vue:88-99,122-125`; `CT/CashMovementSheet.test.ts:265` retém o POST, tira `?movimento=1` pelo roteador, confere os botões travados e depois o alerta | ✅ |
| Foco quando a recarga de "Abrir novo caixa" falha | `C/CashierView.vue:148-153`; `CT/CashierView.test.ts:404` | ✅ |
| Lista de profissionais cortada pela folha | Condicionada ao smoke do dono; continua em aberto | não se aplica ainda |
| Nota da T4, `movements` nulo e totais dos 4 tipos | `C/cashier.api.ts:77,129`; a API falsa devolve `null` na lista e totais sem o filtro de tipo | ✅ |

## Achados

### BLOQUEANTE
Nenhum.

### IMPORTANTE
- **I1. O resumo do detalhe não tem teste.** `C/CashSessionView.vue:42-61,151-161`.
  - Está: `CT/CashSessionView.test.ts:51-53` confere só "Fechado", a descrição do movimento e a ausência de "Remover". Apagar o saldo previsto e a lista de valores, ou trocar contado por diferença, passaria.
  - Deveria: um caso que abra o caixa fechado com valores todos distintos e confira saldo previsto, valor inicial, vendas em dinheiro, os quatro tipos, contado, diferença ("Sobra de"/"Falta de") e o que fica. Regra: AC32; `gates.md`, G5 ("AC sem prova = ❌").

### MENOR
- **M1. Sair do detalhe durante a reabertura puxa a dona de volta.** `C/CashSessionView.vue:92-93`.
  - Está: `hasLeft` só muda na troca de unidade (`:107`). Se ela tocar em "Voltar" antes da resposta, o sucesso ainda executa `router.push` e a tira da tela onde estiver; a recusa se perde.
  - Deveria: marcar `hasLeft` também em `onUnmounted`, com um teste que retenha o POST e saia da tela. A recusa perdida é aceitável: a lista mostra o estado real. Regra: mesma origem da N1 da T7.
- **M2. Unidade recusada pela API não tira a dona do detalhe.** `C/CashSessionView.vue:106`; `F/Domain/Tenant/organization.store.ts:58-65`.
  - Está: `discardUnit` muda a unidade de A para `null` e depois para a principal. As duas mudanças são ignoradas, e um detalhe já carregado de A continua na tela. Reabrir dali não atinge outra unidade: o id de A dá 404 na principal.
  - Deveria: comparar com a última unidade não nula. Regra: AC34. Caso raro.
- **M3. Partes do histórico sem teste.** `C/CashierHistoryView.vue:65-69,133`.
  - Está: nenhum caso troca o período e confere a nova consulta, nem carrega a segunda fatia de Movimentos. Ali `totals` vem nulo, e os totais da primeira fatia devem continuar na tela.
  - Deveria: um caso para cada um. Regra: AC32.
- **M4. Três textos fora da tabela da spec.** `F/i18n/pt-BR.ts:501-503` (`history.loadingMore`, `history.loadFailed`, `history.loadMoreFailed`).
  - Está: no i18n, mas redigidos na execução.
  - Deveria: registrar na spec, na T9, junto com os textos da T6 e da T7.
- **M5. Repetições pequenas.** `differenceText` está igual em três arquivos (`C/CashierCloseForm.vue:31`, `C/CashierHistoryView.vue:119`, `C/CashSessionView.vue:37`), e `C/CashSessionView.vue:161` usa o texto da observação como `key`, que se repete quando abertura e fechamento têm a mesma nota.
  - Deveria: uma função só em `Domain/Cashier`, e o índice como `key`. Regra: `.cursor/rules/01-philosophy.md:9`.

## Pontos pedidos

**Isolamento (G6 ✅)**
- Histórico: cada recarga abre uma geração nova e esvazia as listas (`C/CashierHistoryView.vue:73-92`). O teste da troca de unidade falharia sem o descarte, porque a linha apareceria duas vezes.
- Store: `clear()` apaga `today`; `reopen` usa `applyAnswer`, já provado na T6; `listSessions` não grava `today` de resposta anterior à limpeza (`C/cashier.store.ts:63-68`). Este último não tem teste próprio, mas `today` é só uma data.
- Saída da conta: `F/App.vue` limpa o caixa quando o usuário sai.
- Barbeiro: as duas rotas têm `requiresOwner` (`F/router.ts:86,92`), exigido para todo caminho `/painel/caixa*` por `F/Dashboard/__tests__/usePanelAccess.test.ts:57-63`. A guarda é `F/Domain/Identity/auth.guard.ts:48`, e a API confere a dona na primeira linha de cada Action.

**Contrato com a API ✅.** Rotas, métodos, `from`, `to`, `kind`, `cursor`, `today`, `next_cursor` e `totals` batem com `OC/Routes/api.php` e `OC/Data/`. "Todos" não envia `kind`. Reabrir devolve `CashierData`, tratado assim. O teto de 366 dias é o mesmo dos dois lados.

**i18n ✅.** Nenhum texto solto nos dois `.vue` novos. Sem `window.confirm` e sem "hoje" do navegador.

**`CashMovementSheet.vue`: escopo legítimo.** A nota da T8 manda enviar pela tela, e o envio estava dentro da folha: não há como cumprir sem editá-la. A mudança se limita ao envio (`busy`, `send` e a recusa). Esc, X, toque fora, confirmação e recarga continuam iguais, e nenhum assert existente mudou. Os testes dela e o de `CashierView` entram pelo mesmo motivo. Registrar os arquivos na T9.

**Resto do escopo ✅.** Nada em `Domain/Finance`, `components/ui` ou `backend/`.

## Não verificado
- Testes, typecheck e build (G3) e mutações.
- Navegador, 375 px, contraste e leitor de tela (G8).
- Lista com 6 ou mais profissionais dentro da folha.

## Roteiro de smoke para o dono (G8)
Fazer em 375 px e repetir no desktop. Em todos os passos: sem rolagem horizontal.

1. Como dona, "Caixa" → "Histórico": abre no mês atual, na aba "Caixas", e "Mais" fica ativo no menu.
2. Conferir um caixa aberto e um fechado: "Aberto"/"Fechado", previsto, contado e diferença.
3. Trocar o período para semana, ano e personalizado. Data final antes da inicial mostra erro.
4. Aba "Movimentos": conferir o total por tipo e filtrar por "Sangria" e "Todos". O total não muda com o filtro.
5. Com mais de 50 itens, "Carregar mais" acrescenta sem repetir, e o total por tipo continua na tela.
6. Abrir um caixa fechado: conferir todos os valores do resumo com os do fechamento. Não há "Remover".
7. "Reabrir caixa" → "Desistir": nada muda. Com outro caixa aberto, "Reabrir" mostra "Já existe um caixa aberto. Feche-o antes."
8. Sem outro aberto, "Reabrir" leva para a tela do caixa, com ele aberto.
9. Com duas unidades: trocar no histórico recarrega com a nova; trocar no detalhe volta para "Caixa". Nenhum valor da anterior permanece.
10. Com a rede lenta, lançar um movimento e apertar o voltar do celular: a folha fecha e os botões ficam travados até a resposta. Repetir sem rede: o erro aparece na tela.
11. "Vale" com 6 ou mais profissionais: a lista aparece inteira.
12. Em Despesas, o subtítulo é "Despesas fixas e avulsas entram no lucro e na margem."
13. Como barbeiro, abrir `/painel/caixa/historico` e `/painel/caixa/historico/1`: os dois voltam para `/painel`.

## 2ª rodada

**Veredito: APROVADA.** ACs: 4 ✅, 0 ❌. Achados novos: 0. G5 ✅, G6 ✅, G10 ✅.

Escopo: correção de I1, M1, M3 e da `key` do M5, e regressão em `C`. As linhas abaixo são as atuais; as da 1ª rodada são anteriores à correção.

| Achado | Prova | |
|---|---|---|
| I1 (AC32, resumo) | `CT/CashSessionView.test.ts:55` › `shows the summary of the closed session`: saldo previsto e as nove linhas, em ordem, com valores todos distintos. Apagar ou trocar uma linha falharia | resolvido |
| M1 | `C/CashSessionView.vue:117-119` marca `hasLeft` ao desmontar; `CT/CashSessionView.test.ts:126` › `stays where she went when the reopening answers after leaving` retém o POST, sai da tela e confere o caminho | resolvido |
| M3, período | `CT/CashierHistoryView.test.ts:105` › `asks again when the period changes`: nova consulta com `from` da semana, `to` e sem cursor | resolvido |
| M3, segunda fatia | `CT/CashierHistoryView.test.ts:119` › `keeps the totals when more movements are loaded`: a API falsa devolve `totals` nulo na segunda fatia, e os totais não mudam | resolvido |
| M5, `key` | `C/CashSessionView.vue:63-68,169`: chaves fixas `opening` e `closing` | resolvido |

**Regressão:** nenhuma encontrada. Rodei `npx vitest run src/Domain/Cashier`: 7 arquivos, 70 testes, todos passam. G3 completo recebido do implementador, não repetido: typecheck ok, 140 arquivos / 1164 testes, build ok. "Falharia" é conclusão por leitura; não fiz mutações.

**Continuam abertos, sem bloquear:** M2 (caso raro), M4 (registrar os textos na T9) e `differenceText` repetida em três arquivos (M5). O smoke do dono (G8) segue pendente.
