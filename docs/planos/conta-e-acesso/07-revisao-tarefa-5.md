# Revisão independente — T5 "Trocar a própria senha: backend" (G5, G6, G10)

Data: 2026-12-13. Revisor em contexto novo; não recebi o relatório do executor. Fonte: `git diff` e `git status --short` da branch atual (mudanças não commitadas). Caminhos abaixo são relativos a `backend/`.

Arquivos revisados: `app/Providers/AppServiceProvider.php`, `src/Domain/Identity/Controllers/AuthController.php`, `src/Domain/Identity/Routes/api.php` (modificados); `src/Domain/Identity/Actions/ChangeUserPassword.php`, `src/Domain/Identity/Data/UserPasswordChangeData.php`, `src/Domain/Identity/Tests/Feature/ChangeUserPasswordTest.php` (novos). Também li, sem alteração: `Identity/Actions/RevokeUserSessions.php`, `Identity/Actions/IssueSession.php`, `Client/Actions/ChangeClientPassword.php`, `Client/Data/ClientPasswordChangeData.php`, `Identity/Tests/Concerns/SignsIn.php`, `bootstrap/app.php`, `Identity/Models/User.php`.

Não rodei o phpunit: meu escopo de Bash se limita a git diff/log/show, ls e grep. Os ✅ abaixo dizem que o teste prova o AC. Eles valem desde que o G2 (`--filter=ChangeUserPassword`, rodando em paralelo) passe.

## G5 — ACs

| AC | Veredito | Prova |
|---|---|---|
| AC1 dona troca, 200, hash muda, login novo ok e antigo falha | ✅ | `Identity/Tests/Feature/ChangeUserPasswordTest.php › test_owner_changes_password` (l.31-49): 200 (l.44), hash diferente e `Hash::check` da nova (l.45-46), `/api/login` com a nova = 201 (challenge do 2FA, l.47), com a antiga = 401 `INVALID_CREDENTIALS` (l.48) |
| AC2 barbeiro troca só a própria | ✅ | `› test_barber_changes_only_own_password` (l.51-68): colega da mesma unidade mantém o hash e a senha `password` (l.66-67) |
| AC3 senha atual errada: 422 em `current_password`, nada muda | ✅ | `› test_wrong_current_password_is_a_field_error_and_changes_nothing` (l.70-88): 422 + erro de campo (l.84), hash igual (l.85), o mesmo access token segue válido em `/api/me` (l.86), 1 refresh ativo (l.87). No código, a checagem vem antes de qualquer escrita (`ChangeUserPassword.php:33-35`) |
| AC4 nova senha <8 ou >72 → 422 em `password` | ✅ | `› test_new_password_length_is_validated` (l.90-104): 7 e 73 caracteres → 422 em `password`; 72 → 200. Regra em `UserPasswordChangeData.php:19-20`. D8 conferida: o cadastro usa o mesmo 8-72 (`Orchestrator/Onboarding/Data/SignUpData.php:24`), sem divergência |
| AC5 outros aparelhos revogados (acesso e refresh), o atual recebe `SessionData` e segue logado | ✅ | `› test_other_sessions_end_and_this_one_gets_a_new_session` (l.106-131): estrutura `SessionData` (l.124), access do outro aparelho → 401 (l.126), refresh do outro → 401 (l.127), refresh antigo deste aparelho → 401 (l.128), access novo → 200 (l.129), refresh novo → 201 (l.130). Ver a nota sobre o AC5 abaixo |
| AC6 sem token → 401 no envelope | ✅ | `› test_requires_authentication` (l.133-140): 401 com `code=UNAUTHENTICATED` |
| AC7 a 6ª tentativa errada no minuto → 429 (limiter `password-change`) | ✅ | `› test_wrong_attempts_are_throttled` (l.142-156): `[422×5, 429]`. Limiter em `AppServiceProvider.php:70` e rota em `Identity/Routes/api.php:15`. O 429 sai no envelope `TOO_MANY_REQUESTS` (`bootstrap/app.php:116-118`) |
| AC8 log `user_password_changed` só com `user_id` | ✅ | `› test_log_has_no_secret` (l.158-171): o `with()` do Mockery casa os argumentos exatos (`['user_id' => id]`), então uma chave a mais faz o teste falhar. Código em `ChangeUserPassword.php:43` |

Total: 8 ✅ / 0 ❌.

**Nota sobre o AC5 e a sessão atual.** A Action revoga todas as sessões do usuário, inclusive o access e o refresh usados na chamada (`ChangeUserPassword.php:39` → `RevokeUserSessions.php:20-23`). Depois emite um par novo na mesma transação (`ChangeUserPassword.php:41`). Isso atende ao AC5 e à D6: o aparelho atual "segue logado" porque recebe e usa o par novo. O teste prova esse caminho de ponta a ponta (l.121, l.129-130). Fica uma consequência para a T6: a SPA precisa trocar os dois tokens pelos da resposta, porque o access token antigo morre na hora. O efeito colateral também é aceitável: desafios 2FA em aberto do mesmo usuário são consumidos (`RevokeUserSessions.php:23`). Para esta tarefa de segurança, isso é desejável.

