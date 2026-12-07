# Lacunas: catálogo × linkcut

Gerado em 2026-12-05 por 5 `linkcut-explorador` (um por área), colado sem edição de conteúdo. Caminhos relativos a
a raiz do repositório. `fora` = decisão do dono de não ter. Ausência provada por busca, não por
leitura completa do código.

**Resumo F01-F58 (05/12):** tem 14 · parcial 19 · falta 23 · fora 2 (58)
**Resumo F59-F232 (07/12):** tem 3 · parcial 29 · falta 119 · fora 18 · fora? 4 · fora do foco 1 (174)
**Total (232):** tem 17 · parcial 48 · falta 142 · fora 20 · fora? 4 · fora do foco 1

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


# Ampliação 2026-12-07 (F59-F232)

Gerado por 6 `linkcut-explorador` (um por grupo de áreas), colado; caminhos absolutos encurtados para a raiz do repositório.
`fora?` = depende de cobrar o cliente final pelo sistema: decisão do dono. Ajustes do orquestrador, pela regra "Fora do produto" de
`base-linkcut.md` e pelo painel: F82 falta→fora (depende do módulo fiscal), F117 falta→fora (app de loja = F22), F230 falta→fora do foco (billing do linkcut).

## Agenda · Profissionais e equipe · Agendamento online · App do profissional
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F59 | Encaixe (agendamento forçado) | falta | busca encaixe/walk-in/overbook/force em backend/src: nada | Nenhum agendamento ignora choque ou jornada |
| F60 | Tempo padrão da agenda | parcial | backend/src/Domain/Settings/Actions/ShowScheduleSettings.php:43 | Só `slot_interval_minutes`; sem validação de duração dos serviços |
| F61 | Horário de trabalho por período (exceção por data) | falta | backend/src/Domain/Team/Models/StaffBusinessHour.php:17 | Só jornada semanal fixa e bloqueios; busca specific_date/override/exception em Team: nada |
| F62 | Lista de espera (modelo de atendimento) | falta | busca waitlist/lista de espera: nada | Sem fila nem chamada quando há vaga |
| F63 | Cadastro de equipamentos (limite de simultâneos) | falta | busca equipment/equipamento/recurso: nada | Sem recurso físico |
| F64 | Encaixe criado pela comanda | falta | busca encaixe em backend/src: nada | — |
| F65 | Excluir/desativar profissional (lixeira, histórico) | parcial | backend/src/Domain/Team/Actions/UpdateStaffActive.php:27 | Desativa; sem aba "Removidos"; sem bloqueio por comanda aberta |
| F109 | Cadastro do cliente no app (manual ou redes sociais) | parcial | backend/src/Domain/Client/Routes/api.php:11-17 | E-mail e Google; sem Facebook/Apple |
| F110 | Aprovação manual do cliente pelo estabelecimento | parcial | backend/src/Domain/Orchestrator/AnswerBookingRequest/Routes/api.php:9-10 | Aprovação por pedido, não por cliente |
| F111 | Serviços em destaque | falta | backend/src/Domain/Settings/Models/Service.php (sem campo) | busca featured/destaque em Settings: só avaliações e portfólio |
| F112 | Itens extras no agendamento (cross-selling) | falta | busca extra/add-on/upsell: nada | — |
| F113 | Combos de serviço | falta | busca combo/bundle: nada | — |
| F114 | Pagamento online no app do cliente (PIX/cartão) | fora | docs/brief.md:34 | Recebimento online fora |
| F115 | Página de links, QR Codes e mapa | parcial | backend/src/Domain/Settings/Actions/ShowPublicPage.php:42-65; Settings/Models/SocialLink.php | Página com redes; sem QR; mapa não confirmado |
| F116 | Site alimentado pelo cadastro (identidade visual) | tem | backend/src/Domain/Settings/Actions/ShowPublicPage.php:42-65 | Limite de tamanho da logo não verificado |
| F117 | Aplicativo Prime (app do cliente com marca própria) | fora | frontend/src/router.ts (PWA única) | App de loja com marca própria = app nativo (F22, fora) |
| F118 | Link personalizado de agendamento (serviço + profissional) | falta | backend/src/Domain/Orchestrator/PublicBooking/Routes/api.php:12-14; frontend/src/Domain/Schedule/booking.api.ts:46 | Sem link gerado com serviço/profissional pré-escolhidos |
| F119 | Cadastro de serviço pelo app | falta | backend/src/Domain/Settings/Routes/api.php:10-13 | Só pela dona em Configurações |
| F120 | Cadastro de cliente pelo app (profissional) | falta | backend/src/Domain/Client/Routes/api.php:10-29 | Cliente nasce pelo próprio cadastro ou agendamento |
| F121 | Acesso ao WebAdmin pelo menu do app | parcial | frontend/src/router.ts:19-22 | Mesma aplicação web, telas por papel (não há app separado) |
| F122 | Ver pacotes pelo app | falta | busca pacote/package: nada | Depende de pacotes |
| F123 | Trocar senha pelo app | falta | backend/src/Domain/Identity/Routes/api.php:12-15 | Igual F169 |

