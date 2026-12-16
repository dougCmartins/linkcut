# 0006 · Serviço exclusivo de barbeiro — relatório final

- **Fechado em:** 2026-12-16 (rotina 18:45) · **Status:** Aplicado · **Executor:** linkcut-implementador (rotina, T1-T4); T5 orquestrador + linkcut-verificador
- **O que o produto ganhou:** a dona escolhe, na tela do serviço, quais barbeiros fazem cada serviço ("Corte VIP com
  Rafael"); o agendamento e a disponibilidade recusam barbeiro que não faz o serviço (409 `STAFF_SERVICE_UNAVAILABLE`);
  barbeiro novo não herda serviço exclusivo; no link da bio, serviço de um só barbeiro leva direto a ele, e com vários
  "Qualquer um" sorteia só entre eles. Sem preço por barbeiro (F25/F26 descartados pelo dono).

| Tarefa | Commit | Revisão |
|---|---|---|
| T1 Regras no backend | `41e6015` | `07-revisao-tarefa-1.md` |
| T2 API da tela do serviço | `5532051` | `07-revisao-tarefa-2.md` |
| T3 Tela do serviço | `b8ef1f5` | `07-revisao-tarefa-3.md` |
| T4 Link da bio | `9bfdbc1` | `07-revisao-tarefa-4.md` |
| T5 Fechamento | registros desta rodada | `06-gates-tarefa-5.md` |

- **Passada final (16/12 18:45):** `pint --test` ok; `php artisan test` 651 testes, 0 falhas (com `ArchitectureTest` e
  `QueryBudgetTest`); vitest 102 arquivos, 608 testes; typecheck ok; build ok.
- **Pendente com o dono:** smoke de ponta a ponta (AC34) e da T3, Lighthouse do link da bio e k6 da T1 (roteiros em
  `06-gates-tarefa-5.md`, `06-gates-tarefa-4.md` e `00-status.md`); perguntas de regra da T1 e T2 no painel. Nenhum bloqueia o uso.
- **MENORes abertos:** listados em cada `06-gates-tarefa-<n>.md`; achado fora do MVP: `UpdateStaffServices.php:23-28` não confere se o serviço é da unidade (não verificado se explorável).
- **Esforço:** estimado 4 dias · real: 5 disparos (15/12 18:45 a 16/12 18:45).
