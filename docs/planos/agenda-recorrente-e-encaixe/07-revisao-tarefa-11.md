# Revisão da T11: Front da série (ciclo 0)

Escopo: mudanças não commitadas sobre `430b1b7`, só em `frontend/src`.
- Modificados: `F/Domain/Schedule/AppointmentNewView.vue`, `appointmentMessage.ts`, `appointmentNew.api.ts`, `appointmentNew.model.ts`, `appointmentNew.store.ts`, `__tests__/AppointmentNewView.test.ts`, `__tests__/appointmentMessage.test.ts`, `__tests__/appointmentNew.api.test.ts`, `F/composables/useApiErrors.ts`, `F/composables/useApiErrors.test.ts`, `F/i18n/pt-BR.ts`.
- Novos: `F/Domain/Schedule/AppointmentSeriesForm.vue`, `F/Domain/Schedule/__tests__/AppointmentSeriesForm.test.ts`.

`F` = `frontend/src`. `V` = `F/Domain/Schedule/__tests__/AppointmentNewView.test.ts`. `S` = `F/Domain/Schedule/__tests__/AppointmentSeriesForm.test.ts`.

Gates: não recebi as saídas de G3/G9 (typecheck, vitest, build) nem o smoke do G8 (série de 4 semanas com uma ocorrência ocupada, no celular e no desktop). Este parecer cobre G5, G6 e G10; o G8 segue pendente no relatório de gates.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC81: "Repetir" ligado, periodicidade e quantidade (2 a 12), envio a `POST schedule/appointments/series`, resultado com datas criadas e puladas com o motivo traduzido (`errors.api.*`) | ✅ | `V › AC81: with "Repetir" on sends the series with periodicity and occurrences and lists created and skipped dates` (`V:404`: corpo exato com `periodicity: 'biweekly'`, `occurrences: 3`, sem `fit_in`; nenhum `POST /schedule/appointments`; data criada e data pulada com "Este horário acabou de ser ocupado"); `V › AC81: a quantity outside 2 to 12 blocks the submit` (`V:484`); `S › AC81: offers weekly and biweekly and reports the quantity as a number` (`S:54`, `min=2`/`max=12`); `S › AC81: with a result lists the booked dates and the skipped ones with the translated reason` (`S:79`, os dois códigos). Função pedida em `useApiErrors`: `codeMessageKey` (`F/composables/useApiErrors.ts:80-83`), provada em `F/composables/useApiErrors.test.ts › maps a bare code from a success body to the same keys` (`:25`) |
| AC83 (parte da série): "Avisar no WhatsApp" com a lista de datas | ✅ | `V › AC83: after a series offers "Avisar no WhatsApp" listing the booked dates` (`V:434`, link com primeiro nome e as duas datas); `F/Domain/Schedule/__tests__/appointmentMessage.test.ts › AC83: for a series lists every date and tells the time once` (`:23`) |
| AC82 (série): erro da API com os dados mantidos e `role="alert"` | ✅ | `V › AC82: a series refused by the API keeps the data and shows the alert` (`V:451`: `SLOT_UNAVAILABLE` 409, alerta traduzido, nome, quantidade `5` e horário marcado mantidos). O 03-tarefas pede o teste em `AppointmentSeriesForm.test.ts`, mas a spec (`02-spec.md:170`) pede `AppointmentNewView.test.ts`, e o erro é da tela, não do formulário: local correto |
| AC-T11a: com "Encaixe" ligado, "Repetir" desabilitado | ✅ | `V › AC-T11a: with fit-in on "Repetir" is disabled, and turning fit-in on drops a "Repetir" already on` (`V:468`, inclusive desliga um "Repetir" já ligado); `S › AC-T11a: with fit-in on, "Repetir" is disabled and explains why` (`S:70`) |
| AC-T11b: `createSeries` envia os campos do avulso sem `fit_in`, mais `periodicity` e `occurrences`, e devolve `{ seriesId, created, skipped }` em camelCase | ✅ | `F/Domain/Schedule/__tests__/appointmentNew.api.test.ts › AC-T11b: creates the series ...` (`:93`, corpo exato e retorno com `seriesId`, `created[0].seriesId`, `skipped`) |

Contagem: 5 ✅ / 0 ❌.

## Conferências (G5, G6, G10)

