# B-0022: revisão independente (G5, G6, G10)

Escopo: diff não commitado sobre `c3d26b7`, só frontend.
Testes rodados pelo revisor (`npx vitest run --maxWorkers=2`): `tabLock.test.ts`, `auth.store.test.ts` e `client.store.test.ts`, 41/41; `http/client.test.ts` e `ClientArea.test.ts`, 35/35.
Limite: os cenários dos achados são por leitura, não reproduzidos. Não houve teste em navegador real pelo revisor. Suíte completa, typecheck e build: não recebidos nem verificados.

## Critérios de aceite

Os testes sem arquivo indicado existem nos dois: `auth.store.test.ts` (barbeiro) e `client.store.test.ts` (cliente).

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | Duas abas juntas: uma renovação, o mesmo par | ✅ | `› renewing at the same time sends one refresh and leaves both signed in with the same pair`; `› ...even if the new pair takes a while to reach the other tab` (atraso de 50 ms); `tabLock.test.ts › hands over the $outcome at once and lets the next tab in only 200 ms later` |
| 2 | Adota o par novo; se vencido, renova com o token novo | ✅ | `› a stale tab adopts the valid stored pair without calling the API...`; `› a stale tab renews once with the stored token when that access also expired...` |
| 3 | Conta diferente nunca é adotada | ✅ | `auth.store.test.ts › never adopts the stored pair of $account` (outro usuário e outro tenant); `client.store.test.ts › never adopts the stored pair of another client` |
| 4 | Logout durante a espera não ressuscita a sessão | ✅ | `› a logout while waiting for the other tab does not bring the session back in either tab` (memória das duas abas e `localStorage`). Ressalva no achado 3 |
| 5 | Sem `navigator.locks`, funciona como antes | ✅ | `tabLock.test.ts › without the API runs the action directly`, `› runs the action when the browser refuses the lock`; `› without locks, a refused refresh adopts the pair another tab stored meanwhile` |
| 6 | Atualizar o perfil não devolve o par antigo | ✅ | `› updating the profile in a stale tab keeps the newer stored pair` |
| 7 | Garantias do B-0018 | ✅ | `client.test.ts › a late 401 neither renews nor ends the session of the new account`, `› a refused refresh does not end the session opened meanwhile`; `auth.store.test.ts › a refresh that succeeds after $meanwhile...`; `ClientArea.test.ts › a refresh of the previous client $outcome late...`; `› an account that signed in while waiting is left alone...` |

Contagem: 7 ✅ / 0 ❌.

## Tentativas de refutar

- **Trava nunca solta por erro:** a falha da ação é engolida antes da espera de 200 ms (`tabLock.ts:23-24`), e a ação nunca roda duas vezes depois de concedida (`:27`). Resta a chamada que não termina (achado 1).
- **Trava reentrante:** a renovação usa `auth: false` (`auth.api.ts:108-113`, `client.api.ts:121-126`), então um 401 dela não pede a trava de novo.
- **Logout com acesso vencido:** a rota exige sessão. O 401 faz o logout esperar a renovação, repetir com o token novo e só então limpar. O token antigo no corpo ainda encerra a família (`Logout.php:22-27`, `LogoutClient.php:21-26`).
- **Quem segura a trava sai, e a outra aba esperava:** a que esperava ainda chama a API com o token antigo, já usado, e o backend recusa.
- **Chamadas paralelas numa aba atrasada:** a adoção vem antes da leitura do token (`auth.store.ts:208-209`, `client.store.ts:115-116`), então dividem a mesma renovação.

## Achados introduzidos pelo diff

1. **IMPORTANTE, não bloqueia** `frontend/src/utils/tabLock.ts:19-23` (com `frontend/src/http/client.ts:90`)
   - Está: a espera pela trava não tem limite, e o `fetch` da renovação também não.
   - Cenário: a renovação da aba 1 fica pendurada (troca de rede no celular). A aba 2, com o acesso vencido, espera junto, e recarregá-la não resolve, porque a trava é da aba 1. "Sair" na aba 2 também espera, com a sessão ainda gravada. Antes, cada aba dependia só da própria chamada.
   - Deveria: limitar o tempo da chamada de renovação. Tratar junto com o B-0024, porque hoje uma falha de rede encerra a sessão. Só furar a trava por tempo traria o reuso de volta.
   - Não verificado: em quanto tempo cada navegador encerra o `fetch`, e o que faz com a trava de uma aba suspensa.
2. **IMPORTANTE, não bloqueia** `frontend/src/Domain/Identity/auth.store.ts:83` e `:187`; `frontend/src/Domain/Client/client.store.ts:63` e `:94`
   - Está: `adoptStored` trata qualquer par gravado diferente como mais novo, sem comparar datas. E a renovação bem-sucedida grava por cima sem ver se outra aba gravou um par mais novo da mesma conta.
   - Cenário: o servidor atende a renovação da aba 1, mas a resposta demora. A aba 2 troca a senha e grava o par P. A resposta da aba 1 chega e grava por cima um par já revogado. Na próxima renovação, a aba 2 troca o P bom pelo revogado, é recusada e a pessoa sai. Antes do diff, a aba 2 seguia com o P da memória. O mesmo vale se a gravação falhar (cota cheia) e o par antigo continuar legível.
   - Não bloqueia: exige a troca de senha dentro do tempo de uma única resposta. A gravação por cima já existia; o que é novo é a aba boa adotar o par ruim.
   - Deveria: adotar só se `accessExpiresAt` for maior que o da memória e, depois da renovação, adotar o par gravado se ele for mais novo que a resposta.
