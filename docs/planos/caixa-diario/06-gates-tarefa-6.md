# Gates da T6 (front: base do caixa, menu, caixa atual e abertura) — 27/12, rotina 18:45

Commit: `2a5045a`. Executor: `linkcut-implementador` (sonnet), 1 ciclo de correção. Revisão: `07-revisao-tarefa-6.md`.

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `pint --test` | n.a. | sem PHP no diff |
| G2 | `php artisan test` | n.a. | sem PHP no diff |
| G3 | `npm run typecheck`; `npx vitest run`; `VITE_API_URL=/api npm run build` | ✅ | `linkcut-verificador`, depois da correção: typecheck exit 0; 136 arquivos, 1112 testes, 0 falhas, sem "Vue warn"; build exit 0 (1ª rodada: 1107 testes, 0 falhas) |
| G4 | `npm audit` | n.a. | `package.json` e `package-lock.json` sem diff |
| G5 | ACs com teste | ✅ | rodada 2 da revisão: AC27, AC28, AC31 (resumo), AC33, AC34 e AC49 (parte) ✅. Rodada 1: AC28 e AC34 ❌ por prova fraca (I1, I2), corrigidos |
| G6 | isolamento, i18n | ✅ | rota e menu só da dona (guarda da rota barra o barbeiro); o caixa é limpo na troca de unidade e na saída da conta (I3, `frontend/src/App.vue:92`); grep de texto solto nos `.vue` do `Cashier`: nada fora de `t(...)` |
| G7 | performance | n.a. | sem rota pública nem endpoint novo |
| G8 | smoke no navegador | n.a. | sem navegador na nuvem; roteiro em `07-revisao-tarefa-6.md` ("Roteiro de smoke") e no `00-status.md` |
| G9 | diff | ✅ | só arquivos da T6, mais `frontend/src/App.vue` (3 linhas, autorizado pela rotina para o I3) |
| G10 | revisão independente | ✅ | `linkcut-revisor` (opus): rodada 1 CORRIGIR (3 IMPORTANTE, 3 MENOR), rodada 2 APROVADA (3 MENOR novos, só lacunas de teste) |

## Mutações (pelo executor, no ciclo de correção)
- Sem `useCashierStore().clear()` em `organization.store.ts`: falham `is cleared when the unit changes` e `drops an opening answered after the unit changes`.
- Sem o descarte da abertura atrasada em `cashier.store.ts`: falha `drops an opening answered after the unit changes`.
- Sem `cashierStore.clear()` em `App.vue`: falha `is cleared when the user leaves`.
- Sem zerar `isSending` na troca de unidade: falha `does not keep the button disabled by an opening of the previous unit`.

## Pendências (MENOR), anotadas na T7 e na T9
- T7: M3 (frase com `{date}` formatada sem teste), N1 (resposta atrasada liberada sem conferência no teste do botão), N2 (409 seguido de falha na recarga sem teste), N3 (`localStorage.clear()` no `beforeEach`), preencher de novo os campos da abertura depois do fechamento, apagar `actionError` no início de cada ação.
- T9: registrar na spec o texto `cashier.validation.amountRange` e `App.vue` na lista de arquivos.

## Não verificado
- Navegador (375 px, desktop, leitor de tela, contraste); o 409 contra a API real (os testes usam API falsa espelhada no backend).
