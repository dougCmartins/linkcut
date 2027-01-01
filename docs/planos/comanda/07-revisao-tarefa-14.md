# Revisão independente — T14 (Front: controles da conta completa)

Módulo Comanda (decisão 0012), F3. Revisor: agente de revisão, em contexto próprio, **sem o relatório do executor**.
Escopo: **G5** (cada AC tem prova), **G6** (isolamento, segurança, i18n), **G10** (revisão independente do diff).
Estado revisado: working tree **sem commit** (`git status`: 9 modificados + 2 novos não rastreados).
Somente leitura: nenhuma suíte foi executada aqui; as saídas de G1–G4 vieram do agente de gates.

> **Aviso de leitura (posto no ciclo 2):** as linhas citadas na seção 2 são as do arquivo **como estava no ciclo 1**.
> Depois das correções, o caso `team barber does not` passou a ter `Editar Pomada` em `:415`, o switch em `:416`,
> `Aplicar desconto` em `:417` e `Adicionar gorjeta` em `:419`. O adendo no fim usa as linhas de hoje.

## 1. Veredito

**APROVADA COM MENORES** — 0 bloqueante, 1 importante (armadilha de clique que troca cortesia por desconto e muda o
agrupamento da comissão), 9 menores; os ACs de comportamento estão provados por teste que cai se o controle voltar.

## 2. Tabela de ACs (G5)