## Comissão · Comanda e caixa · Multi-unidades
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F66 | Auxiliares nos serviços | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem auxiliar. Busca auxiliar/assistant em backend/src/Domain e frontend/src: nada |
| F67 | Comissão de pacotes (venda, realização ou dupla) | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem pacote; regra só por % de serviço |
| F68 | Bonificações e descontos manuais | falta | backend/src/Domain/Finance/Routes/api.php:32-35 | Só deduções por regra; sem lançamento avulso de bônus/desconto por período |
| F69 | Vale/adiantamento pelo Caixa | falta | backend/src/Domain/Finance/Routes/api.php:14-24 | Sem caixa e sem vale; só despesas fixas e avulsas |
| F70 | Vale/adiantamento pelo Financeiro com data | falta | backend/src/Domain/Finance/Routes/api.php:21 | Despesa avulsa tem data, mas não desconta comissão |
| F71 | Comissão de venda de produtos por item | falta | backend/src/Domain/Catalog/Models/Product.php:22 | Produto sem campo de comissão |
| F72 | Valor bruto, líquido e descontado | parcial | backend/src/Domain/Orchestrator/CommissionReport/Actions/PresentCommissionReport.php:21 | Mostra base, % e descontos; falta bruto/líquido e rateio de taxa de bandeira (não verificado) |
| F73 | Clube: comissão fixa (%) por serviço do plano | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem clube (busca subscription/assinatura/clube: nada) |
| F74 | Clube: comissão dividida por minutos com peso | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem clube |
| F75 | Clube: comissão por produtividade | falta | backend/src/Domain/Finance/Models/CommissionRule.php:15 | Sem clube |
| F76 | Clube: geração manual de comissões com data de lançamento | parcial | backend/src/Domain/Finance/Routes/api.php:39-40 | Fechamento manual de período existe; falta comissão de clube e data de lançamento |
| F77 | Clube: pagar comissões selecionadas (origem caixa ou financeiro) | parcial | backend/src/Domain/Finance/Actions/CloseCommissionPeriod.php:17 | Fecha o período inteiro, sem seleção nem origem |
| F78 | Comissão sobre o valor original do serviço (assinatura) | falta | backend/src/Domain/Finance/Models/CommissionEntry.php:18 | Snapshot por atendimento; sem assinatura |
| F79 | Bloqueio de reabertura por comissão paga e "Desfazer Pagamento" | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:42 | Bloqueio só por período fechado; falta estado "paga" e "Desfazer Pagamento" |
| F80 | Comanda só de produtos | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Receita só de serviço; comanda nasce do agendamento |
| F81 | Comanda de consumo do profissional | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Routes/api.php:9 | Única rota é "complete"; busca consumo/consumption: nada |
| F82 | Trava de reabertura por emissão fiscal | fora | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/ReopenAppointment.php:42 | Depende do módulo fiscal (F58, fora) |
| F83 | Abertura de caixa com valor inicial, sangria e painel | falta | backend/src/Domain/Finance/Actions/CloseCommissionPeriod.php:47 | Sem caixa diário; busca caixa/cash/sangria/register: nada |
| F84 | Cortesia na comanda | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Busca cortesia/courtesy/discount: nada |
| F85 | Abrir comanda automática ou manual | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Routes/api.php:9 | Só ao concluir agendamento; falta abertura manual, cliente opcional, nº de cartão |
| F86 | Produto "Para uso" e "Cortesia" na comanda | falta | backend/src/Domain/Catalog/Models/Product.php:15-24 | Sem flag; comanda não tem produtos |
| F87 | Duas formas de pagamento na mesma comanda | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Conclusão não registra forma de pagamento |
| F88 | Editar valor unitário e comissão na comanda | parcial | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49 | Valor informado substitui o do catálogo (total, não por item); sem comissão por item |
| F89 | Desconto manual na comanda | falta | backend/src/Domain/Finance/Support/CommissionCalculator.php:34 | Só deduções de comissão |
| F90 | Comanda paga online com item travado | fora | docs/brief.md:34 | Pagamento online fora do produto |
| F219 | Gestão centralizada Matriz x Filial no clube | falta | backend/src/Domain/Tenant/Enums/OrganizationType.php:12 | multi_unit existe; sem clube nem planos pela matriz |
| F220 | Distribuição de valores entre unidades | falta | docs/decisoes/0003-transferencia-e-emprestimo-de-barbeiro.md | Só transferência/empréstimo de barbeiro |
| F221 | Serviço do plano por filial (abrangência) | falta | backend/src/Domain/Tenant/Tests/Feature/UnitIsolationTest.php | Isolamento existe; sem plano por filial |
| F222 | Gestão de assinantes multi-unidades | falta | backend/src/Domain/Orchestrator/ClientAccount/Routes/api.php | Sem assinantes/faturas |
| F223 | Ações sobre a fatura do assinante multi-unidades | falta | backend/src/Domain/Orchestrator/ClientAccount/Routes/api.php | Sem faturas de clube |

