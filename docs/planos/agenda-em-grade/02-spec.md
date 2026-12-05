# Agenda em grade — spec
Status: rascunho   Data: 2026-12-05

Prazo do projeto: 2027-02-05. Este módulo: ~8 dias. Mobile primeiro (375 px).
Convenção: `arquivo:linha` é relativo à raiz do repositório linkcut. "Não verificado" = não conferi no código.

## 1. Problema e público
Problema: a barbearia com equipe não vê o dia em grade. Hoje a agenda é uma lista de cartões do dia, com filtro por um barbeiro por vez (`frontend/src/Domain/Schedule/useAgendaTeam.ts:37,47`); o bloqueio de horário é só por formulário na tela da equipe (`frontend/src/Domain/Team/StaffBlocksSection.vue:66-110`) e só a dona acessa (`backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:101-108`); a lista de hoje só marca concluído e cancelado (`frontend/src/Dashboard/TodayAgendaCard.vue:48,52`); só o cliente cancela (`backend/src/Domain/Schedule/Routes/api.php:8-10`, `backend/src/Domain/Orchestrator/ClientAppointments/Routes/api.php:15`).

Público:
- Dona (`role = owner`): vê todos os profissionais ativos da unidade, lado a lado.
- Barbeiro (`role = barber`): vê a própria coluna (e a dos colegas só se a dona liberar, ver D5).

Resultado esperado: uma tela de agenda do dia em grade por horário, profissionais em colunas, cores por status, coluna cinza quando o profissional não trabalha no dia, clique no horário livre para bloquear, clique no bloqueio para desbloquear, e a dona (ou o barbeiro dono do atendimento) cancelar um agendamento.

## 2. Concorrência (resumo de 01-concorrencia.md)
Fonte de todas as linhas: `docs/planos/agenda-em-grade/01-concorrencia.md` (recorte de `../concorrencia/00-catalogo.md`, conferido em 2026-12-05). Não li o catálogo completo.

| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza, F01 bloqueio rápido | Marca "Bloquear horário", clica num horário ou arrasta sobre vários | Arrastar bloqueia vários horários de uma vez | Modo "bloquear" é uma opção que precisa ser desmarcada para voltar ao normal | "Como bloquear e desbloquear….pdf", p.1-2 |
| F04 desbloquear | Clica no bloqueio na agenda e escolhe "Desbloquear" | Desfaz no mesmo lugar | Não verificado | idem, p.4 |
| F06 dia sem horário | Coluna cinza/preta, não permite agendar | Explica a causa ("não tem horário de trabalho configurado para esse dia da semana") | Não verificado | "A agenda está aparecendo toda cinza….pdf", p.1 |
| F07 vários profissionais | "Profissionais selecionados" lado a lado | Não verificado (citada de passagem) | Não verificado | idem, p.1 |
| F10 cores | Artigo sobre o significado das cores dos agendamentos | Não verificado (citada de passagem) | Não verificado | idem, p.6 |
| F12 cancelar | Artigo "Como faço para cancelar um agendamento? E uma comanda?" | Não verificado (citada de passagem) | Não verificado | "Como reabrir uma comanda….pdf", p.4 |

Diferencial do linkcut: grade pensada para 375 px (colunas com rolagem horizontal e eixo de horas fixo), explica sozinha por que uma coluna está cinza (fechado, intervalo) e reaproveita o horário, o intervalo e os bloqueios por barbeiro que já existem. O barbeiro cancela só o que é dele, a dona cancela qualquer um.

## 3. Escopo

