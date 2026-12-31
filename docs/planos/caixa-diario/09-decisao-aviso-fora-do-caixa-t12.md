# Caixa diário — decisão dos achados I1 e I2 da revisão da T12 (aviso "fora do caixa")

Data: 2026-12-31 · **decidido pela rotina (revisável pelo dono)** · origem: `07-revisao-tarefa-12.md:19-26` (I1 e I2).
Caminhos: `F/` = `frontend/src/`, `FCx` = `F/Domain/Cashier/__tests__`.

**Estado de aplicação.** Este arquivo só traz a decisão e os textos prontos. Nada foi editado em código, em `02-spec.md`,
em `03-tarefas.md` nem em `00-status.md`: os blocos das seções 5 e 6 precisam ser colados pelo orquestrador, e a seção 3 é
o que o implementador muda dentro da própria T12.

**Resumo.** As duas decisões cabem na T12 (só `CashierView.vue`, `i18n/pt-BR.ts` e `CashierView.test.ts`). **Não há T12b.**
Nada aqui toca preço, cobrança ou ADR aceito; não há pergunta nova para o dono.

| Estado da tela | `cash_sales` = 0 e `unassigned.count` = 0 | `unassigned.count` > 0 (qualquer `cash_sales`) |
|---|---|---|
| Resumo (sem fechar) | `noCashSalesHint` (como hoje) | só o aviso "fora do caixa" + botão "Incluir no caixa" |
| Fechando | `noCashSalesHint` dentro do formulário (como hoje) | aviso "fora do caixa" **de fechamento**, sem botão, acima do formulário; o formulário segue como hoje |

---

## 1. Decisão de I1 — um aviso de cada vez no resumo, e o texto volta ao da spec

**Escolha: as duas propostas da revisão, juntas, porque cada uma resolve uma metade.**
1. No resumo, o `noCashSalesHint` **não aparece** enquanto `unassigned.count > 0`. O aviso "fora do caixa" toma o lugar dele.
2. O texto do aviso deixa de dizer "de comandas" e volta ao texto que a spec escreveu (`02-spec.md:277`).

**Fundamento.**
- O `noCashSalesHint` promete que "a diferença do fechamento vai incluir esse valor" (`F/i18n/pt-BR.ts:449-450`) ao lado de um
  botão que existe para a diferença **não** incluir (`F/Domain/Cashier/CashierView.vue:262-264`; R7, `02-spec.md:75`). Com o
  botão na tela, a frase que vale é a do botão.
- Esconder não tira informação de ninguém: depois de "Incluir no caixa", `cash_sales` passa a ser > 0 e o `noCashSalesHint`
  some de qualquer jeito pelo próprio AC31 (`02-spec.md:117`). Ou seja, nesse caminho a dona nunca chegaria a precisar dele.
- A spec já usa "um de cada vez" para os avisos do caixa (AC28, `02-spec.md:114`); aqui vale o mesmo critério.
- O texto "de comandas" não está na spec (`02-spec.md:277`: "{amount} em dinheiro recebido fora do caixa.") e é ele que bate
  de frente com "nenhuma venda ... registrada em comanda" (`02-spec.md:250`). Voltar ao texto da spec fecha também o menor 1
  da revisão (`07-revisao-tarefa-12.md:30`), na parte do texto.

**Por que não só uma das duas.**
- **Só esconder:** durante o fechamento os dois textos voltam a ficar juntos (decisão de I2, abaixo: o aviso continua
  visível, e o `noCashSalesHint` do formulário está em `F/Domain/Cashier/CashierCloseForm.vue:124`, arquivo fora da T12). Com
  "de comandas" o desmentido reapareceria ali.
- **Só trocar o texto:** sobra, no resumo, a promessa "a diferença vai incluir esse valor" ao lado do botão que evita isso
  (segunda metade do achado, `07-revisao-tarefa-12.md:24`).

**Chave.** Fica `cashier.unassigned.warning`, como está no código (`F/i18n/pt-BR.ts:454`), e não `unassigned.notice` da spec.
Fato: as irmãs no mesmo bloco chamam-se `overnightWarning` e `reopenedWarning` (`F/i18n/pt-BR.ts:451-452`), e renomear
mexeria em código e teste sem mudar nada para a dona. A spec recebe a errata (seção 5).

## 2. Decisão de I2 — opção A: o aviso fica no fechamento, sem o botão, e diz o que fazer

**Escolha: A.** Com "Fechar caixa" aberto, o aviso "fora do caixa" **continua visível** em `CashierView.vue`, acima do
formulário, com um texto próprio de fechamento; **só o botão some**. Para incluir, a dona desiste do fechamento (o botão
"Desistir" do formulário, `CashierCloseForm.vue:154`) e toca "Incluir no caixa".

