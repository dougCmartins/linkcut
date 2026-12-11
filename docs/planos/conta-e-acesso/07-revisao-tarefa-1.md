# Revisão independente — 0010 T1 "Removido/desativado perde o acesso" (D5)

Commit revisado: `2ee35d4` (sem alteração não commitada nos arquivos da tarefa). Revisor em contexto novo; sem acesso ao relatório do executor. Os testes não foram rodados aqui (o Bash do revisor está limitado a git/ls/grep): vale a saída do G2 recebida (561 testes, 0 falhas; StaffInactiveAccessTest 5/35; ArchitectureTest e QueryBudgetTest verdes sem edição).

## ACs

| AC | Status | Prova |
|---|---|---|
| AC22: removido tem as sessões revogadas, login/refresh recusados com 403 `STAFF_INACTIVE`, volta a entrar ao restaurar | ✅ | `backend/src/Domain/Identity/Tests/Feature/StaffInactiveAccessTest.php › test_removed_barber_cannot_sign_in_and_can_after_restore` (l.44-67): login 403 `STAFF_INACTIVE` (l.56), refresh 403 `STAFF_INACTIVE` (l.57), refresh e access tokens revogados (l.58-60), login de novo 201 depois de restaurar (l.66). Ressalva no achado M4. |

Testes exigidos pela T1:
| Exigido | Status | Teste |
|---|---|---|
| Barbeiro movido (ficha antiga inativa, nova ativa) entra | ✅ | `StaffInactiveAccessTest › test_a_moved_barber_with_an_old_inactive_record_and_a_new_active_one_signs_in` (l.81-97) |
| Dona nunca é barrada | ✅ | `› test_the_owner_is_never_barred_even_with_an_inactive_own_record` (l.99-112) |
| Unidade B não é afetada por remover ficha da unidade A | ✅ | `› test_removing_a_record_of_unit_a_does_not_affect_a_barber_of_unit_b` (l.114-130) |
| Extra: senha errada de removido não vaza a remoção | ✅ | `› test_a_wrong_password_of_a_removed_barber_still_looks_like_a_wrong_password` (l.69-79) |

## Pontos conferidos (sem achado)

1. **Fronteira:** contrato `Identity/Contracts/StaffAccessGate.php:11`, implementação no orquestrador `Orchestrator/SignIn/Support/TeamStaffAccessGate.php:12-19`, binding em `app/Providers/AppServiceProvider.php:43`. A Identity não importa Team (`StartLogin.php`, `RefreshSession.php` só usam o contrato). `UpdateTeamStaffActive.php:7-8` (orquestrador) importa Identity: permitido (`tests/Feature/ArchitectureTest.php:29`).
2. **Unidade de entrada:** `Team/Actions/IsStaffRemovedInUnit.php:18-24` filtra por `user_id` E `tenant_id` explícito (sem `TenantScope`, mas com filtro fechado) e barra só quando há ficha na unidade e nenhuma ativa; chamado com `users.tenant_id` (`StartLogin.php:48`, `RefreshSession.php:44`). Empréstimo e transferência movem `users.tenant_id` (`MoveStaff.php:113-114`, `ReturnFromLoan.php:49-50`), então a ficha antiga inativa não barra.
3. **Dona:** `role !== UserRole::Owner` antes do gate nos dois pontos (`StartLogin.php:48`, `RefreshSession.php:44`).
4. **Sem vazamento com senha errada:** a checagem vem depois de `InvalidCredentialsException` (`StartLogin.php:43-47`), e o teste da l.69 prova isso.
5. **Revogação:** `RevokeUserSessions.php:19-22` revoga os access tokens do Passport e os `RefreshToken` ativos em transação; chamada só com `! $staff->active && $staff->user_id !== null` (`UpdateTeamStaffActive.php:37-38`). Log só com `user_id` (`RevokeUserSessions.php:24`).
6. **Envelope:** `StaffInactiveException` estende `\DomainException` com `getErrorCode`/`getHttpStatus` (`Identity/Exceptions/StaffInactiveException.php:10-25`), e o envelope é montado por `bootstrap/app.php:103-109`. A mensagem do backend está em inglês.
7. **i18n:** `frontend/src/types/apiErrorCode.ts:48`, `composables/useApiErrors.ts:46`, `i18n/pt-BR.ts:902` (texto curto, sem frase inventada). O front limpa a sessão em qualquer falha de refresh (`Domain/Identity/auth.store.ts:150-157`), e o login mostra o texto traduzido.
8. **Consultas (G7):** o login ganha 1 consulta agregada e constante (`IsStaffRemovedInUnit.php:18-22`). O refresh ganha 2 constantes (`RefreshSession.php:43` + o agregado). Não há N+1.
9. **Sem migração, sem segredo no código, sem rota nova.**

