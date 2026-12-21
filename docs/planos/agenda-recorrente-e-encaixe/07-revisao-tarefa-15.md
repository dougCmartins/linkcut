# Revisão independente: T15 (F60 `services_off_grid` e aviso)

Escopo: alterações não commitadas em `/home/user/linkcut` (`git diff` + 2 arquivos novos). Gates recebidos: G1 pint ok, G2 phpunit 811 ok, G3 typecheck + vitest 680 ok, G4 build ok, G7 sem consulta nova (o filtro reaproveita `$records` já lido em `ShowScheduleSettings`), G8 n.a. (registrado pelo executor).

## ACs

| AC | Status | Prova |
|---|---|---|
| AC74: intervalo 30 + serviço 45 => id em `services_off_grid`; todos múltiplos => `[]`; salvar não bloqueado | ✅ | `backend/src/Domain/Settings/Tests/Feature/ServicesOffGridTest.php › test_lists_services_not_multiple_of_the_interval` (GET `/api/settings`, assert id 45 min presente, 60 min ausente, `[]` após ajuste). "Salvar não é bloqueado": `UpdateScheduleSettingsData` intocado e `SettingsEditorTest › test_schedule_syncs_services_by_id_and_soft_deletes_the_removed_ones` salva o `schedulePayload()` (serviço de 45 min com intervalo 30, `SettingsPayloads.php:66,73`) com `assertOk` |
| AC75: serviços de outra unidade não aparecem | ✅ | `ServicesOffGridTest.php › test_is_tenant_scoped` (serviço 45 min criado em outro tenant via `CurrentTenant::run`, ausente da resposta HTTP) |
| AC76: lista não vazia => aviso com nomes e intervalo; vazia => nenhum aviso | ✅ | `frontend/src/Domain/Settings/__tests__/ScheduleSettingsTab.test.ts › names the services and the interval when some are off the grid` e `› shows no warning when every service fits the grid` (render real da aba, texto visível) |
| AC86 (parte): texto em `pt-BR.ts` | ✅ | `frontend/src/i18n/pt-BR.ts:719` `settings.schedule.servicesOffGridWarning`; o `.vue` usa só `t(...)` (G6: sem string solta no diff) |
| AC-T15a: chega como `servicesOffGrid` e não é enviado ao salvar | ✅ | `frontend/src/Domain/Settings/__tests__/settings.api.test.ts › reads services_off_grid as servicesOffGrid and does not send it on save` |

Total: 5 ✅ / 0 ❌.

## Verificações do diff

- Fronteira: só `Domain\Settings` (`Service`, `BookingSettings` do próprio domínio); nenhum import novo de outro domínio. Os consumidores de fora (`Orchestrator/StaffMove/MoveStaff`, `ShowMoveOptions`) e `ShowBookingOptions` recebem um campo a mais no DTO, mas não o repassam; o `BookingOptionsData` público e o cache `PublicSettingsCache::BOOKING_OPTIONS` não mudam. Não é preciso invalidar cache.
- Tenant: a consulta herda o escopo global de `Service`; teste HTTP de isolamento presente (AC75).
- N+1 / consulta nova: nenhuma (filtro em memória sobre a coleção já carregada). Divisão por zero não é possível: `slot_interval_minutes` validado `in:15,30,45,60` (`SettingsEditorTest:138`).
- Envelope/erro, migração, segredo, throttle: n.a. (sem rota, migração ou credencial nova).
- `UpdateScheduleSettingsData` intocado, como exige a tarefa.
- Arquivos fora da lista (`settings.defaults.ts:36`, `__tests__/fakeSettingsApi.ts:69`): necessários, porque `servicesOffGrid` passou a ser obrigatório em `ScheduleSettings` e o typecheck quebra nas duas fábricas sem isso. São uma linha cada (`servicesOffGrid: []`), não mudam comportamento. Aceitos.
- Dirty check do store (`settings.store.ts:60`): o campo vai igual em `drafts` e `saved`, então não marca a aba como alterada.

## Achados

### IMPORTANTE

1. `frontend/src/Domain/Settings/ScheduleSettingsTab.vue:127` (com o `computed` em `:48-53`). **O que está:** a lista de serviços vem do servidor e foi calculada com o intervalo **salvo**, mas o texto usa `schedule.slotIntervalMinutes`, que é o **rascunho** ligado ao `ChoiceChips` logo acima. Se a dona troca o chip de 30 para 15 sem salvar, o aviso diz "Com intervalo de 15 min, estes serviços não encaixam direito na grade: Barba", e isso é falso (45 é múltiplo de 15). Trocar de 30 para 45 esconde o problema real: a lista fica velha, e um serviço de 30 min fora da grade não aparece. O mesmo vale para durações editadas e serviços novos ainda não salvos. **O que deveria:** o aviso tem que ser coerente com o intervalo que mostra. F60 na spec (`02-spec.md:29`) é "revisar tempos dos serviços ao alterar", então o caso de troca do intervalo é justamente o que o aviso precisa cobrir. Há duas saídas simples (KISS, CLAUDE.md regra 2). (a) Usar o intervalo salvo (`store.schedule.slotIntervalMinutes`) no texto e esconder o aviso quando o rascunho diverge do salvo. (b) Calcular no cliente a partir de `schedule.services[].durationMinutes % schedule.slotIntervalMinutes`, mantendo `servicesOffGrid` do backend como contrato da AC74. Acrescentar em `ScheduleSettingsTab.test.ts` um caso que troca o intervalo e confere que o aviso não fica incoerente.

