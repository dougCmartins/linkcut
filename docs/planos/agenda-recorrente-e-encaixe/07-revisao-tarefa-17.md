# Revisão da T17 (0011): acabamento e acessibilidade

Escopo: diff não commitado sobre `05a4d6a` (14 arquivos alterados e o novo `UpcomingAppointmentCard.test.ts`).

**Veredito atual: ver "## Ciclo 1" no fim.** As linhas citadas até lá são as do ciclo 0.

Como foi feita: leitura do diff, dos componentes usados e do backend, mais o cálculo de contraste a partir de `frontend/src/styles/core.css`. **Nenhum teste foi executado e nenhuma mutação foi feita nesta revisão.** O G3 (typecheck 0; 130 arquivos, 1052 testes, 0 falhas; build 0) é a saída recebida. "O teste falharia sem o código" é conclusão de leitura.

Caminhos sem prefixo são de `frontend/src/`.

## ACs

| AC | Status | Prova |
|---|---|---|
| AC87 | ❌ | **Falta:** alvos de 44 px (I1). **Provado:** rótulos em `AppointmentNewView.test.ts › AC87: every field is found by its label` (285) e `› AC87: fields by label, the API error by role="alert", day and time spelled out in the result` (298); `AppointmentSeriesForm.test.ts › AC87: ...` (71); `StaffHourOverridesSection.test.ts › AC87: ...` (88). Os três conferem também o erro por `role="alert"`. O dia por extenso no resultado está no teste da linha 298. O foco visível real fica para o smoke. |
| AC86 | ✅ | G3 recebido. Textos novos só em `i18n/pt-BR.ts:952,999-1000,1055`; os `.vue` do diff usam `t(...)`. A busca por texto solto cobriu os `.vue` desta tarefa, não os do módulo inteiro. |
| AC-T17a | ✅ | Medição abaixo: mínimo de 12,23:1 no selo e de 4,67:1 no aviso, nas 12 combinações. |

**Contagem: 2 ✅ / 1 ❌.**

### Contraste (AC-T17a)

- Selo "Encaixe" dos cartões: `ink` sobre `raised` (`Dashboard/UpcomingAppointmentCard.vue:44`, `Dashboard/TodayAgendaCard.vue:60`).
- Aviso do encaixe: `muted` sobre `page` (`Domain/Schedule/AppointmentNewView.vue:273`).
- Rótulo do interruptor: `ink` sobre `page` (`AppointmentNewView.vue:272`).

| Tema | Modo | Selo | Aviso | Rótulo do interruptor |
|---|---|---|---|---|
| default | escuro | 13,96 | 7,68 | 17,67 |
| default | claro | 16,61 | 4,77 | 16,60 |
| classic | escuro | 12,23 | 7,59 | 16,03 |
| classic | claro | 13,91 | 4,99 | 14,93 |
| ocean | escuro | 12,91 | 7,47 | 16,82 |
| ocean | claro | 14,81 | **4,67** | 15,85 |
| forest | escuro | 12,89 | 8,10 | 16,77 |
| forest | claro | 13,99 | 4,85 | 15,15 |
| wine | escuro | 14,25 | 7,51 | 17,09 |
| wine | claro | 14,61 | 5,15 | 16,10 |
| minimal | escuro | 14,20 | 7,45 | 17,57 |
| minimal | claro | 16,57 | 5,11 | 18,09 |

Na grade, o rótulo herda a cor do evento (`components/ui/AgendaEvent.vue:50,59`). No cancelado é `muted` sobre `surface` (`Domain/Schedule/agendaStatusStyle.ts:26`), com mínimo de 5,18 (ocean claro). Nos demais é `ink` sobre `accent` ou `success` a 15%: estimativa à mão, bem acima de 4,5, não calculada nos 12 temas.

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE

**I1. Interruptores e opções da tela nova têm menos de 44 px.**
- Está: `components/ui/ToggleSwitch.vue:22` usa `h-7` (28 px), e só o botão recebe o toque, não o rótulo. `components/ui/ChoiceChips.vue:21` usa `h-10` (40 px). Na tela nova são "Encaixe" (`AppointmentNewView.vue:272`), "Repetir" e "Frequência" (`AppointmentSeriesForm.vue:58,61`). Os interruptores também aparecem em `StaffHourOverridesSection.vue:111,117`, e as opções em `AgendaSeriesCancel.vue:92`.
- Deveria: 44 px, pelo AC87 literal. O passo de 44 px do G8 falha com o código atual; não depende do celular do dono.
- A T17 proíbe tocar no DS (`03-tarefas.md`, "Não tocar"), então o executor não podia resolver sozinho. Saídas:
  1. parecer do DS para aumentar a área de toque dos dois componentes sem mudar o desenho (`WeekdayChips` já usa `min-h-11`); ou
  2. o dono registrar a exceção ao AC87 para esses dois componentes.

