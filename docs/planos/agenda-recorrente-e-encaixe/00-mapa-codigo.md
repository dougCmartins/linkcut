# agenda-recorrente-e-encaixe — mapa do código atual (linkcut-explorador, 2026-12-07)

**Achado principal: a dona NÃO cria agendamento pelo painel.** Só aceita, recusa, conclui, reabre e reatribui.
`backend/src/Domain/Schedule/Routes/api.php:9-10` só tem GET; ações em `Orchestrator/AnswerBookingRequest/Routes/api.php:9-10`.
O único POST de criação é o público: `Orchestrator/PublicBooking/Routes/api.php:14`.

- **F08 recorrente:** não existe. Cada `BookingRequest` é uma linha: `Schedule/Actions/CreateBookingRequest.php:26-45`. Recorrência só em bloqueio (`2026_11_20_140000_create_staff_schedule_and_booking_staff.php:43-44`). Reaproveitar o lock e overlap de `CreateBookingRequest.php:31-38`.
- **F09 cancelar série:** não existe; cancelamento só pelo cliente (`Orchestrator/ClientAppointments/Actions/CancelClientAppointment.php:33`). A 0007 (T4) cria cancelamento pela equipe.
- **F59 encaixe:** não existe. Choque checado em `CreateBookingRequest.php:32-38` (`BookingRequest.php:44-46,60-62`), `ReassignBookingRequest.php:43-50`, `AvailableTimes.php:89`, `ShowAvailability.php:70-81`; jornada e bloqueios em `RequestBooking.php:165-181`.
- **F60 tempo padrão:** global `slot_interval_minutes` (`2026_10_20_100100_create_settings_tables.php:125`; uso em `RequestBooking.php:184`); duração vem do serviço (`ShowAvailability.php:80`).
- **F61 jornada por período:** não existe; `staff_business_hours` só tem `weekday` (`2026_11_20_140000`, l.23-35); leitura em `Team/Actions/ListStaffBusinessHours.php`, bloqueios em `ListStaffBlockRangesForDate.php`; enum só `Weekly` (`Team/Enums/StaffTimeBlockRecurrence.php:9`).
- **Planos:** 0005 (`docs/decisoes/0005-bloqueios-e-disponibilidade.md:25,64`) faz desbloqueio em lote, sem exceção por data. 0007 (`docs/planos/agenda-em-grade/02-spec.md:61,63`) deixa encaixe pela grade fora de escopo e não confirmou se a dona pode criar agendamento.
- **Reaproveitar:** `ListBusySlots`, `ListStaffBlockRangesForDate`, `ListStaffBusinessHours`, padrão de lock de `CreateBookingRequest.php:31`.
