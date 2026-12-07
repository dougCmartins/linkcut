# Agenda em grade — tarefas
Spec: `docs/planos/agenda-em-grade/02-spec.md` (aprovada, 2026-12-05). Parecer DS: `02b-design-system.md`. Executor: `linkcut-implementador`. Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa pára ao terminar e só segue após revisão (G10).

Todos os caminhos são relativos a `/home/douglas/Documentos/Projeto/linkcut`. Siglas: `B/` = `backend/src/Domain/`, `F/` = `frontend/src/`.
Comandos de pronto (sem Docker; com Docker use os alvos do `Makefile`):
- Backend: `cd backend && vendor/bin/pint --test && php artisan test` (G1, G2).
- Frontend: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` (G3).
Em todas: G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa) e G10. Textos de tela só em `F/i18n/pt-BR.ts` (G6). Código em inglês.

## Ordem e dependências
| # | Tarefa | Esforço | Depende de | Status |
|---|---|---|---|---|
| T1 | `BaseSheet` (extração da casca de folha) | 0,5 d | nada | ✅ |
| T2 | Backend: leituras em lote (agendamentos do dia e horário/bloqueios por lote) | 1 d | **0004 aplicada** | ⏳ |
| T3 | Backend: `GET schedule/grid` (ação, Data, rota, permissões) | 1 d | T2, 0004, **0005 aplicada** (chave `manage_own_blocks`) | ⏳ |
| T4 | Backend: `POST schedule/requests/{id}/cancel` | 0,75 d | nada de código (T3 só para o `can_cancel` usar a mesma regra) | ⏳ |
| T5 | Front base: rota, api/store/model, layout puro, i18n | 0,75 d | T3 e T4 (contrato) | ⏳ |
| T6 | `AgendaGrid`: estrutura, sticky, colunas, linhas, posição, fechado/intervalo | 1 d | T5 (`useAgendaGridLayout`) | ⏳ |
| T7 | `AgendaGrid`: eventos, cores/rótulos, teclado e leitor de tela | 1 d | T6 | ⏳ |
| T8 | `AgendaGridView` + `AgendaDayNav` + estados + legenda + link na dashboard | 1 d | T5, T7 | ⏳ |
| T9 | `AgendaActionSheet`: bloquear e desbloquear | 1 d | T1, T8, **0005 aplicada** | ⏳ |
| T10 | `AgendaActionSheet`: atendimento, cancelar e "Avisar no WhatsApp" | 0,75 d | T9, T4 | ⏳ |
| T11 | Acabamento: 375 px real, contraste 12 combinações, a11y, G8 completo | 0,5 d | T10 | ⏳ |

Total ~9 dias. Paralelo possível: T1 com qualquer backend; T4 com T2/T3. Regra dura: nenhuma leitura de agenda (T2, T3) antes da 0004; bloqueio pelo barbeiro (T3 `can_block`, T9) antes da 0005 = parar e avisar; `BaseSheet` (T1) antes da folha (T9).

---

## T1. `BaseSheet` (extração da casca de folha) · ✅ (07/12, 5667bac+d38fe77)
Esforço 0,5 d. Dependência: nenhuma. Status ✅ (07/12, revisada).
Objetivo: componente único de folha inferior, extraído das cópias existentes, para o `AgendaActionSheet` (T9) não ser a 5ª cópia.
ACs literais:
- AC30: "Dado `BaseSheet` aberta, então tem `role="dialog" aria-modal="true"` com `aria-labelledby` de id único por instância, recebe o foco ao abrir e o devolve ao elemento que abriu ao fechar, prende o Tab dentro da folha, fecha com Esc (só a folha, sem fechar outra aberta por baixo), trava a rolagem do `body` enquanto aberta e a destrava ao fechar/desmontar, tem botão fechar rotulado e `pb-[max(1.25rem,env(safe-area-inset-bottom))]`." Teste: `BaseSheet.test.ts`.
Arquivos:
- Criar `F/components/ui/BaseSheet.vue` (slot padrão, prop `title`, evento `close`) e `BaseSheet.test.ts` (na mesma pasta de testes do `ShareSheet.test.ts`; conferir a pasta).
- Base de leitura (copiar a casca, não editar): `F/components/ui/ShareSheet.vue:86-109` (alça, fechar rotulado, trava de rolagem `:71,76`), `F/Domain/Schedule/ReassignSheet.vue:36-44,56` (foco, Esc, `safe-area`).
- Editar `F/i18n/pt-BR.ts` só se precisar de rótulo "Fechar" novo (reusar chave existente do `ShareSheet.vue:99-108` se houver).
Não tocar: `ShareSheet.vue`, `ReassignSheet.vue`, `BookingModal.vue`, `LegalDialog.vue` (migração é fora do MVP), `core.css`, `BaseButton.vue`, backend.
Testes exigidos (Vitest, AAA): `BaseSheet.test.ts` com um caso por cláusula do AC30: role/aria-modal/labelledby único (montar duas e comparar ids), foco inicial e devolução, Tab/Shift+Tab preso (último → primeiro), Esc fecha só a folha (com um segundo listener aberto por baixo, não fecha), `document.body` trava e destrava (também em `unmount`), botão fechar com `aria-label`.
Gates: G1 n.a. (sem PHP); G2 n.a.; G3, G5, G6, G9, G10 aplicáveis; G7 n.a. (sem rota); G8 n.a. nesta tarefa (sem uso em tela; o smoke vem na T9).
Pronto: `cd frontend && npm run typecheck && npx vitest run src/components/ui && VITE_API_URL=/api npm run build`.

## T2. Backend: leituras em lote
Esforço 1 d. Dependência: **0004 aplicada** (parar e avisar se a pasta `docs/planos/privacidade-agenda-barbeiro/` ou a decisão 0004 não existir). Status ⏳.
Objetivo: duas leituras em lote sem N+1, e a regra de visibilidade da 0004 identificada para a T3 reusar.
ACs literais (parte deles; os testes finais de endpoint são da T3):
- AC8 (base): "Dado um bloqueio semanal naquele dia da semana, então ele vem em `blocks` com `id`, `starts_at`, `ends_at` do dia e `recurring = true`; dado um bloqueio único de outro dia, então não vem." Teste: `Team\Tests\Feature\ListStaffDayScheduleForStaffTest::test_weekly_block_is_expanded_for_the_requested_day` e `::test_one_off_block_of_another_day_is_ignored`.
- AC9 (base): "Dado um barbeiro com intervalo 12:00-13:00, então a coluna traz `break_starts_at = 12:00` e `break_ends_at = 13:00`." Teste: `::test_break_is_returned`.
- AC3 (base): "vêm pendente, confirmado, concluído e cancelado, cada um com `status`, e o rejeitado não vem." Teste: `Schedule\Tests\Feature\ListBookingRequestsForDateTest::test_lists_every_status_but_rejected`.
- AC7 (base): "nada de outra unidade aparece." Testes de isolamento nas duas ações: `::test_never_returns_another_tenant_data` (G6).
- Regressão: a disponibilidade pública continua igual após extrair o cálculo da faixa (`ListStaffBlockRangesForDate.php:17-62`): os testes atuais de disponibilidade passam sem alteração.
Arquivos:
- Criar `B/Schedule/Actions/ListBookingRequestsForDate.php` (`date` + `staff_ids[]`) e teste em `B/Schedule/Tests/Feature/`.
- Criar `B/Team/Actions/ListStaffDayScheduleForStaff.php` (nome provisório; `staff_ids[]` + `date` → horário do dia, intervalo e bloqueios com `id`, 2 consultas) e teste em `B/Team/Tests/Feature/`.
- Extrair o cálculo da faixa de `B/Team/Actions/ListStaffBlockRangesForDate.php:17-62` para classe pura em `B/Team/` (usada pelas duas ações); a ação existente mantém a assinatura.
- Conferir (não criar sem faltar) o índice de `booking_requests(tenant_id, date, staff_id)`; só se faltar, criar `backend/database/migrations/<data>_add_booking_requests_grid_index.php`.
- Conferir e registrar no relatório: onde a 0004 expõe a regra de visibilidade (arquivo:linha); como os `Routes/api.php` do Orchestrator são carregados (`B/Orchestrator/CompleteAppointment/Routes/api.php:8`).
Não tocar: `ShowTodayAgenda.php`, `ListBookingRequests.php`, `StaffBlocksSection.vue`, rotas, controllers, `ManageStaffSchedule.php`, qualquer arquivo da 0004/0005, frontend.
Testes exigidos (PHPUnit, AAA): os acima, mais `ArchitectureTest` verde (domínio não importa domínio) e o teste de consultas fixas das duas ações com 1 e 5 barbeiros (o `QueryBudgetTest` final entra na T3).
Gates: G1, G2, G5, G6, G9, G10; G7 n.a. (sem endpoint; o budget é da T3); G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T3. Backend: `GET schedule/grid`
Esforço 1 d. Dependências: T2; **0004 aplicada**; **0005 aplicada** (chave `manage_own_blocks`; se ausente, parar e avisar). Status ⏳.
ACs literais:
- AC1: "Dado uma unidade com 2 barbeiros ativos e 1 inativo, quando a dona chama `GET schedule/grid?date=D`, então recebe 2 colunas (uma por barbeiro ativo), cada uma com `staff_id`, `staff_name`, `is_open`, `opens_at`, `closes_at`, `break_starts_at`, `break_ends_at`, `can_block`, `appointments` e `blocks`." `test_owner_gets_one_column_per_active_staff`.
- AC2: "Dado que `date` não foi enviada, a data usada é o 'hoje' da unidade (`TenantClock`), não o do servidor." `test_missing_date_defaults_to_the_unit_today`.
- AC3: "vêm pendente, confirmado, concluído e cancelado, cada um com `status`, e o rejeitado não vem." `test_grid_lists_every_status_but_rejected`.
- AC4: "Dado `date` inválida (`2026-13-40`, texto), 422 e nada é lido." `test_invalid_date_is_rejected`.
- AC5: "Dado um barbeiro com `see_unit_agenda = false`, recebe só a coluna do próprio `staff_id`." `test_barber_without_unit_agenda_permission_gets_only_own_column`.
- AC6: "Dado um barbeiro com `see_unit_agenda = true`, recebe todas as colunas e `client_whatsapp` só nos atendimentos dele (nulo nos dos colegas)." `test_barber_with_unit_agenda_permission_sees_all_columns_but_not_colleagues_contacts`. Reusa a regra da 0004.
- AC7: "nada de outra unidade aparece." `test_grid_never_returns_another_tenant_data`.
- AC8: `is_open = false` em dia fechado; bloqueio semanal expandido com `id`, `recurring = true`; único de outro dia não vem. `test_closed_weekday_is_flagged`, `test_weekly_block_is_expanded_for_the_requested_day`.
- AC9: `break_starts_at = 12:00`, `break_ends_at = 13:00`. `test_break_is_returned`.
- AC10: "A resposta de um atendimento não contém `price_in_cents` nem custo." `test_grid_appointments_have_no_money_fields`.
- AC11: "O número de consultas ao banco é igual com 1 e com 5 barbeiros." `QueryBudgetTest::test_agenda_grid_query_count_is_constant_by_staff`.
- AC16 (grade): "Rotas sem login respondem 401." `test_grid_and_cancel_require_authentication` (metade da grade aqui; a do cancelar completa na T4).
- AC16b: "`can_block`: dona = true em todas; barbeiro com `manage_own_blocks = true` = true só na própria coluna; barbeiro sem a chave = false; `can_cancel`: dona = true em pendente/confirmado; barbeiro = true só nos próprios pendente/confirmado; concluído/cancelado = false." `test_can_block_follows_owner_and_manage_own_blocks`, `test_can_cancel_follows_role_and_status`.
- AC16c: "`client_whatsapp` vem onde o usuário pode ver (dona: todos; barbeiro: os próprios) e é nulo nos demais." `test_whatsapp_only_where_the_user_may_see_it`.
Arquivos:
- Criar `B/Orchestrator/AgendaGrid/Actions/ShowAgendaGrid.php`; `Data/{AgendaGridQueryData,AgendaGridData,AgendaColumnData,AgendaAppointmentData,AgendaBlockData}.php`; `Controllers/AgendaGridController.php` (fino: `return $action->handle($data)`); `Routes/api.php` (`GET schedule/grid`, `auth:api` + `tenant`); `Tests/Feature/AgendaGridTest.php`.
- Editar `backend/tests/Feature/QueryBudgetTest.php` (1 caso novo).
- Registrar a rota onde os `Routes/api.php` do Orchestrator são carregados (conferido na T2).
Não tocar: `ManageStaffSchedule.php` e as rotas de bloqueio (autorização é da 0005), regra da 0004 (reusar, não copiar), `ShowTodayAgenda`, `ListBookingRequests`, frontend, migrações.
Testes exigidos: os acima (PHPUnit, AAA), `ArchitectureTest`, `QueryBudgetTest`.
Gates: G1, G2, G5, G6, G7 (endpoint novo de lista no `QueryBudgetTest`), G9, G10; G3 n.a.; G8 n.a. (sem tela).
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T4. Backend: cancelar pela equipe
Esforço 0,75 d. Dependência: nenhuma de outro módulo. Status ⏳.
ACs literais:
- AC12: "Dado atendimento pendente ou confirmado, quando a dona chama `POST schedule/requests/{id}/cancel` para o atendimento de qualquer barbeiro, então 200, status `cancelled`, e o horário volta a aparecer em `GET public/{slug}/availability`." `test_owner_cancels_any_appointment_and_the_time_is_free_again`.
- AC12b: "Dado atendimento pendente ou confirmado cuja data já passou (ontem), a dona cancela com 200 e `cancelled`." `test_owner_can_cancel_a_past_appointment`.
- AC13: "barbeiro cancela próprio (pendente/confirmado): 200 e `cancelled`; de outro barbeiro: 403 `BookingForbiddenException` e o status não muda." `test_barber_cancels_own_appointment`, `test_barber_cannot_cancel_a_colleagues_appointment`.
- AC14: "concluído, rejeitado ou já cancelado: `InvalidStatusTransitionException` e o status não muda." `test_only_pending_or_confirmed_can_be_cancelled`.
- AC15: "id de outra unidade ou inexistente: `BookingRequestNotFoundException` e nada muda." `test_cancel_of_another_tenant_booking_is_not_found`.
- AC16: "Rotas sem login respondem 401." `test_grid_and_cancel_require_authentication` (parte do cancelar).
- Sem e-mail novo: `Mail::fake()`/`Queue::fake()` não registra envio no cancelamento pela equipe. `test_staff_cancel_sends_no_email`.
Arquivos:
- Criar `B/Orchestrator/CancelAppointment/Actions/CancelAppointmentByStaff.php`, `Controllers/CancelAppointmentController.php`, `Routes/api.php` (`POST schedule/requests/{id}/cancel`, `whereNumber('id')`, `auth:api` + `tenant`), `Tests/Feature/CancelAppointmentTest.php`.
- Reusa `B/Schedule/Actions/CancelBookingRequest.php:17` e o critério de `B/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:87-101` (copiar a regra no mínimo necessário; se extrair, sem mudar `CompleteAppointment`).
Não tocar: `CancelClientAppointment` (fluxo do cliente, prazo `client.cancel_until_hours`), `BookingEmailKind`, Notification, frontend, migrações.
Testes exigidos: acima, `ArchitectureTest`.
Gates: G1, G2, G5, G6, G9, G10; G7 n.a. (escrita, não lista); G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T5. Front base: rota, api/store/model, layout puro, i18n
Esforço 0,75 d. Dependências: T3 e T4 (contrato das respostas). Status ⏳.
ACs literais:
- AC25 (parte): "a grade pede `schedule/grid?date=` com a data certa (sem `new Date(string)`, usando `utils/date`)." `agendaGrid.api.test.ts`, `useAgendaGridLayout.test.ts`.
- AC29: "Todo texto da tela está em `frontend/src/i18n/pt-BR.ts` (grupo `agendaGrid.*`); `npm run typecheck`, `npx vitest run`, `npm run build` passam."
- Janela de horas (spec seção 6): do menor `opens_at` ao maior `closes_at`, ampliada para conter qualquer atendimento/bloqueio; sem colunas abertas, o intervalo dos atendimentos; sem nada, 08:00-18:00. Teste: `useAgendaGridLayout.test.ts` (um caso por regra; posição/altura por minuto).
- Mapeamento `snake_case` ↔ `camelCase` na camada api (inclui `can_block`, `can_cancel`, `client_whatsapp`). Teste: `agendaGrid.api.test.ts` (envia `schedule/grid?date=`, `POST schedule/requests/{id}/cancel`, `POST/DELETE team/staff/{id}/blocks...` pelo `staffSchedule.api.ts` existente).
Arquivos:
- Criar `F/Domain/Schedule/{agendaGrid.api.ts,agendaGrid.store.ts,agendaGrid.model.ts,useAgendaGridLayout.ts,agendaStatusStyle.ts}` e testes em `F/Domain/Schedule/__tests__/`.
- Editar `F/router.ts` (rota `/painel/agenda`, `name: 'agenda-grid'`, `requiresAuth`; molde `:50-55`), `F/i18n/pt-BR.ts` (grupo `agendaGrid.*`, erros novos em `errors.api.*` se houver), `F/utils/date.ts` só se faltar "somar dias" (utilitário puro; conferir antes: `02b-design-system.md:46` registra não verificado).
- `agendaStatusStyle.ts`: mapa único status → classes de token e rótulo (confirmado, pendente, concluído, cancelado, bloqueio, intervalo, fechado) conforme spec seção 6; usa `AppointmentStatus` (`F/types/appointmentStatus`). Teste: `agendaStatusStyle.test.ts` (AC18: classes distintas por status; pendente com borda tracejada; todo estado tem rótulo).
Não tocar: `core.css`, `components/ui/*`, `StaffBlocksSection.vue`, `staffSchedule.api.ts` (só usar), backend.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G9, G10; G1, G2, G7 n.a.; G8 n.a. (sem tela ainda).
Pronto: `cd frontend && npm run typecheck && npx vitest run src/Domain/Schedule && VITE_API_URL=/api npm run build`.

## T6. `AgendaGrid`: estrutura
Esforço 1 d. Dependência: T5. Status ⏳.
ACs literais:
- AC17 (estrutura): "há 1 eixo de horas, 3 cabeçalhos com o nome do barbeiro e cada atendimento aparece na linha do seu horário, com altura proporcional à duração." `AgendaGrid.test.ts`.
- AC19: "coluna com `is_open = false` fica cinza com o texto 'Sem horário de trabalho neste dia' e tocar nela não abre folha nenhuma; o mesmo vale para o que está fora de `opens_at`-`closes_at` e para o intervalo (rótulo 'Intervalo')." `AgendaGrid.test.ts`.
- AC28: "Em 375 px o eixo de horas e o cabeçalho ficam fixos na rolagem (contêiner único de rolagem nos dois eixos), cada coluna tem largura mínima de 140 px, cada linha de 30 min tem pelo menos 44 px, e a página não rola na horizontal fora da grade." Teste de classes/estilos `min-w-[140px]`, linha >= 44 px, `sticky` no eixo e no cabeçalho, `overscroll-x-contain`; rolagem real = G8 (T11).
Arquivos:
- Criar `F/components/ui/AgendaGrid.vue` (genérico, props `columns`, `events` por coluna, `startMinute`, `endMinute`, `slotMinutes = 30`; sem `BookingStatus`; emite `slot-select { columnId, time }`) e `AgendaGrid.test.ts`.
- Contêiner único `overflow-auto` (não aninhar em `HorizontalScroller`), `bg-surface`, `rounded-card`, linhas `border-line`, hora `text-muted`, coluna fechada `bg-raised`, foco `outline-accent`; sem `rounded-button` nas células; só tokens, sem hex.
- Esta tarefa renderiza o posicionamento por minuto usando um slot `#event` (conteúdo real é da T7).
Não tocar: `HorizontalScroller.vue`, `DayPicker.vue`, `core.css`, `BaseTabs.vue`, tokens (nenhum valor novo).
Testes exigidos (Vitest, AAA): `AgendaGrid.test.ts` (AC17 estrutura, AC19, AC28 classes; slot-select só em horário livre e aberto).
Gates: G3, G5, G6, G9, G10; G8 parcial: abrir a view já na T8 (aqui n.a., sem rota ligada a dados); G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run src/components/ui && VITE_API_URL=/api npm run build`.

## T7. `AgendaGrid`: eventos, cores e acessibilidade
Esforço 1 d. Dependência: T6. Status ⏳.
ACs literais:
- AC18: "Dado atendimentos pendente, confirmado, concluído e cancelado, cada um tem classe de cor distinta e rótulo de texto do status (a cor nunca é a única pista; pendente e confirmado se distinguem por borda e rótulo)." `AgendaGrid.test.ts` + `agendaStatusStyle.test.ts`.
- AC31: "A navegação por teclado entra com um único ponto de tabulação (roving tabindex), setas movem entre horários/colunas, Enter ativa o horário livre ou o evento, e cada célula e evento tem `aria-label` ('Fulano, 14:30, livre'; 'Cliente, serviço, 10:00-10:30, confirmado')." `AgendaGrid.test.ts`.
- AC19 (bloqueio): bloqueio com rótulo "Bloqueado" e borda `line`, sem listras.
- Evento emite `event-select { eventId, kind }`; bloco de 30 min não estoura a altura (texto truncado; rótulo de status em `sr-only` + abreviatura visível quando curto).
Arquivos:
- Editar `F/components/ui/AgendaGrid.vue` e `AgendaGrid.test.ts`; criar evento interno (`F/components/ui/AgendaEvent.vue`, NÃO exportado como componente público do DS; documentar no topo do arquivo).
- Usar `F/Domain/Schedule/agendaStatusStyle.ts` via slot/props do lado da view (a grade fica sem `BookingStatus`): o mapeamento fica na T8; aqui o evento recebe `variant`, `label`, `tone` genéricos.
- Modelo de teclado: `F/components/ui/BaseTabs.vue:22-34` (leitura).
Não tocar: `BaseTabs.vue`, `core.css`, tokens.
Testes exigidos (Vitest, AAA): acima; incluir Enter/Espaço, setas, Home/End e que célula fechada/intervalo não é focável para ação.
Gates: G3, G5, G6, G9, G10; G8 n.a. (smoke completo na T8/T11); G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run src/components/ui && VITE_API_URL=/api npm run build`.

## T8. `AgendaGridView` + `AgendaDayNav` + estados + legenda + link
Esforço 1 d. Dependências: T5, T7. Status ⏳.
ACs literais:
- AC17 (carga): "Dado a resposta com 3 colunas e atendimentos, quando `/painel/agenda` abre, há 1 eixo de horas, 3 cabeçalhos e cada atendimento na linha do seu horário." `AgendaGridView.test.ts`.
- AC25: "Dado os botões 'Dia anterior', 'Hoje', 'Próximo dia', a grade pede `schedule/grid?date=` com a data certa (sem `new Date(string)`, usando `utils/date`) e mostra o esqueleto com a altura final enquanto carrega; botões `BaseButton size="lg"` com `aria-label`; data com `aria-live="polite"`." `AgendaDayNav.test.ts`, `AgendaGridView.test.ts`.
- AC26: "Dado falha na carga, aparece o erro com 'Tentar de novo' (a grade anterior não é apagada se já havia dados); dado resposta sem colunas, aparece o vazio explicando o motivo." `AgendaGridView.test.ts`.
- AC27: "Dado a dashboard, há um link 'Ver agenda em grade' para `/painel/agenda` e os testes atuais de `DashboardView` passam sem alteração." `DashboardView` existente + 1 caso novo.
- AC29: textos em `pt-BR.ts`.
- Legenda inline com as 6 amostras (`aria-hidden`) + texto, `flex-wrap`, mesma fonte `agendaStatusStyle`.
- Recarrega ao abrir, ao trocar o dia e ao voltar para a aba (`visibilitychange`). Teste: `AgendaGridView.test.ts`.
Arquivos:
- Criar `F/Domain/Schedule/AgendaGridView.vue`, `AgendaDayNav.vue` e testes em `F/Domain/Schedule/__tests__/`.
- Editar `F/Dashboard/DashboardView.vue` (link; confirmar o ponto exato na agenda de hoje; não verificado) e o teste da dashboard (1 caso).
Não tocar: `DayPicker.vue`, `HorizontalScroller.vue`, `TodayAgendaCard.vue`, lógica existente da dashboard, `BaseButton.vue` (sem variante nova).
Testes exigidos (Vitest, AAA): acima. Toque em horário livre/evento ainda não abre folha (T9/T10): garantir que o evento emitido existe e não quebra.
Gates: G3, G5, G6, G9, G10; G8 (primeiro smoke): `make up`, SPA em `http://localhost:5173`, login `dona@cortefino.app` do `make seed`: abrir `/painel/agenda` em 375 px e no desktop, trocar de dia (anterior/hoje/próximo), ver coluna cinza, intervalo, legenda, estado de erro (derrubar a API) e vazio; login `barbeiro@cortefino.app`: ver só a própria coluna. Anotar o que viu. G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T9. `AgendaActionSheet`: bloquear e desbloquear
Esforço 1 d. Dependências: T1, T8, **0005 aplicada**. Status ⏳.
ACs literais:
- AC20: "Dado quem pode bloquear a coluna (`can_block = true`) e um horário livre, ao tocar, abre a folha 'Bloquear horário' com início = horário tocado e fim = início + 30 min; ao salvar envia `POST team/staff/{staffId}/blocks` com `starts_at`/`ends_at` em `YYYY-MM-DD HH:mm`, `recurrence: null`, `weekdays: null`, `note`, e a grade recarrega mostrando o bloqueio. Fim anterior ou igual ao início mostra erro e não envia." `AgendaActionSheet.test.ts`, `AgendaGridView.test.ts`.
- AC21: "Dado quem pode bloquear a coluna e um bloqueio, ao tocar, a folha mostra o intervalo e 'Desbloquear'; ao confirmar envia `DELETE team/staff/{staffId}/blocks/{id}` e o bloqueio some; se for semanal, a folha avisa que desbloquear remove todas as semanas." `AgendaActionSheet.test.ts`.
- AC22: "Coluna com `can_block = false` (barbeiro sem `manage_own_blocks`, ou barbeiro na coluna de colega): tocar num horário livre ou num bloqueio não abre nada. Barbeiro com `manage_own_blocks` (`can_block = true` na própria coluna): a folha abre como na dona; na coluna do colega continua sem abrir." `AgendaGridView.test.ts` com `role = barber` (3 casos).
- AC24: "Erro da API ao bloquear/desbloquear: a folha continua aberta com `t('errors.api.' + messageKey)` e nada muda na grade." `AgendaGridView.test.ts`.
Arquivos:
- Criar `F/Domain/Schedule/AgendaActionSheet.vue` (modos bloquear e desbloquear; usa `BaseSheet`, `BaseButton`, `TextField type="time" step="900"`, `useApiErrors` com `role="alert"`; id único para `aria-labelledby`) e `AgendaActionSheet.test.ts`.
- Editar `F/Domain/Schedule/AgendaGridView.vue` (ligar `slot-select`/`event-select` do bloqueio, respeitando `can_block`; recarregar depois da ação) e `AgendaGridView.test.ts`.
- Definir o formato de abertura: `useQueryOverlay` com valor string `modo:colunaId:HH:mm|blockId` (`F/.../useQueryOverlay.ts:21-22`) ou estado local + flag; a folha abre sem a grade carregada ou fecha sozinha se o id não existir. Registrar a escolha no relatório da tarefa.
- Usa `staffSchedule.api.ts` existente (não duplicar chamada).
Não tocar: `StaffBlocksSection.vue`, `ManageStaffSchedule.php` e rotas de bloqueio (autorização é da 0005), `BaseSheet.vue` (só consumir; ajuste vira correção da T1), backend.
Testes exigidos (Vitest, AAA): acima; teclado virtual: folha com `max-h` e rolagem interna (teste de classe).
Gates: G3, G5, G6, G9, G10; G8: dona bloqueia 14:00-14:30 numa coluna e vê o bloqueio; toca e desbloqueia; bloqueio semanal mostra o aviso; barbeiro sem a chave não abre nada; ligar `manage_own_blocks` na equipe e o barbeiro bloqueia só a própria coluna; recarregar a página com a folha aberta; botão "voltar" do celular fecha a folha; teclado virtual não cobre o botão Salvar (375 px). G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T10. `AgendaActionSheet`: atendimento, cancelar e "Avisar no WhatsApp"
Esforço 0,75 d. Dependências: T9, T4. Status ⏳.
ACs literais:
- AC23: "Dado um atendimento com `can_cancel = true`, ao tocar, a folha mostra cliente, serviço, horário e status e o botão 'Cancelar agendamento'; o primeiro toque pede confirmação, o segundo envia `POST schedule/requests/{id}/cancel`, o atendimento passa a 'cancelado' sem recarregar a página e o horário fica livre para bloquear. Concluído ou cancelado não mostram o botão." `AgendaActionSheet.test.ts`.
- AC23b: "Depois do cancelamento, aparece o botão/link 'Avisar no WhatsApp' apontando para `buildWhatsappUrl(client_whatsapp, mensagem)` com o primeiro nome do cliente, o dia e a hora; sem `client_whatsapp` o botão não aparece; nenhum e-mail é disparado." `AgendaActionSheet.test.ts` (+ `whatsappCancelMessage.test.ts` se a mensagem virar função).
- AC24: "Erro da API ao cancelar: a folha continua aberta com `t('errors.api.' + messageKey)` e nada muda na grade." `AgendaGridView.test.ts`.
- Confirmação em 2 toques com `aria-live` (rótulo troca); `BaseButton variant="danger"`.
Arquivos:
- Editar `F/Domain/Schedule/AgendaActionSheet.vue` (modo atendimento), `AgendaGridView.vue` (ligar o evento de atendimento e atualizar a grade após o cancelamento), testes e `F/i18n/pt-BR.ts` (mensagem do WhatsApp, estilo de `dashboard.agenda.remindMessage`, `TodayAgendaCard.vue:40`).
- Reusar `buildWhatsappUrl` de `F/utils/phone` (`TodayAgendaCard.vue:10,37-43`) sem alterá-lo.
Não tocar: `TodayAgendaCard.vue`, `utils/phone.ts`, backend (e-mail/push de cancelamento), `BaseSheet.vue`.
Testes exigidos (Vitest, AAA): acima; concluído/cancelado sem botão; `can_cancel = false` (barbeiro em colega) não mostra o botão e o contato vem nulo (sem WhatsApp).
Gates: G3, G5, G6, G9, G10; G8: dona cancela confirmado de um barbeiro; folha mostra "Avisar no WhatsApp" e o link abre `wa.me` com a mensagem; o horário vira livre e pode ser bloqueado; o barbeiro cancela só o dele; o cliente cancelado some da disponibilidade pública (conferir em `public/{slug}`); cancelar atendimento de ontem. G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T11. Acabamento: 375 px real, contraste e acessibilidade
Esforço 0,5 d. Dependência: T10. Status ⏳.
ACs literais:
- AC28 (verificação real): "eixo de horas e cabeçalho fixos na rolagem, coluna mínima 140 px, linha de 30 min >= 44 px, a página não rola na horizontal fora da grade." Evidência: capturas em 375 px na PR.
- AC18 (contraste): AA em tema claro e escuro nas 12 combinações paleta x modo (`02b-design-system.md:19`); onde falhar, ajustar o mapa em `agendaStatusStyle.ts` (só tokens, sem token novo).
- AC31 e AC30: leitor de tela e foco conferidos no navegador (anotar o que foi possível; VoiceOver/TalkBack não verificado se não houver dispositivo).
- AC29: grep por texto solto nos `.vue` do diff, `npm run typecheck`, `npx vitest run`, `npm run build`.
Arquivos: só ajustes em `F/Domain/Schedule/agendaStatusStyle.ts`, `AgendaGrid.vue`, `AgendaActionSheet.vue` e seus testes; docs: `docs/planos/agenda-em-grade/06-gates-tarefa-<n>.md` (feito pelo orquestrador).
Não tocar: `core.css` e tokens (se o contraste exigir token novo, parar e levar ao dono), backend.
Testes exigidos (Vitest, AAA): ajustes viram teste de regressão do que mudou.
Gates: G3, G5, G6, G9, G10; G8 completo (roteiro abaixo); G1, G2, G7 n.a.

Roteiro G8 no celular (375 px no navegador embutido; no aparelho real, se houver):
1. `make up`, SPA em `http://localhost:5173`, `make seed`. Login `dona@cortefino.app`.
2. `/painel/agenda` (e pelo link da dashboard): 375 px, ver 2 colunas e meia, rolar na horizontal e na vertical com o dedo: eixo de horas e cabeçalho ficam fixos; a página em si não rola na horizontal; "voltar" do navegador não dispara ao rolar na borda.
3. Dia anterior, Hoje, Próximo dia; esqueleto com a mesma altura da grade; data anunciada.
4. Coluna cinza com "Sem horário de trabalho neste dia"; intervalo rotulado; tocar nelas não abre nada.
5. Toque em horário livre: folha sobe, teclado virtual não cobre Salvar, fim anterior ao início mostra erro; salvar cria o bloqueio; tocar no bloqueio e desbloquear; bloqueio semanal avisa.
6. Toque em atendimento confirmado: cancelar em 2 toques, "Avisar no WhatsApp", horário livre.
7. Login `barbeiro@cortefino.app`: só a própria coluna (sem `see_unit_agenda`); com a chave ligada pela dona, vê todas e o contato dos colegas não aparece; sem `manage_own_blocks` nada de bloqueio abre; com a chave, só na própria coluna.
8. Tema claro e escuro e uma paleta verde: cores distinguíveis, rótulos legíveis.
9. Desktop (largura >= 1024): grade ocupa a largura, teclado (Tab, setas, Enter, Esc) funciona.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` e `cd backend && vendor/bin/pint --test && php artisan test`.
