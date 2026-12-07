# Agenda: criar pelo painel, recorrente, encaixe e exceções — spec
Status: rascunho   Data: 2026-12-07

Convenções: `D/` = `backend/src/Domain/`, `F/` = `frontend/src/`, ambos relativos à raiz do repositório. Afirmações sobre código trazem arquivo:linha, conferidos em 2026-12-07. "Não verificado" = não conferi no código. Mapa de apoio: `00-mapa-codigo.md` (mesma pasta). Concorrência: `01-concorrencia.md`.

Esforço: cerca de 13 dias de trabalho em 17 tarefas (seção 8), entregáveis em 3 cortes. Prazo do projeto: meta de mar/2027 (memória do dono; `docs/planos/agenda-em-grade/02-spec.md:4` cita 2027-02-05 para aquele módulo).

Dependências de ordem (detalhe na seção 8):
- 0004 "Privacidade da agenda do barbeiro" (`docs/decisoes/0004-privacidade-da-agenda-do-barbeiro.md`, status Decidido; `docs/planos/privacidade-agenda-barbeiro/02-spec.md`): antes das tarefas B2, B3, B5, B7. Fornece `AgendaScopeData`/`ResolveAgendaScope` (leitura) e `AssertCanActOnBooking` (escrita por id, P4).
- 0005 "Bloqueios e disponibilidade" (`docs/planos/bloqueios-e-disponibilidade/02-spec.md`): antes de B2 (a regra `available_weekdays` entra na checagem de horário compartilhada) e de B8 (as duas mexem em `ManageStaffSchedule`).
- 0007 "Agenda em grade" (`docs/planos/agenda-em-grade/02-spec.md`, `03-tarefas.md`): NÃO bloqueia o backend deste módulo. Só a tarefa F5 (integração com a grade e cancelar série na folha) depende da 0007 T8 a T10. Sem a grade, a criação é por formulário.
- 0008 e 0009: sem conflito, ver seção 5 (tenant/empréstimo) e seção 7 (R12).

## 1. Problema e público
- A dona não cria agendamento pelo painel. Só aceita, recusa, conclui, reabre e reatribui: `D/Schedule/Routes/api.php:9-10` só tem GET; ações em `D/Orchestrator/AnswerBookingRequest/Routes/api.php:9-10` (accept/reject) e `D/Orchestrator/CompleteAppointment/Routes/api.php` (complete/reopen/reassign, segundo `docs/planos/privacidade-agenda-barbeiro/02-spec.md:42-51`). O único POST de criação é o público: `D/Orchestrator/PublicBooking/Routes/api.php:14` (mapa). Cliente que liga, chega no balcão ou pede pelo WhatsApp não consegue ser agendado.
- Cada pedido é uma linha em `booking_requests` (`D/Schedule/Actions/CreateBookingRequest.php:40-45`); não existe série. Cliente fixo (corte toda semana) é marcado um a um.
- A criação sempre exige horário livre dentro da jornada: `CreateBookingRequest.php:32-38` recusa choque e `RequestBooking.php:189` recusa horário fora da jornada. Não há encaixe (cliente que chega sem hora, hora extra fora do expediente).
- A jornada é só semanal: `D/Team/Models/StaffBusinessHour.php:17` (`weekday`, `is_open`, `opens_at`, `closes_at`, `break_*`). Bloqueio (`staff_time_blocks`) só subtrai horário (`D/Team/Actions/ListStaffBlockRangesForDate.php:17-62` devolve faixas ocupadas); não dá para abrir um sábado extra nem mudar o horário de uma semana. A 0005 faz desbloqueio em lote, não exceção por data (`docs/planos/bloqueios-e-disponibilidade/02-spec.md:28`).
- O barbeiro não é avisado quando algo entra na agenda dele por outro caminho: o push só existe no pedido público (`RequestBooking.php:200-227`).
- Público: a dona (`UserRole::Owner`, inclusive o barbeiro individual, que é a dona da conta, `docs/decisoes/0008-telas-da-dona-so-para-a-dona.md:22-24`) e o barbeiro da equipe (`role = barber`).
- Resultado esperado: a dona (e o barbeiro, na própria agenda, se D1) agenda um cliente pelo celular em poucos toques; repete o agendamento por N semanas e cancela a série inteira ou a partir de uma data; faz encaixe marcado e visível; define horário diferente para um período; o barbeiro recebe push do que a dona marcou para ele.

## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza, F08 | Aba "Agenda Recorrente": data início, hora, profissional, serviço, cliente, periodicidade, quantidade; relata sucesso/falha por ocorrência | Resultado por ocorrência | Limite de quantidade e avisos ao cliente: não informado | `01-concorrencia.md`, F08 (COM, "3.") |
| F09 | Mesma aba, tipo "Cancelar", dia início e fim | Cancelar parcial ou total | Aviso ao cliente: não informado | idem, F09 (COM, "4.") |
| F59 | Botão "Encaixe" agenda ignorando choque e jornada; marrom; reserva o horário | Também no app do profissional | Permissão por perfil e férias: não informado | idem, F59 (COM, "2.") |
| F60 | Parâmetro em minutos para linhas e blocos; revisar tempos dos serviços ao alterar | Aviso para evitar "buracos" | O sistema não ajusta sozinho | idem, F60 (COM, "14.") |
| F61 | "Por Período": data início/fim e horários que sobrescrevem a jornada fixa; um dia = duplo clique no mesmo dia | Cobre dia extra e semana diferente | Tratamento de intervalo e de agendamentos já marcados: não informado | idem, F61 (PROF, "16.") |
| F124 | Notifica o profissional; autor não é notificado; gestor recebe de todos | Regra do autor | Depende de app conectado | idem, F124 (COM, "7.") |

Diferencial do linkcut: tudo pelo celular no painel que a dona já usa, com o cliente global do linkcut (agendamento com e-mail aparece na área do cliente e recebe lembrete sem passo extra, `D/Schedule/Actions/ListRemindableBookings.php:30,33`), a mesma trava de concorrência do link público (nenhum caminho novo para furar `SLOT_UNAVAILABLE`) e encaixe que reserva o horário também na página pública. Barbeiro cria só na própria agenda (se D1).

## 3. Escopo
MVP (em 3 cortes entregáveis; cada corte funciona sozinho):

Corte 1 (agendar pelo painel e encaixe: base + F124 + F59 + F10 parcial)
1. Criar agendamento pelo painel para um cliente: dona em qualquer profissional da unidade; barbeiro só na própria agenda (D1). Nasce `confirmed` (D8), reserva o horário com o mesmo lock e a mesma checagem de choque do link público.
2. Consulta de horários livres do painel (mesma regra do público, sem a janela de dias e sem o corte de "agora", D7).
3. Cliente: buscar cliente anterior da própria barbearia (nome ou WhatsApp) ou digitar nome, WhatsApp e e-mail; e-mail opcional (D2). Ligação ao cliente global pelo e-mail.
4. Aviso ao cliente (D5) e push ao barbeiro e à dona, sem notificar o autor (F124).
5. Encaixe (F59): criar por cima de choque, intervalo, bloqueio ou fora da jornada, só a dona (D6); marcado `is_fit_in`, rótulo "Encaixe" nas listas; reserva o horário também na página pública.
6. Tela `/painel/agenda/novo` (formulário em passos curtos, mobile primeiro); botão de entrada no painel.

Corte 2 (série: F08 + F09)
7. Série recorrente: semanal e quinzenal, 2 a 12 ocorrências (D3), mesmo profissional, serviços e horário; cria as ocorrências livres e relata as que falharam (D4); um único push resumo; sem e-mail por ocorrência.
8. Cancelar série: total (a partir de hoje) ou parcial (`from_date`..`to_date`), só pendentes e confirmados; dona qualquer série, barbeiro só a própria; sem e-mail (como 0007 D2); front oferece "Avisar no WhatsApp".

Corte 3 (F61 + F60)
9. Exceção de jornada por período (F61): tabela nova; um intervalo de datas (um dia = início igual ao fim) com horário aberto/fechado e intervalo; vale na disponibilidade pública, no pedido público, nos horários livres do painel e (quando existir) na grade; só a dona; aviso da quantidade de agendamentos fora do novo horário (sem impedir).
10. Tempo padrão (F60): o intervalo entre horários já é configurável (15, 30, 45, 60: `D/Settings/Data/UpdateScheduleSettingsData.php:29`); falta o aviso (não bloqueante) dos serviços cuja duração não é múltipla do intervalo, na aba Agenda das configurações.

