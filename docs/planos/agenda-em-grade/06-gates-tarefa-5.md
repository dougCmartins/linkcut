# Gates — 0007 T5 (front base da agenda em grade)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `cd backend && vendor/bin/pint --test` | n.a. | Só frontend (`03-tarefas.md:250`). |
| G2 | `cd backend && php artisan test` | n.a. | Só frontend (`03-tarefas.md:250`). |
| G3 | `npm run typecheck && npx vitest run && npm run build` | ✅ | Ciclo 1 (verificador): typecheck EXIT=0; Vitest 117 arquivos, 741 testes, EXIT=0; build EXIT=0. Ciclo 0: typecheck, Vitest (116 arquivos, 731 testes) e build com EXIT=0. O revisor não executou os comandos. |
| G4 | auditoria de dependência | n.a. | Nenhuma dependência nova: o diff não toca `package*.json`. |
| G5 | ACs cobertos e revisão de código | ✅ | Ciclo 1: 10/10 ACs provados (AC29 fechado com o G3 verde). 0 CRITICAL, 0 IMPORTANTE, 1 MENOR novo (M5, para a T8); I1, M1, M3 e M4 resolvidos, M2 passado para a T8 (`07-revisao-tarefa-5.md`, Ciclo 1). |
| G6 | isolamento, privacidade, i18n | ✅ | Ciclo 1: grade limpa na saída (`App.vue:67`) e na troca de unidade (`organization.store.ts:98`), com a resposta em voo descartada (`agendaGrid.store.ts:43`); testes em `agendaGrid.session.test.ts` e `agendaGrid.store.test.ts:186,207`. i18n e `requiresAuth` certos. Ciclo 0: ❌ (I1). |
| G7 | k6 / `QueryBudgetTest` | n.a. | Sem backend e sem rota pública (`03-tarefas.md:250`). |
| G8 | smoke de tela | n.a. | Stub sem tela (`AgendaGridView.vue:1-3`); o primeiro smoke é da T8. |
| G9 | `git status --short` + `git diff --stat` | ✅ | Ciclo 1: 6 arquivos editados (+47/-1) e 12 novos em `F/Domain/Schedule/`, na lista da tarefa ou na ampliação de escopo do orquestrador (`App.vue`, `organization.store.ts`, `agendaGrid.session.test.ts`). |
| G10 | revisão da tarefa contra os ACs | ✅ APROVADA | Ciclo 0: CORRIGIR (I1). Ciclo 1: APROVADA (`07-revisao-tarefa-5.md`, Ciclo 1). |
