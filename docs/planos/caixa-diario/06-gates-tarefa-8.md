# Gates da T8 (front: histórico, detalhe, reabrir e texto de Despesas) — 28/12, rotina 13:45

Commit: `9ec1747`. Executor: `linkcut-implementador` (sonnet), 1 ciclo de correção. Revisão: `07-revisao-tarefa-8.md`.

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `pint --test` | n.a. | sem PHP no diff |
| G2 | `php artisan test` | n.a. | sem PHP no diff |
| G3 | `npm run typecheck`; `npx vitest run`; `VITE_API_URL=/api npm run build` | ✅ | `linkcut-verificador` (1ª entrega): 140 arquivos, 1160 testes, 0 falhas, build exit 0. Depois da correção, pelo implementador: 1164 testes, 0 falhas, typecheck e build verdes; a revisão repetiu `src/Domain/Cashier` (70/70) |
| G4 | `npm audit --omit=dev` | ✅ | 0 vulnerabilidades |
| G5 | ACs com teste | ✅ | 2ª rodada: AC32, AC34, AC48 e AC49 |
| G6 | isolamento, i18n | ✅ | 1ª rodada, sem texto solto; rotas novas com `requiresOwner` |
| G7 | performance | n.a. | sem rota de backend nem página pública |
| G8 | smoke no navegador | n.a. | sem navegador na rotina; roteiro de 13 passos em `07-revisao-tarefa-8.md` |
| G9 | diff | ✅ | arquivos da T8 mais `CashMovementSheet.vue` e testes (exigido pela N1; a revisão julgou escopo legítimo) |
| G10 | revisão independente | ✅ | `linkcut-revisor` (opus): 1ª rodada CORRIGIR (1 IMPORTANTE, 5 MENOR), 2ª rodada APROVADA |

## Pendências (MENOR), para a T9
- M2: quando a API recusa a unidade, o detalhe já carregado continua na tela (`frontend/src/Domain/Cashier/CashSessionView.vue`).
- M4: registrar na spec os textos `cashier.history.loadingMore`, `loadFailed` e `loadMoreFailed`; e `CashMovementSheet.vue` na lista de arquivos da T8.
- M5: `differenceText` repetida em três arquivos.
