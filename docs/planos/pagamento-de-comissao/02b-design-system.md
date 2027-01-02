# Pagamento de comissão: passe do design system (estender > criar)
Data: 2027-01-02. Caminhos relativos a `frontend/src` (F) salvo indicação. Só leitura de código; nada foi executado nem medido em navegador; nenhum valor novo de token proposto. A spec (`02-spec.md`) não foi alterada: divergências na seção "Divergências".
Referências: `.claude/skills/linkcut-evoluir-design-system/references/base-ds.md`, `checklist-ds.md`. Modelo de formato: `../caixa-diario/02b-design-system.md`.

## Resumo
**Os componentes existentes cobrem as telas. Nenhum componente novo em `components/ui`** (a D25 se confirma). Há uma extensão de componente existente, só na Fase C: `ChoiceChips` não aceita opção desabilitada (`components/ui/ChoiceChips.vue:2-7,16-30`).

Achados: **0 bloqueantes, 7 importantes, 7 menores** (seção "Achados").

## Componentes em `components/ui` (F)
`AgendaEvent.vue`, `AgendaGrid.vue`, `AuthCardLayout.vue`, `AuthHeading.vue`, `AuthSplitLayout.vue`, `AuthSwitch.vue`, `AvatarImage.vue`, `BaseButton.vue` (+ `buttonSkin.ts`), `BaseCard.vue`, `BaseSheet.vue`, `BaseTabs.vue`, `ChoiceChips.vue`, `HorizontalScroller.vue`, `ImageUploader.vue`, `InfoTooltip.vue`, `MetricCard.vue`, `OtpInput.vue`, `PaletteToggle.vue`, `ProfileLinkIcon.vue`, `SelectField.vue`, `ShareButton.vue`, `ShareSheet.vue`, `SmartImage.vue`, `SocialIcon.vue`, `SocialLinks.vue`, `TextArea.vue`, `TextField.vue`, `ToggleSwitch.vue`, `UndoToast.vue`, `WeekdayChips.vue`.

Não há componente de tabela, lista, linha, selo, confirmação, aviso, vazio nem carregando.

## Afirmações da spec, conferidas
| # | Afirmação | Veredito | Evidência |
|---|---|---|---|
| 1 | `BaseTabs` aguenta a aba nova e o barbeiro com duas | **Certa, com ajustes na tela** | API: `tabs: {id,label,hasBadge?}[]`, `idPrefix`, `label`, `v-model` string (`components/ui/BaseTabs.vue:4-12`); teclado (`:22-34`); rola na horizontal (`:38-45`, `HorizontalScroller.vue:112`). Hoje é `v-if="isOwner"` (`Domain/Finance/Commission/CommissionView.vue:68`). Ver I1, I2, M3 |
| 2 | `MetricCard tone="accent"`; `TextField type="date"` e `inputmode="decimal"` | **Certa** | `MetricCard.vue:2`; `TextField.vue:9,12`. Não passar `hint` ao `MetricCard`: desenha seta de link (`:18-23`) |
| 3 | Lista em `ul` com `divide-y` porque não há tabela | **Certa quanto à tabela; o padrão escolhido não é o melhor** | `CashSessionView.vue:191` lista linhas que não são link. Lista de registros navegáveis com estado já existe em `Domain/Cashier/CashierHistoryView.vue:216-244`. Ver I3 |
| 4 | "Não há selo"; "Desfeito" em texto como o "Fechado" | **Errada em parte** | Não há componente, mas há selo inline: `CashierHistoryView.vue:224` (Aberto/Fechado), `Domain/Client/ClientAppointmentCard.vue:77`, `Dashboard/TodayAgendaCard.vue:62`, `Dashboard/UpcomingAppointmentCard.vue:44`. O "Fechado" é mesmo texto (`CommissionReportPanel.vue:128`). Ver I3 |
| 5 | Confirmação inline de dois botões, sem `window.confirm` | **Certa quanto a existir; não há um padrão único** | Ver I4 |
| 6a | `ToggleSwitch` por linha, com rótulo acessível | **Certa** | `ToggleSwitch.vue:5,18-20` (`label`, `hideLabel`); uso em linha: `CommissionAdjustmentsPanel.vue:185-190`. Alvo de 44 px (`:22`) |
| 6b | `ChoiceChips` com `label` | **Certa** | `ChoiceChips.vue:7,13-14` (obrigatório, visível e no `aria-label`) |
| 6c | `ChoiceChips` com opção desabilitada | **Errada** | `ChoiceOption` só tem `value` e `label` (`ChoiceChips.vue:2-5`); o botão não recebe `disabled` (`:16-30`). Ver I5 |
| 7 | Valor com sinal `+`/`−`, `<dl>`/`ul`, `utils/currency.ts` | **Certa** | `formatBRL` (`utils/currency.ts:4-6`); sinal composto na tela, como `CashMovementRow.vue:13,45`; `<dl>` em `CashSessionView.vue:166-171`. Ver M4 |
| 8 | `pb-28` para o menu flutuante, 375 px | **Valor é o vizinho; a justificativa está errada** | O menu já reserva o espaço (`Dashboard/PanelNav.vue:63-64`, montado em `App.vue:139`). Ver M2 |