## Achados

### MAIOR

**A1. O segundo passo do login (2FA) não confere de novo o acesso: um barbeiro removido com desafio aberto completa a entrada e recebe sessão nova.**
- O que está: o gate roda só em `StartLogin.php:48`. Depois dele, `Orchestrator/SignIn/Actions/CompleteSignIn.php:30-32` faz `VerifyTwoFactorCode` → `EnsureTenantIsActive` → `IssueSession` sem consultar o `StaffAccessGate`. `RevokeUserSessions.php:19-22` também não fecha os `TwoFactorChallenge` abertos. Se o barbeiro digitou a senha antes da remoção, ele ainda tem até `challenge_ttl_minutes` (10, `config/identity.php:10`) para validar o código e receber access token e refresh token novos. Esses tokens nascem depois da revogação, e o access token vale até expirar (só o refresh é barrado). Isso quebra a garantia do AC22/D5 ("sessões revogadas na remoção, login recusado"), e nenhum teste cobre o caminho `POST /api/two-factor/verify`.
- O que deveria: recusar com `STAFF_INACTIVE` também no fim do login. Opção 1: o `CompleteSignIn` (orquestrador, que já cruza domínios) chama o gate ou `IsStaffRemovedInUnit` com `VerifiedUserData.user_id/tenant_id` antes do `IssueSession`, poupando a dona. Opção 2: `RevokeUserSessions` também fecha os desafios abertos do usuário. Faltam ainda um teste `test_removed_barber_cannot_finish_a_login_started_before_removal` e, de preferência, um que leve o login restaurado até a sessão (ver M4). Regra: spec §8 Riscos l.191 ("não há checagem... no login"), D5 l.33, e `06-security.md` (segurança na borda de autenticação).

### MENOR

- **M1.** `backend/src/Domain/Identity/Actions/RefreshSession.php:42-46`: o gate roda antes da checagem de `revoked_at` (l.48). Assim, um refresh token já revogado (por logout ou rotação) de um removido recebe 403 `STAFF_INACTIVE` em vez de 401, e a detecção de reuso (l.49-50) é pulada. Quem tem o token pertence ao próprio usuário, e todos os tokens dele já foram revogados, então o risco é baixo, mas o 403 conta a quem segura um token velho que a conta foi removida. Sugestão: manter 403 só para token ativo (gate depois do bloco `revoked_at`) ou registrar a decisão. O comentário da l.42 mostra que a escolha foi intencional, mas ela não está na spec.
- **M2.** `backend/src/Domain/Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php:37`: a revogação roda em qualquer `active=false`, inclusive false→false. Gravar `active:false` de novo numa ficha antiga já inativa (movimento ou empréstimo, `MoveStaff.php:113`) desloga um barbeiro ativo em outra unidade, que pode entrar de novo. Deveria revogar só na transição ativa→inativa ou quando `staff.tenant_id` for o `users.tenant_id` do barbeiro (mesma regra de "unidade de entrada" da spec l.191).
- **M3.** `backend/src/Domain/Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php:35-39`: desativar e revogar não estão na mesma transação. Se a revogação falhar, a ficha fica inativa e os access tokens continuam válidos até expirar, com resposta 500. Sugestão: `DB::transaction` envolvendo os dois passos.
- **M4.** `backend/src/Domain/Identity/Tests/Feature/StaffInactiveAccessTest.php:60,66`: "token antigo revogado" é provado só pela flag `revoked` no banco (estado interno), não por uma chamada autenticada com o access token antigo que receba 401. Além disso, "volta a entrar" para no passo 1 (desafio 201), sem chegar à sessão. Reforçar com um `GET /api/me` com o token antigo → 401 e com a conclusão do 2FA depois de restaurar (junto com A1).
- **M5.** `backend/src/Domain/Identity/Contracts/StaffAccessGate.php:5`: cria a pasta `Contracts/`, mas a interface de porta que já existe no repositório fica em `Support/` (`Domain/Notification/Support/PushSender.php:12`) e `laravel-backend.md:607` não prevê `Contracts/`. É só consistência; mover para `Identity/Support/` ou registrar o padrão.

## Veredito por gate

| Gate | Resultado | Motivo |
|---|---|---|
| G5 ACs cobertos | ✅ | AC22 e os 3 testes exigidos têm teste observável em AAA (ressalva M4) |
| G6 Isolamento e segurança | ✅ | Isolamento entre unidades testado (l.114), sem rota pública nova, texto novo no `pt-BR.ts`, sem string solta |
| G10 Revisão independente | ❌ | A1 (MAIOR) abre uma janela em que o removido entra |

