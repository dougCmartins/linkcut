# 0012 T9 — Tela da comanda · gates

Execução da rotina de 2026-12-30, disparo das 13:45 (Brasília). Branch `claude/rotina-linkcut-ydv8oz`.
Ambiente: só frontend (sem `vendor/` e sem extensão `gmp` nesta máquina); `npm ci` rodado no início.

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 estilo PHP | `vendor/bin/pint --test` | n.a. | nenhum `.php` no diff (`git status --short`: só `frontend/` e `docs/`) |
| G2 testes backend | `php artisan test` | n.a. | nada de `backend/` no diff; sem `vendor/` nem extensão `gmp` nesta máquina |
| G3 frontend (typecheck) | `npm run typecheck` | ✅ | `> vue-tsc --noEmit`, exit 0, sem erros |
| G3 frontend (testes) | `npx vitest run` | ✅ | `Test Files 144 passed (144)` / `Tests 1203 passed (1203)`, 0 falhas |
| G3 frontend (build) | `VITE_API_URL=/api npm run build` | ✅ | `✓ built in 1.45s`, exit 0; gera `dist/assets/TabView-*.js` |
| G4 dependências | `npm audit --omit=dev --audit-level=high` | ✅ | `found 0 vulnerabilities`; a tarefa não adicionou dependência |
| G5 ACs cobertos | `linkcut-revisor` (opus), contexto novo | ✅ | 17 ACs com teste nomeado em `07-revisao-tarefa-9.md`; só os 375 px do AC34 dependem do G8 |
| G6 isolamento, segurança e i18n | `linkcut-revisor` | ✅ | limpeza da store na troca de unidade e no logout com teste; papel só por `usePanelAccess`; grep sem texto solto em português nos quatro `.vue` novos |
| G7 performance | `linkcut-performance` | n.a. | tarefa só de frontend: sem rota pública, sem página pública e sem endpoint de lista novo |
| G8 smoke no navegador | navegador embutido | n.a. | não há navegador nesta execução (nuvem); roteiro para o dono em `00-status.md` |
| G9 diff e docs | `git status --short`, `git diff --stat` | ✅ | só os arquivos da T9 e o parecer; `6 files changed, 191 insertions(+), 23 deletions(-)` mais os 5 não rastreados |
| G10 revisão independente | `linkcut-revisor` (opus) | ✅ | **APROVADA**; ciclo 0: 0 CRITICAL, 0 IMPORTANTE, 4 MENOR; ciclo 1: os 4 fechados, 1 MENOR novo (N1), também fechado |

## Ciclos de correção
- **Ciclo 1 (4 MENOR do ciclo 0, todos fechados):** M1 preço nulo do produto mostrava "R$ 0,00" para quem não pode ver
  valores, passou a mostrar o valor oculto (`ProductPicker.vue:20-22,27`); M2 troca de unidade mandava o barbeiro para a
  lista, que é só da dona (`TabView.vue:107`); M3 `discard` não zerava `current` na store (`tab.store.ts:34-37`);
  M4 seletor de produtos sem estado de carregando (`ProductPicker.vue:65-68`). Quatro testes novos.
- **Ciclo 2 (N1, fechado):** o teste do M2 passava mesmo com a correção desfeita, porque a guarda devolve
  `HOME_AFTER_LOGIN = '/painel'` também para a rota da dona (`frontend/src/Domain/Identity/auth.guard.ts:14,48`).
  O teste passou a espiar `router.replace` e exigir o argumento. Prova: sem a correção, `AssertionError: expected
  "replace" to be called with arguments: [ '/painel' ]`; com a correção, passa.

## Ressalvas
- **G8 pendente:** os 375 px do AC34 e o fluxo completo não foram vistos em navegador. Roteiro em `00-status.md`.
- **Fora do recorte (não corrigido):** `frontend/src/Domain/Catalog/catalog.model.ts:7` tipa o preço do produto como
  `number`, mas a API devolve nulo para quem não pode ver valores (`backend/app/Http/Middleware/RedactMoneyForStaff.php:118-127`).
  A T9 não podia tocar `Domain/Catalog`. Fica como pendência do módulo.
- **Remover pagamento:** a rota existe (`DELETE sales/tabs/{id}/payments/{paymentId}`, T7b), mas o AC32 só pede registrar,
  então a tela não oferece. Pagamento digitado errado em comanda aberta só se desfaz descartando a comanda.
