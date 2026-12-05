# Lacunas: catálogo × linkcut

Gerado em 2026-12-05 por 5 `linkcut-explorador` (um por área), colado sem edição de conteúdo. Caminhos relativos a
a raiz do repositório. `fora` = decisão do dono de não ter. Ausência provada por busca, não por
leitura completa do código.

**Resumo:** tem 14 · parcial 19 · falta 23 · fora 2 (58)

## Agenda
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F01 | Bloquear horário rápido | falta | frontend/src/Domain/Team/StaffBlocksSection.vue:66-110 | bloqueio só por formulário; sem grade com clique/arrasto |
| F02 | Bloqueio único | tem | frontend/src/Domain/Team/StaffBlocksSection.vue:94-102 | data inicial/final e horário |
| F03 | Bloqueio recorrente | tem | backend/src/Domain/Team/Enums/StaffTimeBlockRecurrence.php:9 | semanal por dia (CreateStaffTimeBlock.php:23-32) |
| F04 | Desbloquear clicando | parcial | frontend/src/Domain/Team/StaffBlocksSection.vue:73 | "Desbloquear" na lista, não na agenda |
| F05 | Desbloquear período | falta | backend/src/Domain/Team/Actions/DeleteStaffTimeBlock.php:19-22 | remove um bloco por id; sem lote |
| F06 | Aviso de dia sem horário | parcial | frontend/src/Domain/Team/StaffHoursSection.vue:15 | aviso só quando todos os dias estão fechados |
| F07 | Vários profissionais lado a lado | parcial | frontend/src/Domain/Schedule/useAgendaTeam.ts:37,47 | filtro por um profissional |
| F08 | Agendamento recorrente | falta | backend/src/Domain/Schedule/Routes/api.php:9-10 | só requests/today |
| F09 | Cancelar recorrente | falta | backend/src/Domain/Schedule/Routes/api.php:8-10 | sem série |
| F10 | Cores por status | parcial | frontend/src/Dashboard/TodayAgendaCard.vue:48,52 | só concluído e cancelado |
| F11 | Fila de espera / ordem de chegada | falta | (busca waitlist/fila/queue) | nada |
| F12 | Barbeiro cancela agendamento | falta | backend/src/Domain/Schedule/Routes/api.php:8-10 | só o cliente cancela (CancelBookingRequest.php:17) |
| F49 | Barbeiro bloqueia pelo celular | falta | backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:27,44 | bloqueio só da dona (ensureOwner) |
| F55 | Serviço só em certos dias | falta | (busca em Catalog e Settings) | só horário de funcionamento |

## Profissionais e equipe
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F13 | Cadastro de profissional | parcial | backend/src/Domain/Team/Models/Staff.php:19-25 | nome, avatar, ativo; sem telefone/endereço |
| F14 | Horário fixo com intervalo | tem | backend/src/Domain/Team/Models/StaffBusinessHour.php:17 | break_* por dia |
| F15 | Usuário de recepção | falta | backend/src/Domain/Identity/Enums/UserRole.php:10-12 | só owner e barber |
| F16 | Perfil gestor | tem | backend/src/Domain/Orchestrator/StaffInvite/Actions/UpdateTeamStaffPermissions.php:24 | dona acessa tudo |
| F17 | Perfil por menus | parcial | backend/src/Domain/Team/Models/StaffPermission.php:13-18 | 3 flags fixas |
| F18 | Serviços por profissional | tem | backend/src/Domain/Team/Actions/UpdateStaffServices.php:23 | staff_services |
| F19 | Rodízio | parcial | backend/src/Domain/Orchestrator/PublicBooking/Support/PickAnyStaff.php:7-11 | "qualquer um" por menor carga |
| F20 | Status e ordem no rodízio | falta | (busca em Team) | nada |
| F21 | Categorias de profissionais | falta | backend/src/Domain/Team/Models/Staff.php:19-25 | sem categoria |
| F22 | Acesso web e celular | parcial | frontend/src/Domain/Notification/PushPrompt.vue | PWA com push; sem app nativo |
| F23 | Reativar profissional | tem | backend/src/Domain/Team/Actions/UpdateStaffActive.php:27 | active=true |
| F47 | Própria agenda e comissão | parcial | backend/src/Domain/Orchestrator/CommissionReport/Actions/RequestCommissionReport.php:37-46 | comissão própria sim; agenda própria não verificada |
| F48 | Liberar acesso (convite) | tem | backend/src/Domain/Team/Actions/CreateStaffInvite.php:24-48 | convite por e-mail + senha |