### MENOR

**1. O teste da M4 passa mesmo sem a correção.** `Domain/Schedule/__tests__/AppointmentNewView.test.ts:690`
- Está: o teste escolhe um dia antes de conferir, e `pickDay` já zera `askedTime` (`AppointmentNewView.vue:99`). As duas asserções valem com ou sem a mudança de `AppointmentNewView.vue:133`.
- Deveria: conferir, antes de escolher o dia, que "Horário da agenda: 09:30..." não aparece. Regra: teste tem que provar o comportamento (`05-testing.md`).

**2. Uma busca descartada pode apagar o erro de outra ação.** `AppointmentNewView.vue:183`
- Está: `store.error` é compartilhado com o envio e a busca de cliente (`appointmentNew.store.ts:44,63`). Se a dona liga "Encaixe" com a busca de horários pendente, envia e a API recusa, a resposta atrasada da busca zera essa recusa e a tela fica sem mensagem. Caso raro, por leitura.
- Deveria: apagar só o erro que veio da própria busca.

**3. O motivo de "Repetir" bloqueado fica pouco legível.** `AppointmentSeriesForm.vue:57,59`
- Está: "Não dá para repetir um encaixe." é `muted` dentro de um grupo com `opacity-60`. Estimativa à mão: cerca de 2,3:1 no default claro e 3,4:1 no default escuro. Li "aviso do encaixe" do AC-T17a como o aviso fixo (`02-spec.md:227`), por isso não reprova o AC.
- Deveria: aplicar a opacidade só ao interruptor, não ao texto que explica o bloqueio.

**4. O registro da tarefa está incompleto.** `03-tarefas.md`, seção T17 (AC86 e AC-T17a)
- Está: a tarefa pede no relatório a busca de texto solto em todo o módulo e a medição por tema. Não há `06-gates-tarefa-17.md` na pasta.
- Deveria: criar o arquivo com as duas saídas; a tabela acima serve para a segunda.

## Textos novos

- **Recusa da série** (`i18n/pt-BR.ts:1055`), "Só a dona ou o barbeiro da série pode cancelar a série.": bate com o backend. `CancelAppointmentSeries.php:47` chama `authorFor` com o barbeiro da série, e `PanelBooking.php:47-53` aceita a dona ou esse barbeiro. A troca só vale para `cancelSeries` com `BOOKING_FORBIDDEN` (`agendaGrid.store.ts:32-37`).
- **Horário indisponível** (`:952`): neutro, correto também quando a hora só não é um início válido.
- **WhatsApp parcial** (`:999-1000`): não afirma mais que sobrou horário marcado; coerente com `kept`, que conta concluídas (`CancelAppointmentSeries.php:68-72`).

## Achados herdados

| Achado | Situação | Destino |
|---|---|---|
| T7 A | Fechado, com teste (`AppointmentNewView.test.ts:445`) | |
| T7 B | Fechado, com teste (`:474`); efeito colateral no MENOR 2 | |
| T7 2 | Fechado: o teste segura a API falsa (`:357`) | |
| M3 | Atenuado: a mensagem está certa, mas o barbeiro com ocorrência reatribuída ainda vê a opção e recebe 403 | **Quadro, baixa**: exige `can_cancel_series` na API |
| Resto da M4 | Fechado no código (`AppointmentNewView.vue:133`); teste não prova (MENOR 1) | Corrigir aqui |
| M5 | Fechado no caminho da grade, com teste (`:704`). Aberto quando a tela abre sem passar pela grade: `nextDays` e o "hoje" usam o aparelho (`AppointmentNewView.vue:54,127`) | **Quadro, baixa** |
| M6 | Fechado pelo texto neutro | |
| M8 | Fechado, com teste (`AgendaActionSheet.test.ts:665`). Dois cancelamentos parciais com resultado ainda guardam só o último aviso (`agendaGrid.store.ts:137`) | Não precisa ir ao quadro |
| M9 | Fechado: `agendaGrid.store.test.ts:493,509` e `AgendaActionSheet.test.ts:684` | |
| N1 | Fechado pelo texto condicional | |
| T8 (selo nos próximos) | Fechado, com teste (`UpcomingAppointmentCard.test.ts`) | |
| T15 (espaço) | Fechado (`ScheduleSettingsTab.vue:61`) | |
| T9 MENOR 3 (consultas da série dentro do lock) | Aberto: backend fora da T17; sem caso de série em `backend/tests/Feature/QueryBudgetTest.php` | **Quadro, baixa** |

