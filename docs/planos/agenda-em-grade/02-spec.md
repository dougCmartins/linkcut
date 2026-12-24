# Agenda em grade — spec
Status: aprovada   Data: 2026-12-05

Prazo do projeto: 2027-02-05. Este módulo: ~9 dias (11 tarefas, ver `03-tarefas.md`). Mobile primeiro (375 px).
Convenção: `arquivo:linha` é relativo à raiz do repositório linkcut. "Não verificado" = não conferi no código.

Dependências explícitas de outros módulos:
- 0004 "Privacidade da agenda do barbeiro" (`docs/planos/privacidade-agenda-barbeiro/`, em elaboração em paralelo; a pasta ainda não existe): a regra de backend que filtra a agenda por barbeiro e por `see_unit_agenda` vem de lá. A grade reusa essa regra, não cria outra. Nenhuma leitura de agenda (T2, T3) começa antes da 0004 estar aplicada.
- 0005 "Bloqueios e disponibilidade" (`docs/planos/bloqueios-e-disponibilidade/`): cria a chave `manage_own_blocks` (`02-spec.md:24,103,109` daquele módulo) e a autorização de "dona ou barbeiro autorizado" nas rotas de bloqueio (AC14 daquele módulo, `02-spec.md:61`). O bloqueio pelo barbeiro na grade (T3 campo `can_block`, T9) só começa com a 0005 aplicada.

## 1. Problema e público
Problema: a barbearia com equipe não vê o dia em grade. Hoje a agenda é uma lista de cartões do dia, com filtro por um barbeiro por vez (`frontend/src/Domain/Schedule/useAgendaTeam.ts:37,47`); o bloqueio de horário é só por formulário na tela da equipe (`frontend/src/Domain/Team/StaffBlocksSection.vue:66-110`) e só a dona acessa (`backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:101-108`); a lista de hoje só marca concluído e cancelado (`frontend/src/Dashboard/TodayAgendaCard.vue:48,52`); só o cliente cancela (`backend/src/Domain/Schedule/Routes/api.php:8-10`, `backend/src/Domain/Orchestrator/ClientAppointments/Routes/api.php:15`).

Público:
- Dona (`role = owner`): vê todos os profissionais ativos da unidade, lado a lado; bloqueia e desbloqueia qualquer coluna; cancela qualquer atendimento.
- Barbeiro (`role = barber`): vê a própria coluna; vê a dos colegas só com `see_unit_agenda`; bloqueia/desbloqueia só a própria coluna e só com `manage_own_blocks`; cancela só o próprio atendimento.

Resultado esperado: uma tela de agenda do dia em grade por horário, profissionais em colunas, cores por status, coluna cinza quando o profissional não trabalha no dia, toque no horário livre para bloquear, toque no bloqueio para desbloquear, e a dona (ou o barbeiro dono do atendimento) cancelar um agendamento e avisar o cliente por WhatsApp.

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
- Bloqueios: criar `POST team/staff/{id}/blocks` e apagar `DELETE team/staff/{id}/blocks/{blockId}` (`backend/src/Domain/Orchestrator/StaffSchedule/Routes/api.php:13-15`); corpo `starts_at`/`ends_at` `Y-m-d H:i`, `recurrence`, `weekdays`, `note` (`backend/src/Domain/Team/Data/CreateStaffTimeBlockData.php:23-33`); front já monta esse corpo (`frontend/src/Domain/Team/StaffBlocksSection.vue:49-55`) e tem `staffSchedule.api.ts`/`store`. A autorização do barbeiro nessas rotas vem da 0005 (não é feita aqui).
- Expansão do bloqueio semanal por dia: `backend/src/Domain/Team/Actions/ListStaffBlockRangesForDate.php:17-62` (devolve só faixas, sem `id`: ver R1).
- Cancelar: `CancelBookingRequest` aceita pendente ou confirmado (`backend/src/Domain/Schedule/Actions/CancelBookingRequest.php:17-24`, `backend/src/Domain/Schedule/Enums/BookingStatus.php:21-24`); horário cancelado volta a ficar livre (`BookingStatus::blocking()` não inclui `Cancelled`, `BookingStatus.php:27-30`).
- Regra "dona qualquer um; barbeiro só o próprio": `CompleteAppointment::assertCanManage` (`backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101`).
- Relógio da unidade: `TenantClock` (`backend/src/Domain/Schedule/Actions/ShowTodayAgenda.php:16,22`).
- Link de WhatsApp com mensagem pronta: `buildWhatsappUrl` (`frontend/src/Dashboard/TodayAgendaCard.vue:10,37-43`, em `utils/phone`).
- Frontend: `useTeamStore`, `useAuthStore`, `useApiErrors`, `BaseButton`, `TextField`, padrão de folha de `ReassignSheet.vue:47-50`, `useQueryOverlay` (citado em `docs/decisoes/0002-filiais-e-equipe-telas.md:68`), tokens `surface/raised/ink/muted/line/accent/danger/success` (`frontend/src/styles/core.css:55-64`).

