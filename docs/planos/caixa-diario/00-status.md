# Caixa diário (módulo 8) — status

- **Status:** em andamento, 10/15 tarefas, **Fase A fechada** (T9 ✅ em 28/12, `2943de9`; T8 ✅ em 28/12, `9ec1747`; T7 ✅ em 28/12, `6bd6ff5`; T6 ✅ em 27/12, `2a5045a`; T5 ✅ em 27/12, `f4eacef`; T1 ✅ em 25/12, `1a26899`; T2 ✅ em 26/12, `e001ccc`; T3 ✅ em 26/12, `2ddf4d6`; T3b ✅ em 26/12, `18f5a8e`; T4 ✅ em 26/12, `43dbde8`; nenhuma parada no meio). Projetado e aprovado pela rotina em 2026-12-25 (13:45), revisável pelo dono. Fase A pronta para executar; Fase B bloqueada; Fase C (pedido 3 do dono) projetada em 28/12 e bloqueada pela 0012 T7b.
- **Spec:** `02-spec.md` (49 ACs: AC1 a AC35 e AC47 a AC49 na Fase A; AC36 a AC46 na Fase B). Design system: `02b-design-system.md` (nenhum componente novo). Mapa: `00-mapa-codigo.md`. Concorrência: `01-concorrencia.md`. Rascunho de ADR: `07-adr-rascunho.md`. A Fase C tem AC50 a AC66, ainda só nas tarefas (errata da spec pendente).
- **Decisão no repo:** `docs/decisoes/0015-caixa-diario.md`. O passo P3 da decisão cobre T3 + T3b. Passos P13 e P14 (Fase C) a colar: texto em `08-colar-pedido-3.md`.
- **Tarefas:** `03-tarefas.md`. Fase A: T1 a T9 mais a T3b, 8 dias. Fase B: T10 a T12, 2 dias. Fase C: T13 e T14, 2 dias, escritas em `03-tarefas.md` (anexar ao `03-tarefas.md`; ver `08-colar-pedido-3.md`).
- Tarefas revisadas pelo Fable: 2026-12-25 (rotina 18:45). T1 reescrita para execução direta (colunas, assinaturas das Actions, quem trava, 13 testes); T3 quebrada em T3 (abrir e caixa atual) e T3b (movimentos), Fase A de 7,5 para 8 dias; ACs devolvidos ao texto literal da spec, `arquivo:linha` corrigidos e 4 testes acrescentados (transação na T3b e na T4, isolamento das Actions na T1, orçamento da lista de movimentos na T5). Escopo e spec sem alteração.
- **Executor:** `linkcut-implementador` (opus nas de complexidade alta: T1, T3b, T4, T7, T10, T13).

## Bloqueios
- Fase B: resposta do dono à P1 (o dinheiro entra no caixa no registro do pagamento ou no fechamento da comanda) e a 0012 T7b; a T12 também espera a 0012 T9. Resposta do dono (26/12, chat): **A**, o dinheiro entra no caixa quando o pagamento é registrado; aplicada em 27/12 como ADR 0005 (`docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md`, `b906674`; o 0004 não foi editado). A Fase B segue esperando a 0012 T7b.
- Fase C: a T13 espera a 0012 T7b e a T10; a T14 espera a T13. Não espera a 0012 T9.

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

## Próximo passo
**Rotina (30/12 18:45: a T10 fechou, `267050e`):** próxima é a **T11** (fora do caixa e vendas em dinheiro no detalhe, backend, ~0,5 dia), depois a **T12**, que fecha a Fase B e liga a tradução do 409 `CASH_SESSION_CLOSED` na tela da comanda (AC46). Texto antigo deste campo, mantido como histórico: T10 (Dinheiro da comanda entra no caixa), com o `linkcut-implementador` em `opus` — é backend de dinheiro, tamanho G, complexidade alta e cruza `Sales` e `Cashier`. Nada mais do módulo Comanda a espera: a 0012 T7b fechou em 29/12 (`bc37ce7`) e a T9 em 30/12 (`5c96d0d`), e o MVP da comanda fechou com a T10 em 30/12 (`8d58f2a`). Depois: T11 → T12 (fecha a Fase B) → T13 → T14 (Fase C, pedido 3 do dono, projetado; trechos em `08-colar-pedido-3.md`).
**Correção de registro (30/12, 18:45):** as T10 a T14 estavam marcadas `⛔` em `03-tarefas.md` desde antes de 29/12, embora o painel já as registrasse como liberadas nos dias 29 e 30. Por causa disso o `quadro.md` apontava a próxima tarefa errada (ia para a F3 da comanda, pulando o caixa inteiro). As cinco voltaram a `⏳` e o quadro passou a apontar 0015 T10. Só a dependência interna da fase continua (T10 → T11 → T12; T13 → T14).
**Dono:** smoke da Fase A; regras no painel ("Perguntas para o dono").
