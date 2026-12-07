# Alucinações (a mais nova em cima)

Tudo o que o Cursor, um subagente ou o orquestrador afirmou e não era verdade. Cada lição que muda o processo vira
uma linha em "Lições" no SKILL.md do linkcut-orquestrador.

<!-- modelo em .claude/skills/linkcut-orquestrador/references/registros.md -->

### 2026-12-06 — orquestrador (painel de 05/12) — 0003
- **Afirmou:** "Executável sem pergunta: decisão 0003" (status `decidido`, esforço M 4).
- **Realidade:** a 0003 já estava implementada e verde na PR #72 desde 01/12 (seção 7 da decisão, execuções 1 a 6); faltava só o merge. O painel foi montado a partir do `docs/decisoes/README.md` da `main`, que não tinha a atualização do branch.
- **Lição:** antes de puxar uma decisão `Decidido`, conferir as PRs abertas e os branches `claude/*` que citam a decisão.

### 2026-12-07 — Cursor (aceleração) — 0012 T2
- **Afirmou:** "Não existe `ListOpenCommissionEntries` no código; AC46 provado via report+closing."
- **Realidade:** existe em `backend/src/Domain/Finance/Actions/ListOpenCommissionEntries.php` e é usado por `Orchestrator/CommissionReport/Actions/ShowPreviousUnitsCommission.php`. O AC46 ficou sem prova nessa leitura até a revisão (`d38fe77`).
- **Lição:** no prompt do Cursor, pedir `grep` do nome da classe antes de declarar que algo não existe.

