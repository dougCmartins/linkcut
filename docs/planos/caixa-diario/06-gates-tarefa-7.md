# Gates da T7 (front: Esc no BaseSheet, folha de movimento e fechamento) — 28/12, rotina 08:45

Commit: `6bd6ff5`. Executor: `linkcut-implementador` (opus), 1 ciclo de correção. Revisão: `07-revisao-tarefa-7.md`.

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `pint --test` | n.a. | sem PHP no diff |
| G2 | `php artisan test` | n.a. | sem PHP no diff |
| G3 | `npm run typecheck`; `npx vitest run`; `VITE_API_URL=/api npm run build` | ✅ | `linkcut-verificador`, depois da correção: typecheck exit 0; 138 arquivos, 1149 testes, 0 falhas, sem "Vue warn"; build exit 0 (1ª rodada: 1142 testes, 0 falhas) |
| G4 | `npm audit --omit=dev --audit-level=high` | ✅ | 0 vulnerabilidades; `package.json` e `package-lock.json` sem diff |
| G5 | ACs com teste | ✅ | revisão, 1ª e 2ª rodadas: AC47, AC29, AC30, AC31 (fechamento) e remoção de movimento ✅; as 6 pendências da revisão da T6 têm teste |
| G6 | isolamento, i18n | ✅ | 2ª rodada. A 1ª deu ❌ pelo I1 (descarte da resposta atrasada do fechamento sem teste); corrigido com 2 casos em `cashier.store.test.ts`. Nenhum texto solto nos `.vue`, sem `window.confirm` |
| G7 | performance | n.a. | sem rota, lista de backend ou página pública |
| G8 | smoke no navegador | n.a. | sem navegador na nuvem; roteiro de 15 passos em `07-revisao-tarefa-7.md` ("Roteiro de smoke") e resumo no `00-status.md` |
| G9 | diff | ✅ | só arquivos da T7, mais `frontend/src/Domain/Cashier/__tests__/cashier.store.test.ts` (2 casos, pedido pela revisão no I1, autorizado pela rotina) |
| G10 | revisão independente | ✅ | `linkcut-revisor` (opus): 1ª rodada CORRIGIR (2 IMPORTANTE, 4 MENOR), 2ª rodada APROVADA (1 MENOR novo, N1) |

## Mutações (pelo executor; a revisão não rodou testes, concluiu por leitura)
- 1ª entrega: 26 mutações em `CashierView`, `CashMovementSheet`, `CashierCloseForm` e `CashMovementRow`, cada uma derrubando ao menos um teste (relato do executor).
- Correção: sem a guarda de `cashier.store.ts:60` falha `drops a closing answered after the unit changes`; sem a limpeza de `:70` falha `forgets the closed session when the unit changes`; sem `!isSending` em `CashMovementSheet.vue` falha `stays open while sending, so a refusal is not lost`; sem o `focus()` falha `moves the focus to the opening form after a closing`.

## Pendências (MENOR), anotadas na T8 e na T9
- T8 (N1): o botão voltar do navegador ainda fecha a folha durante o envio (`frontend/src/Domain/Cashier/CashierView.vue:255`; `frontend/src/composables/useQueryOverlay.ts:20-26,35`); a recusa se perde e dá para lançar duas vezes nessa janela. Correção esperada: enviar pela tela.
- T9 (M4): registrar na spec os textos `cashier.validation.movementAmountRange` e `cashier.validation.countedRange`, e `cashier.store.test.ts` na lista de arquivos da T7.

## Não verificado
- Navegador (375 px, desktop, leitor de tela, voltar em aparelho real); lista com 6 ou mais profissionais dentro da folha (passo 4 do smoke: pode ficar cortada pela borda da folha).
- Rede travada sem erro: o cliente HTTP não define tempo limite (`frontend/src/http/client.ts:90`); a folha espera o navegador desistir.
- Os testes do front usam a API falsa espelhada no backend (a revisão conferiu rotas, campos, limites e códigos por leitura).
