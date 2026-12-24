# Revisão da T16 (0011): integração com a grade da 0007

Escopo: diff não commitado sobre `3f39fa0` (14 arquivos alterados e o novo `AgendaSeriesCancel.vue`).

Veredito atual: ver "## Ciclo 1" no fim. As linhas citadas até lá são as do ciclo 0.

Como foi feita: **só leitura** de código, testes, backend e capturas. Nenhum teste foi executado e nenhuma mutação foi feita por esta revisão. G3 (typecheck 0, 1031 testes, build 0) é a saída recebida, não conferida aqui. "O teste falharia sem o código" é conclusão de leitura.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC88 | ✅ | "Agendar aqui" com `staff`, `date`, `time`, ao lado de "Salvar" (bloquear): `AgendaActionSheet.test.ts › AC88: a free time offers "Agendar aqui"...`; código em `AgendaActionSheet.vue:48-50`. Rótulo "Encaixe" no evento e no nome acessível: `AgendaGridView.test.ts › AC88: a fit-in shows "Encaixe" on the event, also to screen readers`; código em `AgendaGridView.vue:71-73`. "Cancelar esta" e "Cancelar a série…": `AgendaActionSheet.test.ts › AC88: an occurrence of a series offers...`. Captura `m-1-grid.png` mostra o rótulo em evento curto e longo. |
| AC-T16a | ✅ | `AppointmentNewView.test.ts › AC-T16a: fills the professional, the day and the time of the query` (confere também `staff_id=2&date=` na chamada) e `› the barber stays the professional even with the staff of a colleague`; código em `AppointmentNewView.vue:118-131` e `:177`. A hora só é marcada depois de escolher o serviço e confirmar que está livre; até lá, a tela a mostra em texto. |
| AC-T16b | ✅ | Total: `AgendaActionSheet.test.ts › AC-T16b: asks to confirm, then cancels the whole series and tells the counts` (corpo `{}`, link do WhatsApp). Parcial: `› cancels only the period, which starts on the day of the occurrence`. API: `appointmentNew.api.test.ts › cancelSeries › AC-T16b: sends only the dates given` (4 casos, retorno `{ cancelled, kept }`). Sem e-mail: `CancelAppointmentSeries.php:26` e `CancelAppointmentSeriesTest::test_cancel_sends_no_email_and_frees_the_times`. Os achados I1 e I2 são defeitos além do texto literal do AC. |

**Contagem: 3 ✅ / 0 ❌.**

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE

**I1. O WhatsApp diz que tudo foi cancelado quando parte da série continua marcada.** `frontend/src/Domain/Schedule/AgendaActionSheet.vue:151-153`, `appointmentMessage.ts:53-63`
- Está: a mensagem só olha o período pedido e ignora `kept`. Quando o barbeiro cancela a própria série e uma ocorrência foi reatribuída a um colega, o backend a mantém confirmada (`CancelAppointmentSeries.php:52-56`; `test_barber_keeps_occurrences_reassigned_to_a_colleague` devolve `cancelled: 4, kept: 1`). O cliente recebe "seus próximos horários das 10:00 foram cancelados" e pode faltar a um horário que vale. O mesmo ocorre com "Um período". Para a dona a frase é verdadeira, porque ela cancela também as reatribuídas.
- O teste `AC-T16b: asks to confirm, then cancels the whole series...` fixa essa frase com `kept: 1`.
- Deveria: a mensagem só afirmar o que a resposta garante. `kept` sozinho não diz quais ficaram (conta também concluídas, passadas e fora do período). Correção sem mexer no contrato: com `kept > 0`, usar um texto que não afirme o total, por exemplo "cancelamos {count} dos seus horários das {time}. Me chame para confirmar os que continuam marcados." Correção exata: a API devolver as datas canceladas (aditivo, avisar o orquestrador antes) e a mensagem listá-las, como já faz `appointmentSeries.whatsappMessage`.
- Teste: `kept: 1` não pode gerar a frase de cancelamento total.

