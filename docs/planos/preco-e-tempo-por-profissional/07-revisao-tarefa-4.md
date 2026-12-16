# Revisão independente da T4 (link da bio) — módulo 0006

Veredito: **CORRIGIR** (REPROVADA). 5 ACs ✅ / 1 ❌ (AC31, parcial). Achados: 0 CRITICAL, 2 IMPORTANTE, 3 MENOR.

Escopo revisado: `git diff origin/main -- frontend/` (BookingModal.vue, StaffPicker.vue, staffSelection.ts, BookingModalStaff.test.ts, staffSelection.test.ts). Gates recebidos: G3 51 testes verdes e typecheck limpo; G7 e G8 não recebidos (não conto como prova).

## ACs

| AC | Status | Prova |
|---|---|---|
| AC27 | ✅ | `BookingModalStaff.test.ts › services done by one barber › a service with one barber goes straight to him` (só Rafael, marcado, sem "Qualquer um", sem Bruno; última chamada de availability com `staff_id=1`; POST com `staff_id: 1`). Unidade: `staffSelection.test.ts › chooses the only barber automatically`. |
| AC28 | ✅ | `… › a service with several barbers keeps "Qualquer um"` ("Qualquer um" marcado, Bruno visível, POST sem `staff_id`). |
| AC29 | ✅ | `… › automatic choice goes back to "any" when the exclusive service is removed` e `… › a manual choice stays`; unidade em `staffSelection.test.ts` (automática volta; manual fica). |
| AC30 | ✅ | `… › a failed staff list selects nobody` (500 com serviço: "Qualquer um" marcado, lista completa, ninguém marcado). `BookingModal.vue:144-146` mantém o catch de antes. |
| AC31 | ❌ | O teste `… › the price shown is the service's and the picker shows none` (`BookingModalStaff.test.ts:284`) prova o cartão (R$ 80,00) e o seletor sem `R$`, mas **não afirma o total** (`totalLabel`, `BookingModal.vue:52-57`, renderizado em `:402`). O AC literal pede cartão **e** total. Dúvida = ❌ (achado 2). |
| AC32 | ✅ | `… › shows the error and reloads the barbers when the barber stopped doing the service` (alerta com a mensagem existente, nova chamada a `/staff`, "Qualquer um" marcado depois). |

## Achados

### IMPORTANTE

1. `BookingModal.vue:198-205` e `:156-168` — `loadAvailability` não tem guarda de requisição e agora é disparada duas vezes em sequência no caso principal da tarefa. Escolher o serviço exclusivo dispara (a) o watch de `serviceIds` com `staffId = null` e, quando a lista de barbeiros chega e `resolveStaffSelection` põe `staffId = 1`, (b) o watch de `staffId` com `staffId = 1`. Cenário: o cliente toca "Corte VIP"; a resposta de (a) ("qualquer um", horários da união) chega depois da de (b); `availability` fica com os horários de "qualquer um" enquanto o seletor mostra só Rafael. O cliente escolhe um horário que Rafael não tem e recebe 409 `SLOT_UNAVAILABLE` no envio. O teste só confere a última chamada (`.at(-1)`), não o que fica na tela, então não pega isso. Esperado (mesmo padrão de `staffRequest` em `:130-148`): descartar a resposta de availability que não é a última, ou não disparar (a) quando a troca de barbeiro vem logo depois. A falta de guarda já existia, mas a T4 é quem cria a dupla chamada garantida. Regra: corrida entre recarregamentos, pedido pela revisão.
2. `BookingModalStaff.test.ts:284-300` — AC31 sem prova do total (ver tabela). Esperado: afirmar também `screen.getByRole('status').textContent` com `R$ 80,00` após escolher o VIP. O código provavelmente está certo (soma `priceInCents`, `:56`), mas o AC não está provado. Correção de uma linha.

### MENOR

3. `staffSelection.test.ts:28-30` — o caso "drops a manual choice of a barber who no longer does the services" usa `hasServices = false` com lista `[RAFAEL]`, combinação que não ocorre (sem serviço a lista é a de todos). O caso real, manual Bruno + serviço só do Rafael (`only` definido, `stillEligible` falso), cai em `staffSelection.ts:20` e devolve `{ staffId: 1, isAutomatic: true }`. Esse ramo não tem teste, nem na unidade nem no modal (o caso antigo do modal foi movido para 2+ barbeiros). Esperado: um caso `resolveStaffSelection({ staffId: 2, isAutomatic: false }, [RAFAEL], true)` esperando `{ 1, true }`. Comportamento é coerente com AC27, só falta travá-lo.
4. `BookingModal.vue:144-146` (AC30 em dois passos) — se a lista falha **depois** de uma seleção automática (Rafael automático, cliente soma um serviço, GET falha), `eligibleStaff` volta à lista completa, `form.staffId` segue 1 e `isStaffAutomatic` segue `true`. "Qualquer um" reaparece desmarcado, com Rafael ainda marcado, sem o cliente ter escolhido. Hoje não seleciona ninguém sozinho (AC30 ok), mas deixa uma seleção automática vencida. Esperado: no catch, se `isStaffAutomatic`, voltar a `null`. O teste de AC30 só cobre a falha a partir de "nenhum barbeiro".
5. `BookingModalStaff.test.ts:303` — `[BRUNO, RAFAEL].slice(0, 2)` é ruído (equivale a `[BRUNO, RAFAEL]`); simplificar. O caso também usa `refuseStaff` fixo, então não prova que um reenvio depois do recarregamento funciona; aceitável para o AC.

## Conferências pedidas (sem achado)

