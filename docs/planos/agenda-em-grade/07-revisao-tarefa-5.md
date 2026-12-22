# Revisão independente — 0007 T5 (front base: rota, api/store/model, layout puro, i18n)

Data: 22/12. Revisor: G5/G6/G10, sem participação na implementação. Base: `03-tarefas.md:225-251` (T5), `:37-55` (R1 a R17), `:253-349` (T6 a T10), `02-spec.md:134-147`, `CLAUDE.md`, `.cursor/rules/`.
Escopo lido: `git diff` (não commitado) de `i18n/pt-BR.ts`, `router.ts`, `utils/date.ts` e `utils/date.test.ts`, mais os 11 arquivos novos de `F/Domain/Schedule/`. Contrato conferido em `B/Orchestrator/AgendaGrid/` e `B/Orchestrator/CancelAppointment/`.
Testes não executados pelo revisor. Saída recebida do verificador: typecheck EXIT=0; `npx vitest run` 116 arquivos, 731 testes, EXIT=0; build EXIT=0.

## Veredito do ciclo 0: **CORRIGIR** (ciclo 1 no fim do arquivo: **APROVADA**, condicionada ao G3)

Os 10 ACs estão provados. Há 1 achado IMPORTANTE (I1): a grade guardada não tem como ser limpa na troca de unidade nem na saída do usuário. Nada vaza hoje, porque a tela é um stub; o problema aparece na T8, cuja lista de arquivos não cobre a correção.

## ACs

Testes em `F/Domain/Schedule/__tests__/`, salvo indicação.

| AC | Teste (arquivo › caso) | O que prova | |
|---|---|---|---|
| AC25 (parte) | `agendaGrid.api.test.ts` › `asks the grid of the given date` (:13); `agendaGrid.store.test.ts` › `asks the chosen date` (:23) | O pedido sai com o `date` escolhido. `addDays` usa `fromIsoDate`/`toIsoDate` (`utils/date.ts:25-29`), sem `new Date(string)`. | ✅ |
| AC29 | Saída recebida do G3; `agendaStatusStyle.test.ts` › `gives every state its own translated label` (:25) | Rótulos no grupo `agendaGrid.*`; o stub não tem texto (`AgendaGridView.vue:1-3`). | ✅ |
| Janela de horas | `useAgendaGridLayout.test.ts` › bloco `gridWindow` (:51-128) e `places an event by the minute...` (:130) | Um caso por regra: menor abertura e maior fechamento, atendimento fora, bloqueio fora, sem coluna aberta, sem nada, arredondamento; posição e altura por minuto. | ✅ |
| Mapeamento | `agendaGrid.api.test.ts` › :13, :24, :35, :111 | Com e sem `date`; todos os campos do contrato em camelCase (`toEqual`); `POST schedule/requests/7/cancel` devolve camelCase. Os campos batem com `AgendaColumnData`, `AgendaAppointmentData` e `AgendaBlockData`. | ✅ |
| AC18 (base) | `agendaStatusStyle.test.ts` › :8, :16, :25 | 7 classes distintas; pendente tracejado e confirmado não; 7 rótulos traduzidos e distintos. | ✅ |
| AC-T5a | `agendaGrid.routes.test.ts` › :34, :46, :57 | Dona e barbeiro entram; sem sessão vai ao login; `meta` só com `requiresAuth`. | ✅ |
| AC-T5b | `agendaGrid.store.test.ts` › :36, :48, :64, :80; `F/utils/date.test.ts` › bloco `addDays` | Próximo e anterior com virada de mês e de ano; hoje sem `date`; o dia mostrado é o da resposta. | ✅ |
| AC-T5c | `agendaGrid.store.test.ts` › `keeps the later day when the earlier answer arrives last` (:94) | Com a primeira resposta segurada, a grade fica em B. Sem a guarda de `agendaGrid.store.ts:27`, o teste falha. | ✅ |
| AC-T5d | `agendaGrid.store.test.ts` › `keeps the error and the last grid when a reload fails` (:119) | Erro guardado, grade mantida, `isLoading` falso. | ✅ |
| AC-T5e | `useAgendaGridLayout.test.ts` › :141, :169, :180, :196, :212 e bloco `isSlotFree` (:225-300) | Faixas iguais; cancelado num terço à direita e sem ocupar; altura mínima de 30 min; livre ou ocupado por status, bloqueio, intervalo, fora da jornada e fechado. | ✅ |

