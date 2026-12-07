# Agenda: criar pelo painel, recorrente, encaixe e exceções — concorrência

Recorte de `docs/planos/concorrencia/00-catalogo.md` (e `01-lacunas.md` para o estado do linkcut), conferido em 2026-12-07. Só li o que está citado aqui; o catálogo inteiro não foi relido. Concorrente único nas fontes: AppBarber/AppBeleza. "Não informado" = a fonte não diz.

Abreviações das fontes (como no catálogo): COM = `Comandas_Agendamentos.md`; PROF = `Profissionais.md`; PRO = `relatorio-appbarber-app-pro.md`; GER = `relatorio-appbarber-geral.md`; MOD = `Módulos e Integrações.md`. Seção = título numerado do artigo no relatório.

## Funcionalidades do módulo

| ID | Funcionalidade | Como o concorrente faz | Regra/limite citado | Fonte | linkcut hoje (01-lacunas.md) |
|---|---|---|---|---|---|
| F08 | Agendamento recorrente (criar) | Aba "Agenda Recorrente" com Data início, Hora, Profissional, Serviço, Cliente, Periodicidade e Quantidade; relata sucesso/falha por ocorrência | Cliente obrigatório. Limite de quantidade e lista de periodicidades: não informado | `00-catalogo.md:256` (linha F08 em "Fontes adicionais"); COM, "3. Como crio um agendamento recorrente?" | falta: `backend/src/Domain/Schedule/Routes/api.php:9-10` só tem GET |
| F09 | Agendamento recorrente (cancelar) | Mesma aba, "Tipo" = Cancelar; informa Dia Início e Dia Fim; cancela parcial ou total | Aviso ao cliente: não informado | `00-catalogo.md:257`; COM, "4. Como cancelo um agendamento recorrente?" | falta: sem série (`Schedule/Routes/api.php:8-10`) |
| F59 | Encaixe (agendamento forçado) | Botão próprio no WebAdmin (e no app AppBarber PRO) agenda ignorando choque de horário e jornada; aparece em marrom | O encaixe reserva o horário, indisponível ao cliente no app. Se ignora também férias/folga da casa: não informado | `00-catalogo.md:72`; COM, "2. Como faço um encaixe na minha agenda?"; `00-catalogo.md:297` (também no app PRO) | falta: busca encaixe/walk-in/overbook/force em `backend/src`: nada |
| F10 | Cores dos agendamentos (parte do encaixe) | Preto = limites/intervalos da jornada (sem agendar, exceto encaixe, invisível ao cliente); marrom = encaixe | Legenda completa não listada | `00-catalogo.md:258`; COM, "12. Qual é o significado das cores dos agendamentos" | parcial: `frontend/src/Dashboard/TodayAgendaCard.vue:48,52` só marca concluído e cancelado |
| F60 | Tempo padrão da agenda | Parâmetro em minutos define linhas da agenda, duração permitida dos serviços, blocos da jornada e horários no app | Ao alterar, revisar tempos dos serviços para evitar "buracos"; o sistema não ajusta sozinho | `00-catalogo.md:73`; COM, "14. O que é o tempo padrão da agenda?" | parcial: só `slot_interval_minutes` (`backend/src/Domain/Settings/Actions/ShowScheduleSettings.php:43`); sem validação contra a duração dos serviços |
| F61 | Horário de trabalho por período (exceção) | Em Horário de Trabalho > "Por Período", define data início/fim e horários que sobrescrevem a jornada fixa só naquele intervalo | Um único dia: clicar duas vezes no mesmo dia. Diferente da jornada fixa: o artigo não diz como o intervalo (break) entra | `00-catalogo.md:74`; PROF, "16. Quero um horário de trabalho diferente… data específica" | falta: `backend/src/Domain/Team/Models/StaffBusinessHour.php:17` só tem jornada semanal |
| F124 | Notificação de agendamento ao profissional | Aviso no app e depois no WebAdmin quando horário é agendado; gestor recebe de todos, não-gestor só os seus | Autor do agendamento não é notificado; parâmetro 6 ativo; profissional conectado ao app | `00-catalogo.md:137`; COM, "7. Notificações de Agendamento, como elas funcionam?" | parcial: push só em pedido público (`backend/src/Domain/Orchestrator/PublicBooking/Actions/RequestBooking.php:207-212`); criado no painel não notifica |

## Linhas vizinhas que moldam decisões deste módulo

| ID | Por que importa aqui | Fonte | linkcut hoje |
|---|---|---|---|
| F120 | Cliente cadastrado pelo profissional: nome completo e celular obrigatórios; CPF, aniversário, e-mail e senha opcionais; cliente só acessa o app se houver e-mail e senha. Base da pergunta "cliente sem e-mail" (D2) | `00-catalogo.md:133` (PRO, 2.4 Cadastros no Aplicativo) | falta: `backend/src/Domain/Client/Routes/api.php:10-29` |
| F102 | Contas de cliente vinculadas pelo celular. Hoje o cliente é achado só por e-mail | `00-catalogo.md:115` (CLI, "1. Como meu cliente pode usar o aplicativo?") | falta: `backend/src/Domain/Client/Actions/FindOrCreateClient.php:20-22` |
| F12 | Cancelar agendamento exige motivo obrigatório no concorrente (relevante para cancelar série; fora do MVP aqui) | `00-catalogo.md:262` (COM, "9. Como faço para cancelar um agendamento?") | falta (barbeiro/dona cancelar): coberto pela 0007 T4 |
| F64 | Encaixe criado pela comanda (cria agendamento do tipo ENCAIXE sem considerar choque). Fora do MVP | `00-catalogo.md:77` (PRO, 2.5 e 2.9) | falta |
| F125 | Lembrete automático de agendamento só dispara quando o cliente agenda pelo app (concorrente); no linkcut o lembrete vale para qualquer confirmado com e-mail | `00-catalogo.md:138` (MSG, 2.1) | parcial: `backend/src/Domain/Orchestrator/ClientEmails/Actions/SendBookingReminders.php:27` |

## Lacunas das fontes (não inventar)
- Limite máximo de ocorrências da série e periodicidades aceitas pelo concorrente: não informado (F08).
- Se o cliente é avisado ao ser agendado pela dona ou ao ter a série cancelada: não informado (F08, F09).
- Se o encaixe ignora férias, e quem pode usá-lo além do gestor: só consta que existe no WebAdmin e no app do profissional (F59); permissão por perfil: não informado.
- Como o horário por período trata intervalo (break) e conflito com agendamentos já marcados: não informado (F61).