Fora do MVP:
- Editar ou remarcar um agendamento criado (hoje só "passar para outro barbeiro": `docs/planos/privacidade-agenda-barbeiro/02-spec.md:48-49`); editar uma série (mudar hora de todas).
- Periodicidade mensal, personalizada ou por vários dias da semana; série com encaixe; mais de 12 ocorrências.
- Motivo de cancelamento obrigatório (F12 do concorrente); e-mail de cancelamento ao cliente (0007 D2: só link de WhatsApp).
- Encaixe pela comanda (F64), lista de espera (F62), equipamentos (F63), tempo de serviço por cliente (F103).
- Preço ou duração livres no agendamento do painel (usa o catálogo); desconto/cortesia.
- Exceção de jornada por dia da semana dentro do período; barbeiro editando a própria exceção (horários são só da dona: `docs/planos/bloqueios-e-disponibilidade/02-spec.md:57`); copiar exceção entre profissionais.
- Mudar a grade da 0007 para o passo do tempo padrão (a grade usa 30 min fixos: `docs/planos/agenda-em-grade/02-spec.md:67`).
- Telefone como chave para achar o cliente global (F102): o cliente global segue achado só por e-mail (`D/Client/Actions/FindOrCreateClient.php:20-23`).
- Lembrete manual com antecedência escolhida (F126).

