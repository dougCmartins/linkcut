# Revisão independente da T2 (0011, agenda recorrente e encaixe)

Escopo: mudanças não commitadas no working tree (`git status`: `routes/api.php`, `RequestBooking.php`, `QueryBudgetTest.php` modificados; `StaffSlotCheck.php`, `StaffDaySlots.php` e a pasta `Orchestrator/CreateAppointment/` novos). Nenhum teste existente editado.
Gates recebidos: G1 pint ok; G2 phpunit ok (664 testes), `--filter=PublicBooking` 49/212 antes e depois; G7 com ressalva (k6 não rodado, sem stack); G3, G4, G8 n.a. Não executei os gates; a avaliação abaixo vem da leitura do código e dos testes.

## Critérios de aceite

| AC | Resultado | Código | Teste que prova |
|---|---|---|---|
| AC39 (lista pela mesma regra do público + `is_open`) | ✅ | `ListPanelFreeTimes.php:43-49`, `StaffSlotCheck.php:32-76` | `PanelFreeTimesTest.php:35` › `test_returns_the_free_times_of_the_day` (agendamento das 10:00 some, 09:00/11:00 ficam, `is_open` true); `:147` › `test_respects_the_weekdays_of_the_service` (`available_weekdays`) |
| AC40 (coincide com `GET public/{slug}/availability`) | ✅ | mesma classe `StaffSlotCheck` | `PanelFreeTimesTest.php:56` › `test_matches_the_public_availability` (`assertSame` entre painel e público, lista não vazia) |
| AC41 (dia fechado: `times = []`, `is_open = false`) | ✅ | `StaffSlotCheck.php:72` | `PanelFreeTimesTest.php:75` › `test_closed_day_has_no_times` (domingo) |
| AC42 (barbeiro em outro profissional 403 `BOOKING_FORBIDDEN`; outra unidade 404) | ✅ | `ListPanelFreeTimes.php:38-39,53-67` | `PanelFreeTimesTest.php:89` › `test_scope_and_tenant` (colega 403 com código, dona da unidade 403, próprio 200, outra unidade 404). O 404 só confere o status, não o código (ver MENOR 2) |
| AC43 (nº de consultas igual com 1 e 5 profissionais) | ✅ | rota lê um profissional por vez | `tests/Feature/QueryBudgetTest.php:177-198` › `test_panel_free_times_query_count_is_constant` (`assertSame` entre 1 e 5 profissionais) |
| AC6 base (hoje com hora iniciada é listada) | ✅ | `ListPanelFreeTimes.php:43` (`nowMinutes: null`) | `PanelFreeTimesTest.php:113` › `test_started_times_of_today_are_listed` ("agora" = 10:00, lista 09:00 e 10:00) |
| AC7 base (sem `booking_window_days`) | ✅ | `ListPanelFreeTimes.php` não usa a janela | `PanelFreeTimesTest.php:128` › `test_ignores_the_public_booking_window` (janela 7, consulta 2026-12-18, 09:00 listado) |
| AC15 parte (sem login 401) | ✅ | `Routes/api.php:8` (`auth:api`, `tenant`) | `PanelFreeTimesTest.php:167` › `test_requires_authentication` |
| AC-T2a (regressão da extração) | ✅ | `RequestBooking.php` usa `StaffSlotCheck` | saída recebida: `--filter=PublicBooking` 49 testes/212 asserções antes e depois, sem edição de teste. Confiro no diff que a lógica é equivalente: peso morto removido, `allowsWeekday` falso devolve `closed()` e vira `null` em `candidate` como antes (`RequestBooking.php:161-173`); `is_open=false` com horas existentes dava `times` vazios e `null`, igual |

Resultado: 9 ✅, 0 ❌.

## Revisão do diff (G5, G6, G10)

