# Revisão independente - tarefa 0010 T3 (commit a32d045)

Veredito: APROVADA (0 CRITICAL, 0 IMPORTANTE, 4 MENOR).

Rodado: `php artisan test --filter=RemoveStaff` = 19 testes, 113 asserções, sem falha (só warnings de falta de backend/.env). Demais gates conforme recebidos (não reexecutados).

## ACs

| AC | Status | Prova |
|---|---|---|
| AC21 recusa 409 + dados + nada muda | ✅ | RemoveStaffTest › test_removal_is_refused_with_upcoming_appointments (:305; checa active, removed_at, tokens, sessão /api/me, contagens, lista pública) |
| AC21 restaurar nunca bloqueado | ✅ | RemoveStaffTest › test_restore_is_not_blocked_by_upcoming_appointments |
| AC21 outro profissional/unidade/status/data não bloqueia | ✅ | RemoveStaffTest › test_bookings_that_do_not_belong_to_the_barber_here_do_not_block_removal (:351) |
| AC25 409 STAFF_ACTIVE_ELSEWHERE e nada muda | ✅ | RemoveStaffTest › test_restore_is_refused_when_active_in_another_unit (:371) |
| AC25 ficha irmã inativa não bloqueia | ✅ | RemoveStaffTest › test_restore_is_allowed_when_the_other_row_of_the_login_is_inactive |
| AC20 própria ficha segue 422 | ✅ | RemoveStaffTest › test_owner_cannot_remove_self (:109), verde |

Contagem: 6 ✅ / 0 ❌.

## Pontos de atenção respondidos

- Exceção reaproveitada: UpdateTeamStaffActive.php:11 importa Orchestrator\StaffMove\Exceptions. Ambos são subdomínios de Orchestrator, e a tarefa permitiu "a exceção existente"; MoveStaff/ManageLoan/ReturnFromLoan já a usam. Aceitável, com a ressalva do achado 1.
- Ordem na transação: UpdateTeamStaffActive.php:42-55. A checagem de futuros vem antes de updateStaffActive e de revokeUserSessions; ao lançar, a transação reverte e nada foi escrito. OK.
- withoutTenantScope: UpdateStaffActive.php:45-49 filtra por `user_id` da ficha e `tenant_id !=` a atual, ou seja, só o mesmo login. Não vaza outras pessoas.
- Própria ficha: UpdateTeamStaffActive.php:47 pula futuros quando `$current->user_id === $user->id` (ambos int; StaffData.php:14 é ?int), então o 422 de UpdateStaffActive.php:24 é mantido.
- ListUpcomingStaffBookings.php:21-27 é uma query sobre BookingRequest com escopo de tenant; custo constante (G7).

## Achados

1. MENOR - backend/src/Domain/Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php:11 - dependência lateral para StaffMove\Exceptions. Se o StaffMove mudar a exceção, a remoção muda junto. Considerar mover a exceção para local compartilhado (Schedule ou Orchestrator/Support) numa tarefa futura. Regra: fronteiras de domínio (arquiteto-software §1).
2. MENOR - backend/src/Domain/Team/Actions/UpdateStaffActive.php:29-31 - checagem "ativa em outra unidade" e update sem trava; dois restaurares simultâneos em unidades diferentes podem passar ambos (TOCTOU). Não verificado se há índice único que impeça. Mitigação possível: lockForUpdate nas fichas do user_id.
3. MENOR - backend/src/Domain/Team/Tests/Feature/RemoveStaffTest.php:371-388 - nenhum teste prova que a consulta ignora ficha ativa de OUTRO user_id em outra unidade (o filtro `user_id` em UpdateStaffActive.php:46 não é exercitado em negativo). Adicionar caso.
4. MENOR - docs/planos/conta-e-acesso/06-gates-tarefa-3-g7.md - cita UpdateStaffActive.php:109-113, mas o arquivo tem 51 linhas; o correto é :43-50 (e :45-49 para a query).

Observação: AC20 e AC21 têm tratamento distinto por design (self = 422, não 409); coberto por teste.