3. **MENOR, não bloqueia** `frontend/src/Domain/Identity/auth.store.ts:177`; `frontend/src/Domain/Client/client.store.ts:84`
   - Está: `wasStored` é lido depois da espera. Se outra aba saiu enquanto esta esperava, ele vale `false`, a proteção não atua e o refresh é enviado. Só a recusa do servidor impede a volta da sessão.
   - Cenário: a renovação da aba 1 falha por rede e o logout dela também não chega ao servidor, só limpa o navegador. A rede volta, a aba 2 recebe a trava, renova com o token ainda vivo e grava a sessão de novo. Os testes só cobrem o logout feito pela aba que espera.
   - Deveria: ler `wasStored` em `doRefresh`, antes de pedir a trava, e encerrar sem chamar a API se a sessão gravada sumiu. Incluir o teste.
4. **MENOR, não bloqueia** `frontend/src/Domain/Identity/auth.store.ts:84`; `frontend/src/Domain/Client/client.store.ts:64`
   - Está: adotar regrava no `localStorage` o que acabou de ser lido, e em `refreshAccess` isso ocorre fora da trava.
   - Cenário: no Firefox, a aba 2 sai; nos milissegundos em que a aba 1, atrasada, ainda lê o valor antigo, ela o grava de volta. O servidor já revogou o par, então a sessão volta só na aparência, até o primeiro 401.
   - Deveria: adotar só na memória, sem gravar.
5. **MENOR, não bloqueia** testes "never adopts..." nos dois arquivos
   - Está: por leitura, passariam sem a correção, porque o código anterior também não adotava outra conta antes de renovar. Servem de proteção contra regressão, não de prova do conserto. Os do AC1, AC2 e AC6 dependem dele.

Total: 0 CRITICAL, 2 IMPORTANTE, 3 MENOR.

## Já existia

- Renovar ou salvar o perfil ainda grava por cima da sessão de outra conta aberta em outra aba (`auth.store.ts:91` e `:187`, `client.store.ts:94` e `:176`): B-0023.
- Queda de rede na renovação encerra a sessão (`auth.store.ts:194`, `client.ts:132`): B-0024.
- Fechar ou recarregar a aba depois que o servidor usou o token e antes de a resposta ser gravada ainda leva ao reuso. A trava não cobre isso. Sem registro próprio no `README.md`.

G6: o diff não toca backend, rota, cache, migração nem texto de tela, e não há segredo no código.

## Veredito

**APROVADO**. O defeito do B-0022 está corrigido e provado nas duas stores. Os achados 1 e 2 pedem registro próprio; o 3 e o 4 são ajustes pequenos.

## Segunda rodada

Escopo: só os ajustes dos achados 2, 3 e 4 em `auth.store.ts`, `client.store.ts` e nos testes das duas stores. As linhas citadas na primeira rodada são da versão anterior.
Que cada teste novo falharia sem o ajuste foi conferido por leitura; o revisor não desfez o código.

| # | Situação | Ajuste | Teste, nas duas stores | Sem o ajuste |
|---|----------|--------|------------------------|--------------|
| 2 | Resolvido no cenário da troca de senha; resta o achado 6 | Depois da renovação, o par gravado por outra aba vence (`client.store.ts:100`, igual em `auth.store.ts`) | `› a pair stored by another tab during the refresh (password change) wins over the renewed one` | Ficaria `refresh-2` no lugar de `refresh-9` |
| 3 | Resolvido | `wasStored` lido antes da trava (`client.store.ts:116`) e conferido antes da chamada (`:80`) | `› a logout in another tab during the wait ends the waiting tab without calling the API` | Haveria uma segunda chamada de renovação |
| 4 | Resolvido | Adotar só muda a memória (`client.store.ts:65`) | `› adopting the stored pair does not write it again` | Haveria uma gravação, e o teste exige zero |

AC1 a AC7 continuam ✅ (7 ✅ / 0 ❌). O achado 1 e o caso da aba fechada antes de gravar a resposta vão para o quadro, por decisão do orquestrador.

### Testes

- Três arquivos do escopo, `client.test.ts` e `ClientArea.test.ts` juntos: 81/82 na primeira execução e 82/82 na repetição.
- A falha foi em `ClientArea.test.ts › deletes the account with the password and forgets the session`: a tela não mudou dentro do limite do `waitFor`. Sozinho, o arquivo passou 4 de 4 vezes.
- Causa provável: lentidão da máquina (carga 16 logo depois da falha), não confirmada. O caminho do teste (`deleteAccount` e `forget`) não foi alterado pelo diff.

### Achado novo

6. **MENOR, não bloqueia** `frontend/src/Domain/Client/client.store.ts:61-67` (igual em `auth.store.ts`)
   - Está: a adoção continua sem comparar datas. É o resto do achado 2.
   - Cenário: a renovação dá certo, mas gravar falha (cota cheia) e o par antigo segue legível. Na próxima renovação, a aba troca o par bom da memória pelo antigo, já usado, e a pessoa sai. Raro, porque o par novo tem quase o mesmo tamanho do antigo.
   - Deveria: adotar só se `accessExpiresAt` for maior que o da memória.

### Veredito

**APROVADO**.