## Por elemento de tela

### Aba "Pagamentos" (dentro de `CommissionView`)
| Elemento | Usar / copiar | Referência |
|---|---|---|
| Contêiner | o da tela (`max-w-lg px-4 py-6`); o painel é `<section class="space-y-4">`, sem `<main>` nem `pb-28` próprios | `CommissionView.vue:56`; `CommissionReportPanel.vue:84` |
| Aviso de escopo (`payouts.intro`) | `<p class="text-sm text-muted">` | `CommissionAdjustmentsPanel.vue:152` |
| Profissional | `SelectField v-model :label :options :placeholder` | `SelectField.vue:8-11`; opções como `CommissionReportPanel.vue:30-33`, sem "Todos" |
| De, Até | `grid grid-cols-2 gap-3` com 2 x `TextField type="date"` | `CommissionReportPanel.vue:88-91` |
| Caixas | `BaseCard class="grid gap-3 p-4"` | `Domain/Sales/TabView.vue:208`. Ver M7 |
| Botões principais | `BaseButton size="lg" block` | `BaseButton.vue:43-45` |
| Total | `MetricCard tone="accent"` | `CashSessionView.vue:163` |
| Comissões anteriores (aviso) | `rounded-card bg-raised px-4 py-3 text-sm text-ink ring-1 ring-line`, `role="status"` | `CashierView.vue:229-231` |
| Observação | `TextField :maxlength="120"` | `CashierCloseForm.vue:142` |
| Confirmação | grupo que substitui o botão (I4) | `CashierCloseForm.vue:145-155` |
| Carregando | esqueleto + `role="status"` + `sr-only` | `CashSessionView.vue:156-159` |
| Erro de carga | caixa `bg-danger/10` + "Tentar de novo" | `CashSessionView.vue:151-154` |
| Erro de ação | `role="alert"` | `CommissionReportPanel.vue:85` |
| Vazio | `rounded-card bg-surface px-4 py-8 text-center text-sm text-muted ring-1 ring-line` | `CashSessionView.vue:196` |
| Lista | `<ul class="grid gap-3">` de `RouterLink` em cartão, com selo (I3) | `CashierHistoryView.vue:216-242` |
| "Carregar mais" | botão + "Carregando" + falha | `CashierHistoryView.vue:253-258` |

### Recibo (`CommissionPayoutView`)
| Elemento | Usar / copiar | Referência |
|---|---|---|
| Contêiner e voltar | `<main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">` + botão redondo de 44 px com `aria-label` | `CashSessionView.vue:126-136` |
| Linhas | `<ul class="divide-y divide-line ...">`; rótulo e data à esquerda (`min-w-0`), valor com sinal em `text-ink tabular-nums shrink-0` | `CashSessionView.vue:203-210` |
| Totais | `<dl>` | `CashSessionView.vue:166-171` |
| Desfazer | gatilho `BaseButton variant="danger" size="lg" block`, trocado pelo grupo de confirmação | `CashSessionView.vue:79-90,175-186`; variante em `BaseButton.vue:37` |
| Desfeito | aviso `role="status"` como o da aba | `CashierView.vue:229-231` |

### Relatório
"Pago em {data}" como `<p class="text-xs text-muted">` ao lado do "Fechado" (`CommissionReportPanel.vue:126-129`). "A pagar" e "Já pago" abaixo do total (`:103-105`), em texto ou `<dl>`.

