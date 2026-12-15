# Gates da tarefa 0010 T10 — Dono da conta: aceitar e recusar (commits 4acc1ec wip, ebcea87)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed (`linkcut-verificador`, 2 rodadas) |
| G2 testes backend | ✅ | `--filter=OwnershipTransfer` 28 testes, 237 assertions, 0 falhas; `php artisan test` completo 629 testes, 3268 assertions, 0 falhas; `ArchitectureTest` 2 passed; `QueryBudget` 0 falhas. Warnings = `file_get_contents(.env)` do ambiente sem `.env` |
| G3 frontend | ✅ | só `pt-BR.ts` (1 chave): typecheck sem erros, vitest 562 testes 0 falhas, build ok |
| G4 dependências | ✅ | sem dependência nova; advisories pré-existentes (composer: phpseclib, laravel/framework, lcobucci/jwt, livewire, guzzle; npm: 5 da cadeia vue-i18n) |
| G5 ACs | ✅ | AC33-AC37, AC39, AC40 (sequencial; SQLite não exercita o `lockForUpdate`), AC42 e o recusar do AC38 em `AcceptOwnershipTransferTest.php` (13 testes) e `RequestOwnershipTransferTest.php` (`07-revisao-tarefa-10.md`) |
| G6 contrato/fronteiras/isolamento | ✅ | accept/decline filtram por `organization_id` e `to_user_id` do logado; outra organização 404; `ChangeUserRole` (Identity) e `ChangeOrganizationOwner` (Tenant) sem import de outros domínios |
| G7 performance | n.a. | sem rota pública nem lista nova |
| G8 smoke | n.a. | sem tela (a tela é a T11) |
| G9 escopo | ✅ | `Orchestrator/OwnershipTransfer/**`, `Identity/Actions/ChangeUserRole.php` + Data, `Tenant/Actions/ChangeOrganizationOwner.php` + Data, `lang/pt_BR/ownership_mail.php`, `pt-BR.ts` (1 chave). Consumidores de `owner_user_id` só lidos |
| G10 revisão | ✅ | ciclo 0 APROVADA (opus): 0 IMPORTANTE, 6 MENOR; 1 (reconferir elegibilidade e dono atual depois do lock → 422 `OWNERSHIP_TRANSFER_INVALID_TARGET`), 2 (dona antiga sem ficha ganha agenda padrão, com teste), 3 (404 no accept depois de cancelar) e 5 (texto neutro "dono da conta") corrigidos |

## Consumidores de `owner_user_id` (lidos pelo executor)
`RequestBooking.php:202-209` (lê a cada pedido, AC35 provado) · `EndDueLoans.php:67-74` via `ShowOrganizationOwnerId` · `ExportBarbershopData.php:60` e `DeleteBarbershopAccount.php:49` (checam `role`, não `owner_user_id`) · `CreateUnit.php:95-96` · `BackfillStaffSchedule.php:34,133`: nenhum quebra.

## MENOR abertos (da revisão)
4. O throttle do accept (`Routes/api.php:12`) não tem teste de 429.
6. Se enfileirar o e-mail falhar depois do commit, o alvo recebe 500 com a troca já feita (nova tentativa dá 404).
