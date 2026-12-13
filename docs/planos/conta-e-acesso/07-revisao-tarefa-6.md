# Revisão independente: T6 "Trocar a própria senha: tela"

Escopo: working tree não commitado (`git status --short`): `frontend/src/Domain/Identity/__tests__/auth.store.test.ts`, `Domain/Identity/auth.api.ts`, `Domain/Identity/auth.store.ts`, `Domain/Settings/SecuritySettingsTab.vue`, `i18n/pt-BR.ts`, `Domain/Settings/PasswordCard.vue` (novo), `Domain/Settings/__tests__/SecuritySettingsTab.test.ts` (novo). Caminhos abaixo relativos a `frontend/src/`. Sem arquivo fora da lista; DS, backend e cartões 2FA/push intactos (`SecuritySettingsTab.vue:148` só acrescenta `<PasswordCard />`).

## ACs

| AC | Prova | Resultado |
|---|---|---|
| AC45: cartão "Senha" para dona e barbeiro | `Domain/Settings/__tests__/SecuritySettingsTab.test.ts › shows the password card to the %s` (it.each owner/barber, l.54) | ✅ |
| AC45: botão desabilitado até atual + nova 8+ | `SecuritySettingsTab.test.ts › keeps the button disabled until there is a current password and a new one with 8+ characters` (l.66); regra em `PasswordCard.vue:25` | ✅ |
| AC45: erro `current_password` mostra o texto de senha atual errada | `SecuritySettingsTab.test.ts › shows the wrong current password text on a current_password field error` (l.84) | ✅ |
| AC45: sucesso limpa os campos | `SecuritySettingsTab.test.ts › clears the fields on success and keeps this device signed in with the new tokens` (l.99) | ✅ |
| Tarefa: `changePassword` guarda a sessão nova sem deslogar | `Domain/Identity/__tests__/auth.store.test.ts › changePassword stores the new pair from the answer and stays signed in` (l.105) e `SecuritySettingsTab.test.ts:118-121` | ✅ |

## Gates

| Gate | Resultado | Evidência |
|---|---|---|
| G5 ACs cobertos | ✅ | Tabela acima; testes em AAA, asserções sobre DOM (`getByLabelText`/`findByRole('alert')`), corpo enviado (`SecuritySettingsTab.test.ts:117`) e sessão persistida (`SecuritySettingsTab.test.ts:121`, `auth.store.test.ts:117`) |
| G6 Isolamento e segurança | ✅ | Sem leitura/escrita por tenant nova nem rota pública (backend da T5). Textos só via `t(...)` em `PasswordCard.vue` (chaves `i18n/pt-BR.ts:495-504`); nenhuma string solta no template. Senha não vai para log nem storage: `auth.store.ts` `changePassword` só chama `setSession` (sem `logSecurityEvent`); o formulário vive em `reactive` local e é limpo no sucesso (`PasswordCard.vue:33-34`). Inputs com `<label for>` (`components/ui/TextField.vue:41-43`), `autocomplete="current-password"`/`"new-password"` (`PasswordCard.vue:55,62`), `maxlength` 72 (`PasswordCard.vue:56,63`), feedback com `role="alert"`/`"status"` (`PasswordCard.vue:73`) |
| G10 Revisão independente | ✅ com ressalvas | 0 CRITICAL, 1 IMPORTANTE, 3 MENOR (abaixo) |

## Achados

### IMPORTANTE

