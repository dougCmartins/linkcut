# Revisão independente, tarefa 0010 T10 (G5, G6, G10)

Base: `git diff 6235921..4acc1ec -- backend frontend` (13 arquivos de código), leitura do código e dos testes, mais `CancelOwnershipTransfer.php`, `PlaceStaffInUnit.php`, `CreateOwnerStaff.php`, `CreateStaffInvite.php`, `EnsureUserPassword.php`, `ExpireStaleOwnershipTransfers.php` e `AppServiceProvider.php:70`. Não rodei os testes. A coluna "prova" cita o teste e as saídas de gate recebidas (OwnershipTransfer: 26 testes, 217 asserções, 0 falhas; suíte completa: 627, 0 falhas). Os testes rodam em SQLite `:memory:` (`backend/phpunit.xml:26-27`). Produção usa MySQL 8 (`docker-compose.prod.yml:110`).

## ACs

Caminho dos testes: `backend/src/Domain/Orchestrator/OwnershipTransfer/Tests/Feature/`. Código em `.../OwnershipTransfer/Actions/`.

| AC | Prova (arquivo › método) | Código | |
|---|---|---|---|
| AC33 | `AcceptOwnershipTransferTest.php:56-86` › `test_accept_swaps_owner_and_keeps_old_owner_as_barber`. Prova `owner_user_id` = alvo, os dois papéis, o pedido `accepted` com `pending_organization_id` nulo, a ficha da dona antiga reativada (mesma id, `removed_at` nulo), as 3 chaves `false` (antes `see_prices=true`) e os dois `tenant_id` intactos. | `AcceptOwnershipTransfer.php:130-158`, `ChangeOrganizationOwner.php:15`, `ChangeUserRole.php:15` | ✅ |
| AC34 | `:88-108` › `test_old_owner_loses_owner_routes_and_new_owner_gains_them`. A dona antiga recebe 403 `OWNER_REQUIRED` em `POST /api/team/staff` e o novo dono recebe sucesso (`isSuccessful`, porque a rota devolve 201). Há um único `role=owner` na organização e ele é o `owner_user_id`. | papel relido a cada request (guard `passport`, `config/auth.php:48-51`) | ✅ |
| AC35 | `:110-129` › `test_new_booking_push_goes_to_the_new_owner`. O `SendPushToUsers` vai exatamente para `[novo dono]` e não inclui a dona antiga. | `RequestBooking.php:208` lê `owner_user_id` sem cache (não tocado) | ✅ |
| AC36 | `:131-152` › `test_only_the_target_can_accept`. Outro barbeiro e a própria dona recebem 404 `OWNERSHIP_TRANSFER_NOT_FOUND`; pedido, papéis e `owner_user_id` não mudam e nada é enviado. | filtro `to_user_id = Auth::id()` em `AcceptOwnershipTransfer.php:131-134` | ✅ |
| AC37 | `:190-209` › `test_expired_transfer_cannot_be_accepted`. Depois de 8 dias: 422 `OWNERSHIP_TRANSFER_EXPIRED`, pedido `expired` com o slot liberado e nada mais muda. | `AcceptOwnershipTransfer.php:140-144,160-163` | ✅ |
| AC38 (parte "o alvo recusa") | `:278-301` › `test_target_declines_and_can_no_longer_accept` e `RequestOwnershipTransferTest.php:337-349` › `test_owner_cancels_and_target_declines`. A recusa deixa o pedido `declined` com o slot nulo, os papéis intactos, o aceite seguinte dá 404, a segunda recusa também dá 404 e a dona pode pedir de novo. | `DeclineOwnershipTransfer.php:233-252` do diff (`update` condicional a `pending`) | ✅ (ver MENOR 3 para a parte "cancelar") |
| AC39 | `:211-235` › `test_accept_is_atomic`. A falha acontece no último passo (`Staff::updating`), depois que `owner_user_id` e os papéis já foram escritos. Resultado: 500, pedido `pending` com slot e `resolved_at` nulo, papéis e dono intactos, sem e-mail. | `DB::transaction` em `AcceptOwnershipTransfer.php:130` | ✅ |
| AC40 | `:237-255` › `test_double_accept_is_idempotent`. O segundo aceite dá 404, o estado final está certo e cada um recebe 1 e-mail. A prova é sequencial: o lock é lido no código (`lockForUpdate`, `AcceptOwnershipTransfer.php:135`) e o SQLite não o exercita. No MySQL/InnoDB a segunda leitura com lock espera e depois relê `status`, então devolve 404. Cancelar e recusar em paralelo usam `update` condicional a `pending` (`CancelOwnershipTransfer.php:47-57`). | `AcceptOwnershipTransfer.php:131-139` | ✅ (teste nomeado pela spec, linha 114) |
| AC42 | `:257-276` › `test_both_are_notified_on_accept`. Cada um recebe a sua notificação (`forNewOwner` true/false) com o nome da barbearia e a data `19/10/2026`. `toMail` renderiza o assunto com o nome e a introdução com a data. | `OwnershipTransferAcceptedNotification.php` (`ShouldQueue` + `afterCommit()`), envio fora da transação em `AcceptOwnershipTransfer.php:165` | ✅ |

