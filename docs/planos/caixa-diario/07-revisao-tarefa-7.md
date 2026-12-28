# Revisão independente da T7 (front: Esc no BaseSheet, folha de movimento e fechamento): G5, G6 e G10

> Veredito em vigor: **APROVADA**, na "2ª rodada (28/12)", no fim do arquivo. Abaixo, a 1ª rodada como foi escrita (as linhas citadas são as do código daquela rodada). O roteiro de smoke está atualizado.

**Veredito: CORRIGIR (reprovada neste ciclo).** ACs: 5 ✅, 0 ❌. 0 CRITICAL, 2 IMPORTANTE, 4 MENOR. G5 ✅, G6 ❌ (I1), G10 ❌ (I2).

Os ACs estão cumpridos e provados. Falta o teste do descarte da resposta atrasada do fechamento, e a folha perde o envio quando é fechada no meio dele.

Revisado: mudanças não commitadas sobre `9576c22`. `F` = `frontend/src`, `C` = `F/Domain/Cashier`, `CT` = `C/__tests__`, `OC` = `backend/src/Domain/Orchestrator/Cashier`.

**Método.** Leitura do diff, dos arquivos novos, da spec e da API. Não rodei testes nem fiz mutações: G3 e G4 são as saídas recebidas do verificador, e "falharia" ou "passaria" é conclusão por leitura.

## ACs (G5)

| AC | Código | Teste | Falharia sem o código? | |
|---|---|---|---|---|
| AC47 | `F/components/ui/BaseSheet.vue:38-39` | `F/components/ui/BaseSheet.test.ts` › `escape closes an open listbox before the sheet` (`:123`); sem lista: `closes with Escape without notifying a listener underneath` (`:107`) | Sim. Sem a linha 39, o primeiro Esc emite `close` | ✅ |
| AC29 | `C/CashMovementSheet.vue:40-68,75-104,120-172` | `CT/CashMovementSheet.test.ts` › `advance asks for the barber` (`:35`), `the barber list leaves out removed and inactive members` (`:64`), `expense requires a description` (`:94`), `asks to confirm when the balance would go negative` (`:133`), `shows the translated API error` (`:190`) | Sim. Confere campo, ordem, corpo enviado, dois toques, "Desistir", ausência de `window.confirm` e o texto digitado | ✅ |
| AC30 | `C/CashierCloseForm.vue:31-102,109-161` | `CT/CashierCloseForm.test.ts` › `shows the difference while typing` (`:35`), `an empty count is an error` (`:55`), `refuses a carry over above the count` (`:76`), `closes after confirming` (`:98`) | Sim. Inclui região `aria-live`, zero digitado aceito, corpo enviado, resumo e "Abrir novo caixa" | ✅ |
| AC31 (fechamento) | `C/CashierCloseForm.vue:127` | `CT/CashierCloseForm.test.ts` › `explains the difference when no cash sale was recorded` (`:152`); a ausência com vendas está em `:160` | Sim | ✅ |
| Remover movimento | `C/CashMovementRow.vue`; `C/CashierView.vue:114-121,239` | `CT/CashierView.test.ts` › `removes a movement after confirming` (`:269`) | Sim. Confere `size-11`, `aria-label`, dois toques, "Desistir", a chamada, o saldo e o foco | ✅ |

Todos os nomes de teste exigidos existem, em AAA.

### Pendências da revisão da T6

