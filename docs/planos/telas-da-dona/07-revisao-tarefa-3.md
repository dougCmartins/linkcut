# Revisão independente — 0008 T3 (G5, G6, G10)

Veredito: APROVADA COM RESSALVAS (nenhum CRITICAL; 0 IMPORTANTE; 2 MENOR). Equivale a APROVADA para merge.
Base: `git diff` do working tree (6 arquivos, todos na lista permitida; só acréscimos nos testes). Gates recebidos (typecheck, vitest 496, build) não foram reexecutados por mim.

## ACs

| AC | Status | Código | Prova |
|---|---|---|---|
| AC18 | ✅ | `router.ts:72` (`requiresOwner: true`); guarda `auth.guard.ts:47-48` | `auth.guard.test.ts › sends a barber away from the expenses screen and lets the owner in` (barberPath = `/painel`) |
| AC19 | ✅ | idem | mesmo teste (`ownerRouter ... name 'expenses'`) |
| AC20 | ✅ | `DashboardView.vue:257` (`v-if="isOwner"`), `:264` (`MetricCard v-else` mantém valor) | `DashboardView.test.ts › the expenses card links to the expenses screen only for the owner` (barbeiro com `see_prices`: 0 links; dona: único `href="/painel/despesas"`) |
| AC21 | ✅ | `SettingsView.vue:46-47` (`isTeamBarber`, `allowedTabs`), `:50-53` (getter cai em Security), `:62` (`tabs` só permitidas) | `SettingsView.test.ts › a team barber sees only the Segurança tab, whatever ?aba= says` (sem `aba`, `link`, `produtos`; 1 tab, selecionada) |
| AC22 | ✅ | `SettingsView.vue:47` (dona = `Object.values(SettingsTab)`) | `SettingsView.test.ts › the owner keeps the seven tabs`; testes existentes intactos (diff só tem `+`) |
| AC23 | ✅ | `DashboardView.vue:225` (`isMissingAddress && isOwner`) | `DashboardView.test.ts › the missing-address notice is for the owner only` |
| AC24 | ✅ | `pt-BR.ts` não tocado; reuso de `dashboard.expenses`/`settings.tabs.*`; sem string nova nos `.vue` | diff sem texto novo |

Contagem: 7 ✅ / 0 ❌.

## G5 (fronteiras/padrão) ✅
- Só arquivos permitidos; `auth.guard.ts`, `components/ui/**`, backend, abas, Expenses não tocados. Código em inglês, testes AAA.
- Padrão do plano da Q2 respeitado (tira só o link, mantém valor; esconde aviso do barbeiro).

## G6 (i18n) ✅
- Nenhuma string de UI nova nos `.vue`; só chaves `t()` existentes. Textos em português nos testes são consultas de UI, aceitável.

## G10 (testes que provam algo) ✅
- Todos os 5 nomes exigidos existem, exatos, e afirmam comportamento observável (rota final, `href`, tabs/aria-selected, ausência do aviso). Não são mock de estado interno.

## Sessão sem usuário em SettingsView.vue
- `SettingsView.vue:46`: `isTeamBarber = user !== null && role !== 'owner'`. Sem usuário, vira todas as abas (tratado como dona); barbeiro/qualquer não-owner logado fica restrito (correto, fail-closed para quem tem papel).
- Aceitável: a rota `settings` exige `requiresAuth` + `requiresOwner` (`router.ts:84`, guarda `auth.guard.ts:47-48`), então sem usuário o componente nem monta em fluxo real; e o backend recusa escritas com 403 (T1/T2). A UI é conveniência, não barreira de segurança.
- Observação (MENOR 1): o padrão é inconsistente com `DashboardView.vue:47`, que é fail-closed (`user?.role === 'owner'`). Não bloqueia.

## Achados

1. MENOR — `SettingsView.vue:46`: sem usuário na sessão, mostra as 7 abas (fail-open), ao contrário de `DashboardView.vue:47` (fail-closed). Preferível `authStore.user?.role !== 'owner'` com fallback Security; hoje o spec (03-tarefas T3 passo 3, "role === 'owner' ⇒ todas; senão [Security]") sugere fail-closed. Efeito prático nulo pelo guarda de rota; mas, se alterar, os testes existentes de `SettingsView.test.ts` precisam de usuário dona na sessão (hoje alguns podem montar sem sessão), o que conflita com "sem edição" — por isso fica como registro, não como correção obrigatória.
2. MENOR — `SettingsView.test.ts` (teste do barbeiro, `signedInSession()` com `as never`): o cast `as never` apaga a checagem de tipo do papel; melhor um helper tipado como `signInAsBarber` em `DashboardView.test.ts`.

Observação sem severidade: o teste do AC20 mede o barbeiro com `queryAllByRole('link')` e `href`; cobre também que o aria-label do link não aparece. Sem N+1, sem migração, sem segredo, sem throttle/cache envolvidos (frontend apenas).
