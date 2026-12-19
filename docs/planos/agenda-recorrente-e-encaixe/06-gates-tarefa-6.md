# 0011 T6 — gates (18/12)

Commit: `27dc893` (na branch `claude/rotina-linkcut-icones`, antes do merge na `main`).

| Gate | Resultado | Evidência |
|---|---|---|
| G1 | n.a. | sem backend na tarefa |
| G2 | n.a. | sem backend na tarefa |
| G3 | ✅ | `linkcut-verificador`: `npm run typecheck` verde; `npx vitest run` 105 arquivos, 626 testes passando; `VITE_API_URL=/api npm run build` verde; sem script de lint no `package.json` |
| G4 | n.a. | sem dependência nova |
| G5 | ✅ | `linkcut-revisor` (opus), `07-revisao-tarefa-6.md`: AC78 (corpo, free-times, clients), AC86, AC-T6a, AC-T6b provados com `arquivo:linha` |
| G6 | ✅ | texto só em `pt-BR.ts`; busca de string solta nos arquivos da tarefa sem achado |
| G7 | n.a. | não toca lista, rota ou página pública |
| G8 | n.a. | stub sem tela (smoke na T7/T8) |
| G9 | ✅ | `git status`: só arquivos da tarefa (`booking.api.ts` com o export pedido); docs à parte |
| G10 | ✅ | APROVADA, 0 IMPORTANTE, 2 MENOR (na T7) |

MENOR para a T7: (1) `errors.api.bookingForbidden` diz "agendar", mas o código também volta ao aceitar, recusar e concluir do colega; (2) o store não lê `useTeamStore`/`useSettingsStore`, como a tarefa pedia.
