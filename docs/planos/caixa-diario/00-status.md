# Caixa diário (módulo 8) — status

- **Status:** em andamento, **15/16 tarefas**, Fase A fechada, **Fase B FECHADA** e **Fase C com a T13 ✅ (02/01, `6d57c9b`)**; resta só a **T14** (front) (T12 ✅ em 31/12, `59388c0`; T11b ✅ em 31/12, `6d546e6`; T11 ✅ em 31/12, `101f3b4`; T10 ✅ em 30/12, `267050e`; T9 ✅ em 28/12, `2943de9`; T8 ✅ em 28/12, `9ec1747`; T7 ✅ em 28/12, `6bd6ff5`; T6 ✅ em 27/12, `2a5045a`; T5 ✅ em 27/12, `f4eacef`; T1 ✅ em 25/12, `1a26899`; T2 ✅ em 26/12, `e001ccc`; T3 ✅ em 26/12, `2ddf4d6`; T3b ✅ em 26/12, `18f5a8e`; T4 ✅ em 26/12, `43dbde8`; nenhuma parada no meio). Projetado e aprovado pela rotina em 2026-12-25 (13:45), revisável pelo dono. **Resta só a T14** (front da Fase C). **O bloqueio declarado da T13 não se materializou:** ela não acrescenta consulta nem passo ao `CloseTab`, que segue em 14 (15 com desconto na comanda), dentro do teto de 15 do ADR 0004 — medido pelo `linkcut-performance` em `08-performance-tarefa-13.md`. A +1 consulta do dinheiro fica na rota nova, fora do teto. A decisão do dono sobre o teto continua aberta para a **0012 T13**, que é outra tarefa.
- **Spec:** `02-spec.md` (49 ACs: AC1 a AC35 e AC47 a AC49 na Fase A; AC36 a AC46 na Fase B). Design system: `02b-design-system.md` (nenhum componente novo). Mapa: `00-mapa-codigo.md`. Concorrência: `01-concorrencia.md`. Rascunho de ADR: `07-adr-rascunho.md`. A Fase C tem AC50 a AC66, ainda só nas tarefas (errata da spec pendente).
- **Decisão no repo:** `docs/decisoes/0015-caixa-diario.md`. O passo P3 da decisão cobre T3 + T3b. Passos P13 e P14 (Fase C) a colar: texto em `08-colar-pedido-3.md`.
- **Tarefas:** `03-tarefas.md`. Fase A: T1 a T9 mais a T3b, 8 dias. Fase B: T10 a T12, 2 dias. Fase C: T13 e T14, 2 dias, escritas em `03-tarefas.md` (anexar ao `03-tarefas.md`; ver `08-colar-pedido-3.md`).
- Tarefas revisadas pelo Fable: 2026-12-25 (rotina 18:45). T1 reescrita para execução direta (colunas, assinaturas das Actions, quem trava, 13 testes); T3 quebrada em T3 (abrir e caixa atual) e T3b (movimentos), Fase A de 7,5 para 8 dias; ACs devolvidos ao texto literal da spec, `arquivo:linha` corrigidos e 4 testes acrescentados (transação na T3b e na T4, isolamento das Actions na T1, orçamento da lista de movimentos na T5). Escopo e spec sem alteração.
- **Executor:** `linkcut-implementador` (opus nas de complexidade alta: T1, T3b, T4, T7, T10, T13).

## Bloqueios
- Fase B: resposta do dono à P1 (o dinheiro entra no caixa no registro do pagamento ou no fechamento da comanda) e a 0012 T7b; a T12 também espera a 0012 T9. Resposta do dono (26/12, chat): **A**, o dinheiro entra no caixa quando o pagamento é registrado; aplicada em 27/12 como ADR 0005 (`docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md`, `b906674`; o 0004 não foi editado). A Fase B segue esperando a 0012 T7b.
- Fase C: a T13 esperava a 0012 T7b e a T10, **as duas fechadas — T13 ✅ em 02/01 (`6d57c9b`)**. A T14 espera a T13, que já fechou: **a T14 está liberada**. Não espera a 0012 T9.