## Financeiro · Relatórios
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F91 | Caixinha dos profissionais | falta | busca "caixinha" em backend/src e frontend/src/Domain/Finance: 0 | Sem saldo de caixinha nem integração com comissão |
| F92 | Conta do Cliente (crédito/débito) | falta | busca "crédito/saldo/wallet/balance": nada; backend/src/Domain/Finance/Routes/api.php:10-42 sem rota | Sem crédito/débito de cliente |
| F93 | Fluxo de Caixa (movimentado/disponível/a receber) | parcial | backend/src/Domain/Finance/Actions/ShowMonthToDate.php:39-48; frontend/src/Domain/Finance/financialSummary.ts:21 | Receita, despesa e lucro do mês; faltam disponível, a receber, pago x total |
| F94 | Transações da Conta Digital | fora | docs/brief.md:34 | Recebimento online fora do produto |
| F95 | Desconto por tipo de pagamento | falta | busca "desconto/discount/payment_type" em Finance: 0 | Não existe tipo de pagamento |
| F96 | Tipos de despesa e lançamento | parcial | backend/src/Domain/Finance/Models/OneOffExpense.php:18; FixedExpense.php:14 | Despesa avulsa e fixa; falta cadastro de tipos |
| F97 | Contas a Pagar (vencimento, status, baixa) | parcial | backend/src/Domain/Finance/Actions/ShowMonthToDate.php:34 | Só despesa fixa com dia de vencimento; falta status, baixa, fornecedor, nota |
| F98 | Contas a Receber por bandeira de cartão | falta | busca "bandeira/card_brand/receivable": 0 | Sem forma de pagamento nem bandeira (registro manual, não recebimento online) |
| F99 | Transferências e contas bancárias da Conta Digital | fora | docs/brief.md:34 | Conta digital fora |
| F100 | Antecipação de valores | fora | docs/brief.md:34 | Conta digital fora |
| F101 | Troca de titularidade da Conta Digital | fora | docs/brief.md:34 | Conta digital fora |
| F145 | Relatório de novas contratações de assinatura | falta | busca "assinatura/subscription/plano": só push subscription | Não há clube |
| F146 | Relatório de Cortesias | falta | busca "cortesia/courtesy": 0 | Não há cortesia |
| F147 | Dashboard Geral (regime de caixa) | parcial | backend/src/Domain/Finance/Actions/ShowMonthToDate.php:28; RevenueEntry.php:35-37 | Receita pela data do atendimento; falta data da baixa e outras datas |
| F148 | Relatório Detalhado de Movimentações | parcial | backend/src/Domain/Finance/Models/RevenueEntry.php:17; Orchestrator/HistoryReport/Routes/api.php:9-10 | Lista por atendimento com CSV por e-mail; sem produtos nem item x comanda |
| F149 | Clientes únicos atendidos no período | falta | busca "unique/distinct" e relatório de clientes: nada | Sem relatório de clientes |
| F150 | Clientes novos cadastrados no período | falta | busca "new_client" em relatórios: nada | Sem relatório de clientes |
| F151 | Retorno por período (taxa de retorno) | falta | busca "retorno/retention/return rate": nada | Sem taxa de retorno |
| F152 | Dias sem vir | falta | busca "days since/last_visit": nada | Sem relatório |
| F153 | Clientes sem agendamento e com 1 agendamento | falta | busca "visit_count/first_booking": nada | Sem relatório |
| F154 | Agendamentos por status | parcial | backend/src/Domain/Schedule/Enums/BookingStatus.php:13-18 | Status existem; falta relatório por status, gráfico e "Ausente" |
| F155 | Taxa de ocupação por profissional | falta | busca "occupancy/utilization": nada | Jornada e bloqueio existem (StaffBusinessHour.php:11, StaffTimeBlock.php:12), sem cálculo |
| F156 | Média de ocupação do estabelecimento | falta | mesma busca de F155 | Sem cálculo |
| F157 | Ticket médio (profissional, comanda, cliente) | parcial | backend/src/Domain/Finance/Actions/ListHistory.php:48 | Só ticket médio geral; falta por profissional e cliente |
| F158 | Agendamentos Geral, Clientes e Profissionais | falta | busca "payment_method" e relatório de agendamentos: nada | Sem relatório |
| F159 | Relatórios de cartões | falta | busca "cartão/bandeira/card": nada | Sem dados de cartão |
| F160 | Rankings e lucro por serviços e produtos | parcial | frontend/src/Dashboard/DashboardView.vue:263; RevenueEntry.php:17 | Lucro geral; falta ranking/lucro por item |
| F161 | Relatórios de sangrias, retiradas e reposições | falta | busca "sangria/withdraw": nada | Sem caixa |
| F162 | Dashboard Profissional | parcial | backend/src/Domain/Team/Enums/CommissionView.php:7-14 | Barbeiro vê a própria comissão; falta dashboard com métricas |
| F163 | Mapa de calor e vendas por profissional | falta | busca "heatmap/calor": nada | Sem mapa de calor |