### O que já existe e será reaproveitado (não recriar)
- Horário por barbeiro com intervalo: `ListStaffBusinessHours` e `StaffBusinessHourData::breakRanges()` (usados em `backend/src/Domain/Orchestrator/CompleteAppointment/Actions/ReassignAppointment.php:34,60,68`).
- Bloqueios: criar `POST team/staff/{id}/blocks` e apagar `DELETE team/staff/{id}/blocks/{blockId}` (`backend/src/Domain/Orchestrator/StaffSchedule/Routes/api.php:13-15`); corpo `starts_at`/`ends_at` `Y-m-d H:i`, `recurrence`, `weekdays`, `note` (`backend/src/Domain/Team/Data/CreateStaffTimeBlockData.php:23-33`); front já monta esse corpo (`frontend/src/Domain/Team/StaffBlocksSection.vue:49-55`) e tem `staffSchedule.api.ts`/`store`.
- Expansão do bloqueio semanal por dia: `backend/src/Domain/Team/Actions/ListStaffBlockRangesForDate.php:17-62` (devolve só faixas, sem `id`: ver R1).
- Cancelar: `CancelBookingRequest` aceita pendente ou confirmado (`backend/src/Domain/Schedule/Actions/CancelBookingRequest.php:17-24`, `backend/src/Domain/Schedule/Enums/BookingStatus.php:21-24`); horário cancelado volta a ficar livre (`BookingStatus::blocking()` não inclui `Cancelled`, `BookingStatus.php:27-30`).
- Regra "dona qualquer um; barbeiro só o próprio": `CompleteAppointment::assertCanManage` (`backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101`).
- Relógio da unidade: `TenantClock` (`backend/src/Domain/Schedule/Actions/ShowTodayAgenda.php:16,22`).
- Frontend: `useTeamStore`, `useAuthStore`, `useApiErrors`, `BaseButton`, `TextField`, padrão de sheet de `ReassignSheet.vue` (`frontend/src/Domain/Schedule/ReassignSheet.vue:47-50`), `useQueryOverlay` (citado em `docs/decisoes/0002-filiais-e-equipe-telas.md:68`), tokens `surface/raised/ink/muted/line/accent/danger/success` (`frontend/src/styles/core.css:55-64`).

### MVP
1. Endpoint de leitura `GET schedule/grid?date=YYYY-MM-DD` (data opcional; padrão = hoje da unidade) que devolve, por profissional ativo visível, o horário do dia (aberto/fechado, início, fim, intervalo), os bloqueios do dia (com `id` e se é semanal) e os agendamentos do dia (pendente, confirmado, concluído, cancelado; sem rejeitado; sem preço).
2. Endpoint `POST schedule/requests/{id}/cancel` para a dona (qualquer atendimento) e o barbeiro (só o próprio), só pendente ou confirmado.
3. Tela `/painel/agenda`: grade do dia, eixo de horas fixo à esquerda, uma coluna por profissional lado a lado (rolagem horizontal no celular), navegação dia anterior / hoje / próximo.
4. Cores e rótulo por status (pendente, confirmado, concluído, cancelado), bloqueio e intervalo com visual próprio; coluna cinza com texto quando o dia está fechado (F06).
5. Dona: toque num horário livre abre a folha "Bloquear horário" (início e fim editáveis, observação) e cria o bloqueio com o endpoint já existente; toque no bloqueio abre "Desbloquear" (apaga o bloqueio; aviso se for semanal).
6. Dona e barbeiro (o próprio atendimento): toque no atendimento abre a folha com os dados e "Cancelar agendamento" com confirmação.
7. Estados vazio, carregando (esqueleto com altura final), erro com "tentar de novo".

### Fora do MVP
- Arrastar para bloquear vários horários de uma vez (ver D3).
- Visão de semana (ver D4); no MVP é só o dia.
- Bloqueio e desbloqueio feitos pelo barbeiro (depende de D1; exige permissão nova).
- Bloqueio recorrente pela grade (continua pelo formulário em `StaffBlocksSection`); desbloquear só uma ocorrência de bloqueio semanal.
- Concluir, reabrir, aceitar/recusar e "passar para outro barbeiro" dentro da grade (continuam nos cartões da dashboard; o `ReassignSheet` pode ser ligado depois).
- Criar agendamento pela grade (encaixe manual): não verificado se o produto aceita agendamento criado pela dona; fora de escopo.
- Registrar quem cancelou (cliente x equipe): hoje só existe o status `cancelled` (`BookingStatus.php:18`); precisaria de coluna nova.
- Atualização em tempo real (polling/push) da grade; a grade recarrega ao abrir, ao trocar o dia, ao voltar para a aba e depois de cada ação.
- Zoom/densidade configurável da grade; passo de 15 min na grade (o passo da grade é 30 min; o horário do bloqueio pode ser editado de 15 em 15 min, como o formulário atual, `StaffBlocksSection.vue:96-97`).

## 4. Critérios de aceite
Backend (testes em `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php` e `.../CancelAppointment/Tests/Feature/CancelAppointmentTest.php`, PHPUnit, AAA):

