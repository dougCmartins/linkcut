# Revisão independente: 0007 T10 (`AgendaActionSheet`: atendimento, cancelar e "Avisar no WhatsApp")

Data: 24/12. Revisor: G5/G6/G10, sem participação na implementação. Base: `03-tarefas.md:339-356` (T10), R11 e R18, contrato para a 0011 T16 (`03-tarefas.md:384-389`), `02-spec.md`, `CLAUDE.md`, base do linkcut.
Escopo lido inteiro (não commitado): os 11 arquivos da tarefa. Apoio: `agendaGrid.api.ts`, `agendaGrid.model.ts`, `App.vue`, `organization.store.ts`, `settings.store.ts`, `http/client.ts`, `BaseSheet.vue`, `BaseButton.vue`, `useQueryOverlay.ts`, `useApiErrors.ts`, e no backend `CancelAppointment/`, `AgendaGrid/Data/`, `BookingRequestData.php`.
Testes não executados pelo revisor. Saídas recebidas: typecheck exit 0; Vitest 871/871 (123 arquivos); build exit 0; `npm audit --omit=dev` (high) com 0. G1, G2, G7 n.a.; G8 não executado (roteiro no fim).

## Veredito: **CORRIGIR**

Os 7 ACs estão provados. Falta corrigir o I1: a recusa de um cancelamento que chega depois da troca de unidade ou do logout volta para o store já limpo.

## ACs

`Sheet` = `AgendaActionSheet.test.ts`, `View` = `AgendaGridView.test.ts`, `Store` = `agendaGrid.store.test.ts`, `Target` = `agendaSheetTarget.test.ts`, `Msg` = `appointmentMessage.test.ts`, em `frontend/src/Domain/Schedule/__tests__/`.

| AC | Teste | O que prova | |
|---|---|---|---|
| AC23 | Sheet :213, :228, :245; View :635 | Cliente, serviço, horário e status; o primeiro toque não chama a API, o segundo envia o `POST` certo; passa a "Cancelado"; concluído e cancelado não têm botão; o horário livre abre "Bloquear horário". | ✅ |
| AC23b | Sheet :254, :270; Msg :45 | O link só aparece depois do cancelamento, com o `href` de `buildWhatsappUrl` e primeiro nome, dia e hora; sem contato não há link; só uma chamada à API. | ✅ |
| AC24 | View :653; Sheet :301 | `INVALID_STATUS_TRANSITION`: folha aberta com o texto de `errors.api`, atendimento igual e nenhuma nova leitura da grade. | ✅ |
| AC-T10a | Sheet :282 | Com `canCancel = false` e contato nulo: só os dados e o botão "Fechar", nenhum link. | ✅ |
| AC-T10b | Target :29, :72, :87; View :611, :622 | O valor `atendimento.<id>` é lido e escrito; id fora da grade não abre folha e sai da URL. | ✅ |
| AC-T10c | Store :262; View :635 | Status e `canCancel` vêm da resposta, sem novo `schedule/grid`; a célula volta a abrir o bloqueio. | ✅ |
| Confirmação em 2 toques | Sheet :213, :228 | Rótulo troca dentro de `aria-live="polite"`, variante `danger`, botão desabilitado durante o envio. | ✅ |

**Total: 7 ✅ / 0 ❌.**

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| I1 | IMPORTANTE | `frontend/src/Domain/Schedule/agendaGrid.store.ts:62-63` | O `catch` de `cancel` grava em `cancelFailures` sem comparar `asked` com `clears`; só o caminho de sucesso compara (:59). Se a recusa chega depois de `clear()`, o store limpo recebe de volta o atendimento da unidade ou da sessão anterior. `AgendaGridView.vue:246-253` mostra então nome do cliente, dia e hora na tela da unidade nova ou de quem entrar depois na mesma aba. O 401 com sessão vencida deve cair no mesmo caso (`http/client.ts`: `onSessionExpired()` e depois `throw`). O teste Store :298 só cobre a resposta de sucesso. | Estado limpo na troca de unidade e no logout, como o resto da grade (contrato do próprio `clear`, `agendaGrid.store.ts:90`; privacidade do contato e do cliente, `02-spec.md:79,152`). Correção: `if (asked !== clears) return` também no `catch`, com teste de recusa que chega depois de `clear()` e `cancelFailures` vazio. |
| M1 | MENOR | `frontend/src/Domain/Schedule/AgendaActionSheet.vue:176,180-182` | O sucesso não é anunciado: o status não está em região viva, e o botão focado é desabilitado e depois removido, então o foco se perde. O `aria-live` fica dentro do `<button>`, onde alguns leitores de tela não o anunciam. | AC31 e acessibilidade da folha (T11). Ex.: região `aria-live` fora do botão, com o status, e foco no link do WhatsApp ou na folha após cancelar. Conferir na T11. |
| M2 | MENOR | `frontend/src/Domain/Schedule/AgendaGridView.vue:246-253` | O aviso de recusa na página não tem como ser fechado: fica ao trocar de dia, ao recarregar a grade e ao sair e voltar à tela, até outra folha ser aberta (:131-133). | Aviso dispensável, ou apagado ao trocar de dia, como o de conflito (:195). |
| M3 | MENOR | `frontend/src/i18n/pt-BR.ts:991` | "às 10:00, na Barbearia X foi cancelado": falta a vírgula depois do nome da barbearia. O texto vai para o cliente. | "..., às {time}, na {barbershop}, foi cancelado.", como na versão sem nome (:990). Ajustar também o esperado em Msg :46. |

CRITICAL 0 · IMPORTANTE 1 · MENOR 3.

## Conferências

