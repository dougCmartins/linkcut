# Revisão T1 (decisão 0005) — bloqueios-e-disponibilidade

Veredito: **CORRIGIR** (1 item MAIOR; sem BLOQUEANTE). G5 ✅, G6 ✅, G10 ✅ com ressalva.

Teste do recorte rodado: `--filter=ManageOwnBlocksPermissionTest` → OK (3 tests, 6 assertions).

## ACs
| AC | Status | Prova |
|---|---|---|
| AC1 default false | ✅ | `ManageOwnBlocksPermissionTest › test_defaults_to_false` (:22-33). Cria `StaffPermission` só com `staff_id`; prova o default da coluna (migração `2026_12_09_100000…:15`). Não passa pelo convite, mas o AC cita "default da coluna". |
| AC2 persiste e volta no StaffData | ✅ | `ManageOwnBlocksPermissionTest › test_owner_toggles_permission` (:35-49): PATCH, `permissions.manage_own_blocks` true na resposta e no banco. |
| G6 dona de A não altera staff de B | ✅ | `ManageOwnBlocksPermissionTest › test_owner_of_one_unit_cannot_change_permissions_of_another_unit` (:51-65): 404 e valor de B segue false. |

## Achados

### MAIOR
1. `backend/src/Domain/Team/Data/StaffPermissionsData.php:25-26` + `backend/src/Domain/Team/Actions/UpdateStaffPermissions.php:33` — `manage_own_blocks` é `bool = false`, e o `updateOrCreate` grava sempre. O front atual não envia o campo (`frontend/src/Domain/Team/team.api.ts:82` monta o PATCH só com `see_unit_agenda` e os outros). Depois que a dona liberar a permissão (por API ou pela T7), qualquer edição de outra permissão na tela revoga em silêncio o `manage_own_blocks`. A falha é para o lado seguro (nega acesso), mas perde a configuração da dona. O comportamento "campo omitido = false" já existia para os outros campos, mas aqui tem efeito colateral novo, porque a permissão só pode ser concedida por esse mesmo endpoint. Correção: tornar o campo `?bool = null` e gravar só quando vier (ou ler o valor atual como fallback em `UpdateStaffPermissions`), com teste "PATCH sem o campo preserva true". Regra: GUIA_ENGENHARIA_LIMPA (comportamento observável coberto por teste). Alternativa aceitável: registrar como dependência obrigatória da T7 no `03-tarefas.md`, mas isso deixa a janela aberta entre T1 e T7.

### MENOR
2. `backend/src/Domain/Team/Actions/PlaceStaffInUnit.php:28-33` — copia as permissões da unidade de origem sem `manage_own_blocks`. Ao colocar o profissional em outra unidade, o valor cai no default (false). Fica fail-closed, mas é uma decisão não registrada; anotar em 03-tarefas.md (copiar ou reiniciar de propósito). Não era escopo literal da T1.
3. `backend/src/Domain/Orchestrator/StaffInvite/Tests/Feature/ManageOwnBlocksPermissionTest.php:5` — o teste de permissão da equipe está em `Orchestrator/StaffInvite`, mas exercita `Team`. Provavelmente segue o lugar do `TeamStaffTest`; só confirmar a convenção. Sem impacto funcional.
4. `ManageOwnBlocksPermissionTest.php:22-33` — AC1 diz "barbeiro convidado" e o teste não usa `CreateStaffInvite` (`backend/src/Domain/Team/Actions/CreateStaffInvite.php:35-39` não grava a coluna e depende do default). Aceitável; um assert extra via convite fecharia o AC no texto.

## Verificado sem achado
- Fronteira: mudanças só em Team e Settings (models), sem importar outro domínio. Sem texto de UI nem segredo.
- Migrações novas, aditivas e com `down()`. Não alteram migrações antigas, sem perda de dado.
- `Service.php` fillable e cast `array` para `available_weekdays`: coerente com a migração JSON nullable.
- Isolamento por tenant: `Staff::query()` com global scope de tenant e 404 provado pelo teste.
- G1/G2: rodados pelo verificador, não reavaliados aqui. Seeders e factories: o grep por `see_unit_agenda` mostra que só `CreateOwnerStaff:38` e `CreateStaffInvite:38` listam as permissões, e ambos dependem do default (ok).

## Ciclo 2

Veredito final: **APROVADA**. G5 ✅, G6 ✅, G10 ✅. Filtro `ManageOwnBlocksPermissionTest`: OK (4 tests, 12 assertions).

- MAIOR (item 1) fechado: `StaffPermissionsData.php:25-27` agora é `?bool = null` com `#[Nullable, BooleanType]`. `UpdateStaffPermissions.php:25-35` aplica `array_filter(..., $value !== null)`, então `false` é mantido e só `null` é descartado. Os outros campos nunca são null (`commissionView()->value` e os bools). Se o registro não existir, o `updateOrCreate` cria sem a chave e o default da coluna vale (false). Prova: `ManageOwnBlocksPermissionTest › test_omitted_field_keeps_current_value` (:56-72).
- Leitura sempre bool: `FindStaffPermissionsForUser.php:31` e `StaffDataMapper.php:30` fazem cast `(bool)`.
- MENOR 4 (AC1 via convite) fechado: `test_defaults_to_false` (:23-38) cria o barbeiro por `POST /api/team/staff` e confere a resposta e o banco.
- Restam 2 MENOR, aceitos: `PlaceStaffInUnit.php:28-33` (não copia `manage_own_blocks`; fica fail-closed, registrar a decisão) e o local do teste em `Orchestrator/StaffInvite`.