- AC1: Dado uma unidade com 2 barbeiros ativos e 1 inativo, quando a dona chama `GET schedule/grid?date=D`, então recebe 2 colunas (uma por barbeiro ativo), cada uma com `staff_id`, `staff_name`, `is_open`, `opens_at`, `closes_at`, `break_starts_at`, `break_ends_at`, `appointments` e `blocks`. Teste: `test_owner_gets_one_column_per_active_staff`.
- AC2: Dado que `date` não foi enviada, quando a dona chama o endpoint, então a data usada é o "hoje" da unidade (`TenantClock`), não o do servidor. Teste: `test_missing_date_defaults_to_the_unit_today` (relógio fixado perto da virada do dia, unidade em fuso diferente do app).
- AC3: Dado agendamentos do dia nos 5 status, quando a grade é lida, então vêm pendente, confirmado, concluído e cancelado, cada um com `status`, e o rejeitado não vem. Teste: `test_grid_lists_every_status_but_rejected`.
- AC4: Dado `date` inválida (`2026-13-40`, texto), quando chamado, então 422 e nada é lido. Teste: `test_invalid_date_is_rejected`.
- AC5: Dado um barbeiro com `see_unit_agenda = false`, quando chama a grade, então recebe só a coluna do próprio `staff_id`. Teste: `test_barber_without_unit_agenda_permission_gets_only_own_column`.
- AC6 (só se D5 = B): Dado um barbeiro com `see_unit_agenda = true`, quando chama a grade, então recebe todas as colunas e `client_whatsapp` só nos atendimentos dele (nulo nos dos colegas). Teste: `test_barber_with_unit_agenda_permission_sees_all_columns_but_not_colleagues_contacts`.
- AC7: Dado dados de outra unidade (tenant), quando a grade é lida, então nada dela aparece (agendamentos, bloqueios, barbeiros). Teste de isolamento: `test_grid_never_returns_another_tenant_data`.
- AC8: Dado um barbeiro com o dia da semana fechado, quando a grade é lida, então a coluna vem com `is_open = false`; dado um bloqueio semanal naquele dia da semana, então ele vem em `blocks` com `id`, `starts_at`, `ends_at` do dia e `recurring = true`; dado um bloqueio único de outro dia, então não vem. Testes: `test_closed_weekday_is_flagged`, `test_weekly_block_is_expanded_for_the_requested_day`.
- AC9: Dado um barbeiro com intervalo 12:00-13:00, quando a grade é lida, então a coluna traz `break_starts_at = 12:00` e `break_ends_at = 13:00`. Teste: `test_break_is_returned`.
- AC10: A resposta de um atendimento não contém `price_in_cents` nem custo. Teste: `test_grid_appointments_have_no_money_fields`.
- AC11: O número de consultas ao banco é igual com 1 e com 5 barbeiros (sem N+1). Teste em `QueryBudgetTest` (`backend/tests/Feature/QueryBudgetTest.php`): `test_agenda_grid_query_count_is_constant_by_staff`.
- AC12: Dado atendimento pendente ou confirmado, quando a dona chama `POST schedule/requests/{id}/cancel` para o atendimento de qualquer barbeiro, então 200, status `cancelled`, e o horário volta a aparecer em `GET public/{slug}/availability`. Teste: `test_owner_cancels_any_appointment_and_the_time_is_free_again`.
- AC13: Dado um barbeiro, quando cancela atendimento próprio (pendente/confirmado), então 200 e `cancelled`; quando cancela o de outro barbeiro, então 403 `BookingForbiddenException` e o status não muda. Testes: `test_barber_cancels_own_appointment`, `test_barber_cannot_cancel_a_colleagues_appointment`.
- AC14: Dado atendimento concluído, rejeitado ou já cancelado, quando se tenta cancelar, então erro `InvalidStatusTransitionException` e o status não muda. Teste: `test_only_pending_or_confirmed_can_be_cancelled`.
- AC15: Dado id de atendimento de outra unidade ou inexistente, quando se cancela, então `BookingRequestNotFoundException` e nada muda. Teste: `test_cancel_of_another_tenant_booking_is_not_found`.
- AC16: Rotas sem login respondem 401 (`auth:api`, `tenant`). Teste: `test_grid_and_cancel_require_authentication`.

