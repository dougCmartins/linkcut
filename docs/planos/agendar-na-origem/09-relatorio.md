# 0009 · Agendar na origem depois do empréstimo — relatório final

- **Fechado em:** 2026-12-09 (rotina 13:45) · **Status:** Aplicado · **Executor:** linkcut-implementador (T1-T3, rotina); T4 pelo orquestrador (só docs)
- **O que o produto ganhou:** durante um empréstimo, a página pública da filial de origem oferece o barbeiro a partir
  do dia seguinte ao último dia (com `staff_id` e pelo "Qualquer um"), com o horário e os serviços que ele tinha lá; até
  o último dia, não. Estender o empréstimo por cima desses atendimentos ou torná-lo definitivo é recusado (409 com a
  lista); "Encerrar agora" segue livre. O formulário do empréstimo e "Movimentos ativos" avisam que a agenda da origem
  reabre no dia seguinte ao fim e pedem folga na data de fim.

| Tarefa | Commit | Testes | Revisão |
|---|---|---|---|
| T1 Origem oferece o barbeiro depois da volta | `1507c08` (merge `a474c41`) | `LoanReturnAvailabilityTest` (8), `QueryBudgetTest` (+1) | `07-revisao-tarefa-1.md` (1 ciclo) |
| T2 Travas de estender e tornar definitivo | `6c69d60` (merge `a69ea35`) | `LoanOriginGuardTest` (8) | `07-revisao-tarefa-2.md` (1 ciclo) |
| T3 Aviso na tela | `0c3165e` (merge `a69ea35`) | `MoveStaff.test.ts` (8) | `07-revisao-tarefa-3.md` |
| T4 Fechamento | registros | regressão completa (`06-gates-tarefa-4.md`) | `07-revisao-tarefa-4.md` |

- **ACs:** T1 AC1-AC9, T2 AC1-AC7, T3 AC1-AC6, T4 AC1-AC3 (detalhe nos gates 06 e pareceres 07).
- **Suíte final (09/12 13:45):** backend 493 testes, 2457 asserções, 0 falhas (`ArchitectureTest`, `QueryBudgetTest`);
  pint ok; front typecheck ok, vitest 498/498, build ok.
- **Pendente com o dono:** smoke G8 no navegador (roteiro no `00-status.md`); perguntas Q1 (barbeiro que volta no
  seletor público), Q2 (recusar toda ficha desligada por `staff_id`), Q3 (texto próprio do 409 na origem) e o índice em
  `staff_moves.from_staff_id`/`to_staff_id`. Nenhuma bloqueia o uso.
- **Decisões aplicadas no padrão do plano:** Q4 (data inválida 422 antes do 409); aviso da T3 sem a frase do e-mail de
  retorno (1 linha em `pt-BR.ts:1019-1020` se o dono quiser de volta).
- **Esforço:** estimado ~2,25 dias · real: 3 disparos (08/12 18:45, 09/12 08:45, 09/12 13:45).