**Total: 10 ✅ / 0 ❌.**

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| I1 | IMPORTANTE | `frontend/src/Domain/Schedule/agendaGrid.store.ts:12` e `:41-50` | O store guarda nome e WhatsApp de clientes e não expõe `clear()`. (a) **Troca de unidade:** o `UnitSelector` aparece em toda rota `requiresAuth` (`App.vue:105`), portanto também em `/painel/agenda`. `selectUnit` limpa settings, tenant e team e recarrega a agenda da dashboard (`organization.store.ts:91-103`), mas não toca na grade: ela continua com a unidade A enquanto as chamadas já saem com a unidade B. (b) **Troca de usuário:** ao sair, `App.vue:57-67` limpa settings, tenant, organization e team, e a grade fica na memória. O próximo a entrar no mesmo navegador, sem recarregar a página, vê a grade anterior até a resposta chegar; se a carga falhar, ela permanece, porque o store mantém a última grade (`:30-31`). Uma resposta em voo também pode chegar depois da saída. | Isolamento por unidade e privacidade da 0004 (`03-tarefas.md:9`; R16 em `:54`). Precedentes: `team.store.ts:28-31` e `settings.store.ts:90-97` ("so the next barber never sees these settings"). Criar `clear()` que zera `grid`, `error`, `isLoading` e `requestedDate` e incrementa `latestLoad` (descarta a resposta em voo), com teste dos dois efeitos. Chamar em `App.vue:61-64` e em `organization.store.ts:94-96`. Esses dois arquivos estão fora da lista da T5 (`03-tarefas.md:242-247`) e da T8 (`:301-303`): o orquestrador precisa autorizar aqui ou acrescentar à T8, junto com a recarga da view quando a unidade ativa muda. |
| M1 | MENOR | `frontend/src/Domain/Schedule/agendaGrid.store.ts:22` e `:49` | Se a ida do dia A para o B falha, a tela mantém A com erro, mas `reload()` pede B. Serve ao "Tentar de novo", mas não à recarga da T9 depois de bloquear: quem bloqueia em A é levado para B. O dia pedido por `reload()` também não é conferido em nenhum teste (`agendaGrid.store.test.ts:119-136` só olha erro e grade). | O AC20 pede que "a grade recarrega mostrando o bloqueio" (`03-tarefas.md:313`). Na T9, recarregar com `load(grid.date)`, ou separar "tentar de novo" de "recarregar o dia mostrado". Acrescentar um teste do dia pedido. |
| M2 | MENOR | `frontend/src/Domain/Schedule/agendaGrid.store.ts:37-39` | Dois toques rápidos em "Próximo dia" partem do mesmo `grid.date` e pedem D+1 duas vezes: um toque se perde. | O AC-T5b fala do dia carregado, então não é violação. A T8 deve desabilitar a navegação enquanto `isLoading`, ou o store deve somar a partir do último dia pedido. |
| M3 | MENOR | `frontend/src/Domain/Schedule/useAgendaGridLayout.ts:80` | A altura mínima pode levar a janela além da meia-noite: um bloqueio 23:45-23:59 termina desenhado em 24:15 e a janela arredonda para 24:30, criando uma linha "24:00". | A grade é de um dia (`02-spec.md:136`). Limitar `endMinute` a 1440 e recuar o desenho do evento curto no fim do dia, ou registrar o limite para a T6. |
| M4 | MENOR | `frontend/src/Domain/Schedule/useAgendaGridLayout.ts:106-107` | O reaproveitamento de faixa livre não tem teste: os casos de sobreposição usam só 2 eventos (`useAgendaGridLayout.test.ts:141-210`). Se cada evento passasse a abrir uma faixa nova, a suíte continuaria verde. | `.cursor/rules/vue-frontend.md`, seção 5 (testar a lógica). Um caso com 10:00-12:00, 10:00-11:00 e 11:00-12:00 deve dar 2 faixas. |

