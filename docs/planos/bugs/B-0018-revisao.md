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
