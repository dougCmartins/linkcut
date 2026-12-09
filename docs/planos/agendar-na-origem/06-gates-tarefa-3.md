# 0009 T3 — gates (rotina 09/12 08:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | n.a. | backend intocado (`git diff --stat backend/` vazio) |
| G2 testes backend | n.a. | backend intocado |
| G3 front | ✅ | `npm run typecheck` 0 erros; `MoveStaff.test.ts` 8/8; `npx vitest run` 92 arquivos, 498/498; `VITE_API_URL=/api npm run build` ok (linkcut-verificador). Sem script de lint no `package.json` |
| G4 dependências | n.a. | sem dependência nova |
| G5 ACs | ✅ | 6/6 (`07-revisao-tarefa-3.md`) |
| G6 i18n/segurança | ✅ | texto só em `pt-BR.ts:1019-1020`; nenhum `.vue` alterado (a chave `staffMove.autoReturn` foi mantida nos 3 usos) |
| G7 performance | n.a. | sem rota nova nem página pública |
| G8 navegador | n.a. | nuvem; roteiro na T4 / `00-status.md` |
| G9 escopo | ✅ | `git diff --stat` só `pt-BR.ts` e `MoveStaff.test.ts` |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet): APROVADA, 3 MENOR (sem ação) |

Texto novo do aviso: "No dia seguinte ao último dia, ele volta sozinho para {unit} e a agenda dele lá já fica aberta para clientes a partir dessa data. Deixe uma folga na data de fim." (a menção ao e-mail de aviso saiu do texto; o plano permitia reduzir.)
Ciclos de correção: 0.
