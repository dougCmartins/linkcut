# Revisão independente: T7a (ajustes de backend antes da tela: P2, P3, P4)

Data: 18/12. Revisor em contexto novo (G5, G6, G10). Fontes: `03-tarefas.md` seção "## T7a" (linhas 233-255) e decisões P2-P4 (linhas 31-41), `git diff` não commitado dos 6 arquivos (3 Actions, 3 testes). Os testes não foram rodados por este revisor (Bash restrito a git/ls/grep); a evidência de execução é a saída do G2 recebida (suíte inteira verde: 732 testes, 3733 asserções, 0 falhas, `ArchitectureTest` e `QueryBudgetTest` ativos) e o G1 (pint) verde.

`B/` = `backend/src/Domain`.

## ACs

| AC | Status | Código | Teste que prova |
|---|---|---|---|
| AC-P2a: emprestado, 21/10 = 200 com horários; 22/10 = 404 `STAFF_NOT_FOUND`, igual ao `POST` | ✅ | `B/Orchestrator/CreateAppointment/Actions/ListPanelFreeTimes.php:41` (`bookableOn: $data->date`, antes de `assertCanRead` em `:42`) | `PanelFreeTimesTest.php › test_loaned_staff_has_no_free_times_after_the_loan_ends` (`:200`; 21/10 `assertOk` + `times` não vazio; 22/10 `assertNotFound` + `code`; `[status, code]` igual ao do `POST` para 22/10) |
| AC-P2b: serviço não coberto = `STAFF_SERVICE_UNAVAILABLE` com o status do `POST`; sem ligação ou cobrindo = 200 | ✅ | `ListPanelFreeTimes.php:45-49` (`StaffServiceCoverage::filter` + `StaffServiceUnavailableException`, mesma regra de `CreateAppointmentByStaff.php:85-87`) | `PanelFreeTimesTest.php › test_staff_that_does_not_do_the_service_is_refused` (`:236-237`, provider com os três casos; caso recusado compara `[status, code]` com o `POST`; demais: `assertOk`, `10:00` na lista e `POST` 201) |
| AC-P2c: horário listado é aceito pelo `POST` sem `fit_in` (201) | ✅ | `ListPanelFreeTimes.php:50` e `CreateAppointmentByStaff.php:103-107` usam o mesmo `slotCheck->forDay(..., nowMinutes: null)` | `PanelFreeTimesTest.php › test_a_listed_time_is_accepted_by_the_creation` (`:270`; primeiro e último horário da lista, com um agendamento já ocupando 11:00; `assertCreated`, `starts_at` e `is_fit_in = false`) |
| AC-P2d: barbeiro em colega 403, outra unidade 404, consultas constantes | ✅ | sem mudança na regra de escopo (`ListPanelFreeTimes.php:60-74`); a cobertura soma 1 consulta fixa por chamada (`B/Team/Support/StaffServiceCoverage.php`, um `whereIn` só) | `PanelFreeTimesTest.php › test_scope_and_tenant` (`:95`, sem edição: o diff só acrescenta) e `backend/tests/Feature/QueryBudgetTest.php › test_panel_free_times_query_count_is_constant` (`:177`, arquivo fora do diff); verdes no G2 |
| AC-P3a: encaixe que passa de 23:59 (23:30 e 23:00 com 60 min) = `SLOT_UNAVAILABLE`, nada gravado, nenhum `Client` | ✅ | `CreateAppointmentByStaff.php:99-102` (`minutes(time) + duration >= 1440`), dentro do ramo `fit_in`, antes da criação do cliente (`:110`) e do agendamento | `FitInAppointmentTest.php › test_fit_in_that_crosses_midnight_is_refused` (`:242-243`, provider `23:30` e `23:00`; 409 + `code`, `bookingCount() = 0`, `Client` com o e-mail novo não existe) |
| AC-P3b: encaixe que termina até 23:59 = 201 e `ends_at > starts_at` | ✅ | `CreateAppointmentByStaff.php:100` (`22:59 + 60 = 1439 < 1440`) | `FitInAppointmentTest.php › test_fit_in_that_ends_before_midnight_is_created` (`:259`; 201, `starts_at 22:59`, `ends_at 23:59`, `assertGreaterThan`) |
| AC-P4a: nome/WhatsApp do mais recente, e-mail do mais recente que tem e-mail | ✅ | `B/Schedule/Actions/SearchBookingClients.php:46-57` (subconsulta correlacionada `client_email != ''`, `orderByDesc('id')`, `limit 1`) | `SearchBookingClientsTest.php › test_email_comes_from_the_latest_booking_that_has_one` (`:177`; Ana: antigo com e-mail + recente sem; Bruno: dois e-mails + recente sem; `assertExactJson`) |
| AC-P4b: nenhum e-mail = `email = ''` | ✅ | `SearchBookingClients.php:66` (`?? ''`) | `SearchBookingClientsTest.php › test_email_is_empty_when_no_booking_has_one` (`:197`) |
| AC-P4c: e-mail de outra barbearia ou de colega (barbeiro sem `see_unit_agenda`) não aparece | ✅ | `SearchBookingClients.php:46-47` (subconsulta parte de `BookingRequest::query()->visibleTo($scope)`: `TenantScope` qualificado `booking_requests.tenant_id`, `B/Tenant/Models/Concerns/TenantScope.php:19`, e `scopeVisibleTo`, `B/Schedule/Models/BookingRequest.php:59-72`) | `SearchBookingClientsTest.php › test_email_never_comes_from_another_tenant_or_from_a_colleague` (`:212`; sem qualquer um dos dois escopos o e-mail vazaria e o `assertExactJson` com `email = ''` falharia; barbeiro de `barberStaff()` nasce com `see_unit_agenda = false`, `B/Schedule/Tests/Concerns/ScheduleFixtures.php:92`) |
| AC-P4d: busca continua uma consulta só | ✅ | `SearchBookingClients.php:54-60` (tabela derivada + subconsulta escalar no mesmo `SELECT`) | `QueryBudgetTest.php › test_client_search_is_a_single_query_whatever_the_number_of_matches` (`:200`, sem edição; verde no G2) |

