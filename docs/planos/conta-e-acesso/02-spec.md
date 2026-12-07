# Conta e acesso — spec
Status: rascunho   Data: 2026-12-07

Escopo: F13 (ficha do profissional), F65 (lixeira "Removidos"), F123/F169 (trocar a própria senha), F231 (trocar o dono da conta). F124 não entra (foi para `agenda-recorrente-e-encaixe`). Mapa do código: `00-mapa-codigo.md`. Todo `arquivo:linha` abaixo é de `backend/src/Domain/` ou `frontend/src/`, conferido em 2026-12-07.

## 1. Problema e público

- A dona (`UserRole::Owner`) e o barbeiro da equipe (`UserRole::Barber`, `Identity/Enums/UserRole.php` conforme decisão 0008 l.22-24) não conseguem trocar a própria senha: as rotas autenticadas do painel só têm `me`, `me/two-factor-channel` e `logout` (`Identity/Routes/api.php:12-15`); a troca de senha existe só para o cliente (`Client/Routes/api.php:26`, `Client/Actions/ChangeClientPassword.php:25-35`).
- A ficha do profissional guarda só nome, avatar e ativo (`Team/Models/Staff.php:22-28`); o convite cria só `name` (`Team/Actions/CreateStaffInvite.php:28-33`). Falta telefone e aniversário.
- A dona só liga/desliga o profissional (`Team/Actions/UpdateStaffActive.php:17-27`, toggle em `Domain/Team/TeamView.vue:149`); não há lista "Removidos" nem rótulo de remoção, e o desligado por movimento de filial (`Team/Actions/DeactivateStaffForMove.php:15`) se confunde com o removido.
- O dono da conta (`organizations.owner_user_id`) é gravado só na criação (`Tenant/Actions/CreateOrganization.php:22`, `Orchestrator/Onboarding/Actions/SignUpBarber.php:68`); se a dona vende ou sai da barbearia, não há caminho no produto.
- Público: a dona (barbeiro individual ou dona de marca) e o barbeiro da equipe.

## 2. Concorrência (resumo de 01-concorrencia.md)

| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza | F13: cadastro em abas (dados pessoais, serviços, horários, usuário, endereço); app também cadastra com DDI, celular, aniversário | campos completos | e-mail e senha obrigatórios para quem loga; endereço opcional | PROF "Como cadastrar um profissional…" p.2-5; PRO 2.4 |
| AppBarber/AppBeleza | F65: lixeira em Profissionais, aba "Removidos", histórico preservado | restaurável | bloqueia se há comanda aberta | PROF "1. Como excluir/desativar um profissional?" |
| AppBarber/AppBeleza | F123/F169: Perfil > Conta > Alterar Senha; artigo no app | existe nos dois canais | F123 sem detalhe (relatório não leu) | PRO 2.8; GER 2.1 |
| AppBarber/AppBeleza | F231: Perfil > Conta > Troca de Titularidade | existe | ligada ao documento cadastrado | GER 2.11 |

Diferencial do linkcut: a remoção nunca apaga a ficha (comissões e histórico ficam: `commission_entries.staff_id` tem cascade delete, decisão 0003 l.26); a troca de dono vai por vínculo de conta (o linkcut não tem CPF/CNPJ na barbearia) e não corta o acesso da dona antiga; a troca de senha encerra as outras sessões como já faz a área do cliente (`ChangeClientPassword.php:33-34`).

## 3. Escopo

MVP (cada item é uma entrega que se sustenta sozinha, nesta ordem):
1. **Trocar a própria senha** (F123/F169): `POST /api/me/password`, para dona e barbeiro, com senha atual, encerrando as outras sessões. Aba "Segurança" ganha o cartão "Senha".
2. **Ficha do profissional** (F13): `phone` e `birthday` na ficha, editados pela dona (`PATCH /api/team/staff/{id}`); o barbeiro vê a própria.
3. **Lixeira "Removidos"** (F65): remover = desativar (nunca apagar), restaurar, aba "Removidos" em "Minha equipe"; marca de remoção para não confundir com movimento de filial.
4. **Trocar o dono da conta** (F231): a dona indica um barbeiro da equipe; ele aceita; a dona antiga vira barbeiro (ver D10).

Fora do MVP:
- Cadastro de e-mail/senha do profissional pela dona (hoje é por convite, `InviteStaff.php:29-41`); endereço da ficha; apelido, DDI separado.
- Excluir ficha de verdade (proibido por 0003 l.26) e esvaziar a lixeira.
- Troca de e-mail do login; "esqueci minha senha" do painel (não está no escopo das F; verificar se já existe antes de propor).
- E-mail de aviso "sua senha foi alterada" e lista de sessões/aparelhos.
- 2FA obrigatório na troca de senha ou de dono (ver D7, D9).
- Titularidade por CPF/CNPJ (não há documento na `Tenant`/`Organization`, `Tenant/Models/Organization.php:21`).
- Transferir a dona para pessoa sem conta (convite por e-mail novo) (ver D11).
- Notificação ao cliente ou mudança na página pública.
- F124 (módulo da agenda).

## 4. Critérios de aceite

