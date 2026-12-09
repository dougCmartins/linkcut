# 0005 T7 — gates (rotina 09/12 18:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | n.a. | sem PHP alterado |
| G2 testes backend | n.a. | backend intocado (suíte completa verde na T1: 497/0) |
| G3 front | ✅ | `npx vitest run` 92 arquivos, 500/500; `npm run typecheck` sem erros; `VITE_API_URL=/api npm run build` ok (linkcut-verificador) |
| G4 dependências | n.a. | sem dependência nova |
| G5 ACs | ✅ | AC33 (`TeamView.test.ts:129-152`, `team.api.test.ts:86-117`), AC35 (`pt-BR.ts:1060`) — `07-revisao-tarefa-7.md` |
| G6 i18n/segurança | ✅ | grep no diff dos `.vue`: nenhum texto solto; toggle dentro de `v-if="isOwner"` (`TeamView.vue:163-188`) |
| G7 performance | n.a. | tela da dona, sem rota pública |
| G8 navegador | n.a. | sem navegador na nuvem; roteiro em `00-status.md` |
| G9 escopo | ✅ | 10 arquivos do front; `DashboardView.test.ts` e `MoveStaff.test.ts` só ganharam a chave na fixture (o campo é obrigatório no tipo), aceito pela revisão |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet): APROVADA, 2 MENOR sem ação |