### MVP
1. Endpoint de leitura `GET schedule/grid?date=YYYY-MM-DD` (data opcional; padrão = hoje da unidade) que devolve, por profissional visível, o horário do dia (aberto/fechado, início, fim, intervalo), os bloqueios do dia (com `id` e se é semanal) e os agendamentos do dia (pendente, confirmado, concluído, cancelado; sem rejeitado; sem preço), mais as permissões já resolvidas (`can_block` por coluna, `can_cancel` por atendimento). A visibilidade por barbeiro e por `see_unit_agenda` reusa a regra da 0004.
2. Endpoint `POST schedule/requests/{id}/cancel` para a dona (qualquer atendimento, passado ou não) e o barbeiro (só o próprio), só pendente ou confirmado.
3. Tela `/painel/agenda`: grade do dia, eixo de horas fixo à esquerda, uma coluna por profissional lado a lado (rolagem horizontal no celular), navegação dia anterior / hoje / próximo.
4. Cores e rótulo por status (pendente, confirmado, concluído, cancelado), bloqueio (rótulo + borda, sem listras) e intervalo com visual próprio; coluna cinza com texto quando o dia está fechado (F06); legenda inline na view.
5. Toque num horário livre abre a folha "Bloquear horário" (início e fim editáveis, observação) e cria o bloqueio com o endpoint já existente; toque no bloqueio abre "Desbloquear" (aviso se for semanal). Quem pode: dona em qualquer coluna; barbeiro com `manage_own_blocks` na própria coluna.
6. Toque no atendimento abre a folha com os dados e "Cancelar agendamento" com confirmação (quem pode: dona; barbeiro no próprio). Depois de cancelar, a folha mostra "Avisar no WhatsApp" (link `wa.me` com mensagem pronta).
7. Estados vazio, carregando (esqueleto com altura final), erro com "tentar de novo".
8. Design system: só `AgendaGrid` é componente novo de `components/ui`; `BaseSheet` é extraído da casca das folhas existentes antes da folha de ações; `AgendaDayNav` é composição de `BaseButton`; legenda é trecho da view.

### Fora do MVP
- Arrastar para bloquear vários horários de uma vez (decidido: sem arrasto; toque no horário e edita o fim na folha).
- Visão de semana (decidido: só o dia).
- Migrar `ShareSheet`, `ReassignSheet`, `BookingModal`, `LegalDialog` para `BaseSheet` (a casca é extraída agora e usada só pela folha nova; migrar toca telas que funcionam). A trava de rolagem do `ReassignSheet` (`ReassignSheet.vue:40-44`) fica para essa migração.
- `WeekdayChips` (é do módulo 0005, não deste).
- Bloqueio recorrente pela grade (continua pelo formulário em `StaffBlocksSection`); desbloquear só uma ocorrência de bloqueio semanal.
- Concluir, reabrir e "passar para outro barbeiro" dentro da grade (continuam nos cartões da dashboard; o `ReassignSheet` pode ser ligado depois). Aceitar/recusar um pedido "Aguardando" entraram na folha do atendimento por decisão do dono em 24/12/2026 (B-0017); concluir e reabrir seguem fora.
- Criar agendamento pela grade (encaixe manual): não verificado se o produto aceita agendamento criado pela dona; fora de escopo.
- E-mail de "cancelado pelo estabelecimento" (decidido: sem e-mail novo; o aviso é o link de WhatsApp).
- Registrar quem cancelou (cliente x equipe): hoje só existe o status `cancelled` (`BookingStatus.php:18`); precisaria de coluna nova.
- Atualização em tempo real (polling/push) da grade; a grade recarrega ao abrir, ao trocar o dia, ao voltar para a aba e depois de cada ação.
- Zoom/densidade configurável da grade; passo de 15 min na grade (o passo da grade é 30 min; o horário do bloqueio pode ser editado de 15 em 15 min, como o formulário atual, `StaffBlocksSection.vue:96-97`).
- Utilitário de listras em `core.css` (bloqueio usa rótulo e borda).

