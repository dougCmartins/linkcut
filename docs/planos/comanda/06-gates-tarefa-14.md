# Gates — Comanda T14 (front: controles da conta completa)

Disparo de 2027-01-01, 18:46 (Brasília) / 21:46 UTC. Branch `claude/rotina-linkcut-2ts66j`.
Implementação pelo `linkcut-implementador` (sonnet, tarefa de tela sem dinheiro novo no servidor).
G1-G4 pelo `linkcut-verificador` (haiku), em contexto próprio. G5, G6 e G10 pelo `linkcut-revisor`
(opus), em contexto novo e **sem** o relatório do executor.

## Escopo do diff (G9, conferido pelo orquestrador)

`git status --short` e `git diff --stat` antes dos gates: **9 modificados e 2 novos, todos em
`frontend/src/`**, 344 inserções e 22 deleções.

| Arquivo | Estado |
|---|---|
| `frontend/src/Domain/Sales/TabItemEditor.vue` | novo |
| `frontend/src/Domain/Sales/TabDiscountForm.vue` | novo |
| `frontend/src/Domain/Sales/TabItemRow.vue` | modificado |
| `frontend/src/Domain/Sales/TabView.vue` | modificado |
| `frontend/src/Domain/Sales/tab.api.ts` | modificado |
| `frontend/src/Domain/Sales/tab.store.ts` | modificado |
| `frontend/src/Domain/Sales/__tests__/TabView.test.ts` | modificado |
| `frontend/src/Domain/Sales/__tests__/fakeSalesApi.ts` | modificado |
| `frontend/src/composables/useApiErrors.ts` | modificado |
| `frontend/src/i18n/pt-BR.ts` | modificado |
| `frontend/src/types/apiErrorCode.ts` | modificado |

Nada fora da lista do plano. As três pastas proibidas ficaram intocadas, provado por diff vazio:
`backend/`, `frontend/src/components/ui/`, `frontend/src/Dashboard/`.

## Quadro dos gates

| Gate | Comando | Resultado | Evidência (saída real) |
|---|---|---|---|
| G1 | `cd backend && vendor/bin/pint --test` | ✅ | `{"tool":"pint","result":"passed"}`, exit 0 |
| G2 | `cd backend && php artisan test` | ✅ | `Tests: 1279 passed (7005 assertions)` — **idêntico à base antes da tarefa**, porque o backend não foi tocado (`git diff --stat -- backend/` vazio) |
| G3 | `cd frontend && npm run typecheck` | ✅ | `vue-tsc --noEmit`, exit 0 |
| G3 | `cd frontend && npx vitest run` | ✅ | `Test Files 145 passed (145)`, `Tests 1229 passed (1229)` |
| G3 | `cd frontend && npx vitest run src/Domain/Sales` | ✅ | `Test Files 5 passed (5)`, `Tests 48 passed (48)` |
| G3 | `cd frontend && VITE_API_URL=/api npm run build` | ✅ | `built in 1.42s`, exit 0 |
| G4 | `npm audit --omit=dev --audit-level=high` | ✅ | `found 0 vulnerabilities` |
| G4 | `composer audit --no-dev` | ✅ | "No security vulnerability advisories found" |
| G4 | dependência nova? | ✅ | **nenhuma**: `git diff --stat -- frontend/package.json frontend/package-lock.json` vazio |
| G5 | ACs provados | ver `07-revisao-tarefa-14.md` | AC42, AC34, AC39 |
| G6 | Isolamento, segurança, i18n | ver `07-revisao-tarefa-14.md` | papel por `usePanelAccess().isOwner`; autorização de verdade no backend |
| G7 | performance | **n.a.** | a tarefa não tem rota nem endpoint de lista novo: é só tela, consumindo as rotas que a T12 criou |
| G8 | smoke no navegador | **n.a.** | **não há navegador nesta máquina (nuvem)**. Por isso a parte "375 px sem rolagem horizontal" do AC34 **não foi vista por ninguém**; o jsdom não mede layout. Roteiro para o dono no `00-status.md` |
| G9 | diff e docs | ✅ | ver "Escopo do diff" acima |
| G10 | revisão independente | ver `07-revisao-tarefa-14.md` | `linkcut-revisor` em opus, contexto novo |

## Limites desta medição

- **Nada foi visto em navegador.** O G8 é `n.a.` por ambiente, não por escolha: a tarefa **tem** tela,
  e é a primeira da F3 que tem. Os 375 px continuam por conferir com o dono.
- O locale foi forçado no shell (`APP_LOCALE=pt_BR`, `APP_FALLBACK_LOCALE=pt_BR`). Sem isso 29 testes de
  backend falham por locale — limitação conhecida do ambiente de nuvem, não da tarefa.
- O grep por texto solto em português nos `.vue` foi por **regex de linha única**: texto que ocupe várias
  linhas no template não entrou nessa conferência (coube ao revisor, no G6).
