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
