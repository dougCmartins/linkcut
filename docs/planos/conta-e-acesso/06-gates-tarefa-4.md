# Gates da tarefa 0010 T4 — Lixeira: tela (commit 29bfa14)

## Gates

| Gate | Veredito | Evidência |
|---|---|---|
| G5 (ACs) | ✅ | AC47 coberto por `TeamView.test.ts` › "the owner sees the two tabs...", "\"Remover\" asks for confirmation, then moves the barber to Removidos" (0 PATCH antes de confirmar), "the 409 for upcoming appointments lists them and keeps the barber", "\"Restaurar\" brings the barber back to Ativos", "a 409 STAFF_ACTIVE_ELSEWHERE on restore...", "a barber sees no tabs, no Remover and no Restaurar", estado vazio. Carregando/erro: ver MENOR 3. |
| G6 (contrato/fronteiras/i18n) | ✅ | PATCH `team/staff/{id}/active` existe (backend/src/Domain/Orchestrator/StaffInvite/Routes/api.php:12); 409 com `data.appointments` vem de UpdateTeamStaffActive.php:51 e é lido em staffMove.api.ts:144-148; `STAFF_ACTIVE_ELSEWHERE` mapeado em useApiErrors.ts:47 e pt-BR.ts:936; `removed_at` vem em StaffPhotoUrls.php:46 e RemoveStaffTest.php:56; textos em pt-BR.ts:1050+; `team.inactive` mantido (pt-BR.ts:1052, TeamView.vue:240); sem mudança em DS, backend ou ToggleSwitch. |
| G10 (qualidade do diff) | ✅ | Sem N+1, sem segredo, sem texto solto; testes AAA e com asserção de comportamento. Só MENORes. |

## Achados

Nenhum IMPORTANTE.

MENOR
1. frontend/src/Domain/Team/TeamView.vue:244 — o botão "Remover" exige `member.active`. Um barbeiro `active=false` e `removed_at=null` (movido ou emprestado) fica na aba Ativos como "Inativo" e sem controle nenhum. Antes o ToggleSwitch permitia reativá-lo. O backend prevê esse caso (RemoveStaffTest.php:207-225). Confirmar que o fluxo de mover/emprestar cobre a volta; senão há regressão.
2. frontend/src/Domain/Team/TeamView.vue (`visibleMembers`, linha ~ `const visibleMembers`) — para barbeiro a lista é `team.members` inteira, então removidos aparecem como "Inativo". O comportamento já era assim, mas o teste "a barber sees no tabs..." não afirma que "Gone Barber" some ou fica. Fixar a decisão com asserção.
3. frontend/src/Domain/Team/RemovedStaffList.vue:20-21 — `error` e `notice` são locais. Somem ao trocar de aba, e não há teste do estado "carregando" da aba Removidos nem do botão "Restaurando…" desabilitado.
4. frontend/src/Domain/Team/TeamView.vue (BaseSheet de remoção) — no 409 o alerta (`staffHasUpcomingAppointments`) e o `blockingTitle` repetem a instrução "passe para outro barbeiro". Redundante, mas não é um defeito.

## Veredito
APROVADA (0 IMPORTANTE, 4 MENOR).
