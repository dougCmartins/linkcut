# Revisão independente: T9 (`POST schedule/appointments/series`)

Data: 19/12. Revisor em contexto novo (G5, G6, G10). Fontes: `03-tarefas.md` (cabeçalho, linhas 1-10; P6, linhas 42-43; seção "## T9.", linhas 295-320), `02-spec.md` (4.6, linhas 123-133; AC38, linha 114; seção 5, linhas 192, 198, 210, 212, 215; R7, linha 240), `.cursor/rules/02-backend.md`, `.cursor/rules/laravel-backend.md`, `git status --short` e `git diff` não commitado (4 arquivos alterados + pasta nova `backend/src/Domain/Orchestrator/AppointmentSeries/`, todos na lista da tarefa).

Os testes não foram rodados por este revisor (Bash restrito a git/ls/grep). Evidência de execução é a saída recebida do verificador: `vendor/bin/pint --test` passou; `php artisan test` com 0 falhas ("31 passed (3888 assertions)", 723 warnings de phpdotenv); `ArchitectureTest` e `QueryBudgetTest` verdes.

Siglas: `A` = `backend/src/Domain/Orchestrator/AppointmentSeries/Actions/CreateAppointmentSeries.php`; `D` = `.../AppointmentSeries/Data/CreateSeriesData.php`; `T` = `.../AppointmentSeries/Tests/Feature/CreateAppointmentSeriesTest.php`; `S` = `backend/src/Domain/Orchestrator/CreateAppointment/Actions/CreateAppointmentByStaff.php`; `N` = `.../CreateAppointment/Actions/NotifyStaffOfPanelBooking.php`.

## ACs

| AC | Status | Código | Teste que prova |
|---|---|---|---|
| AC44 semanal, 4 ocorrências, mesmo `series_id`, uma `booking_series` | ✅ | `A:89-95`, `A:118-144`, `A:190-198` | `T › test_weekly_series_creates_every_occurrence` (`T:90-122`: 4 datas D..D+21, `series_id`, `confirmed`, staff, serviços, 10:00-10:45, autor, `sole()` da série com `tenant_id` e `client_id`) |
| AC45 quinzenal soma 14 dias | ✅ | `D:66-69` | `T › test_biweekly_series` (`T:124-137`) |
| AC46 `occurrences` fora de 2..12 ou periodicidade inválida: 422, nada gravado | ✅ | `D:44-48` | `T › test_validates_occurrences_and_periodicity` (`T:139-167`, provider com 5 casos; bookings, séries e `Client` = 0) |
| AC47 ocorrência ocupada é pulada e relatada com `date`/`code` | ✅ (ver MENOR 1) | `A:89-95` (`STAFF_NOT_BOOKABLE`), `A:104-111` (`SLOT_UNAVAILABLE`), ordenação `A:149` | `T › test_conflicting_occurrences_are_skipped_and_reported` (`T:169-221`, provider: choque, bloqueio, férias, fim de empréstimo; `assertJsonPath('skipped', [[date, code]])`) |
| AC48 tudo falha: `SLOT_UNAVAILABLE`, nada gravado (P6: nenhum `Client`) | ✅ | `A:112-114` (lança antes de `A:117-125`) | `T › test_series_where_everything_fails_creates_nothing` (`T:223-258`: 409 `SLOT_UNAVAILABLE`, bookings inalterados, séries 0, `Client` 0, sem push) |
| AC49 além de `booking_window_days` | ✅ | `A:105` (`StaffSlotCheck` sem janela) | `T › test_series_goes_beyond_the_public_window` (`T:260-276`, janela 7, 12 criadas até 2027-01-06) |
| AC50 barbeiro: própria 201, colega 403 `BOOKING_FORBIDDEN` | ✅ | `A:166-175` | `T › test_barber_series_only_on_own_agenda` (`T:278-296`; colega sem nenhuma linha, uma série só) |
| AC51 um push resumo, sem e-mail | ✅ | `A:156`, `N:44-61`, `backend/lang/pt_BR/notification.php` (`panel_series`) | `T › test_series_sends_one_summary_push_and_no_emails` (`T:298-324`: `SendPushToUsers` 1 vez, só o barbeiro, "4 horários", tag da série; `Notification::assertNothingSent`, que é o canal do e-mail, cf. `CreateAppointmentByStaffTest.php:591`) |
| AC52 ocorrência se comporta como agendamento comum | ✅ | linhas normais via `CreateBookingRequest` (`A:127-144`) | `T › test_series_occurrence_behaves_like_a_normal_booking` (`T:326-354`: concluir, reatribuir, cliente cancela) |
| AC53 transação + lock da unidade; exceção no meio desfaz tudo | ✅ | `A:101-147` (`DB::transaction`), lock `A:102` antes da checagem `A:104-111` e de todas as escritas (`Client` `A:117`, `booking_series` `A:118`, bookings `A:127`) | `T › test_series_is_atomic` (`T:356-378`: falha na 3ª inserção; bookings, séries e `Client` = 0; sem push) |
| AC38 `fit_in` na série: 422 | ✅ | `D:61` (`sometimes`, `declined`) | `T › test_fit_in_series_is_refused` (`T:380-393`) |
| AC15 (parte) rota sem login: 401 | ✅ | `Routes/api.php:7` (`auth:api`, `tenant`) | `T › test_requires_authentication` (`T:395-405`) e `CreateAppointmentByStaffTest › test_routes_require_authentication` (provider, `CreateAppointmentByStaffTest.php:392`) |
| AC-T9a staff/serviço de outra unidade: 404 `STAFF_NOT_FOUND`/`SERVICE_NOT_FOUND`, nada gravado | ✅ | `A:70` (`FindStaffById` tenant-scoped), `A:75-80` | `T › test_series_never_uses_staff_or_service_of_another_tenant` (`T:407-426`) |