Frontend (Vitest, AAA, em `frontend/src/Domain/Schedule/__tests__/`):

- AC17: Dado a resposta com 3 colunas e atendimentos, quando `/painel/agenda` abre, então há 1 eixo de horas, 3 cabeçalhos com o nome do barbeiro e cada atendimento aparece na linha do seu horário, com altura proporcional à duração. Teste: `AgendaGrid.test.ts` (estrutura) e `AgendaGridView.test.ts` (carga).
- AC18: Dado atendimentos pendente, confirmado, concluído e cancelado, quando renderizados, então cada um tem classe de cor distinta e rótulo de texto do status (a cor nunca é a única pista). Teste: `AgendaEvent.test.ts`.
- AC19: Dado coluna com `is_open = false`, quando renderizada, então fica cinza com o texto "Sem horário de trabalho neste dia" e tocar nela não abre folha nenhuma; o mesmo vale para o que está fora de `opens_at`-`closes_at` e para o intervalo (rótulo "Intervalo"). Teste: `AgendaGrid.test.ts`.
- AC20: Dado a dona e um horário livre, quando toca nele, então abre a folha "Bloquear horário" com início = horário tocado e fim = início + 30 min; ao salvar envia `POST team/staff/{staffId}/blocks` com `starts_at`/`ends_at` em `YYYY-MM-DD HH:mm`, `recurrence: null`, `weekdays: null`, `note`, e a grade recarrega mostrando o bloqueio. Fim anterior ou igual ao início mostra erro e não envia. Teste: `AgendaActionSheet.test.ts`, `AgendaGridView.test.ts`.
- AC21: Dado a dona e um bloqueio, quando toca nele, então a folha mostra o intervalo e "Desbloquear"; ao confirmar envia `DELETE team/staff/{staffId}/blocks/{id}` e o bloqueio some; se for semanal, a folha avisa que desbloquear remove todas as semanas. Teste: `AgendaActionSheet.test.ts`.
- AC22: Dado um barbeiro (e D1 = A), quando toca num horário livre ou num bloqueio, então nada abre (sem opção de bloquear/desbloquear). Teste: `AgendaGridView.test.ts` com `role = barber`.
- AC23: Dado um atendimento pendente ou confirmado que o usuário pode cancelar, quando toca nele, então a folha mostra cliente, serviço, horário e status e o botão "Cancelar agendamento"; o primeiro toque pede confirmação, o segundo envia `POST schedule/requests/{id}/cancel`, o atendimento passa a "cancelado" sem recarregar a página e o horário fica livre para bloquear. Concluído ou cancelado não mostram o botão. Teste: `AgendaActionSheet.test.ts`.
- AC24: Dado erro da API ao cancelar/bloquear/desbloquear, então a folha continua aberta com a mensagem `t('errors.api.' + messageKey)` e nada muda na grade. Teste: `AgendaGridView.test.ts`.
- AC25: Dado os botões "Dia anterior", "Hoje", "Próximo dia", quando tocados, então a grade pede `schedule/grid?date=` com a data certa (sem `new Date(string)`, usando `utils/date`) e mostra o esqueleto com a altura final enquanto carrega. Teste: `AgendaDayNav.test.ts`, `AgendaGridView.test.ts`.
- AC26: Dado falha na carga, então aparece o erro com "Tentar de novo" (e a grade anterior não é apagada se já havia dados); dado resposta sem colunas, então aparece o vazio explicando o motivo. Teste: `AgendaGridView.test.ts`.
- AC27: Dado a dashboard, então há um link "Ver agenda em grade" para `/painel/agenda` e os testes atuais de `DashboardView` passam sem alteração. Teste: `DashboardView` (existente) + 1 caso novo.
- AC28: Em 375 px o eixo de horas e o cabeçalho ficam fixos na rolagem, cada coluna tem largura mínima de 140 px, cada linha de 30 min tem pelo menos 44 px de altura (alvo de toque) e a página não rola na horizontal fora da grade. Verificação: captura em 375 px na PR + teste que confere as classes/estilos de largura e altura mínimas (a rolagem real não é verificável em Vitest/jsdom).
- AC29: Todo texto da tela está em `frontend/src/i18n/pt-BR.ts` (grupo `agendaGrid.*`); `npm run typecheck`, `npx vitest run`, `npm run build` passam.

