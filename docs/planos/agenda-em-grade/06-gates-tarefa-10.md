# Gates — T10 (folha do atendimento: cancelar e "Avisar no WhatsApp") — 24/12, 08:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1, G2 | — | n.a. | tarefa só de front |
| G3 | `npm run typecheck`; `npx vitest run`; `VITE_API_URL=/api npm run build` | ✅ | exit 0; 123 arquivos, 873/873 testes; build ok (depois da correção do ciclo 1) |
| G4 | `npm audit --omit=dev --audit-level=high` | ✅ | 0 vulnerabilidades; a tarefa não mexe em dependência |
| G5 | revisão | ✅ | AC23, AC23b, AC24, AC-T10a, AC-T10b, AC-T10c e confirmação em 2 toques (`07-revisao-tarefa-10.md`) |
| G6 | revisão | ✅ | sem rota nova; recusa atrasada não volta ao store limpo (I1 corrigido); textos em `i18n/pt-BR.ts` |
| G7 | — | n.a. | sem rota pública nem consulta nova |
| G8 | navegador | n.a. | rotina sem navegador; roteiro em `07-revisao-tarefa-10.md` |
| G9 | `git status --short` | ✅ | 11 arquivos, todos do escopo |
| G10 | `linkcut-revisor` | ✅ | ciclo 0 CORRIGIR (I1), ciclo 1 APROVADA; aberto M1 (MENOR) para a T11 |