Senha (F123/F169)
- AC1: Dado a dona logada, quando `POST /api/me/password` com a senha atual correta e uma nova válida, então 200, o hash muda e o login com a senha nova funciona e com a antiga falha (`InvalidCredentialsException`, `StartLogin.php:39-41`). Teste: `ChangeUserPasswordTest::test_owner_changes_password`.
- AC2: Dado o barbeiro da equipe logado, quando troca a própria senha, então o mesmo resultado do AC1 e só a senha dele muda (a de outro usuário da mesma unidade não). Teste: `test_barber_changes_only_own_password`.
- AC3: Dado a senha atual errada, quando envia, então 422 com erro de campo `current_password` (não 401, para o front não tomar por sessão vencida, como em `ChangeClientPassword.php:17-18,29-31`), a senha e as sessões não mudam. Teste: `test_wrong_current_password_is_a_field_error_and_changes_nothing`.
- AC4: Dado uma nova senha com menos de 8 ou mais de 72 caracteres (mesmas regras de `Client/Data/ClientPasswordChangeData.php:17-19`), quando envia, então 422 em `password`. Teste: `test_new_password_length_is_validated`.
- AC5: [depende de D6=A] Dado outros aparelhos logados do mesmo usuário, quando troca a senha, então os tokens de acesso e de refresh dos outros aparelhos ficam revogados, o aparelho atual recebe uma sessão nova (resposta igual a `SessionData`, `Identity/Actions/IssueSession.php:31-38`) e segue logado. Teste: `test_other_sessions_end_and_this_one_gets_a_new_session`.
- AC6: Dado sem token, quando chama a rota, então 401 no envelope. Teste: `test_requires_authentication`.
- AC7: Dado 6 tentativas com senha atual errada no mesmo minuto, quando a 6ª chega, então 429 (limiter novo `password-change` ao lado dos de `app/Providers/AppServiceProvider.php:58-66`). Teste: `test_wrong_attempts_are_throttled`.
- AC8: Dado a troca feita, então o log `user_password_changed` registra só `user_id`, sem senha nem hash. Teste: `test_log_has_no_secret`.

Ficha (F13)
- AC9: Dado a dona, quando `PATCH /api/team/staff/{id}` com `phone` válido e/ou `birthday` válido, então 200 com `StaffData` trazendo os campos e a lista `GET /api/team/staff` os repete. Teste: `UpdateStaffProfileTest::test_owner_saves_phone_and_birthday`.
- AC10: Dado `phone` fora do formato (E.164, 10 a 15 dígitos) ou `birthday` no futuro/antes de 1900, quando envia, então 422 no campo. Teste: `test_invalid_phone_and_birthday_are_rejected`.
- AC11: [depende de D2=A] Dado `phone` e `birthday` nulos, quando salva, então 200 e os campos ficam nulos (limpar é permitido). Teste: `test_phone_and_birthday_are_optional`.
- AC12: Dado o barbeiro, quando chama `PATCH /api/team/staff/{id}` (inclusive na própria ficha), então 403 `OWNER_REQUIRED` (`OwnerRequiredException`, código em `Team/Exceptions/OwnerRequiredException.php:18`) e nada muda [depende de D3=A]. Teste: `test_barber_cannot_edit_a_profile`.
- AC13: Dado o barbeiro, quando `GET /api/team/staff`, então só a ficha dele, com o telefone e o aniversário dele, nunca os de colega (`Orchestrator/StaffInvite/Actions/PresentStaffList.php:27-28`). Teste: `test_barber_list_has_only_own_profile_data`.
- AC14: Dado uma ficha de outra unidade ou de outra barbearia, quando a dona edita pelo id, então 404 `STAFF_NOT_FOUND` (`TenantScope` falha fechado). Teste: `test_profile_of_another_tenant_is_not_found`.
- AC15: Dado `GET /api/public/{slug}/staff` e a disponibilidade pública, então a resposta não contém `phone` nem `birthday` (`PublicStaffData` não ganha os campos). Teste: `test_public_staff_does_not_expose_phone_or_birthday`.
- AC16: Dado "Baixar meus dados" da dona, então `team` traz `phone` e `birthday` das fichas (`Orchestrator/BarbershopAccount/Actions/ExportBarbershopData.php:77` usa `ListStaff`). Teste: `test_export_includes_staff_phone_and_birthday`.

