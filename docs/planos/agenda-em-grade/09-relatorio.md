# 0007 · Agenda em grade — relatório final

- **Fechado em:** 2026-12-24 (rotina 13:45) · **Status:** Aplicado · **Executor:** Cursor (T1) e `linkcut-implementador` (rotina, T2 a T11)
- **O que o produto ganhou:** a tela `/painel/agenda` mostra o dia em colunas por barbeiro, com cores por status. Pela
  grade dá para bloquear e desbloquear horário, cancelar um atendimento em 2 toques e avisar o cliente no WhatsApp.
  A dona vê todos; o barbeiro vê só a própria coluna, ou a unidade com a chave `see_unit_agenda`, sem o contato dos
  clientes dos colegas.

| Tarefa | Commit | Revisão |
|---|---|---|
| T1 `BaseSheet` | `5667bac` + `d38fe77` | `docs/decisoes/0007-agenda-em-grade.md` (seção 7) |
| T2 Jornada do dia e bloqueios em lote | `520c453` | `07-revisao-tarefa-2.md` |
| T2b Agendamentos e colunas do dia | `5265e64` | `07-revisao-tarefa-2b.md` |
| T3 `GET schedule/grid` da dona | `e8e42cd` | `07-revisao-tarefa-3.md` |
| T3b A mesma rota para o barbeiro | `a9a9c90` | `07-revisao-tarefa-3b.md` |
| T4 Cancelar pela equipe | `ac57f18` | `07-revisao-tarefa-4.md` |
| T5 Front base | `c629929` | `07-revisao-tarefa-5.md` |
| T6 `AgendaGrid`, estrutura | `2714625` | `07-revisao-tarefa-6.md` |
| T7 Eventos e acessibilidade | `73b032d` | `07-revisao-tarefa-7.md` |
| T8 Tela da agenda | `bce6ad3` | `07-revisao-tarefa-8.md` |
| T9 Bloquear e desbloquear | `af42930` | `07-revisao-tarefa-9.md` |
| T10 Cancelar e avisar no WhatsApp | `7357bb2` | `07-revisao-tarefa-10.md` |
| T11 Acabamento | `09aa54b` | `07-revisao-tarefa-11.md` |

- **Suíte final do front:** 129 arquivos, 1001/1001 testes; typecheck e build ok. Backend sem mudança na T11 (não rodado de novo).
- **Pendente com o dono:** smoke no aparelho (roteiros nas revisões da T8 a T11), k6 da T2 e a decisão sobre o contraste
  de `danger` e `accent` (`07-revisao-tarefa-11.md`, P1).
- **Bugs abertos que tocam a grade:** B-0011 e B-0012 em `../bugs/README.md`.
- **Esforço:** estimado 10,75 dias · real: 11 disparos da rotina (21/12 08:45 a 24/12 13:45), mais a T1 no Cursor.