1. **Outra aba do painel apaga a sessão nova do aparelho.** `Domain/Identity/auth.store.ts:144-157` (`doRefresh`) + `auth.store.ts:39-43` (`writeSession`) + `http/client.ts:103-105`.
   O que está: a sessão fica em `localStorage` (`auth.store.ts:18,41`) mas cada aba guarda a própria cópia em memória e não há sincronização entre abas (nenhum listener `storage` em `src/`). Após a troca, uma segunda aba aberta (ex.: o Dashboard, que faz polling a cada 30 s via `useLiveRefresh`, `composables/useLiveRefresh.ts:7`, `Dashboard/DashboardView.vue:114`) envia o access token antigo (revogado pela T5, `backend/src/Domain/Identity/Actions/RevokeUserSessions.php:20-21`) → 401 → `refreshAccess` com o refresh antigo → recusado → `setSession(null)` → `localStorage.removeItem('linkcut.session')`. A aba de Configurações segue logada só em memória; no próximo reload ou nova aba o usuário cai no login. Antes da T6 nenhum fluxo revogava o token do próprio aparelho mantendo a sessão, então a exposição é nova.
   O que deveria: a tarefa exige "guarda a sessão nova, sem deslogar o aparelho" (`docs/planos/conta-e-acesso/03-tarefas.md:132`; D6 em `02-spec.md:34`). Correção mínima e KISS (CLAUDE.md regra 2): em `doRefresh`, antes de zerar, reler `readSession()` e, se o `refreshToken` guardado for diferente do que falhou, adotar o guardado e repetir (ou ouvir `window` `storage` para `linkcut.session`). Com teste: sessão em memória antiga + `localStorage` com o par novo + refresh 401 ⇒ sessão mantida.

### MENOR

1. `Domain/Identity/auth.store.ts:150-156`: mesma corrida dentro da aba. Um `doRefresh` iniciado antes da resposta do `POST /me/password` captura o refresh antigo (`auth.store.ts:145`), falha depois que a T5 revogou e executa `setSession(null)` por cima da sessão nova gravada em `auth.store.ts:206`. Hoje a aba Segurança não tem polling, então a janela é estreita. Deveria: no `catch` de `doRefresh`, só zerar se `session.value?.refreshToken === current.refreshToken` (a mesma guarda resolve o IMPORTANTE 1 se combinada com o `readSession()`).
2. `Domain/Settings/__tests__/SecuritySettingsTab.test.ts:86`: o 422 é simulado com o código `'VALIDATION_ERROR'`, que não existe; o real é `VALIDATION_FAILED` (`types/apiErrorCode.ts:3`). Passa porque `hasFieldError` ignora o código (`composables/useApiErrors.ts:80-83`), mas o teste deveria usar `ApiErrorCode.ValidationFailed` para refletir a resposta do backend.
3. `Domain/Settings/__tests__/SecuritySettingsTab.test.ts:66-81`: "Act and Assert" misturados (três estados intermediários guardados em variáveis e conferidos juntos). Prova o comportamento, mas foge do AAA pedido (CLAUDE.md regra 4); dividir em `it.each` dos estados (vazio, só nova, nova curta, válido) deixa cada caso com um Act e um Assert.

Sem achado em: mapeamento de erro (422 `current_password` → `wrongCurrent`; demais via `errors.api.<messageKey>`, `PasswordCard.vue:37-40`, inclusive o 429 do limiter da T5); envelope (`auth.api.ts` lê `response.data` e converte com `toSession`); N+1, migração, segredo no código, fronteira de domínio (Settings usa só o store de Identity, como a aba já fazia em `SecuritySettingsTab.vue:8`).

## Veredito

**REPROVADA** (CORRIGIR): ACs 5 ✅ / 0 ❌; achados 0 CRITICAL, 1 IMPORTANTE, 3 MENOR. O IMPORTANTE vira tarefa de correção do executor (gates.md, G10); os MENOR podem entrar na mesma correção.

## Ciclo 1

Escopo: commit `038b8ef` (`git diff origin/main -- frontend`). Caminhos relativos a `frontend/src/`. `npx vitest run` não executado por este revisor (Bash restrito a git/ls/grep nesta revisão); conferência por leitura de código e testes.

### Achados do ciclo 0