- Extração: `StaffSlotCheck.php:32-76` reproduz o bloco removido de `RequestBooking.php` (horas do dia, ocupados, bloqueios+intervalo, `StaffAvailability::forDay`). `bookings_of_day` e `occupied` mantêm os valores que `StaffCandidate` e `PickAnyStaff::gapMinutes` usavam. A janela e o corte de "agora" ficaram com o chamador (`RequestBooking.php:157-171`). Sem mudança de comportamento do público que eu consiga ver.
- Fronteiras: o `CreateAppointment` (Orchestrator) importa `PublicBooking\Support` (Orchestrator) e Domains. A `ArchitectureTest.php:29` permite `Orchestrator` importar tudo, e o relatório diz que passou.
- Autorização: busca com tenant primeiro (`ListPanelFreeTimes.php:38`, 404 antes de qualquer 403), dona passa (`:60`), barbeiro só o próprio e do mesmo tenant (`:63-65`), sem usuário ou sem registro de equipe lança 403 (falha fechada, `:57-59,64`). Mesmo critério de `CompleteAppointment.php:87-101`.
- Envelope: controller fino devolve `PanelFreeTimesData` (`CreateAppointmentController.php:13-16`); erros pelo handler padrão com `BOOKING_FORBIDDEN`. Validação por Data (`PanelFreeTimesQueryData.php:19-32`), `service_ids` com máximo de 5 e distintos. Serviço inexistente vira `ValidationException` (`AvailableTimes.php:52,57`).
- Rota: carregada em `routes/api.php:19`, mesmo molde de `CompleteAppointment/Routes/api.php:8`.
- Código em inglês, testes em AAA, comentários explicam o porquê. Sem segredo, sem texto de UI, sem migração, sem cache novo (leitura apenas).
- Consultas: a rota lê um profissional por vez; o teste de orçamento acima prova.

## Achados

| Sev. | Local | O que está | O que deveria (regra) |
|---|---|---|---|
| MENOR | `ListPanelFreeTimes.php:38` | `FindStaffById->handle` é chamado sem `bookableOn`. O público passa a data (`RequestBooking.php:130`), então um barbeiro emprestado cujo empréstimo já acabou nesse dia (`FindStaffById.php:14`, docs/decisoes 0003/0009) é "não encontrado" no público, mas o painel lista os horários dele. Não verifiquei se a T3 impede a criação | AC39 diz "mesma regra do público". Passar `bookableOn: $data->date` ou registrar a decisão. Se a T3 já vai travar, basta anotar na T3 |
| MENOR | `PanelFreeTimesTest.php:104,110` | O 404 de outra unidade só confere o status (`assertNotFound`), não o código `STAFF_NOT_FOUND`/envelope. Também não há teste do caso "barbeiro sem registro de equipe" (falha fechada, `ListPanelFreeTimes.php:64`) | A tarefa pede "falha fechada sem registro de equipe" (`03-tarefas.md`, autorização). Um caso com usuário `Barber` sem `Staff` esperando 403 prova a regra que hoje só está no código |
| MENOR | `QueryBudgetTest.php:185-197` | A medição de 1 profissional roda após uma chamada de aquecimento (`:185`), mas a de 5 profissionais roda após `asOwner` de novo e sem aquecimento próprio. Passou, mas um cache frio pode somar consultas na segunda medição e mascarar crescimento real por profissional | Aquecer a segunda medição também, como as outras do arquivo, ou medir 1 vs 5 com o mesmo profissional já aquecido |

Nenhum achado CRITICAL nem IMPORTANTE.

## Ressalvas

- G7: k6 `loadtest/public.js` não rodado (stack fora), como a tarefa prevê para fechar "com ressalva". Comando a registrar: `loadtest/public.js` contra `docs/performance.md` (p95 21 ms página, 15 ms horários).
- Não executei phpunit, pint nem ArchitectureTest; os resultados são os recebidos.

## Veredito

**APROVADA.** Os 9 ACs têm teste que prova o comportamento, a extração não muda o público (49/212 iguais, diff equivalente) e a autorização falha fechada. Três achados MENOR, nenhum bloqueia.