**Fundamento.**
- R2 e R3 (`02-spec.md:70-71`): o dinheiro de fora não está no previsto, mas está na gaveta e entra no contado; a diferença
  sai como "Sobra" sem explicação. A tela precisa dizer isso no momento da contagem, que é quando a diferença aparece
  (`CashierCloseForm.vue:33-36,133`).
- O custo de calar é maior do que parece: se a dona fecha sem incluir e abre o caixa de amanhã, o dinheiro das comandas de
  hoje vira "data anterior" e **não é oferecido por caixa nenhum** (R7, `02-spec.md:75`; limite registrado em
  `00-status.md:107`). Só reabrindo o caixa de hoje ela o recupera. Por isso "deixar como está" não serve.
- O padrão da T7 (`00-status.md:56`: "com ele aberto, remover movimento fica oculto") é sobre **ações**, não sobre avisos:
  o botão some, como "Remover" (`CashierView.vue:279`, `:removable="!isClosing"`) e "Novo movimento" (`:268-269`). O aviso é
  informação e fica, como o `noCashSalesHint`, que também não some no fechamento (migra para o formulário,
  `CashierCloseForm.vue:124`).
- Cabe inteiro na T12: `CashierView.vue` e `i18n/pt-BR.ts` estão na lista de arquivos (`03-tarefas.md:493`).

**Alternativas descartadas.**
- **B (frase e botão dentro do formulário, T12b):** o botão dentro do fechamento contraria o padrão da T7 e muda o previsto
  com o valor contado já digitado; além disso a inclusão usa o `isSending` da tela (`CashierView.vue:136-139`) e o formulário
  tem o dele (`CashierCloseForm.vue:27`), então "Incluir" e "Fechar" poderiam ser tocados ao mesmo tempo. Exigiria arquivo
  fora da T12 e testes de corrida para ganhar um toque a menos. A frase sozinha a opção A já entrega, sem tocar o formulário.
- **A' (aviso e botão visíveis no fechamento, só em `CashierView.vue`):** mesmo problema dos dois envios simultâneos e do
  padrão da T7; e `includeUnassigned` leva o foco para o título "Movimentos" (`CashierView.vue:140-142`), tirando a dona do
  formulário no meio da contagem.
- **C (deixar como está e registrar o limite):** falsa "Sobra" sem explicação e risco de o dinheiro ficar sem caixa (acima).

**T12b: não é necessária.** `CashierCloseForm.vue` não é tocado.

