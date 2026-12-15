# Conta e acesso — tarefas

Spec: `02-spec.md` (aprovada em 2026-12-07). Decisão: `04-decisao-rascunho.md` (0010). Cada tarefa tem até 1 dia e termina com "pare ao terminar": o executor não começa a seguinte.

## Regras comuns a todas as tarefas

- Padrão: Action + Data do Spatie, controller fino, sem Form Request/JsonResource/Repository; código, tabelas, colunas e logs em inglês; textos de tela em `i18n/pt-BR.ts`.
- Testes em AAA. Toda leitura/escrita por tenant tem teste que tenta o dado de outro tenant/unidade e falha (G6).
- Não editar `ArchitectureTest` nem `QueryBudgetTest` para fazer passar (só acrescentar o caso da tarefa no `QueryBudgetTest` quando pedido).
- Não abrir `.env*`, não citar tokens ou senhas, sem `git add/commit/push`.
- Gates (`.claude/skills/linkcut-orquestrador/references/gates.md`): G1 a G6, G9 e G10 em toda tarefa; G7 e G8 conforme a linha "Gates" de cada tarefa.
- Comandos de backend (em `backend/`): `vendor/bin/pint --test`, `php artisan test` (com filtro `--filter=<Classe>` durante o trabalho; completo ao fechar). Frontend (em `frontend/`): `npm run typecheck`, `npx vitest run`, `VITE_API_URL=/api npm run build`. Com Docker, os alvos do `Makefile` (`make test`, `make typecheck`, `make test-web`, `make build`).

## Ordem e dependências

| Tarefa | Entrega | Depende de | Dias |
|---|---|---|---|
| T1 | Removido/desativado perde o acesso (segurança, D5) | nenhuma | 1 |
| T2 | Lixeira: `removed_at`, backfill, remover/restaurar | T1 | 1 |
| T3 | Lixeira: recusa com atendimentos futuros e `STAFF_ACTIVE_ELSEWHERE` | T2 | 1 |
| T4 | Lixeira: tela (abas, confirmação, 409, restaurar) | T3 | 1 |
| T5 | Trocar a própria senha: backend | nenhuma (pode rodar logo após T1) | 1 |
| T6 | Trocar a própria senha: tela | T5 | 1 |
| T7 | Ficha: `phone`/`birthday` backend | T2 (mesmo `StaffData`/mapper) | 1 |
| T8 | Ficha: tela | T7 e T4 (mesma `TeamView.vue`) | 1 |
| T9 | Dono da conta: pedido, consulta e cancelamento (backend) | nenhuma (após T2: T2 e T10 não no mesmo dia) | 1 |
| T10 | Dono da conta: aceitar e recusar (backend) | T9 | 1 |
| T11 | Dono da conta: tela e fechamento do módulo | T10, T6 (mesma aba "Segurança") | 1 |

Total: 11 tarefas, 11 dias de execução. Caminho crítico: T1 → T2 → T3 → T4 → T8 e T9 → T10 → T11. T5-T6 e T9-T10 são frentes independentes. Arquivos compartilhados: `UpdateStaffActive`/`UpdateTeamStaffActive` (T1, T2, T3: em sequência, nunca no mesmo dia), `StaffData`/`StaffDataMapper` (T2, T7), `TeamView.vue` (T4, T8), `SecuritySettingsTab.vue` (T6, T11), ficha da dona (T10).

---

## T1 — Removido/desativado perde o acesso (D5, segurança) · ✅ (11/12, 2489657)

**Objetivo:** hoje um profissional desativado continua entrando no painel. Corrigir primeiro.

**ACs literais:**
- AC22: Dado um barbeiro removido (ficha `active=false`) com login, então as sessões dele ficam revogadas na remoção e o login/refresh dele é recusado com 403 `STAFF_INACTIVE`; ao restaurar volta a entrar. Teste: `test_removed_barber_cannot_sign_in_and_can_after_restore`.