Outro candidato ao quadro ou ao parecer do DS, anterior a esta tarefa: o erro em `danger` fica abaixo de 4,5:1 nos temas claros. Sobre `raised` vai de 3,70 a 4,05 (`StaffHourOverridesSection.vue:124`); sobre `page`, de 4,04 a 4,37.

## Smoke G8 para o dono (atualizado no ciclo 1)

Fazer em 375 px e no desktop. Anotar ok ou falha por passo. Usar uma unidade de teste: os passos criam e cancelam agendamentos.

### Corte 1: avulso e encaixe

Dona:
1. Painel, "Novo agendamento". Escolher profissional, serviço e dia: aparecem os horários livres.
2. Agendar com um cliente de teste: o resultado traz o dia por extenso e a hora. "Avisar no WhatsApp" abre com a mesma data.
3. Ligar "Encaixe": aparece "Ignora choque de horário e jornada." e o campo de hora. Agendar numa hora ocupada: é aceito.
4. O selo "Encaixe" aparece na grade e no cartão de hoje. Repetir com um dia futuro: aparece também em próximos.
5. Na grade, tocar um horário livre, "Agendar aqui": profissional e dia vêm marcados; ao escolher o serviço, a hora é marcada se estiver disponível.

Barbeiro:
6. "Novo agendamento": o próprio nome vem fixo e não há "Encaixe". Sem permissão de ver preços, nenhum valor aparece.

### Corte 2: série

Dona:
7. Ligar "Repetir", "Toda semana", 4 agendamentos, com uma das datas já ocupada: o resultado lista as marcadas e a pulada com o motivo.
8. Digitar 13 na quantidade: aparece o erro e "Agendar" fica desligado.
9. Ligar "Encaixe": "Repetir" fica apagado e bloqueado, e a explicação embaixo continua legível.
10. Na grade, abrir uma ocorrência e tocar "Cancelar esta" duas vezes: só ela é cancelada.
11. Em outra ocorrência, "Cancelar a série…", "Um período", com "De" e "Até": o alcance aparece antes do segundo toque e só ele é cancelado.
12. No computador, digitar só dia e mês em "Até": aparece "Data incompleta. Complete ou apague." e nada é cancelado.

Barbeiro:
13. Criar e cancelar uma série própria: funciona.
14. A dona passa uma ocorrência dessa série a outro barbeiro. Esse outro tenta cancelar a série: aparece "Só a dona ou o barbeiro da série pode cancelar a série."

### Corte 3: horário por período e intervalo

Dona:
15. Equipe, agenda de um barbeiro, "Horário por período": criar um período com horário diferente. Os horários do link público e do painel seguem o período.
16. Criar um período fechado sobre um dia com agendamento: aparece o aviso de conflito.
17. Remover o período: volta a jornada semanal.
18. Configurações, Agenda, intervalo de 30 min com um serviço de 45 min: o aviso cita o serviço. Trocar o intervalo sem salvar: o aviso some.

Barbeiro:
19. "Horário por período" não aparece para ele.

### Acessibilidade, em cada corte

20. Em 375 px, a página não rola para os lados.
21. No celular, tocar logo acima e logo abaixo de "Encaixe", "Repetir" e dos interruptores do período: cada toque alterna o interruptor. As opções de "Frequência" têm altura de botão.
22. No desktop, percorrer com Tab: o foco é visível em todos os controles, inclusive dias e horários.
23. Com leitor de tela: os campos dizem o rótulo, os erros são lidos ao aparecer e o dia é lido com o mês.
24. Em 375 px, conferir as opções que ficaram 4 px mais altas: período do Histórico, modo claro/escuro em Aparência, intervalo e janela em Configurações, Agenda. Nada cortado nem encavalado.
25. Equipe, permissões de um barbeiro: tocar em cima de cada um dos dois últimos interruptores (agenda da unidade e bloqueios) muda só o tocado. No vão entre os dois, ver o N1 do ciclo 1.

## Veredito do ciclo 0

**CORRIGIR**: a I1 deixa o AC87 sem cumprir e precisa de parecer do DS ou de exceção registrada pelo dono. O resto do código está pronto; os MENOR 1 a 3 são pequenos e convém irem junto.

## Ciclo 1