## Fase C — "Concluir" informando a forma de pagamento (pedido 3 do dono, projetada em 28/12)
- **O que é:** rota nova `POST schedule/requests/{id}/complete-with-payment` (T13) e o botão opcional "Concluir com pagamento" no cartão da agenda de hoje, com a folha "Dinheiro", "Pix", "Cartão" (T14). O "Concluir atendimento" de um toque não muda.
- **ADRs:** `CompleteAppointment`, `ReopenAppointment`, `CloseTab` e `ReopenTab` não são editados; o dinheiro entra no caixa pelo `RecordTabPayment` (ADR 0005, itens 1 e 2).
- **Ordem:** 0012 T6 → T7 → T7b → 0015 T10 → T13 → T14.
- **Decidido pela rotina (revisável), C1 a C11:** informar o pagamento é opcional; o valor é o que falta pagar na comanda, calculado pela API; comanda já paga ou de preço 0 conclui sem pagamento novo; cartão pede tipo e bandeira; o barbeiro da equipe também usa no próprio atendimento; "Desfazer" reabre e remove o pagamento; sem caixa aberto o dinheiro fica "fora do caixa", sem aviso na agenda; o aviso `cashier.noCashSalesHint` ganha a frase sobre o botão novo. Texto completo para `_registros/decisoes.md` em `08-colar-pedido-3.md`.
- **Não verificado:** assinatura e permissão do `RecordTabPayment` (nasce na 0012 T7b); MySQL; navegador.

## Decidido pela revisão (revisável)
- Remover movimento de um caixa antigo já fechado, com outro aberto, dá 409 `CASH_SESSION_CLOSED` (o AC9 também dizia 404 para "outro caixa"; o 404 fica para inexistente ou de outra unidade). Revisão da T3b, M1.
- Toda Action de escrita do `Cashier` lê o caixa com trava ela mesma; nenhuma abre transação (quem abre é o `Orchestrator`). Detalhe em `03-tarefas.md`, "Fechado antes de começar".
- O item "Caixa" entra no menu "Mais" depois de "Despesas" (a 0014 pode mudar: conferir antes da T6).

- Os totais de `GET cashier/movements` trazem os 4 tipos do período inteiro e ignoram o filtro `kind` (leitura literal do AC17). Revisão da T4.
- Nos itens do histórico, `movements` vem `null`; só o detalhe traz a lista (`CashierSessionData`). Revisão da T4.

## Não verificado
- Fechar e reabrir: a espera real de trava entre duas conexões em MySQL (T4; a suíte roda em SQLite).
- Cursor forjado nas listas do caixa: 500, lido no código do Laravel pela revisão da T4, não executado; correção anotada na T5.
- `DELETE cashier/current/movements/{id}` com número maior que o inteiro do PHP: pode dar 500 em vez de 404 (mesmo padrão em `backend/src/Domain/Orchestrator/StaffSchedule/Routes/api.php:16`).
- Ordem de travas e índice único com nulo em MySQL: a suíte roda em SQLite.
- Coluna com sinal (`expected_in_cents`, `difference_in_cents`): SQLite não recusa negativo em coluna sem sinal; conferido por leitura no G10 da T1.
- `B/Finance/Actions/RestoreOneOffExpense.php`: se restaura a despesa apagada pela remoção de um movimento (achado 16 de `03-tarefas.md`).
- A spec não foi corrigida: o caminho errado do teste do `BaseSheet` no AC47 continua lá (achado 1); a T7 usa o caminho certo.

