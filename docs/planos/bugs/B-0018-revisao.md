# B-0018: revisão independente (G5, G6, G10)

Escopo: `19f866b`, só frontend.
Limite: revisão por leitura; o revisor não rodou testes, e os cenários dos achados não foram reproduzidos. Gates recebidos do orquestrador: typecheck e build ok, vitest 939/939.

## Critérios de aceite

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | Unidade lida uma vez por pedido; nula continua nula | ✅ | `client.test.ts › repeats a write on the unit it was made for`, `› repeats a file upload on the unit it was made for`, `› keeps a write without unit when one is chosen meanwhile` |
| 2 | Comportamento do B-0009 preservado | ✅ | `client.test.ts › never repeats a write refused with UNIT_FORBIDDEN...`, `› repeats a refused read only once`, `› a read refused after the refresh reports the unit that was sent and is repeated once without it`, `› a write refused after the refresh is not repeated on another unit`; `organization.store.test.ts › recovers every call sent at the same time with the old unit`. A escolha nova é protegida em `organization.store.ts:58` |
| 3 | Nunca reenviar com o token de outra conta, nem encerrar a sessão nova | ❌ | **Comportamento.** Os dois testes novos cobrem só parte dos caminhos. Achados 1, 2 e 3 |
| 4 | Sem autenticação e cliente seguem sem `X-Unit`; FormData igual | ❌ | **Só falta prova.** Correto por leitura (`client.ts:76`). Cliente e FormData têm teste; nenhum confere `auth: false` com unidade ativa. Achado 5 |
| 5 | Renovação da mesma conta continua transparente | ❌ | **Só falta prova.** Correto por leitura (abaixo), mas nenhum teste repete um pedido com sucesso usando `accountId`. Achado 4 |

Contagem: 2 ✅ / 3 ❌ (1 por comportamento, 2 por falta de teste).

## AC5 e laços: tentativas de refutar

- **`accountId` nulo antes e preenchido depois:** não acontece ao recarregar. As stores leem a sessão inteira do `localStorage`, de forma síncrona, ao serem criadas (`auth.store.ts:51`, `client.store.ts:33`), e o id vem na mesma sessão que o token. Sem sessão, a renovação devolve `false` (`auth.store.ts:146`, `client.store.ts:52`). Nulo e depois preenchido só ocorre se alguém entrar no meio, e aí negar é o certo.
- **Sessão gravada por versão antiga:** o id do cliente já era gravado na primeira versão da área do cliente (`26ee287`).
- **Vários 401 simultâneos:** todos esperam a mesma renovação (`auth.store.ts:171`, `client.store.ts:67`) e comparam o mesmo id.
- **Laço infinito:** não há. O pior caso de uma leitura são 4 envios e 2 renovações (`client.ts:111-144`).

## Achados

1. **IMPORTANTE** `frontend/src/Domain/Client/client.store.ts:57-61` e `frontend/src/Domain/Identity/auth.store.ts:151`
   - Está: a resposta da renovação da conta A é aplicada sem conferir se a sessão atual ainda é a de A.
   - Cenário de recusa (cliente): a renovação de A está em voo, B entra em `/<slug>/login`, a API recusa a de A. A linha 61 apaga a sessão de B, e `client.ts:119` ainda chama `forget`.
   - Cenário de sucesso (barbeiro e cliente): a renovação de A responde depois da entrada de B e grava a sessão de A por cima. A checagem de `client.ts:122` passa, porque a conta voltou a ser A, e o que B fizer em seguida vai para a conta de A.
   - O defeito das stores é anterior ao commit, mas o AC 3 o proíbe.
   - Deveria: depois do `await`, só gravar ou apagar se a sessão ainda for a que pediu a renovação. A falha do barbeiro já faz isso (`auth.store.ts:157-158`).
2. **IMPORTANTE** `frontend/src/http/client.ts:142` (com `:113`)
   - Está: a repetição após `UNIT_FORBIDDEN` chama `sendOnSession` de novo, que relê a conta já trocada.
   - Cenário: leitura de A na unidade 10 em voo; A sai e B entra; chega o 403. A leitura é repetida com o token de B, e a resposta vai para quem pediu por A. Só afeta leitura.
   - Deveria: ler a conta uma vez em `http()`, como a unidade, e conferir antes de qualquer repetição.
3. **IMPORTANTE** `frontend/src/http/client.ts:118-122`
   - Está: a conta só é conferida depois de `refresh()` ter dado certo.
   - Cenário: um 401 atrasado de A chega com B já dentro. O pedido de A renova a sessão de B sem necessidade; se essa renovação falhar, até por queda de rede, `onSessionExpired` encerra a sessão de B.
   - Deveria: conferir a conta antes de renovar e de novo antes de `onSessionExpired`.
4. **MENOR** `frontend/src/http/client.test.ts:182` e `frontend/src/Domain/Client/__tests__/ClientArea.test.ts:272-274`
   - Está: os testes do cliente HTTP não passam `accountId`, e os das stores só cobrem a troca de conta. Se a comparação negasse a mesma conta por engano, nada falharia. O teste do cliente também não confere que a sessão nova continua aberta.
   - Deveria: um teste com a store real e dois pedidos simultâneos em 401 (uma renovação, os dois repetidos com sucesso), e a conferência da sessão nova (gate G6).
5. **MENOR** `frontend/src/http/client.test.ts:29`
   - Está: o teste do `X-Unit` cobre barbeiro e cliente, não `auth: false`.
   - Deveria: incluir um pedido sem autenticação com unidade ativa.