**I2. "Até" digitado pela metade cancela tudo dali em diante.** `frontend/src/Domain/Schedule/AgendaSeriesCancel.vue:36-40`, `:56` e `:70`
- Está: um `<input type="date">` incompleto (`07/01/aaaa`) tem `value` vazio. O formulário é `novalidate`, `formError` trata vazio como "sem fim" e o envio sai sem `to_date`. O backend então cancela de `from_date` até o fim da série (`CancelAppointmentSeries.php:58`). O segundo toque diz só "Toque de novo para confirmar", sem o alcance, e o cancelamento é final.
- Base: comportamento padrão do campo de data em HTML, por leitura; não reproduzido no navegador. Atinge quem digita no teclado (desktop).
- Deveria: recusar data incompleta (`validity.badInput` do campo) com mensagem, e mostrar antes do segundo toque o que será cancelado ("De 24/12 em diante" ou "De 24/12 até 07/01"), também na região `aria-live`.
- Teste: campo "Até" com `badInput` não envia nada; o texto de confirmação muda com e sem "Até".

### MENOR

**M1. Foco vai para "Agendar aqui" quando o bloqueio é recusado.** `AgendaActionSheet.vue:134-142`
O `watch` do foco escolhe o primeiro `a[href]` da folha. Antes não havia link na folha de bloquear e o foco ia para o diálogo; agora, depois de "Salvar" recusado pela API, cai em "Agendar aqui", e Enter sai da tela e perde o que foi digitado. Regressão da 0007 T11. Correção: procurar só o link do WhatsApp (por `ref` ou `data-`), senão o diálogo. Os testes de foco atuais só cobrem o modo atendimento.

**M2. Trocar de cancelamento pendente não é anunciado.** `AgendaActionSheet.vue:126-129`
`confirmPrompt` tem o mesmo texto para "esta" e para a série. Ao passar de um para o outro o texto não muda e a região `aria-live` fica muda. Correção: textos diferentes ("Toque de novo para cancelar esta" / "a série"); resolve junto com a I2.

**M3. "Cancelar a série…" aparece para quem o backend recusa.** `AgendaActionSheet.vue:271-279`
A opção segue `canCancel`, que depende do dono da ocorrência (`ShowAgendaGrid.php:153`), mas a rota exige ser o barbeiro da série (`CancelAppointmentSeries.php:47`). O barbeiro que recebeu uma ocorrência reatribuída vê o botão, confirma e recebe 403 "Você não tem acesso a este agendamento", que é falso para o atendimento aberto. Nada é cancelado. Correção: campo aditivo `can_cancel_series` na grade (avisar o orquestrador) ou, no mínimo, mensagem própria para a série.

**M4. "Agendar aqui" em dia passado abre a tela sem o dia e sem explicar.** `AgendaActionSheet.vue:48-50`, `AppointmentNewView.vue:122-130`
A grade navega para dias passados e `can_block` não olha a data (`ShowAgendaGrid.php:122`). A tela descarta o dia, mas guarda a hora: a dica "Escolha os serviços para conferir" continua mesmo com serviço escolhido, porque o que falta é o dia. Correção: descartar a hora junto com a data inválida e avisar, ou não oferecer o link em dia passado.

**M5. "Hoje" pelo relógio do aparelho.** `AppointmentNewView.vue:124`
O backend usa o fuso da barbearia (`TenantClock.php:23-26`). Com o aparelho num fuso adiantado, o "hoje" da grade é descartado como passado. Já era assim na lista de dias (`nextDays`). Correção: aceitar a data da grade e deixar a API recusar a passada.

**M6. "{time} não está livre" quando só não é um horário de início.** `AppointmentNewView.vue:107-112`, `useAgendaGridLayout.ts:7`
A grade anda de 30 em 30 min, mas os horários livres seguem `slot_interval_minutes` desde a abertura (`AvailableTimes.php:112`; opções 15, 30, 45 e 60). Com intervalo de 60, tocar 09:30 livre diz que não está livre. Correção: texto neutro, por exemplo "{time} não está entre os horários disponíveis".