## 4. Critérios de aceite
Backend (testes em `backend/src/Domain/Orchestrator/AgendaGrid/Tests/Feature/AgendaGridTest.php` e `.../CancelAppointment/Tests/Feature/CancelAppointmentTest.php`, PHPUnit, AAA):

- AC1: Dado uma unidade com 2 barbeiros ativos e 1 inativo, quando a dona chama `GET schedule/grid?date=D`, então recebe 2 colunas (uma por barbeiro ativo), cada uma com `staff_id`, `staff_name`, `is_open`, `opens_at`, `closes_at`, `break_starts_at`, `break_ends_at`, `can_block`, `appointments` e `blocks`. Teste: `test_owner_gets_one_column_per_active_staff`.
- AC2: Dado que `date` não foi enviada, quando a dona chama o endpoint, então a data usada é o "hoje" da unidade (`TenantClock`), não o do servidor. Teste: `test_missing_date_defaults_to_the_unit_today` (relógio fixado perto da virada do dia, unidade em fuso diferente do app).
- AC3: Dado agendamentos do dia nos 5 status, quando a grade é lida, então vêm pendente, confirmado, concluído e cancelado, cada um com `status`, e o rejeitado não vem. Teste: `test_grid_lists_every_status_but_rejected`.
- AC4: Dado `date` inválida (`2026-13-40`, texto), quando chamado, então 422 e nada é lido. Teste: `test_invalid_date_is_rejected`.
- AC5: Dado um barbeiro com `see_unit_agenda = false`, quando chama a grade, então recebe só a coluna do próprio `staff_id`. Teste: `test_barber_without_unit_agenda_permission_gets_only_own_column`.
- AC6: Dado um barbeiro com `see_unit_agenda = true`, quando chama a grade, então recebe todas as colunas e `client_whatsapp` só nos atendimentos dele (nulo nos dos colegas). A filtragem vem da regra da 0004, reusada (não duplicada). Teste: `test_barber_with_unit_agenda_permission_sees_all_columns_but_not_colleagues_contacts`.
- AC7: Dado dados de outra unidade (tenant), quando a grade é lida, então nada dela aparece (agendamentos, bloqueios, barbeiros). Teste de isolamento: `test_grid_never_returns_another_tenant_data`.
- AC8: Dado um barbeiro com o dia da semana fechado, quando a grade é lida, então a coluna vem com `is_open = false`; dado um bloqueio semanal naquele dia da semana, então ele vem em `blocks` com `id`, `starts_at`, `ends_at` do dia e `recurring = true`; dado um bloqueio único de outro dia, então não vem. Testes: `test_closed_weekday_is_flagged`, `test_weekly_block_is_expanded_for_the_requested_day`.
- AC9: Dado um barbeiro com intervalo 12:00-13:00, quando a grade é lida, então a coluna traz `break_starts_at = 12:00` e `break_ends_at = 13:00`. Teste: `test_break_is_returned`.
- AC10: A resposta de um atendimento não contém `price_in_cents` nem custo. Teste: `test_grid_appointments_have_no_money_fields`.
- AC11: O número de consultas ao banco é igual com 1 e com 5 barbeiros (sem N+1). Teste em `QueryBudgetTest` (`backend/tests/Feature/QueryBudgetTest.php`): `test_agenda_grid_query_count_is_constant_by_staff`.
- AC12: Dado atendimento pendente ou confirmado, quando a dona chama `POST schedule/requests/{id}/cancel` para o atendimento de qualquer barbeiro, então 200, status `cancelled`, e o horário volta a aparecer em `GET public/{slug}/availability`. Teste: `test_owner_cancels_any_appointment_and_the_time_is_free_again`.
- AC12b: Dado atendimento pendente ou confirmado cuja data já passou (ontem), quando a dona cancela, então 200 e `cancelled` (sem prazo mínimo para a equipe). Teste: `test_owner_can_cancel_a_past_appointment`.
- AC13: Dado um barbeiro, quando cancela atendimento próprio (pendente/confirmado), então 200 e `cancelled`; quando cancela o de outro barbeiro, então 403 `BookingForbiddenException` e o status não muda. Testes: `test_barber_cancels_own_appointment`, `test_barber_cannot_cancel_a_colleagues_appointment`.
- AC14: Dado atendimento concluído, rejeitado ou já cancelado, quando se tenta cancelar, então erro `InvalidStatusTransitionException` e o status não muda. Teste: `test_only_pending_or_confirmed_can_be_cancelled`.
- AC15: Dado id de atendimento de outra unidade ou inexistente, quando se cancela, então `BookingRequestNotFoundException` e nada muda. Teste: `test_cancel_of_another_tenant_booking_is_not_found`.
- AC16: Rotas sem login respondem 401 (`auth:api`, `tenant`). Teste: `test_grid_and_cancel_require_authentication`.
- AC16b: `can_block` na coluna: dona = true em todas; barbeiro com `manage_own_blocks = true` = true só na própria coluna; barbeiro sem a chave = false; `can_cancel` no atendimento: dona = true em pendente/confirmado; barbeiro = true só nos próprios pendente/confirmado; concluído/cancelado = false. Testes: `test_can_block_follows_owner_and_manage_own_blocks`, `test_can_cancel_follows_role_and_status`.
- AC16c: `client_whatsapp` vem nos atendimentos que o usuário pode ver com contato (dona: todos; barbeiro: os próprios) e é nulo nos demais. Teste: `test_whatsapp_only_where_the_user_may_see_it`.