## 4. Critérios de aceite
Convenção: erros pelo envelope de `backend/bootstrap/app.php`; sucesso é o próprio Data. Testes PHPUnit 11, AAA, em `D/Orchestrator/CreateAppointment/Tests/Feature/` salvo indicação (a série fica em `D/Orchestrator/AppointmentSeries/Tests/Feature/`). ACs marcados (D#) valem para a opção recomendada; se o dono escolher outra, o AC é reescrito antes da execução.

### 4.1 Criar pelo painel (Corte 1)
- AC1: Dado a dona e um profissional ativo com horário livre dentro da jornada, quando ela chama `POST schedule/appointments` com serviços, data, hora e cliente, então 201 com `BookingRequestData` em `status = confirmed`, `staff_id`, duração e `ends_at` calculados pelo catálogo, `tenant_id` da unidade e `created_by_user_id` dela. Teste: `CreateAppointmentByStaffTest::test_owner_creates_a_confirmed_appointment`.
- AC2: Dado um horário que já tem agendamento bloqueante (pendente, confirmado ou concluído) do mesmo profissional, quando se tenta criar sem encaixe, então erro `SLOT_UNAVAILABLE` e nada é gravado. Teste: `::test_overlapping_booking_is_refused`.
- AC3: Dado horário fora da jornada, dia fechado, dentro do intervalo (break), dentro de um bloqueio ou em dia não permitido do serviço (`available_weekdays`, 0005), quando se tenta criar sem encaixe, então `SLOT_UNAVAILABLE`. Teste: `::test_outside_availability_is_refused` (provider com os cinco casos).
- AC4: Dado férias da barbearia ativas na data, quando se tenta criar (com ou sem encaixe, D10), então `SLOT_UNAVAILABLE`. Teste: `::test_vacation_blocks_creation`.
- AC5: Dado uma data anterior a hoje na hora da unidade (`TenantClock`), quando se cria, então 422 `DATE_IN_THE_PAST` e nada é gravado. Teste: `::test_past_date_is_refused`.
- AC6: Dado hoje com hora já iniciada (D7 = B), quando se cria um horário livre dentro da jornada, então é criado. Teste: `::test_started_time_of_today_is_allowed`.
- AC7: Dado `booking_window_days = 7` e data a 60 dias, quando a dona cria, então é criado (a janela é do link público, `RequestBooking.php:161`). Teste: `::test_panel_ignores_the_public_booking_window`.
- AC8: Dado um barbeiro com registro de equipe na unidade (D1 = B), quando cria para o próprio `staff_id`, então 201. Teste: `::test_barber_creates_on_own_agenda`.
- AC9: Dado um barbeiro, quando cria para o `staff_id` de um colega da unidade, então 403 `BOOKING_FORBIDDEN` (`D/Schedule/Exceptions/BookingForbiddenException`, mesmo critério de `D/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101`) e nada é gravado. Teste: `::test_barber_cannot_create_for_a_colleague`.
- AC10: Dado um barbeiro sem registro de equipe na unidade atual, ou com registro de outra unidade, quando cria, então 403 `BOOKING_FORBIDDEN` (falha fechada, como `docs/planos/privacidade-agenda-barbeiro/02-spec.md:38`). Teste: `::test_barber_without_staff_in_the_unit_is_refused`.
- AC11: Dado `staff_id` ou `service_ids` de outra unidade/barbearia, quando se cria, então 404 (`StaffNotFoundException` / serviço não encontrado) e nada é gravado. Teste: `::test_never_uses_staff_or_service_of_another_tenant`.
- AC12: Dado dois serviços escolhidos, quando se cria, então a duração e o preço somam e `service_ids`/`service_name` seguem o padrão do público (`AvailableTimes::services`, `RequestBooking.php:80`). Teste: `::test_multiple_services_add_up`.
- AC13: Dado dois pedidos para o mesmo horário e profissional, quando o segundo roda depois do primeiro, então recebe `SLOT_UNAVAILABLE` (a criação passa por `CreateBookingRequest` e seu lock de unidade, `CreateBookingRequest.php:31-38`). Teste: `::test_second_request_for_the_same_slot_is_refused`.
- AC14: Dado profissional emprestado cujo empréstimo termina antes da data, quando se cria para depois do fim, então 404 (`FindStaffById` com `bookableOn`, `D/Team/Actions/FindStaffById.php:16-20`; 0003/0009). Teste: `::test_loaned_staff_is_not_bookable_after_the_loan_ends`.
- AC15: Dado sem login, quando chama qualquer rota nova, então 401. Teste: `::test_routes_require_authentication` (provider).
- AC16: Dado o horário criado, quando a disponibilidade pública é consultada, então esse horário não é mais oferecido (o agendamento é bloqueante: `D/Schedule/Enums/BookingStatus.php:27-30`). Teste: `::test_created_booking_blocks_the_public_availability`.

### 4.2 Cliente do agendamento (Corte 1)
- AC17: Dado nome, WhatsApp válido e e-mail novo, quando a dona cria, então nasce um `Client` global sem senha e a linha guarda `client_id`, `client_email`, `client_name`, `client_whatsapp` (dígitos). Teste: `::test_new_email_creates_a_global_client_without_password` (padrão `FindOrCreateClient.php:20-23`).
- AC18: Dado e-mail de um cliente que já existe (de outra barbearia), quando a dona cria com nome e WhatsApp diferentes, então o `Client` não é alterado, a linha guarda o nome digitado e a resposta não traz nenhum dado da conta do cliente além do que foi enviado. Teste: `::test_existing_global_client_is_linked_not_changed` (isolamento).
- AC19: Dado nome e WhatsApp sem e-mail (D2 = B), quando a dona cria, então 201 com `client_id = null` e `client_email = ''`, e nenhum e-mail é enviado (`D/Orchestrator/ClientEmails/Support/BookingEmails.php:44`). Teste: `::test_client_without_email_is_allowed_and_gets_no_email`.
- AC20: Dado nome com menos de 2 caracteres, WhatsApp inválido (`WhatsappNumberRule`) ou e-mail inválido, quando se cria, então 422 com o erro no campo e nada é gravado. Teste: `::test_validates_client_fields` (provider).
- AC21: Dado a busca `GET schedule/clients?q=` com 2 ou mais caracteres, quando há clientes anteriores da unidade, então retorna até 10 clientes distintos (por WhatsApp) com nome, WhatsApp e e-mail, achados por nome ou WhatsApp. Com menos de 2 caracteres, 422. Teste: `SearchBookingClientsTest::test_finds_previous_clients_by_name_or_phone`.
- AC22: Dado o barbeiro sem `see_unit_agenda`, quando busca, então só aparecem clientes de agendamentos dele; com `see_unit_agenda` (0004), os da unidade; a dona, os da unidade. Teste: `SearchBookingClientsTest::test_search_follows_the_agenda_scope` (reusa a regra da 0004, não cria outra).
- AC23: Dado clientes de outra unidade/barbearia e contas na tabela global sem agendamento na unidade, quando busca, então nada disso aparece. Teste: `SearchBookingClientsTest::test_never_returns_other_tenants_or_unbooked_global_clients`.
- AC24: Dado `q` com `%` ou `_`, quando busca, então tratados como texto literal. Teste: `SearchBookingClientsTest::test_wildcards_are_escaped`.
- AC25: Dado a resposta da busca, quando serializada, então não contém preço, observação do cliente nem `client_id`. Teste: `SearchBookingClientsTest::test_suggestion_has_no_money_or_notes`.

### 4.3 Avisos (Corte 1; F124 e D5)
- AC26: Dado a dona criando para um barbeiro com usuário, quando a criação conclui, então o push vai ao `user_id` do barbeiro e não à dona (autor). Teste: `::test_owner_author_is_not_notified_but_the_barber_is`.
- AC27: Dado um barbeiro criando na própria agenda, quando conclui, então o push vai à dona da organização e não ao próprio barbeiro. Teste: `::test_barber_author_is_not_notified_but_the_owner_is`.
- AC28: Dado um profissional sem `user_id` (barbeiro individual = dona), quando a dona cria, então nenhum push sai e não há erro. Teste: `::test_no_push_when_the_only_recipient_is_the_author`.
- AC29: Dado o push, quando montado, então vai só para os `user_ids` calculados, com cliente, serviço, data e hora, e `url = /painel` (nunca para todos os aparelhos da unidade: `D/Notification/Actions/NotifyTenant.php` não é usado; ver `docs/planos/privacidade-agenda-barbeiro/02-spec.md:54`). Teste: `::test_push_targets_only_the_computed_users`.
- AC30: Dado cliente com e-mail e agendamento avulso (D5 = A), quando criado, então recebe o e-mail "confirmado" (`BookingEmailKind::Accepted`, `D/Notification/Enums/BookingEmailKind.php:11`); sem e-mail, nada. Teste: `::test_single_booking_sends_the_accepted_email_when_the_client_has_one`.
- AC31: Dado um agendamento criado pelo painel com e-mail, quando chega a janela de lembrete, então entra em `ListRemindableBookings` (confirmado, `reminded_at` nulo, e-mail preenchido: `ListRemindableBookings.php:30-33`). Teste: `::test_created_booking_is_reminded`.

### 4.4 Encaixe (Corte 1; F59, F10 parcial)
- AC32: Dado a dona e um horário que já tem agendamento do mesmo profissional, quando cria com `fit_in = true`, então 201, `is_fit_in = true`, `status = confirmed`, e o agendamento original não muda. Teste: `FitInAppointmentTest::test_owner_fits_in_over_an_existing_booking`.
- AC33: Dado horário fora da jornada, dia fechado, intervalo, bloqueio ou dia não permitido do serviço, quando a dona cria com `fit_in = true`, então é criado. Teste: `FitInAppointmentTest::test_fit_in_ignores_hours_breaks_and_blocks` (provider).
- AC34: Dado um barbeiro (D6 = A), quando cria com `fit_in = true`, então 403 `FIT_IN_NOT_ALLOWED` e nada é gravado. Teste: `FitInAppointmentTest::test_barber_cannot_fit_in`.
- AC35: Dado `fit_in = true`, quando a data é passada, o profissional é de outra unidade, ou há férias (D10 = A), então recusa como em AC4, AC5, AC11. Teste: `FitInAppointmentTest::test_fit_in_keeps_the_hard_limits`.
- AC36: Dado um encaixe criado, quando a disponibilidade pública é consultada, então o horário do encaixe não é oferecido (reserva o horário). Teste: `FitInAppointmentTest::test_fit_in_holds_the_time_for_the_public_page`.
- AC37: Dado um encaixe, quando `GET schedule/requests` ou `GET schedule/today` lista, então o item traz `is_fit_in = true` (campo novo e aditivo em `BookingRequestData`) e agendamentos comuns trazem `false`. Teste: `FitInAppointmentTest::test_listings_expose_the_fit_in_flag`.
- AC38: Dado `fit_in` com `series` no mesmo pedido, quando enviado, então 422 (encaixe de série fora do MVP). Teste: `CreateAppointmentSeriesTest::test_fit_in_series_is_refused`.

### 4.5 Horários livres do painel (Corte 1)
- AC39: Dado profissional, data e serviços, quando a dona chama `GET schedule/free-times`, então vem a lista de horários livres pela mesma regra do público (jornada do dia, intervalo, bloqueios, agendamentos, férias, `available_weekdays`) e `is_open`. Teste: `PanelFreeTimesTest::test_returns_the_free_times_of_the_day`.
- AC40: Dado data futura dentro da janela do público e a mesma regra, quando se compara com `GET public/{slug}/availability` do mesmo profissional, então os horários coincidem (a única diferença é janela e "agora"). Teste: `PanelFreeTimesTest::test_matches_the_public_availability`.
- AC41: Dado dia fechado, quando consultado, então `times = []` e `is_open = false`. Teste: `PanelFreeTimesTest::test_closed_day_has_no_times`.
- AC42: Dado barbeiro consultando outro profissional, então 403 `BOOKING_FORBIDDEN`; profissional de outra unidade, 404. Teste: `PanelFreeTimesTest::test_scope_and_tenant`.
- AC43: Dado a chamada com 1 e com 5 profissionais na unidade, quando contadas as consultas, então o número é igual (a rota lê um profissional por vez; o orçamento é por chamada). Teste: `backend/tests/Feature/QueryBudgetTest.php::test_panel_free_times_query_count_is_constant`.

### 4.6 Série recorrente (Corte 2; F08)
- AC44: Dado a dona, uma data de início e `periodicity = weekly`, `occurrences = 4`, quando cria a série, então 201 com 4 agendamentos `confirmed` nos dias D, D+7, D+14, D+21, mesmo profissional, serviços e hora, todos com o mesmo `series_id`, e uma linha em `booking_series`. Teste: `CreateAppointmentSeriesTest::test_weekly_series_creates_every_occurrence`.
- AC45: Dado `periodicity = biweekly`, então as datas somam 14 dias. Teste: `::test_biweekly_series`.
- AC46: Dado `occurrences` menor que 2 ou maior que 12 (D3), ou periodicidade fora de `weekly|biweekly`, então 422 e nada é gravado. Teste: `::test_validates_occurrences_and_periodicity` (provider).
- AC47: Dado que uma ocorrência bate em choque, bloqueio, dia fechado, férias ou fim de empréstimo (D4 = B), quando cria, então as demais são criadas e a resposta lista `skipped` com `date` e `code` (`SLOT_UNAVAILABLE` ou `STAFF_NOT_BOOKABLE`) por ocorrência. Teste: `::test_conflicting_occurrences_are_skipped_and_reported`.
- AC48: Dado que todas as ocorrências falham, quando cria, então erro `SLOT_UNAVAILABLE`, nenhuma linha de agendamento e nenhuma linha de `booking_series`. Teste: `::test_series_where_everything_fails_creates_nothing`.
- AC49: Dado ocorrências além de `booking_window_days`, quando cria, então são criadas (como AC7). Teste: `::test_series_goes_beyond_the_public_window`.
- AC50: Dado barbeiro, quando cria série para si, então 201; para colega, 403 `BOOKING_FORBIDDEN`. Teste: `::test_barber_series_only_on_own_agenda`.
- AC51: Dado a série criada, quando as notificações são contadas, então sai um único push resumo (barbeiro e dona, menos o autor) e nenhum e-mail por ocorrência (D5). Teste: `::test_series_sends_one_summary_push_and_no_emails`.
- AC52: Dado uma ocorrência da série, quando é concluída, cancelada ou reatribuída pelos fluxos existentes, então funciona como um agendamento comum. Teste: `::test_series_occurrence_behaves_like_a_normal_booking`.
- AC53: Dado a criação da série, quando as ocorrências são checadas, então a checagem de choque e a escrita rodam numa transação com o lock da unidade (`Tenant::lockForUpdate`, `CreateBookingRequest.php:31`); uma exceção no meio desfaz todas. Teste: `::test_series_is_atomic` (falha forçada na 3ª inserção).

### 4.7 Cancelar série (Corte 2; F09)
- AC54: Dado uma série com ocorrências pendentes, confirmadas, concluídas e já canceladas, quando a dona chama `POST schedule/series/{id}/cancel` sem datas, então as pendentes e confirmadas de hoje em diante viram `cancelled`, as demais não mudam, e a resposta traz `cancelled` e `kept`. Teste: `CancelAppointmentSeriesTest::test_cancels_the_pending_and_confirmed_from_today`.
- AC55: Dado `from_date` e `to_date`, quando cancela, então só as ocorrências nesse intervalo (inclusive) mudam. Teste: `::test_partial_cancel_by_date_range`.
- AC56: Dado `to_date` anterior a `from_date` ou data inválida, então 422 e nada muda. Teste: `::test_validates_the_range`.
- AC57: Dado `from_date` no passado, quando cancela, então cancela as pendentes e confirmadas desse trecho (como `docs/planos/agenda-em-grade/02-spec.md:85`, AC12b). Teste: `::test_past_range_is_allowed`.
- AC58: Dado um barbeiro, quando cancela série própria, então ok; série de colega, 403 `BOOKING_FORBIDDEN` e nada muda; a dona cancela qualquer série da unidade. Teste: `::test_barber_cancels_only_own_series`.
- AC59: Dado série de outra unidade ou inexistente, então 404 `SERIES_NOT_FOUND`. Teste: `::test_series_of_another_tenant_is_not_found`.
- AC60: Dado o cancelamento, quando concluído, então nenhum e-mail sai e os horários voltam à disponibilidade pública. Teste: `::test_cancel_sends_no_email_and_frees_the_times`.
- AC61: Dado a mesma chamada repetida, então 200 com `cancelled = 0`. Teste: `::test_cancel_is_idempotent`.
- AC62: Dado ocorrências concluídas (receita e comissão já gravadas), quando a série é cancelada, então elas e seus lançamentos de `Finance` ficam intactos. Teste: `::test_completed_occurrences_and_revenue_are_untouched`.

### 4.8 Exceção de jornada por período (Corte 3; F61)
- AC63: Dado a dona, quando chama `POST team/staff/{id}/hour-overrides` com `starts_on`, `ends_on`, `is_open` e horários, então 201 e `GET team/staff/{id}/hour-overrides` lista ordenado por `starts_on`; barbeiro recebe 403 `OWNER_REQUIRED`; profissional de outra unidade, 404. Teste: `D/Orchestrator/StaffSchedule/Tests/Feature/StaffHourOverridesTest::test_owner_manages_and_barber_is_refused`.
- AC64: Dado `ends_on` anterior a `starts_on`, período maior que 366 dias, `opens_at` igual ou depois de `closes_at`, intervalo fora do horário, ou formato diferente de `Y-m-d` / `H:i`, então 422. Dado `is_open = false`, os horários podem faltar. Teste: `::test_validates_the_period_and_hours` (provider).
- AC65: Dado período que cruza outro do mesmo profissional, então 422 `HOUR_OVERRIDE_OVERLAP`; períodos adjacentes (um termina no dia anterior ao início do outro) passam. Teste: `::test_overlapping_periods_are_refused`.
- AC66: Dado uma exceção cobrindo a data, quando a disponibilidade pública é consultada, então usa o horário e o intervalo da exceção (inclusive abrir um dia que a jornada semanal fecha) e, com `is_open = false`, `times = []`. Fora do período, vale a jornada semanal. Teste: `D/Orchestrator/PublicBooking/Tests/Feature/HourOverrideAvailabilityTest::test_override_replaces_the_weekly_hours_only_inside_the_period`.
- AC67: Dado a exceção, quando um pedido público cai num horário dentro da exceção e fora da jornada semanal, então é aceito; no sentido inverso, recusado. Teste: `HourOverrideAvailabilityTest::test_public_request_follows_the_override`.
- AC68: Dado a exceção, quando `GET schedule/free-times` e a criação do painel são usados na data, então seguem a exceção. Teste: `PanelFreeTimesTest::test_panel_follows_the_override`.
- AC69: Dado agendamentos já marcados no período que ficam fora do novo horário, quando a exceção é criada, então é criada e a resposta traz `conflicting_bookings = n` (n = bloqueantes do profissional no período fora do novo horário; com `is_open = false`, todos). Teste: `StaffHourOverridesTest::test_counts_bookings_left_outside_the_new_hours`.
- AC70: Dado `DELETE team/staff/{id}/hour-overrides/{overrideId}`, então 204 e a data volta à jornada semanal; `id` de profissional errado ou de outra unidade, 404 e a exceção permanece. Teste: `StaffHourOverridesTest::test_delete_restores_the_weekly_hours`.
- AC71: Dado a exceção criada ou removida, quando a disponibilidade pública é consultada logo depois, então já reflete (sem cache velho). Teste: `HourOverrideAvailabilityTest::test_changes_show_up_immediately` (conferir se há cache da disponibilidade; não verificado).
- AC72: Dado `ShowAvailability` com exceções, quando contadas as consultas, então o número independe de quantos dias e profissionais têm exceção (uma leitura de exceções por profissional, fora do loop de dias de `ShowAvailability.php:56-85`). Teste: `QueryBudgetTest::test_availability_query_count_with_overrides`.
- AC73: Dado exceções de outra unidade, quando a unidade A consulta, então não influenciam (TenantScope). Teste: `StaffHourOverridesTest::test_overrides_of_another_tenant_are_ignored`.

### 4.9 Tempo padrão (Corte 3; F60)
- AC74: Dado intervalo de 30 min e um serviço de 45 min, quando a dona abre a aba Agenda (`ShowScheduleSettings`), então `services_off_grid` traz o id do serviço; com todos múltiplos, `[]`. Salvar não é bloqueado. Teste: `D/Settings/Tests/Feature/ServicesOffGridTest::test_lists_services_not_multiple_of_the_interval`.
- AC75: Dado serviços de outra unidade, então não aparecem. Teste: `ServicesOffGridTest::test_is_tenant_scoped`.
- AC76: Dado `services_off_grid` não vazio, quando a aba abre, então aparece um aviso com os nomes e o intervalo; vazio, nenhum aviso. Teste: `F/Domain/Settings/__tests__/ScheduleSettingsTab.test.ts` (estender; não verificado se já existe).

### 4.10 Frontend
- AC77: Dado a rota `/painel/agenda/novo` (`name: 'appointment-new'`, `requiresAuth`, os dois papéis), quando o barbeiro abre, então o profissional vem fixo no próprio e não há opção de encaixe; a dona escolhe o profissional. Teste: `F/Domain/Schedule/__tests__/AppointmentNewView.test.ts`.
- AC78: Dado a dona e os campos preenchidos, quando toca "Agendar", então envia `POST schedule/appointments` com o corpo exato (`staff_id`, `service_ids`, `date`, `time`, `client_name`, `client_whatsapp`, `client_email`, `fit_in`) e mostra o resultado; o horário vem de `GET schedule/free-times`. Teste: `AppointmentNewView.test.ts`, `appointmentNew.api.test.ts`.
- AC79: Dado a opção "Encaixe" ligada (só dona), quando ativada, então o seletor de horas livres dá lugar a um campo de hora livre (`TextField type="time"`), aparece o aviso "ignora choque e jornada" e o corpo leva `fit_in: true`. Teste: `AppointmentNewView.test.ts`.
- AC80: Dado a busca de cliente, quando digita 2 ou mais caracteres, então chama `GET schedule/clients?q=` (com atraso) e, ao escolher, preenche nome, WhatsApp e e-mail; digitar à mão continua possível; o e-mail mostra que é opcional e o que muda sem ele (D2). Teste: `AppointmentNewView.test.ts`.
- AC81: Dado "Repetir" ligado, quando escolhe periodicidade e quantidade (2 a 12), então o envio vai a `POST schedule/appointments/series` e o resultado lista as datas criadas e as puladas com o motivo traduzido (`errors.api.*`). Teste: `AppointmentSeriesForm.test.ts` e `AppointmentNewView.test.ts`.
- AC82: Dado erro da API (por exemplo `SLOT_UNAVAILABLE`), então a tela continua com os dados, mostra a mensagem `t('errors.api.' + messageKey)` com `role="alert"` e nada é perdido. Teste: `AppointmentNewView.test.ts`.
- AC83: Dado o agendamento criado, quando o cliente tem WhatsApp, então aparece "Avisar no WhatsApp" com `buildWhatsappUrl` e o primeiro nome, dia e hora (na série, a lista de datas). Teste: `AppointmentNewView.test.ts` (+ teste da função de mensagem).
- AC84: Dado `isFitIn = true`, quando o cartão da agenda de hoje é renderizado, então mostra o rótulo "Encaixe" (texto, não só cor). Teste: `F/Dashboard/__tests__/TodayAgendaCard.test.ts` (não verificado se existe; criar se faltar).
- AC85: Dado a tela da agenda da equipe da dona (`/painel/equipe/:id/agenda`, `F/router.ts:93-94`), quando abre, então a seção "Horário por período" lista, cria e remove exceções e mostra o aviso de `conflicting_bookings`. Teste: `F/Domain/Team/__tests__/StaffHourOverridesSection.test.ts` e `staffSchedule.store.test.ts`.
- AC86: Dado qualquer texto novo, então vem de `F/i18n/pt-BR.ts` (grupos `appointmentNew.*`, `appointmentSeries.*`, `staffHours.overrides.*`; erros novos em `errors.api.*`); `npm run typecheck`, `npx vitest run`, `npm run build` passam. Teste: G6 (grep de string solta) + os testes acima.
- AC87: Dado a tela nova em 375 px, então campos com rótulo, alvos de toque com 44 px, foco visível, erros com `role="alert"` e a data/hora legíveis por leitor de tela. Teste: roteiro G8 + teste de papéis/rótulos.
- AC88 (só depois da 0007 T8 a T10): Dado a grade, quando toca num horário livre de coluna editável, então a folha oferece "Agendar aqui" (abre `/painel/agenda/novo` com `staff`, `date`, `time` na query) além de "Bloquear"; o evento de atendimento mostra o rótulo "Encaixe"; a folha do atendimento de série oferece "Cancelar esta" e "Cancelar a série…". Teste: `AgendaActionSheet.test.ts` e `AgendaGridView.test.ts` (estender).

## 5. Backend (Laravel, padrão de base-linkcut.md)
- Domínio/pastas (domínio não importa domínio; o que cruza fica no Orchestrator):
  - `D/Schedule`: `BookingSeries` (modelo e migration), campos novos em `BookingRequest` e `NewBookingRequestData`, `CreateBookingRequest` estendida, `ListSeriesBookings`, `SearchBookingClients` (usa o escopo da 0004), exceções `DateInThePastException`, `FitInNotAllowedException`, `SeriesNotFoundException`.
  - `D/Team`: `StaffHourOverride` (modelo e migration), `CreateStaffHourOverride`, `ListStaffHourOverrides`, `DeleteStaffHourOverride`, `Support/HoursForDate` (função pura que escolhe exceção ou jornada semanal), `HourOverrideOverlapException`.
  - `D/Settings`: `ShowScheduleSettings` ganha `services_off_grid`.
  - `D/Orchestrator/CreateAppointment` (novo): criação avulsa, horários livres do painel, busca de cliente, aviso.
  - `D/Orchestrator/AppointmentSeries` (novo): criar e cancelar série.
  - `D/Orchestrator/StaffSchedule` (existente, 0005): acrescenta os métodos das exceções em `ManageStaffSchedule` (dona-only, `ensureOwner`).
  - `D/Orchestrator/PublicBooking`: a regra de horário (hoje privada em `RequestBooking::candidate`, `RequestBooking.php:152-198`) é extraída para `Support/StaffSlotCheck` sem mudar o comportamento do público; `ShowAvailability`/`RequestBooking` passam a usar `HoursForDate`.
- Actions (Spatie Data na entrada e na saída; controller fino `return $action->handle($data)`):
  - `CreateAppointment\Actions\CreateAppointmentByStaff`: `CreateAppointmentData` → `BookingRequestData`. Ordem: (1) autorização: dona ok; barbeiro só o próprio `staff_id` (critério de `CompleteAppointment.php:87-101`, mais o tenant do `StaffData`, como `docs/planos/privacidade-agenda-barbeiro/02-spec.md:95`); `fit_in` só dona; (2) `FindStaffById(bookableOn: date)` (404 por TenantScope; empréstimo, `RequestBooking.php:137`); (3) data não passada (`TenantClock`); (4) `AvailableTimes::services` para duração, preço e nome (`RequestBooking.php:80`); (5) cliente: `FindOrCreateClient` se houver e-mail, senão `client_id = null` (D2); (6) transação com `Tenant::lockForUpdate` (`RequestBooking.php:90-91`), `StaffSlotCheck` (sem encaixe) e `CreateBookingRequest` com `status = confirmed`; (7) fora da transação: aviso (D5) e push.
  - `CreateAppointment\Actions\ListPanelFreeTimes`: `PanelFreeTimesQueryData` → `PanelFreeTimesData` (`times`, `is_open`). Mesmo `StaffSlotCheck`, sem janela e sem "agora" (D7). Autoriza como acima.
  - `CreateAppointment\Actions\SearchBookingClients` (o Orchestrator resolve o escopo com `ResolveAgendaScope` da 0004 e chama `Schedule\Actions\SearchBookingClients`, que recebe `AgendaScopeData` e filtra `booking_requests`): `ClientSearchQueryData` → `DataCollection<ClientSuggestionData>`.
  - `CreateAppointment\Actions\NotifyStaffOfPanelBooking`: calcula destinatários = `staff.user_id` e `organizations.owner_user_id` (a mesma consulta de `RequestBooking.php:202-205`, extraída para `PublicBooking/Support/BookingRecipients` ou duplicada em 6 linhas, a critério do implementador), menos o autor, e chama `NotifyUsers` (`RequestBooking.php:212`). Texto em `lang/pt_BR/notification.php` (chaves novas; arquivo exato: não verificado, a chave atual é `notification.new_booking.*`, `RequestBooking.php:216-217`).
  - `AppointmentSeries\Actions\CreateAppointmentSeries`: `CreateSeriesData` → `SeriesResultData` (`series_id`, `created: DataCollection<BookingRequestData>`, `skipped: DataCollection<SkippedOccurrenceData>`). Uma transação, um lock, uma consulta de ocupação do intervalo da série, `StaffSlotCheck` por data; `Log::info('schedule_series_created', ...)`.
  - `AppointmentSeries\Actions\CancelAppointmentSeries`: `CancelSeriesData` (`id` da rota, `from_date?`, `to_date?`) → `CancelSeriesResultData` (`cancelled`, `kept`). Autoriza (dona; barbeiro só se `series.staff_id` é o dele); para cada ocorrência pendente/confirmada no intervalo chama `CancelBookingRequest->handle($id, $status)` (`D/Schedule/Actions/CancelBookingRequest.php:17`); um `UPDATE` em lote só se `ChangeBookingStatus` permitir (não verificado).
  - `Team\Actions\CreateStaffHourOverride` / `ListStaffHourOverrides` / `DeleteStaffHourOverride`; `ManageStaffSchedule::createHourOverride` calcula `conflicting_bookings` com `ListBusySlots::forStaff` (`D/Schedule/Actions/ListBusySlots.php:39`), como a 0005 faz para bloqueio.
  - `Team\Support\HoursForDate::resolve(weekly list, overrides, date): ?StaffBusinessHourData` (puro, sem consulta): devolve a exceção (com `weekday` da data e os mesmos campos `break_*`, para `breakRanges()` continuar valendo) ou a linha semanal.
- Data (Spatie):
  - `CreateAppointmentData`: `staff_id` (`Required`, inteiro `Min(1)`), `service_ids` (lista 1 a 5, como `D/Orchestrator/PublicBooking/Data/BookingRequestInputData.php:35`), `date` (`DateFormat('Y-m-d')`), `time` (`DateFormat('H:i')`), `client_name` (`StringType, Min(2), Max(60)`), `client_whatsapp` (`WhatsappNumberRule`), `client_email` (`Nullable, Email, Max(120)`, D2), `client_notes` (`Nullable, Max(300)`), `fit_in` (bool, padrão `false`).
  - `CreateSeriesData`: os campos acima menos `fit_in`, mais `periodicity` (`In(weekly, biweekly)`), `occurrences` (`Between(2, 12)`).
  - `NewBookingRequestData` (`D/Schedule/Data/NewBookingRequestData.php:12-35`): `client_id` passa a `?int`; novos `status` (padrão `Pending`), `is_fit_in` (padrão `false`), `series_id` (`?int`), `created_by_user_id` (`?int`). Os chamadores atuais usam argumentos nomeados (`RequestBooking.php:94-109`) e seguem iguais.
  - `BookingRequestData` (`D/Schedule/Data/BookingRequestData.php:11-37`): `+ bool is_fit_in = false`, `+ ?int series_id = null` (aditivo; ver R5).
  - `ClientSuggestionData`: `name`, `whatsapp`, `email`.
  - `StaffHourOverrideData` (`id`, `staff_id`, `starts_on`, `ends_on`, `is_open`, `opens_at`, `closes_at`, `break_starts_at`, `break_ends_at`, `note`), `CreateStaffHourOverrideData` (validação do AC64: período máximo 366 dias como na 0005) e `CreatedStaffHourOverrideData` (+ `conflicting_bookings`).
  - `ScheduleSettingsData` (`D/Settings/Data/ScheduleSettingsData.php:23`): `+ list<int> services_off_grid` (somente leitura; `UpdateScheduleSettingsData` não muda).
- Models/migrations (arquivos no padrão `2026_12_DD_HHMMSS_...`):
  - `booking_series`: `id`, `tenant_id` (fk, `BelongsToTenant`), `staff_id` (fk `staff`, `restrictOnDelete`, como `booking_requests.staff_id`: `2026_11_20_140000_create_staff_schedule_and_booking_staff.php:52`), `client_id` (nulo, fk `clients`, `nullOnDelete`), `created_by_user_id` (nulo), `periodicity` string(12), `occurrences` unsignedTinyInteger, `starts_on` date, timestamps; índice `(tenant_id, staff_id)`.
  - `booking_requests`: `+ series_id` (nulo, fk `booking_series`, `nullOnDelete`), `+ is_fit_in` boolean default false, `+ created_by_user_id` (nulo, fk `users`, `nullOnDelete`; nulo = pedido público); índice `(tenant_id, series_id)`. Os índices atuais já cobrem `(tenant_id, staff_id, date)` (`2026_11_20_140000_...:59`) e `(tenant_id, date, status, starts_at, ends_at)` (`2026_10_28_100000_add_performance_indexes.php:19`). Atualizar `fillable` e `casts` de `BookingRequest.php:17-37`.
  - `staff_hour_overrides`: `id`, `tenant_id` (fk), `staff_id` (fk `staff`, `cascadeOnDelete`, como `staff_business_hours`: `2026_11_20_140000_...:26`), `starts_on` date, `ends_on` date, `is_open` boolean default true, `opens_at` e `closes_at` string(5) nulos, `break_starts_at` e `break_ends_at` string(5) nulos, `note` string nulo, timestamps; índice `(tenant_id, staff_id, starts_on)`. Os nomes `break_*` seguem `StaffBusinessHour.php:17`. Sem exclusividade no banco (a sobreposição é checada na Action sob transação).
  - Sem migração em `clients`: a ligação por e-mail reaproveita `clients.email` único (`2026_10_25_100000_create_clients_tables.php:20`); `client_id` e `client_email` já são opcionais em `booking_requests` (`...:57-58`).
- Rotas/API (todas `auth:api` + `tenant`; sucesso sem envelope):
  - `POST schedule/appointments` (201, `BookingRequestData`); `GET schedule/free-times?staff_id&date&service_ids[]` (`PanelFreeTimesData`); `GET schedule/clients?q=` (`DataCollection<ClientSuggestionData>`); `POST schedule/appointments/series` (201, `SeriesResultData`); `POST schedule/series/{id}/cancel` (`whereNumber('id')`, `CancelSeriesResultData`).
  - `GET|POST team/staff/{id}/hour-overrides`, `DELETE team/staff/{id}/hour-overrides/{overrideId}` em `D/Orchestrator/StaffSchedule/Routes/api.php` (junto dos de bloqueio).
  - Erros novos: `DATE_IN_THE_PAST` (422), `FIT_IN_NOT_ALLOWED` (403), `SERIES_NOT_FOUND` (404), `HOUR_OVERRIDE_OVERLAP` (422); `STAFF_NOT_BOOKABLE` só como motivo de ocorrência pulada, no corpo de sucesso; reusados: `SLOT_UNAVAILABLE`, `BOOKING_FORBIDDEN`, `OWNER_REQUIRED`, `STAFF_NOT_FOUND`. Cada exceção com `getErrorCode`/`getHttpStatus` (padrão de `docs/planos/privacidade-agenda-barbeiro/02-spec.md:99`).
- Jobs/eventos/filas: nenhum novo. E-mail e push seguem síncronos como no pedido público (`RequestBooking.php:114-115`). Se `Notification` enfileira internamente: não verificado.
- Isolamento por tenant: tudo passa por modelos com `BelongsToTenant`; `FindStaffById` e a busca de serviço usam TenantScope; a busca de clientes parte de `booking_requests` do tenant e nunca lê a tabela global `clients`; o `Client` global só é tocado por `FindOrCreateClient` (que não altera conta existente).
- Concorrência: o lock é o mesmo do link público (linha do `tenant` com `lockForUpdate`); como `RequestBooking.php:90-94` já abre a transação e `CreateBookingRequest` trava de novo dentro dela, o padrão aceita o lock repetido na mesma transação. Série: até 12 checagens dentro de um lock (1 consulta de ocupação do intervalo + inserts); medir no teste da série.
- Testes: um por AC acima (PHPUnit 11, AAA). Guardas existentes a manter verdes: `backend/tests/Feature/ArchitectureTest.php` (nenhum import cruzado novo) e `QueryBudgetTest`. Fixture de barbeiro com usuário em `D/Schedule/Tests/Concerns/ScheduleFixtures.php` (`barberStaff`, planejada na 0004: `docs/planos/privacidade-agenda-barbeiro/02-spec.md:103`).

## 6. Frontend (Vue)
- Telas/rotas:
  - Nova `/painel/agenda/novo` (`name: 'appointment-new'`, `meta: { requiresAuth: true }`, molde `F/router.ts:50-55`), `F/Domain/Schedule/AppointmentNewView.vue`. Passos na mesma tela: profissional (dona), serviços, dia e hora (ou "Encaixe" para a dona), cliente (busca + campos), "Repetir" (periodicidade, quantidade), resumo e "Agendar". Query opcional `?staff=&date=&time=` (a grade da 0007 usa).
  - Entrada: botão "Novo agendamento" no painel (ponto exato em `F/Dashboard/DashboardView.vue`: não verificado; a 0007 T8 também mexe ali, combinar).
  - Seção "Horário por período" em `/painel/equipe/:id/agenda` (`F/router.ts:93-94`, só dona), componente `F/Domain/Team/StaffHourOverridesSection.vue`, ao lado de `StaffHoursSection.vue` e `StaffBlocksSection.vue`.
  - Aviso F60 em `F/Domain/Settings/ScheduleSettingsTab.vue:85` (abaixo de "Intervalo entre horários").
- Camada de dados (`snake_case` ↔ `camelCase` na camada api): `F/Domain/Schedule/appointmentNew.api.ts`, `appointmentNew.store.ts`, `appointmentNew.model.ts`; `F/Domain/Team/staffSchedule.api.ts` ganha as chamadas das exceções; `F/Domain/Settings/settings.api.ts:190,264` e `settings.model.ts:170` ganham `servicesOffGrid`.
- Componentes do DS reutilizados: `BaseButton`, `TextField`, `ChoiceChips` (`ScheduleSettingsTab.vue:85`) para periodicidade, `ToggleSwitch` para "Encaixe" e "Repetir", `SettingsCard`; `StaffPicker`, `TimeSlotPicker`, `DayPicker`, `ServiceCard` de `F/Domain/Schedule/` (existem para o link público; se aceitam o uso no painel ou pedem props novas: não verificado, conferir na F2). `BaseSheet` (0007 T1) para o resultado, se já aplicada; senão, bloco de resultado na própria tela.
- Componentes novos (passam por linkcut-evoluir-design-system): nenhum previsto. Se `TimeSlotPicker` ou `DayPicker` não servirem sem alteração de contrato, a F2 para e leva ao parecer do DS antes de mudar.
- Estados: vazio (sem serviços na unidade; sem horários no dia, com o motivo: fechado, tudo ocupado), carregando (horários e busca), erro (por código `errors.api.*`, mantendo os dados), sucesso (resultado com "Avisar no WhatsApp"; na série, lista de criadas e puladas), encaixe (aviso fixo).
- Textos: `F/i18n/pt-BR.ts`, grupos novos `appointmentNew.*`, `appointmentSeries.*`, `staffHours.overrides.*`; mensagem de WhatsApp no estilo de `dashboard.agenda.remindMessage` (`TodayAgendaCard.vue:40`, citada em `docs/planos/agenda-em-grade/03-tarefas.md:197`).
- Rótulo do encaixe (F10): texto "Encaixe" (e abreviação visível em bloco curto da grade); cor só se a 0007 definir uma (a 0007 não prevê token novo: `docs/planos/agenda-em-grade/02-spec.md:137`); nunca só cor.
- Testes (Vitest, AAA): ver AC77 a AC88.

## 7. Riscos e decisões
Riscos:
- R1. Dois módulos mexem na checagem de horário e na jornada (`RequestBooking::candidate`, `ShowAvailability`, e, na 0007, o `ListStaffDayScheduleForStaff` da T2). Mitigação: extrair `StaffSlotCheck` e `HoursForDate` num único PR sem mudança de comportamento (B2) e rodar os testes de disponibilidade pública antes e depois. Se a 0007 T2 já existir, a B9 a troca para `HoursForDate`; se vier depois, a 0007 T2 deve usar `HoursForDate` (aviso ao orquestrador; este módulo não edita o plano da 0007).
- R2. `ShowAvailability` consulta a jornada uma vez por dia e por profissional (`ShowAvailability.php:56-63,93-99`). Acrescentar exceções sem cuidado dobraria as consultas; AC72 trava isso (uma leitura por profissional fora do loop).
- R3. Encaixe fura as regras de proteção da agenda (jornada, intervalo, bloqueio da 0005). Por isso só a dona (D6 = A): o barbeiro só tem bloqueio se a dona liga `manage_own_blocks` (0005) e horários são só da dona (`docs/planos/bloqueios-e-disponibilidade/02-spec.md:57`).
- R4. E-mail ao cliente que não pediu: o dado vem digitado por outra pessoa. Se o envio respeita `emails_opted_out_at` (`2026_10_25_100000_create_clients_tables.php:27`) em `SendBookingEmail`: não verificado. D5 decide; conferir antes da B3.
- R5. `BookingRequestData` ganha dois campos. A 0004 AC12 exige o corpo "o mesmo de antes" para a lista (`docs/planos/privacidade-agenda-barbeiro/02-spec.md:78`); os testes citados parecem usar subconjunto (não verificado); se usarem igualdade exata, ajustar esses testes na B1. Campos só aditivos, sem tirar nenhum.
- R6. Cliente sem e-mail não recebe lembrete nem aparece na área do cliente (`client_id = null`; `ListRemindableBookings.php:33`). É o custo de D2 = B; o front avisa.
- R7. Série: até 12 inserts + checagens dentro do lock da unidade bloqueiam os pedidos públicos da mesma barbearia por esse tempo. Aceitável com o teto de 12; medir no teste (AC53) e não aumentar o teto sem medir.
- R8. `CreateBookingRequest` hoje força `Pending` (`CreateBookingRequest.php:40-44`); a mudança para aceitar `status` e `is_fit_in` toca o caminho do link público. Garantir que o padrão continue `Pending` e `is_fit_in = false` e que `RequestBooking` não precise mudar (testes existentes do público como regressão).
- R9. Com `staff_id` explícito, `candidate` só confere a jornada (`RequestBooking.php:137-140,152-198`), não `staff_services`; se o serviço pode ser marcado com um barbeiro que não o oferece, o painel herda isso. A 0006 (`docs/decisoes/0006-servico-exclusivo-de-barbeiro.md`) trata de serviço por barbeiro; conferir na B3 se a 0006 já mudou a regra e usar a mesma.
- R10. Fuso: `date` e horas são texto no fuso da unidade (`D/Schedule/Models/BookingRequest.php:12`); "hoje" sempre por `TenantClock` (`RequestBooking.php:158`), nunca `now()` do servidor.
- R11. Busca de cliente com `LIKE` sem índice sobre `booking_requests` do tenant: volume por barbearia pequeno; não medido. Limite de 10 e mínimo de 2 caracteres.
- R12. Empréstimo (0003/0009): criar na origem para depois da volta passa por `FindStaffById(bookableOn)`; a 0009 muda essa regra (a origem passa a oferecer o barbeiro depois de `ends_on`, `docs/decisoes/0009-agendar-na-origem-depois-do-emprestimo.md:24-25`). Os testes de AC14 e AC47 devem ser reconferidos quando a 0009 for aplicada.
- R13. Cancelar série e comissão: ocorrência concluída já gravou receita e comissão; cancelar não toca nelas (AC62). Cancelar uma ocorrência já concluída é recusado pela regra de status (`CancelBookingRequest.php:19-21`), então fica mantida.

Decisões pendentes (cada uma com opções; recomendação só onde há fato):

[DECIDIR D1] O barbeiro da equipe pode criar agendamento pelo painel?
- A) Só a dona.
- B) Barbeiro cria só na própria agenda, sem chave nova.
- C) Barbeiro cria só na própria agenda, se a dona ligar uma chave nova (como `manage_own_blocks`).
- Recomendação: B. Fatos: o barbeiro já age sobre o que é dele em concluir (`CompleteAppointment.php:87-101`), e a 0004 P4 decidiu que ele aceita e recusa os próprios (`docs/planos/privacidade-agenda-barbeiro/02-spec.md:6`); a 0005 criou chave só porque a 0002 proibia explicitamente o bloqueio pelo barbeiro (`docs/planos/bloqueios-e-disponibilidade/02-spec.md:12`), e nenhuma decisão proíbe criar na própria agenda. A 0008 não trata de agenda (`docs/decisoes/0008-telas-da-dona-so-para-a-dona.md:67`). O concorrente também oferece o encaixe no app do profissional (F59, `00-catalogo.md:297`; permissão por perfil: não informado).