| AC | Prova | Julgamento |
| --- | --- | --- |
| **AC42** — item mostra cortesia, desconto e valor editável **só para a dona** | ✅ `frontend/src/Domain/Sales/__tests__/TabView.test.ts:356` › `owner sees courtesy, discount and edit controls` | Prova o que diz. Abre o editor por `Editar Pomada`, usa os **três** controles por rótulo (`switch 'Cortesia'`, `Desconto no item (R$)`, `Valor do item (R$)`) e fixa os corpos enviados: `PATCH` = `[{is_courtesy:true},{discount_in_cents:500},{charged_in_cents:4000}]` e `PUT` = `[{percent:10},{discount_in_cents:1500}]` (`:400-401`) — isto é, **uma mudança por chamada**, que é a regra de `backend/.../Tab/Data/ChangeTabItemData.php:30-43`. O encadeamento também mostra que desconto e valor **desmarcam** a cortesia (`:377`, `aria-checked` volta a `false`). |
| **AC42** — barbeiro da equipe **não vê** esses controles | ✅ `TabView.test.ts:404` › `team barber does not` | Cai se os controles voltarem: `queryByRole('button', {name:'Editar Pomada'})` (`:413`) só é nulo por causa do `isOwner` em `isEditable` (`TabView.vue:79`), e `'Aplicar desconto'` (`:415`) só é nulo por causa do `v-if="isOwner && isOpen"` do cartão (`TabView.vue:236`). Tirar qualquer um dos dois `isOwner` quebra o caso. O `queryByRole('switch')` (`:414`) é **asserção fraca** (o switch vive dentro do editor, que nem para a dona existe antes do clique) — não atrapalha, mas não é ela que segura o AC. O caso também fixa a decisão aberta da T12: `button('Adicionar gorjeta')` **existe** para o barbeiro (`:417`), ou seja, a gorjeta não é owner-only. |
| **AC42** — erro `PERIOD_CLOSED` traduzido ao fechar **e** ao reabrir | ✅ (parcial, ver M9) `TabView.test.ts:420` › `shows the closed period error on close and on reopen` | Prova o caminho de tela inteiro nos dois botões: recusa 409 `COMMISSION_PERIOD_CLOSED` → `useApiErrors.ts:55` → `i18n/pt-BR.ts:1339` → `role="alert"`, com **igualdade exata** do texto (`:431` e `:442`), não `toContain`. O que **não** prova: que o servidor devolva esse código ao **fechar** — a recusa é simulada pelo fake, e `backend/src/Domain/Orchestrator/Tab/Actions/CloseTab.php` não chama `AssertAppointmentNotInClosedPeriod` (ela só aparece em `ReopenTab.php:39` e `ReopenAppointment.php:35`). No reabrir o código é real (`ReopenThroughTabTest.php:214,289,314`). |
| **AC42** — `INVALID_DISCOUNT` traduzido | ✅ `TabView.test.ts:445` › `shows the translated INVALID_DISCOUNT error` | Código novo em `types/apiErrorCode.ts:80` + `useApiErrors.ts:77` + texto em `i18n/pt-BR.ts:1357`; o 422 bate com o do backend (`TabPermissionTest.php:440`, `assertUnprocessable`). |
| **AC34 (parte)** — todo texto novo vem de `i18n/pt-BR.ts` | ✅ por inspeção dos 4 templates (`TabItemRow.vue:16-60`, `TabItemEditor.vue:40-72`, `TabDiscountForm.vue:47-58`, `TabView.vue:197-244`) + os testes que procuram por rótulo em português | Não há texto solto, nem em linha única nem em várias linhas: todo nó de texto é `{{ t(...) }}` e todo `aria-label` é `t(...)`. As chaves dinâmicas existem (`discountModes.amount/percent`, `i18n/pt-BR.ts:588`) e as reaproveitadas também (`amountPlaceholder:618`, `amountInvalid:619`). O nome "Gorjeta" da linha **não** é texto de front: vem do servidor (`backend/lang/pt_BR/sales.php:9`). |
| **AC34 (parte)** — 375 px sem rolagem horizontal | ❌ **sem prova** | G8 n.a. (sem navegador) e o jsdom não mede layout — fato do ambiente, não falha a corrigir. Julgamento do markup: **nada ali provavelmente quebra**. A linha do item (`TabItemRow.vue:17`) virou `flex flex-wrap` com `min-w-32` (8 rem, classe válida no Tailwind v4, `frontend/package.json:31`): em 375 px sobram ~311 px dentro do cartão e o bloco dos dois botões de texto (~194 px, `BaseButton.vue:45`, `px-5`) **quebra para a segunda linha** em vez de estourar; o editor entra com `w-full` (`TabItemRow.vue:54`), o `dl` do detalhamento é `flex justify-between` com rótulos curtos (`TabView.vue:198`) e o `ChoiceChips` já é `flex-wrap` (`components/ui/ChoiceChips.vue:14`). Ainda assim isto é leitura de CSS, não medição: **o olho no navegador continua pendente (T15, AC40)**. |
| **AC39 (parte de tela)** — "Adicionar gorjeta" em reais e gorjeta **separada da receita** no total | ✅ `TabView.test.ts:458` › `adds a tip and shows it apart from the revenue` | Prova separação de verdade, não "um número na tela": com gorjeta de R$ 5,00 sobre um item de R$ 30,00, o card **Total** mostra R$ 35,00 e o detalhamento mostra **duas linhas distintas** — `Receita` R$ 30,00 (`:470`) e `Gorjeta` R$ 5,00 (`:471`) —, o corpo enviado é `{kind:'tip', amount_in_cents:500}` sem item de catálogo (`:472`), o campo é limpo (`:473`) e a linha de gorjeta **não tem** "Editar" mas tem "Remover" (`:474-475`, que é o `item.kind !== Tip` de `TabView.vue:79`). |

**Contagem: 5 ✅ / 1 ❌** (o ❌ é a metade de layout do AC34, sem navegador na máquina).

### Sobre a origem dos números conferidos nos testes (pedido explícito)

Os totais vêm do **fake**, não do contrato: `__tests__/fakeSalesApi.ts:66-71` é quem calcula `subtotal` (sem gorjeta),
`tip` e `total = subtotal − desconto + tip`, e `fakeSalesApi.ts:98-113` é quem aplica cortesia/desconto/valor e o
desconto da comanda. Então a conta provada é a do fake. **Mas o fake é fiel ao backend neste ponto**, e isso conferi
linha a linha:

