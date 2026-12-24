# Menu do painel — tarefas
Spec: [`02-spec.md`](02-spec.md). Uma por vez, em ordem. Comandos a partir de `frontend/`.

## T1 — menu inferior flutuante
Cobre: AC1 a AC6 e AC9. Os links do `/painel` continuam nesta tarefa, para nunca faltar caminho.

- Novo `frontend/src/Dashboard/usePanelAccess.ts`: extrai de `DashboardView.vue` as regras `isOwner`, `canSeePrices`, `canSeeCommission` e `canManageOwnBlocks`. Vira fonte única para a tela e o menu.
- Novos `frontend/src/Dashboard/PanelNav.vue` e `PanelMoreSheet.vue`. Reutilizam `components/ui/BaseSheet.vue` e `useQueryOverlay('menu')`. Os links da folha usam `replace` (AC4).
- `PanelNav` chama `teamStore.ensureLoaded()`, que já é cacheado, e inclui um espaçador no fim da página, para não alterar o padding de cada tela.
- Novo `frontend/src/composables/useBottomBar.ts`: a `SaveBar` avisa que está montada, e o menu se esconde.
- `App.vue`: renderizar `PanelNav` depois do `RouterView`, com `requiresAuth` e fora do onboarding.
- `components/ui/UndoToast.vue`: subir pela variável CSS `--bottom-nav-offset` (padrão `0px`, então nada muda nas páginas públicas).
- `i18n/pt-BR.ts`: chaves `panelNav.*`.

**Pronto quando:** testes novos (AAA) dos ACs passam; `npm run typecheck`, `npx vitest run` e `npm run build` verdes em `frontend/`. Pare ao terminar.

## T2 — página inicial enxuta
Cobre: AC7. Depende da T1.

- `DashboardView.vue`: remover as cinco seções de links e reordenar.
- Novo `frontend/src/Dashboard/MonthSummaryCard.vue`, reutilizando `InfoTooltip` e `MarginExplanation`.
- Ajustar `DashboardView.test.ts` e `DashboardTeam.test.ts`: as asserções dos links migram para os testes do menu, sem perder cobertura de papel.

**Pronto quando:** testes novos (AAA) dos ACs passam; `npm run typecheck`, `npx vitest run` e `npm run build` verdes em `frontend/`. Pare ao terminar.

## T3 — efeitos leves
Cobre: AC8. Depende da T1 e da T2. Sem biblioteca nova.

Novo `composables/useCountUp.ts`, animação de entrada em `styles/core.css` e regra de `prefers-reduced-motion`.

**Pronto quando:** testes novos (AAA) dos ACs passam; `npm run typecheck`, `npx vitest run` e `npm run build` verdes em `frontend/`. Pare ao terminar.

## Fechamento
Revisão independente (`linkcut-revisor`) e smoke no navegador em 320, 375 e 1280 px, claro e escuro.