Contagem: 13 ✅ / 0 ❌.

## Conferências

- Ordem das recusas da T3 antes de qualquer escrita: autorização `A:67`, profissional `A:70`, data passada `A:71-73`, serviço `A:75-80`, cobertura `A:82-84`; `fit_in` recusado antes, na validação (`D:61`). Igual a `S:68-88`. A única diferença (`FindStaffById` sem `bookableOn` em `A:70`) é a exigida pelo AC47 (fim de empréstimo vira ocorrência pulada).
- P6: `Client` só em `A:117`, depois de `A:112-114`, dentro da transação; teste `T:256` e `T:376`.
- Isolamento: `BookingSeries` usa `BelongsToTenant` (`backend/src/Domain/Schedule/Models/BookingSeries.php:13`) e o teste confere `tenant_id` (`T:118`); staff e serviço de outra unidade cobertos (`T:407-426`). Não há id de série de entrada nesta rota.
- Privacidade 0004: barbeiro não age no colega (`T:288-293`), sem escrita.
- Log sem dado pessoal: `A:150-155` só ids e contagens.
- Envelope: erros saem do handler global (`code` em `T:253`, `T:292`, `T:421-422`); sucesso é o Data com 201 (`Controllers/AppointmentSeriesController.php:15`), mesmo padrão de `CreateAppointmentController.php:211-214`.
- `NotifyStaffOfPanelBooking`: no avulso `series_id` é nulo, então chave `notification.panel_booking` e tag `panel-booking-{id}` iguais a antes (`N:44-45`, `N:59`); `trans_choice` numa linha sem `|` devolve a própria linha e as substituições são feitas depois da escolha, então o texto do avulso não muda. Testes do avulso (AC26-AC29) seguem verdes pela saída do verificador.
- i18n: o texto do push está em `backend/lang/pt_BR/notification.php`; nada solto.
- Rota autenticada (não pública): throttle não exigido; cache não afetado (só leitura de `ShowBookingOptions`).
- Medição R7 (tempo e consultas de 12 ocorrências dentro do lock): não verificado, nenhum relatório recebido; `QueryBudgetTest` não cobre a série (`grep` em `backend/tests/Feature/QueryBudgetTest.php` não acha a rota).

## Achados

CRITICAL: nenhum.

IMPORTANTE 1. `A:118-125`. O Orchestrator grava o model de outro domínio direto: `BookingSeries::query()->create([...])`. Regra: "Não acessa model de domínio: só chama a Action de cada um" (`.cursor/rules/laravel-backend.md:8`, checklist `:652`; `.cursor/rules/02-backend.md:12`). O `ArchitectureTest` não pega porque libera qualquer import no Orchestrator (`backend/tests/Feature/ArchitectureTest.php:29`), e há precedente de desvio (`Orchestrator/Organization/Actions/CreateUnit.php:73,82`), mas no mesmo fluxo a linha do agendamento já é gravada pela Action do domínio (`CreateBookingRequest`, `A:127`). Deveria: Action `Domain\Schedule\Actions\CreateBookingSeries` (com Data de entrada, devolvendo o id) chamada em `A:118`, dentro da mesma transação. Exige acrescentar o arquivo à lista da T9 (extração mínima registrada, como o plano admite em `03-tarefas.md:317`). O lock `Tenant::lockForUpdate` em `A:102` não é achado: mesmo padrão aceito na T3 (`S:93`).

MENOR 1. `T:170-178`. O plano pede provider "com os cinco motivos" (`03-tarefas.md:302`); o provider tem quatro (sem "dia fechado"). Numa série semanal/quinzenal todas as ocorrências caem no mesmo dia da semana, então "dia fechado" numa só ocorrência não é construível antes da exceção de jornada (T12); o caso aparece só em `T:228,243-245` (tudo falha). Deveria: registrar o desvio no relatório/status e acrescentar o caso ao provider na T12/T13, quando `HoursForDate` permitir fechar uma data.

