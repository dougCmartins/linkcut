# Revisão independente: T7 `AppointmentNewView` (módulo 0011), ciclo 0

Escopo: working tree não commitado: `frontend/src/Domain/Schedule/{AppointmentNewView.vue,AppointmentServiceOption.vue,ClientFields.vue,appointmentMessage.ts}`, `__tests__/{AppointmentNewView.test.ts,appointmentMessage.test.ts}`, `frontend/src/i18n/pt-BR.ts`. Gates recebidos: G3 verde (typecheck, vitest 645/0 falhas, build), G4 só advisories já conhecidos, G6 grep sem string solta. Nenhum componente do DS, nem `ServiceCard.vue`, `DashboardView.vue`, backend ou `core.css`, foi alterado (`git status`).

## ACs

| AC | Status | Prova |
|---|---|---|
| AC77 | ✅ | `AppointmentNewView.test.ts › AC77: the barber has the own professional fixed and no fit-in option...` (linha 119) e `› AC77: the owner picks the professional and sees the fit-in switch` (129; sem "Qualquer", `:show-any="false"` em `AppointmentNewView.vue:150`) |
| AC78 | ✅ | `› AC78: books with the exact body, the time comes from the free times, and shows the result` (139; `toEqual` com as oito chaves, `client_email: null`) |
| AC79 | ✅ | `› AC79: fit-in swaps the free times for a time field, warns and sends fit_in true` (166) e `› AC79: shows the warning about clashes and working hours when fit-in is on` (187) |
| AC80 | ✅ | `› AC80: searches clients from 2 characters (with delay)...` (199; fake timers, 1 caractere sem chamada, preenche os três campos, dica do e-mail, digitação à mão) |
| AC82 | ✅ | `› AC82: on SLOT_UNAVAILABLE keeps the data and shows the alert` (224) e `› AC82: an error from the free times search shows the alert and keeps the filled fields` (238) |
| AC83 | ✅ | `› AC83: after booking, offers "Avisar no WhatsApp"...` (254) e `appointmentMessage.test.ts › greets the first name and tells the day, the time and the barbershop` (8) |
| AC87 (parte) | ✅ | `› AC87: every field is found by its label` (271); hora do encaixe por rótulo no teste da linha 176; alvos `min-h-11` em `AppointmentServiceOption.vue:83`, `ClientFields.vue:48`, `AppointmentNewView.vue:127`. 375 px real fica no G8 com o dono |
| AC-T7b | ✅ | `› AC-T7b: a unit without services shows the empty state` (284), `› a closed day shows "fechado"` (292), `› an open day with no free time shows "tudo ocupado"` (305), `› shows a status while the free times and the client search load` (318; ver MENOR 2) |
| AC-T7c | ✅ | `› AC-T7c: the barber without seePrices sees no money, before and after booking` (331), `› the barber with seePrices sees the price` (351), `› the owner sees the price` (359), `› a barber with no team record counts as without the key` (367) |
| Pendência T6 (1) | ✅ | `pt-BR.ts:1027` `bookingForbidden` neutro ("Você não tem acesso a este agendamento.") |
| Pendência T6 (2) | ✅ | a view lê `useTeamStore`/`useSettingsStore` (`AppointmentNewView.vue:33-34,42,44-48,120`) |

Total: 11 ✅ / 0 ❌.

Conferido sem achado: barbeiro não escolhe outro profissional nem encaixe (`AppointmentNewView.vue:148-155,168-171`; `fitIn` volta a `false` no `reset` do `onMounted`, `:118`); `canSeePrices` com a regra do painel (`:40`, igual a `DashboardView.vue:50`); resumo e resultado sem dinheiro para quem não vê (`:60-64,140`); erro com `t('errors.api.' + messageKey)` e `role="alert"` (`:65,132`); `role="status"` na carga da base, dos horários e da busca (`:133,182`, `ClientFields.vue:43`); mensagem de WhatsApp com data por extenso via `formatLongDate` (`appointmentMessage.ts:18`); textos novos todos em `appointmentNew.*` (`pt-BR.ts:966-970`).

## Achados

### IMPORTANTE 1: barbeiro fica sem profissional depois de "Novo agendamento"
- Onde: `frontend/src/Domain/Schedule/AppointmentNewView.vue:142` (com `:113-115` e `appointmentNew.store.ts:60-61`).
- O que está: o botão "Novo agendamento" do resultado chama `store.reset()`, que volta `form.staffId` a `0` (`EMPTY_APPOINTMENT_FORM.staffId = 0`, `appointmentNew.model.ts:33`). O `watch(myStaff, ...)` só roda quando `myStaff` muda e o `onMounted` não roda de novo, então o barbeiro (que não tem `StaffPicker`) fica com `staffId = 0`: `canPickTime` fica falso para sempre (`:66`), a tela mostra "Escolha o profissional..." sem ter onde escolher e ele não consegue agendar o segundo cliente sem sair da tela.
- O que deveria: depois do reset, fixar de novo `staffId = myStaff.id` para o barbeiro (por exemplo uma função local `startOver()` que chama `store.reset()` e reaplica o profissional, usada em `:142` e no `onMounted`), com um caso em `AppointmentNewView.test.ts` (barbeiro agenda, toca "Novo agendamento", escolhe serviço e dia e vê os horários). Regra: AC77 ("o profissional vem fixo no próprio") e CLAUDE.md regra 4 (código crítico testado).