[DECIDIR D2] Cliente sem cadastro (nome e telefone, sem e-mail) pode ser agendado?
- A) E-mail obrigatório (liga sempre ao cliente global; lembrete e área do cliente sempre).
- B) E-mail opcional: com e-mail liga ao cliente global; sem e-mail guarda só nome e WhatsApp (`client_id` nulo).
- Recomendação: B. Fatos: `booking_requests.client_id` é nulo e `client_email` tem padrão `''` (`2026_10_25_100000_create_clients_tables.php:57-58`), o `BookingEmails` e o lembrete já ignoram quem não tem e-mail (`BookingEmails.php:44`, `ListRemindableBookings.php:33`) e `BookingRequestData` documenta esse caso (`BookingRequestData.php:27-30`); `clients.email` é único e obrigatório (`...:20`), então a alternativa A obriga a dona a inventar e-mail no balcão. O concorrente exige só nome e celular no cadastro pelo profissional (F120, `00-catalogo.md:133`). Custo: sem lembrete e sem área do cliente (R6).

[DECIDIR D3] Periodicidade e limite de ocorrências da série.
- A) Semanal e quinzenal, de 2 a 12 ocorrências.
- B) Semanal, quinzenal e mensal, até 26.
- C) Até uma data final escolhida (sem número), limitada a 12 meses.
- Recomendação: A. Fatos: o concorrente cita Periodicidade e Quantidade (F08) sem limite informado; o lock da unidade segura todas as checagens (R7), e a janela do link público é de no máximo 30 dias (`UpdateScheduleSettingsData.php:31`), então 12 semanais (cerca de 84 dias) já é bem maior que o que o cliente consegue marcar sozinho. Mensal exige regra de "mesmo dia do mês" (dia 31) que o MVP não precisa.

