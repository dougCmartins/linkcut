# Gates de fechamento de tarefa

Rode sobre o conjunto da tarefa, depois da execução. Cada gate vira uma linha em
`docs/planos/<modulo>/06-gates-tarefa-<n>.md`: `Gate | Comando | Resultado | Evidência`.
Resultado: `✅`, `❌` ou `n.a.` (com o motivo verificável). "Ok" sem saída do comando não vale.

**Quem roda:** G1-G4 `linkcut-verificador` · G5, G6 e G10 `linkcut-revisor` · G7 `linkcut-performance` ·
G8 e G9 o orquestrador (navegador embutido e `git`). Correção: sempre o executor da tarefa.

Ambiente: com a stack no Docker (`make up`) use os alvos do `Makefile`; sem Docker, os comandos do CI
(`.github/workflows/ci.yml`) dentro de `backend/` e `frontend/`.

| # | Gate | Como | Falhou |
|---|---|---|---|
| G1 | Estilo PHP | `cd backend && vendor/bin/pint --test` (Docker: `docker compose exec backend vendor/bin/pint --test`) | Corrija só os arquivos da tarefa |
| G2 | Testes backend | `make test` ou `php artisan test`. Inclui `ArchitectureTest` (fronteiras) e `QueryBudgetTest` (N+1) | Falha fora da tarefa: prove que já falhava na `main` (`git stash` não: rode na `main` num worktree) e registre |
| G3 | Frontend | `make typecheck`, `make test-web` (`npx vitest run`), `make build` (`VITE_API_URL=/api npm run build`) | Idem G2 |
| G4 | Dependências | `composer audit --no-dev` e `npm audit --omit=dev --audit-level=high` | Só bloqueia se a tarefa adicionou dependência |
| G5 | **ACs cobertos** | Para cada AC da tarefa: o teste que prova o comportamento observável (`arquivo › método`), em AAA. AC de tela sem teste de componente: passo do G8 com o resultado | AC sem prova = `❌`; o executor da tarefa cria o teste |
| G6 | **Isolamento e segurança** | Toda leitura ou escrita por tenant/unidade nova tem teste que tenta ler o dado de outro tenant/unidade e falha. Rota pública nova com `throttle`. Cache da página pública invalidado quando o dado muda. Textos novos da tela em `i18n/pt-BR.ts` (grep por string solta nos `.vue` do diff) | `❌` até ter o teste |
| G7 | **Performance** | `linkcut-performance`. Sempre: endpoint novo de lista entra no `QueryBudgetTest` (ou justificativa). Rota pública tocada: k6 `loadtest/public.js` contra a base de `docs/performance.md` (p95 21 ms página, 15 ms horários). Página pública tocada: Lighthouse celular ≥ 90 e CLS ≤ 0,1 | Piora > 50% no p95 ou budget estourado = `❌`. Stack fora = `n.a.` só se a tarefa não tocou rota pública; senão a tarefa fecha "com ressalva" |
| G8 | Smoke no navegador | Orquestrador, no navegador embutido: `make up`, SPA em `http://localhost:5173`, logins do `make seed` (`rafael@linkcut.app`, `dona@cortefino.app`, `barbeiro@cortefino.app`). Passos de cada AC de tela, no celular (375 px) e no desktop. Anote o que viu | Stack não sobe: `❌` nas linhas de tela |
| G9 | Diff e docs | `git status --short`, `git diff --stat`: só arquivos da tarefa. Decisão (seção 7) e `docs/proximos-passos.md` atualizados na Fase 6 | Arquivo fora: pare e mostre ao dono |
| G10 | Revisão independente | `linkcut-revisor` em contexto novo (recebe spec, ACs, lista de arquivos e saídas G1-G8; não recebe o relatório do executor). Achado contestado: `linkcut-explorador` confere o `arquivo:linha` | CRITICAL/IMPORTANTE confirmado = tarefa de correção |

## Tarefa fecha quando
- G1 a G6, G9 e G10 `✅`;
- G7 e G8 `✅` ou `n.a.` com motivo;
- nenhuma parada sem resposta.

Com G7/G8 pendente por ambiente: "fechada com ressalva", com o comando que falta no `00-status.md`.

## Ciclos de correção
Máximo 2 por gate. Mesma falha duas vezes pela mesma causa: pare, registre o diagnóstico e leve ao dono.
