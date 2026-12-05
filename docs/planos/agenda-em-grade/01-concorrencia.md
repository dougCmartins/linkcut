# agenda-em-grade — concorrência (recorte do catálogo)

Fonte: `../concorrencia/00-catalogo.md` (AppBarber/AppBeleza), conferido em 2026-12-05.

| ID | Área | Funcionalidade | Como o concorrente faz | Regra/limite | Fonte |
|---|---|---|---|---|---|
| F01 | Agenda | Bloquear horário rápido | Marca a opção "Bloquear horário", clica no horário ou arrasta o mouse sobre vários | "desmarque a opção Bloquear horário para voltar a utilizar a agenda normalmente" | Como bloquear e desbloquear… .pdf, p.1-2 |
| F04 | Agenda | Desbloquear um horário | Clica sobre o bloqueio na agenda e escolhe "Desbloquear" | — | Como bloquear e desbloquear… .pdf, p.4 |
| F06 | Agenda | Agenda cinza/preta sem horário de trabalho | Coluna do profissional fica cinza/preta e não permite agendar se não há horário no dia da semana | "não tem horário de trabalho configurado para esse dia da semana" | A agenda está aparecendo toda cinza… .pdf, p.1 |
| F07 | Agenda | Agenda com vários profissionais selecionados | A agenda mostra os "Profissionais selecionados" lado a lado | citada de passagem | A agenda está aparecendo toda cinza… .pdf, p.1 |
| F10 | Agenda | Cores dos agendamentos na agenda | Existe artigo sobre o significado das cores dos agendamentos | citada de passagem | A agenda está aparecendo toda cinza… .pdf, p.6 |
| F12 | Agenda | Cancelar agendamento e cancelar comanda | Existe artigo "Como faço para cancelar um agendamento? E uma comanda?" | citada de passagem | Como reabrir uma comanda… .pdf, p.4 |

## No linkcut hoje (de `../concorrencia/01-lacunas.md`)
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F01 | Bloquear horário rápido | falta | frontend/src/Domain/Team/StaffBlocksSection.vue:66-110 | bloqueio só por formulário; sem grade com clique/arrasto |
| F04 | Desbloquear clicando | parcial | frontend/src/Domain/Team/StaffBlocksSection.vue:73 | "Desbloquear" na lista, não na agenda |
| F06 | Aviso de dia sem horário | parcial | frontend/src/Domain/Team/StaffHoursSection.vue:15 | aviso só quando todos os dias estão fechados |
| F07 | Vários profissionais lado a lado | parcial | frontend/src/Domain/Schedule/useAgendaTeam.ts:37,47 | filtro por um profissional |
| F10 | Cores por status | parcial | frontend/src/Dashboard/TodayAgendaCard.vue:48,52 | só concluído e cancelado |
| F12 | Barbeiro cancela agendamento | falta | backend/src/Domain/Schedule/Routes/api.php:8-10 | só o cliente cancela (CancelBookingRequest.php:17) |
