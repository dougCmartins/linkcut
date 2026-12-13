# Gates da tarefa 0010 T6 — Trocar a própria senha: tela (commits 038b8ef, c5ae21d)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | n.a. | sem arquivo de backend |
| G2 testes backend | n.a. | sem mudança de backend |
| G3 frontend | ✅ | ciclo 2: `npm run typecheck` limpo; `npx vitest run` 99 arquivos, 557 testes, 0 falhas; `VITE_API_URL=/api npm run build` ok (`linkcut-verificador`) |
| G4 dependências | ✅ | `package.json`/`package-lock.json` sem diff contra `origin/main`; `npm audit --omit=dev` 5 pré-existentes (cadeia `vue-i18n`/`@intlify`, já anotadas na T3) |
| G5 ACs | ✅ | AC45 em `SecuritySettingsTab.test.ts` (dona e barbeiro, botão desabilitado por caso, 422 `current_password`, sucesso limpa e guarda par novo) — `07-revisao-tarefa-6.md` |
| G6 contrato/fronteiras/i18n | ✅ | `07-revisao-tarefa-6.md`, ciclo 2 |
| G7 performance | n.a. | rota autenticada, sem lista nem página pública |
| G8 smoke | n.a. | sem navegador na nuvem; roteiro em `00-status.md` (Notas da T6) |
| G9 escopo | ✅ | 7 arquivos de frontend da tarefa + docs; nada de DS, backend, cartões 2FA/push |
| G10 revisão | ✅ | ciclo 0 REPROVADA (1 IMPORTANTE: outra aba apagava a sessão nova); ciclo 1 REPROVADA (1 IMPORTANTE: adotava par de outro usuário); ciclo 2 APROVADA (0 IMPORTANTE, 0 MENOR) |