[DECIDIR D4] Quando uma ocorrência da série bate em choque, bloqueio ou férias.
- A) Tudo ou nada: nada é criado e a resposta lista as datas em conflito.
- B) Cria as livres e relata as que falharam (com o motivo).
- C) Mostra uma prévia antes de criar (consulta + confirmação).
- Recomendação: B. Fato: o concorrente relata sucesso ou falha por ocorrência (F08, `00-catalogo.md:256`). Custo: série parcial; mitigado porque a resposta e o WhatsApp listam as datas puladas e a dona pode fazer encaixe avulso nelas.

[DECIDIR D5] O cliente é avisado quando a dona o agenda?
- A) Agendamento avulso: e-mail "confirmado" (e push do cliente, se tiver) para quem tem e-mail; série: nenhum e-mail por ocorrência; em ambos o link "Avisar no WhatsApp".
- B) Nenhum e-mail: só o link de WhatsApp (coerente com a 0007 D2 para cancelamento).
- C) Tipo de e-mail novo ("agendado pela barbearia"), inclusive resumo da série.
- Recomendação: A. Fatos: o tipo "confirmado" já existe (`BookingEmailKind.php:11`) e o `BookingEmails` envia e-mail e push só se há e-mail (`BookingEmails.php:44,73`); sem aviso, o cliente só saberia pelo lembrete 20 a 28 h antes (`docs/planos/concorrencia/01-lacunas.md:201`, F125). O concorrente: não informado. Antes de fechar: conferir se `SendBookingEmail` respeita `emails_opted_out_at` (R4).

