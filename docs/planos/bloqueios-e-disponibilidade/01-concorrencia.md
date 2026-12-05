# bloqueios-e-disponibilidade — concorrência (recorte do catálogo)

Fonte: `../concorrencia/00-catalogo.md` (AppBarber/AppBeleza), conferido em 2026-12-05.

| ID | Área | Funcionalidade | Como o concorrente faz | Regra/limite | Fonte |
|---|---|---|---|---|---|
| F05 | Agenda | Desbloquear horários de um período | Aba "Desbloquear horário": datas inicial/final, horários de início/fim e profissional | Remove os bloqueios do período só para o profissional escolhido | Como bloquear e desbloquear… .pdf, p.5 |
| F49 | App do profissional | Bloquear/desbloquear horários pelo aplicativo | Existe artigo "Como bloquear horários pelo aplicativo" (AppBarber PRO / AppBeleza PRO) | citada de passagem | Como bloquear e desbloquear… .pdf, p.5 |
| F55 | Configurações | Serviços disponíveis só em certos dias da semana | Existe artigo "Como disponibilizar serviços apenas em determinados dias da semana?" | citada de passagem | Como bloquear e desbloquear… .pdf, p.6 |

## No linkcut hoje (de `../concorrencia/01-lacunas.md`)
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F05 | Desbloquear período | falta | backend/src/Domain/Team/Actions/DeleteStaffTimeBlock.php:19-22 | remove um bloco por id; sem lote |
| F49 | Barbeiro bloqueia pelo celular | falta | backend/src/Domain/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:27,44 | bloqueio só da dona (ensureOwner) |
| F55 | Serviço só em certos dias | falta | (busca em Catalog e Settings) | só horário de funcionamento |