**M7. Período de ocorrência passada começa no passado.** `AgendaSeriesCancel.vue:27`
Numa ocorrência antiga ainda confirmada, "De" vem com aquele dia e o cancelamento inclui atendimentos já ocorridos e não concluídos. O backend permite (`test_past_range_is_allowed`). Correção: se o dia for passado, avisar no texto de confirmação da I2.

**M8. Segundo cancelamento apaga o aviso do primeiro.** `agendaGrid.store.ts:127`
O resultado é guardado por atendimento e substituído. Cancelar um período e depois repetir (0 cancelados) faz sumir "Avisar no WhatsApp", mesmo sem o cliente ter sido avisado. Correção: não substituir um resultado com cancelados por um com zero.

**M9. Lacunas de teste.**
- `agendaGrid.store.test.ts:515-538`: prova a resposta atrasada, mas não que `clear()` apaga um resultado já guardado (`agendaGrid.store.ts:170`); remover essa linha não quebraria teste.
- `agendaGrid.store.ts:128`: o ramo com carga em andamento (`load(requestedDate)`) não tem teste.
- "Cancelar esta" numa ocorrência de série não tem teste até o `POST /schedule/requests/{id}/cancel`.

## Pontos pedidos, conferidos

- **Troca de unidade ou saída:** a resposta atrasada é descartada por `clears` (`agendaGrid.store.ts:88-97`) e `clear()` é chamado nos dois casos (`organization.store.ts:116`, `App.vue:89`). Sem achado.
- **Dois toques:** o primeiro não envia nada; mudar escolha ou data desfaz a confirmação (`AgendaSeriesCancel.vue:60`); só um cancelamento fica pendente. "Tudo a partir de hoje" vai sem data, então quem decide "hoje" é o servidor, no fuso da barbearia.
- **Dona e barbeiro:** a dona cancela qualquer série da unidade. Colega com agenda da unidade visível não vê a opção (`can_cancel` falso). A exceção é a M3.
- **Query inválida:** data inexistente, texto, dia passado, profissional desconhecido e hora fora do formato são ignorados, com teste.
- **B-0004:** continua aberto. A T16 só acrescenta à lista o dia vindo da grade (`AppointmentNewView.vue:53-54`); pela tela, sem a grade, a janela pública ainda limita.
- **Teste removido:** correto. Ele exigia que a folha não oferecesse a série, o contrário do AC88. O caso sem série está em `AC-T16b: has no series option when the user $why`.
- **i18n, fronteiras, segredos:** textos novos em `pt-BR.ts`; chamadas dentro de `Domain/Schedule`; nada sensível no diff. `AgendaEvent` e `AgendaGrid` só ganharam `tag` opcional.

## Smoke para o dono (atualizado no ciclo 1)

1. Agenda, tocar um horário livre, "Agendar aqui": profissional e dia vêm marcados; ao escolher o serviço, a hora é marcada.
2. Repetir com um dia além da janela do link público: o dia aparece no fim da lista, com o mês por extenso.
3. Ir para um dia passado e tocar um horário livre: só "Salvar" (bloquear), sem "Agendar aqui".
4. Criar um encaixe: a grade mostra "Encaixe" no celular e no desktop.
5. Abrir uma ocorrência de série, "Cancelar a série…", "Um período" com "De" e "Até": depois do primeiro toque aparece "Vai cancelar a série: de ... até ..."; só esse intervalo é cancelado.
6. No computador, digitar só o dia e o mês em "Até" e tocar em "Cancelar os horários": aparece "Data incompleta. Complete ou apague." e nada é cancelado.
7. Passar uma ocorrência da série a outro barbeiro, entrar como o barbeiro original e cancelar a série: a mensagem do WhatsApp diz quantos foram cancelados, sem dizer que foram todos.

## Veredito do ciclo 0