[DECIDIR D6] Quem pode fazer encaixe?
- A) Só a dona.
- B) Dona e barbeiro na própria agenda.
- C) Barbeiro com chave nova (ex.: `allow_fit_in`).
- Recomendação: A. Fatos: o encaixe ignora jornada e bloqueios (F59); bloqueio e horário são decisão da dona e o barbeiro só tem bloqueio próprio se ela liga a chave (0005, `docs/planos/bloqueios-e-disponibilidade/02-spec.md:57,142`), então permitir encaixe ao barbeiro desfaria essa decisão. O concorrente tem encaixe no app do profissional, mas a permissão por perfil não está informada (`01-concorrencia.md`). Dá para liberar depois com a chave (C), sem refazer o resto.

[DECIDIR D7] Pode agendar horário de hoje que já começou (cliente que já está na cadeira)?
- A) Não, como no link público (`RequestBooking.php:187` corta horários passados de hoje).
- B) Sim, em qualquer horário de hoje; datas anteriores a hoje continuam recusadas.
- Recomendação: B. Fatos: a conclusão só vale no dia (`BookingStatus.php:8`), então o atendimento de balcão registrado depois ainda fecha no mesmo dia; sem B o caso "cliente chegou 10:05 e a dona registra às 10:20" só seria possível por encaixe, que ignora tudo.