Lixeira (F65)
- AC17: Dado uma ficha ativa de barbeiro sem atendimentos futuros, quando a dona remove (`PATCH /api/team/staff/{id}/active` `{active:false}`), então `active=false`, `removed_at` preenchido, some de `ListPublicStaff` (`Team/Actions/ListPublicStaff.php:22`) e aparece em "Removidos". Teste: `RemoveStaffTest::test_owner_removes_staff_and_it_leaves_booking`.
- AC18: Dado uma ficha removida, quando a dona restaura (`{active:true}`), então `active=true`, `removed_at` nulo e ela volta à lista e à reserva. Teste: `test_owner_restores_staff`.
- AC19: Dado a remoção, então nenhuma linha de `staff`, `commission_entries`, `bookings` do profissional some (contagens iguais antes e depois) e não existe rota DELETE de profissional. Teste: `test_removing_never_deletes_rows` e `test_no_delete_route_for_staff`.
- AC20: Dado a dona removendo a própria ficha, então 422 `CANNOT_DEACTIVATE_SELF` (`UpdateStaffActive.php:23`). Teste: `test_owner_cannot_remove_self`.
- AC21: [depende de D4=A] Dado o profissional com atendimentos pendentes ou confirmados de hoje em diante, quando a dona remove, então 409 `STAFF_HAS_UPCOMING_APPOINTMENTS` com `data.appointments` (id, data, hora, cliente), como em `Orchestrator/StaffMove/Exceptions/StaffHasUpcomingAppointmentsException.php:21`, e nada muda. Restaurar nunca é bloqueado por isto. Teste: `test_removal_is_refused_with_upcoming_appointments`.
- AC22: [depende de D5=A] Dado um barbeiro removido com login, então as sessões dele ficam revogadas na remoção e o login/refresh dele é recusado com 403 `STAFF_INACTIVE`; ao restaurar volta a entrar. Teste: `test_removed_barber_cannot_sign_in_and_can_after_restore`.
- AC23: Dado o barbeiro (não dona), quando tenta remover ou restaurar, então 403 `OWNER_REQUIRED` (`UpdateTeamStaffActive.php:24-25`). Teste: `test_barber_cannot_remove_or_restore`.
- AC24: Dado uma ficha desativada por movimento de filial (`DeactivateStaffForMove.php:15`, decisão 0003 l.35), então ela NÃO aparece em "Removidos" (sem `removed_at`). Teste: `test_staff_deactivated_by_a_move_is_not_listed_as_removed`.
- AC25: Dado restaurar a ficha de quem já tem outra ficha ativa em outra unidade (regra "um barbeiro, uma filial ativa", 0003 l.35), então 409 `STAFF_ACTIVE_ELSEWHERE` e nada muda. Teste: `test_restore_is_refused_when_active_in_another_unit`.
- AC26: Dado ficha de outra unidade, então 404 `STAFF_NOT_FOUND` (remover e restaurar). Teste: `test_remove_and_restore_are_tenant_scoped`.
- AC27: Dado a migration, então as fichas já inativas que não aparecem em `staff_moves` (`from_staff_id`/`to_staff_id`) ganham `removed_at = updated_at` e as ligadas a movimentos ficam sem. Teste: `test_removed_at_backfill`.

Trocar o dono (F231) [depende de D9=B e D10=A]
- AC28: Dado a dona e um barbeiro elegível (mesma organização, `role=barber`, `staff.user_id` preenchido, ficha ativa), quando `POST /api/organization/ownership-transfer` `{to_user_id, password}` com a senha dela correta, então 201 com o pedido `pending`, `expires_at` e e-mail ao barbeiro. Teste: `RequestOwnershipTransferTest::test_owner_requests_transfer_to_eligible_barber`.
- AC29: Dado senha errada, então 422 em `password` e nenhum pedido criado (`EnsureUserPassword.php:19-20` é o molde). Teste: `test_wrong_password_creates_nothing`.
- AC30: Dado o barbeiro chamando a rota, então 403 `OWNER_REQUIRED` (0008). Teste: `test_barber_cannot_request_transfer`.
- AC31: Dado alvo inelegível (convite pendente, ficha removida, outra organização, a própria dona), então 422 `OWNERSHIP_TRANSFER_INVALID_TARGET`. Teste: `test_ineligible_targets_are_refused`.
- AC32: Dado já existir pedido `pending` da organização, então 409 `OWNERSHIP_TRANSFER_PENDING`. Teste: `test_only_one_pending_transfer`.
- AC33: Dado o alvo logado, quando `POST /api/organization/ownership-transfer/accept` com a senha dele, então em uma transação: `organizations.owner_user_id` = alvo, alvo `role=owner`, dona antiga `role=barber` com ficha ativa e pedido `accepted`. Teste: `AcceptOwnershipTransferTest::test_accept_swaps_owner_and_keeps_old_owner_as_barber`.
- AC34: Dado a troca feita, então a dona antiga recebe 403 `OWNER_REQUIRED` em rota de dona (ex.: `POST /api/team/staff`, `InviteStaff.php:33-35`) e o novo dono recebe 200; `organization.owner_user_id` bate com o único `users.role=owner` da organização. Teste: `test_old_owner_loses_owner_routes_and_new_owner_gains_them`.
- AC35: Dado a troca feita, então o aviso de novo pedido de agendamento vai para o novo dono (`RequestBooking.php:202-209` lê `owner_user_id`). Teste: `test_new_booking_push_goes_to_the_new_owner`.
- AC36: Dado outro usuário (não o alvo) tentando aceitar, então 404 `OWNERSHIP_TRANSFER_NOT_FOUND` e nada muda. Teste: `test_only_the_target_can_accept`.
- AC37: Dado pedido vencido (7 dias, ver D9), quando o alvo aceita, então 422 `OWNERSHIP_TRANSFER_EXPIRED` e nada muda. Teste: `test_expired_transfer_cannot_be_accepted`.
- AC38: Dado pedido `pending`, quando a dona cancela ou o alvo recusa, então `canceled`/`declined`, ninguém muda de papel e o alvo não aceita mais (404). Teste: `test_owner_cancels_and_target_declines`.
- AC39: Dado erro no meio da aceitação, então nada muda (atomicidade). Teste: `test_accept_is_atomic`.
- AC40: Dado duas aceitações simultâneas, então só uma vale (lock na linha do pedido). Teste: `test_double_accept_is_idempotent`.
- AC41: Dado pedido de outra organização, então 404 para qualquer rota (isolamento). Teste: `test_transfer_is_scoped_to_the_organization`.
- AC42: Dado a aceitação, então os dois recebem e-mail (Notification) com a data e o nome da barbearia. Teste: `test_both_are_notified_on_accept`.
- AC43: Dado a dona sem barbeiros elegíveis (barbeiro individual), então `GET .../ownership-transfer` devolve `candidates: []` e a tela mostra o aviso de vazio. Teste: `test_no_candidates_for_an_individual_account`.
- AC44: Dado exclusão da conta (`DeleteBarbershopAccount.php`), então os pedidos da organização saem junto (cascade). Teste: `test_deleting_the_account_removes_transfers`.

