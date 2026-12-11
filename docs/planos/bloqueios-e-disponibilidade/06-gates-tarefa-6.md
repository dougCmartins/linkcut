# 0005 T6 — gates (rotina 11/12 08:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | n.a. | sem PHP alterado |
| G2 testes backend | n.a. | backend intocado (suíte verde na T5: 556/0) |
| G3 front | ✅ | `npx vitest run` 96 arquivos, 517/517; `npm run typecheck` sem erros; `VITE_API_URL=/api npm run build` ok (linkcut-verificador) |
| G4 dependências | n.a. | `package.json`/lock sem mudança |
| G5 ACs | ✅ | AC34 (`ServiceRow.test.ts`, `settings.api.test.ts`), AC36 (`WeekdayChips.test.ts`), AC37 (`StaffBlocksSection.test.ts`), AC35 (`pt-BR.ts`) — `07-revisao-tarefa-6.md` |
| G6 i18n/segurança | ✅ | sem texto solto nos `.vue` do diff; contrato `available_weekdays` (`number[]|null`, 0 = domingo) confere com `backend/src/Domain/Settings` |
| G7 performance | n.a. | tela da dona, sem rota pública nem lista nova |
| G8 navegador | n.a. | sem navegador na nuvem; roteiro em `00-status.md` |
| G9 escopo | ✅ | 10 arquivos, todos da lista da tarefa; `settings.api.test.ts` criado (não existia) |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet): APROVADA, 5 MENOR sem ação (teste de serviço que já vem com dias; GET só pelo mesmo `toService`; texto auxiliar com dias marcados; foco só por classe; `WEEK_ORDER` exportado sem uso externo) |