**Faça:**
- `Identity\Actions\RevokeUserSessions` (`UserIdData` → `void`): revoga os tokens de acesso e os `RefreshToken` ativos (modelo `Logout.php:22-27`).
- `UpdateTeamStaffActive` (orquestrador) chama `RevokeUserSessions` ao desativar uma ficha que tem `user_id`.
- Recusa de login (`StartLogin`) e de refresh (`RefreshSession`) e/ou middleware `tenant` com `StaffInactiveException` (403 `STAFF_INACTIVE`), olhando a ficha do usuário na unidade em que ele entra. Dona/dono da marca nunca é barrado. O barbeiro movido de filial entra pela ficha ativa da unidade atual. Se `ArchitectureTest` impedir (Identity não importa Team), desenhar por orquestrador ou contrato entregue por quem cruza domínios; se nada couber sem editar o `ArchitectureTest`, pare e pergunte.
- Chave `errors.api.STAFF_INACTIVE` no `pt-BR.ts` (termo de D13; sem frase longa inventada).

**Arquivos (provável):** `backend/src/Domain/Identity/Actions/{RevokeUserSessions,StartLogin,RefreshSession}.php`, `Identity/Exceptions/StaffInactiveException.php`, `Identity/Data/UserIdData.php` (se não existir), `Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php`, testes em `Identity/Tests/Feature/StaffInactiveAccessTest.php`, `frontend/src/i18n/pt-BR.ts`.
**Não tocar:** `ArchitectureTest`, migrations, `StaffData`, telas, fluxo do cliente (`Client/*`).

**Testes exigidos:** `test_removed_barber_cannot_sign_in_and_can_after_restore` (login recusado, refresh recusado, token antigo revogado, restaurado volta a entrar); barbeiro movido de filial com ficha antiga inativa e nova ativa entra; dona nunca é barrada; barbeiro da unidade B não é afetado por remover ficha da unidade A (isolamento).
**Gates:** G1-G6, G9, G10; G7 n.a. (sem rota pública nova; confirmar que `StartLogin`/refresh não ganham consulta em N+1); G8 n.a. (sem tela; smoke de login do `barbeiro@cortefino.app` opcional).
**Comandos:** `php artisan test --filter=StaffInactiveAccess`, `php artisan test --filter=ArchitectureTest`, `vendor/bin/pint --test`, `php artisan test`.

---

## T2 — Lixeira: `removed_at`, backfill, remover e restaurar · ✅ (12/12, 4710eee)

**ACs literais:**
- AC17: Dado uma ficha ativa de barbeiro sem atendimentos futuros, quando a dona remove (`PATCH /api/team/staff/{id}/active` `{active:false}`), então `active=false`, `removed_at` preenchido, some de `ListPublicStaff` e aparece em "Removidos". Teste: `RemoveStaffTest::test_owner_removes_staff_and_it_leaves_booking`.
- AC18: Dado uma ficha removida, quando a dona restaura (`{active:true}`), então `active=true`, `removed_at` nulo e ela volta à lista e à reserva. Teste: `test_owner_restores_staff`.
- AC19: Dado a remoção, então nenhuma linha de `staff`, `commission_entries`, `bookings` do profissional some e não existe rota DELETE de profissional. Teste: `test_removing_never_deletes_rows` e `test_no_delete_route_for_staff`.
- AC20: Dado a dona removendo a própria ficha, então 422 `CANNOT_DEACTIVATE_SELF`. Teste: `test_owner_cannot_remove_self`.
- AC23: Dado o barbeiro (não dona), quando tenta remover ou restaurar, então 403 `OWNER_REQUIRED`. Teste: `test_barber_cannot_remove_or_restore`.
- AC24: Dado uma ficha desativada por movimento de filial, então ela NÃO aparece em "Removidos" (sem `removed_at`). Teste: `test_staff_deactivated_by_a_move_is_not_listed_as_removed`.
- AC26: Dado ficha de outra unidade, então 404 `STAFF_NOT_FOUND` (remover e restaurar). Teste: `test_remove_and_restore_are_tenant_scoped`.
- AC27: Dado a migration, então as fichas já inativas que não aparecem em `staff_moves` ganham `removed_at = updated_at` e as ligadas a movimentos ficam sem. Teste: `test_removed_at_backfill`.