Telas (Vue)
- AC45: Aba "Segurança" tem o cartão "Senha" para dona e barbeiro: botão desabilitado até haver senha atual e nova com 8+ caracteres, erro `current_password` mostra o texto de senha atual errada, sucesso limpa os campos. Teste: `SecuritySettingsTab.test.ts`.
- AC46: "Minha equipe": formulário da ficha (telefone, aniversário) só para a dona; o barbeiro não vê o botão; erros 422 aparecem no campo. Teste: `TeamView.test.ts`.
- AC47: "Minha equipe" tem as abas "Ativos" e "Removidos"; "Remover" pede confirmação; o 409 de atendimentos futuros lista os atendimentos; "Restaurar" volta o profissional. Teste: `TeamView.test.ts`.
- AC48: Aba "Segurança" (ou "Conta") tem o cartão "Dono da conta": só a dona vê "Passar a conta para…"; o alvo vê o convite pendente e aceita com a senha; vazio, carregando, erro e sucesso tratados. Teste: `OwnershipCard.test.ts`.

## 5. Backend (Laravel, padrão de base-linkcut.md)

Padrão: Action + Data do Spatie, controller fino (`return $action->handle($data)`), sem Form Request/JsonResource/Repository, erro pelo envelope (`bootstrap/app.php`), exceção de domínio estende `\DomainException` com `getErrorCode`/`getHttpStatus` (modelo: `Team/Exceptions/CannotDeactivateSelfException.php:9-25`). `ArchitectureTest` (domínio não importa domínio) fica verde sem edição: fluxos que cruzam domínios vão para `Orchestrator`.

**Domínios/pastas**
- `Identity`: troca de senha (só mexe em `users` e tokens).
- `Team`: ficha (`phone`, `birthday`, `removed_at`), regras de remoção/restauração.
- `Orchestrator/StaffInvite` (já existe): ganha `UpdateTeamStaffProfile` (gate de dona, igual `UpdateTeamStaffActive.php:20-29`) e ajusta `UpdateTeamStaffActive`.
- `Orchestrator/OwnershipTransfer` (novo): cruza `Identity` (papel), `Tenant` (`owner_user_id`), `Team` (ficha) e `Notification` (e-mail).

**Actions**
- `Identity\Actions\ChangeUserPassword`: `UserPasswordChangeData` → `SessionData`. Confere a atual com `Hash::check` (erro de campo `current_password`, como `ChangeClientPassword.php:29-31`), grava (`password` tem cast `hashed`, `Identity/Models/User.php:47`), revoga os tokens de acesso e os `RefreshToken` ativos do usuário (modelo `Logout.php:22-27` e `ChangeClientPassword.php:33-34`), emite sessão nova com `IssueSession`. Loga `user_password_changed`.
- `Team\Actions\UpdateStaffProfile`: `StaffIdData` + `UpdateStaffProfileData` → `StaffData` (`Staff::query()` com `TenantScope`; `StaffNotFoundException` se não achar).
- `Orchestrator\StaffInvite\Actions\UpdateTeamStaffProfile`: gate `OwnerRequiredException`, chama a Action do Team.
- `Team\Actions\UpdateStaffActive` (existente, `UpdateStaffActive.php:17-30`): passa a gravar `removed_at`/`removed_by`; ao remover, [D4=A] recusa com atendimentos futuros (a consulta de atendimentos é do `Schedule`, então a conferência fica no orquestrador `UpdateTeamStaffActive`, que já cruza domínios; reaproveitar a consulta usada em `Orchestrator/StaffMove/Actions/MoveStaff.php:~80-89`, a confirmar na T5); ao restaurar, recusa `STAFF_ACTIVE_ELSEWHERE`.
- `Identity\Actions\RevokeUserSessions` [D5=A]: `UserIdData` → `void`, chamado pelo orquestrador na remoção. A recusa de login do removido (`STAFF_INACTIVE`) é um passo novo em `StartLogin`/`RefreshSession` via dado entregue pelo orquestrador ou checagem no middleware `tenant`: a decidir na T5 com o desenho que o `ArchitectureTest` aceitar (Identity não importa Team).
- `Orchestrator\OwnershipTransfer\Actions`: `ShowOwnershipTransfer` (pedido pendente + `candidates`), `RequestOwnershipTransfer`, `AcceptOwnershipTransfer`, `CancelOwnershipTransfer`, `DeclineOwnershipTransfer`. Reaproveitam `EnsureUserPassword` (conferência de senha), `PlaceStaffInUnit.php:22-24` (garante ficha ativa da dona antiga), `Tenant` (nova Action `ChangeOrganizationOwner` em `Tenant/Actions`, hoje só há leitura: `ShowOrganizationOwnerId.php:14`) e `Identity` (nova Action `ChangeUserRole`).
- `Tenant\Actions\ChangeOrganizationOwner` e `Identity\Actions\ChangeUserRole`: pequenas e sem regra; a regra mora no orquestrador.