Contagem: 9 linhas, 9 ✅, 0 ❌.

Requisitos extras do plano:
- Isolamento: pedido de outra organização dá 404 em accept e decline (`:154-171` › `test_accept_and_decline_are_scoped_to_the_organization`).
- Senha errada: 422 em `password`, nada muda (`:173-188`).
- Os `tenant_id` não mudam (`:84-85`).
- Nenhuma revogação de sessão no código: `ChangeUserRole.php:15` só faz `update` do papel.
- `pending_organization_id` é zerado no aceite e na recusa (`:75`, `:295`).
- Nada foi tocado em `RequestBooking`, `EndDueLoans`, `MoveUserToUnit`, `ArchitectureTest` ou nas telas. O único arquivo do front é `frontend/src/i18n/pt-BR.ts:945`, que não é tela.

## Gates

- **G5 (ACs e testes): ✅.** Os testes exigidos pelo plano existem, com estes nomes: `test_accept_swaps_owner_and_keeps_old_owner_as_barber`, `test_old_owner_loses_owner_routes_and_new_owner_gains_them`, `test_new_booking_push_goes_to_the_new_owner`, `test_only_the_target_can_accept`, `test_expired_transfer_cannot_be_accepted`, `test_accept_is_atomic`, `test_double_accept_is_idempotent`, `test_both_are_notified_on_accept` e `test_owner_cancels_and_target_declines`. Há também testes a mais de isolamento, senha errada e recusa. Todos seguem AAA e verificam o comportamento observável (HTTP, banco, notificação), não estado interno.
- **G6 (arquitetura, isolamento, segurança): ✅.**
  - Fronteiras: o fluxo fica em `Orchestrator`. As ações novas de domínio só importam o próprio domínio: `Identity/Actions/ChangeUserRole.php:7-8` e `Tenant/Actions/ChangeOrganizationOwner.php:7-8`. O Orchestrator chama Identity, Tenant e Team (`AcceptOwnershipTransfer.php:78-96`), nunca o inverso.
  - Escopo: sempre `organization_id` + `to_user_id` do usuário logado. A ficha da dona antiga é gravada dentro de `CurrentTenant::run` na unidade dela (`:175`).
  - Só o alvo aceita, com a própria senha (`EnsureUserPassword` lê `auth('api')`) e com `throttle:password-change` (5/min por usuário, `Routes/api.php:12`).
  - Pedido vencido é verificado antes da senha.
  - Os e-mails vão para a fila depois do commit.
  - O log registra só ids (`:166`).
  - Novo erro `OWNERSHIP_TRANSFER_EXPIRED` segue o modelo de envelope (`OwnershipTransferExpiredException.php`).
  - Dados Spatie: `UserRoleChangeData` e `OrganizationOwnerChangeData`. O controller é fino. Ele usa `response()->json(...toArray())` para devolver 200 em POST, que é o mesmo padrão de `store`/`cancel` da T9.
