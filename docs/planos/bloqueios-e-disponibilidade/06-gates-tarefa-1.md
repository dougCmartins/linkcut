# 0005 T1 — gates (rotina 09/12 18:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test` passed no projeto todo (linkcut-verificador, 2 rodadas) |
| G2 testes + arquitetura | ✅ | suíte completa 497 testes, 2469 asserções, 0 falhas, depois da correção (antes: 496/2463); `ArchitectureTest` e `QueryBudgetTest` rodaram na suíte |
| G3 front | n.a. | front intocado (o toggle é a T7) |
| G4 dependências | n.a. | sem dependência nova |
| G5 ACs | ✅ | AC1 e AC2 provados em `ManageOwnBlocksPermissionTest` (4 testes, 12 asserções) — `07-revisao-tarefa-1.md` |
| G6 isolamento/segurança | ✅ | `test_owner_of_one_unit_cannot_change_permissions_of_another_unit`: 404 e valor inalterado no banco |
| G7 performance | n.a. | sem rota pública nem lista nova |
| G8 navegador | n.a. | sem tela |
| G9 escopo | ✅ | `git diff --stat`: 6 arquivos alterados + 2 migrações + 1 teste, todos do recorte |
| G10 revisão independente | ✅ | `linkcut-revisor` (sonnet), ciclo 2: APROVADA; 2 MENOR aceitos |

Ciclos de correção: 1. MAIOR do ciclo 1: `manage_own_blocks` omitido no PATCH era gravado como `false` (o front atual não envia o campo) e revogava a chave em silêncio; corrigido com `?bool = null` em `StaffPermissionsData` e descarte de nulos em `UpdateStaffPermissions`, teste `test_omitted_field_keeps_current_value`. MENOR do AC1: o teste do default agora cria o barbeiro pelo convite (`POST /api/team/staff`).

MENOR aceitos (sem ação): `PlaceStaffInUnit.php:28-33` não copia `manage_own_blocks` ao colocar o barbeiro em outra unidade (cai no default `false`, lado seguro; a dona liga por unidade); o teste está em `Orchestrator/StaffInvite/Tests` embora exercite `Team` (convenção dos testes de permissão existentes).
