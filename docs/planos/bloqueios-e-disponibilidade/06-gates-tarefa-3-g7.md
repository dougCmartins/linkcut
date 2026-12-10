# G7 (performance) - tarefa 0005 T3

Veredito: aprovado. O POST do bloqueio faz 1 consulta de agendamentos e 7 no total, com 1 ou com 10 conflitos.

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Consultas totais do POST /api/team/staff/{id}/blocks, 1 conflito | n.a. (sem base em docs/performance.md para esta rota) | 7 | ok |
| Consultas totais, 10 conflitos | n.a. | 7 (igual a 1 conflito) | ok, não cresce |
| Consultas em `booking_requests` | n.a. | 1 nos dois casos | ok, sem N+1 |
| Testes CreateBlockConflictTest + QueryBudgetTest + ArchitectureTest | n.a. | 18 testes, 63 asserções, verdes | ok |
| Rotas públicas alteradas | n.a. | nenhuma | ok |
| k6 public.js | p95 21 ms | n.a. | n.a. |
| Lighthouse | Performance ≥ 93, CLS ≈ 0 | n.a. | n.a. |

## Evidência
- Consulta única: `ListBusySlots::handle` faz um `BookingRequest::query()->blocking()->whereBetween(...)->where('staff_id')->get()` (backend/src/Domain/Schedule/Actions/ListBusySlots.php:16-35). `forStaff` só delega a ele (:39-42).
- `countConflicts` chama `forStaff` uma vez (backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:140) e conta em memória com `filter` (:146-148). Não há relação acessada em loop. Bloco semanal devolve `null` sem consulta (:134-136).
- `createBlock` chama `countConflicts` uma vez (ManageStaffSchedule.php:94-100).
- Teste existente `test_counts_conflicts_with_a_single_bookings_query` exige 1 consulta em `booking_requests` (backend/src/Domain/Orchestrator/StaffSchedule/Tests/Feature/CreateBlockConflictTest.php:118-137).
- Consultas totais contadas com `DB::listen`, com um teste temporário que ficou fora do repositório, no scratchpad da sessão (`QueryScalingProbeTest.php`). Cada caso rodou em banco novo, com agendamentos às 10:00, 10:05, 10:10 e assim por diante, dentro do bloco 10:00-11:00.
  - n=1: conflicting_bookings=1, total=7, booking_requests=1.
  - n=10: conflicting_bookings=10, total=7, booking_requests=1.
- Rota pública não tocada: `git diff origin/main --stat` lista só 4 arquivos: ManageStaffSchedule.php, StaffScheduleController.php, CreateBlockConflictTest.php e CreatedStaffTimeBlockData.php. Nenhum é de rota pública.

## n.a.
- k6 e Lighthouse: nenhuma rota pública mudou. Se o dono quiser confirmar: `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js`.
- Esta rota não está no `QueryBudgetTest`. É autenticada e não lista dados, devolve um bloco criado. Mesmo assim, a prova de que o número não cresce é o teste da linha 118 do `CreateBlockConflictTest` mais a medição acima. Se o dono quiser um budget fixo, o teto seria 7 consultas totais.
- Observação: a única janela é o dia do bloco, `from` e `to` vêm das datas de início e fim. Um bloco de vários dias lê agendamentos do intervalo inteiro em uma consulta. O tamanho do resultado depende do intervalo, mas o número de consultas não.