[DECIDIR D8] Status inicial do agendamento criado pela dona.
- A) `confirmed` direto.
- B) `pending` (a dona ou o barbeiro aceita depois).
- Recomendação: A. Fatos: o lembrete automático só pega `confirmed` (`ListRemindableBookings.php:30`); `pending` exigiria a dona aceitar o que ela mesma criou (`AcceptBooking.php:21-27`). A criação do público fica `pending` (`CreateBookingRequest.php:43`) porque há um pedido a responder; aqui não há.

[DECIDIR D9] Como modelar a exceção de jornada (F61).
- A) Tabela `staff_hour_overrides` com intervalo de datas (um dia = início igual ao fim), horário, intervalo e aberto/fechado; sem sobreposição entre exceções do mesmo profissional.
- B) Uma exceção por data (um registro por dia, sem intervalo).
- C) Sem tabela: usar só bloqueios (0005).
- Recomendação: A. Fatos: bloqueio só subtrai horário (`ListStaffBlockRangesForDate.php:17-62` devolve faixas ocupadas), então C não abre um dia extra nem estende o expediente; o concorrente define data início/fim e trata um dia como caso do mesmo cadastro (F61, `00-catalogo.md:74`); B obrigaria 7 cadastros para uma semana.

[DECIDIR D10] O encaixe também ignora as férias da barbearia?
- A) Não: férias continuam recusando, inclusive no encaixe.
- B) Sim: o encaixe ignora férias (a dona decide).
- Sem recomendação: as fontes só dizem que o encaixe ignora choque e jornada (F59); férias não são citadas. A (mais restritivo) é o padrão provisório desta spec porque é reversível sem migração; confirmar com o dono.

