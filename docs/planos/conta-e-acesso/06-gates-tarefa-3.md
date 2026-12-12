# 0010 T3 — gates (rotina 12/12 13:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test` passed (linkcut-verificador) |
| G2 testes + arquitetura | ✅ | `php artisan test` completo: 584 testes, 2893 asserções, 0 falhas (+5 da `RemoveStaffTest`). Warnings só do ambiente (sem `backend/.env` na nuvem); `ArchitectureTest` verde sem edição; `RemoveStaff` 19 testes, `StaffMove` verde |
| G3 front | ✅ | `npm run typecheck` ok, `npx vitest run` 534 passed, `VITE_API_URL=/api npm run build` ok |
| G4 dependências | ✅ | sem dependência nova; `composer audit --no-dev` 11 advisories pré-existentes; `npm audit --omit=dev` 5 pré-existentes (cadeia `@intlify`/`vue-i18n`) |
| G5 ACs | ✅ | AC21 (`test_removal_is_refused_with_upcoming_appointments`, `test_restore_is_not_blocked_by_upcoming_appointments`), AC25 (`test_restore_is_refused_when_active_in_another_unit`, `test_restore_is_allowed_when_the_other_row_of_the_login_is_inactive`), AC20 mantido — `07-revisao-tarefa-3.md` |
| G6 isolamento | ✅ | `test_bookings_that_do_not_belong_to_the_barber_here_do_not_block_removal` (outro profissional, outra unidade, concluído, passado); consulta `withoutTenantScope` limitada ao `user_id` da ficha |
| G7 performance | ✅ | remover recusado: 5 queries com 1 ou 5 futuros (constante); restaurar 11; `QueryBudgetTest` verde — `06-gates-tarefa-3-g7.md` |
| G8 navegador | n.a. | sem tela (a tela da lixeira é a T4) |
| G9 escopo | ✅ | arquivos do recorte; `useApiErrors.ts`/`apiErrorCode.ts` (+1 linha cada) para a chave i18n ser usada, mesmo padrão do `StaffInactive` |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet), ciclo 0: APROVADA; 0 IMPORTANTE, 4 MENOR |

Ciclos de correção: 0.
MENOR abertos: 1 `UpdateTeamStaffActive.php:11` usa a exceção de `Orchestrator\StaffMove` (acoplamento lateral, aceito); 2 `UpdateStaffActive.php:29-31` checagem sem trava (corrida em restaurações simultâneas); 3 `RemoveStaffTest.php:371-388` sem teste negativo de ficha ativa de outro `user_id`; 4 `06-gates-tarefa-3-g7.md` cita linhas erradas (`:109-113`; o certo é `:43-50`).
Escolha do executor aceita: remover a própria ficha pula a checagem de futuros e mantém o 422 `CANNOT_DEACTIVATE_SELF` (AC20). Texto novo: `errors.api.staffActiveElsewhere` = "Este barbeiro já está ativo em outra unidade. Nada mudou."