**Faça:** migration `add_removal_to_staff_table` (`removed_at`, `removed_by`, índice `(tenant_id, active, removed_at)`, backfill); `Staff` casts/fillable; `StaffData` ganha `removed_at`; `StaffDataMapper`; `UpdateStaffActive` grava/zera `removed_at` e `removed_by`; `DeactivateStaffForMove` continua sem `removed_at`. A lista `GET /api/team/staff` devolve ativos e removidos (o front separa por `removed_at`), sem N+1 (`QueryBudgetTest`).

**Arquivos (provável):** `backend/database/migrations/*_add_removal_to_staff_table.php`, `Team/Models/Staff.php`, `Team/Data/StaffData.php`, `Team/Support/StaffDataMapper.php`, `Team/Actions/UpdateStaffActive.php`, `Orchestrator/StaffInvite/Actions/{UpdateTeamStaffActive,PresentStaffList}.php`, testes em `Team/Tests/Feature/RemoveStaffTest.php`, `Tests/.../QueryBudgetTest` (caso da lista da equipe).
**Não tocar:** `DeactivateStaffForMove` (regra), rotas DELETE (não criar), `PublicStaffData`, telas, `Schedule`.

**Testes exigidos:** os de cima; isolamento por tenant (AC26) e `QueryBudgetTest` da lista.
**Gates:** G1-G7, G9, G10 (G7: lista da equipe no `QueryBudgetTest`); G8 n.a. (sem tela).
**Comandos:** `php artisan migrate:fresh --env=testing` (se o projeto usa) ou `php artisan test --filter=RemoveStaff`, `php artisan test --filter=QueryBudget`, `vendor/bin/pint --test`, `php artisan test`.

---

## T3 — Lixeira: recusa com atendimentos futuros e restaurar bloqueado em outra unidade · ✅ (12/12, a32d045)

**ACs literais:**
- AC21: Dado o profissional com atendimentos pendentes ou confirmados de hoje em diante, quando a dona remove, então 409 `STAFF_HAS_UPCOMING_APPOINTMENTS` com `data.appointments` (id, data, hora, cliente), como em `Orchestrator/StaffMove/Exceptions/StaffHasUpcomingAppointmentsException.php:21`, e nada muda. Restaurar nunca é bloqueado por isto. Teste: `test_removal_is_refused_with_upcoming_appointments`.
- AC25: Dado restaurar a ficha de quem já tem outra ficha ativa em outra unidade, então 409 `STAFF_ACTIVE_ELSEWHERE` e nada muda. Teste: `test_restore_is_refused_when_active_in_another_unit`.

**Faça:** em `UpdateTeamStaffActive`, antes de remover, consultar atendimentos futuros do profissional (reaproveitar a consulta de `MoveStaff.php:~80-89`; se estiver acoplada, extrair para uma Action do `Schedule` chamada pelo orquestrador, sem copiar regra) e lançar a exceção existente ou uma equivalente no namespace do orquestrador com o mesmo formato (`StaffRemovalConflictData`). Em restaurar, `StaffActiveElsewhereException` (409) quando o `user_id` já tem ficha ativa em outra unidade (regra 0003 l.35). Chave `errors.api.STAFF_ACTIVE_ELSEWHERE`. Não ligar remoção a `RevokeUserSessions` antes de passar na conferência (nada muda quando recusa).

**Arquivos (provável):** `Orchestrator/StaffInvite/Actions/UpdateTeamStaffActive.php`, `Team/Actions/UpdateStaffActive.php`, `Team/Exceptions/StaffActiveElsewhereException.php`, `Team/Data/StaffRemovalConflictData.php`, `Schedule/Actions/*` (só se precisar extrair a consulta), testes em `RemoveStaffTest`, `pt-BR.ts`.
**Não tocar:** `MoveStaff` além de extrair a consulta sem mudar comportamento (os testes da 0003 devem seguir verdes), migrations, telas.

**Testes exigidos:** AC21 (inclui "nada muda" e "restaurar não é bloqueado"); AC25; atendimento de outro profissional/unidade não bloqueia (isolamento); testes de `StaffMove` verdes.
**Gates:** G1-G6, G9, G10; G7 (consulta de futuros sem N+1; `QueryBudgetTest` se tocar lista); G8 n.a.
**Comandos:** `php artisan test --filter=RemoveStaff`, `php artisan test --filter=StaffMove`, `vendor/bin/pint --test`, `php artisan test`.