### Fases B e C
| Elemento | Usar / copiar | Referência |
|---|---|---|
| Vale ou avulso na prévia | linha com o texto visível + `ToggleSwitch hide-label`, `:label="payouts.includeLabel"` | `CommissionAdjustmentsPanel.vue:176-190` |
| Total que muda | `MetricCard`; anunciar o novo total em região `aria-live="polite"` (o cartão não anuncia) | `CashierCloseForm.vue:133` |
| Total negativo | texto em `text-ink` na caixa de aviso; botão `:disabled` | `BaseButton.vue:61` |
| Tipo do avulso | `ChoiceChips` com `label` | `CashMovementSheet.vue:147` |
| "Remover" avulso | botão de ícone `size-11` + grupo de dois botões | `CashMovementRow.vue:46-63` |
| Origem (C) | `ChoiceChips` com opção desabilitada (I5) + texto `cashierClosedHint` | |

## Lacunas reais (nenhuma pede componente novo)
| Lacuna | Solução |
|---|---|
| `ChoiceChips` sem opção desabilitada | `disabled?: boolean` em `ChoiceOption` (I5) |
| Sem tabela, selo, confirmação, aviso, vazio, carregando | padrões inline acima. Componentizar é rodada própria do DS |
| `TextField`, `SelectField`, `ToggleSwitch` sem `disabled` | travar no envio pelo botão; ver M5 |
| Sem token de aviso | `raised` + `line` + texto. Token novo: decisão do desenvolvedor |

## Tokens
- Definidos em `styles/core.css`: nomes e sombras/raio em `:51-69`, modos em `:73-103`, paletas em `:107-238`, forma do botão em `:246-259`.
- A seção 6 não pede cor, espaço ou tipografia fora deles. `pb-28` é da escala padrão do Tailwind, já em uso (`CashierView.vue:199`).
- Valores com sinal em `text-ink` (spec `:236`): correto; não usar `text-success`/`text-danger` em valor.

## Acessibilidade
- Foco: `BaseButton`, `BaseTabs`, `ChoiceChips`, `ToggleSwitch` têm `focus-visible`. Links em cartão precisam das classes de `CashierHistoryView.vue:220`.
- Depois de "Registrar pagamento" o grupo de confirmação some: levar o foco a um alvo estável (`CashierCloseForm.vue:68-71,103`). Depois de "Desfazer", idem.
- Cor nunca é a única pista: rótulo de texto e sinal.
- Contraste: o rótulo do `MetricCard` accent usa `opacity-75` (`MetricCard.vue:13`); pendência já registrada em `../caixa-diario/02b-design-system.md` (M3). Não medido aqui.
- Leitor de tela e aparelho real: não verificado.

## 375 px
- Abas da dona: ver M3.
- Datas em 2 colunas: mesmo arranjo do relatório (`CommissionReportPanel.vue:88-91`).
- Linhas: `min-w-0` + `break-words` no texto, `shrink-0 tabular-nums` no valor (`CashSessionView.vue:204-209`).
- Nada medido em navegador (smoke G8).