- Caso antigo `a barber who does not do a newly chosen service goes back to "Qualquer um"` (`BookingModalStaff.test.ts:153-160`): intenção preservada. Mudou só o Arrange (Barba agora de Rafael e Carlos, 2+ barbeiros, sem Bruno), e as expectativas seguem as mesmas: Bruno manual some da lista e a escolha volta a "Qualquer um". O fixture antigo cairia no AC27, então a troca é necessária. O ramo "manual ineligível com um só elegível" ficou sem caso (achado 3).
- i18n: nenhum texto novo cru. `StaffPicker.vue:40` usa `booking.staff.any`; o erro usa `errors.api.staffServiceUnavailable` (`useApiErrors.ts:49`). Código novo em inglês.
- Fronteiras: Domain/Schedule não importa de Settings/Team (imports novos só de `./staffSelection`); `booking.api.ts`, `PublicStaff`, `components/ui/*` e backend intocados (`git diff --stat`: 5 arquivos, todos em Domain/Schedule).
- Corrida entre recarregamentos da lista de barbeiros: ok. `staffRequest` (`BookingModal.vue:135,139,145,147`) descarta resposta velha tanto no sucesso quanto no catch e no `isLoadingStaff`. O 409 chama `loadEligibleStaff` dentro do `try` (`:266`) com a mesma guarda.
- Acessibilidade: com "Qualquer um" escondido (`StaffPicker.vue:31`) o `radiogroup` fica com um único `radio` com `aria-checked=true`, coerente. Os placeholders durante o carregamento são `aria-hidden` e têm a mesma altura (`h-12`), então sem salto de layout (G7 ainda a medir).
- Preço: o seletor não renderiza preço (`StaffPicker.vue:42-57`); `PublicStaff` não tem campo de preço.
- Segredos, N+1, migração, throttle, cache: não se aplicam (só frontend; nenhum endpoint novo).
- Teste que não prova nada: os casos do modal exercitam a UI com API falsa e checam payload e DOM, não só estado interno. Bom.

## Ciclo 1

Veredito: **APROVADA**. 0 CRITICAL, 0 IMPORTANTE, 2 MENOR. G3 recebido só como "605 verdes antes da correção" (rerun em andamento): a aprovação depende do rerun verde.

### Achados do ciclo 0
1. Corrida de availability: resolvido. `BookingModal.vue:209-217` espera `loadEligibleStaff` e só chama `loadAvailability` se `form.staffId === chosen`; se o barbeiro mudou, o watcher `:218` carrega uma vez só, já com ele. A guarda `availabilityRequest` (`:164-178`) segue cobrindo respostas fora de ordem (teste `an older free-times answer does not overwrite the newer one`, `BookingModalStaff.test.ts:329`).
2. AC31: resolvido. `BookingModalStaff.test.ts:286-300` afirma cartão R$ 80,00, total do `status` R$ 120,00 (VIP 8000 + Barba 4000, `fakeSettingsApi.ts:58`) e radio do Rafael sem `R$`. Prova o AC dentro do comportamento de total com 2+ serviços (`BookingModal.vue:54`); com o VIP sozinho o total não aparece (já era assim antes da T4), então o preço do VIP sozinho é provado só pelo cartão. Aceito.
3. Ramo manual ineligível com um só elegível: resolvido, `staffSelection.test.ts:28-30` (`{2, manual}` + `[RAFAEL]` → `{1, automática}`).
4. Falha da lista após escolha automática: resolvido, `BookingModal.vue:148-151` volta a `null`; testes `BookingModalStaff.test.ts:302` (automática volta) e `:316` (manual fica).
5. Ruído `.slice`: resolvido (removido). `refuseStaff` fixo é aceitável.

### Caminhos do watcher (todos carregam horários)
- Lista falhou, `staffId` igual: catch não altera, `staffId === chosen` → `loadAvailability` (`:215`).
- Lista falhou, automática vira `null`: watcher `:218` carrega.
- `staffId` inalterado: `:215` carrega.
- `staffId` mudou (automática ou fora da lista): watcher `:218` carrega uma vez.
- Resposta velha da lista (`request !== staffRequest`, `:139`): retorna sem mudar nada, `:215` carrega com os serviços atuais; a chamada mais nova ajusta depois e a guarda de availability descarta a velha.
- Sem slug / picker oculto: `loadEligibleStaff` volta na hora (`:134`), carrega.
- 409 no envio: `:279` recarrega a lista; mudança de `staffId` dispara o watcher.
- ACs AC27-AC32 seguem provados pelos testes de `BookingModalStaff.test.ts:203,224,243,257,272,286,356`; nenhum quebrou.

### MENOR
1. `BookingModal.vue:212-215` — enquanto a lista carrega, `loadAvailability` ainda não rodou, então `isLoadingTimes` fica falso e os horários do conjunto de serviços anterior seguem na tela (sem "Carregando horários"). Cenário: cliente soma o Barba e, em rede lenta, escolhe um horário calculado para a duração antiga; o servidor devolve 409 `SLOT_UNAVAILABLE` no envio (tratado, sem perda de dado). Sem salto de layout (a lista de horários não muda de altura). Opcional: ligar `isLoadingTimes` já no início do watcher.
2. `BookingModalStaff.test.ts:316-327` — o caso "falha mantém escolha manual" não afirma que os horários foram buscados depois (caminho `staffId` inalterado, `:215`). Esperado: um `vi.waitFor` sobre `calls` com `/availability` e `service_ids` do VIP e `staff_id=1`. Nenhum teste trava a regressão "lista falhou e os horários não recarregam".