Frontend (Vitest, AAA, em `frontend/src/Domain/Schedule/__tests__/` e `frontend/src/components/ui/__tests__/` para os de `ui`):

- AC17: Dado a resposta com 3 colunas e atendimentos, quando `/painel/agenda` abre, então há 1 eixo de horas, 3 cabeçalhos com o nome do barbeiro e cada atendimento aparece na linha do seu horário, com altura proporcional à duração. Teste: `AgendaGrid.test.ts` (estrutura) e `AgendaGridView.test.ts` (carga).
- AC18: Dado atendimentos pendente, confirmado, concluído e cancelado, quando renderizados, então cada um tem classe de cor distinta e rótulo de texto do status (a cor nunca é a única pista; pendente e confirmado se distinguem por borda e rótulo). Teste: `AgendaGrid.test.ts` (evento interno) e `agendaStatusStyle.test.ts`.
- AC19: Dado coluna com `is_open = false`, quando renderizada, então fica cinza com o texto "Sem horário de trabalho neste dia" e tocar nela não abre folha nenhuma; o mesmo vale para o que está fora de `opens_at`-`closes_at` e para o intervalo (rótulo "Intervalo"). Teste: `AgendaGrid.test.ts`.
- AC20: Dado quem pode bloquear a coluna (`can_block = true`) e um horário livre, quando toca nele, então abre a folha "Bloquear horário" com início = horário tocado e fim = início + 30 min; ao salvar envia `POST team/staff/{staffId}/blocks` com `starts_at`/`ends_at` em `YYYY-MM-DD HH:mm`, `recurrence: null`, `weekdays: null`, `note`, e a grade recarrega mostrando o bloqueio. Fim anterior ou igual ao início mostra erro e não envia. Teste: `AgendaActionSheet.test.ts`, `AgendaGridView.test.ts`.
- AC21: Dado quem pode bloquear a coluna e um bloqueio, quando toca nele, então a folha mostra o intervalo e "Desbloquear"; ao confirmar envia `DELETE team/staff/{staffId}/blocks/{id}` e o bloqueio some; se for semanal, a folha avisa que desbloquear remove todas as semanas. Teste: `AgendaActionSheet.test.ts`.
- AC22: Dado a coluna com `can_block = false` (barbeiro sem `manage_own_blocks`, ou barbeiro numa coluna de colega), quando toca num horário livre ou num bloqueio, então nada abre. Dado o barbeiro com `manage_own_blocks` (`can_block = true` na própria coluna), quando toca no horário livre ou no bloqueio dele, então a folha abre como na dona; na coluna do colega continua sem abrir. Teste: `AgendaGridView.test.ts` com `role = barber` (3 casos: sem a chave; com a chave na própria coluna; com a chave na coluna do colega).
- AC23: Dado um atendimento com `can_cancel = true`, quando toca nele, então a folha mostra cliente, serviço, horário e status e o botão "Cancelar agendamento"; o primeiro toque pede confirmação, o segundo envia `POST schedule/requests/{id}/cancel`, o atendimento passa a "cancelado" sem recarregar a página e o horário fica livre para bloquear. Concluído ou cancelado não mostram o botão. Teste: `AgendaActionSheet.test.ts`.
- AC23b: Dado o cancelamento concluído com sucesso, quando a folha mostra o resultado, então aparece o botão/link "Avisar no WhatsApp" apontando para `buildWhatsappUrl(client_whatsapp, mensagem)` com o primeiro nome do cliente, o dia e a hora do atendimento; sem `client_whatsapp` (nulo) o botão não aparece; nenhum e-mail é disparado. Teste: `AgendaActionSheet.test.ts` (ou `whatsappCancelMessage.test.ts` para o texto).
- AC24: Dado erro da API ao cancelar/bloquear/desbloquear, então a folha continua aberta com a mensagem `t('errors.api.' + messageKey)` e nada muda na grade. Teste: `AgendaGridView.test.ts`.
- AC25: Dado os botões "Dia anterior", "Hoje", "Próximo dia", quando tocados, então a grade pede `schedule/grid?date=` com a data certa (sem `new Date(string)`, usando `utils/date`) e mostra o esqueleto com a altura final enquanto carrega; os botões são `BaseButton size="lg"` com `aria-label` e a data tem `aria-live="polite"`. Teste: `AgendaDayNav.test.ts`, `AgendaGridView.test.ts`.
- AC26: Dado falha na carga, então aparece o erro com "Tentar de novo" (e a grade anterior não é apagada se já havia dados); dado resposta sem colunas, então aparece o vazio explicando o motivo. Teste: `AgendaGridView.test.ts`.
- AC27: Dado a dashboard, então há um link "Ver agenda em grade" para `/painel/agenda` e os testes atuais de `DashboardView` passam sem alteração. Teste: `DashboardView` (existente) + 1 caso novo.
- AC28: Em 375 px o eixo de horas e o cabeçalho ficam fixos na rolagem (contêiner único de rolagem nos dois eixos), cada coluna tem largura mínima de 140 px, cada linha de 30 min tem pelo menos 44 px de altura (alvo de toque) e a página não rola na horizontal fora da grade. Verificação: roteiro G8 no celular real/375 px com capturas na PR + teste que confere as classes/estilos de largura e altura mínimas (a rolagem real não é verificável em Vitest/jsdom).
- AC29: Todo texto da tela está em `frontend/src/i18n/pt-BR.ts` (grupo `agendaGrid.*`); `npm run typecheck`, `npx vitest run`, `npm run build` passam.
- AC30 (`BaseSheet`): Dado `BaseSheet` aberta, então tem `role="dialog" aria-modal="true"` com `aria-labelledby` de id único por instância, recebe o foco ao abrir e o devolve ao elemento que abriu ao fechar, prende o Tab dentro da folha, fecha com Esc (só a folha, sem fechar outra aberta por baixo), trava a rolagem do `body` enquanto aberta e a destrava ao fechar/desmontar, tem botão fechar rotulado e `pb-[max(1.25rem,env(safe-area-inset-bottom))]`. Teste: `BaseSheet.test.ts`.
- AC31 (grade, teclado e leitor de tela): Dado a grade, então a navegação por teclado entra com um único ponto de tabulação (roving tabindex), setas movem entre horários/colunas, Enter ativa o horário livre ou o evento, e cada célula e evento tem `aria-label` ("Fulano, 14:30, livre"; "Cliente, serviço, 10:00-10:30, confirmado"). Teste: `AgendaGrid.test.ts`.

