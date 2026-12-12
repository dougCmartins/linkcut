# G7 (performance) - tarefa 0010 T3

Veredito: APROVADO. A recusa não adiciona N+1.

Rota: `PATCH /api/team/staff/{id}/active` (backend/src/Domain/Orchestrator/StaffInvite/Routes/api.php:12). Nenhuma rota pública e nenhuma lista foi alterada, então k6 e Lighthouse são n.a.

Medição: teste temporário fora do repositório (já apagado), com `DB::enableQueryLog`, SQLite em memória, `Notification::fake`, data congelada.

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Remover, 0 atendimentos futuros (200) | n.d. (sem referência em docs/performance.md) | 15 queries | ok |
| Remover, 1 atendimento futuro (409, recusa) | n.d. | 5 queries | ok |
| Remover, 5 atendimentos futuros (409, recusa) | n.d. | 5 queries | ok, constante (1 -> 5 não cresce) |
| Restaurar, com a consulta de ficha ativa em outra unidade (200) | n.d. | 11 queries | ok |
| `--filter=QueryBudget` | verde | 11 testes, 47 asserções, 0 falhas | ok, com ressalva |

- A recusa usa uma única query sobre `booking_requests` (backend/src/Domain/Schedule/Actions/ListUpcomingStaffBookings.php:21-27). O mapeamento em memória não acessa relação nenhuma.
- A consulta de "ativa em outra unidade" é um único `exists()` (backend/src/Domain/Team/Actions/UpdateStaffActive.php:109-113). Ela roda só ao restaurar uma ficha com `user_id`.
- Ressalva: os 11 testes do QueryBudgetTest passam, mas aparecem como WARN. O motivo é `file_get_contents(backend/.env)` falhar, porque não há .env na nuvem. É do ambiente, não do diff. O dono pode rodar `php artisan test --filter=QueryBudget` localmente, com .env, para ver sem warnings.
- O QueryBudgetTest não cobre esta rota. Como o custo é constante, não é achado bloqueante. Se quiser travar o orçamento, um caso novo no QueryBudgetTest com 1 e 5 atendimentos pode ser adicionado depois.