## G6 — Isolamento e segurança

- O id não vem do request. O usuário sai só de `auth('api')->user()` (`ChangeUserPassword.php:32`). O Data não tem campo de id (`UserPasswordChangeData.php:17-20`). O teste de isolamento exigido pela tarefa (AC2, outro usuário da mesma unidade) existe e prova o comportamento (l.66-67). ✅
- Throttle por usuário. A chave é `password-change:<user_id>` (`AppServiceProvider.php:70`). Trocar de IP não dá mais tentativas. Como `auth:api` vem antes de `throttle` na prioridade de middleware, o fallback por IP não é alcançado por quem não tem token, que leva 401 antes. ✅ (ver o MENOR 1 sobre o teste)
- Sem segredo em log ou resposta. O log tem só `user_id` (`ChangeUserPassword.php:43`). A resposta é `SessionData` com `UserData` do mapper (`IssueSession.php:59-66`), e `password` está em `$hidden` (`User.php:42`). O hash é feito pelo cast `hashed` (`User.php:47`). ✅
- Ordem e transação. A checagem da senha atual vem antes da escrita (`ChangeUserPassword.php:33-35`). A troca, a revogação e a emissão são atômicas (`ChangeUserPassword.php:37-42`). ✅
- Envelope. Validação → 422 `VALIDATION_FAILED` com `errors.current_password = ["current_password"]` (`bootstrap/app.php:79-101`), igual ao cliente (`ChangeClientPassword.php:29-31`). ✅
- Rota pública nova: nenhuma. Cache público: n.a. i18n: n.a. (sem tela).

## G10 — Padrão e fronteiras

- Action + Data Spatie, controller fino (`AuthController.php:45-48`). Não há Form Request, JsonResource nem Repository. Código e logs em inglês. ✅
- A resposta é 200 via `response()->json(..., 200)` (`AuthController.php:47`). Isso é necessário porque um Data devolvido direto num POST sai 201. Outros controllers passam `->toArray()` (ex.: `Orchestrator/Organization/Controllers/OrganizationController.php:22`), mas o resultado é equivalente. Não conta como achado.
- Fronteiras: só `Identity` usa `Identity`. Reaproveita `RevokeUserSessions` (T1) e `IssueSession`, como a tarefa pede. Não toca `Client/*`, `StartLogin`, migrations nem telas. ✅
- Mesmo padrão de `auth('api')->user()` em Action que `EnsureUserPassword.php:18`, `UpdateTwoFactorChannel.php:20` e `Logout.php:18`. ✅
- Testes em AAA, com comportamento observável via HTTP (sem mock de tudo). O único spy é o de `Log`, no AC8, e é o que o AC pede.

## Achados

CRITICAL: nenhum. IMPORTANTE: nenhum.

MENOR:

1. `src/Domain/Identity/Tests/Feature/ChangeUserPasswordTest.php:142-156`. **O que está:** o teste do throttle passaria igual com uma chave por IP, então não prova que o limite é por usuário, que é o ponto de segurança do comentário em `AppServiceProvider.php:69`. **O que deveria:** acrescentar um caso, por exemplo "outro usuário no mesmo IP ainda recebe 422 depois que o primeiro levou 429", ou o mesmo usuário com `REMOTE_ADDR` diferente levando 429. Regra: G6 "throttle" e `.cursor/rules/05-testing.md` (o teste deve falhar se o comportamento quebrar).
2. `src/Domain/Identity/Actions/ChangeUserPassword.php:39` (com `RevokeUserSessions.php:26`). **O que está:** `RevokeUserSessions` grava o log `user_sessions_revoked` dentro da transação externa. Se o `IssueSession` falhar e der rollback, o log de segurança registra uma revogação que não aconteceu. **O que deveria:** aceitar e registrar, ou emitir os logs só depois do commit (`DB::afterCommit`). Regra: confiabilidade do log de segurança (`.cursor/rules/06-security.md`). Baixo impacto.
3. `src/Domain/Identity/Actions/ChangeUserPassword.php:33-38`. **O que está:** o `Hash::check` fica fora da transação e sem lock no usuário. Duas chamadas simultâneas com a senha atual correta passam as duas, e a última sobrescreve a senha e revoga a sessão emitida pela primeira. **O que deveria:** é aceitável como está (o efeito é só o usuário competindo consigo mesmo). Se quiser blindar, use `lockForUpdate` no usuário dentro da transação e faça o check lá dentro. Regra: KISS (`CLAUDE.md` regra 2): registrar, não exige mudança.

## Veredito

- G5: ✅ (8/8, desde que o G2 fique verde)
- G6: ✅
- G10: ✅

**APROVADA.** Os 3 achados MENOR não pedem tarefa de correção. O MENOR 1 é recomendado antes de fechar o módulo.
