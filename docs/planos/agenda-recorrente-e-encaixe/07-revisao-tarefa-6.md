# Revisão independente: T6 (front base: rota, api/store/model, i18n, códigos de erro)

Data: 18/12. Revisor em contexto novo (G5, G6, G10). Fontes: `03-tarefas.md` seção "## T6" (versão revisada 18/12), `02-spec.md` seção 4 (AC78 linha 166, AC86 linha 174), `git diff HEAD -- frontend/` (não commitado) e os arquivos novos `F/Domain/Schedule/appointmentNew.{api,model,store}.ts`, `AppointmentNewView.vue`, `__tests__/appointmentNew.{api,store,routes}.test.ts`. Os testes não foram executados por este revisor (Bash restrito); não recebi as saídas de G3 nem existe `06-gates-tarefa-6.md`.

## ACs

| AC | Status | Código | Teste que prova |
|---|---|---|---|
| AC78 (parte da api): corpo exato do `POST schedule/appointments` | ✅ PROVADO | `F/Domain/Schedule/appointmentNew.api.ts:24-38` (8 chaves snake_case, `service_ids` como número, `client_email` vazio vira `null`, sem `client_notes`; volta por `toRequest`) | `appointmentNew.api.test.ts › creates the appointment with exactly the eight snake_case keys and returns it in camelCase` (`:50-59` `toEqual` no corpo, sem chave a mais; `:60` camelCase) |
| AC78 (parte da api): horário vem de `GET schedule/free-times` | ✅ PROVADO | `appointmentNew.api.ts:9-15` (`staff_id`, `date`, `service_ids[]`; devolve `{ staffId, date, isOpen, times }`) | `appointmentNew.api.test.ts › fetches the free times with staff_id, date and service_ids[]` (`:73-76`) |
| AC78 (parte da api): `GET schedule/clients?q=` | ✅ PROVADO | `appointmentNew.api.ts:18-21` (`encodeURIComponent`, devolve `{ name, whatsapp, email }`) | `appointmentNew.api.test.ts › searches clients with the encoded text and returns name, whatsapp and email` (`:89-90`, com acento, espaço e `&`) |
| AC86 (nesta tarefa): textos novos em `pt-BR.ts`, grupo `appointmentNew.*` e erros em `errors.api` | ✅ PROVADO | `F/i18n/pt-BR.ts:942-966` (grupo `appointmentNew`), `:1020-1026` (7 chaves camelCase); `F/types/apiErrorCode.ts:61-67`; `F/composables/useApiErrors.ts:59-65`; `AppointmentNewView.vue:1-3` sem texto | `F/composables/useApiErrors.test.ts › maps %s to %s, a key that exists in pt-BR` (`:44-62`, provider com os 7 códigos; prova o mapa e a existência da chave em `pt-BR`). G6 grep: nenhum texto de tela nos `.ts`/`.vue` novos |
| AC86: `npm run typecheck`, `npx vitest run`, `npm run build` passam | ❌ NÃO PROVADO aqui | n.a. | Saída de G3 não recebida por este revisor. Vira ✅ se a saída do G3 do orquestrador estiver verde |
| AC-T6a: rota `/painel/agenda/novo`, `name: 'appointment-new'`, `requiresAuth`, dois papéis | ✅ PROVADO | `F/router.ts:86-91` (`meta: { requiresAuth: true }`, sem `requiresOwner`) | `appointmentNew.routes.test.ts › lets the %s in` (owner e barber, `:34-44`); `› sends a visitor without session to the login` (`:46-55`); `› is not owner-only` (`:57-63`) |
| AC-T6b: erro em criar, buscar horários ou buscar clientes mantém dados e última lista | ✅ PROVADO | `F/Domain/Schedule/appointmentNew.store.ts:21-58` (o `catch` só grava `error`; `form`, `freeTimes`, `suggestions` não são tocados) | `appointmentNew.store.test.ts › keeps the form and the last free times when creating fails` (`:34-54`); `› keeps the last free times when a new fetch fails` (`:56-73`); `› keeps the last suggestions when a new search fails` (`:75-90`) |

Contagem: 6 ✅ / 1 ❌ (o ❌ é falta de evidência de G3, não defeito de código).

## Conferências