- `fakeSalesApi.ts:67-69` espelha `backend/src/Domain/Sales/Support/TabTotals.php:36-41` (gorjeta fora do subtotal, `total = subtotal − desconto + gorjeta`);
- `Receita = subtotal − desconto` da tela (`TabView.vue:52`) é a mesma conta de `backend/src/Domain/Sales/Actions/SealTab.php:72` (`revenue_in_cents`);
- `fakeSalesApi.ts:104-108` espelha `backend/src/Domain/Sales/Actions/ChangeTabItem.php:56,63,71,75` (valor da linha = `charged + discount`; desconto e valor **desmarcam** a cortesia);
- `fakeSalesApi.ts:111-113` espelha a porcentagem sobre o subtotal de `backend/src/Domain/Sales/Actions/ApplyTabDiscount.php:59-64` — **com duas diferenças**: o fake arredonda com `Math.round(x/100)` e o backend com `intdiv($subtotal * $percent + 50, 100)` (igual nos valores do teste, 10 % de 4000), e o fake **não** trava o desconto no subtotal (`TabTotals.php:34`) nem recusa porcentagem fora de 1–100.

Ou seja: os casos provam que a **tela** desenha corretamente a resposta do servidor e envia o corpo certo; a aritmética
do dinheiro continua provada no backend (`TabItemPricingTest`, `FullTabTest`), não aqui. Esse é o papel certo de um
teste de tela — fica registrado para que o AC40 não seja lido como provado em jsdom.

## 3. G6 — isolamento, segurança e i18n

- **(a) Papel e autorização real.** ✅ A tela usa `usePanelAccess().isOwner` (`TabView.vue:26`; `Dashboard/usePanelAccess.ts:11`, `role === 'owner'`) e **a tela não é a única barreira**: o backend recusa antes de qualquer escrita nas duas rotas — `Orchestrator/Tab/Actions/ChangeTabItem.php:33-37` e `Orchestrator/Tab/Actions/ApplyTabDiscount.php:32-36` lançam `OwnerRequiredException` (`Team/Exceptions/OwnerRequiredException.php:18` → `OWNER_REQUIRED`, 403) **fora e antes** da transação; rotas em `Orchestrator/Tab/Routes/api.php:16-17`. A gorjeta passa por `AssertCanManageTab.php:26-42` (barbeiro só na comanda de um agendamento dele; avulsa é owner-only), coerente com a tela, que oferece "Adicionar gorjeta" a quem já conseguiu abrir a comanda. Nenhum caminho novo depende só do `v-if`.
- **(b) i18n.** ✅ Ver a linha do AC34 na tabela: conferi os templates inteiros, inclusive texto em várias linhas; não há string solta. Ressalva de vocabulário em M6.
- **(c) Chave compartilhada `commissionPeriodClosed`.** ✅ Reescrita em `i18n/pt-BR.ts:1339` de "Este atendimento está em um período fechado…" para "**Esta data** está em um período fechado. Reabra o fechamento para fazer alterações." Serve aos dois usos (a venda avulsa não tem atendimento; o fechamento de comissão fala de data) e o teste que a consome **segue coerente**: `Domain/Finance/Commission/__tests__/CommissionView.test.ts:149` afirma só `toContain('período fechado')`, trecho que o texto novo mantém. Nenhum outro ponto depende do texto antigo (`grep "período fechado"` → `TabView.test.ts:422`, `CommissionView.test.ts:149`, `i18n/pt-BR.ts:1339` e `:1721`, esta última outra chave).
- **Fronteiras e proibições do plano.** ✅ `git status` mostra só os 11 arquivos previstos: `backend/`, `frontend/src/components/ui/*` e `frontend/src/Dashboard/*` **intocados**; nenhum componente de DS novo (usa `ToggleSwitch`, `TextField`, `ChoiceChips`, `BaseButton`); nenhuma dependência nova. O import `Domain/Sales → Dashboard/usePanelAccess` (`TabView.vue:16`) é **pré-existente** e foi pedido pela tarefa.
- **Estado/cache.** ✅ As três escritas novas passam pelo mesmo `keep(..., views)` das antigas (`tab.store.ts:46-51`), então a guarda "resposta velha não manda na tela" cobre `addTip`, `changeItem` e `applyDiscount` igual a `addProduct` — aqui **não** se repetiu o defeito da T12 (provedor que não listava as escritas novas).

## 4. G10 — achados

### BLOQUEANTE
Nenhum.

### IMPORTANTE