**Data (Spatie)**
- `UserPasswordChangeData`: `current_password` (Required, StringType, Max 72), `password` (Required, StringType, Min 8, Max 72). Modelo: `ClientPasswordChangeData.php:15-20`.
- `UpdateStaffProfileData`: `phone` (nullable, StringType, Regex `^\+?[0-9]{10,15}$`), `birthday` (nullable, Date `Y-m-d`, antes de hoje, depois de 1900-01-01). Campos ausentes não alteram; `null` limpa (AC11).
- `StaffData` ganha `phone` (?string), `birthday` (?string), `removed_at` (?string); `Team/Support/StaffDataMapper` mapeia. `PublicStaffData` NÃO muda (AC15).
- `StaffRemovalConflictData` (lista de atendimentos), reaproveitando o formato da 0003.
- `OwnershipTransferData` (id, status, to_user, from_user, expires_at), `OwnershipTransferCandidateData` (user_id, name, unit_name), `RequestOwnershipTransferData` (to_user_id, password), `AcceptOwnershipTransferData` (password), `OwnershipTransferStateData` (pending ?, candidates, incoming ?).

**Models/migrations** (nomes em inglês, datas na ordem do repositório)
1. `add_profile_and_removal_to_staff_table`: `staff.phone` string(20) null, `staff.birthday` date null (ver D1: se B, vai para `users`), `staff.removed_at` timestamp null, `staff.removed_by` unsignedBigInteger null (user id, sem FK para não bloquear exclusão de usuário). Índice `(tenant_id, active, removed_at)`. Backfill (AC27) na própria migration.
2. `create_ownership_transfers_table`: `id`, `organization_id` (FK cascade), `from_user_id`, `to_user_id` (FK users), `status` string (`pending|accepted|declined|canceled|expired`), `expires_at`, `resolved_at` null, timestamps. Índice único parcial por organização com `pending` (no MySQL/SQLite sem índice parcial: coluna gerada ou checagem na Action com `lockForUpdate`; definir na T7), índice `(to_user_id, status)`.
3. Sem migration em `users` para a senha (usa `password` existente) nem em `organizations` (usa `owner_user_id`).

**Rotas/API** (todas sob `auth:api` + `tenant`, resposta de sucesso = o próprio Data)
- `POST /api/me/password` (`throttle:password-change`) → `SessionData`. Em `Identity/Routes/api.php`.
- `PATCH /api/team/staff/{id}` → `StaffData`, `whereNumber('id')`. Em `Orchestrator/StaffInvite/Routes/api.php`.
- `PATCH /api/team/staff/{id}/active` (existente, `Routes/api.php:12`): ganha 409 e `removed_at`.
- `GET /api/organization/ownership-transfer` → `OwnershipTransferStateData`.
- `POST /api/organization/ownership-transfer` → 201 `OwnershipTransferData`.
- `POST /api/organization/ownership-transfer/accept`, `.../decline`, `.../cancel` → `OwnershipTransferData`.
- Todas as rotas de transferência: o alvo pode estar em outra unidade da mesma organização; o escopo é a `organization_id` do usuário logado, nunca um parâmetro do cliente.

**Exceções (código de erro / HTTP)**
- Existentes reaproveitadas: `OWNER_REQUIRED` (403), `STAFF_NOT_FOUND` (404), `CANNOT_DEACTIVATE_SELF` (422), `STAFF_HAS_UPCOMING_APPOINTMENTS` (409).
- Novas: `STAFF_ACTIVE_ELSEWHERE` (409), `STAFF_INACTIVE` (403, D5=A), `OWNERSHIP_TRANSFER_INVALID_TARGET` (422), `OWNERSHIP_TRANSFER_PENDING` (409), `OWNERSHIP_TRANSFER_NOT_FOUND` (404), `OWNERSHIP_TRANSFER_EXPIRED` (422). Senha atual errada: `ValidationException` em `current_password`/`password`, como no cliente. Cada código ganha chave em `errors.api.*` no `pt-BR.ts`.

**Jobs/eventos/filas**
- E-mails (Notification, fila existente): pedido de transferência ao alvo, resultado a ambos (AC28, AC42).
- Expiração: sem job; o pedido vencido é tratado na leitura (`expires_at < now()`) e vira `expired` ao tentar aceitar/consultar. Sem comando agendado no MVP.