## 5. Backend (Laravel, padrão de base-linkcut.md)
- Domínio/pasta: leitura e cancelamento cruzam `Schedule` e `Team`, então ficam em `backend/src/Domain/Orchestrator/` (domínio não importa domínio). Pastas novas: `Orchestrator/AgendaGrid/{Actions,Data,Controllers,Routes,Tests}` e `Orchestrator/CancelAppointment/{Actions,Controllers,Routes,Tests}`. Dentro de `Schedule` e `Team` entram só ações pequenas de leitura em lote. Confirmar no R1 como os `Routes/api.php` do Orchestrator são carregados (os existentes seguem `Orchestrator/CompleteAppointment/Routes/api.php:8`).
- Actions:
  - `Orchestrator\AgendaGrid\Actions\ShowAgendaGrid`: `AgendaGridQueryData` → `AgendaGridData`. Resolve a data (padrão `TenantClock`), escolhe as colunas visíveis pela regra da 0004 (dona: `ListActiveStaff`; barbeiro: `FindStaffByUser`, como em `CompleteAppointment.php:97`; com `see_unit_agenda` todas as colunas, via `FindStaffPermissionsForUser`, `backend/src/Domain/Team/Actions/FindStaffPermissionsForUser.php:26`), monta cada coluna, calcula `can_block` (dona; ou barbeiro na própria coluna com `manage_own_blocks`, chave da 0005) e `can_cancel`/`client_whatsapp` por atendimento. Se a 0004 expuser a regra como Action/serviço, a grade a chama; se não, a T2 pára e avisa (não criar regra paralela).
  - `Schedule\Actions\ListBookingRequestsForDate`: `date` (+ lista de `staff_id`) → coleção de agendamentos do dia, sem rejeitado (hoje `ShowTodayAgenda` só lê hoje e três status, `ShowTodayAgenda.php:21-25`, e `ListBookingRequests` não filtra por barbeiro, `ListBookingRequests.php:24-29`; por isso não dá para reaproveitar).
  - `Team\Actions\ListStaffDayScheduleForStaff` (nome provisório): `staff_ids[]` + `date` → horário do dia e bloqueios do dia com `id`, em 2 consultas independentes da quantidade de barbeiros. Reaproveita a lógica de `ListStaffBlockRangesForDate.php:17-62` (extrair o cálculo da faixa para uma classe pura usada pelas duas; sem mudar o comportamento da disponibilidade). Necessário porque `ListStaffBusinessHours` e `ListStaffBlockRangesForDate` recebem um barbeiro por vez (`ReassignAppointment.php:60,68`) e fariam N consultas (AC11).
  - `Orchestrator\CancelAppointment\Actions\CancelAppointmentByStaff`: `BookingRequestIdData` → `BookingRequestData`. Carrega o `BookingRequest` (`BookingRequestNotFoundException` se não achar), confere dona ou próprio barbeiro (mesmo critério de `CompleteAppointment.php:87-101`, `BookingForbiddenException`), chama `CancelBookingRequest->handle($id, $booking->status)` (`CancelBookingRequest.php:17`). Sem prazo mínimo e sem filtro de data (passado vale). Sem e-mail e sem push novos.
