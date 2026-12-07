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
