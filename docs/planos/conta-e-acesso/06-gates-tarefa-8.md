# Gates da tarefa 0010 T8 — Ficha: tela (commit f46a22a)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | n.a. | backend não tocado |
| G2 testes backend | n.a. | backend não tocado |
| G3 frontend | ✅ | `npm run typecheck` sem erros; `npx vitest run` 99 arquivos, 562 testes, 0 falhas (Team: 8 arquivos, 59 testes); `VITE_API_URL=/api npm run build` ok (`linkcut-verificador`, 2 rodadas). Lint n.a. (sem script `lint`) |
| G4 dependências | ✅ | `package.json`/`package-lock.json` sem diff; `npm audit --omit=dev` 5 advisories pré-existentes (vue-i18n/@intlify) |
| G5 ACs | ✅ | AC46: dona salva, 422 em cada campo, barbeiro sem botão, provados em `TeamView.test.ts` (`07-revisao-tarefa-8.md`) |
| G6 contrato/fronteiras/isolamento | ✅ | `PATCH /team/staff/{id}` com `{phone, birthday}`, vazio vira `null`; barbeiro não abre `?ficha=` (`TeamView.vue:38`); a tela só mostra o que o backend devolve |
| G7 performance | n.a. | só tela autenticada, sem lista nova nem rota pública |
| G8 smoke | n.a. | sem navegador na nuvem; roteiro em `00-status.md` (Notas da T8) |
| G9 escopo | ✅ | 6 arquivos de `frontend/src/Domain/Team/` + `i18n/pt-BR.ts`; DS e backend intocados |
| G10 revisão | ✅ | ciclo 0 APROVADA: 0 IMPORTANTE, 4 MENOR; 1, 2 e 4 corrigidos (testes de `?ficha=` do barbeiro e de limpar com `null`, +2 testes) |

## MENOR aberto (da revisão)
3. `TeamView.vue:264`: o aniversário usa `formatLongDate`, que inclui o dia da semana ("quinta-feira, 17 de maio de 1990"). Trocar por dia e mês (ou dia, mês e ano) é escolha do dono (pergunta no painel).