---

## T4 — Lixeira: tela · ✅ (12/12, 29bfa14)

**ACs literais:**
- AC47: "Minha equipe" tem as abas "Ativos" e "Removidos"; "Remover" pede confirmação; o 409 de atendimentos futuros lista os atendimentos; "Restaurar" volta o profissional. Teste: `TeamView.test.ts`.

**Faça:** `TeamView.vue`: `BaseTabs` Ativos | Removidos (separar por `removed_at`); botão "Remover" (confirmação) no lugar do toggle; lista de atendimentos no 409; `RemovedStaffList.vue` com "Restaurar" (erro `STAFF_ACTIVE_ELSEWHERE` traduzido); estados vazio/carregando/erro/sucesso; barbeiro não vê os botões. Textos em `pt-BR.ts` (`team.removed.*`, `team.remove.*`), termos "Removidos" e "Remover" (D13). Rótulo `team.inactive` do movimento de filial permanece distinto.

**Arquivos (provável):** `frontend/src/Domain/Team/TeamView.vue`, `Domain/Team/RemovedStaffList.vue`, `Domain/Team/team.store.ts`, `Domain/Team/TeamView.test.ts`, `frontend/src/i18n/pt-BR.ts`.
**Não tocar:** componentes do DS (usar `BaseTabs`, `BaseButton`, `BaseCard`), backend, `ToggleSwitch` (apenas deixa de ser usado aqui).

**Testes exigidos:** vitest com dona (abas, remover com confirmação, 409 lista, restaurar, 422/409 de restaurar) e barbeiro (sem botões).
**Gates:** G1-G6, G9, G10; G7 n.a.; G8 smoke como `dona@cortefino.app` e `barbeiro@cortefino.app` a 375 px e desktop.
**Comandos:** `npm run typecheck`, `npx vitest run src/Domain/Team`, `npx vitest run`, `VITE_API_URL=/api npm run build`.

---

## T5 — Trocar a própria senha: backend · ✅ (13/12, abc69bb)

**ACs literais:** AC1 a AC8 da spec (seção 5, bloco "Senha"), com os testes `ChangeUserPasswordTest::test_owner_changes_password`, `test_barber_changes_only_own_password`, `test_wrong_current_password_is_a_field_error_and_changes_nothing`, `test_new_password_length_is_validated`, `test_other_sessions_end_and_this_one_gets_a_new_session`, `test_requires_authentication`, `test_wrong_attempts_are_throttled`, `test_log_has_no_secret`.

**Faça:** `UserPasswordChangeData`, `ChangeUserPassword` (reaproveita `RevokeUserSessions` da T1 para as outras sessões, preservando a atual e emitindo par novo com `IssueSession`), rota `POST /api/me/password` com `throttle:password-change` (limiter novo em `AppServiceProvider`), log `user_password_changed` só com `user_id`. Conferir se o cadastro da dona usa 8 a 72 (D8): se divergir, registrar no relatório e parar sem alterar o cadastro.

**Arquivos (provável):** `Identity/Data/UserPasswordChangeData.php`, `Identity/Actions/ChangeUserPassword.php`, `Identity/Routes/api.php`, `app/Providers/AppServiceProvider.php`, `Identity/Tests/Feature/ChangeUserPasswordTest.php`.
**Não tocar:** `Client/*`, `StartLogin` além do já feito na T1, migrations, telas.

**Testes exigidos:** os 8 acima; AC2 é o isolamento (senha de outro usuário da mesma unidade não muda).
**Gates:** G1-G6, G9, G10; G7 n.a. (rota autenticada, não pública); G8 n.a.
**Comandos:** `php artisan test --filter=ChangeUserPassword`, `vendor/bin/pint --test`, `php artisan test`.

---

## T6 — Trocar a própria senha: tela · ✅ (13/12, c5ae21d)

