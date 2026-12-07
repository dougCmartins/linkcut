# 08 - Performance, tarefa 2 (privacidade-agenda-barbeiro)

Recorte: `GET /api/schedule/requests?status=pending` e `GET /api/schedule/today`, rotas em `backend/src/Domain/Orchestrator/StaffAgenda/Routes/api.php:7-8`. Mesmas rotas de antes, só com escopo. Sem rota pública nova e sem endpoint novo de lista.

Método: teste PHPUnit temporário (apagado; `git status --short` não o lista) com `DB::enableQueryLog()`, SQLite de teste, uma chamada de aquecimento e uma medida. Bookings criados em trios (barbeiro sem chave, barbeiro com chave, dono), então n=3 dá 9 itens no escopo da unidade; n=30 dá 90.

| Perfil | Rota | Consultas (3 por tipo) | Consultas (30 por tipo) | Itens devolvidos (3 / 30) | Veredito |
|---|---|---|---|---|---|
| Dona | requests?status=pending | 3 | 3 | 9 / 90 | constante |
| Dona | today | 3 | 3 | 9 / 90 | constante |
| Barbeiro sem `see_unit_agenda` | requests?status=pending | 7 | 7 | 3 / 30 | constante |
| Barbeiro sem `see_unit_agenda` | today | 7 | 7 | 3 / 30 | constante |
| Barbeiro com `see_unit_agenda` | requests?status=pending | 7 | 7 | 9 / 90 | constante |
| Barbeiro com `see_unit_agenda` | today | 7 | 7 | 9 / 90 | constante |

Consultas do barbeiro (7): 2 de tenant (middleware), `staff` por `user_id`, `staff_permissions` em lote, a lista de `booking_requests`, e de novo `staff` por `user_id` + `staff_permissions`. A dona faz 2 de tenant + a lista.

Fora do ponto de referência: `docs/performance.md:34-35` registra 1 consulta para pedidos pendentes e agenda do dia (sem contar o middleware de tenant, que a medida aqui conta).

## Achados

- Custo extra do barbeiro sobre a dona: +4 consultas constantes, não 1-2 como dizia o plano. A busca do `staff` (com `permissions`) aparece 2 vezes com o mesmo SQL. Uma é de `FindStaffByUser::handle` chamado por `ResolveAgendaScope` (`ResolveAgendaScope.php:36`, `FindStaffByUser.php:15-21`). A outra eu não atribuí a nenhum chamador dentro de `src` (`FindStaffByUser` só é injetado em CommissionReport, CompleteAppointment e `ResolveAgendaScope`; o SQL idêntico sugere middleware ou resolução de usuário). Não investiguei além disso.
- Sem N+1: a lista é uma consulta só (`ListBookingRequests.php:25-31`, `ShowTodayAgenda.php:22-27`) e `BookingRequestData::collect` não gerou consultas por item (7 com 3 e com 30).
- `ListBookingRequests` tem teto de 200 linhas (`ListBookingRequests.php:18,30`); `ShowTodayAgenda` não tem teto, mas é limitado a um dia.

Justificativa para o plano ("1-2 consultas constantes extras, sem entrada nova no QueryBudgetTest"): o número de consultas não depende de itens, então nenhuma entrada nova é necessária. Mas o custo real é 4 extras (2 buscas de staff, cada uma com permissions), não 1-2; o plano deve citar 4, ou a duplicação deve ser removida.

## G7

- Consultas: constante com o número de agendamentos para os 3 perfis e as 2 rotas. Aprovado.
- k6 (`loadtest/public.js`): n.a., não há rota pública tocada. O dono roda, se quiser: `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js`.
- Lighthouse: n.a., não há página pública tocada.
- Verificação do `QueryBudgetTest` não rodada nesta medida (sem entrada nova a validar).

Veredito G7: ✅ (constante), com ressalva de documentação: o custo extra do barbeiro é 4 consultas, não 1-2.