## Decidido pela rotina na T6 (27/12, revisável)
- O cartão "Entradas" mostra só as reposições; as vendas em dinheiro têm linha própria. "Saídas" soma sangria, despesa e vale. Assim valor inicial + vendas + entradas − saídas = saldo previsto (a spec não define a composição; a revisão conferiu contra a API).
- A abertura recusa no próprio aparelho valor negativo ou acima de R$ 100.000,00, com o texto novo "Informe um valor entre R$ 0,00 e R$ 100.000,00." (`cashier.validation.amountRange`, rascunho do executor).
- `frontend/src/App.vue` entrou na tarefa (3 linhas): o caixa é limpo quando a conta sai, como os outros dados do painel (achado I3 da revisão).
- Quando a API recusa a abertura porque já há caixa aberto (outra aba), a tela mostra a mensagem e carrega o caixa aberto.

## Smoke da T6 para o dono (G8 n.a. na nuvem; 375 px e desktop)
1. Como dona, "Mais" → "Caixa": o item vem depois de "Despesas" e "Mais" fica ativo.
2. Sem caixa aberto: valor sugerido, ou `0,00` sem a dica.
3. Enviar 100.000,01: aparece o erro e o foco vai para o campo. Enviar vazio: abre com R$ 0,00 e mostra o aviso de nenhuma venda em dinheiro.
4. Trocar de unidade na tela do caixa: nenhum valor da anterior permanece.
5. Abrir o caixa em duas abas e enviar nas duas: a segunda mostra a mensagem e o caixa já aberto.
6. Sair e entrar com outra conta na mesma aba: nenhum valor da conta anterior.
7. Como barbeiro: sem o item, e `/painel/caixa` volta para `/painel`.
Roteiro completo (11 passos) em `07-revisao-tarefa-6.md`.

## Decidido pela rotina na T7 (28/12, revisável)
- Limites na tela iguais aos da API: movimento de R$ 0,01 a R$ 100.000,00 (`cashier.validation.movementAmountRange`) e valor contado de R$ 0,00 a R$ 1.000.000,00 (`cashier.validation.countedRange`); os dois textos são rascunho do executor.
- "Fechar caixa" abre o formulário no lugar dos botões de ação; com ele aberto, remover movimento fica oculto.
- Depois de fechar, a tela mostra o resumo do caixa fechado; "Abrir novo caixa" recarrega o caixa atual, preenche o valor sugerido e leva o foco ao título "Abrir caixa".
- A folha "Novo movimento" abre com `?movimento=1` no endereço e não fecha por Esc, X ou toque fora enquanto envia. O botão voltar ainda fecha (N1, pendência na T8).
- Se a equipe não carregar, a folha mostra o aviso e "Tentar de novo".
- `frontend/src/Domain/Cashier/__tests__/cashier.store.test.ts` entrou na tarefa (2 casos pedidos pela revisão).

## Smoke da T7 para o dono (G8 n.a. na nuvem; 375 px e desktop)
1. Como dona, com o caixa aberto, "Novo movimento": lançar uma reposição; a folha fecha e o saldo muda.
2. "Vale": abrir a lista de profissionais e apertar Esc; fecha só a lista e o valor digitado continua. Segundo Esc fecha a folha.
3. Com 6 ou mais profissionais ativos, a lista aparece inteira dentro da folha (não verificado pela rotina).
4. Sangria maior que o saldo: aparece a pergunta; testar "Desistir" e o segundo toque em "Lançar".
5. Remover um movimento em dois toques.
6. "Fechar caixa": contado vazio dá erro; a diferença aparece ao digitar ("Sobra", "Falta", "Confere"); "Fica para o próximo caixa" maior que o contado dá erro; fechar e ver o resumo.
7. "Abrir novo caixa": o valor inicial é o que ficou.
8. As outras folhas (ações da agenda, "Mais", perfil e remoção de profissional) ainda fecham no primeiro Esc.
Roteiro completo (15 passos) em `07-revisao-tarefa-7.md`.

## Smoke da T8 para o dono (G8 n.a. na nuvem; 375 px e desktop)
Como dona: "Caixa" → "Histórico", abas "Caixas" e "Movimentos", trocar o período e o tipo, abrir um caixa fechado, "Reabrir caixa" → "Desistir" e depois "Reabrir". Roteiro completo (13 passos) em `07-revisao-tarefa-8.md`; o passo 11 confere a lista de profissionais na folha.

