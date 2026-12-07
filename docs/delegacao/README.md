# Delegação ao Cursor

Tarefas preparadas pela skill `linkcut-delegar-tarefas` para o Cursor executar enquanto os tokens do Claude estão baixos. O Cursor registra aqui e em `docs/decisoes/` o que fez. **Nada daqui foi revisado** até a rodada de restauração.

| Tarefa | Decisão / passo | Status |
|---|---|---|
| [2026-11-20-0001-P1](2026-11-20-0001-P1.md) | 0001 / P1 Organização e unidades | Revisada, com ressalvas (ver [revisao-2026-11-24](revisao-2026-11-24.md)) |
| [2026-11-20-0001-P2](2026-11-20-0001-P2.md) | 0001 / P2 Link da marca com select | Revisada, com ressalvas (ver [revisao-2026-11-24](revisao-2026-11-24.md)) |
| [2026-11-20-0001-P3](2026-11-20-0001-P3.md) | 0001 / P3 Equipe: cadastro, papéis e permissões | Revisada, com ressalvas (ver [revisao-2026-11-24](revisao-2026-11-24.md)) |
| [2026-11-20-0001-P4](2026-11-20-0001-P4.md) | 0001 / P4 Agenda por barbeiro (só backend) | Revisada, com ressalvas (ver [revisao-2026-11-24](revisao-2026-11-24.md)) |
| [2026-11-21-0001-P5](2026-11-21-0001-P5.md) | 0001 / P5 Comissão configurável | Revisada, com ressalvas (ver [revisao-2026-11-24](revisao-2026-11-24.md)) |
| [2026-11-23-0001-P6](2026-11-23-0001-P6.md) | 0001 / P6 Relatórios da marca | Revisada, com ressalvas (ver [revisao-2026-11-24](revisao-2026-11-24.md)) |
| [2026-12-07-cursor-aceleracao](2026-12-07-cursor-aceleracao.md) | 0007 / T1 `BaseSheet` · 0012 / T1, T3, T2 (F1 do `Sales`, sem a T4) | Feita pelo Cursor (não revisada) (branch `cursor/aceleracao`) |

Status: `Delegada` → `Feita pelo Cursor (não revisada)` → `Revisada`.

**Convivência com a rotina (desde 07/12):** a tarefa delegada leva `· 🤖 Cursor (<branch>)` no título do `03-tarefas.md`; a rotina pula essas tarefas. O Cursor trabalha só na branch `cursor/aceleracao` (criada da `main`), commita nela e não faz push nem merge. Na revisão (modo B) o Claude confere, faz o merge na `main` e troca a marca por `✅`.