| Pendência | Prova | |
|---|---|---|
| M3, frase com a data | `CT/CashierView.test.ts:305` confere a frase inteira, com "16 de out" | ✅ |
| N1, resposta atrasada na tela | `CT/CashierView.test.ts:194`: a recusa antiga chega durante o envio novo; sem `current === sends` (`C/CashierView.vue:91,93`) apareceria o alerta e o botão seria liberado | ✅ |
| N2, 409 e falha na recarga | `CT/CashierView.test.ts:238` | ✅ |
| N3, `localStorage.clear()` no `beforeEach` | Presente em `CT/CashierView.test.ts` e nos dois testes novos | ✅ |
| Preencher a abertura depois do fechamento | `CT/CashierView.test.ts:365` | ✅ |
| Apagar `actionError` no início de cada ação | `CT/CashierView.test.ts:324`, com três casos | ✅ |

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
- **I1. O descarte da resposta atrasada do fechamento não tem teste.** `C/cashier.store.ts:60,70`.
  - Está: `close()` tem conferência própria (`asked !== clears`), fora de `applyAnswer`. `CT/cashier.store.test.ts` não mudou, e nenhum teste cita `closedSession`. Remover a linha 60, ou a limpeza da linha 70, passaria com a suíte verde.
  - Risco: sem a linha 60, um fechamento da unidade A respondido depois da troca põe o caixa fechado de A, com valores, no store da unidade B. O código atual está certo; falta a prova.
  - `addMovement` e `removeMovement` usam `applyAnswer` (`:47-51`), já provado pela abertura em `CT/cashier.store.test.ts:106`.
  - Deveria: dois casos em `CT/cashier.store.test.ts`, no molde de `:106-127`. (1) Reter `POST /cashier/current/close`, chamar `selectUnit(11)`, liberar e conferir `closedSession` e `session` nulos. (2) Fechar, trocar de unidade e conferir `closedSession` nulo. Regra: `gates.md`, G6; é o mesmo critério do I1 da T6.
- **I2. Fechar a folha durante o envio perde o resultado e permite lançar duas vezes.** `C/CashMovementSheet.vue:30,87-98,121`; `C/CashierView.vue:229-230,247`.
  - Está: Esc, o X e o toque fora fecham a folha mesmo com o envio em andamento. `isSending` e `apiError` são locais e somem com ela, e a tela não sabe do envio: "Novo movimento", "Fechar caixa" e "Remover" continuam ativos.
  - Efeitos: (a) a falha some sem aviso, e a dona acha que lançou; (b) com a rede lenta ela não vê o movimento, reabre a folha e lança de novo, e o tipo despesa grava duas despesas (`OC/Actions/AddCashMovement.php:46-54`); (c) se ela fechar o caixa antes de a resposta chegar, `apply` (`C/cashier.store.ts:27-33`) mostra o caixa como aberto de novo.
  - Deveria: não fechar a folha enquanto envia (ignorar o `close` do `BaseSheet` com `isSending`), sem mexer no `BaseSheet`. Alternativa: levar o envio para a tela, com o `send` de `CashierView.vue:85`. Teste: reter o `POST`, apertar Esc e conferir a folha aberta; liberar uma recusa e conferir o alerta. `sends once while the answer is on its way` (`CT/CashMovementSheet.test.ts:214`) só cobre o reenvio com a folha aberta. Regra: AC29 ("erro da API aparece traduzido e a folha continua aberta"). O projeto já trata esse caso em `F/Domain/Schedule/AgendaActionSheet.vue:26`.

### MENOR
- **M1. O limite do valor contado não tem teste.** `C/CashierCloseForm.vue:47,52,58`.
  - Está: nenhum caso digita mais de R$ 1.000.000,00 nem valor negativo. Trocar o limite passaria.
  - Deveria: um `it.each` como o de `CT/CashMovementSheet.test.ts:116-131`. Regra: G5, limites iguais aos da API.
- **M2. "Abrir novo caixa" perde o foco.** `C/CashierView.vue:250`; `C/CashierCloseForm.vue:123`.
  - Está: o botão some na recarga e nada recebe o foco; quem usa teclado ou leitor de tela volta ao início da página.
  - Deveria: focar o título "Abrir caixa" depois da recarga, como já se faz em `C/CashierCloseForm.vue:106`. Regra: `02-spec.md:237`, no mesmo espírito.
- **M3. A folha não é testada na troca de unidade.** `C/CashierView.vue:161`.
  - Está: remover a linha passaria. `?movimento=1` ficaria no endereço e a folha reabriria, vazia, na unidade nova. Nenhum dado da anterior apareceria.
  - Deveria: um caso que abra a folha, chame `selectUnit(11)` e confira que não há diálogo depois da recarga. Regra: AC34.