## 5. Backend (Laravel, padrão de base-linkcut.md)
- Domínio/pasta: leitura e cancelamento cruzam `Schedule` e `Team`, então ficam em `backend/src/Domain/Orchestrator/` (domínio não importa domínio). Pastas novas: `Orchestrator/AgendaGrid/{Actions,Data,Controllers,Routes,Tests}` e `Orchestrator/CancelAppointment/{Actions,Controllers,Routes,Tests}`. Dentro de `Schedule` e `Team` entram só ações pequenas de leitura em lote. Confirmar no R1 como os `Routes/api.php` do Orchestrator são carregados (os existentes seguem `Orchestrator/CompleteAppointment/Routes/api.php:8`).
- Actions:
  - `Orchestrator\AgendaGrid\Actions\ShowAgendaGrid`: `AgendaGridQueryData` → `AgendaGridData`. Resolve a data (padrão `TenantClock`), escolhe as colunas visíveis (dona: `ListActiveStaff`; barbeiro: `FindStaffByUser`, como em `CompleteAppointment.php:97`; com `see_unit_agenda`, ver D5, usa `FindStaffPermissionsForUser`, `backend/src/Domain/Team/Actions/FindStaffPermissionsForUser.php:26`), monta cada coluna.
  - `Schedule\Actions\ListBookingRequestsForDate`: `date` (+ lista de `staff_id`) → coleção de agendamentos do dia, sem rejeitado (hoje `ShowTodayAgenda` só lê hoje e três status, `ShowTodayAgenda.php:21-25`, e `ListBookingRequests` não filtra por barbeiro, `ListBookingRequests.php:24-29`; por isso não dá para reaproveitar).
  - `Team\Actions\ListStaffDayScheduleForStaff` (nome provisório): `staff_ids[]` + `date` → horário do dia e bloqueios do dia com `id`, em 2 consultas independentes da quantidade de barbeiros. Reaproveita a lógica de `ListStaffBlockRangesForDate.php:17-62` (extrair o cálculo da faixa para uma classe pura usada pelas duas; sem mudar o comportamento da disponibilidade). Necessário porque `ListStaffBusinessHours` e `ListStaffBlockRangesForDate` recebem um barbeiro por vez (`ReassignAppointment.php:60,68`) e fariam N consultas (AC11).
  - `Orchestrator\CancelAppointment\Actions\CancelAppointmentByStaff`: `BookingRequestIdData` → `BookingRequestData`. Carrega o `BookingRequest` (`BookingRequestNotFoundException` se não achar), confere dona ou próprio barbeiro (mesmo critério de `CompleteAppointment.php:87-101`, `BookingForbiddenException`), chama `CancelBookingRequest->handle($id, $booking->status)` (`CancelBookingRequest.php:17`). Aviso ao cliente: ver D2.
- Data (Spatie):
  - `AgendaGridQueryData`: `date` opcional, `Nullable, DateFormat('Y-m-d')`.
  - `AgendaGridData`: `date`, `columns: DataCollection<AgendaColumnData>`.
  - `AgendaColumnData`: `staff_id`, `staff_name`, `is_open` (bool), `opens_at`, `closes_at`, `break_starts_at`, `break_ends_at` (strings `HH:mm` ou nulas), `appointments: AgendaAppointmentData[]`, `blocks: AgendaBlockData[]`.
  - `AgendaAppointmentData`: `id`, `staff_id`, `client_name`, `client_whatsapp` (conforme D5/D2), `service_name`, `starts_at`, `ends_at`, `status` (enum `BookingStatus`). Sem preço, sem custo (AC10).
  - `AgendaBlockData`: `id`, `starts_at`, `ends_at` (`HH:mm` do dia), `note`, `recurring` (bool).