Escopo: as correções da I1 e dos MENOR 1 a 3, com `ToggleSwitch`, `ChoiceChips` e seus testes, autorizados por `docs/planos/design-system/parecer-alvo-toque-44px.md`. Só leitura: nenhum teste executado. O G3 deste ciclo está com outro agente e **não foi recebido** aqui. As linhas abaixo são as do diff atual.

### Correções

| Achado | Situação | Código | Teste |
|---|---|---|---|
| I1 | Resolvido | `components/ui/ToggleSwitch.vue:22`: área invisível de 8 px acima e abaixo do botão (28 + 16 = 44 px; largura 48 px), sem mudar o desenho. `components/ui/ChoiceChips.vue:21`: `h-11` (44 px) | `ToggleSwitch.test.ts:40`; `ChoiceChips.test.ts:25`. Conferem classes, porque o jsdom não mede layout; o toque real é o passo 21 do smoke |
| MENOR 1 | Resolvido | `AppointmentNewView.vue:133` (sem mudança) | `AppointmentNewView.test.ts:718` não escolhe mais o dia. Sem a correção, a dica "Horário da agenda: 09:30" apareceria e o teste falharia |
| MENOR 2 | Resolvido | `appointmentNew.store.ts:27,33`: a busca descartada não grava erro, em vez de zerar o que houver; `AppointmentNewView.vue:179` informa se ela foi descartada | `AppointmentNewView.test.ts:497`, com a busca atrasada terminando em sucesso e em erro. A T7 B segue coberta (`:474`) |
| MENOR 3 | Resolvido | `AppointmentSeriesForm.vue:57-60`: só o interruptor fica com `opacity-60`; o texto volta a `muted` sobre `page` (mínimo de 4,67:1) | `AppointmentSeriesForm.test.ts:89` |
| MENOR 4 | Aberto | `06-gates-tarefa-17.md` fica com o orquestrador, no fechamento | |

### ACs

| AC | Status | Prova |
|---|---|---|
| AC87 | ✅ | Os testes do ciclo 0 mais os de 44 px acima. Na tela nova não há disputa de toque: "Encaixe" e "Repetir" estão em blocos separados por 24 px (`gap-6`) e precisam de 16 |
| AC86 | ✅ | Nenhum texto novo neste ciclo; depende do G3 deste ciclo |
| AC-T17a | ✅ | Cores e tokens sem mudança; vale a medição do ciclo 0 |

**Contagem: 3 ✅ / 0 ❌.**

### Efeito nos outros consumidores

- **ChoiceChips:** cada linha cresce 4 px nas seis chamadas. Nenhum contêiner com altura fixa nos trechos lidos.
- **ToggleSwitch:** o desenho não muda. Dois interruptores a menos de 16 px um do outro disputam o toque, o que ocorre em `Domain/Settings/ServiceStaffPicker.vue:101` e `Domain/Team/TeamView.vue:302` (12 px).

### Achados novos

CRITICAL: nenhum. IMPORTANTE: nenhum.

**N1 (MENOR). No vão entre dois interruptores vizinhos, o toque pode acionar o de baixo.** `Domain/Team/TeamView.vue:302` (interruptores em `:315` e `:320`) e `Domain/Settings/ServiceStaffPicker.vue:101`
- Está: com vão de 12 px, as duas áreas se cruzam em 4 px, no meio do vão, e o de baixo ganha por ser desenhado depois. Um toque de 4 a 6 px abaixo do interruptor de cima fica mais perto dele e aciona o de baixo. Antes, o vão não fazia nada.
- O toque sobre o interruptor nunca cai no vizinho: a área do outro termina a 4 px dele. Com rótulo em duas linhas, o vão real aumenta e o cruzamento diminui ou some.
- Efeito: em `TeamView` a permissão é gravada na hora (`TeamView.vue:155-158`), então a dona pode ligar "bloqueios" querendo "agenda da unidade". O estado muda à vista e se desfaz com outro toque. Em `ServiceStaffPicker` só vale depois de "Salvar".
- Deveria: 16 px de vão, como recomenda o parecer do DS (A3): `space-y-4` em `TeamView.vue:302` e `gap-4` em `ServiceStaffPicker.vue:101`. São duas classes. O ideal é ir junto com esta mudança, que é a causa; se não for, registrar no quadro de bugs (baixa).

### Achados herdados

Sem mudança: M3, M5 fora da grade e MENOR 3 da T9 seguem abertos, para o quadro (baixa). O resto da M4 está fechado, agora com teste que prova.

### Veredito

**APROVADA** na revisão de código. O fechamento da tarefa depende do G3 deste ciclo passar e do `06-gates-tarefa-17.md`; o smoke G8 fica com o dono.
