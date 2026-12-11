# 0010 T1 — gates (rotina 11/12 18:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test` passed no projeto todo (linkcut-verificador, 2 rodadas) |
| G2 testes + arquitetura | ✅ | suíte completa 564 testes, 2776 asserções, 0 falhas/erros depois da correção (antes: 561/2750). Os testes aparecem como WARN só por `file_get_contents(backend/.env)`: não há `.env` na nuvem (rodado com `APP_LOCALE=pt_BR` e `APP_KEY` gerado no shell). `StaffInactiveAccessTest` 8 testes/61 asserções; `ArchitectureTest` passa sem edição; `QueryBudgetTest` sem falha |
| G3 front | ✅ | `npm run typecheck` ok; vitest 98 arquivos/534 testes; build ok (front só ganhou a chave `STAFF_INACTIVE`) |
| G4 dependências | ✅ | sem dependência nova; `npm audit` e `composer audit` com avisos pré-existentes |
| G5 ACs | ✅ | AC22 em `StaffInactiveAccessTest::test_removed_barber_cannot_sign_in_and_can_after_restore` + barbeiro movido, dona, unidade B — `07-revisao-tarefa-1.md` |
| G6 isolamento/segurança | ✅ | `test_removing_a_record_of_unit_a_does_not_affect_a_barber_of_unit_b`; checagem só na ficha da unidade de entrada (`IsStaffRemovedInUnit`) |
| G7 performance | n.a. | sem rota pública nova; login/refresh ganham 1-2 consultas constantes, sem N+1 (revisor) |
| G8 navegador | n.a. | sem tela; roteiro de smoke opcional em `00-status.md` |
| G9 escopo | ✅ | arquivos do recorte + `apiErrorCode.ts`/`useApiErrors.ts` (necessários para a chave aparecer na tela) e `CompleteSignIn.php` (correção do MAIOR) |
| G10 revisão independente | ✅ | `linkcut-revisor` (modelo padrão, tarefa de segurança), ciclo 1: APROVADA; 4 MENOR aceitos |

Ciclos de correção: 1. MAIOR A1 do ciclo 0: o 2º passo do login (`CompleteSignIn`) emitia sessão sem consultar o gate, e a revogação não fechava os desafios 2FA abertos (janela de 10 min). Corrigido nos dois pontos, com 2 testes. M2 (revogava em inativo→inativo), M3 (transação) e M4 (testes mais fortes) corrigidos.

MENOR aceitos (sem ação): M1 `RefreshSession` checa o gate antes do "token revogado" (removido com token revogado recebe 403 em vez de 401; necessário para o AC22); M5 pasta `Identity/Contracts/` (padrão do repo é `Support/`); N1 `CompleteSignIn.php:38` faz `User::query()` no orquestrador (o ideal é `VerifiedUserData` levar o `role`); N2 `UpdateTeamStaffActive.php:41` usa `FindStaffById` (carrega permissões e não trava a linha; 2 consultas a mais no PATCH).