**Veredito: CORRIGIR** (corrigir A1 com teste; M1-M5 a critério, M2 e M4 recomendados junto).

---

## Ciclo 1 (re-revisão G10)

Base: commit `2ee35d4` e as correções no working tree, ainda não commitadas (`RevokeUserSessions.php`, `CompleteSignIn.php`, `UpdateTeamStaffActive.php`, `StaffInactiveAccessTest.php`). Os testes não foram rodados aqui. A saída do G2 que recebi (564 testes, 0 falhas; StaffInactiveAccessTest 8/61; ArchitectureTest ok; pint ok) é insumo e não prova. As linhas abaixo citam o working tree.

### ACs (atualizado)

| AC | Status | Prova |
|---|---|---|
| AC22: removido tem as sessões revogadas, login/refresh recusados com 403 `STAFF_INACTIVE`, volta a entrar ao restaurar | ✅ | `backend/src/Domain/Identity/Tests/Feature/StaffInactiveAccessTest.php › test_removed_barber_cannot_sign_in_and_can_after_restore` (l.45-75): `GET /api/me` com o access token antigo dá 401 (l.57, l.60), login 403 (l.12), refresh 403 (l.62), e depois de restaurar o 2FA vai até o fim, com sessão nova e `/api/me` 200 (l.73-74). `› test_removed_barber_cannot_finish_a_login_started_before_removal` (l.77-95) e `› test_the_gate_alone_refuses_a_removed_barber_at_the_end_of_the_login` (l.97-113) cobrem o 2º passo. |
| Movido entra | ✅ | `› test_a_moved_barber_with_an_old_inactive_record_and_a_new_active_one_signs_in` (l.147-163) |
| Dona nunca barrada (inclusive no fim do 2FA) | ✅ | `› test_the_owner_is_never_barred_even_with_an_inactive_own_record` (l.165-178): o `signIn` da l.169 passa por `POST /api/two-factor/verify` (`Identity/Tests/Concerns/SignsIn.php:49-57`), então exercita `CompleteSignIn.php:39` com a ficha da dona inativa. |
| Unidade B não afetada | ✅ | `› test_removing_a_record_of_unit_a_does_not_affect_a_barber_of_unit_b` (l.180-196) |

### Achados anteriores

- **A1: resolvido.** As duas camadas foram feitas:
  - O gate roda no fim do login, em `backend/src/Domain/Orchestrator/SignIn/Actions/CompleteSignIn.php:38-42`, depois do `VerifyTwoFactorCode`/`EnsureTenantIsActive` (l.35-36) e antes do `IssueSession` (l.43). A dona fica fora pela checagem `role !== UserRole::Owner` (l.39), a mesma de `Identity/Actions/StartLogin.php:48`. O log de segurança tem só ids (l.40).
  - `backend/src/Domain/Identity/Actions/RevokeUserSessions.php:23` fecha os desafios abertos (`consumed_at` e `code_hash=null`) dentro da mesma transação (l.19-24). Assim `TwoFactorChallenge::isOpen()` (`Models/TwoFactorChallenge.php:51`) passa a ser falso e `VerifyTwoFactorCode.php:32-33` devolve `CHALLENGE_EXPIRED`.
  - Testes: a revogação sozinha está em l.77-95 (410 `CHALLENGE_EXPIRED`, 0 tokens) e o gate sozinho em l.97-113 (ficha desativada direto, sem revogar, então 403 `STAFF_INACTIVE` e 0 tokens). Cada camada tem prova própria.
- **M1: MENOR aceito** (decisão do orquestrador, não reaberto). `RefreshSession.php:42-46` não mudou.
- **M2: resolvido.** `backend/src/Domain/Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php:41-45` lê `active` antes de atualizar e revoga só quando `$wasActive && ! $staff->active`. A prova é `StaffInactiveAccessTest › test_saving_inactive_again_on_an_already_inactive_record_keeps_the_active_barber_signed_in_elsewhere` (l.115-133): `/api/me` dá 200 e o refresh dá 201 depois de gravar `false` numa ficha que já estava inativa. Antes da correção esse teste falharia (401).
- **M3: resolvido no código.** `UpdateTeamStaffActive.php:40-48` põe a leitura, a atualização e a revogação num só `DB::transaction`. O `DB::transaction` interno de `RevokeUserSessions.php:19` vira savepoint. O Passport usa a conexão padrão (`config/passport.php:46`, sem conexão própria em teste), então os tokens entram na mesma transação. Nenhum teste força a falha para provar o rollback, o que é aceitável para um MENOR.
- **M4: resolvido.** O teste agora usa comportamento observável: token antigo 401 (`StaffInactiveAccessTest.php:57,60`) e, ao restaurar, sessão nova completa com `/api/me` 200 (l.73-74).
- **M5: MENOR aceito** (decisão do orquestrador, não reaberto). `Identity/Contracts/StaffAccessGate.php` não mudou.