## 8. Tarefas sugeridas
Cada tarefa até 1 dia, termina com "pare ao terminar" para revisão (G10). Detalhe em `03-tarefas.md`, quando o orquestrador pedir. Caminhos de teste na seção 4.

Ordem relativa à 0004, 0005 e 0007:
- Antes de começar: 0004 aplicada (B2, B3, B5, B7). 0005 aplicada (B2 e B8). Se a 0005 ainda não existir, só B1 e as telas puras de F1 podem andar.
- A 0007 NÃO é pré-requisito do backend nem do formulário (B1 a B10, F1 a F4, F6a, F6b). Só F5 espera a 0007 T8 a T10. Se a 0007 estiver pronta antes, F5 entra na sequência; se não, F5 vira tarefa avulsa depois dela.
- A 0007 T2 (leituras em lote) e a B9 se tocam (R1): quem vier depois usa `HoursForDate`.

| # | Tarefa | Esforço | Depende de | Corte |
|---|---|---|---|---|
| B1 | Migrations (`booking_series`, flags em `booking_requests`), `NewBookingRequestData` e `CreateBookingRequest` aceitam `status`, `is_fit_in`, `series_id`, `created_by_user_id`, `client_id` nulo; `BookingRequestData` ganha os dois campos; exceções novas | 0,75 d | nada | 1 |
| B2 | Extrair `StaffSlotCheck` de `RequestBooking::candidate` (sem mudar o público) e rota `GET schedule/free-times` | 1 d | B1, 0004, 0005 | 1 |
| B3 | `POST schedule/appointments` (autorização D1, cliente D2, status D8, aviso D5, push F124) | 1 d | B2 | 1 |
| B4 | Encaixe (`fit_in`, D6, D10), flag nas listas | 0,5 d | B3 | 1 |
| B5 | `GET schedule/clients` (busca no escopo da 0004) | 0,5 d | 0004, B1 | 1 |
| F1 | Front base: rota, api/store/model, i18n | 0,75 d | contrato de B2, B3, B5 | 1 |
| F2 | `AppointmentNewView` (avulso e encaixe, busca de cliente, resultado, WhatsApp) e entrada no painel | 1 d | F1, B3 a B5 | 1 |
| F6a | G8 do Corte 1 e rótulo "Encaixe" no cartão de hoje | 0,5 d | F2 | 1 |
| B6 | `POST schedule/appointments/series` (atômico, D3, D4, push resumo) | 1 d | B3 | 2 |
| B7 | `POST schedule/series/{id}/cancel` | 0,75 d | B6, 0004 | 2 |
| F3 | Front da série (formulário "Repetir", resultado criadas/puladas, WhatsApp) | 1 d | F2, B6 | 2 |
| B8 | Exceção de jornada: migration, modelo, Actions, rotas em `StaffSchedule`, `conflicting_bookings` | 1 d | 0005 (mesmo `ManageStaffSchedule`) | 3 |
| B9 | `HoursForDate` ligado em `ShowAvailability`, `RequestBooking`/`StaffSlotCheck`, free-times (e `ListStaffDayScheduleForStaff` da 0007 se existir); AC72 | 1 d | B8, B2 | 3 |
| F4 | Seção "Horário por período" em `/painel/equipe/:id/agenda` | 0,75 d | B8 | 3 |
| B10 | F60: `services_off_grid` no backend e aviso na aba Agenda | 0,5 d | nada | 3 |
| F5 | Integração com a grade da 0007: "Agendar aqui", rótulo "Encaixe", cancelar esta/série na folha | 0,75 d | 0007 T8 a T10, B7, B4 | 3 |
| F6b | Acabamento, G8 completo, contraste e a11y | 0,5 d | tudo | 3 |

Total: cerca de 13 dias (13,25). Cortes: 1 (B1 a B5, F1, F2, F6a: 6 d), 2 (B6, B7, F3: 2,75 d), 3 (B8, B9, F4, B10, F5, F6b: 4,5 d). Paralelo possível: B10 com qualquer outra; F1 com B3 depois do contrato; B8 com B6.

Gates por tarefa: G1, G2, G5, G6, G9, G10 sempre que houver PHP; G3 quando houver front; G7 em B2 (free-times), B5 (busca), B9 (disponibilidade pública tocada: k6 `loadtest/public.js`, p95 de `docs/performance.md`) e B10 (settings); G8 em F2, F3, F4, F5 e F6. Fonte: `.claude/skills/linkcut-orquestrador/references/gates.md`.