## Achados
| # | Sev. | Onde | Está | Deveria (padrão existente) | Consumidores (grep) |
|---|---|---|---|---|---|
| I1 | importante | `Domain/Finance/Commission/CommissionView.vue:68,75-86` | `BaseTabs` só para a dona; o corpo cai em `v-else` = relatório. Só acrescentar a aba mostraria o relatório ao barbeiro em "Pagamentos" | Abas quando `tabs.length > 1` (dentro do ramo `canSeeReport`, `:66-67`); ramo explícito `activeTab === 'payouts'` antes do `v-else`; incluir a aba também na lista do barbeiro (`:40`) | `CommissionView` é a rota `/painel/comissao` |
| I2 | importante | `CommissionView.vue:31` | A aba é `ref` local. Voltar do recibo ("Ver recibo" e depois "Voltar", ou o voltar do celular) cai em "Regras" (dona) ou "Relatório" (barbeiro) | Refletir a aba na URL, como `Domain/Settings/SettingsView.vue:51` (`?aba=`); o "Voltar" do recibo aponta para a aba "Pagamentos" | idem |
| I3 | importante | spec `:235` x `CashierHistoryView.vue:216-244` | `divide-y` copiado de linhas não navegáveis; "Desfeito" em texto "porque não há selo" | Cartões `RouterLink` em `ul grid gap-3`; "Desfeito" no selo `rounded-full bg-raised px-3 py-1 text-xs font-bold text-ink ring-1 ring-line` (`:224`). No domínio de comissão a lista também já é de cartões (`CommissionReportPanel.vue:106-107`) | Selo inline: `CashierHistoryView.vue:224`, `ClientAppointmentCard.vue:77`, `TodayAgendaCard.vue:62`, `UpcomingAppointmentCard.vue:44` |
| I4 | importante | spec `:234` x telas | A spec cita só o padrão de **linha** (`CashMovementRow.vue:51-63`: gatilho continua visível, 2 colunas, `danger`). O vigente em **formulário** é outro: o grupo substitui os botões, empilhado, recebe o foco, "Desistir" devolve o foco e mudar um campo desfaz a pergunta (`CashierCloseForm.vue:73-82,101,145-155`; igual em `CashSessionView.vue:79-90,175-186`). Há ainda dois toques no mesmo botão (`Domain/Schedule/AgendaActionSheet.vue:117-133`), botões à mão de 40 px (`ClientAppointmentCard.vue:126-139`) e `window.confirm` (`TabView.vue:133`) | "Registrar pagamento": padrão do `CashierCloseForm`. "Desfazer pagamento": padrão do `CashSessionView`. "Remover" avulso: padrão do `CashMovementRow`. Mudar profissional ou período limpa a prévia e a pergunta; o envio leva `staff_id`, `from`, `to` da prévia mostrada, não dos campos | nenhum componente muda |
| I5 | importante (Fase C) | `components/ui/ChoiceChips.vue:2-5,16-30` | Sem opção desabilitada (spec `:239`, AC49) | Estender: `disabled?: boolean` em `ChoiceOption`, `:disabled` no botão, `disabled:cursor-not-allowed disabled:opacity-40` como `BaseButton.vue:61`, sem o `hover:-translate-y-0.5`; teste em `components/ui/__tests__/ChoiceChips.test.ts`. Aditivo: não muda consumidor | `CashMovementSheet.vue:147`, `CashierHistoryView.vue:185`, `HistoryPeriodFilter.vue:24`, `TabDiscountForm.vue:57`, `TabPaymentForm.vue:57,60`, `AgendaSeriesCancel.vue:92`, `AppointmentSeriesForm.vue:62`, `AppearanceSettingsTab.vue:56`, `ScheduleSettingsTab.vue:131,135` |
| I6 | importante | `Dashboard/DashboardView.vue:124-131,161-167` | É a tela da agenda "não conferida" (spec `:240,307`): "Desfazer" da conclusão traduz o erro sem dados, então `COMMISSION_PAID` sairia sem a data | Passar `paidOn` na tradução, como `TabView.vue:93-96`; incluir `DashboardView.vue` nos arquivos a editar (spec `:233`) | `undoCompletion`: só `DashboardView.vue:165` (`agenda.store.ts:88-90`) |
| I7 | importante | `Dashboard/PanelNav.vue:31` | `MORE_ROUTES` é lista fixa; sem `commission-payout`, "Mais" apaga no recibo. A spec não cita o arquivo (`:233`). Mesmo achado A3 do caixa | Acrescentar `'commission-payout'` | `PanelNav` em `App.vue:139` |
| M1 | menor | spec `:261,263` | Faltam chaves de "Carregar mais" em andamento e com falha, e de carga e falha da prévia e dos avulsos | Estados de `CashierHistoryView.vue:253-258`; acrescentar `commission.payouts.*` | `i18n/pt-BR.ts` |
| M2 | menor | spec `:241` x `PanelNav.vue:63-64` | `pb-28` não é o que livra o menu: o espaçador já faz isso. A tela de comissão usa `py-6` (`CommissionView.vue:56`) e o histórico `pb-16` (`Domain/Finance/History/HistoryView.vue:128`) | `pb-28` só no recibo (página nova, como caixa e comanda); nada no painel da aba | 0014 (`docs/decisoes/0014-menu-do-painel.md:12-13`) |
| M3 | menor | `BaseTabs.vue:42,55`; `i18n/pt-BR.ts:1637` | Com 4 abas a dona passa da largura em 375 px (**estimativa, não medida**: cerca de 460 px para 343): "Pagamentos" fica no esmaecido até rolar. A página não rola na horizontal | Aceitar (é o comportamento do componente) e conferir no G8 | `BaseTabs`: `CommissionView.vue:68`, `CashierHistoryView.vue:164`, `TabListView.vue:102`, `SettingsView.vue:150`, `TeamView.vue:222` |
| M4 | menor | `utils/currency.ts:4-6` | `formatBRL` de negativo usa o sinal do `Intl`, não o `−` das linhas; total negativo da Fase B apareceria diferente | Compor sinal + `formatBRL(valor absoluto)` em um só lugar do domínio, como `CashMovementRow.vue:13` | `formatBRL`: várias telas, sem mudança no utilitário |
| M5 | menor | `ToggleSwitch.vue:5`, `SelectField.vue:8-11`, `TextField.vue:5-17` | Sem `disabled`: durante o envio os campos seguem editáveis | Guardar o envio (`isSending`) e desabilitar os botões, como `CashierCloseForm.vue:84-87,147`. Prop nova só em rodada do DS | todos os usos dos três |
| M6 | menor | `BaseTabs.vue:53` x `CommissionView.vue:69-74` | `aria-controls` das abas inativas aponta para painel que não existe (já é assim hoje; a 4ª aba repete) | Um painel por aba, como `CashierHistoryView.vue:175-183` | `CommissionView` |
| M7 | menor | spec `:234` (`BaseCard`) x `CommissionReportPanel.vue:87` | A comissão usa caixa inline sem sombra e botões `md` (`:94-97`); `BaseCard` tem `shadow-soft` (`BaseCard.vue:9`): abas vizinhas ficam um pouco diferentes | Seguir a spec (`BaseCard`, `size="lg"`, padrão das telas de dinheiro); não retocar as outras abas aqui | não se aplica |