| Achado | Situação | Evidência |
|---|---|---|
| IMPORTANTE 1 (aba velha apaga `linkcut.session`) | Corrigido | `Domain/Identity/auth.store.ts:157-161` relê `readSession()` e adota o par guardado se o refresh token for outro; teste `Domain/Identity/__tests__/auth.store.test.ts › a stale tab adopts the newer stored pair when its refresh is refused and keeps localStorage` (l.121) confere sessão e `localStorage` |
| MENOR 1 (corrida na mesma aba) | Corrigido | `auth.store.ts:156`; teste `auth.store.test.ts › a refresh that fails after a newer session was set in this tab does not overwrite it` (l.138) |
| MENOR 2 (código 422 errado) | Corrigido | `Domain/Settings/__tests__/SecuritySettingsTab.test.ts:87` usa `ApiErrorCode.ValidationFailed` |
| MENOR 3 (Act/Assert misturados) | Corrigido | `SecuritySettingsTab.test.ts:67-83` virou `it.each` com um Act e um Assert por estado |

Sem laço infinito: `http/client.ts:104` repete a chamada uma única vez; se o par adotado também for recusado, a próxima chamada refaz o refresh com ele, cai em `auth.store.ts:158` (mesmo token) e zera. Sessão legitimamente revogada (ex.: staff removido na T1) continua sendo limpa quando memória e storage têm o mesmo par (`auth.store.ts:162`).

### Gates

| Gate | Resultado | Evidência |
|---|---|---|
| G5 ACs cobertos | ✅ | ACs 5 ✅ / 0 ❌ (tabela do ciclo 0 mantida; linhas atuais: `SecuritySettingsTab.test.ts:55,67,85,100`, `auth.store.test.ts:105`) |
| G6 Isolamento e segurança | ❌ | Adoção do par guardado sem checar o usuário reabre a sessão de outra pessoa numa aba que deveria cair no login (IMPORTANTE 1 abaixo) |
| G10 Revisão independente | ❌ | 0 CRITICAL, 1 IMPORTANTE, 2 MENOR |

### Achados

#### IMPORTANTE

1. **Aba velha adota a sessão de outro usuário após "Sair" + novo login em outra aba.** `Domain/Identity/auth.store.ts:157-161`.
   O que está: a condição é só `stored.refreshToken !== current.refreshToken`. Cenário de aparelho compartilhado (recepção): dona logada na aba A (ex.: Configurações ou Dashboard com polling, `composables/useLiveRefresh.ts:7`); na aba B ela clica "Sair" (`auth.store.ts:178-186` → `backend/src/Domain/Identity/Actions/Logout.php:19,27` revoga access e família de refresh) e um barbeiro entra. Na próxima chamada da aba A: 401 → refresh recusado → `readSession()` devolve o par do barbeiro (outro `user.id`, possivelmente outro `tenantId`) → `setSession(stored)` e `return true`, sem `onSessionExpired` (`http/client.ts:104-105`). A aba A continua na rota/tela da dona com os dados já carregados, sem passar pelo guard de rota, agora autenticada como barbeiro e enviando o `X-Unit` da dona (`http/client.ts:73`). Antes da correção essa aba ia para o login; o "Sair" deixa de encerrar a tela nas outras abas.
   O que deveria: adotar só se for a mesma conta: `stored.user.id === current.user.id && stored.user.tenantId === current.user.tenantId`; caso contrário `setSession(null)` como antes (fronteira de sessão por usuário/tenant, `.claude/skills/linkcut-projetar-modulo/references/base-linkcut.md` isolamento por tenant; CLAUDE.md regra 3). Com teste: memória com usuário 7 + storage com par novo de usuário 8 + refresh 401 ⇒ `ensureSession()` falso e sessão nula.

#### MENOR

1. `Domain/Identity/auth.store.ts:156`: com `session.value` nulo (logout nesta aba durante o refresh) `undefined !== current.refreshToken` é verdadeiro e `doRefresh` devolve `true` sem sessão; o cliente repete a chamada sem `Authorization` (`http/client.ts:71,104`) e o 401 sobe sem `onSessionExpired`. Deveria: `if (session.value && session.value.refreshToken !== current.refreshToken) return true`.
2. `Domain/Identity/__tests__/auth.store.test.ts`: falta o caso negativo do novo ramo: refresh recusado com o mesmo par em memória e no `localStorage` ⇒ `ensureSession()` falso e `linkcut.session` removida (`auth.store.ts:162-163`). É o caminho do staff removido (T1) e só ele protege contra o ramo de adoção ficar permissivo demais; hoje nenhum teste de store o cobre (`http/client.test.ts:128` testa outra coisa).