- **M4. Dois textos fora da tabela da spec.** `F/i18n/pt-BR.ts:495,499` (`movementAmountRange`, `countedRange`).
  - Está: redigidos na execução. Estão no i18n, não são texto solto.
  - Deveria: registrar na spec, na T9, junto com `amountRange` (`03-tarefas.md:402`).

## Pontos pedidos

**G6 ❌, só por I1**
- Troca de unidade e saída: `clear()` apaga também `closedSession` (`C/cashier.store.ts:66-73`) e é chamado em `F/Domain/Tenant/organization.store.ts:118` e `F/App.vue:92`. A tela sai do estado pronto e desmonta folha e formulário, com o que foi digitado.
- Só a dona: nenhuma rota mudou; vale a guarda da T6, e a API confere o papel na primeira linha de cada Action do diff.
- Nenhum texto solto nos `.vue` do caixa; `0,00` é exemplo de formato, igual ao da abertura. Sem `window.confirm`.

**Contrato com a API ✅**
- Rotas e métodos: `C/cashier.api.ts:118-147` e `OC/Routes/api.php:10-12`. O fechamento devolve o caixa, não o `CashierData` (`OC/Controllers/CashierController.php:48`), e o front trata assim.
- Limites iguais: valor de 1 a 10.000.000 e descrição de 40 (`OC/Data/AddCashMovementData.php:28,31`); contado até 100.000.000, o que fica até o contado e nota de 120 (`OC/Data/CloseCashierData.php:22-27`).
- `staff_id` só vai no vale; nulo nos outros tipos. Códigos e status da API falsa batem com `backend/src/Domain/Cashier/Exceptions/`, inclusive `business_date` no 409.

**Dinheiro ✅.** Contas em centavos inteiros. Contado vazio é erro e zero digitado vale. A diferença final vem da API. Saída igual ao saldo não pergunta; um centavo acima pergunta.

**BaseSheet ✅ por leitura.** Só `SelectField` usa `aria-haspopup="listbox"` em `F`, e nenhum dos 4 consumidores antigos o tem dentro da folha: para eles o Esc segue igual. A lista fecha ao perder o foco (`SelectField.vue:179`), então não sobra lista aberta prendendo a folha. Nenhum assert existente mudou.

**Acessibilidade ✅ por leitura, menos M2.** Regiões `aria-live` sempre presentes, foco no campo inválido, foco de volta depois de "Desistir" e da remoção, botões novos de 44 px.

**Escopo ✅.** Só arquivos da lista da T7. Sem histórico nem reabertura antes da hora.

**Observação, fora da tarefa.** `F/utils/currency.ts:13` lê "1.500", sem vírgula, como R$ 1,50 (já anotado na T6). No fechamento, a diferença na tela ajuda a notar; no movimento, não há aviso.

## Não verificado
- Testes, typecheck, build e audit: usei as saídas recebidas. Mutações não executadas.
- Tela em navegador, 375 px, contraste e leitor de tela (G8).
- Lista de profissionais dentro da folha. O formulário rola (`C/CashMovementSheet.vue:124`), mas `SelectField` mede o espaço pela janela (`SelectField.vue:47-55`). Com 6 ou mais profissionais a lista pode ficar cortada pela borda da folha. Se o passo 4 do smoke confirmar, vira correção.

## Roteiro de smoke (G8), em 375 px e no desktop
Atualizado na 2ª rodada: mudaram os passos 6, 7, 11 e 13.