- Data (Spatie):
  - `AgendaGridQueryData`: `date` opcional, `Nullable, DateFormat('Y-m-d')`.
  - `AgendaGridData`: `date`, `columns: DataCollection<AgendaColumnData>`.
  - `AgendaColumnData`: `staff_id`, `staff_name`, `is_open` (bool), `opens_at`, `closes_at`, `break_starts_at`, `break_ends_at` (strings `HH:mm` ou nulas), `can_block` (bool), `appointments: AgendaAppointmentData[]`, `blocks: AgendaBlockData[]`.
  - `AgendaAppointmentData`: `id`, `staff_id`, `client_name`, `client_whatsapp` (nulo onde a regra da 0004 esconde o contato), `service_name`, `starts_at`, `ends_at`, `status` (enum `BookingStatus`), `can_cancel` (bool). Sem preço, sem custo (AC10).
  - `AgendaBlockData`: `id`, `starts_at`, `ends_at` (`HH:mm` do dia), `note`, `recurring` (bool).
- Models/migrations: nenhuma migração no MVP (a migração de `manage_own_blocks` é da 0005). Tabelas usadas: `booking_requests`, `staff_business_hours`, `staff_time_blocks`, `staff`, `staff_permissions`. Índice em `booking_requests(tenant_id, date, staff_id)`: não verificado se existe; conferir na T2 e criar migração só se faltar (nesse caso é a única migração do módulo).
- Rotas/API (ambas `auth:api` + `tenant`; sucesso = o próprio Data, sem envelope; erro pelo envelope de `backend/bootstrap/app.php`):
  - `GET schedule/grid?date=` → `AgendaGridData`.
  - `POST schedule/requests/{id}/cancel` (`whereNumber('id')`) → `BookingRequestData`.
  - Bloquear/desbloquear: sem rota nova; usa `POST team/staff/{id}/blocks` e `DELETE team/staff/{id}/blocks/{blockId}` (autorização: dona, ou barbeiro com `manage_own_blocks` na própria coluna, entregue pela 0005).
  - Controller fino: `return $action->handle($data)`, como em `CompleteAppointmentController.php:18-34`.
- Jobs/eventos/filas: nenhum.
- Testes: ver ACs 1-16c. `ArchitectureTest` e `QueryBudgetTest` obrigatórios; `vendor/bin/pint --test`, `php artisan test`.