**Testes** (PHPUnit 11, AAA, em `Domain/<X>/Tests/Feature`): por AC acima. Isolamento por tenant: AC14, AC26, AC41. `QueryBudgetTest`: a lista da equipe continua sem N+1 com os campos novos (sem consulta extra por profissional).

## 6. Frontend (Vue)

- **Telas/rotas**
  - `Domain/Settings/SecuritySettingsTab.vue` (hoje só 2FA e push, l.79-148): novos cartões "Senha" e "Dono da conta" (este só aparece conforme papel e dado da API). Barbeiro continua vendo só "Segurança" em "Configurações" (0008 l.33-34).
  - `Domain/Team/TeamView.vue` (toggle em l.149): abas "Ativos | Removidos", botão "Remover" no lugar do toggle (ver D12), "Editar ficha" abrindo o formulário (overlay via `useQueryOverlay`, padrão do mover, `TeamView.vue` e 0003 P3), lista de atendimentos no 409.
  - Store: ações novas em `Domain/Team` e `Domain/Identity/auth.store` (`changePassword`), lendo `response.data`.
- **Componentes do DS reutilizados:** `TextField` (senha, telefone, data), `BaseButton`, `BaseCard`, `BaseTabs` (abas Ativos/Removidos; tem teste), `SettingsCard`, `ToggleSwitch` (só se D12=B), `SelectField` (escolher o novo dono, nunca `<select>` nativo, `base-ds.md` l.13), `AvatarImage`, `UndoToast` (opcional ao remover). Modelo de formulário de senha: `Client/ClientProfileView.vue:76-97`.
- **Componentes novos:** nenhum no DS. Telas novas locais: `PasswordCard.vue`, `StaffProfileForm.vue`, `RemovedStaffList.vue`, `OwnershipCard.vue` (feature, não DS). Se a data do aniversário pedir um campo de data que o DS não tem, passa por `linkcut-evoluir-design-system` (hoje `TextField` com `type="date"`; a confirmar).
- **Estados:** vazio (sem removidos; sem candidatos a dono), carregando (botão ocupado, `aria-busy`), erro (envelope traduzido por `errors.api.<code>`; `current_password` com texto próprio), sucesso (aviso `role="status"`).
- **i18n:** chaves novas em `pt-BR.ts`: `settings.security.password.*`, `team.profile.*`, `team.removed.*`, `team.remove.*`, `account.ownership.*`, `errors.api.STAFF_ACTIVE_ELSEWHERE`, `STAFF_INACTIVE`, `OWNERSHIP_TRANSFER_*`. Os textos que o cliente (dona/barbeiro) lê estão sujeitos a D12 e D13; o executor não inventa texto sem a decisão.
- **Testes:** vitest por tela (AC45-AC48) com dona e barbeiro; `npm run typecheck`, `npx vitest run`, `npm run build`.

## 7. Riscos e decisões

Riscos
- **Nunca apagar ficha:** `commission_entries.staff_id` tem cascade delete (0003 l.26). Teste AC19 trava.
- **Duas fichas ativas do mesmo login:** restaurar uma ficha antiga de quem foi movido quebra "um barbeiro, uma filial ativa" (0003 l.35). AC24-AC25 tratam.
- **Revogar a sessão atual por engano:** o refresh do aparelho atual precisa de par novo (`IssueSession`), senão a dona é deslogada ao trocar a senha. AC5.
- **Acesso do removido:** não encontrei checagem de `staff.active` no login nem no middleware `tenant` (busca por `active` em `Identity` e `Team` só achou leitura de agenda/reserva e escritas). Sem D5=A, o barbeiro removido continua entrando no painel.
- **Dona antiga sem permissões:** a ficha de dona pode não ter linha em `staff_permissions` (`Staff::permissions` é `hasOne`, `Staff.php:52-55`; `CreateOwnerStaff.php:32` cria a ficha, sem confirmar permissões). Como barbeiro, falha fechado ou aberto? A conferir na T8; o padrão de permissões da dona antiga é parte de D10.
- **Dado de dono em 5 lugares:** `owner_user_id` é lido em `EndDueLoans`, `ExportBarbershopData`, `DeleteBarbershopAccount`, `RequestBooking.php:202-205`, `CreateUnit.php:95-96`, `BackfillStaffSchedule.php:34,130-135` (`00-mapa-codigo.md` F231): a troca é a única escrita nova; teste de regressão por consumidor (AC35 cobre `RequestBooking`).
- **`users.tenant_id` do novo dono:** continua a unidade dele; `StartLogin.php:37-38` já aceita o dono da marca em qualquer unidade pela `organization_id`. Não mover o `tenant_id` na troca (`MoveUserToUnit.php:15` é para movimento de filial, outro fluxo).
- **Barbeiro individual (sem equipe):** não há para quem passar a conta (AC43); a tela explica.
- **LGPD:** telefone e aniversário são dados pessoais do profissional (a dona é a controladora; o profissional é o titular). Minimização: opcionais (D2), visíveis só à dona e ao próprio titular (AC13), fora da API pública (AC15), incluídos na exportação (AC16) e removidos com a exclusão da conta (colunas da própria `staff`). Retenção de ficha removida: ficam enquanto a conta existir (histórico de comissão); pedido de eliminação do titular fica para o fluxo de exclusão de conta existente (fora do MVP). Log sem senha, hash ou telefone completo (usar `ContactMask`, `Identity/Support/ContactMask`).