- **G10 (revisão do diff): ✅,** com 0 CRITICAL, 0 IMPORTANTE e 6 MENOR.

## CRITICAL

Nenhum.

## IMPORTANTE

Nenhum.

## MENOR

1. **O aceite não confere de novo a elegibilidade.** Em `backend/src/Domain/Orchestrator/OwnershipTransfer/Actions/AcceptOwnershipTransfer.php:131-155`, depois do lock nada confere de novo a D11 (alvo com `role=barber` e ficha ativa) nem se `organizations.owner_user_id` ainda é `from_user_id`. O risco é baixo: o removido perde as sessões e o login (T1, AC22), e só existe um pedido pendente por organização. Mesmo assim, uma ficha desligada por outro caminho, ou um dado legado, faria o aceite promover um alvo inelegível. Correção: dentro da transação, reaproveitar o critério de `ListOwnershipCandidates` (ou uma checagem equivalente) e o `owner_user_id === from_user_id`. Se falhar, `OWNERSHIP_TRANSFER_INVALID_TARGET` (422) e o pedido passa a `canceled`.
2. **Ramo "dona antiga sem ficha" incompleto e sem teste.** `AcceptOwnershipTransfer.php:172-182` chama `PlaceStaffInUnit`, que cria a ficha sem `SeedStaffSchedule` (`backend/src/Domain/Team/Actions/PlaceStaffInUnit.php:24`). O convite semeia o horário (`CreateStaffInvite.php:40`), e `CreateOwnerStaff.php:39` também. O teste só cobre a ficha existente com linha de permissões (`AcceptOwnershipTransferTest.php:56-86`). A spec (`02-spec.md:195`) pede testar a dona sem linha em `staff_permissions`. Correção: um caso de teste com a linha de permissões apagada (e outro sem ficha), conferindo as 3 chaves `false`. No ramo de criação, semear o horário como no convite.
3. **AC38, parte "cancelar", ainda sem a prova pedida na revisão da T9.** Em `backend/src/Domain/Orchestrator/OwnershipTransfer/Tests/Feature/RequestOwnershipTransferTest.php:333-335`, depois do cancelamento ninguém chama `POST .../accept` como alvo. A revisão da T9 (`07-revisao-tarefa-9.md`, nota AC38) pediu à T10 provar "o alvo não aceita mais: 404" com a rota real. Correção: logo após o cancel, `actingAsOwner($barber)` + `postJson(URL.'/accept', ...)` → 404 `OWNERSHIP_TRANSFER_NOT_FOUND`.
4. **Throttle do aceite sem teste.** `backend/src/Domain/Orchestrator/OwnershipTransfer/Routes/api.php:12` aplica o throttle, mas nenhum teste mostra o 429 na 6ª tentativa com senha errada (o mesmo que o AC7 faz na troca de senha). Correção: acrescentar um `test_wrong_accept_attempts_are_throttled`.
5. **Texto com gênero e fora do termo da D13.** `backend/lang/pt_BR/ownership_mail.php:14` usa "Quem era a dona, :other, continua…" e `frontend/src/i18n/pt-BR.ts:945` usa "Peça à dona para enviar outro". Os dois supõem que a pessoa é mulher, mas a D13 fixa o termo "dono da conta" (`02-spec.md:41,186`). Correção: "Quem era o dono da conta, :other, …" e "Peça um novo pedido a quem é o dono da conta", com a redação revisada pelo dono do produto.
6. **E-mail falhando depois do commit devolve 500.** Em `AcceptOwnershipTransfer.php:165`, se enfileirar o e-mail falhar (fila `database` por padrão, `config/queue.php:16`), a troca já foi gravada e o alvo recebe 500. Ao tentar de novo, recebe 404. Correção: `report()` e seguir (try/catch em `tellBoth`) ou registrar o caso. Hoje o efeito é só uma resposta enganosa, sem perda de dado.

## Veredito

**APROVADA.** G5 ✅, G6 ✅, G10 ✅. Os 6 MENOR podem ser fechados na T11 ou numa passada curta, nesta ordem de prioridade: 1, 3, 2, 4, 5, 6.