## Smoke da Fase A para o dono (T9, G8 n.a. na nuvem; 375 px e desktop)
Como dona: abrir o caixa, reposição, sangria, despesa (conferir em "Despesas"), vale, remover movimento, fechar, reabrir, histórico com as duas abas, trocar de unidade. Como barbeiro: sem o item "Caixa" e rotas barradas. Sem rolagem horizontal em 375 px (AC35).

## Decidido pela rotina na T11 (31/12, revisável)
- `cash_payments` aparece **só no detalhe** (`GET cashier/sessions/{id}`); em `cashier/current` e nas listas vem `null`, como já acontece com `movements` (o AC45 e a seção 7 da spec só pedem no detalhe).
- Sem caixa aberto, `unassigned` vem `{total_in_cents: 0, count: 0}` e **não custa nenhuma consulta** (medido: `cashier/current` sem caixa segue em 4 consultas).
- `POST cashier/current/include-unassigned` sem caixa aberto responde **409 `CASH_SESSION_NOT_OPEN`**, o mesmo código de `POST current/movements` (a spec não definia).
- A lista de vendas em dinheiro vem da mais nova para a mais antiga, como os movimentos.
- Arquivo fora da lista do plano: `B/Sales/Support/UnassignedCashPayments.php`, para o resumo e a ligação usarem **a mesma consulta** e não divergirem entre o que é mostrado e o que é ligado. A revisão conferiu que não é acoplamento novo (a pasta já tinha `AllocateCents` e `TabTotals`).
- `CashierCurrentTest` entrou na tarefa (não estava na lista): dois `assertExactJson` de `cashier/current` ganharam a chave `unassigned`.
- Em `CashierHistoryTest::test_detail_of_a_closed_session_uses_the_recorded_values`, o `assertExactJson` virou `assertSame` do JSON sem a chave `cash_payments`, mais dois asserts da lista. Motivo: a lista de vendas é lida ao vivo da comanda, então ligar um pagamento a um caixa já fechado muda a lista sem mudar os valores gravados. A revisão conferiu linha a linha que **nenhuma asserção foi afrouxada** e que a intenção do teste ficou inteira.
- Log `cashier_unassigned_cash_included` (sem nome de cliente), no prefixo `cashier_*` dos demais.

## Custo de consultas da T11 (G7 medido, 31/12)
- Detalhe do caixa: **6 consultas com 0, 1 e 30 vendas** — o AC45 está provado com `assertSame` entre as duas contagens, não com um teto frouxo.
- `GET cashier/current` **subiu de 8 para 9 consultas** com caixa aberto, por causa do `unassigned`. Sem caixa aberto segue em 4. A revisão considerou aceitável e **não recomenda mexer**: a consulta é agregada, usa o índice de `cash_session_id`, não cresce com os movimentos (AC24 segue verde) e a tabela de custos da spec (`02-spec.md:184`) já orçava "fora do caixa" nessa rota. Evitá-la exigiria forçar um join com `tabs` numa consulta que hoje nem toca `tabs`.
- `POST include-unassigned`: 11 consultas com 1 e com 30 pagamentos soltos (não cresce).
- Fechar comanda de 20 itens segue em **15** (o teto do ADR 0004), Pix 10 e dinheiro 11 — nada piorou. Detalhe em `08-performance-tarefa-11.md`.