## 6. Frontend (Vue)
- Telas/rotas: nova rota `/painel/agenda`, `name: 'agenda-grid'`, `meta: { requiresAuth: true }` (os dois papéis; molde: `frontend/src/router.ts:50-55`). Arquivos: `frontend/src/Domain/Schedule/AgendaGridView.vue`, `agendaGrid.api.ts`, `agendaGrid.store.ts`, `agendaGrid.model.ts` (`snake_case` ↔ `camelCase` na camada api, como `staffSchedule.api.ts`), `useAgendaGridLayout.ts` (cálculo puro de posição/altura/intervalo visível), `agendaStatusStyle.ts` (mapa único status → classes/rótulo, para evento e legenda). Link de entrada na agenda de hoje da `DashboardView` (não li a view; confirmar o ponto exato na T8).
- Janela de horas da grade: do menor `opens_at` ao maior `closes_at` entre as colunas, ampliada para conter qualquer atendimento/bloqueio fora disso; sem colunas abertas, usa o intervalo dos atendimentos; se não houver nada, 08:00-18:00 (padrão só visual).
- Componentes do DS reutilizados: `BaseButton` (`size="lg"` na navegação), `TextField` (início/fim/nota), `useQueryOverlay`, `useApiErrors`, tokens `success/accent/danger/muted/raised/line`. Não há token de "aviso" (`core.css:55-64`): pendente = borda tracejada em `accent` + rótulo "Aguardando". Opacidade sobre token (`bg-success/15`) já é usada (`TodayAgendaCard.vue:52`).
- Componentes (parecer em `02b-design-system.md`):
  1. `components/ui/BaseSheet.vue` (NOVO por extração; antes da folha de ações): casca de folha inferior a partir de `ShareSheet.vue:86-109` e `ReassignSheet.vue:36-44` (alça, `role="dialog" aria-modal`, id único, foco ao abrir e devolvido ao fechar, prender Tab, Esc só da folha, trava de rolagem do `body`, botão fechar rotulado, `pb` com `safe-area-inset-bottom`). Slot padrão, prop `title`, evento `close`. AC30.
  2. `components/ui/AgendaGrid.vue` (NOVO, único componente novo de verdade do DS): genérico, sem `BookingStatus`. Contêiner único `overflow-auto` (não aninhar em `HorizontalScroller`), eixo de horas e cabeçalho sticky, colunas `min-w-[140px]`, linha de 30 min >= 44 px, posicionamento absoluto por minuto, `overscroll-x-contain`, `rounded-card` no contêiner (sem `rounded-button` nas células), foco `outline-accent`. O bloco de evento é interno (slot `#event`/componente interno), não público. Emite `slot-select { columnId, time }` e `event-select { eventId, kind }`. É o mais arriscado (375 px, sticky, teclado/leitor de tela: AC28, AC31).
  3. `Domain/Schedule/AgendaDayNav.vue`: composição de `BaseButton size="lg"` (anterior/hoje/próximo) + data com `aria-live`; empilha a data acima dos botões se não couber em 375 px; sem variante nova de botão, sem `DayPicker`.
  4. `Domain/Schedule/AgendaActionSheet.vue`: composição de `BaseSheet` + `BaseButton` + `TextField` + `useApiErrors`, três modos (bloquear, desbloquear, atendimento com cancelar e depois "Avisar no WhatsApp"). Abre/fecha por `useQueryOverlay` (voltar do celular) ou estado local; formato definido na T9. Precisa abrir sem a grade carregada ou fechar sozinha se o id não existir (recarregar a página com a folha aberta).
  5. Legenda de cores: NÃO é componente; lista inline na `AgendaGridView` (`flex-wrap`, amostra `aria-hidden`, texto lido), usa o mesmo `agendaStatusStyle`.
- Cores (F10), sempre com rótulo de texto: confirmado = `accent`; concluído = `success`; cancelado = `muted` com texto riscado; pendente = `accent` com borda tracejada e rótulo "Aguardando"; bloqueio = `raised` + borda `line` + rótulo "Bloqueado" (sem listras, sem utilitário novo); intervalo = `raised` com rótulo "Intervalo"; fechado = cinza (`line`/`raised`) com texto. Contraste AA a conferir nas 12 combinações paleta x modo (`02b-design-system.md:19`; não verificado).
- Estados: vazio (sem colunas para o usuário, ex.: barbeiro sem registro de equipe: texto explicando), carregando (esqueleto com a altura final da grade, sem pular layout), erro (mensagem + "Tentar de novo", mantendo a grade anterior se houver), sucesso (grade). Dentro da folha: enviando (botão desabilitado) e erro por `errors.api.*`.
- Textos: `frontend/src/i18n/pt-BR.ts`, grupo `agendaGrid.*` (incluindo a mensagem do WhatsApp de cancelamento); códigos de erro novos, se houver, em `errors.api.*`.
- Testes: ver ACs 17-31. Arquivos: `BaseSheet.test.ts`, `AgendaGrid.test.ts`, `agendaStatusStyle.test.ts`, `AgendaDayNav.test.ts`, `AgendaActionSheet.test.ts`, `AgendaGridView.test.ts`, `agendaGrid.api.test.ts`, `useAgendaGridLayout.test.ts`.