**Convivência dos dois textos no fechamento (conferida).** Com `cash_sales` = 0 e dinheiro de fora, a dona lê o aviso de
fechamento (texto abaixo) e, dentro do formulário, o `noCashSalesHint`. Os dois dizem a mesma consequência ("a diferença do
fechamento vai incluir esse valor"), um para o dinheiro registrado fora do caixa e outro para o dinheiro nunca registrado;
sem "de comandas", "neste caixa" e "fora do caixa" não se desmentem.

## 3. Textos exatos (pt-BR, `cashier.unassigned.*`)

| Chave | Situação | Texto |
|---|---|---|
| `cashier.unassigned.warning` (muda) | resumo, sem fechar | `{amount} em dinheiro recebido fora do caixa.` |
| `cashier.unassigned.closingWarning` (nasce) | com "Fechar caixa" aberto | `{amount} em dinheiro recebido fora do caixa não entra no saldo previsto. Se estiver na gaveta, a diferença do fechamento vai incluir esse valor. Para incluir, desista do fechamento e toque em "Incluir no caixa".` |
| `cashier.unassigned.include` (não muda) | botão | `Incluir no caixa` |
| `cashier.noCashSalesHint` (não muda) | — | como está em `F/i18n/pt-BR.ts:449-450` |

Notas de redação: "saldo previsto" é o rótulo de `cashier.summary.expected` (`pt-BR.ts:443`); "a diferença do fechamento
vai incluir esse valor" repete de propósito a frase do `noCashSalesHint`; o nome do botão entre aspas segue as irmãs
(`pt-BR.ts:16,780`). "Desista do fechamento" em vez de "toque em Desistir" porque, no passo de confirmação, o "Desistir"
só volta um passo (`CashierCloseForm.vue:79-82,148`). Nenhum texto promete dinheiro de outros dias (nota da T11b,
`03-tarefas.md:488`).

## 4. O que o implementador muda (dentro da T12)

- `frontend/src/Domain/Cashier/CashierView.vue:254` — a condição do `noCashSalesHint` ganha `&& store.unassigned.count === 0` (fica `cashSalesInCents === 0 && unassigned.count === 0 && !isClosing`).
- `frontend/src/Domain/Cashier/CashierView.vue:258-264` — o bloco do aviso perde o `&& !isClosing` (fica `v-if="store.unassigned.count > 0"`); o texto em `:260` usa `cashier.unassigned.closingWarning` quando `isClosing` e `cashier.unassigned.warning` senão, com o mesmo `amount`; o `BaseButton` de `:262` ganha `v-if="!isClosing"`.
- `frontend/src/i18n/pt-BR.ts:454` — `warning` passa ao texto da seção 3 e nasce `closingWarning` logo abaixo, antes de `include`.
- `frontend/src/Domain/Cashier/__tests__/CashierView.test.ts` — os 3 casos da seção abaixo; nenhum assert existente muda.

Não tocar: `CashierCloseForm.vue`, `CashierCloseForm.test.ts`, `components/ui/*`, `backend/`. O comentário de `:253`
("While closing, the form shows it.") continua verdadeiro.

Conferido por leitura que os testes existentes seguem valendo: `includes the cash received outside the session`
(`CashierView.test.ts:178-195`) e os outros dois usam `/fora do caixa/` e o valor, que o texto novo mantém;
`explains the difference when no cash sale was recorded` (`:170-176`) usa o `unassigned` padrão `{0, 0}`
(`FCx/fakeCashierApi.ts:51`); o de `CashierCloseForm.test.ts:167-173` também. **Não executado** — a rotina roda a suíte.

### Casos de teste exigidos (`FCx/CashierView.test.ts`, AAA, no bloco dos vizinhos de `:178-250`)

1. `shows only the outside cash warning while cash is outside the session` — arranjo: `sessionBody({ cash_sales_in_cents: 0 })`
   e `unassigned: { total_in_cents: 4_500, count: 2 }`. Asserts: o aviso `/fora do caixa/` com `money(4_500)` e o botão
   "Incluir no caixa" existem; `screen.queryByText(NO_SALES)` é `null`. **Tem de cair** se `&& store.unassigned.count === 0`
   sair de `CashierView.vue:254`. É o caso que guarda a combinação do I1.
2. `keeps the outside cash warning without the button while closing` — mesmo arranjo; ato: tocar "Fechar caixa". Asserts:
   existe o texto `/fora do caixa não entra no saldo previsto/` com `money(4_500)` e `/desista do fechamento/`; o botão
   "Incluir no caixa" é `null`; `screen.getAllByText(NO_SALES)` tem tamanho 1 e está dentro do `form` (o do formulário, como
   em `CashierCloseForm.test.ts:172`). **Tem de cair** se o `&& !isClosing` voltar a `:258`, se o botão perder o
   `v-if="!isClosing"` ou se o texto de fechamento for trocado pelo do resumo.
3. `offers the inclusion again after giving up the closing` — mesmo arranjo; ato: "Fechar caixa" e depois "Desistir".
   Asserts: o botão "Incluir no caixa" voltou; `/não entra no saldo previsto/` é `null`; `/fora do caixa/` com
   `money(4_500)` continua; `screen.queryByText(NO_SALES)` é `null`. Guarda o caminho que o texto de fechamento manda seguir.

Prova de mutação (G5), a anotar em `06-gates-tarefa-12.md`: desfazer cada uma das três condições da seção 4 e registrar o
teste que cai. Comando: `cd frontend && npx vitest run src/Domain/Cashier src/Domain/Sales`.

## 5. Errata da spec (`02-spec.md`) — a colar pelo orquestrador

**AC31 (`:117`)** — acrescentar ao fim do item:
> **Errata de 31/12/2026, decidida pela rotina (revisável):** no resumo, enquanto houver dinheiro fora do caixa (`unassigned.count` > 0), o aviso "fora do caixa" toma o lugar do `noCashSalesHint` (um de cada vez, como no AC28); no fechamento o `noCashSalesHint` continua no formulário (D26; `09-decisao-aviso-fora-do-caixa-t12.md`). Teste: `CashierView.test.ts` › `shows only the outside cash warning while cash is outside the session`.

**AC46 (`:137`)** — acrescentar ao fim do item:
> **Errata de 31/12/2026, decidida pela rotina (revisável):** com "Fechar caixa" aberto, o aviso continua visível com o texto `unassigned.closingWarning` e sem o botão "Incluir no caixa"; ao desistir do fechamento o botão volta (D27). Teste: `CashierView.test.ts` › `keeps the outside cash warning without the button while closing`, `offers the inclusion again after giving up the closing`.

**Tabela de textos (`:277`)** — trocar a linha por:
> | `unassigned.warning` / `unassigned.include` (Fase B) | {amount} em dinheiro recebido fora do caixa. / Incluir no caixa |
> | `unassigned.closingWarning` (Fase B; com "Fechar caixa" aberto) | {amount} em dinheiro recebido fora do caixa não entra no saldo previsto. Se estiver na gaveta, a diferença do fechamento vai incluir esse valor. Para incluir, desista do fechamento e toque em "Incluir no caixa". |

**Tabela de decisões (depois da D25, `:344`)** — duas linhas novas (são duas decisões; se o orquestrador preferir uma só, junte na D26):
> | D26 | `noCashSalesHint` × aviso "fora do caixa" no resumo | Um de cada vez: com `unassigned.count` > 0 o resumo mostra só o aviso "fora do caixa"; o texto é o da spec, sem "de comandas"; a chave é `unassigned.warning`. Decidida pela rotina em 31/12/2026, revisável | O `noCashSalesHint` promete que a diferença vai incluir o valor ao lado do botão que evita isso (R7); depois de incluir, `cash_sales` > 0 e ele some pelo AC31, então esconder não tira informação; as irmãs chamam-se `overnightWarning` e `reopenedWarning` (`F/i18n/pt-BR.ts:451-452`). Achado I1 de `07-revisao-tarefa-12.md` |
> | D27 | Dinheiro fora do caixa durante o fechamento | O aviso continua visível, com texto próprio (`unassigned.closingWarning`) e sem o botão; para incluir, a dona desiste do fechamento. Decidida pela rotina em 31/12/2026, revisável | O dinheiro de fora entra no contado e não no previsto (R2, R3): sem o aviso o fechamento acusa "Sobra" sem explicação, e fechado o caixa esse dinheiro deixa de ser oferecido ao caixa do dia seguinte (R7, "data anterior"); as ações somem no fechamento desde a T7 (`00-status.md:56`), os avisos não (`CashierCloseForm.vue:124`). Achado I2 de `07-revisao-tarefa-12.md` |

A linha 7 da spec ("Decisões D1 a D24") já estava desatualizada desde a D25; ajustar para "D1 a D27" na mesma colagem.

## 6. Blocos para `03-tarefas.md` e `00-status.md` — a colar pelo orquestrador

**`03-tarefas.md`, T12, linha "Testes exigidos" (`:496`)** — acrescentar:
> Da revisão (I1 e I2, decisão em `09-decisao-aviso-fora-do-caixa-t12.md`): `CashierView.test.ts` › `shows only the outside cash warning while cash is outside the session`, `keeps the outside cash warning without the button while closing`, `offers the inclusion again after giving up the closing`. Não tocar `CashierCloseForm.vue`.

**`00-status.md`, seção nova "## Decidido pela rotina na T12 (31/12, revisável)"**:
> - Com dinheiro fora do caixa, o resumo mostra **só** o aviso "fora do caixa" com o botão; o aviso de "nenhuma venda em dinheiro" volta quando não há nada a incluir (D26).
> - O texto do aviso é o da spec: "{amount} em dinheiro recebido fora do caixa." (sem "de comandas"); a chave ficou `cashier.unassigned.warning`.
> - Ao tocar "Fechar caixa", o aviso **continua** na tela, sem o botão, dizendo que esse dinheiro não está no saldo previsto e que, para incluir, é preciso desistir do fechamento (D27). O formulário de fechamento não foi tocado; não houve T12b.
> - Os textos de `cashier.sales.*` e os demais itens da seção 9 de `07-revisao-tarefa-12.md` não são objeto desta decisão.

**Smoke para o dono (acrescentar ao roteiro da T12):** com o caixa fechado, registrar um pagamento em dinheiro numa
comanda; abrir o caixa; ver só o aviso "fora do caixa"; tocar "Fechar caixa" e ler o aviso de fechamento sem botão;
"Desistir"; "Incluir no caixa"; fechar de novo e conferir que não há sobra.

## 7. Pergunta para o dono

Nenhuma nova. As duas decisões são de texto e de condição de tela, sem preço, cobrança ou ADR. Revisáveis por ele:
(a) a redação de `closingWarning`; (b) se prefere o botão "Incluir no caixa" também dentro do fechamento (seria a opção B,
com tarefa própria em `CashierCloseForm.vue`). Continua aberta, sem relação com esta decisão, a pergunta já registrada em
`00-status.md:107` (destino do dinheiro recebido em dia sem caixa).

## 8. Não verificado

- Nada foi executado: nem a suíte, nem navegador (375 px, leitor de tela). O texto de fechamento tem três frases; a altura
  dele acima do formulário em 375 px não foi medida.
- Se trocar o texto dentro do mesmo `role="status"` (`CashierView.vue:259`) é anunciado pelo leitor de tela ao abrir o
  fechamento, já que o formulário leva o foco para o próprio título (`CashierCloseForm.vue:103`).
- O rótulo exato do botão que os testes novos tocam para abrir e desistir do fechamento foi lido no i18n
  (`pt-BR.ts:486,495`: "Fechar caixa", "Desistir"), não no helper dos testes vizinhos.
- `06-gates-tarefa-12.md` não foi lido.