## Clientes/CRM · Notificações · Fidelidade · Integrações · Outros
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F102 | Vinculação de contas do cliente pelo celular | falta | backend/src/Domain/Client/Actions/FindOrCreateClient.php:20-22 | Cliente localizado por e-mail; celular só gravado |
| F103 | Tempo de serviço personalizado por cliente | falta | backend/src/Domain/Settings/Models/Service.php:21 | Duração só global |
| F104 | Lista de restrições (bloquear agendamento do cliente) | falta | busca blocked/restri/blacklist em backend/src/Domain | OptOutClientEmails.php:11 só lembretes |
| F105 | Prontuário (procedimentos, materiais, observações, fotos) | parcial | frontend/src/Dashboard/ClientNote.vue:4-5 | Só observação no agendamento |
| F106 | Cadastro de documentos com campos dinâmicos | falta | busca contrato/documento/template | — |
| F107 | Sorteio entre clientes | falta | busca sorteio/raffle | — |
| F108 | Pesquisa de satisfação | parcial | backend/src/Domain/Review/Data/CreateReviewData.php:15-16 | Nota e comentário; falta questionário configurável |
| F124 | Notificação de agendamento ao profissional | parcial | backend/src/Domain/Orchestrator/PublicBooking/Actions/RequestBooking.php:207-212 | Push só em pedido público; criado no painel não notifica |
| F125 | Lembrete automático de agendamento | parcial | backend/src/Domain/Orchestrator/ClientEmails/Actions/SendBookingReminders.php:27; Support/BookingEmails.php:21 | E-mail e push 20-28 h antes; sem antecedência configurável |
| F126 | Lembrete manual no agendamento com antecedência escolhida | falta | busca reminder/lembrete em frontend/src/Domain/Schedule e Client | — |
| F127 | Lembretes pontuais extras para qualquer agendamento futuro | parcial | frontend/src/Dashboard/UpcomingAppointmentCard.vue:21 | Só botão wa.me no próximo agendamento |
| F128 | Edição dos textos de mensagem com tags | falta | backend/src/Domain/Notification/Notifications/BookingEmailNotification.php:60 | Textos fixos em i18n |
| F129 | Mensagem de aniversário | falta | busca birthday/aniversar | Nem data de nascimento |
| F130 | Mensagem agendada para clientes | falta | backend/src/Domain/Orchestrator/ClientEmails/Actions/InviteClientsToRegister.php:20 | Só convite em lote |
| F131 | Compra de SMS | fora | decisão do dono | — |
| F132 | Lembretes por WhatsApp Business | fora | docs/brief.md:33 | Só wa.me manual (TodayAgendaCard.vue:36) |
| F133 | Disparo a partir de relatório (app) | falta | RequestBooking.php:212 | Envio por e-mail/push a uma lista; parte WhatsApp fora |
| F134 | Alertas de funcionamento | falta | busca holiday/alerta/aviso/notice | — |
| F210 | Gerar pontos por serviço do plano e do pacote | falta | busca loyal/fidelid/points/pontos | — |
| F211 | Pontos de fidelidade por serviço/produto | falta | backend/src/Domain/Settings/Models/Service.php:21 | — |
| F212 | Tela de fidelidade no app do cliente | falta | busca em frontend/src/Domain/Client | — |
| F213 | Resgate pelo cliente com token | falta | busca token/resgat | Tokens só de sessão |
| F214 | Validação de token na comanda | falta | busca token em CompleteAppointment e Finance | — |
| F215 | Aviso ao gestor quando o cliente resgata | falta | busca em Notification e Orchestrator | — |
| F216 | Token gerado pelo estabelecimento para cliente sem app | falta | busca token/resgat | — |
| F217 | Ajuste manual de pontos do cliente | falta | busca points/pontos | — |
| F218 | Expiração de pontos | falta | busca points/pontos | — |
| F224 | Pixel do Facebook no site | falta | busca fbq/facebook/pixel em frontend | — |
| F225 | Integração com gateway GalaxPay | fora | docs/brief.md:34 | — |
| F226 | ChatBot no WhatsApp | fora | docs/brief.md:33 | API oficial do WhatsApp |
| F227 | API do sistema para sites e apps externos | falta | backend/src/Domain/Identity/Actions/IssueSession.php | Só tokens de sessão |
| F228 | Totem no tablet | falta | busca totem/kiosk | Parte Pix seria fora |
| F229 | Cupons de desconto | falta | busca coupon/cupom | — |
| F230 | Planos e preços do sistema por nº de profissionais | fora do foco | backend/src/Domain/Catalog/Support/ProductLimits.php:7 | É o billing do linkcut (roadmap 12), fora do foco por decisão de 05/12 |
| F231 | Troca de titularidade da conta do sistema | falta | backend/src/Domain/Tenant/Actions/ShowOrganizationOwnerId.php:14 | Só leitura do dono |
| F232 | Wizard de cadastro inicial | tem | frontend/src/Domain/Onboarding/OnboardingView.vue:22 | contato, serviços, pronto |

