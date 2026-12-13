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
