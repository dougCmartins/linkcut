# 0009 T4 — revisão independente (G5 e G10)

Veredito: **APROVADA COM RESSALVAS** (0 CRITICAL, 0 IMPORTANTE, 4 MENOR; nada bloqueia o merge).
Escopo: diff não commitado só em `docs/` (G9 ok): `00-status.md`, `03-tarefas.md`, `06-gates-tarefa-4.md` (novo),
`09-relatorio.md` (novo), decisão 0009, `docs/decisoes/README.md`, `docs/proximos-passos.md`, `_registros/feitos.md`.
Nenhum código mudou. Não reexecutei as suítes; AC1 se apoia na saída do `linkcut-verificador` recebida (a69ea35).

## ACs

| AC | Resultado | Evidência |
|---|---|---|
| AC1 regressão completa verde com saídas anotadas | ✅ | `06-gates-tarefa-4.md:5-7` anota pint, 493 testes/2457 asserções/0 falhas, `ArchitectureTest` e `QueryBudgetTest`, typecheck, vitest 498/498 e build. Bate com a saída recebida do verificador e com `06-gates-tarefa-2.md:5` (493/2457) e `06-gates-tarefa-3.md:6` (498/498). Contagens por arquivo conferidas no código: `LoanOriginGuardTest.php` 8 `test_`, `LoanReturnAvailabilityTest.php` 8, `MoveStaff.test.ts` 8 (batem com `09-relatorio.md`). Os 462 "warning" são do dotenv sem `.env`, ambiente, já registrado em `alucinacoes.md:32-34` |
| AC2 roteiro G8 no `00-status.md` e `09-relatorio.md` | ✅ | `00-status.md:26-32` (5 passos, cobre aviso, empréstimo, página pública, 409 com lista e "Encerrar agora", Q1); `09-relatorio.md` tem o que foi feito, tabela de commits, suíte, pendências e esforço. Commits citados existem: `1507c08`, `6c69d60`, `0c3165e`, `a474c41`, `a69ea35` (`git cat-file -t` = commit) |
| AC3 registros atualizados | ✅ com ressalva (M1, M3) | decisão 0009 seção 7: entrada "Execução 3" nova e status `Aplicado` (`git diff` só nos hunks da linha 3 e do 76 em diante; seções 1-6 intactas); `docs/decisoes/README.md:40` `Aplicado`; `docs/proximos-passos.md:14`; `_registros/feitos.md:5-11`; `00-status.md` (status, T4 ✅, próximo passo, log). `alucinacoes.md` não alterado (M1). Painel: ver "O painel precisa conter" |

## Achados

- **MENOR M1** `docs/planos/_registros/alucinacoes.md` (sem alteração no diff). AC3 lista o arquivo; nenhuma entrada nova nem a frase "nada novo" em `feitos.md:5-11` ou no relatório. Deveria registrar "nenhuma alucinação nova na T4" (regra de `references/registros.md` da skill do orquestrador) ou uma entrada, se houver.
- **MENOR M2** `docs/planos/agendar-na-origem/09-relatorio.md:3`: "Executor: linkcut-implementador (rotina)". Na T4 o executor foi o orquestrador (só docs) com regressão do verificador (`feitos.md:6`). Deveria dizer isso (consistência entre registros).
- **MENOR M3** `docs/planos/_registros/feitos.md:10`: "Commits: registros desta rotina" sem hash. Modelo de registros pede o commit; preencher com o hash do commit de docs/merge depois que existir.
- **MENOR M4** `docs/planos/agendar-na-origem/06-gates-tarefa-4.md:7` e `:11-12`: G5/G10 apontam para este parecer ("ver"), ainda inexistente quando o gate foi escrito. Atualizar para "APROVADA COM RESSALVAS" após esta revisão.

## O painel `docs/planos/README.md` precisa conter (atualização do orquestrador)

- Linha 24: trocar "0009 em execução ... Próximo disparo: T4" por 0009 **Aplicado** (T1-T4 ✅, relatório em `agendar-na-origem/09-relatorio.md`).
- Linha 27: tirar a 0009 da fila (fica 0005 → 0010 → 0006 → 0011 → 0007 → 0012).
- Linha 28: ritmo real recalculado com a T4 (12 tarefas em 7 disparos, ~7 dias de tarefa; restantes ~19 dias de tarefa menos os da 0009) e previsão pelo ritmo real + 30%.
- Linhas 31-32: manter as perguntas Q1, Q2, Q3 (e o índice em `staff_moves.from_staff_id`/`to_staff_id`, citado no `09-relatorio.md`, que ainda não está nas perguntas do painel); Q4 já aplicada.
- `quadro.md`: marcar T4 ✅ e 0009 aplicado.

## Verificações sem achado

- Sem segredos nem `.env` citados; sem texto de UI novo; sem código tocado (ArchitectureTest/QueryBudgetTest não alterados).
- Nenhum número divergente entre `06-gates-tarefa-4.md`, `09-relatorio.md`, `feitos.md`, seção 7 da decisão e os gates 06 das T2/T3.
- A linha citada `pt-BR.ts:1019-1020` (aviso `autoReturn`) confere com o arquivo.
