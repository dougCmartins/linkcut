# Gates — 0011 T16 (integração com a grade) — 24/12, 13:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1, G2 | — | n.a. | tarefa só de front |
| G3 | `npm run typecheck`; `npx vitest run`; `VITE_API_URL=/api npm run build` | ✅ | exit 0; 129 arquivos, 1039/1039 testes; build ok (ciclo 1) |
| G4 | — | n.a. | sem dependência nova |
| G5 | revisão | ✅ | AC88, AC-T16a, AC-T16b (`07-revisao-tarefa-16.md`) |
| G6 | revisão | ✅ | resposta atrasada não volta ao store limpo; textos em `i18n/pt-BR.ts` |
| G7 | — | n.a. | sem rota pública nem consulta nova |
| G8 | navegador | n.a. na rotina | telas conferidas pelo executor no Chromium com API falsa, tema escuro, 375 e 1280 px; roteiro do dono em `07-revisao-tarefa-16.md` |
| G9 | `git status --short` | ✅ | 15 arquivos de código, todos do escopo |
| G10 | `linkcut-revisor` | ✅ | ciclo 0 CORRIGIR (I1, I2), ciclo 1 APROVADA; abertos M3, M5, M6, M8, M9 e N1 (MENOR) para a T17 |