**ACs literais:**
- AC45: Aba "Segurança" tem o cartão "Senha" para dona e barbeiro: botão desabilitado até haver senha atual e nova com 8+ caracteres, erro `current_password` mostra o texto de senha atual errada, sucesso limpa os campos. Teste: `SecuritySettingsTab.test.ts`.

**Faça:** `PasswordCard.vue` dentro de `SecuritySettingsTab.vue` (modelo `Client/ClientProfileView.vue:76-97`), `changePassword` em `auth.store` (lê `response.data` e guarda a sessão nova, sem deslogar o aparelho), chaves `settings.security.password.*`.

**Arquivos (provável):** `frontend/src/Domain/Settings/{SecuritySettingsTab.vue,PasswordCard.vue,SecuritySettingsTab.test.ts}`, `Domain/Identity/auth.store.ts`, `i18n/pt-BR.ts`.
**Não tocar:** DS, backend, cartões 2FA e push existentes (só acrescentar).

**Testes exigidos:** dona e barbeiro; botão desabilitado; 422 `current_password`; sucesso limpa campos e mantém a sessão.
**Gates:** G1-G6, G9, G10; G7 n.a.; G8 smoke com dona e barbeiro, 375 px e desktop.
**Comandos:** `npm run typecheck`, `npx vitest run src/Domain/Settings`, `npx vitest run`, `VITE_API_URL=/api npm run build`.

---

## T7 — Ficha: telefone e aniversário (backend) · ✅ (13/12, 13c8452)

**ACs literais:** AC9, AC10, AC11, AC12, AC13, AC14, AC15, AC16 da spec (seção 5, bloco "Ficha"), com `UpdateStaffProfileTest::test_owner_saves_phone_and_birthday`, `test_invalid_phone_and_birthday_are_rejected`, `test_phone_and_birthday_are_optional`, `test_barber_cannot_edit_a_profile`, `test_barber_list_has_only_own_profile_data`, `test_profile_of_another_tenant_is_not_found`, `test_public_staff_does_not_expose_phone_or_birthday`, `test_export_includes_staff_phone_and_birthday`.

**Faça:** migration `add_profile_to_staff_table`; `UpdateStaffProfileData`, `UpdateStaffProfile`, `UpdateTeamStaffProfile` (gate de dona), `PATCH /api/team/staff/{id}` (`whereNumber`); `StaffData` e mapper com `phone`/`birthday`; `PresentStaffList` mantém o barbeiro vendo só a própria ficha; `PublicStaffData` intocado; exportação traz os campos; log sem telefone completo (`ContactMask`). `QueryBudgetTest` da lista segue sem consulta extra.

**Arquivos (provável):** migration, `Team/Models/Staff.php`, `Team/Data/{StaffData,UpdateStaffProfileData}.php`, `Team/Actions/UpdateStaffProfile.php`, `Team/Support/StaffDataMapper.php`, `Orchestrator/StaffInvite/{Actions/UpdateTeamStaffProfile.php,Routes/api.php}`, testes em `Team/Tests/Feature/UpdateStaffProfileTest.php` e no teste da exportação.
**Não tocar:** `PublicStaffData`, `users.phone`/2FA, `InviteStaff` (convite continua só com `name`), telas.

**Testes exigidos:** os 8 acima; isolamento por tenant no AC14 e AC13 (colega não vaza); `QueryBudgetTest`.
**Gates:** G1-G7, G9, G10 (G7: `QueryBudgetTest`; rota pública `public/{slug}/staff` não deve mudar de forma, sem k6 novo se o diff não a toca); G8 n.a.
**Comandos:** `php artisan test --filter=UpdateStaffProfile`, `php artisan test --filter=QueryBudget`, `vendor/bin/pint --test`, `php artisan test`.

---

## T8 — Ficha: tela · ✅ (14/12, f46a22a)

**ACs literais:**
- AC46: "Minha equipe": formulário da ficha (telefone, aniversário) só para a dona; o barbeiro não vê o botão; erros 422 aparecem no campo. Teste: `TeamView.test.ts`.