## 7. Riscos e decisões
Riscos:
- Visibilidade do barbeiro: a decisão 0002 diz que "o barbeiro só vê os próprios atendimentos" (`docs/decisoes/0002-filiais-e-equipe-telas.md:62`), mas as ações de leitura atuais não filtram por barbeiro (`ShowTodayAgenda.php:21-25`, `ListBookingRequests.php:24-29`). Resolvido por dependência: a regra vem da 0004 e a grade a reusa. Risco residual: a 0004 está em elaboração e o formato final da regra (Action reutilizável ou não) não é conhecido; a T2 confere isso antes de escrever código.
- A grade mostra o telefone do cliente (WhatsApp); por isso AC6 e AC16c limitam o contato aos atendimentos permitidos.
- N+1: sem a ação em lote do `Team` a grade faria uma consulta por barbeiro (AC11).
- Fuso: `date`/horas são texto no fuso da unidade (`backend/src/Domain/Schedule/Models/BookingRequest.php:12`); o front nunca calcula "hoje" nem usa `new Date(string)`.
- Bloqueio semanal: desbloquear pela grade apaga a série inteira (`DELETE` apaga o bloqueio, `docs/decisoes/0002-filiais-e-equipe-telas.md:148`); o aviso do AC21 é obrigatório.
- Cancelamento pela equipe não avisa o cliente automaticamente: os tipos de e-mail existentes são recebido, aceito, recusado e lembrete (`backend/src/Domain/Notification/Enums/BookingEmailKind.php:10-13`). O aviso é o link de WhatsApp (AC23b); o cliente só fica sabendo se o usuário tocar nele.
- Gesto de rolagem horizontal x vertical x toque no celular: validar em dispositivo real (G8); jsdom não prova isso.
- Cliente cancelado pela equipe e a área do cliente: como a área do cliente trata o status `cancelled` não foi verificado.
- Contraste das cores nas 12 combinações paleta x modo: não verificado (T11).
- Estimativa: o `AgendaGrid` pode estourar o dia; por isso está em T6 e T7 (sem arrasto, sem zoom).

### Decisões
Todas decididas pelo dono em 2026-12-05.

D1 — Quem bloqueia/desbloqueia pela grade? Decidido em 2026-12-05: B. A dona bloqueia e desbloqueia qualquer coluna; o barbeiro com a chave `manage_own_blocks` (criada pelo módulo 0005) bloqueia/desbloqueia a PRÓPRIA coluna. Dependência explícita da 0005; este módulo não cria migração nem tela de permissão para a chave.

D2 — Cancelar pela equipe avisa o cliente? Decidido em 2026-12-05: C. Depois de cancelar pela equipe, a folha oferece "Avisar no WhatsApp" (link `wa.me` com mensagem pronta, mesmo recurso de `TodayAgendaCard.vue`); sem e-mail novo.

D3 — Arrastar para bloquear? Decidido em 2026-12-05: A. Sem arrastar; toque no horário e edita o fim na folha.

D4 — Semana? Decidido em 2026-12-05: A. Só o dia, sem semana.

D5 — O barbeiro vê a coluna dos colegas? Decidido em 2026-12-05: B. Só com `see_unit_agenda`; contato do cliente só nos atendimentos dele. A filtragem de backend vem do módulo 0004; a grade reusa essa regra, não cria outra. Dependência explícita da 0004.

D6 — Cancelar atendimento já passado? Decidido em 2026-12-05: A. Cancela qualquer pendente ou confirmado, inclusive passado.

Design system (decidido em 2026-12-05): só `AgendaGrid` é novo; extrair `BaseSheet` das folhas copiadas em tarefa própria, antes da folha de ações; `AgendaDayNav` = composição de `BaseButton`; legenda não vira componente; bloqueio com rótulo e borda (sem utilitário de listras). Riscos tratados: 375 px, sticky, teclado/leitor de tela, trava de rolagem e foco na folha (AC28, AC30, AC31).

## 8. Tarefas
Detalhe em `03-tarefas.md` (T1 a T11, cada uma até 1 dia). Ordem e dependências: 0004 antes de T2/T3; 0005 antes de T3 (campo `can_block`) e T9; T1 (`BaseSheet`) antes de T9. Cada tarefa pára ao terminar para revisão.
