# 0005 T8 — gates (rotina 11/12 13:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | n.a. | sem PHP alterado |
| G2 testes backend | n.a. | backend intocado |
| G3 front | ✅ | `npx vitest run` 98 arquivos, 534/534; `npm run typecheck` sem erros; `VITE_API_URL=/api npm run build` ok; sem script `lint` no `package.json` (linkcut-verificador) |
| G4 dependências | n.a. | `package.json`/lock sem mudança |
| G5 ACs | ✅ | AC38 (`MyAgendaView.test.ts`, `staffSchedule.store.test.ts`), AC39 (`MyAgendaView.test.ts`, `DashboardTeam.test.ts`), AC40 (`StaffBlocksSection.test.ts`, `staffSchedule.store.test.ts`, `staffSchedule.api.test.ts`), AC35 parte (`pt-BR.ts`: `team.myAgenda.*`, `team.agenda.blocks.conflict`) — `07-revisao-tarefa-8.md` |
| G6 i18n/segurança | ✅ | redirecionamento decide antes de qualquer `GET /blocks`; nada da lista "Não tocar" mudou (`StaffAgendaView.vue`, `requiresOwner` de `staff-agenda`, guard global) |
| G7 performance | n.a. | rota autenticada, sem página pública nem lista nova |
| G8 navegador | n.a. | sem navegador na nuvem; roteiro em `00-status.md` |
| G9 escopo | ✅ | 13 arquivos (10 alterados, 3 novos), todos da lista da tarefa ou seus testes; `clearStaffBlocks` na API sem tela, como pede a tarefa |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet): APROVADA COM MENORes — (1) se `GET /team/staff` falhar, `ensureLoaded` engole o erro e a tela fica no spinner (`MyAgendaView.vue:55-60`, `team.store.ts:19-21`); (2) redirecionamento duplicado em `onMounted` e `watch immediate` (`MyAgendaView.vue:43-48`, `:52-63`) |
