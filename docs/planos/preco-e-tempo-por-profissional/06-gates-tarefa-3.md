# Gates da tarefa 0006 T3 — Tela do serviço (commits 996c5a2 wip; b8ef1f5)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | n.a. | sem PHP no diff |
| G2 testes backend | n.a. | `git diff --stat origin/main -- backend` vazio |
| G3 frontend | ✅ | `npm run typecheck` 0 erros; `npx vitest run` 101 arquivos, 591 testes, 0 falhas; `VITE_API_URL=/api npm run build` ok (depois do ciclo de correção) |
| G4 dependências | ✅ | `package.json`/lock intocados; `npm audit` 3 high/2 moderate pré-existentes (vue-i18n/@intlify, já nas perguntas ao dono) |
| G5 ACs | ✅ | AC19-AC25 em `frontend/src/Domain/Settings/__tests__/ServiceStaffPicker.test.ts` (nomes exigidos no plano + `keeps the choices when the network fails` e `shows the generic error for another 422 on the barbers`); AC26 typecheck + grep; revisão 8/8 |
| G6 isolamento e i18n | ✅ | sem rota nova (isolamento da API provado na T2, AC16); textos novos em `settings.schedule.serviceStaff.*` (`frontend/src/i18n/pt-BR.ts`); grep sem texto solto nem comentário em português no `.vue` |
| G7 performance | n.a. | sem endpoint novo (a lista já está no `QueryBudgetTest` da T2); sem página pública; a aba faz um único `GET team/service-staff` para todos os serviços |
| G8 smoke | n.a. | sem navegador na nuvem; roteiro para o dono em `07-revisao-tarefa-3.md` e `00-status.md` |
| G9 escopo | ✅ | 7 arquivos de frontend da lista da tarefa e docs desta pasta; nenhum "Não tocar" alterado |
| G10 revisão | ✅ | sonnet, ciclo 0 APROVADA, 0 IMPORTANTE, 3 MENOR (`07-revisao-tarefa-3.md`); MENOR 1 (locale fixo) e 2 (qualquer 422 virava `lastService`) corrigidos, mais os comentários em inglês |

## MENOR aberto
3. Sem teste de integração da aba (`ScheduleSettingsTab.vue`): o AC21 no onboarding vale por construção (`ServiceRow` com slot vazio) e o carregamento na aba é coberto pelo smoke G8.