1. Entrar como dona, abrir o caixa e tocar em "Novo movimento". Lançar uma reposição: a folha fecha e o movimento, o saldo e as entradas aparecem.
2. Lançar uma despesa sem descrição: aparece o erro e o foco vai para o campo. Com descrição: lança, e aparece uma vez em Despesas.
3. Escolher "Vale", digitar o valor, abrir a lista de profissionais e apertar Esc: fecha só a lista e o valor continua. Segundo Esc: fecha a folha.
4. Com 6 ou mais profissionais ativos, abrir a lista: todos podem ser vistos e escolhidos, inclusive o primeiro e o último. Conferir que removidos e inativos não aparecem.
5. Lançar uma sangria maior que o saldo: aparece a pergunta. Testar "Desistir" e depois o segundo toque em "Lançar".
6. Com a rede lenta, tocar em "Lançar" e, antes da resposta, tentar Esc, o X e o toque fora: a folha continua aberta. Com a resposta, fecha e o movimento aparece uma vez. Repetir com a rede desligada: o erro aparece, o digitado continua e a folha volta a fechar.
7. Botão voltar do celular com a folha aberta, sem envio: fecha a folha, não a tela. Durante o envio a folha também fecha (N1, conhecido): anotar se o movimento aparece depois.
8. Remover um movimento: "Desistir" mantém; "Remover" tira da lista e corrige o saldo.
9. "Fechar caixa" com o contado vazio: erro. Digitar valores acima, abaixo e iguais ao previsto: "Sobra", "Falta" e "Confere".
10. Pôr em "Fica para o próximo caixa" mais que o contado: erro. Corrigir, confirmar em "Fechar" e conferir o resumo.
11. "Abrir novo caixa": o valor inicial é o que ficou, a observação está vazia e o foco (teclado ou leitor de tela) está no título "Abrir caixa".
12. Em duas abas, fechar o caixa em uma e, na outra, tentar lançar, remover e fechar: mensagem traduzida e tela atualizada.
13. Com duas unidades, trocar de unidade no meio do fechamento e também no resumo de caixa fechado: nenhum valor da anterior permanece e nenhuma folha reabre.
14. Demais folhas, com Esc no primeiro toque: ações da agenda (`AgendaActionSheet`), "Mais" do menu, perfil do profissional e remoção de profissional na equipe.
15. Em 375 px: sem rolagem horizontal, e os botões da folha alcançáveis com o teclado do celular aberto.

## 2ª rodada (28/12)

**Veredito: APROVADA.** ACs: 5 ✅, 0 ❌. Achados novos: 0 CRITICAL, 0 IMPORTANTE, 1 MENOR (N1). G5 ✅, G6 ✅, G10 ✅.

I1, I2, M1, M2 e M3 estão corrigidos. M4 segue para a T9, como combinado.

**Método.** Leitura do código atual. Não rodei testes nem fiz mutações: "falharia" é conclusão por leitura. Saídas recebidas do verificador: typecheck exit 0; 153 testes em `ui` e `Cashier`; 1149 na suíte inteira; build exit 0; sem warnings do Vue.

### Achados da 1ª rodada

| Achado | Código atual | Prova | |
|---|---|---|---|
| I1, resposta atrasada do fechamento | `C/cashier.store.ts:60` | `CT/cashier.store.test.ts` › `drops a closing answered after the unit changes` (`:129`). Sem a linha 60, `closedSession` receberia o caixa da unidade anterior e `:146` falharia; nada no teste recarrega o store e esconde isso | Corrigido |
| I1, `closedSession` esquecido na troca | `C/cashier.store.ts:70` | `forgets the closed session when the unit changes` (`:150`). Confere antes que havia caixa fechado (`:158`); sem a linha 70, `:164` falharia | Corrigido |
| I2, fechar a folha durante o envio | `C/CashMovementSheet.vue:107-109,126` | `CT/CashMovementSheet.test.ts` › `stays open while sending, so a refusal is not lost` (`:232`): retém o `POST`, tenta Esc e o X, libera a recusa e confere alerta, valor, descrição, um só envio e a folha fechando depois. Sem a guarda, a folha sumiria e o alerta também | Corrigido |
| M1, limite do contado | `C/CashierCloseForm.vue:47,52` | `CT/CashierCloseForm.test.ts` › `refuses the count "%s"` (`:76`), com `1.000.000,01` e `-0,01`: um centavo além de cada ponta | Corrigido |
| M2, foco depois de "Abrir novo caixa" | `C/CashierView.vue:136-140,258,261` | `CT/CashierView.test.ts` › `moves the focus to the opening form after a closing` (`:388`) | Corrigido |
| M3, folha na troca de unidade | `C/CashierView.vue:169` | `closes the movement sheet when the unit changes` (`:404`). Espera a recarga da unidade 11 com caixa aberto; sem a linha 169, a folha reabriria | Corrigido |
| M4, textos fora da spec | `F/i18n/pt-BR.ts:495,499` | Fica para a T9 | Pendente, de propósito |

