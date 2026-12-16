# Revisão T3 — Tela do serviço

Veredito: APROVADA (0 CRITICAL, 0 IMPORTANTE, 3 MENOR). ACs: 8 ✅ / 0 ❌.

## ACs
| AC | Teste (arquivo › nome), em `frontend/src/Domain/Settings/__tests__/ServiceStaffPicker.test.ts` | Prova? |
|---|---|---|
| 19 | › shows one switch per active barber, on for those who do the service | Sim: título, 2 switches, aria-checked Rafael on/Ana off. A ligação `GET team/service-staff` -> prop está em ScheduleSettingsTab.vue:26-38 e o fake em fakeSettingsApi.ts:239 devolve `[]`; sem teste de integração da aba. |
| 20 | › a new service asks to save first | Sim: texto presente, 0 switches (`new-123`). |
| 21 | › a unit with one barber shows no block | Parcial: prova o bloco (ServiceStaffPicker.vue:89). "OnboardingView segue sem ele" não tem teste; vale por construção (OnboardingView.vue usa ServiceRow sem conteúdo no slot, ServiceRow.vue:114). |
| 22 | › saves the chosen barbers with its own request | Sim: botão desabilitado, liga Ana, habilita, PUT `/team/service-staff/10` com `{staff_ids:[1,2]}`, "Barbeiros salvos", emite `saved`. Barra de salvar da Agenda não é tocada (componente independente). |
| 23 | › at least one barber must stay on | Sim: desliga o único, botão desabilitado e dica. |
| 24 | › shows the error and keeps the choices; › keeps the choices when the network fails; › shows a loading state | Sim: 422 `staff_ids` traduzido (ServiceStaffPicker.vue:60-62), switches mantidos; rede -> "Sem conexão" e escolhas mantidas; loading sem switches. |
| 25 | › summarises who does the service | Sim: "Todos os barbeiros", "Só Rafael", "Rafael e Ana". |
| 26 | typecheck + grep (recebidos nos gates) | Sim: textos novos em pt-BR.ts:695-708; nenhum literal nos .vue. |

## Achados
- MENOR — ServiceStaffPicker.vue:50: `Intl.ListFormat('pt-BR', ...)` fixa o locale no componente; deveria usar o locale do vue-i18n (`useI18n().locale`) ou uma chave i18n (regra CLAUDE.md: texto de UI via i18n).
- MENOR — ServiceStaffPicker.vue:60-62: qualquer 422 com campo `staff_ids` vira a mensagem `lastService`; hoje o backend só emite `last_service`, mas outra regra futura nesse campo exibiria texto errado. Comparar a mensagem crua `last_service` ou cair no genérico.
- MENOR — AC21 sem teste para OnboardingView/ScheduleSettingsTab: ScheduleSettingsTab.vue:95-103 só tem cobertura indireta (suíte geral verde, fake devolve `[]` em fakeSettingsApi.ts:239). Sugestão: um teste de integração da aba (staff com 2 barbeiros -> bloco no serviço salvo).

Observações sem ação: sem mudança de backend, DS, Onboarding, Team ou Schedule (diff só nos 7 arquivos previstos); sem segredo; sem N+1 (uma chamada, ScheduleSettingsTab.vue:26-38); isolamento por unidade é do backend (endpoint já na main). Sem throttle/cache a tratar (G7 n.a.).

## Roteiro G8 (dona@cortefino.app, `make seed`)
375 px e desktop:
1. Configurações > Agenda, unidade com 2+ barbeiros: serviço salvo mostra "Quem faz este serviço", resumo ("Todos os barbeiros"/"Só X") e um interruptor por barbeiro, sem corte lateral em 375 px.
2. Adicionar serviço novo: aparece "Salve a agenda para escolher os barbeiros", sem interruptores. Salvar a agenda e conferir que os interruptores surgem.
3. Desligar todos: "Salvar barbeiros" desabilitado e dica "Ligue pelo menos um barbeiro".
4. Alterar e clicar "Salvar barbeiros": aparece "Barbeiros salvos", o resumo muda e a barra de salvar da Agenda não é acionada.
5. Tentar tirar de um barbeiro o único serviço dele: aparece o erro e as escolhas ficam.
6. Desligar a rede e salvar: erro de conexão, escolhas mantidas.
7. Unidade com 1 barbeiro e tela de onboarding: sem o bloco.