Contagem: 10 ✅ / 0 ❌.

## Conferências

- Fronteiras: `ListPanelFreeTimes` (Orchestrator) só chama `FindStaffById`, `StaffServiceCoverage` e a exceção do Team, como `CreateAppointmentByStaff.php:32-33,85-87` já faz; `SearchBookingClients` lê só `booking_requests` do próprio domínio Schedule. Nada tocado em `B/Team/**`, `B/Orchestrator/PublicBooking/**`, `CreateBookingRequest.php`, Data, rotas, migrações, `ArchitectureTest.php` ou `QueryBudgetTest.php` (`git status`: só os 6 arquivos da lista).
- Ordem das recusas: 404 antes de 403 mantido (`ListPanelFreeTimes.php:41-42`); no encaixe, a checagem de meia-noite fica depois de férias e antes de qualquer escrita (`CreateAppointmentByStaff.php:96-102`, cliente só em `:110`).
- Isolamento: a consulta externa nova (`SearchBookingClients.php:54-55`) não leva `visibleTo`, mas só devolve linhas cujo `id` está na tabela derivada escopada (`:35-44`) e tem o `TenantScope` global; a subconsulta do e-mail tem os dois escopos. Colunas não qualificadas (`staff_id`, `client_whatsapp`, `id`) na subconsulta resolvem para a tabela interna.
- Envelope: erros saem pelas exceções de domínio já existentes (`StaffNotFound`, `StaffServiceUnavailableException`, `SlotUnavailableException`); formato das respostas sem mudança.
- Código, comentários e testes em inglês; sem texto de UI; sem segredo; testes em AAA com comentários `// Arrange / Act / Assert`; os testes antigos das três classes não foram editados (diff só com linhas `+`).
- Observação (não é achado): a terceira cópia de `minutes()` (`CreateAppointmentByStaff.php:167-172`, iguais a `B/Orchestrator/PublicBooking/Support/AvailableTimes.php:131` e `PickAnyStaff.php:43`) é consequência do "não tocar PublicBooking" da tarefa; candidata a utilitário comum numa tarefa futura.
- Observação (não é achado): os testes rodam em SQLite (`backend/phpunit.xml:26`) e produção é MySQL 8 (`docker-compose.prod.yml:110`); a subconsulta escalar correlacionada com tabela derivada é SQL padrão aceito pelo MySQL 8. O índice em `client_whatsapp` segue decisão do dono (R11), conforme a ressalva do G7.

## Achados

CRITICAL: nenhum.
IMPORTANTE: nenhum.
MENOR: nenhum.

## Veredito

APROVADA.