- Models/migrations: nenhuma migração no MVP. Tabelas usadas: `booking_requests`, `staff_business_hours`, `staff_time_blocks`, `staff`, `staff_permissions`. Índice em `booking_requests(tenant_id, date, staff_id)`: não verificado se existe; conferir no R1 e criar migração só se faltar (nesse caso é a única migração do módulo).
- Rotas/API (ambas `auth:api` + `tenant`; sucesso = o próprio Data, sem envelope; erro pelo envelope de `backend/bootstrap/app.php`):
  - `GET schedule/grid?date=` → `AgendaGridData`.
  - `POST schedule/requests/{id}/cancel` (`whereNumber('id')`) → `BookingRequestData`.
  - Bloquear/desbloquear: sem rota nova; usa `POST team/staff/{id}/blocks` e `DELETE team/staff/{id}/blocks/{blockId}` (dona).
  - Controller fino: `return $action->handle($data)`, como em `CompleteAppointmentController.php:18-34`.
- Jobs/eventos/filas: nenhum no MVP (D2 opção B criaria um e-mail).
- Testes: ver ACs 1-16. `ArchitectureTest` e `QueryBudgetTest` obrigatórios; `vendor/bin/pint --test`, `php artisan test`.

## 6. Frontend (Vue)
- Telas/rotas: nova rota `/painel/agenda`, `name: 'agenda-grid'`, `meta: { requiresAuth: true }` (os dois papéis; molde: `frontend/src/router.ts:50-55`). Arquivos: `frontend/src/Domain/Schedule/AgendaGridView.vue`, `agendaGrid.api.ts`, `agendaGrid.store.ts`, `agendaGrid.model.ts` (`snake_case` ↔ `camelCase` na camada api, como `staffSchedule.api.ts`), `useAgendaGridLayout.ts` (cálculo puro de posição/altura/intervalo visível). Link de entrada na agenda de hoje da `DashboardView` (não li a view; confirmar o ponto exato no R3).
- Janela de horas da grade: do menor `opens_at` ao maior `closes_at` entre as colunas, ampliada para conter qualquer atendimento/bloqueio fora disso; sem colunas abertas, usa o intervalo dos atendimentos; se não houver nada, 08:00-18:00 (padrão só visual).
- Componentes do DS reutilizados: `BaseButton`, `TextField` (início/fim/nota/data), `BaseCard`, `AvatarImage` (cabeçalho da coluna, opcional), `useQueryOverlay`, `useApiErrors`, tokens `success/accent/danger/muted/raised/line`. Não há token de "aviso" verificado em `core.css:55-64`: pendente usa borda tracejada na cor `accent` (ver nota de cores abaixo).
- Componentes novos (passam por `linkcut-evoluir-design-system` antes de construir):
  1. `components/ui/AgendaGrid.vue`: componente genérico de grade. Props: `columns` (id, título, estado do dia, faixas fechadas/intervalo), `events` por coluna, `startMinute`, `endMinute`, `slotMinutes = 30`. Eixo de horas e cabeçalho fixos (sticky), colunas com largura mínima 140 px e rolagem horizontal com snap, linha de 30 min com no mínimo 44 px. Emite `slot-select { columnId, time }` e `event-select { eventId, kind }`. Sem regra de negócio. É o componente mais novo e mais arriscado.
  2. `components/ui/AgendaEvent.vue`: bloco posicionado, variantes `appointment` (por status), `block`, `closed`, `break`. Mostra rótulo de texto do status além da cor.
  3. `Domain/Schedule/AgendaDayNav.vue`: dia anterior / hoje / próximo + data.
  4. `Domain/Schedule/AgendaActionSheet.vue`: folha inferior (mesmo padrão de `ReassignSheet.vue:47-50`: fundo escuro, Esc fecha, foco no diálogo) com três modos: bloquear, desbloquear, atendimento (detalhe + cancelar). Fecha com "voltar" do celular via `useQueryOverlay`.
  5. Legenda de cores (pequena, dentro da view ou do `AgendaGrid`): decidir no passe do DS se vira componente.