## Comissão
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F24 | % por profissional e serviço | tem | backend/src/Domain/Finance/Models/CommissionRule.php:15 | exceção por staff_id |
| F25 | Tempo por profissional | falta | backend/src/Domain/Team/Models/StaffService.php:14 | duração global (Service.php:21) |
| F26 | Preço por profissional | falta | backend/src/Domain/Settings/Models/Service.php:21 | price_in_cents global |
| F27 | Associação pela tela do serviço | falta | frontend/src/Domain/Settings/ServiceRow.vue:12 | só pela tela da equipe |
| F28 | Tipos de dedução | tem | backend/src/Domain/Finance/Models/CommissionAdjustment.php:14 | percent/fixed |
| F29 | Dedução por profissional | tem | backend/src/Domain/Finance/Models/CommissionAdjustment.php:21 | staff_id opcional |
| F30 | Deduções no pagamento | tem | backend/src/Domain/Finance/Support/CommissionCalculator.php:34 | snapshot em CommissionEntry.php:18 |
| F31 | Pagamento por profissional e período | parcial | backend/src/Domain/Finance/Actions/CloseCommissionPeriod.php:17 | fecha período; sem status "pago" |
| F32 | Recibo com deduções | falta | backend/src/Domain/Finance/Actions/WriteCommissionCsv.php:27 | só CSV sem deduções |
| F33 | Mudança só para o futuro | tem | backend/src/Domain/Finance/Actions/ResolveCommissionPercent.php:20 | starts_on |
| F34 | Salário fixo | falta | backend/src/Domain/Team/Models/Staff.php:19 | sem campo |
| F35 | Cálculo de comissão | tem | backend/src/Domain/Finance/Support/CommissionCalculator.php:34 | em centavos |
| F36 | Gorjeta | falta | (busca gorjeta/tip) | nada |

## Comanda, caixa, financeiro e outros
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F37 | Comanda → caixa → financeiro | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | receita só do serviço; sem produtos |
| F38 | Não reabrir com caixa fechado | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:42 | trava por período de comissão |
| F39 | Reabrir caixa pelo histórico | falta | backend/src/Domain/Finance/Routes/api.php:41 | só reabre período de comissão |
| F40 | Um caixa por usuário | falta | (busca em Domain e Finance) | sem caixa |
| F41 | Comanda baixada não reabre | parcial | backend/src/Domain/Finance/Actions/AssertAppointmentNotInClosedPeriod.php:19 | por período |
| F42 | Abrir/fechar caixa | parcial | backend/src/Domain/Finance/Actions/CloseCommissionPeriod.php:47 | só período de comissão |
| F43 | Histórico de caixa | parcial | backend/src/Domain/Finance/Data/PeriodData.php:14 | filtro por data, sem usuário |
| F44 | Zerar financeiro | falta | (busca reset/wipe) | só excluir despesas |
| F56 | Pagamento online | fora | docs/brief.md:34 | "o linkcut não recebe pagamentos" |
| F57 | Importação de dados | falta | backend/src/Domain/Finance/Actions/WriteHistoryCsv.php:16 | só exporta |
| F58 | Módulo fiscal | falta | (busca nfe/nfse/fiscal) | nada |

## Clientes, agendamento online e notificações
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F45 | Anamnese | parcial | frontend/src/Dashboard/ClientNote.vue:4 | só observação no agendamento |
| F46 | Cliente recupera senha | tem | backend/src/Domain/Client/Controllers/ClientAuthController.php:48 | código por e-mail |
| F50 | Lembretes automáticos | parcial | backend/src/Domain/Schedule/Actions/ListRemindableBookings.php:21 | e-mail e push; WhatsApp fora |
| F51 | Modelos de mensagem wa.me | parcial | frontend/src/Dashboard/TodayAgendaCard.vue:36 | mensagem fixa |
| F52 | Créditos WhatsApp | fora | docs/brief.md:33 | sem API oficial |
| F53 | Mensagens de retorno | falta | docs/roadmap.md:37 | módulo pago planejado, sem código |
| F54 | Campanhas para clientes | parcial | backend/src/Domain/Orchestrator/ClientEmails/Actions/InviteClientsToRegister.php:29 | só convite em lote |