**Faça:** `StaffProfileForm.vue` (overlay por `useQueryOverlay`, padrão do mover) aberto por "Editar ficha"; `TextField` para telefone e `type="date"` para aniversário (se o DS não servir, parar e acionar `linkcut-evoluir-design-system`); store com `updateStaffProfile`; chaves `team.profile.*`; barbeiro vê o telefone/aniversário só da própria ficha, sem botão.

**Arquivos (provável):** `frontend/src/Domain/Team/{TeamView.vue,StaffProfileForm.vue,team.store.ts,TeamView.test.ts}`, `i18n/pt-BR.ts`.
**Não tocar:** DS, backend, abas/remoção da T4 além do necessário para acrescentar o botão.

**Testes exigidos:** dona salva e vê 422 por campo; barbeiro sem botão.
**Gates:** G1-G6, G9, G10; G7 n.a.; G8 smoke dona e barbeiro, 375 px e desktop.
**Comandos:** `npm run typecheck`, `npx vitest run src/Domain/Team`, `npx vitest run`, `VITE_API_URL=/api npm run build`.

---

## T9 — Dono da conta: pedido, consulta e cancelamento (backend) · ✅ (14/12, 6235921)

**ACs literais:** AC28, AC29, AC30, AC31, AC32, AC41, AC43, AC44 da spec (seção 5, bloco "Trocar o dono") e, de AC38, a parte "a dona cancela" (`canceled`, ninguém muda de papel, o alvo não aceita mais: 404). Testes: `RequestOwnershipTransferTest::test_owner_requests_transfer_to_eligible_barber`, `test_wrong_password_creates_nothing`, `test_barber_cannot_request_transfer`, `test_ineligible_targets_are_refused`, `test_only_one_pending_transfer`, `test_transfer_is_scoped_to_the_organization`, `test_no_candidates_for_an_individual_account`, `test_deleting_the_account_removes_transfers`, e a parte de cancelar em `test_owner_cancels_and_target_declines` (a de recusar fecha na T10).

**Faça:** migration `create_ownership_transfers_table` (decidir o `pending` único: índice parcial, coluna gerada ou `lockForUpdate`, registrar a escolha); model; `ShowOwnershipTransfer`, `RequestOwnershipTransfer`, `CancelOwnershipTransfer`; rotas `GET/POST /api/organization/ownership-transfer` e `POST .../cancel`; e-mail ao alvo (Notification na fila existente); exceções `OWNERSHIP_TRANSFER_INVALID_TARGET`, `_PENDING`, `_NOT_FOUND`; escopo sempre pela `organization_id` do usuário logado; expiração 7 dias na leitura. Chaves de erro no `pt-BR.ts`.

**Arquivos (provável):** `Orchestrator/OwnershipTransfer/{Actions,Data,Exceptions,Models,Routes,Tests}`, migration, `Notification` (mail), `DeleteBarbershopAccount` só se precisar do cascade (FK cascade deve bastar), `pt-BR.ts`.
**Não tocar:** `Tenant`/`Identity` (a escrita é da T10), `ArchitectureTest`, telas.

**Testes exigidos:** os de cima; isolamento (AC41); AC28 confere o e-mail na fila (`Notification::fake`).
**Gates:** G1-G7, G9, G10 (G7: lista de candidatos sem N+1, entra no `QueryBudgetTest`); G8 n.a.
**Comandos:** `php artisan test --filter=OwnershipTransfer`, `php artisan test --filter=QueryBudget`, `vendor/bin/pint --test`, `php artisan test`.

---

## T10 — Dono da conta: aceitar e recusar (backend) · ✅ (15/12, ebcea87)

**ACs literais:** AC33, AC34, AC35, AC36, AC37, AC39, AC40, AC42 da spec e, de AC38, a parte "o alvo recusa". Testes: `AcceptOwnershipTransferTest::test_accept_swaps_owner_and_keeps_old_owner_as_barber`, `test_old_owner_loses_owner_routes_and_new_owner_gains_them`, `test_new_booking_push_goes_to_the_new_owner`, `test_only_the_target_can_accept`, `test_expired_transfer_cannot_be_accepted`, `test_accept_is_atomic`, `test_double_accept_is_idempotent`, `test_both_are_notified_on_accept`, `test_owner_cancels_and_target_declines`.