## Achado da T11 que precisa do dono (R6 × R7 no caixa reaberto)
O "fora do caixa" usa `tabs.date >= business_date` **mesmo em caixa reaberto de outro dia** (`B/Sales/Support/UnassignedCashPayments.php:28`). Efeito: num caixa reaberto de 20/12, "Incluir no caixa" puxaria o dinheiro de 21/12 até hoje. Isso contraria a **R6**, que o `RecordTabPayment.php:68` já aplica (caixa reaberto de outra data **não** recebe venda nova, AC38), e o texto `reopenedWarning` da spec (`02-spec.md:252`, "As vendas de hoje não entram nele"). O código segue o **texto literal da R7** (`02-spec.md:75`) e do AC44, por isso a revisão não reprovou. **A T12 não deve prometer na tela o que o backend não faz:** ou o resumo passa a respeitar a R6 em caixa reaberto, ou o aviso da tela diz claramente o que vai ser incluído. Decisão do dono (ver "Perguntas para o dono" no painel).
**Decidido pela rotina em 31/12 (revisável pelo dono): opção A.** O "fora do caixa" passa a seguir a R6: caixa **reaberto** só mostra e só inclui o dinheiro de comandas da própria data de referência; caixa nunca reaberto segue com data ≥. O dinheiro de outra data continua sem caixa, sem erro. Entra a tarefa **T11b** (backend, ~0,5 dia), **antes da T12**. Fundamento, errata da R7 e do AC44 (D25) e o texto da T11b: `09-decisao-r6-r7-t11b.md`.

## Menores da T11 que ficaram abertos
Nenhum: os 4 achados da revisão (guarda `cash_session_id IS NULL` no UPDATE, teste da ordem de travas, nome do log e docblock) foram fechados antes do commit, cada um provado desfazendo a correção.

## T11b — decisão R6 × R7 no caixa reaberto (31/12, decidida pela rotina, revisável)
O achado da revisão da T11 virou tarefa e **já está corrigido** (`6d546e6`). **Decisão A**, tomada pelo `linkcut-projetista` em fable: o "fora do caixa" segue a R6. Caixa **nunca reaberto** alcança comandas com data ≥ `business_date` (como antes); caixa **reaberto** só alcança comandas da **própria** data. O predicado é o mesmo que o `RecordTabPayment.php:68` já usa (`reopened_at !== null`), não um relógio, para a regra não ter duas definições.
- **Por que A e não "deixa como está":** sem isso, o botão "Incluir no caixa" desfazia a R6 com um toque — o mesmo dinheiro que a R6 recusa no registro entrava no caixa logo depois, inflando o saldo previsto de um dia em que ele não estava na gaveta (R2) e fazendo o fechamento acusar uma falta que não existe (R3). Também desmentia o aviso de tela já aprovado ("As vendas de hoje não entram nele.", `02-spec.md:252`) e a própria D9.
- **Errata aplicada na spec:** R7 (`02-spec.md:75`), AC44 (`:135`) e a linha nova **D25** na tabela de decisões. R6, AC38, `reopenedWarning`, a tabela de custos e o contrato da API não mudaram.
- **Consequência para a T12:** a tela **não** filtra nada — mostra `unassigned.total_in_cents` e esconde o aviso com `count` = 0. Em caixa reaberto o total já vem só com o dinheiro da data do caixa, então os dois avisos podem aparecer juntos sem se contradizer. **Não escrever texto que prometa incluir dinheiro de outros dias.**
- **Limite que ficou visível, para o dono (não decidido):** dinheiro recebido num dia **sem caixa**, anterior à data do caixa de hoje, não é oferecido por caixa nenhum (a R7 já excluía "data anterior"). Antes da T11b, reabrir um caixa velho "varria" esse dinheiro para o dia errado; agora não mais. Dar um destino a ele é **regra nova**, fora desta tarefa — diga se quer.

## Decidido pela rotina na T12 (31/12, revisável)
- Com dinheiro fora do caixa, o resumo mostra **só** o aviso "fora do caixa" com o botão; o aviso de "nenhuma venda em
  dinheiro" volta quando não há nada a incluir (D26).
- O texto do aviso é o da spec: "{amount} em dinheiro recebido fora do caixa." (sem "de comandas"); a chave ficou
  `cashier.unassigned.warning` (a tabela de textos da spec dizia `unassigned.notice`: corrigida na errata).
- Ao tocar "Fechar caixa", o aviso **continua** na tela, sem o botão, dizendo que esse dinheiro não está no saldo previsto
  e que, para incluir, é preciso desistir do fechamento (D27). O formulário de fechamento não foi tocado; não houve T12b.