6. **MENOR** `frontend/src/http/client.ts:32`
   - Está: `accountId` é opcional. Sem ele, a comparação é `undefined` com `undefined` e a proteção some em silêncio.
   - Deveria: ser obrigatório no tipo.

Total: 0 CRITICAL, 3 IMPORTANTE, 3 MENOR.

Sem achado de isolamento no backend, rota pública, migração, texto solto ou segredo: o commit não toca nesses pontos.

## Veredito

**CORRIGIR**. O defeito original, gravação da unidade A indo para a B, está corrigido e provado. Faltam os três caminhos de troca de conta do AC 3.

## Segunda rodada

Escopo: `0b81d2b`. Revisão por leitura; o revisor não rodou testes. Gates recebidos do orquestrador: typecheck e build ok, vitest 950/950.

### Achados da primeira rodada

| # | Situação | Evidência |
|---|----------|-----------|
| 1 | Resolvido | `auth.store.ts:156`, `client.store.ts:62` e `:66`; `auth.store.test.ts › a refresh that succeeds after $meanwhile does not bring the old session back` (3 casos); `ClientArea.test.ts › a refresh of the previous client $outcome late leaves the session opened meanwhile alone` (2 casos) |
| 2 | Resolvido | Conta lida uma vez em `http()` e conferida antes da repetição; `client.test.ts › a read refused by unit is not repeated and leaves the unit of the new account alone` |
| 3 | Resolvido | `client.test.ts › a late 401 neither renews nor ends the session of the new account`, `› a refused refresh does not end the session opened meanwhile` |
| 4 | Resolvido | `auth.store.test.ts › requests refused at the same time share one refresh and are all repeated with the new token`; `ClientArea.test.ts › client requests refused at the same time share one refresh and are all repeated` |
| 5 | Resolvido | `client.test.ts › sends X-Unit only on barber requests when a unit is selected` |
| 6 | Resolvido | `accountId` obrigatório em `client.ts:32` |

Os ACs 3, 4 e 5 passam a ✅. Contagem: 5 ✅ / 0 ❌.

### Tentativas de refutar

- **Renovação de A em voo, com saída ou entrada de B:** a resposta é ignorada, com sucesso ou recusa. O pedido de A não é repetido.
- **Mesma conta em sessão nova:** a sessão nova fica, e o pedido antigo é repetido com o token dela. É a mesma pessoa, então o AC 3 é respeitado.
- **Renovação por refresh token:** a entrada do mapa é gravada antes de o `finally` poder apagá-la, e cada promessa apaga só a própria chave. A sessão nova não espera a antiga, e o mesmo token nunca é enviado duas vezes em paralelo na mesma aba.
- **Rotação por outra aba:** a comparação usa a sessão em memória, não o `localStorage`. Por isso, outra aba não faz esta descartar uma resposta boa. O que acontece quando as duas usam o mesmo token está no achado 7.
- **401 simultâneos e uso normal:** uma renovação, todos repetidos. Um 401 que chega depois de a renovação terminar renova de novo com o token atual, como antes.
- **Renovação recusada na própria conta:** a sessão fica nula e `onSessionExpired` continua levando ao login.

### Achados novos

Os três são anteriores a este trabalho e não violam os ACs. Pedem registro próprio.

7. **IMPORTANTE** (anterior, não bloqueia) `frontend/src/Domain/Client/client.store.ts:65-68` e `frontend/src/Domain/Identity/auth.store.ts:165-169`
   - Está: a trava de renovação vale por aba. A segunda aba que usa o mesmo refresh token cai na detecção de reuso, e o backend revoga a família inteira (`RefreshSession.php:48-49`, `RefreshClientSession.php:30-31`).
   - Cenário: duas abas abertas com o acesso vencido. A aba 1 renova; a aba 2 ainda tem o token antigo em memória e renova também. No cliente, a aba 2 apaga a sessão gravada. No barbeiro, ela adota o par novo, já revogado, e a próxima renovação desloga as duas.
   - Deveria: antes de renovar, reler a sessão gravada e adotar o par mais novo da mesma conta, com trava entre abas (`navigator.locks`).
8. **MENOR** (anterior) `frontend/src/Domain/Identity/auth.store.ts:72-73`, `:196`, `:224` e `frontend/src/Domain/Client/client.store.ts:111`, `:131-132`, `:145`
   - Está: respostas atrasadas de perfil, troca de senha e saída são aplicadas à sessão atual sem conferir de quem é.
   - Cenário: A salva o perfil, B entra antes da resposta, e a sessão de B passa a mostrar os dados de A. Com o id errado, a próxima repetição de B após um 401 também é negada uma vez.
   - Deveria: a mesma conferência usada na renovação.
9. **MENOR** (anterior) `frontend/src/Domain/Identity/auth.store.ts:157` e `:171`; `frontend/src/Domain/Client/client.store.ts:63` e `:68`
   - Está: a renovação grava ou apaga o `localStorage` sem ver se outra aba já gravou a sessão de outra conta.
   - Cenário: B entra na aba 2 e a aba 1, ainda com A, renova. A aba 2 segue como B até recarregar; depois abre como A, ou deslogada se a renovação foi recusada.
   - Deveria: não tocar no que está gravado quando for de outra conta.

Total novo: 0 CRITICAL, 1 IMPORTANTE, 2 MENOR, todos anteriores ao B-0018.

### Veredito

**APROVADA**.