**CORRIGIR**: I1 e I2 antes do commit. M1 e M2 são pequenas e mexem nas mesmas linhas; convém irem junto. As demais podem ir para a T17 ou para `docs/planos/bugs/README.md`.

## Ciclo 1

Mesmo método: leitura do diff atualizado, sem rodar testes. O G3 deste ciclo está com o verificador e **não foi recebido** aqui. As linhas abaixo são as do diff atual.

### Correções

| Achado | Situação | Código | Teste |
|---|---|---|---|
| I1 | Corrigido | `appointmentMessage.ts:55-67`: com `kept > 0` usa `seriesCancelMessageSome`, que diz só a quantidade; `AgendaActionSheet.vue:159` passa `cancelled` e `kept` | `AgendaActionSheet.test.ts:504-506` (`kept: 1`) e `:548` (`kept: 0`) |
| I2 | Corrigido | `AgendaSeriesCancel.vue:64-68` recusa `badInput` nos dois toques; `:52-58`, `:70` e `:99` mostram o alcance | `AgendaActionSheet.test.ts:561` e `:580-599` (três alcances) |
| M1 | Corrigido | `AgendaActionSheet.vue:143-145` procura `[data-notify]`, senão o diálogo; o atributo está em `:289` | `AgendaActionSheet.test.ts:393` |
| M2 | Corrigido | `AgendaActionSheet.vue:129-134`: textos diferentes para "esta" e para a série | `AgendaActionSheet.test.ts:601` |
| M4 | Corrigido pela grade | `AgendaActionSheet.vue:49-52` esconde o link antes do "hoje" da unidade, que vem da API (`agendaGrid.store.ts`, `today`, gravado quando a carga não pede data e zerado no `clear`) | `AgendaGridView.test.ts › M4: offers "Agendar aqui" from the unit's today on, not on a past day` |

O teste de `badInput` simula o que o navegador informa, porque o jsdom não reproduz a digitação parcial. O passo 6 do smoke é a prova real.

### ACs

AC88 ✅, AC-T16a ✅, AC-T16b ✅, com os mesmos testes do ciclo 0. **3 ✅ / 0 ❌**, com a confirmação de que passam a cargo do G3. No AC88, esconder "Agendar aqui" em dia passado não contraria o texto: a API recusa data anterior a hoje (D7).

### Alcance mostrado x enviado

Coincidem. O texto e o envio saem das mesmas `scope`, `from` e `to`, e qualquer mudança entre os toques zera a confirmação (`AgendaSeriesCancel.vue:78-81`). Uma data meio digitada, que não muda o valor, é barrada na nova checagem do segundo toque. "Tudo a partir de hoje" segue sem data. O alcance diz o período pedido; o que o barbeiro não pode cancelar aparece depois, em "Mantidos".

### Achados novos

CRITICAL: nenhum. IMPORTANTE: nenhum.

**N1 (MENOR). O texto com `kept > 0` supõe que ainda há horário marcado.** `frontend/src/i18n/pt-BR.ts`, `seriesCancelMessageSome`
`kept` conta também as concluídas (`CancelAppointmentSeries.php:68-72`). Quando a dona cancela uma série que já começou, caso comum, não sobra nenhum horário futuro, mas o cliente lê "Me chame para confirmar os que continuam marcados". Ele também não fica sabendo o período. Erra para o lado seguro: gera uma pergunta, não uma falta. Correção curta: frase condicional, por exemplo "Me chame se quiser conferir se ficou algum marcado." Correção exata: a API devolver as datas canceladas.

### Seguem abertos (MENOR)

M3, M5, M6, M8 e M9, sem mudança. M7 foi atenuado: a data inicial agora aparece antes do segundo toque. Resto da M4: um endereço com data passada e hora ainda guarda a hora (`AppointmentNewView.vue:124-130`); a grade não gera mais esse endereço, salvo no caso de fuso da M5. Destino sugerido: T17 ou `docs/planos/bugs/README.md`.

### Veredito

**APROVADA** na revisão de código. O fechamento da tarefa depende do G3 deste ciclo passar.