**I1 — `frontend/src/Domain/Sales/TabItemEditor.vue:16` (com `:31`): num item em cortesia o campo "Desconto no item (R$)" chega preenchido com o preço inteiro, e um clique em "Salvar desconto" troca a cortesia por um desconto de 100 %.**
O que está: o campo nasce de `formatMoneyInput(props.item.discountInCents ?? 0)` e, numa cortesia, o `discount_in_cents`
gravado é **o valor inteiro da linha** (`backend/src/Domain/Sales/Actions/ChangeTabItem.php:75`). Abrindo o editor de um
corte de R$ 30,00 em cortesia, aparece "Desconto no item (R$) = 30,00" com "Salvar desconto" logo abaixo.
Como se manifesta para quem usa: a dona clica em salvar (o número já está ali, parece só confirmar) e a linha vira
`charged 0 / discount 3000 / is_courtesy **false**` (`ChangeTabItem.php:66-71`); na tela o selo "Cortesia" some e vira
"Desconto de R$ 30,00", **o total não muda** e nada denuncia o acidente; no fechamento a linha deixa de ser cortesia e
volta a entrar no percentual ponderado da comissão (`Orchestrator/Tab/Actions/RecordTabLedger.php:111`, ACN14) — muda a
comissão sem mudar o dinheiro da comanda.
O que deveria: o desconto de uma cortesia é consequência, não entrada; com `item.isCourtesy` o campo nasce vazio (ou
desabilitado até a cortesia ser desligada).
Correção: `const discount = ref(props.item.isCourtesy ? '' : formatMoneyInput(props.item.discountInCents ?? 0))`.

### MENOR