`base-ds.md:7-8` segue sem listar `BaseSheet`, `AgendaGrid`, `AgendaEvent` e `WeekdayChips` (já apontado no passe do caixa, M4).

## Divergências com a spec (não alterada)
| # | Spec | Correção |
|---|---|---|
| V1 | `:239`, AC49: `ChoiceChips` com opção desabilitada, como se já existisse | Extensão do componente (I5); a D25 (nenhum componente novo) continua válida |
| V2 | `:235,244`: "não há selo" | Não há componente; há padrão inline (`CashierHistoryView.vue:224`) (I3) |
| V3 | `:235`: lista no padrão de `CashSessionView.vue:191` | Padrão de lista navegável: `CashierHistoryView.vue:216-244` (I3) |
| V4 | `:234`: confirmação "como `CashMovementRow`" | Por caso (I4) |
| V5 | `:241`: `pb-28` "para o menu flutuante" | O espaçador do `PanelNav` já cobre (M2) |
| V6 | `:233`: arquivos a editar | Faltam `Dashboard/PanelNav.vue` e `Dashboard/DashboardView.vue` (I6, I7) |
| V7 | `:240,307`: tela da agenda não conferida | É `DashboardView.vue:161-167` |
| V8 | `:261-263`: textos | Ver M1 |

## O que já está bom (não mexer)
- `BaseTabs` (teclado e rolagem, `BaseTabs.vue:22-45`), `BaseButton` (`lg` 44 px, `danger`, foco, `:33-63`), `MetricCard`, `TextField`, `SelectField`, `ToggleSwitch`, `BaseCard`.
- `utils/currency.ts:4-16`: reaproveitar sem alterar.
- Padrões do caixa: confirmação com foco (`CashierCloseForm.vue:68-103`), resposta atrasada (`CashierHistoryView.vue:55-109`), carga/erro/vazio (`CashSessionView.vue:151-198`).
- Relatório atual (`CommissionReportPanel.vue:87-134`): só acrescentar linhas.

## Backlog sugerido
| Item | Sev. | Esforço | Quando |
|---|---|---|---|
| Abas do barbeiro, ramo da aba nova e aba na URL (I1, I2) | importante | P | A4 |
| Lista em cartões com selo (I3) | importante | P | A4 |
| Confirmação por caso e limpeza da prévia (I4) | importante | P | A4 e A5 |
| Data do pagamento no "Desfazer" da agenda (I6) | importante | P | A5 |
| `commission-payout` em `MORE_ROUTES` (I7) | importante | P | A5 |
| `disabled` em `ChoiceOption` + teste (I5) | importante | P | C2, antes da prévia |
| Chaves de texto que faltam (M1) | menor | P | A4, B2 |
| Sinal de negativo e painel por aba (M4, M6) | menor | P | A4, B2 |
| `disabled` nos campos e no `ToggleSwitch` (M5) | menor | P | rodada do DS |
| Atualizar `base-ds.md` | menor | P | rodada do DS |

## Decisões do desenvolvedor
Nenhuma pede token novo. Fica só a de contraste já aberta no passe do caixa.

## Não verificado
- Nada executado: testes, build, navegador (375 px, largura das 4 abas, contraste).
- `organization.store.ts` e a limpeza na saída em `App.vue` (spec `:233,242`): não são do recorte do DS.
- `CommissionRulesPanel.vue` e `CommissionSimulator.vue`: não lidos.