## Assinaturas e pacotes
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F172 | Cadastro de plano de assinatura multi-unidades | falta | — | Busca sem resultado em backend/src/Domain, backend/database/migrations e frontend/src (termos: assinatura, plano, subscription, membership, clube, package). Nem o billing do SaaS aparece no código; só há comentário "Not a billing plan" em backend/src/Domain/Catalog/Support/ProductLimits.php:7 |
| F173 | Plano comum x plano recorrente | fora? | — | Não existe plano em nenhuma forma. A parte recorrente (link com cartão e cobrança automática) depende de cobrar o cliente final; a parte comum (registro manual) também está ausente |
| F174 | Tipo de vencimento do plano (data fixa ou base na contratação) | falta | — | Sem entidade de plano ou fatura em backend/src/Domain nem nas migrations |
| F175 | Itens do plano: desconto por serviço e limite de usos | falta | — | Sem resultado para desconto/uso de plano; só existe ProductLimits (teto técnico de fotos, não de uso) |
| F176 | Dias da semana de uso da assinatura | falta | — | Só há StaffTimeBlockRecurrence (backend/src/Domain/Team/Enums/StaffTimeBlockRecurrence.php), que é de bloqueio de profissional, não de plano do cliente |
| F177 | Plataformas de venda e apresentação do plano | falta | — | Sem resultado para plano/venda por canal |
| F178 | Venda de plano por link de contratação ou lista de assinantes | falta | — | Sem entidade de assinante. O link com cobrança por cartão seria fora |
| F179 | Cobrança recorrente só no cartão | fora | — | Cobrança recorrente no cartão é cobrança online pelo linkcut |
| F180 | Fatura única paga/não paga | falta | — | Sem entidade de fatura no backend/src/Domain |
| F181 | Pular fatura | falta | — | Sem entidade de fatura |
| F182 | Estornar fatura com documento de estorno | falta | — | Sem entidade de fatura; Finance tem só RecordServiceRevenue/RemoveServiceRevenue (backend/src/Domain/Finance/Actions) |
| F183 | Trocar plano do assinante | falta | — | Sem entidade de plano |
| F184 | Recobrar fatura recusada (inadimplência) | fora? | — | Depende de nova tentativa de cobrança na operadora/cartão |
| F185 | Renovar fatura após pulo e pagamento manual | falta | — | Sem entidade de fatura |
| F186 | Pausar e retomar cobrança na operadora | fora | — | Cobrança recorrente na operadora (cartão) |
| F187 | Cancelar assinatura | falta | — | Sem entidade de assinatura |
| F188 | Histórico de usos do plano | falta | — | Sem contagem de usos de plano |
| F189 | Trava de remoção de item com fatura em aberto | falta | — | Sem fatura nem vínculo item-assinatura |
| F190 | Pagamento manual da fatura de plano comum | falta | — | Sem fatura; o gestor não tem como registrar pagamento de plano |
| F191 | Bloqueio de agendamento do assinante (fora dos dias e inadimplente) | falta | — | Sem regra de plano no agendamento (busca em backend/src/Domain/Orchestrator e Team) |
| F192 | Renovação e compra via PIX no plano recorrente | fora | — | Pagamento online via PIX |
| F193 | Contratação e cancelamento pelo cliente no app | fora? | — | Contratação de plano recorrente envolve cobrança online. Sem assinatura no app do cliente (backend/src/Domain/Client, Orchestrator/ClientAppointments) |
| F194 | Retentativa de pagamento via cartão | fora | — | Cobrança recorrente no cartão |
| F195 | Visibilidade da assinatura (dias da semana e hint) | falta | — | Sem assinatura para exibir |
| F196 | Associação automática da assinatura à comanda | falta | — | Sem assinatura; Finance não tem vínculo comanda-plano |
| F197 | Alterar plano / atualizar valores de assinatura ativa | falta | — | Sem entidade de assinatura |
| F198 | Cadastro de pacote (itens, quantidade, validade, total) | falta | — | Sem resultado para pacote/package em backend/src, database/migrations e frontend/src. Catalog só tem Product.php |
| F199 | Pacote visível no app e vendável online | fora? | — | Parte "vendável online" é pagamento online (fora). Parte "visível no app" falta |
| F200 | Venda de pacote com pagamento integral | falta | — | Sem entidade de pacote; RecordServiceRevenue (backend/src/Domain/Finance/Actions) não cobre venda de pacote |
| F201 | Venda de pacote com pagamento posterior | falta | — | Sem entidade de pacote |
| F202 | Venda de pacote com pagamento parcial (débito na conta do cliente) | falta | — | Sem Conta do Cliente nem débito de cliente |
| F203 | Associação da comanda ao pacote | falta | — | Sem pacote para associar à comanda |
| F204 | Cancelamento de pacote com estorno | falta | — | Sem pacote |
| F205 | Cancelamento de pacote com crédito ao cliente | falta | — | Sem pacote nem crédito de cliente |
| F206 | Clube de Assinaturas (módulo) | falta | — | Parte de planos comuns (pagos no local) falta. Parte recorrente no cartão é fora |
| F207 | Clube de Clientes (descontos em grupo) | falta | — | Busca por desconto/cupom/clube/grupo em backend/src/Domain só achou comissão (Orchestrator/CommissionReport), não clube de clientes |
| F208 | Compra de pacotes por pagamento online | fora | — | Pagamento online com Conta Digital |
| F209 | Vincular assinatura a fatura externa (GalaxPay) | fora | — | Integração com gateway de pagamento. Sem resultado para galax/gateway em backend/src ou config |