**M1 — `TabItemEditor.vue:17`: "Valor do item (R$)" mostra o cobrado, não o valor da linha.**
O valor da linha no domínio é `charged + discount` (`ChangeTabItem.php:56`; é contra ele que o AC36 mede "desconto ≤
valor do item"). Num item de R$ 30,00 com R$ 5,00 de desconto o campo mostra **25,00**. Para quem usa: a dona lê "valor
do item = 25,00" (que não é o valor do item) e, se salvar como está, o desconto registrado some (`discount_in_cents` → 0)
sem mudança de total — o item perde o desconto no relatório. Correção: semear com
`formatMoneyInput((item.chargedInCents ?? 0) + (item.discountInCents ?? 0))`.

**M2 — `TabDiscountForm.vue:25`: porcentagem aceita qualquer inteiro.**
A validação local é só `Number.isInteger`, então `0`, `-5`, `150` e `1e3` passam e são enviados, embora a regra seja 1 a
100 (`backend/src/Domain/Sales/Actions/ApplyTabDiscount.php:60-62`) e a própria mensagem da tela já prometa a faixa
("Informe uma porcentagem inteira, de 1 a 100.", `i18n/pt-BR.ts:591`). Para quem usa: digitar 150 não acende o erro do
campo; vai ao servidor e volta a tarja vermelha genérica de `INVALID_DISCOUNT`, longe do campo.
Correção: `Number.isInteger(percent) && percent >= 1 && percent <= 100`.

**M3 — `TabView.vue:239`: aplicar desconto em porcentagem joga o formulário de volta para "Valor".**
O `:key` inclui `tab.discountInCents`, então cada desconto remonta o `TabDiscountForm`, que volta ao modo `Amount`
(`TabDiscountForm.vue:15`) com o equivalente em centavos preenchido. Para quem usa: para corrigir "10 %" para "15 %" é
preciso escolher "Porcentagem" de novo — o próprio teste faz esse caminho (`TabView.test.ts:385` escolhe Porcentagem,
`:394` tem de voltar a "Valor"). Correção: chavear só por `tab.id` (atualizando o texto por `watch`) ou preservar o modo.

**M4 — `TabView.vue:58-65`: teto de gorjeta só da tela.**
`MAX_TIP_IN_CENTS = 10_000_000` não existe no contrato: `backend/.../Tab/Data/AddTabItemData.php:33-34` só exige
`min:1`. Uma gorjeta acima de R$ 100.000,00 é recusada na tela com "Informe um valor entre R$ 0,01 e R$ 100.000,00."
(`i18n/pt-BR.ts:619`) embora a API aceitasse. É paridade deliberada com o pagamento, e a mensagem reaproveitada já diz a
faixa — fica como registro; se o teto importa de verdade, ele pertence ao contrato.

**M5 — `tab.api.ts:25-26`: `DiscountMode` é estado de vista morando na camada de API.**
`amount`/`percent` não existem no corpo da requisição (`ApplyTabDiscountData.php:15-18` só tem `discount_in_cents` e
`percent`): é a escolha do formulário. `.cursor/rules/vue-frontend.md` §6 reserva `src/types/` para **valor fechado que
já existe no contrato**, e estado de vista fica no componente. Correção: mover para `TabDiscountForm.vue`.

**M6 — `i18n/pt-BR.ts:595`: a mesma grandeza tem dois nomes na UI.**
O detalhamento chama `Receita`, enquanto o resto do painel chama a mesma coisa de `Faturamento` (`:299`, `:320`, `:348`).
A spec usa "receita" no texto, mas quem usa vê dois nomes para o mesmo número em telas vizinhas. Correção: escolher um
(decisão de produto, não de código).

**M7 — `TabItemEditor.vue:42-46`: o interruptor de cortesia não fica bloqueado durante uma ação.**
Os botões recebem `:disabled="disabled"`, o `ToggleSwitch` não — e o componente do DS nem aceita a prop
(`components/ui/ToggleSwitch.vue:5`), que esta tarefa não pode tocar. Clicar enquanto outra chamada corre é **descartado
em silêncio** por `act()` (`TabView.vue:118`): nada acontece e nada explica. Correção: fora do escopo aqui; anotar para
quem puder mexer no DS, ou envolver o switch num bloco com `aria-disabled`.

**M8 — lacuna de prova: ninguém afirma que o barbeiro *vê* o estado da linha.**
O selo "Cortesia"/"Desconto de …" (`TabItemRow.vue:21-24`) é de propósito independente de `editable` — o barbeiro deve
ver que o item é cortesia sem poder mudar. Só a dona tem asserção disso (`TabView.test.ts:376`). Um
`expect(screen.getByText('Cortesia')).toBeTruthy()` dentro de `team barber does not` (`:404`, com
`tabBody` de item em cortesia) fecharia o AC42 pelos dois lados. **Precisa ser rodada** por quem executa a suíte.

**M9 — nota de alcance, não defeito da T14: o erro de período ao *fechar* ainda não existe no servidor.**
`CloseTab.php` não chama `AssertAppointmentNotInClosedPeriod` (ela só aparece em `ReopenTab.php:39` e
`ReopenAppointment.php:35`), porque isso é a T13, **travada pelo teto de consultas do ADR 0004**
(`docs/planos/comanda/00-status.md:50`). O caso `TabView.test.ts:420` prova a metade do reabrir de ponta a ponta e a
metade do fechar só como contrato antecipado. Nada a corrigir na tela; registrar na T15 para que o AC42 não seja lido
como verificado de ponta a ponta no "Concluir".

## 5. O que eu NÃO verifiquei

- **Nada foi executado.** Não rodei `vitest`, `typecheck`, `build`, `pint` nem `php artisan test`; G1–G4 são relato do agente de gates, aceitos como entrada. Meu Bash alcança `git diff/log/show`, `ls` e `grep`.
- **Nenhuma mutação executada.** O julgamento de "o assert prova o que o nome diz" vem da leitura do componente + do fake: eu digo **qual** asserção cai se o controle voltar (AC42) e **qual** número vem do fake, sem provar por execução. A única prova que pede execução é **M8** (assert novo do selo para o barbeiro).
- **375 px e desktop**: não medido (sem navegador). O parágrafo do AC34 é leitura de CSS; o olho no navegador continua pendente para a T15 (AC40).
- **Arredondamento da porcentagem**: comparei as fórmulas (`Math.round` do fake × `intdiv(+50)` do backend), não exercitei um caso de meio centavo — e, de todo modo, é prova de backend, não de tela.
- **MySQL, concorrência e travas**: fora do escopo de uma tarefa de tela; nada aqui toca o fechamento.
- Não abri nem cito `.env*`, tokens ou chaves.

---

# Adendo — ciclo 2 (conferência das correções)

Lido de novo o working tree depois dos **dois ciclos de correção** (sem o relatório do executor). Gates remedidos por
outro agente em contexto novo: G1/G2/G4 ✅, G3 ✅ com `vitest` **1235 passed** e `src/Domain/Sales` **54 passed** (eram
1229 e 48: **+6 casos**, nenhum removido — bate exatamente com os 6 casos novos que encontrei abaixo). G8 segue `n.a.`
Todas as linhas desta seção são as do arquivo **de hoje**.

## A1. Veredito novo

**APROVADA COM MENORES** — **0 bloqueante, 0 importante**. O I1 foi fechado na raiz (não só o sintoma), o gêmeo do I1
("Salvar valor" sem digitar) foi fechado pela mesma regra, e M1, M2, M3 e M8 têm agora teste que **cai de verdade** se a
correção for desfeita. O que mudou no veredito: o **importante saiu**. Os menores que restam (M4, M5, M6, M7, M9, mais
quatro notas novas abaixo) são de registro — nenhum toca dinheiro, permissão ou i18n.

## A2. Os 7 itens, um a um

| # | Item | Situação |
| --- | --- | --- |
| 1 | **I1** — desconto não pré-preenchido numa cortesia | ✅ **fechado** por `TabItemEditor.vue:16-17` (`discountText()` devolve `''` quando `props.item.isCourtesy`) + `:21`. Não é esconder sintoma: o campo não tem mais o que "confirmar sem querer", e a defesa de envio (item 6) cobre o resto. Prova: `TabView.test.ts:422` › `does not offer the price of a courtesy as its discount`, `:438` (`field().value === ''`). |
| 2 | **M1** — valor semeado com `charged + discount` | ✅ **fechado** por `TabItemEditor.vue:18-19` (`valueText()`), provado em `TabView.test.ts:444` › `fills the item value with the charge plus the discount`, `:454-455` (item 2500 + 500 → campo "30,00" e desconto "5,00"). Cai se voltar a semear com o cobrado (mostraria "25,00"). |
| 3 | **M2** — porcentagem 1 a 100 na tela, reusando a chave | ✅ **fechado** por `TabDiscountForm.vue:25` (`Number.isInteger(percent) && percent >= 1 && percent <= 100`), com a mensagem **já existente** `sales.tab.percentInvalid` (`TabDiscountForm.vue:32`; `i18n/pt-BR.ts:591`) — **nenhuma chave nova**. Prova em `TabView.test.ts:516` › `refuses a percent out of 1 to 100 before asking the API`. |
| 4 | **M3** — o modo não volta sozinho para "Valor" | ✅ **fechado** por `TabView.vue:239` (`:key="tab.id"`, sem o `discountInCents`) + o `watch` do prop em `TabDiscountForm.vue:42-47`, que só reenche o campo **no modo dinheiro**. Prova em `TabView.test.ts:546` › `keeps the percent mode after applying, and follows a discount changed by another path`. |
| 5 | **M8** — prova de que o barbeiro **vê** o selo | ✅ **fechado** em `TabView.test.ts:404-419`: o caso agora monta um item em cortesia (`:406`) e afirma `getByText('Cortesia')` (`:414`) junto com a ausência dos controles. Como o barbeiro não tem switch (`:416`), o único "Cortesia" da tela é o selo de `TabItemRow.vue:21` — se o selo passar a depender de `editable`, o caso cai. |
| 6 | **Gêmeo do I1** — não enviar campo não alterado | ✅ **fechado** por `TabItemEditor.vue:46` (`isUntouched`) aplicado nos dois caminhos, `:49` e `:55`. A comparação é por **valor**, não por texto (`cents(text) === cents(filled)`), então "30" sobre "30,00" também não sai — que é o jeito certo, porque o que importa é o centavo que chegaria em `ChangeTabItem.php:51-57`. |
| 7 | **Foco do campo** | ✅ **fechado** pelo barato certo: o `:key` que remontava o editor saiu de `TabItemRow.vue:51-57` e foi substituído pelo reenchimento **no lugar** (`TabItemEditor.vue:26-32`), então o `<input>` não é recriado a cada salvamento. Provado **indiretamente** por identidade de nó: `TabView.test.ts:439` (`expect(field()).toBe(before)`) — um remount devolveria outro elemento. **O foco em si não foi medido** (jsdom/`document.activeElement` não é exercitado, e G8 é n.a.). |

## A3. Os testes novos provam o que o nome diz?

Sim, com **uma ressalva de asserção sobredeterminada** (não é defeito de código, é leitura de prova):

- `:422` › **`does not offer the price of a courtesy as its discount`** — prova o I1 de verdade pelo `:438` (campo vazio) e o item 7 pelo `:439` (mesmo nó). **Ressalva:** o `:440` (`PATCH` só com `[{is_courtesy:true}]`) **sobreviveria a remover a guarda `isUntouched`**, porque um campo vazio já é inválido por outro motivo (`cents('') === null`, `TabItemEditor.vue:35-38`, barrado no `:51`). Ou seja, esse "nada saiu" é garantido por dois motivos e não distingue os dois. O clique existe mesmo (há `idle('Salvar desconto')` no `:434`, esperando o botão habilitado), então não é o caso de "o clique nunca acontece" — mas a guarda propriamente dita é provada nos dois casos seguintes, não aqui.
- `:458` › **`sends nothing when the discount is saved as it was filled`** — **mata o mutante**: o campo vale "5,00" (válido, 500 centavos), então sem o `isUntouched` o clique **enviaria** `{discount_in_cents:500}` e o `:476` (`patches()).toEqual([])`) quebraria; o `save('5')` ainda cobre a cláusula de valor equivalente (`TabItemEditor.vue:46`, segunda metade). E o mesmo caso **prova que o clique funciona**, porque o terceiro ato produz `[{discount_in_cents:600}]` (`:484`) com o mesmo helper e o mesmo botão — fecha de vez a brecha "passaria porque nada foi clicado".
- `:487` › **`sends nothing when the value is saved as it was filled`** — espelho do anterior no caminho do valor (`:505` vazio, `:513` com `[{charged_in_cents:4000}]`). Mesmo julgamento.
- `:516` › **`refuses a percent out of 1 to 100 before asking the API`** — genuíno e com limites: `0`, `-5`, `101`, `150`, `10,5` e vazio exigem a mensagem na tela a cada volta do laço (`:533`) **e** `puts()` vazio (`:535`); com a faixa removida, `0`/`-5`/`101`/`150` voltariam a ser inteiros válidos e as duas asserções cairiam. Depois aplica `1` e `100` e exige `[{percent:1},{percent:100}]` (`:542`) — ou seja, **não bloqueou demais**, e o erro some (`:543`).
- `:546` › **`keeps the percent mode after applying, and follows a discount changed by another path`** — genuíno: o `:563` reconsulta o rádio **depois** do salvamento (nó atual, não o capturado antes) e exige `aria-checked="true"`; com o remount de volta, `mode` nasceria `Amount` e o rádio novo viria `false`. A segunda metade prova o `watch` do prop (`TabDiscountForm.vue:42-47`): removê-lo deixaria "3,00" no campo em vez do `''` exigido no `:572`.
- `:404` › **`team barber does not`** — ver item 5; o `getByText('Cortesia')` não pode casar com o rótulo do switch porque o mesmo caso exige `queryByRole('switch')` nulo (`:416`).
- Nenhum caso novo ficou com nome mentiroso, nenhum afirma ausência olhando array errado (todos filtram por `call.method` sobre o `calls` do fake instalado no próprio caso) e nenhum depende de botão desabilitado para "provar" silêncio — os casos de silêncio chamam `idle(...)` antes do clique (`:434`) ou usam um botão cuja habilitação é provada pelo ato positivo do mesmo caso (`:484`, `:513`).

## A4. Regressão da guarda "campo não alterado"

Conferi os caminhos que poderiam ter sido travados; **não achei perda de capacidade da dona**:

- **Digitar de verdade continua enviando**: `TabView.test.ts:484` e `:513` provam exatamente isso (600 e 4000 saem).
- **Mexer num campo, devolvê-lo ao original e mudar o outro não trava**: os dois casos fazem esse caminho cruzado (`:479-484` e `:508-513`) — as guardas são por campo, comparadas contra o valor vindo do item, e não há estado compartilhado entre os dois formulários.
- **Zerar um desconto** (digitar `0` sobre "5,00") sai normalmente: `cents('0') = 0 ≠ 500` (`TabItemEditor.vue:46`).
- **Desfazer cortesia** continua no interruptor (`TabItemEditor.vue:63-67`), que não passa pela guarda; o campo de valor de uma cortesia mostra o valor cheio ("30,00") e salvá-lo como está é justamente o que se quis impedir — não havia aí ação legítima perdida, porque o mesmo resultado se obtém desligando a cortesia.
- **Repetir depois de uma recusa do servidor** (422) não trava: os props não mudaram, o texto digitado continua diferente do semeado, o envio sai de novo.

## A5. I1 × M1 convivem?

✅ Sim, e é por isso que as duas semeaduras foram extraídas para funções: `discountText()` (`TabItemEditor.vue:17`) trata
a cortesia e `valueText()` (`:19`) faz `charged + discount` — campos diferentes, sem sobreposição. As duas são usadas nos
mesmos dois lugares (`:21-22` na montagem e `:28-29` no `watch`), então não há caminho em que uma valha na abertura e a
outra não. Numa cortesia as duas convivem com sentido: desconto vazio (I1) e valor cheio "30,00" (M1, porque `0 + 3000`),
que é o que `TabView.test.ts:422` e `:444` fixam em conjunto.

## A6. Achados novos deste ciclo

### BLOQUEANTE / IMPORTANTE
Nenhum.

### MENOR

**N1 — `TabItemEditor.vue:49` e `:55`: clique em "Salvar" num campo não alterado não dá retorno nenhum.**
A guarda sai antes de `wasDiscountSubmitted`/`wasValueSubmitted`, então o botão fica "morto": nada é enviado, nada é
dito. Para quem usa: numa cortesia, clicar "Salvar desconto" (campo vazio) não produz nem mensagem nem efeito — antes ao
menos aparecia "Informe um valor em reais, como 10,00.". Correção barata: silêncio só quando o texto é idêntico ao
semeado, deixando a mensagem aparecer quando o campo está vazio ou inválido.

**N2 — `TabItemEditor.vue:26-32`: o reenchimento no lugar apaga o que estiver sendo digitado no outro campo.**
Qualquer mudança do item (inclusive a resposta de uma ação em **outro** controle da mesma linha) reescreve os dois
campos. Para quem usa: digitar um valor, lembrar de marcar a cortesia antes, e ver o valor digitado sumir. É o preço
aceito por "não remontar" (item 7) e o impacto é baixo (uma ação por vez na tela), mas fica registrado.

**N3 — `TabDiscountForm.vue:36-39`: trocar de modo esvazia o campo mesmo havendo desconto em vigor.**
Ao voltar de "Porcentagem" para "Valor", o campo fica vazio em vez de mostrar o desconto atual da comanda (o `watch` do
prop só dispara quando o prop muda, `:42-47`). Consequência só de conforto: a dona não lê na tela o desconto em vigor
depois de alternar. O próprio caso `TabView.test.ts:566-572` passa por aí.

**N4 — nota de prova (não de código):** a asserção "nada saiu" de `TabView.test.ts:440` é sobredeterminada (ver A3).
Se quiserem que **esse** caso também guarde a guarda, basta digitar um desconto válido antes de clicar — hoje quem
guarda é `:458` e `:487`.

**Seguem abertos do ciclo 1, por escolha:** M4 (teto de gorjeta só da tela), M5 (`DiscountMode` na camada de API),
M6 ("Receita" × "Faturamento"), M7 (switch sem `disabled`, dependente do DS) e M9 (o erro de período ao fechar depende
da T13). Nenhum foi pedido para este ciclo.

## A7. O que eu NÃO verifiquei neste adendo

- **Continua sem execução**: não rodei `vitest` nem nada; os números de G1–G4 são relato do agente de gates (que batem com os 6 casos novos que contei no diff). O julgamento de "este assert cai se a correção for desfeita" é raciocínio sobre o código, **não mutação executada**.
- **Foco real**: não medido — provado só por identidade do nó (`TabView.test.ts:439`). Em navegador nada foi visto (G8 n.a.): 375 px, desktop e foco seguem sem medição.
- **i18n multilinha**: aceito o grep refeito pelo agente de gates; eu conferi os templates de novo por leitura e não há texto solto em `TabItemEditor.vue:61-93`, `TabDiscountForm.vue:55-66`, `TabItemRow.vue:16-59` e `TabView.vue:197-244`.
- Não abri nem cito `.env*`, tokens ou chaves. `backend/` segue intocado (diff vazio).
