# Revisão T7 (decisão 0005) — toggle `manage_own_blocks` na equipe

Veredito: **APROVADA**. G5 ✅, G6 ✅, G10 ✅. Sem BLOQUEANTE nem MAIOR.
Rodado: `npx vitest run src/Domain/Team` (23 passed) e `vue-tsc --noEmit` (sem erros).

## ACs
| AC | Status | Prova |
|---|---|---|
| AC33 | ✅ | `Domain/Team/__tests__/TeamView.test.ts › the owner turns on "manage own blocks" and the toggle shows the saved value` (:129-152). O teste confere o PATCH com `manage_own_blocks: true` e o `aria-checked` voltando `true`. O envio no nível da API está em `team.api.test.ts › maps manage_own_blocks on read and sends it on permissions update` (:86-117). |
| AC35 (parte) | ✅ | Texto novo só em `frontend/src/i18n/pt-BR.ts:1060` (`team.perm.manageOwnBlocks`). `TeamView.vue:183-187` usa `t(...)`, sem literal. |

## Verificações
- Só a dona: o toggle está dentro de `<div v-if="isOwner" ...>` (`TeamView.vue:163-188`), como os outros. A ação é o mesmo `togglePermission` (`TeamView.vue:92-99`), que reenvia `{...member.permissions, [key]: value}` e mostra o erro pelo `errors.api`.
- Acessibilidade: usa `ToggleSwitch` com `label`, igual aos vizinhos. O teste localiza o controle por `role=switch` com nome.
- Envio completo: `team.api.ts:85` manda `manage_own_blocks`, e o `?bool = null` da T1 continua compatível. Leitura em `team.api.ts:39`; model em `team.model.ts:9`.
- Fixtures: as chaves novas em `DashboardView.test.ts:314`, `MoveStaff.test.ts:10`, `DashboardTeam.test.ts:21` e `CommissionView.test.ts:38,48` são só o campo novo no mock. É necessário porque `PermissionsBody.manage_own_blocks` é obrigatório (type-check) e o escopo da T7 já cita fixtures. DashboardView e MoveStaff não estavam na lista nominal da tarefa, mas a mudança é mínima e aceitável. Nenhuma fixture de `permissions` ficou sem a chave (grep).
- Não tocou em `see_unit_agenda`, no backend nem em rotas.

## Achados
### MENOR
1. `frontend/src/Domain/Team/TeamView.vue:183-187` — o toggle aparece também para barbeiro com convite pendente, igual aos outros toggles de permissão; coerente com o resto, sem ação.
2. G8 (dona liga, recarrega, persiste) fica n.a. (sem navegador): anotar o roteiro de smoke para o dono. O reload é coberto no backend pelos testes da T1 (`ManageOwnBlocksPermissionTest`).