CRITICAL: 0 · IMPORTANTE: 1 · MENOR: 4.

## Conferências pedidas

- **Corrida e erro.** Só a última carga altera `grid`, `error` e `isLoading` (`agendaGrid.store.ts:27,31,33`), no mesmo padrão de `agenda.store.ts` (`latestLoad`). O erro fica cru, como em `appointmentNew.store.ts:21`, pronto para `useApiErrors.messageKey`.
- **Outros stores.** `agenda.store.ts` também não é limpo na saída, mas é recarregado em `selectUnit` (`organization.store.ts:100`). A lacuna na saída já existia nele, fora desta tarefa; a grade não tem nenhum dos dois tratamentos.
- **T6 e T7.** O layout entrega `offsetMinutes`, `heightMinutes`, `lane`, `lanes` e `span`; a T6 precisa usar `span` na largura (o AC-T6b só cita `lane` e `lanes`). Como `id` de atendimento e de bloqueio podem coincidir, a chave de lista deve incluir `kind`.
- **T8.** O mapa tem 7 estados, e a legenda pede 6 amostras (`03-tarefas.md:298`): a T8 escolhe quais mostrar.
- **T10.** `cancelAppointment` devolve `BookingRequest` com `status`, suficiente para a troca local do AC-T10c; a ação no store é daquela tarefa.
- **Rota.** `meta: { requiresAuth: true }`, igual a `appointment-new`; o filtro por papel é do backend (`ShowAgendaGrid.php:50-58`).
- **i18n.** Os sete rótulos estão em `pt-BR.ts` (`agendaGrid.status.*`), com os textos da spec ("Aguardando", "Bloqueado", "Intervalo", "Sem horário de trabalho neste dia").
- **Escopo.** `git status --short` mostra só os 15 arquivos da tarefa. Nada do "Não tocar" mudou; `booking.api.ts` só é importado.
- **Fronteiras, simplicidade, segredos.** Os imports ficam em `Schedule`, `http`, `types` e `utils`. Sem dependência nova, sem segredo e sem abstração sobrando.

# Ciclo 1 (22/12)

Escopo lido: `git diff` e arquivos novos, com o escopo ampliado pelo orquestrador (`App.vue`, `organization.store.ts`, `agendaGrid.session.test.ts`). O revisor não executou testes; G3: ver verificador, ciclo 1.

## Veredito: **APROVADA**, condicionada ao G3 verde

I1, M1, M3 e M4 resolvidos. Nenhum CRITICAL ou IMPORTANTE. Um MENOR novo (M5), de plano, a registrar na T8.

## Achados do ciclo 0

`S` = `F/Domain/Schedule`.

| # | Situação | Evidência |
|---|---|---|
| I1 | ✅ resolvido | `clear()` zera grade, erro, carga e dia pedido, e descarta a resposta em voo (`S/agendaGrid.store.ts:42-48`). Ligado na saída (`F/App.vue:67`) e na troca de unidade (`F/Domain/Tenant/organization.store.ts:98`). Testes: `agendaGrid.store.test.ts:186` e `:207`; `agendaGrid.session.test.ts:19` e `:50`. Sem cada chamada, o teste de sessão correspondente falha. |
| M1 | ✅ resolvido | `reload` pede o dia mostrado e `retry` o dia que falhou (`S/agendaGrid.store.ts:59,61`). Testes `agendaGrid.store.test.ts:150` e `:166` conferem o dia pedido. |
| M2 | passado para a T8 | Decisão do orquestrador; ainda não está escrito na T8 (ver M5). |
| M3 | ✅ resolvido | O evento curto do fim do dia recua para 23:30-24:00 (`S/useAgendaGridLayout.ts:45-46`); janela, grupos, faixas e posição usam o mesmo desenho (`:78,92-99,110-112,138-139`). Teste `useAgendaGridLayout.test.ts:128`. |
| M4 | ✅ resolvido | Três eventos em duas faixas (`useAgendaGridLayout.test.ts:169`). |

## ACs