**Faça:** `AcceptOwnershipTransfer` (transação, `lockForUpdate` no pedido, `EnsureUserPassword` com a senha do alvo), `DeclineOwnershipTransfer`, `Tenant\Actions\ChangeOrganizationOwner`, `Identity\Actions\ChangeUserRole`; a dona antiga vira `barber` com ficha ativa via `PlaceStaffInUnit` e a linha de `staff_permissions` com as 3 chaves no padrão de convite (D10; conferir se `CreateOwnerStaff` já cria; se não, criar); não mover `users.tenant_id`; sessões da dona antiga não são revogadas; e-mails aos dois com data e nome da barbearia; rotas `POST .../accept` e `.../decline`. Ler (e registrar no relatório) os demais consumidores de `owner_user_id` (`EndDueLoans`, `ExportBarbershopData`, `DeleteBarbershopAccount`, `CreateUnit`, `BackfillStaffSchedule`): nenhum deve quebrar.

**Arquivos (provável):** `Orchestrator/OwnershipTransfer/Actions/{AcceptOwnershipTransfer,DeclineOwnershipTransfer}.php`, `Tenant/Actions/ChangeOrganizationOwner.php`, `Identity/Actions/ChangeUserRole.php`, `Orchestrator/OwnershipTransfer/Routes/api.php`, testes, notificações.
**Não tocar:** `RequestBooking`, `EndDueLoans` e demais consumidores (só ler), `ArchitectureTest`, telas, `MoveUserToUnit`.

**Testes exigidos:** os 9 acima; AC34 prova as duas pontas (403 e 200); AC36 e a recusa provam que nada muda de papel; pedido de outra organização continua 404.
**Gates:** G1-G6, G9, G10; G7 n.a. (sem rota pública); G8 n.a.
**Comandos:** `php artisan test --filter=OwnershipTransfer`, `php artisan test --filter=ArchitectureTest`, `vendor/bin/pint --test`, `php artisan test`.

---

## T11 — Dono da conta: tela e fechamento do módulo · ✅ (15/12, 8889770)

**ACs literais:**
- AC48: Aba "Segurança" (ou "Conta") tem o cartão "Dono da conta": só a dona vê "Passar a conta para…"; o alvo vê o convite pendente e aceita com a senha; vazio, carregando, erro e sucesso tratados. Teste: `OwnershipCard.test.ts`.

**Faça:** `OwnershipCard.vue` em `SecuritySettingsTab.vue` (dona: `SelectField` com candidatos + senha + cancelar pedido pendente; alvo: convite pendente com aceitar/recusar e senha; barbeiro sem convite não vê o cartão; vazio com aviso de barbeiro individual); store; chaves `account.ownership.*` e `errors.api.OWNERSHIP_TRANSFER_*`. Termo "dono da conta" (D13). Passada final do módulo: `pint --test`, `php artisan test` completo (inclui `ArchitectureTest` e `QueryBudgetTest`), typecheck, vitest, build, e smoke com dona e barbeiro; atualizar `00-status.md` e a seção 7 da decisão 0010 (quem executa é o fluxo de decisões, não o planejamento).

**Arquivos (provável):** `frontend/src/Domain/Settings/{SecuritySettingsTab.vue,OwnershipCard.vue,OwnershipCard.test.ts}`, store, `i18n/pt-BR.ts`.
**Não tocar:** DS, backend.

**Testes exigidos:** dona pede, cancela, vê vazio; alvo vê convite, aceita com senha, recusa; barbeiro não alvo não vê o cartão; erros `OWNERSHIP_TRANSFER_*` traduzidos.
**Gates:** G1-G6, G9, G10; G7 n.a.; G8 smoke completo (dona e barbeiro, 375 px e desktop, troca de dono de ponta a ponta nas contas de demonstração).
**Comandos:** `npm run typecheck`, `npx vitest run`, `VITE_API_URL=/api npm run build`; fechamento: `vendor/bin/pint --test`, `php artisan test`, `composer audit --no-dev`, `npm audit --omit=dev --audit-level=high` (só bloqueia se houve dependência nova).
