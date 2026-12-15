# 0010 · Conta e acesso — relatório final

- **Fechado em:** 2026-12-15 (rotina 13:45) · **Status:** Aplicado · **Executor:** linkcut-implementador (rotina, T1-T11)
- **O que o produto ganhou:** barbeiro removido perde o acesso na hora (sessões revogadas, login recusado); a dona
  remove pela lixeira "Removidos" e restaura (recusa se há atendimentos futuros, com a lista, ou se o login já está
  ativo em outra unidade); cada pessoa troca a própria senha (encerra os outros aparelhos); a ficha do barbeiro tem
  telefone e aniversário (só a dona edita); e a dona passa a conta para um barbeiro da equipe em dois passos (pedido
  com senha, aceite com a senha do alvo em até 7 dias), ficando como barbeiro ativo.

| Tarefa | Commit | Revisão |
|---|---|---|
| T1 Removido perde o acesso | `2489657` | `07-revisao-tarefa-1.md` |
| T2 Lixeira: `removed_at`, backfill | `4710eee` | `07-revisao-tarefa-2.md` |
| T3 Recusa com futuros, `STAFF_ACTIVE_ELSEWHERE` | `a32d045` | `07-revisao-tarefa-3.md` |
| T4 Lixeira: tela | `29bfa14` | `06-gates-tarefa-4.md` |
| T5 Trocar a própria senha: backend | `abc69bb` | `07-revisao-tarefa-5.md` |
| T6 Trocar a própria senha: tela | `c5ae21d` | `07-revisao-tarefa-6.md` |
| T7 Ficha: telefone e aniversário, backend | `13c8452` | `07-revisao-tarefa-7.md` |
| T8 Ficha: tela | `f46a22a` | `07-revisao-tarefa-8.md` |
| T9 Dono da conta: pedido, consulta, cancelamento | `6235921` | `07-revisao-tarefa-9.md` |
| T10 Dono da conta: aceitar e recusar | `ebcea87` | `07-revisao-tarefa-10.md` |
| T11 Dono da conta: tela | `8889770` | `07-revisao-tarefa-11.md` |

- **Passada final (15/12 13:45):** `pint --test` ok; `php artisan test` 629 testes, 0 falhas (com `ArchitectureTest` e
  `QueryBudgetTest`); vitest 100 arquivos, 581 testes; typecheck ok; build ok.
- **Pendente com o dono:** smokes G8 no navegador (T4, T6, T8, T11; roteiros em `00-status.md`); redação dos textos
  rascunho (`errors.api.staffInactive`, `staffActiveElsewhere`, `team.remove.*`, `team.profile.*`,
  `settings.security.password.*`, `account.ownership.*`, e-mails `ownership_mail.php`); formato do aniversário; "hoje"
  em UTC na validação do aniversário. Migrações só testadas em SQLite. Nenhum bloqueia o uso.
- **MENORes abertos:** listados em cada `06-gates-tarefa-<n>.md`.
- **Esforço:** estimado 11 dias · real: 14 disparos (11/12 18:45 a 15/12 13:45).
