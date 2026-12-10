# Revisão da T3 (aviso de conflito ao criar bloqueio)

Veredito: APROVADA

| AC | Estado | Prova |
|---|---|---|
| AC11 | ✅ | `CreateBlockConflictTest::test_counts_overlapping_bookings` (3 sobrepostos, status variados; falharia sem `countConflicts`, `ManageStaffSchedule.php:131-149`) |
| AC12 | ✅ | `CreateBlockConflictTest::test_ignores_other_staff_and_non_overlapping` (outro staff, cancelado, 09:00, 11:00, dia seguinte) |
| AC13 | ✅ | `CreateBlockConflictTest::test_weekly_block_has_null_conflicts` (`ManageStaffSchedule.php:134-136`) |
| Extra: sem dados de cliente | ✅ | `test_response_has_no_client_data` (lista exata de chaves + ausência de nome/telefone) |
| G6: outra unidade não conta | ✅ | `test_booking_of_another_unit_is_not_counted` (mesmo staff_id, só o escopo de tenant separa) |
| G7: uma consulta | ✅ | `test_counts_conflicts_with_a_single_bookings_query` + `06-gates-tarefa-3-g7.md` |

Reexecutado: `CreateBlockConflictTest` + `ArchitectureTest` = 8 testes, 20 asserções, OK.

G5 ✅  G6 ✅  G10 ✅

## Achados

BLOQUEANTE: nenhum.

MENOR:
1. `ManageStaffSchedule.php:147` e `CreateBlockConflictTest.php`: o teste não cobre adjacência exata (agendamento terminando em `starts_at` do bloqueio, ou começando em `ends_at`). O filtro usa `<`/`>` estritos, que está correto, e os testes usam 09:00 e 11:00 só com folga. Sugestão: um caso 09:30–10:00 e 11:00 exato, contra regressão para `<=`.
2. `ManageStaffSchedule.php:143-148`: a comparação é por string `Y-m-d H:i`. Funciona porque `booking_requests.starts_at/ends_at` são `string(5)` em `H:i` (migration `2026_10_22_100000_create_booking_requests_table.php:24-25`), mas depende desse formato. Vale um comentário curto.
3. `StaffScheduleController.php:50`: mudança só de tipo de retorno, fora da lista literal de arquivos da tarefa. Necessária e inofensiva; apenas registrar.

## Conferências

- Fronteira: Orchestrator importa `Schedule\Actions\ListBusySlots` e `Team\Data`; o Team não importa Schedule (`CreatedStaffTimeBlockData.php` só usa `Team\Enums`). `ArchitectureTest` passa.
- A listagem (`StaffTimeBlockData`) ficou intacta. O DTO novo vive em `Team/Data`, como a tarefa pede.
- Tenant: `ListBusySlots` consulta `BookingRequest` com o escopo de tenant. Há teste com o mesmo `staff_id` em outra unidade.
- Envelope e DTO: o retorno é Data. Código e nomes em inglês. Os testes seguem AAA.
- Sem N+1: uma consulta em `booking_requests`.