- Cores (F10), sempre com rótulo de texto: confirmado = `accent`; concluído = `success`; cancelado = `muted` com texto riscado; pendente = `accent` com borda tracejada e rótulo "Aguardando"; bloqueio = `raised` com listras; intervalo = `raised` com rótulo "Intervalo"; fechado = cinza (`line`/`raised`) com texto. Contraste mínimo AA em tema claro e escuro (conferir no passe do DS).
- Estados: vazio (sem colunas para o usuário, ex.: barbeiro sem registro de equipe: texto explicando), carregando (esqueleto com a altura final da grade, sem pular layout), erro (mensagem + "Tentar de novo", mantendo a grade anterior se houver), sucesso (grade). Dentro da folha: enviando (botão desabilitado) e erro por `errors.api.*`.
- Textos: `frontend/src/i18n/pt-BR.ts`, grupo `agendaGrid.*`; códigos de erro novos, se houver, em `errors.api.*`.
- Testes: ver ACs 17-29. Arquivos: `AgendaGrid.test.ts`, `AgendaEvent.test.ts`, `AgendaDayNav.test.ts`, `AgendaActionSheet.test.ts`, `AgendaGridView.test.ts`, `agendaGrid.api.test.ts`, `useAgendaGridLayout.test.ts`.

## 7. Riscos e decisões
Riscos:
- Visibilidade do barbeiro: a decisão 0002 diz que "o barbeiro só vê os próprios atendimentos" (`docs/decisoes/0002-filiais-e-equipe-telas.md:62`), mas as ações de leitura atuais não filtram por barbeiro (`ShowTodayAgenda.php:21-25`, `ListBookingRequests.php:24-29`). O filtro por `see_unit_agenda` foi adiado na 0001/P3 ("flags + UI; dados na P4/P5", `docs/delegacao/2026-11-20-0001-P3.md:35`). Se isso vale também para a dashboard, é uma lacuna existente (não verificado o restante do fluxo); a grade nasce filtrando (AC5) e a dashboard fica como está, mas vale avisar o dono.
- A grade mostra o telefone do cliente (WhatsApp); por isso AC6 limita o contato aos atendimentos do próprio barbeiro.
- N+1: sem a ação em lote do `Team` a grade faria uma consulta por barbeiro (AC11).
- Fuso: `date`/horas são texto no fuso da unidade (`backend/src/Domain/Schedule/Models/BookingRequest.php:12`); o front nunca calcula "hoje" nem usa `new Date(string)`.
- Bloqueio semanal: desbloquear pela grade apaga a série inteira (`DELETE` apaga o bloqueio, `docs/decisoes/0002-filiais-e-equipe-telas.md:148`); o aviso do AC21 é obrigatório.
- Cancelamento pela equipe não tem aviso ao cliente hoje: os tipos de e-mail existentes são recebido, aceito, recusado e lembrete (`backend/src/Domain/Notification/Enums/BookingEmailKind.php:10-13`) e o push de cancelamento existente é para o barbeiro, quando o cliente cancela (`CancelClientAppointment.php:64-80`). O cliente pode aparecer no horário (ver D2).
- Gesto de rolagem horizontal x rolagem vertical x toque no celular: validar em dispositivo real; jsdom não prova isso.
- Cliente cancelado pela equipe e a área do cliente: como a área do cliente trata o status `cancelled` não foi verificado.
- Estimativa: o `AgendaGrid` pode estourar o dia; R3 limita ao essencial (sem arrasto, sem zoom).

### Decisões
[DECIDIR D1] Quem bloqueia/desbloqueia pela grade?
- A) Só a dona (usa as rotas atuais, sem backend novo; combina com a regra "o barbeiro não trava a agenda dele", `docs/decisoes/0002-filiais-e-equipe-telas.md:34`).
- B) Dona e, na própria coluna, o barbeiro com uma chave nova `manage_own_blocks` (desligada por padrão): exige migração em `staff_permissions`, ajuste em `ManageStaffSchedule` (`ManageStaffSchedule.php:101-108`) e tela na `TeamView`; é a pergunta 1 aberta da 0002 (`0002...md:180`). Soma ~1,5 dia.
- Recomendação: A para o MVP, porque a 0002 já decidiu o controle de acesso e deixou B como pergunta aberta sem urgência. O AC22 assume A.

[DECIDIR D2] Cancelar pela equipe avisa o cliente?
- A) Não avisa (nada a construir; o horário só some).
- B) E-mail "cancelado pelo estabelecimento": novo `BookingEmailKind` (`BookingEmailKind.php:10-13`), texto, template e envio por `BookingEmails` (como a recusa em `RejectBooking.php:14-27`); +1 dia.
- C) Depois de cancelar, a folha oferece "Avisar no WhatsApp" (link `wa.me` com mensagem pronta, mesmo recurso do "Lembrar" em `TodayAgendaCard.vue:10,37-43`); sem custo, sem API oficial (que está fora do produto, `base-linkcut.md`); depende de o barbeiro tocar.
- Recomendação: C no MVP (cabe nas restrições do produto e do prazo); B depois. O cliente só fica sabendo se alguém tocar no link. Se escolher C, o AC23 ganha "mostra o botão Avisar no WhatsApp com o telefone e a mensagem" (teste novo) e `client_whatsapp` sai de `AgendaAppointmentData` só para atendimentos que o usuário pode cancelar.

