# Revisão T8 — Minha agenda do barbeiro (front)

Veredito: APROVADA COM MENORes (0 CRITICAL, 0 IMPORTANTE, 2 MENOR). Gates G3 rodando em paralelo; G8 n.a. (sem navegador na nuvem), então o smoke de celular e desktop fica pendente.

## ACs
| AC | Estado | Prova |
|---|---|---|
| AC38 | ✅ | `MyAgendaView.test.ts › loads only the own blocks...` (só `GET /team/staff/2/blocks`; sem "Horários"). `add/remove` coberto em `› adds and removes a block...`. Rota sem `requiresOwner`: `router.ts` (rota `my-agenda`, `meta: { requiresAuth: true }`). O teste alcança a view como barbeiro, então o guard global não barra. |
| AC39 | ✅ | `MyAgendaView.test.ts › sends a barber without the key back...` e `› sends the owner back...` (dashboard e nenhum `/blocks`). Link: `DashboardTeam.test.ts › shows the "Minha agenda" link only to...` e `› hides ... from a barber without the key and from the owner`. |
| AC40 | ✅ | `StaffBlocksSection.test.ts › conflict warning` (1, 3, 0 e null). `staffSchedule.store.test.ts › keeps the count...` e `› shows no warning when the count is 0/null/undefined`. Tela do barbeiro: `MyAgendaView.test.ts › adds and removes...` ("2 agendamentos"). A tela da dona usa a mesma seção, sem teste próprio na StaffAgendaView. |
| AC35 (parte) | ✅ | Todo texto novo vem de `pt-BR.ts` (`team.myAgenda.*` e `team.agenda.blocks.conflict`, com plural). Não achei texto solto no diff. |

Contagem: 4 ✅ / 0 ❌.

## Verificações
- "Não tocar": `StaffAgendaView.vue`, `requiresOwner` de `staff-agenda`, horários e serviços do barbeiro e o guard global não aparecem no diff.
- Sem vazamento: `MyAgendaView.vue:55-60` só chama `loadBlocks` depois de `team.loaded` e `canManage`. O teste `sends a barber without the key...` confirma que nenhum `/blocks` é chamado.
- Nomes em inglês, AAA nos testes, `clearStaffBlocks` com teste em `staffSchedule.api.test.ts:92`. A aba da dona reseta `conflictingBookings` em `load`, `loadBlocks` e `removeBlock`.
- O isolamento real por unidade e por staff fica na API (T2/T3, fora do escopo desta tarefa).

## Achados
- MENOR `frontend/src/Domain/Team/MyAgendaView.vue:55-60` com `team.store.ts:19-21`. Se `GET /team/staff` falhar, `ensureLoaded` engole o erro e `loaded` continua false. A tela fica com o spinner para sempre, sem erro e sem saída. Deveria mostrar erro ou voltar ao painel (padrão de erro com `role=alert`, como a própria view faz em `run`).
- MENOR `frontend/src/Domain/Team/MyAgendaView.vue:43-48` e `:52-63`. O redirecionamento de quem não é barbeiro está duplicado: roda no `onMounted` e de novo no `watch immediate`, então chama `router.replace` duas vezes. É inofensivo, mas é código redundante. Basta manter o `watch`.