### IMPORTANTE 2: data do resultado aparece em ISO para o usuário
- Onde: `frontend/src/Domain/Schedule/AppointmentNewView.vue:138` com `pt-BR.ts:969`.
- O que está: `createdSummary` recebe `date: store.created.date` cru, então a tela mostra "Bruno Lima, dia 2026-12-21, às 09:00.".
- O que deveria: formatar com o utilitário do projeto, como a própria mensagem de WhatsApp já faz (`formatLongDate(fromIsoDate(...))`, `appointmentMessage.ts:18`; ou `formatDayMonth`, `utils/date.ts:53`), e afirmar no teste do AC78 que o resultado mostra a data por extenso. Regra: CLAUDE.md regra 1 (texto de UI via i18n/locale) e `.cursor/rules` de i18n (data exibida no formato do locale, não no formato da API).

### MENOR 1: resposta de horários fora de ordem pode sobrescrever a atual
- Onde: `frontend/src/Domain/Schedule/AppointmentNewView.vue:103-111` (chama `appointmentNew.store.ts:21-31`).
- O que está: cada troca de profissional, serviço ou dia dispara `loadFreeTimes` sem descartar a resposta anterior; se a dona tocar dois serviços em sequência e a primeira resposta chegar por último, a lista mostrada é a dos parâmetros velhos (a API ainda recusa no `POST`, então o dano é um `SLOT_UNAVAILABLE`/`STAFF_SERVICE_UNAVAILABLE` evitável).
- O que deveria: ignorar a resposta cujo `staffId`/`date`/serviços não batem mais com o formulário (contador de pedido ou comparação de chave). Regra: KISS com estado consistente (GUIA_ENGENHARIA_LIMPA); pode ir para a T17.

### MENOR 2: teste do `role="status"` liga as flags do store à mão
- Onde: `frontend/src/Domain/Schedule/__tests__/AppointmentNewView.test.ts:323-324`.
- O que está: o caso do AC-T7b escreve `isLoadingTimes`/`isSearching` direto no store, em vez de deixar a API falsa pendente durante a busca real; prova o template, não o fluxo.
- O que deveria: usar um handler que segura a resposta (promessa não resolvida) e conferir o `role="status"` enquanto ela não volta. Regra: skill de revisão ("teste que só prova estado interno").

### MENOR 3: barbeiro sem registro na equipe vê a tela vazia sem explicação
- Onde: `frontend/src/Domain/Schedule/AppointmentNewView.vue:49,152-155`.
- O que está: com `myStaff = null`, o profissional aparece como texto vazio e a tela pede "Escolha o profissional..." sem picker (falha fechada correta, mas sem mensagem).
- O que deveria: um estado explícito (chave nova em `appointmentNew.*`) no lugar do formulário. Regra: spec seção 6 "Estados". Pode ir para a T17.

## Veredito

**CORRIGIR** (2 IMPORTANTE: reset do barbeiro em `AppointmentNewView.vue:142` e data ISO em `AppointmentNewView.vue:138`). Os MENOR podem seguir para a T17.

## Ciclo 1

Escopo: o mesmo working tree, relido inteiro (sem confiar no ciclo 0). Gates recebidos: G3 verde (typecheck, vitest 107 arquivos / 646 testes / 0 falhas, build), G4 só advisories já conhecidos, G6 sem string solta, G7 n.a., G8 n.a. na nuvem (375 px real fica com o dono). `git status`: DS, `ServiceCard.vue`, `DashboardView.vue`, backend e `core.css` continuam intocados.

### Achados do ciclo 0