| AC | Teste ou evidência | |
|---|---|---|
| AC25 (parte) | `agendaGrid.api.test.ts` › `asks the grid of the given date`; `agendaGrid.store.test.ts` › `asks the chosen date` (:23) | ✅ |
| AC29 | i18n conferido (`pt-BR.ts:976-986`); a parte "typecheck, vitest e build passam" espera o G3 do ciclo 1 | pendente |
| Janela de horas | `useAgendaGridLayout.test.ts:50-141` e `:144` | ✅ |
| Mapeamento | `agendaGrid.api.test.ts` (sem mudança de contrato) | ✅ |
| AC18 (base) | `agendaStatusStyle.test.ts` | ✅ |
| AC-T5a | `agendaGrid.routes.test.ts` | ✅ |
| AC-T5b | `agendaGrid.store.test.ts:36,48,64,80`; `date.test.ts` › `addDays` | ✅ |
| AC-T5c | `agendaGrid.store.test.ts:94` | ✅ |
| AC-T5d | `agendaGrid.store.test.ts:119` | ✅ |
| AC-T5e | `useAgendaGridLayout.test.ts:155-252` e bloco `isSlotFree` (:255-332) | ✅ |

**Total: 9 ✅ / 0 ❌ / 1 pendente do G3 (AC29).**

## Achado novo

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M5 | MENOR | `docs/planos/agenda-em-grade/03-tarefas.md:299` | A T8 recarrega "ao abrir, ao trocar o dia e ao voltar para a aba". Com a limpeza, trocar a unidade em `/painel/agenda` deixa `grid` nulo e `isLoading` falso, e `selectUnit` não pede a grade de novo (`organization.store.ts:98-105`): a tela ficaria sem dados. O M2 também não está escrito na T8. | Acrescentar à T8 (I1 do ciclo 0 já pedia): recarregar quando `activeUnitId` muda, com teste, e desabilitar a navegação enquanto `isLoading` (M2). Sem efeito hoje, porque a tela é um stub. |

CRITICAL: 0 · IMPORTANTE: 0 · MENOR: 1 novo (M5), mais o M2 passado para a T8.

## Conferências pedidas

- **Saída.** "Sair", exclusão da conta e sessão expirada passam por `setSession(null)` (`auth.store.ts:147,165,188,195,228`), que o watch de `App.vue:59-70` observa. A renovação do token mantém o usuário e não limpa a grade.
- **Limite conhecido, anterior à tarefa.** `startSession` sobre outra sessão aberta (`AcceptInviteView.vue:43`) troca o usuário sem passar por nulo, então nenhum store é limpo. O convite costuma abrir por link, com página nova e memória vazia. Não é achado da T5.
- **Troca de unidade.** `UnitSelector.vue:48` e `NewUnitView.vue:73` usam `selectUnit`. A limpeza ocorre no mesmo passo síncrono da troca (`organization.store.ts:89-98`). O ajuste de unidade inválida em `ensureLoaded` (`:58-62`) não limpa, mas a API recusa a unidade inválida com `UnitForbiddenException`, sem devolver grade.
- **Resposta em voo.** Sucesso, erro e fim de carga só valem para a última carga (`agendaGrid.store.ts:27,31,33`), e `clear()` incrementa o contador (`:43`).
- **Reload e retry.** `reload()` durante uma ida ao dia B cancela essa ida; a T8 já proíbe recarregar com carga em andamento (`03-tarefas.md:299`).
- **24:00.** Os bloqueios chegam cortados em 23:59 (`StaffBlockDayRange.php:25`), dentro do limite.
- **Fronteiras e ciclo.** `organization.store.ts:14` segue o padrão que já existia com `agenda.store` (`:13`). `agendaGrid.store.ts` importa só api, model e `utils/date`; `booking.api.ts` importa só model, `http` e `types`. Nada volta a `Tenant`: sem import circular.
- **Escopo.** 6 arquivos editados e 12 novos em `S`, todos na lista da tarefa ou na ampliação.

**Nota do orquestrador (22/12):** G3 do ciclo 1 verde (typecheck, Vitest 741/741, build, todos com EXIT=0). A condição foi atendida e o AC29 está fechado: 10/10. M2 e M5 entraram na T8 como AC-T8c e AC-T8b.