- Os textos de `cashier.sales.*` (lista de vendas no detalhe) são rascunho do executor, que a spec nunca escreveu.
- "Comanda" aparece como `nº {tab_id}`, o id interno, porque o JSON não traz outro número; venda sem cliente mostra
  "Cliente não informado"; a lista aparece também no detalhe de um caixa aberto.
- Fundamento completo de D26 e D27: `09-decisao-aviso-fora-do-caixa-t12.md`. Revisão e adendo: `07-revisao-tarefa-12.md`.

## Limites conhecidos da T12 (menores aceitos, não corrigidos)
- **Hora no fuso do aparelho.** A hora da lista de vendas é formatada dentro do componente com locale fixa
  (`CashSessionView.vue:37-38`); o resto do projeto recebe "HH:mm" já no fuso da unidade e o front não mapeia `timezone`.
  Quem abrir o caixa de um aparelho em outro fuso vê a hora deslocada.
- `cash_payments` nulo é mostrado como "nenhuma venda" (`CashSessionView.vue:203,212-214`); na prática o detalhe sempre
  manda a lista.
- `cashier.api.test.ts` não foi estendido para as duas chaves novas.
- O `closingWarning` tem três frases e fica colado ao `noCashSalesHint` do formulário: ~370 caracteres empilhados acima do
  campo "Dinheiro contado". Proposital (a repetição explica a "Sobra"), mas **a altura em 375 px não foi medida**. Encurtar
  a segunda frase é uma linha, se o dono quiser.