## Produtos e estoque · Configurações
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F135 | Valor de venda diferenciado para profissionais | falta | backend/src/Domain/Catalog/Models/Product.php:16 | produto tem um único `price_in_cents`; sem preço por profissional |
| F136 | Cadastro de produto | parcial | backend/src/Domain/Catalog/Models/Product.php:15-17 | tem nome, preço, descrição, imagem, ativo, ordem; faltam marca, categoria, limite mínimo, comissão, fornecedor, preço profissional e quantidade inicial |
| F137 | Produto "Apenas para Uso" (consumo interno) | falta | backend/src/Domain/Catalog/Models/Product.php:15-17; backend/src/Domain/Settings/Models/Service.php:21 | busca de "uso"/"for_use" em backend/src e frontend/src: nada; sem flag e sem vínculo serviço-produto |
| F138 | Entrada de estoque com opções financeiras | falta | busca "estoque\|stock" em backend/src e frontend/src: zero | não existe módulo de estoque (RecordServiceRevenue.php:28 é custo de serviço) |
| F139 | Saída manual de estoque (ajuste ou perda) | falta | mesma busca de F138: zero | não existe módulo de estoque |
| F140 | Reserva de estoque na comanda aberta | falta | backend/src/Domain/Orchestrator/CompleteAppointment/Actions/CompleteAppointment.php:49-50 | comanda soma só `price_in_cents`/`cost_in_cents` de serviços; sem produto nem reserva |
| F141 | Produto consignado | falta | busca "consign" em backend/src e frontend/src: zero | sem fluxo de consignação |
| F142 | Combos de produtos | falta | busca "combo" em backend/src e frontend/src: zero | sem entidade de combo de produto |
| F143 | Leitor de código de barras | falta | busca "barcode\|código de barras": zero; Product.php:15-17 sem campo de código | nada encontrado |
| F144 | Estoque no app só para consulta | falta | backend/src/Domain/Catalog/Models/Product.php:15-17 | produto não tem quantidade de estoque |
| F164 | Parâmetros numerados que ligam recursos | parcial | backend/src/Domain/Settings/Models/BookingSettings.php:15 | há configs de agenda (intervalo, janela, férias); faltam parâmetros que ativam recursos opcionais |
| F165 | Programar alteração de valor do serviço | falta | backend/src/Domain/Settings/Models/Service.php:21 | preço único sem data de vigência; busca "programad\|scheduled": zero |
| F166 | Desconto do serviço por dia da semana e horário | falta | backend/src/Domain/Settings/Models/Service.php:21 | busca "desconto\|discount" em Settings: zero; os "descontos" existentes são de comissão (PresentCommissionReport.php:21) |
| F167 | Cadastro de serviço (campos) | parcial | backend/src/Domain/Settings/Data/ServiceInputData.php:21-31 | tem nome, tempo (5-240, múltiplo de 5), valor e custo; faltam tempo de retorno, fidelidade e comissão no cadastro (comissão em CommissionRule.php:16) |
| F168 | Autenticação em duas etapas | tem | backend/src/Domain/Identity/Enums/TwoFactorChannel.php:9-10 | código por e-mail; canal SMS é "fora" |
| F169 | Alterar senha do WebAdmin | falta | backend/src/Domain/Identity/Routes/api.php:12-15 | rotas autenticadas só têm me, two-factor-channel e logout; troca de senha só para cliente (Client/Routes/api.php:26) |
| F170 | Tipo de atendimento (agendamento, ordem de chegada ou lista de espera) | falta | backend/src/Domain/Settings/Models/BookingSettings.php:15 | busca "ordem de chegada\|lista de espera\|waitlist\|fila": zero (ver F11, F20) |
| F171 | Categorias de profissional, produto e serviço | falta | Product.php:15-17; Service.php:21; Team/Models/Staff.php:19-25 | busca "categor": sem categoria nos três |