Decisões abertas (as recomendações usam fato; sem fato, "sem recomendação")

- **[DECIDIR D1] Onde mora o telefone e o aniversário da ficha?** — A) em `staff` (por unidade): serve também para quem ainda não aceitou o convite (a ficha existe antes do login, `Staff.php:15` "user_id is null until the invite is accepted"). B) `phone` em `users` (já existe, `User.php:34`, usado para 2FA por SMS `User.php:55-58`) e `birthday` em `users`: um dado por pessoa, sem repetir ao mover de filial. Recomendação: A. Fato: a ficha é por unidade e pode ter dois registros para o mesmo login (`unique(tenant_id,user_id)`, 0003 l.21); com B, o telefone do 2FA ficaria editável pela dona, e `users.phone` tem efeito de segurança (canal de código). Custo de A: dado repetido em movimento de filial (a dona redigita; aceitável).
- **[DECIDIR D2] Telefone e aniversário são obrigatórios?** — A) opcionais. B) telefone obrigatório e aniversário opcional. C) ambos obrigatórios. Recomendação: A. Fato: no concorrente só e-mail e senha são obrigatórios, e "Endereço é opcional" (catálogo F13); aniversário é dado pessoal (minimização LGPD) e nada no linkcut depende dele hoje (mensagens de aniversário estão no módulo 14, `02-modulos.md` l.33).
- **[DECIDIR D3] Quem edita a ficha?** — A) só a dona. B) a dona e o próprio barbeiro (a própria ficha). Recomendação: A para o MVP. Fato: 0008 (l.26-35) trava as escritas de configuração na dona e o `PATCH team/staff/*/permissions` e `active` já são só dela (`UpdateTeamStaffActive.php:24`); B exige uma rota "minha ficha" sem gate de dona e novo teste de escrita própria.
- **[DECIDIR D4] Remover quem tem atendimentos futuros?** — A) recusa com a lista (`STAFF_HAS_UPCOMING_APPOINTMENTS`), a dona passa os atendimentos antes. B) permite e avisa que os atendimentos ficam com o profissional removido. Recomendação: A. Fato: o concorrente bloqueia por comanda aberta (catálogo F65); a 0003 já usa recusa com lista para o mesmo risco (0003 l.61, `MoveStaff.php:89`) e o "Passar para outro barbeiro" existe (`ReassignAppointment.php`). Hoje a remoção (desligar) não confere nada (`UpdateStaffActive.php:19-27`): mudar muda o comportamento da tela atual.
- **[DECIDIR D5] O profissional removido ainda entra no painel?** — A) não: sessões revogadas e login recusado (`STAFF_INACTIVE`) até restaurar. B) entra como hoje; só some da agenda e da reserva. Recomendação: A. Fato: a pergunta é de produto (acesso de ex-funcionário), e não há checagem de `active` em login/middleware (ver Riscos); o concorrente trata acesso em "Dados Usuário > Acesso" por profissional (catálogo F22), então a separação "remover" vs "bloquear acesso" também é possível: C) remover não mexe no acesso; o bloqueio de acesso vira outra função (fora do MVP). Sem fato que decida entre A e C.
- **[DECIDIR D6] Trocar a senha encerra as outras sessões?** — A) sim, mantém a atual com sessão nova. B) não. Recomendação: A. Fato: o cliente do linkcut já faz assim (`ChangeClientPassword.php:17-20,33-34`); a razão de trocar senha costuma ser suspeita de acesso indevido.
- **[DECIDIR D7] Trocar a senha exige código 2FA além da senha atual?** — A) só a senha atual. B) senha atual + código por e-mail. Recomendação: A. Fato: o login usa senha + 2FA (`StartLogin.php:44-49`), mas o desafio é do login (`TwoFactorChallenge`), e as rotas autenticadas não têm como reenviar código (`Identity/Routes/api.php:9,12-15`); o cliente troca só com a atual (`ClientPasswordChangeData`). B é um módulo à parte.
- **[DECIDIR D8] Política da nova senha.** — A) mínimo 8, máximo 72, como o cliente (`ClientPasswordChangeData.php:18`). B) regra mais forte (maiúscula, número). Recomendação: A, para a dona e o barbeiro terem a mesma regra do cadastro; conferir antes se o cadastro da dona usa 8 (não verifiquei `SignUpBarber`/`CreateOwner`) e alinhar.
- **[DECIDIR D9] Como a troca de dono vira efetiva?** — A) na hora, só com a senha da dona. B) em dois passos: a dona pede, o barbeiro aceita com a senha dele em até 7 dias (prazo editável). Recomendação: B. Fato: quem é `owner` pode baixar todos os dados e excluir a conta inteira (`ExportBarbershopData.php:60`, `DeleteBarbershopAccount.php:49`) e vê as comissões e despesas da marca (0008 l.28-32; `PresentCommissionReport.php:39`); passar isso sem o aceite de quem recebe cria um dono à força. Custo: tabela `ownership_transfers` e uma tela a mais (T7-T9). Com A, desaparecem a tabela e o AC36-AC41 (tarefas caem de 3 para 2).
- **[DECIDIR D10] O que acontece com a dona antiga?** — A) vira barbeiro da equipe, com a ficha ativa e as 3 chaves da equipe no padrão de quem entra por convite (ver `StaffPermissionsData`), a nova dona ajusta depois. B) perde o acesso (ficha removida, sessões revogadas, D5). C) a dona escolhe na hora entre A e B. Recomendação: A. Fato: é reversível (a nova dona remove a ficha pelo F65 se quiser), não perde histórico (as comissões e atendimentos dela ficam na ficha, 0003 l.26) e a conta que vende não deixa a nova dona sem agenda e sem o cadastro; B apaga acesso de forma que só a nova dona desfaz. Texto exibido ao cliente exige confirmação do dono do produto.
- **[DECIDIR D11] Quem pode ser o novo dono?** — A) só barbeiro já na equipe da organização (login ativo, ficha ativa). B) também uma pessoa nova por convite de e-mail. Recomendação: A. Fato: `owner_user_id` é um `users.id` (`Organization.php:21`), o convite só cria usuário no aceite (`StaffInviteMail`/`ConsumeStaffInvite`), e a troca em dois passos (D9=B) já exige alvo logável; B soma o fluxo de cadastro, o caso "e-mail já existe" e o de organização sem usuário. Ver Fora do MVP.
- **[DECIDIR D12] Como a dona remove na tela?** — A) botão "Remover" na lista de Ativos e aba "Removidos" com "Restaurar" (como o concorrente). B) manter o toggle Ativo/Inativo atual e só filtrar os inativos na aba. Recomendação: A. Fato: o concorrente usa lixeira e "Removidos" (catálogo F65) e a tela tem hoje o rótulo `team.inactive` junto do toggle (`TeamView.vue:144,149`), que mistura "removido" com "desligado por movimento". Texto exato dos botões e do aviso é do dono do produto.
- **[DECIDIR D13] Nomes e textos que o cliente vê** (cartão "Dono da conta", "Passar a conta para…", e-mails de pedido/aceite, aviso de confirmação ao remover). — A) usar os termos "dono da conta" e "Removidos" (já usados em 0008 e no catálogo). B) outros termos escolhidos pelo dono do produto. Recomendação: A; sem fato sobre a preferência de redação. O executor para e pergunta antes de fixar textos longos.

