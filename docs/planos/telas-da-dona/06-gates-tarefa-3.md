# 0008 T3 — gates (08/12, rotina 13:45)

| Gate | Resultado | Fonte |
|---|---|---|
| G1 pint | n.a. (backend intocado) | — |
| G2 phpunit | n.a. (backend intocado) | — |
| G3 typecheck | ✅ sem erros | linkcut-verificador, `npm run typecheck` |
| G3 vitest | ✅ 92 arquivos, 496 testes | linkcut-verificador, `npx vitest run` |
| G3 build | ✅ | linkcut-verificador, `VITE_API_URL=/api npm run build` |
| G3 lint | n.a. (sem script no `package.json`) | linkcut-verificador |
| G4 audit | n.a. | — |
| G5 ACs AC18-AC24 | ✅ 7/7 | linkcut-revisor (sonnet), `07-revisao-tarefa-3.md` |
| G6 i18n / padrão | ✅ nenhuma string solta | linkcut-verificador (grep) + revisor |
| G7 performance | n.a. (sem lista/rota pública) | — |
| G8 smoke | n.a. na rotina; roteiro no `00-status.md` (dono) | — |
| G9 escopo | ✅ só os 6 arquivos da lista | `git diff --stat` |
| G10 revisão independente | ✅ aprovado com ressalvas (2 MENOR) | `07-revisao-tarefa-3.md` |

Desvio registrado: `SettingsView.vue:46` restringe só quando há usuário logado e ele não é a dona (sem sessão, 7 abas),
para manter os testes antigos sem edição; a rota exige login de dona antes (`auth.guard.ts:47-48`). Revisor: MENOR, aceitável.