### Veredito

**REPROVADA** (CORRIGIR): ACs 5 ✅ / 0 ❌; achados 0 CRITICAL, 1 IMPORTANTE, 2 MENOR. Os quatro achados do ciclo 0 foram corrigidos; o IMPORTANTE novo foi introduzido pela própria correção (`auth.store.ts:158`) e se resolve com a guarda de `user.id`/`tenantId` mais o teste negativo.

## Ciclo 2

Escopo: commit `c5ae21d` (delta `git diff HEAD~1 -- frontend`: só `Domain/Identity/auth.store.ts` e `Domain/Identity/__tests__/auth.store.test.ts`; acumulado `git diff origin/main -- frontend`). Caminhos relativos a `frontend/src/`. Gates de execução: saída do verificador do ciclo 1 (typecheck limpo, vitest 554/554, build ok, arquivos de pacote intactos); a nova rodada do ciclo 2 corre em paralelo e não foi recebida por este revisor.

### Achados do ciclo 1

| Achado | Situação | Evidência |
|---|---|---|
| IMPORTANTE 1 (adoção do par de outro usuário) | Corrigido | `Domain/Identity/auth.store.ts:160-161` só adota se `stored.user.id === current.user.id` e `stored.user.tenantId === current.user.tenantId`; senão cai em `setSession(null)` (`auth.store.ts:165-166`). Teste `Domain/Identity/__tests__/auth.store.test.ts › does not adopt the stored pair of another user: the stale tab ends its session` (l.154): `ensureSession()` falso, sessão nula e `linkcut.session` removida |
| MENOR 1 (`true` com sessão nula) | Corrigido | `auth.store.ts:157` `if (!session.value) return false`. Teste `auth.store.test.ts › a refresh that fails after a logout in this tab does not report a session` (l.190); discrimina a correção porque o `POST /logout` 204 resolve antes do 401 do refresh (`http/client.ts:86` retorna sem ler corpo; o 401 ainda passa por `response.json()`, `http/client.ts:88`), então o `catch` encontra a sessão já zerada |
| MENOR 2 (falta caso negativo com mesmo par) | Corrigido | `auth.store.test.ts › clears the stored session when the refresh is refused and nothing newer is stored` (l.174): mesmo par em memória e storage ⇒ falso, sessão nula e storage limpo |

Regressões verificadas sem achado: laço de repetição (`http/client.ts:104` repete uma vez; par adotado recusado cai em `auth.store.ts:162` com o mesmo token e zera); sessão revogada continua limpa (l.174); outra conta não é adotada (l.154); corrida com logout na mesma aba (l.190) e com sessão nova na mesma aba mantida (`auth.store.ts:158`, teste l.138). Readoção do par da mesma conta após "Sair" + novo login da mesma pessoa em outra aba é o comportamento pretendido (mesmo usuário e tenant). Os testes da conta diferente variam só `user.id`; a guarda de `tenantId` está no código (`auth.store.ts:160`), sem caso próprio, o que não altera o comportamento coberto (ids são globais).

### Gates

| Gate | Resultado | Evidência |
|---|---|---|
| G5 ACs cobertos | ✅ | ACs 5 ✅ / 0 ❌ (linhas: `SecuritySettingsTab.test.ts:55,67,85,100`, `auth.store.test.ts:105`) |
| G6 Isolamento e segurança | ✅ | Adoção restrita à mesma conta e tenant (`auth.store.ts:160-161`), com teste negativo (l.154); sessão revogada limpa (l.174); nenhum texto solto, segredo ou log de senha introduzido no delta |
| G10 Revisão independente | ✅ | 0 CRITICAL, 0 IMPORTANTE, 0 MENOR |

### Achados

Nenhum.

### Veredito

**APROVADA**: ACs 5 ✅ / 0 ❌; achados 0 CRITICAL, 0 IMPORTANTE, 0 MENOR. Os três achados do ciclo 1 foram corrigidos com teste, sem regressão nova.