## 8. Tarefas sugeridas

Cada uma até 1 dia, termina com "pare ao terminar". Ordem: senha (independente) → ficha → lixeira → dono. Esboço; o detalhamento (`03-tarefas.md`) só depois da spec aprovada e das D resolvidas.

- **T1 (R1+R2, senha, backend):** `UserPasswordChangeData`, `ChangeUserPassword`, rota `POST /api/me/password`, limiter `password-change`, testes AC1-AC4, AC5-AC8 (D6, D7, D8).
- **T2 (R3, senha, front):** cartão "Senha" na aba "Segurança", store `changePassword`, i18n, testes AC45.
- **T3 (R1+R2, ficha, backend):** migration `phone/birthday` (D1), `UpdateStaffProfileData`, `UpdateStaffProfile`, `UpdateTeamStaffProfile`, `PATCH team/staff/{id}`, `StaffData` com os campos, testes AC9-AC16 (D2, D3).
- **T4 (R3, ficha, front):** `StaffProfileForm.vue` em "Minha equipe", testes AC46.
- **T5 (R1+R2, lixeira, backend):** migration `removed_at/removed_by` e backfill, `UpdateStaffActive` com `removed_at`, conferência de atendimentos futuros (D4), `STAFF_ACTIVE_ELSEWHERE`, revogação e `STAFF_INACTIVE` (D5), testes AC17-AC27.
- **T6 (R3, lixeira, front):** abas Ativos/Removidos, confirmação, lista do 409, "Restaurar", testes AC47 (D12).
- **T7 (R1, dono, backend base):** migration `ownership_transfers`, `RequestOwnershipTransfer`, `ShowOwnershipTransfer`, `CancelOwnershipTransfer`, rotas, e-mail ao alvo, testes AC28-AC32, AC38 (cancelar), AC41, AC43 (D9, D11).
- **T8 (R2, dono, aceite):** `AcceptOwnershipTransfer`/`DeclineOwnershipTransfer`, `ChangeOrganizationOwner`, `ChangeUserRole`, ficha e permissões da dona antiga (D10), e-mails, testes AC33-AC37, AC39-AC40, AC42, AC44.
- **T9 (R3+R4, dono, front e fechamento):** `OwnershipCard.vue`, testes AC48; passada final: `pint --test`, `php artisan test`, `ArchitectureTest`, `QueryBudgetTest`, typecheck, vitest, build, smoke com dona e barbeiro das contas de demonstração.

Esforço estimado: 9 tarefas de até 1 dia (cerca de 9 dias de execução). Se D9=A, T7+T8 viram uma tarefa; se D5=B, T5 encolhe. Dependências: T2 depende de T1; T4 de T3; T6 de T5; T9 de T8. T1-T2, T3-T4, T5-T6 e T7-T9 são frentes independentes entre si, exceto que T5 e T8 mexem em `UpdateStaffActive`/ficha da dona e não devem rodar no mesmo dia.
