# 0005 · Bloqueios e disponibilidade — relatório final

- **Fechado em:** 2026-12-11 (rotina 13:45) · **Status:** Aplicado · **Executor:** linkcut-implementador (rotina, T1-T8)
- **O que o produto ganhou:** a dona liga, por barbeiro, a chave "Pode gerenciar os próprios bloqueios"; com ela o
  barbeiro abre "Minha agenda" (`/painel/minha-agenda`, link no painel só com a chave) e cria, lista e remove só os
  próprios bloqueios, na unidade atual. Criar bloqueio avisa quantos agendamentos conflitam (também na tela da dona).
  Há desbloqueio em lote por período na API (`POST team/staff/{id}/blocks/clear`, sem tela). O serviço pode ser
  oferecido só em certos dias da semana (chips na tela de serviços), e a página pública e o agendamento respeitam isso.

| Tarefa | Commit | Revisão |
|---|---|---|
| T1 Base: migrações, models, Data, permissão | `2538547` | `07-revisao-tarefa-1.md` |
| T2 Autorização dos bloqueios e isolamento | `e9e6285` | `08-revisao-tarefa-2.md` |
| T3 Aviso de conflito | `8a6543a` | `07-revisao-tarefa-3.md` |
| T4 Desbloqueio em lote | `8516607` + `e27e006` | `07-revisao-tarefa-4.md` |
| T5 Serviço por dia da semana (backend) | `6c7a2d2` | `07-revisao-tarefa-5.md` |
| T6 `WeekdayChips` e dias no serviço | `6586d75` | `07-revisao-tarefa-6.md` |
| T7 Toggle da permissão na equipe | `45fb37c` | `07-revisao-tarefa-7.md` |
| T8 "Minha agenda" do barbeiro | `4283d5f` | `07-revisao-tarefa-8.md` |

- **Suíte final do front (11/12 13:45):** vitest 98 arquivos, 534/534; typecheck ok; build ok. Backend sem mudança
  desde a T5 (556 testes verdes, com `ArchitectureTest` e `QueryBudgetTest`).
- **Pendente com o dono:** smoke G8 no navegador (roteiros da T6, T7 e T8 em `00-status.md`); k6 da T5 (stack fora na
  nuvem); perguntas I3 (contagem de `recurring_untouched`) e o texto da spec da T2 (`02-spec.md:104`). Nenhuma bloqueia o uso.
- **MENORes aceitos (sem ação):** spinner sem saída na "Minha agenda" se `GET /team/staff` falhar; redirecionamento
  duplicado; `WorkingHoursEditor.vue:10` com `WEEK_ORDER` próprio; `PlaceStaffInUnit` não copia a chave (cai em `false`).
- **Esforço:** estimado 6,5 dias · real: 6 disparos (09/12 18:45 a 11/12 13:45).