| Achado | Status | Prova |
|---|---|---|
| IMPORTANTE 1 (reset do barbeiro) | ✅ corrigido | `startOver()` reaplica `myStaff.id` (`AppointmentNewView.vue:120-123`), usado no botão (`:153`) e no `onMounted` (`:130`); teste `AppointmentNewView.test.ts › IMPORTANT 1: after "Novo agendamento" the barber is still the professional and sees free times again` (377-394) falharia sem a correção |
| IMPORTANTE 2 (data ISO no resultado) | ✅ corrigido | `createdDay = formatLongDate(fromIsoDate(...))` (`AppointmentNewView.vue:117,149`); `› AC78` afirma "segunda-feira, 21 de dezembro, às 09:00" (`AppointmentNewView.test.ts:149`) |
| MENOR 1 (resposta fora de ordem) | ✅ corrigido no código, sem teste | buscas em fila e resposta velha descartada por chave (`AppointmentNewView.vue:104-115`); ver MENOR A e B abaixo |
| MENOR 2 (`role="status"` por flag) | fora do ciclo (como combinado) | segue em `AppointmentNewView.test.ts:324-325` |
| MENOR 3 (barbeiro sem registro) | ✅ corrigido | estado `appointmentNew.noStaffRecord` (`AppointmentNewView.vue:156`, `pt-BR.ts:970`); `› AC-T7c: a barber with no team record...` afirma o texto (`AppointmentNewView.test.ts:374`) |

### ACs

| AC | Status | Prova |
|---|---|---|
| AC77 | ✅ | `AppointmentNewView.test.ts › AC77: the barber has the own professional fixed and no fit-in option...` (119) e `› AC77: the owner picks the professional and sees the fit-in switch` (129); `:show-any="false"` em `AppointmentNewView.vue:163` |
| AC78 | ✅ | `› AC78: books with the exact body...` (139; `toEqual` com as oito chaves, horário vindo de `GET /schedule/free-times`, data do resultado por extenso) |
| AC79 | ✅ | `› AC79: fit-in swaps the free times for a time field, warns and sends fit_in true` (167) e `› AC79: shows the warning...` (188) |
| AC80 | ✅ | `› AC80: searches clients from 2 characters (with delay)...` (200; fake timers, 1 caractere sem chamada, preenche os três campos, dica do e-mail, digitação à mão) |
| AC82 | ✅ | `› AC82: on SLOT_UNAVAILABLE keeps the data and shows the alert` (225) e `› AC82: an error from the free times search...` (239) |
| AC83 | ✅ | `› AC83: after booking, offers "Avisar no WhatsApp"...` (255) e `appointmentMessage.test.ts › greets the first name and tells the day, the time and the barbershop` (8) |
| AC87 (parte) | ✅ | `› AC87: every field is found by its label` (272); hora do encaixe por rótulo (177); `min-h-11` e `focus-visible` em `AppointmentServiceOption.vue:16`, `ClientFields.vue:48`, `AppointmentNewView.vue:138`; 375 px no G8 |
| AC-T7b | ✅ | `› AC-T7b` sem serviços (285), fechado (293), tudo ocupado (306), `role="status"` (319; prova fraca, MENOR 2 do ciclo 0) |
| AC-T7c | ✅ | `› AC-T7c` sem a chave antes e depois de agendar (332), com a chave (352), dona (360), sem registro (368) |

Total: 9 ✅ / 0 ❌.

Conferido sem achado: erro via `t('errors.api.' + messageKey)` com `role="alert"` (`AppointmentNewView.vue:65,143`); `loadFreeTimes` captura o erro (`appointmentNew.store.ts:26-27`), então a fila de buscas não quebra; preço do resultado só com `canSeePrices` (`AppointmentNewView.vue:151`); textos novos só em `appointmentNew.*` (`pt-BR.ts:966-971`); `bookingForbidden` neutro (`pt-BR.ts:1028`).

### Achados novos

#### MENOR A: a fila de horários (correção do MENOR 1) não tem teste
- Onde: `frontend/src/Domain/Schedule/AppointmentNewView.vue:104-115`; nenhum caso em `__tests__/AppointmentNewView.test.ts`.
- O que está: o descarte da resposta velha é lógica com estado (fila + comparação de chave) sem teste que a exercite.
- O que deveria: um caso com o handler de `GET /schedule/free-times` segurando a primeira resposta, troca de serviço e conferência de que a lista mostrada é a da segunda chamada. Regra: CLAUDE.md regra 4 (código crítico testado, AAA). Pode ir para a T17.

#### MENOR B: erro de uma busca de horários já descartada continua na tela
- Onde: `frontend/src/Domain/Schedule/AppointmentNewView.vue:109,113` (com `appointmentNew.store.ts:27`).
- O que está: se a busca velha falha (por exemplo `STAFF_SERVICE_UNAVAILABLE`) depois que a chave mudou para uma combinação sem busca (`!canPickTime`, ex.: a dona desmarcou o serviço), a linha 113 só zera `freeTimes`; `store.error` da resposta velha fica e o alerta da linha 143 fala de uma escolha que não existe mais.
- O que deveria: na resposta descartada, zerar também `store.error` (ou o store ignorar o erro quando a chave mudou). Regra: estado consistente (GUIA_ENGENHARIA_LIMPA, KISS). Pode ir para a T17.

### Veredito ciclo 1

**APROVADA** (0 CRITICAL, 0 IMPORTANTE; MENOR A, MENOR B e o MENOR 2 do ciclo 0 seguem para a T17).