- Fronteiras: `appointmentNew.api.ts:2` importa `toRequest`/`BookingRequestBody` do mesmo domínio (`Schedule`), como a tarefa autoriza. Nenhum import de outro domínio nos arquivos novos.
- `booking.api.ts`: só as linhas 7 e 25 mudaram (`export` em `BookingRequestBody` e `toRequest`); nenhum comportamento do link público mudou (`createBookingRequest`, `fetchAvailability`, `fetchPublicStaff` iguais).
- Não tocar: `booking.store.ts`, `booking.model.ts`, componentes do DS, `DashboardView.vue` e backend sem alteração no diff não commitado (`git diff --stat HEAD`: só os 6 arquivos de front da lista + `00-status.md` e `03-tarefas.md`).
- Códigos já existentes (`SLOT_UNAVAILABLE`, `STAFF_NOT_FOUND`, `STAFF_SERVICE_UNAVAILABLE`) sem mudança de texto.
- Códigos do backend conferidos: `DATE_IN_THE_PAST`, `FIT_IN_NOT_ALLOWED`, `BOOKING_FORBIDDEN`, `SERIES_NOT_FOUND` (`B/Schedule/Exceptions/*:18`), `SERVICE_NOT_FOUND` (`B/Orchestrator/CreateAppointment/Exceptions/ServiceNotFoundException.php:18`). `HOUR_OVERRIDE_OVERLAP` e `STAFF_NOT_BOOKABLE` ainda não existem no backend, como previsto (T11/T12).
- Código em inglês, testes em AAA (todos com `// Arrange / Act / Assert`), sem segredo no código, sem chamada de API para profissionais e serviços.

## Achados

IMPORTANTE: nenhum.

MENOR
1. `frontend/src/i18n/pt-BR.ts:1022`: `bookingForbidden: 'Você não pode agendar para outro barbeiro.'`. `BOOKING_FORBIDDEN` já era devolvido por aceitar, recusar e concluir na agenda do colega (`B/Orchestrator/StaffAgenda/Tests/Feature/BookingOwnershipTest.php:91,134-135,228`) e pelo `GET schedule/free-times` (`PanelFreeTimesTest.php:108`). Antes essas telas caíam em `unexpected`; agora mostram "agendar", que não descreve aceitar/recusar/concluir. Deveria: texto neutro para o código compartilhado (ex.: "Você não pode mexer na agenda de outro barbeiro."). Regra: o mapa é por código, não por tela (`useApiErrors.ts:4`).
2. `frontend/src/Domain/Schedule/appointmentNew.store.ts:7-11`: a tarefa diz "o store lê `useTeamStore().members` (ativos) e `useSettingsStore().schedule.services`" (`03-tarefas.md:222`). O store só cita isso no comentário e não expõe profissionais nem serviços. Não quebra AC (não criou chamada de API, que é o ponto principal), mas empurra a leitura para a T7. Deveria: expor `staff`/`services` computados no store agora ou registrar na T7 que a view os lê.

Notas
- `appointmentNew.store.ts:21-31`: `loadFreeTimes` sem proteção contra resposta fora de ordem (troca rápida de dia pode deixar a lista do dia anterior). Tratar na T7 junto com o atraso da busca.
- `appointmentNew.store.ts:16,23,35,48`: um único `error` para as três ações; uma busca de cliente bem-sucedida apaga um `SLOT_UNAVAILABLE` anterior. Aceitável para o AC-T6b; a T7 decide se a mensagem precisa ser por área.
- `appointmentNew.store.ts:33-43`: `search` chama a API com qualquer tamanho; o mínimo de 2 caracteres fica na T7 (AC80), como previsto.
- `appointmentNew.api.ts:10` repete o `serviceQuery` de `booking.api.ts:46` (exportá-lo não estava autorizado). Ok.
- `appointmentNew.api.test.ts:6-15`: só o caso `client_email = ''` → `null` é testado; e-mail preenchido (e o `trim` de `appointmentNew.api.ts:34`) não tem caso.
- `pt-BR.ts:965` (`another`) repete o texto de `title`; fica a critério da T7.

## Veredito

**APROVADA** (0 IMPORTANTE, 2 MENOR). Condição: a saída verde de G3 (`typecheck`, `vitest run`, `build`) precisa estar registrada pelo orquestrador para fechar a parte de comandos do AC86, que este revisor não viu.