O toque fora não tem passo próprio no teste do I2. Ele emite o mesmo `close` do X (`F/components/ui/BaseSheet.vue`, camada escura e botão do cabeçalho), que passa por `dismiss`: coberto por leitura.

O `BaseSheet.vue` tem só a mudança do AC47 (`:38-39`); a correção do I2 não mexeu nele.

### ACs (G5 ✅)
Os testes da tabela da 1ª rodada continuam lá, com os mesmos asserts. Só mudaram as linhas em `CT/CashierCloseForm.test.ts`: `refuses a carry over above the count` (`:91`), `closes after confirming` (`:113`), `explains the difference when no cash sale was recorded` (`:167`).

### Achado novo

- **N1 (MENOR). O botão voltar ainda fecha a folha durante o envio.** `C/CashierView.vue:255`; `F/composables/useQueryOverlay.ts:20-26,35`.
  - Está: abrir a folha cria uma entrada no histórico (`useQueryOverlay.ts:26`). O voltar tira `?movimento=1` do endereço, `isOpen` vira falso e o `v-if` desmonta a folha, sem passar por `dismiss` (`C/CashMovementSheet.vue:107`).
  - O que acontece com o envio: ele continua. Se der certo, `store.addMovement` atualiza a tela e o movimento aparece; o `emit('close')` de um componente desmontado não faz nada, então não há um segundo "voltar". Se falhar, a mensagem se perde (`:92`). Em caso de caixa fechado em outra aba, a tela também não recarrega, porque `isOutdated` só é marcado depois da desmontagem (`:93,119-121`).
  - Enquanto a resposta não chega, os botões da tela seguem ativos, porque ela não sabe do envio (`C/CashierView.vue:38,237-238`). Restam, por esse caminho, os efeitos (a), (b) e (c) do I2.
  - Gravidade: **não bloqueia; vira pendência anotada.** Exige voltar na janela curta do envio, o sucesso aparece na tela e o movimento repetido pode ser removido. Os ACs não tratam desse caminho.
  - Deveria: enviar pela tela, com o `send` de `C/CashierView.vue:86`. Assim `isSending` trava os botões mesmo sem a folha, e a recusa aparece em `actionError` quando a folha já saiu. Teste: reter o `POST`, tirar `?movimento=1` pelo roteador, conferir os botões desabilitados, liberar a recusa e conferir o alerta. Regra: AC29. Sugestão: T8, que já edita `CashierView.vue`.

### G6 ✅
- Isolamento entre unidades: provados o descarte da resposta atrasada (abertura e fechamento), a limpeza do caixa fechado e a folha fechada na troca.
- Nenhuma string solta nos `.vue` do caixa; `0,00` é formato. Textos novos em `F/i18n/pt-BR.ts`.

### Regressão ✅
- Escopo: só `F/Domain/Cashier/**`, `BaseSheet.vue`, `BaseSheet.test.ts` e `pt-BR.ts`, além deste parecer.
- Asserts: nos testes que já existiam, as linhas removidas são importações e uma preparação (`installFakeCashierApi()`, trocada por outra com rotas próprias). Nenhum assert removido ou afrouxado.

### Pendências MENOR a anotar
- N1: T8.
- M4: T9, junto com `amountRange` (`03-tarefas.md:402`).

### Não verificado
- Execução dos testes, do typecheck e do build por mim; mutações.
- Navegador, 375 px, leitor de tela e o voltar em aparelho real (G8, sem navegador na nuvem).
- Lista com 6 ou mais profissionais dentro da folha: continua dependendo do passo 4 do smoke.
- Conexão presa: o cliente HTTP não define tempo limite (`F/http/client.ts:90`). Se a rede travar sem erro, a folha espera o navegador desistir, e só o voltar a fecha. Não medido.
