# Revisão independente, tarefa 0010 T9 (G5, G6, G10)

Base: `git diff origin/main` (26 arquivos), leitura do código e dos testes. Não rodei os testes: a coluna "prova" cita o teste e as saídas de gate recebidas (13 testes/93 asserções verdes).

## ACs

| AC | Prova (arquivo › método) | Código | |
|---|---|---|---|
| AC28 | `RequestOwnershipTransferTest.php:37-61` › `test_owner_requests_transfer_to_eligible_barber` (201, `pending`, `expires_at` = +7d, `assertSentTo` 1x) | `RequestOwnershipTransfer.php:44-91` | ✅ |
| AC29 | `:63-77` › `test_wrong_password_creates_nothing` (422 em `password`, 0 pedidos, nada enviado) | `RequestOwnershipTransfer.php:55`, `EnsureUserPassword.php:19-20` | ✅ |
| AC30 | `:79-93` › `test_barber_cannot_request_transfer` (403 `OWNER_REQUIRED`) | `RequestOwnershipTransfer.php:48-50` | ✅ |
| AC31 | `:95-125` › `test_ineligible_targets_are_refused` (a própria dona, removido, ficha desligada, sem ficha, inexistente, outra organização; 422 `OWNERSHIP_TRANSFER_INVALID_TARGET`). "Convite pendente" não tem `user_id`, só entra como "inexistente/sem ficha" (comentário `:111`). | `ListOwnershipCandidates.php:20-28` | ✅ |
| AC32 | `:127-143` › `test_only_one_pending_transfer` (409 `OWNERSHIP_TRANSFER_PENDING`); corrida: `:164-182` prova o UNIQUE direto | `RequestOwnershipTransfer.php:58-64,78-80`; migration `:28` | ✅ |
| AC38 (cancelar) | `:264-294` › `test_owner_cancels_and_target_declines`: `canceled`, `resolved_at`, `pending_organization_id` NULL, papéis e `owner_user_id` intactos, alvo vê `incoming: null`, 404 no segundo cancel, novo pedido liberado | `CancelOwnershipTransfer.php:26-54` | ✅ (ver nota) |
| AC41 | `:184-210` › `test_transfer_is_scoped_to_the_organization` (GET, cancel e POST da org A não alcançam a B; alvo de B só vê o seu) e `:212-226` | `where organization_id` em `Show.php:34-36`, `Cancel.php:39-42`, `Request.php:58-61`, `List.php:23-24` | ✅ |
| AC43 | `:228-239` › `test_no_candidates_for_an_individual_account` (`assertExactJson` com `candidates: []`). A "tela" é T11. | `ShowOwnershipTransfer.php:38-45` | ✅ |
| AC44 | `:296-315` › `test_deleting_the_account_removes_transfers` (apaga a org A, a da B fica); FK cascade nas 3 colunas, migration `:24-26` | migration | ✅ |

Contagem: 9 linhas (AC28-32, AC38 parcial, AC41, AC43, AC44), todas ✅, 0 ❌.

Nota AC38: a prova pelo estado (pedido `canceled`, `incoming` nulo, cancelar de novo dá 404) é aceitável nesta tarefa, porque a rota `accept` só nasce na T10. Um POST em `.../accept` hoje daria 404 por rota inexistente, o que não provaria nada. T10 precisa provar o "alvo não aceita mais: 404" de verdade, com a rota real.

## Gates

- G5 (ACs e testes): ✅
- G6 (arquitetura, isolamento, segurança): ✅. Domínio novo em `Orchestrator`, sem toque em `Tenant`/`Identity` (nenhum arquivo deles no diff). Escopo sempre por `organization_id` do usuário logado. O e-mail só vai a um `to_user_id` validado pela lista de candidatos da organização (`Request.php:65,82`). A lista junta `tenants.organization_id` e `users.organization_id` (`List.php:23-24`). Envelope: exceções de domínio com `getErrorCode`/`getHttpStatus` (409, 422, 404) e `OwnerRequiredException` reaproveitada. Pedido único: UNIQUE `pending_organization_id` anulado em cancelar e expirar (`Cancel.php:48`, `Expire.php:21`); a corrida cai em `UniqueConstraintViolationException` e vira 409 (`Request.php:78-80`).
- G10 (revisão de diff): ✅ com 0 IMPORTANTE e 6 MENOR.

## IMPORTANTE

Nenhum.

## MENOR

1. `backend/src/Domain/Orchestrator/OwnershipTransfer/Routes/api.php:9-11`: a rota POST confere a senha da dona sem limite de tentativas. Um token roubado pode adivinhar a senha e passar a conta. Existe `throttle:password-change` (5/min por usuário, `AppServiceProvider.php:70`, usado em `Identity/Routes/api.php:15`). `DELETE /account` tem a mesma lacuna, então é coerente com o resto, mas convém aplicar o limiter no POST.
2. `Actions/CancelOwnershipTransfer.php:39-50`: lê o pedido e depois faz `update` sem condição de status e sem transação. Quando a T10 aceitar, um cancel simultâneo pode sobrescrever o `accepted`. Correção: `update` condicional (`where status = pending`, checando as linhas afetadas) ou `lockForUpdate`. A T10 deve cobrir isso em `test_accept_is_atomic`.
3. Falta teste de expiração na leitura (`ShowOwnershipTransfer.php:32`). `RequestOwnershipTransferTest.php:145-162` só cobre a expiração na escrita. Falta um GET depois de 8 dias, que deve dar `pending: null` e o pedido `expired`.
4. `RequestOwnershipTransferTest.php:57-58`: `Notification::fake` prova o envio ao alvo, mas não prova que a notificação é `ShouldQueue` nem que o e-mail renderiza. `toMail` com as chaves `ownership_mail.*` e `team_mail.greeting` fica sem teste (`Notifications/OwnershipTransferRequestedNotification.php:31-41`). Sugestão: um teste que chame `toMail` e confira o assunto e a data.
5. `frontend/src/i18n/pt-BR.ts:942-944`: as 3 chaves novas não têm o código em `types/apiErrorCode.ts` nem o mapeamento em `composables/useApiErrors.ts:43`, então não são alcançáveis até a T11. A tarefa pediu só as chaves, então fica registrado. A T11 deve fechar o mapeamento. `ownerRequired` (`pt-BR.ts:941`) diz "gerenciar a equipe", mas a mensagem agora também aparece na troca de dono. Sugestão: texto mais geral.
6. `Actions/ShowOwnershipTransfer.php:32` e `Actions/RequestOwnershipTransfer.php:57-61`: o GET escreve no banco para expirar pedidos, o que é permitido pela spec seção 6 ("sem job"). Fica só o registro de que o `UPDATE` roda em toda leitura. É barato (índice em `organization_id` pela FK) e não é um problema.