## Smoke da T12 e da Fase B para o dono (G8 n.a. na nuvem; 375 px e desktop)
1. Com o caixa **fechado**, registrar um pagamento em dinheiro numa comanda.
2. Abrir o caixa: aparece **só** o aviso "fora do caixa" com o valor e "Incluir no caixa" (o aviso de "nenhuma venda em
   dinheiro" **não** aparece junto).
3. Tocar "Fechar caixa": o aviso continua, com o texto de fechamento e **sem** o botão; "Desistir": o botão volta.
4. "Incluir no caixa": o valor entra no saldo previsto e o aviso some; apertar duas vezes não duplica nada.
5. Fechar o caixa de novo e conferir que **não** há sobra.
6. No histórico, abrir o caixa e conferir a lista "Vendas em dinheiro" (comanda, cliente, valor, hora); venda sem cliente
   mostra "Cliente não informado".
7. Com o caixa já **fechado**, tentar remover o pagamento em dinheiro pela tela da comanda: o erro aparece traduzido **com
   a data** do caixa.
8. Em caixa **reaberto de outro dia**: o total oferecido é só o da data do caixa (T11b), e os dois avisos podem aparecer
   juntos sem se contradizer.

## Próximo passo
**Rotina (31/12 18:45: fechou a T12, `59388c0`, e com ela a Fase B inteira).** A Fase B do caixa está **completa**: o
dinheiro da comanda entra no caixa, o recebido sem caixa aberto é mostrado e pode ser puxado, e o caixa fechado trava o
que tem de travar, com erro traduzido na comanda.
Próxima: **T13 → T14 (Fase C)**, "Concluir informando a forma de pagamento". **A T13 espera a resposta do dono sobre o
teto de 15 consultas do ADR 0004** (o fechamento da comanda já está exatamente em 15 e a T13 soma até 2) — é a única
pendência que bloqueia. Antes da T13, anexar ao `03-tarefas.md` o texto de `08-colar-pedido-3.md` (passos P13 e P14 da
decisão) e a errata da spec para os AC50 a AC66.
**Dono:** o smoke da Fase A e o da Fase B (acima); o teto de consultas do ADR 0004 (bloqueia a T13); o destino do dinheiro
de dias sem caixa; e, revisáveis, a redação do `closingWarning` e se ele quer o botão "Incluir no caixa" também dentro do
fechamento (seria a opção B da D27, com tarefa própria).

## T13 ✅ (02/01, `6d57c9b`) — concluir informando a forma de pagamento

- **O que passou a existir:** `POST schedule/requests/{id}/complete-with-payment` conclui o atendimento e registra, na mesma transação, o pagamento do que falta pagar na comanda. O "Concluir" de um toque **não mudou** (mesma rota, mesma resposta, sem passo novo). Ainda **não há tela**: a interface é a T14.
- **Por que importa:** quem concluía com um toque e recebia em dinheiro via, no fechamento do caixa, uma diferença igual a tudo o que vendeu no dia (AC31, `02-spec.md:15`).
- **Fronteiras respeitadas e provadas:** a Action não tem `use Domain\Cashier` (quem decide o destino do dinheiro é o `RecordTabPayment`, ADR 0005 item 1); `CompleteAppointment.php`, `ReopenAppointment.php`, `CloseTab.php` e `ReopenTab.php` **fora do diff**; travas na ordem agendamento → comanda → caixa (ADR 0005 item 4), com teste que lê a **ordem** na gramática das consultas, não só o nível da transação.
- **Orçamento (G7):** rota nova com 1 serviço e caixa aberto = **pix 40, dinheiro 41**, diferença exata de 1 (a leitura do caixa aberto). `CloseTab` **inalterado**: 14 com 20 itens, 14 com e sem caixa, 15 com desconto na comanda — dentro do teto de 15.
- **Provas:** suíte backend inteira **1315 testes / 7246 asserções / 0 falhas** (base anterior 1279/7005); `PaidCompletionTest` com 35 casos; `ArchitectureTest` e `QueryBudgetTest` verdes; `composer audit --no-dev` exit 0; nenhuma dependência nova; nenhuma migration. Revisão **APROVADA** (`07-revisao-tarefa-13.md`), 13/13 ACs, 0 bloqueantes, 0 importantes.
- **Decidido na T13 (revisável):** o status de sucesso da rota é **201**, não 200 — é o contrato do `ResponsableData` para todo POST que devolve `Data` no projeto (`vendor/spatie/laravel-data/src/Concerns/ResponsableData.php:66-68`), a rota `complete` inclusive.

### Smoke da T13 para o dono (G8 n.a. na nuvem; **esta tarefa não tem tela**)
A rota é de backend e só aparece na interface com a T14. Se quiser conferir antes, é por chamada direta à API, como dona, com caixa aberto:
1. `POST /api/schedule/requests/{id}/complete-with-payment` com `{"method":"cash"}` num atendimento confirmado de hoje: responde **201**, o atendimento fica concluído, e `GET /api/cashier/current` mostra `cash_sales_in_cents` subindo pelo valor da comanda.
2. O mesmo com `{"method":"pix"}`: o caixa **não** muda.
3. Repetir a chamada do passo 1 no mesmo atendimento: **409**, e a comanda continua com **um** pagamento só.
4. Com `{"method":"cash","card_brand":"visa"}`: **422**, e nada é gravado.
5. Sem caixa aberto, `{"method":"cash"}`: conclui igual, e o pagamento fica "fora do caixa".

### Menor aberto da revisão da T13 (não é código, é descrição do plano)
- `03-tarefas.md:604` diz que o `AssertCanActOnBooking` (`backend/src/Domain/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:39`) é "a mesma regra" da privada do `CompleteAppointment.php:66`. Ele é **mais restritivo**: confere também `own->tenant_id !== currentTenant->id()`. Não muda status nenhum (a paridade de erros está provada), mas fica registrado para quem for unificar as duas.

### Não verificado na T13
- **MySQL:** a suíte roda em SQLite, que descarta `FOR UPDATE`. Os casos do AC59 provam **quais** linhas são pedidas com trava e em que ordem, **não** que uma conexão espera a outra. Entra no roteiro `../comanda/08-roteiro-mysql-travas.md`.
- Consultas reais de autenticação (o teste usa usuário simulado); a rota com 2 ou mais serviços; tempo de resposta.
- O `CloseTab` com 2 ou mais serviços passar de 15 é o **B-0032** (`../bugs/README.md:43`), anterior à tarefa.