MENOR 2. `A:166-175` e `A:75-84` duplicam `S:144-153` e `S:79-88` (autorização do barbeiro e recusas de serviço/cobertura), e `A:127-144` repete o mapeamento de `S:117-134`. O plano pede reuso por composição (`03-tarefas.md:317`) e KISS/SoC (`CLAUDE.md`, regras 2 e 3). Duplicar a checagem de autorização é risco de divergência numa regra de segurança (0004). Aceitável agora, porque o plano proíbe editar `S`; deveria virar uma extração registrada (ex.: Support `PanelBookingGuard` usado pelas duas Actions) antes da T10, que vai precisar da mesma regra para cancelar.

MENOR 3. `A:104-105` e `A:89-95`. Por ocorrência, dentro do lock da unidade, `StaffSlotCheck::forDay` consulta jornada, ocupação e bloqueios (`backend/src/Domain/Orchestrator/PublicBooking/Support/StaffSlotCheck.php:45,55,59`) e, fora do lock, `FindStaffById` consulta o staff com permissões (`backend/src/Domain/Team/Actions/FindStaffById.php:18-20`). A spec previa "uma consulta de ocupação do intervalo da série, `StaffSlotCheck` por data" e "medir no teste" (`02-spec.md:192`, `:215`, `:240`). Com o teto de 12 é limitado (cerca de 3 SELECT + inserts por ocorrência sob o lock), mas a jornada do profissional não muda entre as datas e é relida 12 vezes, e não há medição no teste. Deveria: registrar a medição R7 no relatório da tarefa (pendente com o dono) e, se passar do aceitável, ler jornada/ocupação do intervalo uma vez (pede extensão de `StaffSlotCheck`, fora desta tarefa).

## Veredito

CORRIGIR: só o IMPORTANTE 1, com o acréscimo de `B/Schedule/Actions/CreateBookingSeries.php` à lista da T9. Os MENORES podem ser registrados para depois. Os ACs estão todos provados por teste; atomicidade, P6, isolamento por tenant, autorização do barbeiro, log e envelope estão corretos.

## Ciclo 1 (19/12)

Fontes: `git status --short` (agora também `backend/src/Domain/Schedule/Actions/CreateBookingSeries.php` novo e `backend/src/Domain/Schedule/Tests/Feature/BookingSeriesTest.php` alterado), `git diff` desse teste, a Action nova e `A:102-147`. Testes não rodados por este revisor. Evidência: saída do verificador (`pint --test` passou; `php artisan test` "31 passed (3894 assertions)", 0 failed; filtro ArchitectureTest|QueryBudgetTest|CreateAppointmentSeriesTest|CreateAppointmentByStaffTest|BookingSeriesTest|PublicBooking com 0 failed).

| Achado | Situação | Evidência |
|---|---|---|
| IMPORTANTE 1 (Orchestrator gravando `BookingSeries`) | **Resolvido** | `A` não importa mais `Models\BookingSeries` (o `grep` só acha `Actions\CreateBookingSeries` em `A:21,57,119`). A gravação passou para `Schedule/Actions/CreateBookingSeries.php:13-25` e é chamada em `A:119-126`, dentro da mesma `DB::transaction`, depois do lock (`A:103`) e da checagem (`A:105-115`) e antes das linhas (`A:128-145`). P6 e AC48 seguem iguais: a série só nasce depois de `A:113-115`. Teste AAA: `BookingSeriesTest › test_create_booking_series_saves_the_group_in_the_current_tenant` (`tenant_id` do tenant atual, campos gravados); o mesmo arquivo já prova que outro tenant não vê a série (`test_series_of_another_tenant_is_invisible`). AC53 segue provado por `T › test_series_is_atomic` (verde na saída do verificador). |
| MENOR 1 | Desvio a registrar no plano (orquestrador) | Não verificado neste ciclo. |
| MENOR 2 e 3 | Pendências da T10/T17 (orquestrador registra) | Não verificado neste ciclo. |

Achado novo:

MENOR 4. `backend/src/Domain/Schedule/Actions/CreateBookingSeries.php:13`. A Action recebe seis escalares (`int $staffId, ?int $clientId, ?int $createdByUserId, string $periodicity, int $occurrences, string $startsOn`) e devolve `int`. A regra pede DTOs entre camadas (`CLAUDE.md`, regra 3) e a Action irmã recebe Data (`CreateBookingRequest` com `NewBookingRequestData`, `A:128`). Os argumentos nomeados em `A:119-126` reduzem o risco de troca, e já existem Actions do Schedule com escalar (`ReassignBookingRequest.php:29`, `int $staffId`), então não bloqueia. Deveria: `NewBookingSeriesData` em `B/Schedule/Data/` quando a T10 mexer na série.

Contagem de ACs: 13 ✅ / 0 ❌ (sem mudança).

Achados abertos: CRITICAL 0, IMPORTANTE 0, MENOR 4 (1 a 3 registrados como pendência ou desvio; 4 novo).

### Veredito do ciclo 1

APROVADA.
