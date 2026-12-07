# Tarefa: aceleração pelo Cursor — 0007 T1 e 0012 T1, T2, T3
- **Status:** Delegada  <!-- Delegada → Feita pelo Cursor (não revisada) → Revisada -->
- **Decisões:** `docs/decisoes/0007-agenda-em-grade.md` (T1) e `docs/decisoes/0012-comanda.md` (fase F1, T1 a T3)
- **Branch:** `cursor/aceleracao` (criada de `origin/main`; commits locais, sem push e sem merge)

## Contexto (resumo para quem não viu o chat)
O linkcut é um SaaS de agendamento para barbearias (Laravel 12 DDD + Vue 3). Uma rotina na nuvem executa as tarefas dos
planos 3 vezes por dia, na ordem 0004 → 0008 → 0009 → 0005 → 0010 → 0006 → 0011 → 0007 → 0012, e faz merge na `main`.
Para acelerar sem colidir com ela, o Cursor pega tarefas **do fim da fila**, sem dependência do que a rotina ainda vai
fazer e em arquivos que ela não toca nas próximas semanas. Essas tarefas estão marcadas `· 🤖 Cursor (cursor/aceleracao)`
no `03-tarefas.md`, e a rotina pula essas marcas.

## Escopo desta fatia (nesta ordem; cada uma termina verde antes da próxima)
1. **0007 T1 — `BaseSheet`** (frontend, ~0,5 dia): componente novo de folha inferior; não migra as folhas existentes.
2. **0012 T1 — Migrations e models do domínio `Sales`** (backend, ~1 dia).
3. **0012 T3 — Domínio `Sales`: Support e Actions** (backend, ~1 dia; depende só da T1).
4. **0012 T2 — `Finance` aceita `tab_id`** (backend, ~0,5 dia; depende da T1). Por último porque é a única que edita
   código existente.

- **NÃO fazer:** 0012 T4 em diante (paridade do "Concluir/Reabrir" fica para o Claude), nenhuma tarefa de outra decisão,
  nenhuma mudança em `ShareSheet.vue`, `ReassignSheet.vue`, `BookingModal.vue`, `LegalDialog.vue`, `Schedule/*`,
  `Orchestrator/*`, `Identity/*`, `Team/*`, `ArchitectureTest`, `QueryBudgetTest`.

## Aceite
Os ACs literais, a lista "Arquivos", "Não tocar", "Testes exigidos" e "Gates" de cada tarefa estão em:
- `docs/planos/agenda-em-grade/03-tarefas.md`, seção "T1. `BaseSheet`";
- `docs/planos/comanda/03-tarefas.md`, seções "T1", "T2" e "T3" (spec: `docs/planos/comanda/02-spec.md`; ADR:
  `docs/adr/0004-comanda-dominio-sales.md`).

## Prompt para colar no Cursor
```text
Você é o executor do linkcut (Laravel 12 + Vue 3). Modo aceleração, em paralelo com uma rotina automática que trabalha
em outras tarefas na main. Implemente, teste e registre. A revisão vem depois, pelo Claude.

BRANCH (antes de tudo):
git fetch origin && git switch -c cursor/aceleracao origin/main
(se a branch já existir: git switch cursor/aceleracao). Trabalhe só nela. NUNCA faça push, merge, rebase nem commit na main.

LEIA ANTES: CLAUDE.md, .cursor/rules/, GUIA_ENGENHARIA_LIMPA.md, docs/delegacao/2026-12-07-cursor-aceleracao.md,
docs/planos/agenda-em-grade/03-tarefas.md (só a T1), docs/planos/comanda/02-spec.md, docs/adr/0004-comanda-dominio-sales.md
e docs/planos/comanda/03-tarefas.md (só T1, T2 e T3).

TAREFAS, nesta ordem, uma por vez (termine verde e commite antes da próxima):
1. 0007 T1 — BaseSheet (frontend)
2. 0012 T1 — Migrations e models do Sales
3. 0012 T3 — Sales: Support e Actions
4. 0012 T2 — Finance aceita tab_id
Para cada uma, siga LITERALMENTE os ACs, "Arquivos", "Não tocar", "Testes exigidos" e "Gates" da seção da tarefa no
03-tarefas.md. Não comece a 0012 T4 nem nada de outra decisão.

LIMITES (para não colidir com a rotina):
- Não edite arquivo fora da lista "Arquivos" da tarefa. Precisou de outro? Pare a tarefa, registre o motivo e siga para a próxima independente.
- Não mexa em ArchitectureTest nem QueryBudgetTest para fazer passar; não altere asserts de testes existentes.
- Não troque as marcas "🤖 Cursor" dos 03-tarefas.md, não edite docs/planos/README.md, docs/planos/quadro.*,
  00-status.md nem as seções 1 a 6 das decisões. Quem fecha a tarefa no quadro é o Claude, na revisão.
- Não abra .env* nem cite segredos.
- Não decida nada que não esteja escrito. Faltou informação: pare naquele item, registre a pergunta e siga para o independente.

REGRAS DO CÓDIGO: tudo em inglês (classes, métodos, tabelas, colunas, logs, exceções); textos de tela só via
frontend/src/i18n/pt-BR.ts; Actions + Data do Spatie (sem Form Request, JsonResource, Repository); erro pelo envelope;
domínio não importa domínio; isolamento por tenant com teste que tenta o dado de outro tenant e falha; testes AAA, um por
cláusula de AC.

CHECAGENS por tarefa (rode e cole o resultado real, sem inventar; não trave se algo falhar, registre):
backend (em backend/): vendor/bin/pint --test && php artisan test --filter=<Classe> && php artisan test
frontend (em frontend/): npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build

COMMIT por tarefa, em inglês, no estilo do histórico (ex.: "feat(ui): BaseSheet bottom sheet shell (0007 T1)",
"feat(sales): tabs migrations and models (0012 T1)"), só na branch cursor/aceleracao.

AO TERMINAR (obrigatório, mesmo se incompleto), num último commit "docs(delegation): cursor report":
1. Em docs/delegacao/2026-12-07-cursor-aceleracao.md, seção "Relatório do Cursor", para CADA tarefa: o que foi feito
   (linguagem simples); arquivos criados/alterados; cada AC → teste que prova (arquivo › método) ou "não feito"; saída
   resumida das checagens (nº de testes, falhas); o que NÃO foi feito e por quê; suposições; perguntas ao dono; hash do commit.
   Troque o Status para "Feita pelo Cursor (não revisada)".
2. Em docs/delegacao/README.md, acrescente a linha desta tarefa com o mesmo status.
3. Na seção 7 "Execução" de docs/decisoes/0007-agenda-em-grade.md e docs/decisoes/0012-comanda.md, adicione no topo uma
   entrada: data, Feito, Pendente, Perguntas, Riscos ou desvios, com "executado pelo Cursor na branch cursor/aceleracao,
   NÃO REVISADO, fora da main".
Depois pare. Não faça push.
```

## Relatório do Cursor
<!-- preenchido pelo Cursor ao terminar -->