### Regressões conferidas (sem achado)

1. **Fronteira:** a Identity alterada importa só a própria Identity (`RevokeUserSessions.php:7-10` no arquivo, `use` de `RefreshToken`, `TwoFactorChallenge`, `User`). O orquestrador importa Identity e Team (`CompleteSignIn.php:9-15`; `UpdateTeamStaffActive.php:7-17`, com `Team\Actions\FindStaffById` na l.12), e as duas importações são permitidas. A Identity continua sem importar Team.
2. **Dona:** poupada no login (`StartLogin.php:48`), no refresh (já existia) e agora no fim do 2FA (`CompleteSignIn.php:39`), com teste (l.165-178). `value('role')` passa pelo cast do model (`vendor/.../Eloquent/Builder.php:833-836` e o cast `role => UserRole` em `Identity/Models/User.php:48`), então a comparação com o enum na l.39 está correta.
3. **Isolamento entre unidades:** `FindStaffById`/`UpdateStaffActive` usam o mesmo `Staff` com `BelongsToTenant` (`Team/Models/Staff.php:18`), e a correção não abre caminho novo. Os testes l.115-133 e l.180-196 cobrem o caso.
4. **Consultas:** o `verify` ganha 2 consultas constantes (`CompleteSignIn.php:38` e o agregado de `IsStaffRemovedInUnit`), e o PATCH ganha 1 leitura (`UpdateTeamStaffActive.php:41`) e 1 update em lote (`RevokeUserSessions.php:23`). Não há N+1.
5. **`forgetGuards()` nos testes é legítimo** (`StaffInactiveAccessTest.php:56,70,126`). `Passport::actingAs` fixa o usuário no guard que o `AuthManager` guarda entre requisições do mesmo teste. Sem resetar, `withToken(...)` seria ignorado e a chamada sairia autenticada como a dona. O reset obriga a validar o bearer real, e isso torna o 401 da l.60 e os 200 das l.74/l.131 provas verdadeiras, não mascaradas. Depois disso a dona é reautenticada explicitamente (l.67).
6. **Sem migração, sem segredo, sem rota nova, sem texto de UI novo.** `code_hash` já é nullable (`database/migrations/2026_10_19_200000_create_two_factor_challenges_table.php:18`), então o `update` de `RevokeUserSessions.php:23` é válido.

### Novos achados

- **N1 (MENOR).** `backend/src/Domain/Orchestrator/SignIn/Actions/CompleteSignIn.php:38` faz `User::query()` direto no orquestrador para ler o `role`. Isso contraria `.cursor/rules/laravel-backend.md:8` e `:611` ("Orchestrator não acessa model de domínio, só chama Actions") e o próprio docblock da l.22 ("No model here, only Actions"). Há precedente no repositório (`Orchestrator/Organization/Actions/CreateUnit.php:96`, `HistoryReport/Jobs/SendHistoryReport.php:36`), por isso é MENOR. O certo seria `VerifiedUserData` levar o `role` (`Identity/Data/VerifiedUserData.php:12-15`): o `VerifyTwoFactorCode.php:30,47` já carrega `challenge->user`, o que também economiza 1 consulta.
- **N2 (MENOR).** `backend/src/Domain/Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php:41` usa `FindStaffById`, que faz eager load de `permissions` (`Team/Actions/FindStaffById.php:20`), só para ler `active`, e não usa `lockForUpdate`. São 2 consultas a mais por PATCH, e duas requisições simultâneas poderiam revogar duas vezes, o que não faz mal. Basta registrar ou, se quiser, fazer o `UpdateStaffActive` devolver o estado anterior.

### Veredito final por gate

| Gate | Resultado | Motivo |
|---|---|---|
| G5 ACs cobertos | ✅ | AC22 e os 3 testes exigidos têm prova observável, incluindo o 2º passo do login, o 401 do token antigo e a sessão completa ao restaurar |
| G6 Isolamento e segurança | ✅ | A janela do 2FA foi fechada nas duas camadas, a dona é poupada nos 3 pontos, há isolamento entre unidades com teste, e não há rota pública nem texto solto novos |
| G10 Revisão independente | ✅ | A1 resolvido com teste. M2, M3 e M4 resolvidos. M1 e M5 são MENOR aceitos. N1 e N2 são MENOR e não bloqueiam |

**Veredito: APROVADA** (restam como MENOR: M1, M5, N1, N2).
