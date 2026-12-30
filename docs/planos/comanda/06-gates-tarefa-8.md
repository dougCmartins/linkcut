# Gates — 0012 T8 (Front base e lista de comandas) — 30/12, 08:45

Commit `6c4b671`. Executor: `linkcut-implementador` (sonnet). Um ciclo de correção: G5 e G6 (revisão).

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | — | n.a. | nenhum arquivo em `backend/` (`git status --short -- backend` sem linhas) |
| G2 | — | n.a. | idem; nenhum PHP alterado |
| G3 | `npm run typecheck`, `npx vitest run`, `VITE_API_URL=/api npm run build` | ✅ | `vue-tsc --noEmit` exit 0; `Test Files 143 passed (143)`, `Tests 1184 passed (1184)` (1ª entrega: 1176); `✓ built in 1.31s` |
| G4 | `npm audit --omit=dev --audit-level=high` | ✅ | `found 0 vulnerabilities`; `package.json` e `package-lock.json` sem diff |
| G5 | revisão | ✅ | ciclo 0 ❌ (AC34: lista passava de 375 px com nome longo); ciclo 1 ✅, 4 de 4: AC31, AC34 (parte), ACN12, M4 da T6 (`07-revisao-tarefa-8.md`) |
| G6 | revisão | ✅ | ciclo 0 ❌ (resposta atrasada de "Nova venda" na troca de unidade, sem teste de troca de unidade); ciclo 1 ✅. Lista só da dona (`requiresOwner`), store limpa na troca de unidade e no logout, nenhum texto solto nos `.vue` do diff (só os símbolos `—`, `·` e `→`) |
| G7 | — | n.a. | sem rota pública nem endpoint novo (só front sobre rotas da T7 e T7b, já medidas) |
| G8 | — | n.a. | nuvem sem navegador. Roteiro de smoke para o dono em `07-revisao-tarefa-8.md` e em `00-status.md` |
| G9 | `git status --short`, `git log -1 --stat` | ✅ | 26 arquivos, todos da tarefa; a mais, autorizados pelo orquestrador: `Dashboard/PanelNav.vue` (marcar "Mais" nas rotas de comanda), `App.vue` e `Tenant/organization.store.ts` (limpar a store, padrão do Caixa), `Finance/Commission/commission.model.ts` (tipo do M4) |
| G10 | `linkcut-revisor` (opus) | ✅ | ciclo 0 CORRIGIR (0 crítico, 3 importantes, 4 menores); ciclo 1 APROVADA (0 crítico, 0 importante, 2 menores abertos) |

## Menores em aberto (vão para a T9)
- M4: "Nova venda" já grava uma comanda real e abre uma tela provisória (`frontend/src/router.ts:104`); não publicar a T8 sem a T9.
- M5: sem teste da limpeza da store de comandas ao sair da conta (`frontend/src/App.vue:95`; modelo em `frontend/src/Domain/Cashier/__tests__/cashier.store.test.ts:56`).

## Não verificado
- Largura em 375 px (I1): corrigido por CSS (`grid-cols-1`, `TabListView.vue:130`), sem medição em navegador. É o passo 2 do smoke.