### MENOR

2. `backend/src/Domain/Settings/Tests/Feature/ServicesOffGridTest.php:76`. **O que está:** `test_is_tenant_scoped` confere só `assertNotContains($foreign->id, ...)`. Uma resposta sempre vazia também passaria neste teste, então isoladamente ele não prova o filtro. **O que deveria:** criar também um serviço de 45 min no próprio tenant e conferir `assertSame([$own->id], $listed)`. Assim o teste prova as duas coisas: inclui o que é do tenant e exclui o que é de outro (`base-linkcut.md` / arquiteto-software seção 1: isolamento por tenant com teste que prove o comportamento).

3. `frontend/src/Domain/Settings/__tests__/ScheduleSettingsTab.test.ts:20`. **O que está:** `// Arrange / Act` fundidos. **O que deveria:** separar as seções AAA, como manda o CLAUDE.md regra 4 e como fazem os outros testes do domínio. É cosmético.

## Veredito

**CORRIGIR**: achado 1 (IMPORTANTE). Os ACs passam, mas com o intervalo alterado e ainda não salvo a aba mostra um aviso falso, e esse é o cenário principal de F60. Os achados 2 e 3 podem ir na mesma correção.

---

## Ciclo 1

Escopo: as mesmas alterações não commitadas, relidas depois da correção. Conferi `ScheduleSettingsTab.vue`, `ScheduleSettingsTab.test.ts`, `ServicesOffGridTest.php` e o diff de backend e i18n. Gates: não recebi saída nova dos gates neste ciclo. A revisão é estática.

### ACs (reconferidos)

| AC | Status | Prova |
|---|---|---|
| AC74 | ✅ | `ServicesOffGridTest.php › test_lists_services_not_multiple_of_the_interval` (inalterado) |
| AC75 | ✅ | `ServicesOffGridTest.php › test_is_tenant_scoped`, que agora tem `assertContains($own->id)` e `assertNotContains($foreign->id)` (`:77-78`) |
| AC76 | ✅ | `ScheduleSettingsTab.test.ts › names the services and the interval when some are off the grid` (nome "Corte", sem "Barba", "30 min") e `› shows no warning when every service fits the grid`. Rascunho e salvo começam iguais (`renderTab`, `:15-16`), então a condição nova não esconde o aviso na abertura da aba |
| AC86 (parte) | ✅ | `pt-BR.ts:719`; o `.vue` usa só `t(...)` |
| AC-T15a | ✅ | `settings.api.test.ts › reads services_off_grid as servicesOffGrid and does not send it on save` (inalterado) |

Total: 5 ✅ / 0 ❌.

### Achados do ciclo 0

1. IMPORTANTE (aviso com o intervalo do rascunho): **corrigido** pela opção (a). O texto agora usa `savedInterval` (`store.schedule`, que é `saved.value.schedule`, `settings.store.ts:48`), em `ScheduleSettingsTab.vue:56,133`. O aviso só aparece quando o rascunho do intervalo é igual ao salvo (`:57-58`). Com isso não sai mais "15 min" com a lista calculada para 30, nem a lista velha quando o intervalo muda. Teste novo: `ScheduleSettingsTab.test.ts › hides the warning while the draft interval differs from the saved one`, que clica no chip "60 min" (`role="radio"` real, `ChoiceChips.vue:19`) e confere que o aviso some. Esse teste é significativo porque o primeiro caso, com o mesmo arranjo, mostra o aviso.
2. MENOR (teste de tenant fraco): **corrigido** (`ServicesOffGridTest.php:70,77`).
3. MENOR (AAA fundido): **corrigido** (`ScheduleSettingsTab.test.ts:22-28`, com seções separadas nos três casos).

### Achados novos

#### MENOR

1. `frontend/src/Domain/Settings/ScheduleSettingsTab.vue:61`. **O que está:** `const intervalOptions =SLOT_INTERVAL_OPTIONS.map(...)`. A edição tirou o espaço depois do `=`, e a linha original tinha `= SLOT_...`. **O que deveria:** restaurar `= SLOT_INTERVAL_OPTIONS`. É regressão de formatação (CLAUDE.md regra 2, código limpo). O frontend não tem lint/prettier configurado que pegue isso, mas é ruído no diff.
2. `frontend/src/Domain/Settings/ScheduleSettingsTab.vue:48-59`. **O que está:** com o intervalo igual ao salvo, uma duração editada e ainda não salva (por exemplo Corte de 45 para 60) continua listada no aviso até salvar. **O que deveria:** fica aceito como limite da opção (a), porque o texto mostra o intervalo salvo e a lista do servidor é coerente com ele. Registrar o caso para a T17/G8. Se a dona estranhar, a opção (b) do ciclo 0 (calcular no cliente) resolve. Não bloqueia.

### Veredito ciclo 1

**APROVADA**. O IMPORTANTE e os 2 MENOR do ciclo 0 foram corrigidos, com teste, e AC76 continua valendo (aviso com nomes e intervalo quando a lista não é vazia, nenhum aviso quando é vazia). Os 2 MENOR novos não bloqueiam: o espaço da linha 61 pode ir em qualquer commit seguinte, e o caso da duração editada fica para a T17.