[DECIDIR D3] Arrastar para bloquear vários horários entra no MVP?
- A) Não; toque num horário, edita o fim na folha (MVP).
- B) Sim: arrastar na coluna seleciona um intervalo; no celular, arrasto e rolagem competem pelo gesto (precisa de modo "bloquear" ou toque longo), +2 a 3 dias.
- Recomendação: A. No concorrente o arrasto é feito com o mouse e com o modo "Bloquear horário" ligado (F01, "Como bloquear…", p.1-2); não verificado como é no celular.

[DECIDIR D4] Visão de semana ou só o dia?
- A) Só o dia (MVP; a semana de um barbeiro com 7 colunas não cabe em 375 px).
- B) Dia + semana de um único barbeiro (7 colunas de 1 profissional): reaproveita a grade, mas exige seletor de profissional e a leitura de 7 dias (muda o endpoint para intervalo de datas); +2 dias.
- Recomendação: A; a base do concorrente citada em 01 (F07) fala só de profissionais lado a lado, não de semana. Semana fica para depois.

[DECIDIR D5] O barbeiro vê a coluna dos colegas?
- A) Nunca: só a própria coluna (mais simples; ignora `see_unit_agenda` na grade).
- B) Só com a chave `see_unit_agenda` ligada pela dona (a chave já existe e já é editável na `TeamView`, `frontend/src/Domain/Team/TeamView.vue:135-137`); contato do cliente só nos atendimentos dele (AC6).
- Recomendação: B, porque a chave já existe no produto e hoje não faz efeito em nenhuma tela (não encontrei uso de leitura dela fora do cadastro; `grep` de `see_unit_agenda` só retorna escrita e testes). Se for A, remover o AC6.

[DECIDIR D6] Cancelar atendimento já passado ou de hoje já iniciado?
- A) Sempre que estiver pendente ou confirmado (o AC12-14 assumem isso; a equipe não tem prazo mínimo, ao contrário do cliente: `config('client.cancel_until_hours')`, `CancelClientAppointment.php:59`).
- B) Só de hoje em diante.
- Recomendação: A, para a dona poder limpar um "não compareceu" que ficou como confirmado; não há dado sobre "não compareceu" no sistema (não verificado). O dono pode trocar.

## 8. Rodadas sugeridas
Cada rodada pára ao terminar (nada de passar para a seguinte sem revisão). Detalhe em `03-rodadas.md` quando for pedido.
- R1 (~2 dias) backend leitura: `ListBookingRequestsForDate`, ação em lote do `Team` (extraindo o cálculo do bloqueio), `ShowAgendaGrid`, `AgendaGridData`, rota e controller. ACs 1-11, 16 (a parte da grade). Conferir carga das rotas do Orchestrator e índice de `booking_requests`.
- R2 (~1 dia) backend cancelar: `CancelAppointmentByStaff`, rota `POST schedule/requests/{id}/cancel`, regras de papel. ACs 12-16. Depende de D2 e D6 para o formato final da resposta/mensagem.
- R3 (~2,5 dias) front base: rota, api/store/model, `AgendaGrid`, `AgendaEvent`, `AgendaDayNav`, cores, coluna fechada, estados, link na dashboard, i18n. ACs 17-19, 25-27, 29. Antes: passe do `linkcut-evoluir-design-system` nos componentes novos.
- R4 (~2,5 dias) interações e acabamento: `AgendaActionSheet` (bloquear, desbloquear, cancelar), erros, atualização depois de ações e ao voltar para a aba, verificação em 375 px (capturas), acessibilidade (foco, alvos de 44 px, contraste). ACs 20-24, 28.
Decisões que bloqueiam rodada: D2 e D6 antes da R2; D1 e D5 antes da R1/R4 (mudam AC5-6 e AC22).