- **Contrato com o backend:** `POST schedule/requests/{id}/cancel` responde 200 com `BookingRequestData`, sem envelope; o front só usa `status`. Os 11 campos de `AgendaAppointmentData` batem com `AppointmentBody` (`agendaGrid.api.ts:8-20`), incluindo nulos.
- **Corrida:** uma carga pedida antes do cancelamento não ressuscita o atendimento (`withCancelled`, Store :274). `cancelled` não tem transição de volta no backend, então a marca não fica errada. Resposta atrasada com outro dia e outra folha abertos não mexe nelas (View :686). Fechar a folha durante o envio não esconde a recusa (View :668). Exceção: I1.
- **Limpeza:** `clear()` apaga `cancelled` e `cancelFailures`, e é chamado no logout (`App.vue:67`) e na troca de unidade (`organization.store.ts:116`). `cancelling` não é limpo, mas cada id sai no `finally`.
- **Privacidade:** o backend manda contato nulo e `can_cancel = false` no atendimento do colega (`ShowAgendaGrid.php:147,152`). A folha usa o contato da grade, não o da resposta do cancelamento. Um atendimento já cancelado antes, por exemplo pelo próprio cliente, não oferece o link.
- **Contrato para a 0011 T16:** `?folha=atendimento.<id>` como descrito; `seriesId` segue disponível na folha, que só oferece cancelar a ocorrência (Sheet :292).
- **i18n:** nenhum texto solto nos `.vue`; `atendimento` é valor de URL (R11).
- **Fronteiras e "Não tocar":** nenhum arquivo proibido alterado. Ler `settings.store` em `Schedule` já é o padrão de `AppointmentNewView.vue`.
- **Teste removido:** "opens nothing yet on a tap on an appointment" descrevia o comportamento anterior à T10 e foi substituído por View :611. Correto.
- **Segredo, throttle, cache, N+1, migração:** nenhum segredo; o resto n.a. (só frontend).

## Roteiro de smoke (G8) para o dono

Em 375 px, com dois barbeiros, um atendimento confirmado em cada coluna e um pendente ou confirmado de ontem.

1. Como dona, toque no atendimento de um barbeiro: a folha mostra cliente, serviço, horário e status, e a URL ganha `?folha=atendimento.<id>`.
2. Toque em "Cancelar agendamento": o rótulo vira "Toque de novo para confirmar" e nada é cancelado. Feche e abra de novo: o rótulo volta ao início.
3. Cancele em dois toques: o status vira "Cancelado", sem recarregar, e aparece "Avisar no WhatsApp".
4. Abra o link: `wa.me` com o número do cliente e a mensagem com primeiro nome, dia, hora e nome da barbearia.
5. Feche a folha, toque no horário que ficou livre e bloqueie.
6. Cancele outro atendimento futuro e confira em `public/{slug}` que o horário voltou a ser oferecido.
7. Vá ao dia anterior e cancele o atendimento de ontem.
8. Abra o mesmo atendimento em duas abas, cancele em uma e depois na outra: a segunda mostra "Este pedido já foi atualizado" com a folha aberta.
9. Com a rede lenta, cancele e feche a folha antes da resposta: o resultado aparece na grade, ou a recusa aparece na página.
10. Com duas unidades e a rede lenta, cancele na segunda aba um atendimento já cancelado e troque de unidade antes da resposta: nenhum aviso com cliente da unidade anterior pode aparecer (I1).
11. Recarregue com a folha de um atendimento de hoje aberta: ela reabre. Repita com um de amanhã: a tela volta em hoje, sem folha.
12. Como barbeiro com `see_unit_agenda`: no atendimento do colega, só os dados, sem cancelar e sem WhatsApp; no próprio, cancela.
13. Toque em atendimento concluído: não há botão de cancelar.

## Ciclo 1

Data: 24/12. Conferido no diff não commitado, só por leitura: o revisor não executou testes e não recebeu saídas de gates deste ciclo (as do topo são do ciclo 0).

### Veredito: **APROVADA**

Condição para fechar a tarefa: G3 (typecheck, Vitest, build) verde sobre este diff. O G8 segue pendente com o dono.

| # | Situação | Evidência |
|---|---|---|
| I1 | Corrigido | `agendaGrid.store.ts:63`: o `catch` também sai quando `asked !== clears`. Store :312 recusa com 409 depois de `clear()` e exige `cancelFailures` vazio; sem a guarda, o teste falharia. |
| M2 | Corrigido | `AgendaGridView.vue:138-141,238-240`: Anterior, Hoje e Próximo apagam os avisos antes de carregar. View :686 vê o aviso na página, troca de dia e exige que ele suma. |
| M3 | Corrigido | `pt-BR.ts:991` com a vírgula; Msg :46 exige "na Rafael Costa, foi cancelado.". |
| M1 | Adiado para a T11, de propósito | `AgendaActionSheet.vue:176,180-182` sem mudança. Não bloqueia. |

**ACs: 7 ✅ / 0 ❌**, com os mesmos testes da tabela acima.

- **AC24:** preservado. Os avisos só são apagados pelos botões de dia, não pela recusa nem pela recarga; com a folha aberta, a mensagem continua nela e a grade não muda (View :653).
- **Recusa que chega depois da troca de dia:** continua aparecendo na página, com cliente, dia e hora, porque a limpeza acontece no toque e não na resposta. É a intenção do comentário em `AgendaGridView.vue:137`; lido no código, sem teste próprio.
- **Linha deslocada:** o teste da resposta atrasada, citado como View :686 em "Conferências", agora é View :705.

Achados novos: nenhum. Em aberto: CRITICAL 0 · IMPORTANTE 0 · MENOR 1 (M1, na T11).