- Contrato com a T9: rota `POST schedule/appointments/series` (`backend/src/Domain/Orchestrator/AppointmentSeries/Routes/api.php:9`); campos de `CreateSeriesData.php:29-53` (`staff_id`, `service_ids`, `date`, `time`, `client_name`, `client_whatsapp`, `periodicity` em `weekly|biweekly`, `occurrences` 2 a 12, `client_email` anulável); `fit_in` não é enviado (a API o recusaria, `CreateSeriesData.php:61`). Resposta de `SeriesResultData.php:20-24` (`series_id`, `created` como `BookingRequestData`, `skipped` com `date`/`code` de `SkippedOccurrenceData.php:17-19`) lida por `F/Domain/Schedule/appointmentNew.api.ts:42-65` com `toRequest`, o mesmo mapeador do avulso. Corpo de sucesso lido direto de `data`, sem esperar envelope.
- Fronteiras: tudo dentro de `F/Domain/Schedule` (mesmo nome do domínio do backend); importa só `@/components/ui`, `@/composables`, `@/utils`. Nenhuma pasta global nova.
- DS: `ChoiceChips`, `TextField`, `ToggleSwitch` usados sem alteração (nenhum arquivo em `F/components/ui` no diff); `TextField` já aceita `min`/`max`/`step`/`inputmode`/`hint`/`error` (`F/components/ui/TextField.vue:4-17`).
- i18n: grupo `appointmentSeries.*` em `F/i18n/pt-BR.ts:975-990`; motivo da pulada via `errors.api.*` com o mapa único de `useApiErrors` (sem segundo mapa). Exceções de pontuação no MENOR 4.
- Intocados: backend e componentes do DS.
- Fluxo: `submit` só chama a série com `repeat` e sem encaixe (`appointmentNew.store.ts:55-60`); o `watch` em `AppointmentNewView.vue` desliga "Repetir" ao ligar o encaixe; `reset` zera os campos da série (`appointmentNew.store.ts:75-78`); a busca de horários não roda depois do resultado da série.
- Tenant, throttle, cache, migração, N+1, segredo: n.a. (só front; a rota é autenticada e o isolamento está provado na T9).

## Achados

Nenhum CRITICAL. Nenhum IMPORTANTE.

### MENOR 1: periodicidade como literal solto
`F/Domain/Schedule/appointmentNew.model.ts:19`, `F/Domain/Schedule/AppointmentSeriesForm.vue:24-25`, `F/Domain/Schedule/appointmentNew.store.ts:18` e `:76`. Está: `'weekly' | 'biweekly'` como união e as strings repetidas em três arquivos. Deveria: valor fechado do contrato da API como objeto `as const` mais o type derivado (ex.: `SeriesPeriodicity.Weekly`), importado onde se usa (`.cursor/rules/vue-frontend.md` §6, "Type"). Há precedente de união em model (`F/Domain/Team/staffMove.api.ts:7`), por isso MENOR.

### MENOR 2: `code` da pulada tipado como `string`
`F/Domain/Schedule/appointmentNew.model.ts:32` e `F/Domain/Schedule/appointmentNew.api.ts:46`. Está: `code: string`. Deveria: `ApiErrorCode` (os dois valores já existem em `F/types/apiErrorCode.ts:26` e `:67`), espelhando o contrato (`.cursor/rules/09-frontend.md` §1, "Contratos Alinhados com o Backend").

### MENOR 3: regra de 2 a 12 e corpo do pedido duplicados
`F/Domain/Schedule/AppointmentNewView.vue:68-70` repete `quantityIsValid` de `F/Domain/Schedule/AppointmentSeriesForm.vue:31-33`; `F/Domain/Schedule/appointmentNew.api.ts:50-58` repete o corpo de `createAppointment` (`:28-34`). Deveria: uma função `isValidOccurrences` no model e um mapeador do corpo comum usado pelas duas chamadas (CLAUDE.md, KISS; `.cursor/rules/vue-frontend.md` §6, "Não se acumula no `<script setup>` o que já é regra de mais do que um ecrã").

### MENOR 4: pontuação de texto de UI fora do i18n
`F/Domain/Schedule/appointmentMessage.ts:23` monta o marcador `- ` e a quebra de linha no código; `F/Domain/Schedule/AppointmentSeriesForm.vue:44` junta data e hora com `, ` no template. Deveria: chave com parâmetros (ex.: `appointmentSeries.dateItem: '- {day}'`, `appointmentSeries.createdItem: '{day}, {time}'`), como já se fez com `skippedItem` (CLAUDE.md, regra 1: "Textos de UI devem usar i18n").

### MENOR 5: um componente com dois papéis e `v-model` sem uso
`F/Domain/Schedule/AppointmentNewView.vue:171` usa `AppointmentSeriesForm` só para mostrar o resultado, passando três `v-model` e `:blocked="false"` que não servem a nada nesse modo (`F/Domain/Schedule/AppointmentSeriesForm.vue:40-55` vs `57-74`). Deveria: o resultado num componente de apresentação próprio (ex.: `AppointmentSeriesResult.vue` com só `result`), e o formulário só com os campos (`.cursor/rules/09-frontend.md` §2, Smart/Dumb; `vue-frontend.md` §3).

### MENOR 6: teste que não prova o que o nome diz
`S:42-52` (`AC81: turning "Repetir" on shows the periodicity and a quantity limited from 2 to 12`) só confere que o evento `update:repeat` saiu; como as props são estáticas, nem a periodicidade nem a quantidade aparecem. Deveria: renomear para o que prova (emite `repeat = true`) ou montar com estado reativo e conferir o `radiogroup` "Frequência" e o campo com `min`/`max` (`.cursor/rules/05-testing.md`; foco comportamental, `vue-frontend.md` §5). O comportamento está coberto por `V:404` e `S:54`, por isso MENOR.

## Veredito

APROVADA. Os seis MENOR podem ir junto da T16 (mesma tela, "Cancelar série") ou num ajuste curto. Fechar o corte 2 depende do G8 (smoke no navegador) registrado em `06-gates-tarefa-11.md`.
