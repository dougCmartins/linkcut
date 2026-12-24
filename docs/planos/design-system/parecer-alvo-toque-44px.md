# Parecer: área de toque de 44 px em ToggleSwitch e ChoiceChips

Origem: AC87 (`docs/planos/agenda-recorrente-e-encaixe/02-spec.md:175`) e achado I1 (`07-revisao-tarefa-17.md:49-54`).
Método: leitura de código. Nada foi executado; medidas calculadas pelas classes (escala padrão do Tailwind 4, `frontend/package.json:31`; nenhum `--spacing` próprio em `frontend/src/styles`). Layout real em 375 px e toque no pseudo-elemento: não verificado.
Caminhos sem prefixo são de `frontend/src/`.

## Achados

| # | Severidade | Onde | Está | Deveria | Consumidores |
|---|---|---|---|---|---|
| A1 | Importante | `components/ui/ToggleSwitch.vue:22` | botão `h-7 w-12` (48 x 28); o rótulo não recebe toque | área de 44 px, como `BaseButton.vue:42-44` | seção 1.1 |
| A2 | Importante | `components/ui/ChoiceChips.vue:21` | `h-10` (40 px) | `h-11`, como `BaseButton.vue:44` | seção 1.2 |
| A3 | Menor | `Domain/Settings/ServiceStaffPicker.vue:101`, `Domain/Team/TeamView.vue:302` | interruptores sem descrição empilhados a 12 px | 16 px (`gap-4`), para as áreas de A1 não se cruzarem | os próprios arquivos |

## 1. Consumidores e efeito no layout

### 1.1 ToggleSwitch

Com a área invisível, **nenhum muda de desenho**. A área cresce 8 px acima e 8 px abaixo do botão. Só há disputa de toque se dois botões ficarem a menos de 16 px um do outro.

| Uso | Vizinhança | Sobreposição |
|---|---|---|
| `Domain/Schedule/AppointmentNewView.vue:272` ("Encaixe") | `gap-2` até o texto de ajuda; formulário com `gap-6` (`:247`) | não (o texto não é tocável) |
| `Domain/Schedule/AppointmentSeriesForm.vue:58` ("Repetir") | fieldset `gap-3` (`:57`) | não |
| `Domain/Team/StaffHourOverridesSection.vue:111,117` | formulário `gap-3`; campos de hora entre os dois | não |
| `Domain/Team/StaffBlocksSection.vue:79` | `gap-3` até `WeekdayChips` ou o campo de data | não |
| `Domain/Settings/ServiceStaffPicker.vue:102` | lista `grid gap-3`, sem descrição | **sim, 4 px** (A3) |
| `Domain/Team/TeamView.vue:304,315,320` | `space-y-3` (`:302`); os de `:315` e `:320` são seguidos | **sim, 4 px** entre `:315` e `:320` (A3) |
| `Domain/Team/StaffServicesSection.vue:22` | lista em `SettingsCard` com `gap-4` (`Domain/Settings/SettingsCard.vue:11`) | não (16 px, encostam). Usado em `StaffAgendaView.vue:99` e `MoveStaffSheet.vue:183` |
| `Domain/Settings/WorkingHoursEditor.vue:51,74` | linhas em `p-4`, com descrição, `mt-3` | não. Usado em `ScheduleSettingsTab.vue:127`, `OnboardingView.vue:173`, `StaffHoursSection.vue:18` |
| `Domain/Catalog/ProductsPanelView.vue:201` | formulário `gap-4` | não |
| `Domain/Catalog/ProductsPanelView.vue:232` | cabeçalho do cartão `p-4`, `items-start`; ações abaixo | não |
| `Domain/Finance/Commission/CommissionAdjustmentsPanel.vue:185` (`hide-label`) | linha `p-3`; botões a `mt-2` abaixo do texto | não (cerca de 14 px até os botões) |
| `Domain/Finance/Commission/CommissionSimulator.vue:65` | `space-y-3` | não |
| `Domain/Client/ClientProfileView.vue:169` | cartão `gap-3 p-5` | não |
| `Domain/Review/ReviewsPanelView.vue:130,136` | `gap-4`, com descrição | não |
| `Domain/Notification/PushSwitch.vue:30` (em `SecuritySettingsTab.vue:147`) | `gap-3` | não |
| `Domain/Settings/AccentColorInput.vue:35` | `gap-4` | não |
| `Domain/Settings/VacationLockCard.vue:32` | `gap-4` | não |
| `Domain/Tenant/NewUnitView.vue:113` | único no `SettingsCard` | não |
| `Legal/CookieBanner.vue:60` | caixa `p-3` | não |

Não há linha de altura fixa em volta de nenhum uso acima.

### 1.2 ChoiceChips

Com `h-11`, cada linha de opções cresce 4 px (quebra em várias linhas cresce 4 px por linha). O vão `gap-2` (`ChoiceChips.vue:14`) continua, sem sobreposição.

| Uso | Contêiner |
|---|---|
| `Domain/Schedule/AppointmentSeriesForm.vue:61` ("Frequência") | fieldset `gap-3` |
| `Domain/Schedule/AgendaSeriesCancel.vue:92` | formulário `gap-3`, dentro da folha com rolagem (`AgendaActionSheet.vue:219`) |
| `Domain/Finance/History/HistoryPeriodFilter.vue:24` (em `HistoryView.vue:146`) | cartão `p-4` |
| `Domain/Settings/AppearanceSettingsTab.vue:56` | `SettingsCard` |
| `Domain/Settings/ScheduleSettingsTab.vue:131,135` | `SettingsCard` |

Nenhum tem altura fixa.

## 2. Padrão já existente e regras escritas

- `components/ui/BaseButton.vue:42-44`: `lg` = `h-11`, com o comentário "44px, the minimum comfortable touch target".
- `components/ui/WeekdayChips.vue:27`: `min-h-11`, com teste (`components/ui/__tests__/WeekdayChips.test.ts:24-30`).
- `components/ui/AgendaGrid.vue:87`: célula `h-11`, "the smallest touch target".
- `docs/planos/design-system/02-rodada-1.md:41`: opções do SelectField com `min-h-11`.
- `docs/planos/design-system/01-auditoria.md:75`: alvos de toque "`>=` altura do campo".
- `.cursor/rules`: a busca por 44 px, toque, `min-h-11` e nomes dos componentes não achou regra.
- `references/base-ds.md` não registra os 44 px como padrão. Vale incluir na próxima rodada.

## 3. Recomendação

### ToggleSwitch (`:22`): área invisível, sem mudar o desenho

Acrescentar às classes do `<button>` (que já é `relative`):

```
before:absolute before:inset-x-0 before:-inset-y-2 before:content-['']
```

Altura de toque: 28 + 8 + 8 = 44 px. A largura já é 48 px. Trilho, bolinha, anel, foco, props e emissão ficam iguais.

### ChoiceChips (`:21`): trocar `h-10` por `h-11`

Mesmo valor do `BaseButton lg`; não é token novo. O chip é `rounded-full`, então não precisa de `--control-height`. Muda o desenho em 4 px nas seis chamadas.
Alternativa, se o dono não quiser os 4 px: manter `h-10` e usar `relative before:absolute before:inset-x-0 before:-inset-y-0.5 before:content-['']`. Não é a recomendada: foge do padrão visível do DS.

### Riscos

- **Listas de A3:** onde há sobreposição, o item de baixo leva os 4 px e o de cima fica com cerca de 40 px de área efetiva (um item do meio também fica com 40). O toque no desenho do botão nunca cai no vizinho. Não afeta a tela do AC87. Correção: `gap-3` para `gap-4` em `ServiceStaffPicker.vue:101` e `space-y-3` para `space-y-4` em `TeamView.vue:302`. Isso muda o espaçamento dessas duas telas e pode ir em tarefa separada.
- **Usos futuros:** interruptores sem descrição empilhados precisam de pelo menos 16 px de vão.
- **Área retangular:** o pseudo-elemento cobre também os cantos arredondados. Sem efeito prático.
- **Rolagem:** em contêiner com `overflow` e menos de 8 px de folga, a área seria cortada. Nenhum caso nos usos atuais.
- **Rótulo:** continua sem receber toque. Torná-lo clicável mudaria o comportamento e não é preciso para o AC87.
- **AC87:** resolve os três alvos citados e os interruptores do período. O passo 21 do G8 (`07-revisao-tarefa-17.md:144`) deixa de ter falha esperada, a confirmar no aparelho.

## 4. Testes

O jsdom não mede layout; o padrão do projeto é conferir a classe (`WeekdayChips.test.ts:30`, `AgendaGrid.test.ts:221`). Nenhum teste existente precisa mudar: a busca por `h-10`, `h-7` e `inset-y` nos `*.test.ts` não achou nada.

1. `components/ui/ToggleSwitch.test.ts`, caso novo "has a 44px touch area without growing the track": o `switch` contém `relative`, `h-7`, `before:absolute` e `before:-inset-y-2`.
2. Novo `components/ui/__tests__/ChoiceChips.test.ts` (não há teste hoje): todos os `radio` contêm `h-11`; o clique emite o valor; só o escolhido tem `aria-checked="true"`.
3. G8 em 375 px: tocar logo acima e logo abaixo do trilho em "Encaixe" e "Repetir" e ver que alterna; conferir as opções de "Frequência" e de "Histórico" quebrando linha.

## Backlog sugerido

| Item | Severidade | Esforço |
|---|---|---|
| A1: área de 44 px no ToggleSwitch, com teste | Importante | P |
| A2: `h-11` no ChoiceChips, com teste | Importante | P |
| A3: vão de 16 px nas duas listas | Menor | P |
| Registrar "alvo de 44 px" em `base-ds.md` | Menor | P |

## O que já está bom (não mexer)

- ToggleSwitch: `role="switch"`, `aria-checked`, nome e descrição ligados, foco visível, `hide-label` (`ToggleSwitch.vue:12-23`).
- ChoiceChips: `radiogroup` e `radio` com `aria-checked`, foco visível, quebra de linha (`ChoiceChips.vue:14-21`).
- WeekdayChips, `BaseButton lg` e as células da AgendaGrid já têm 44 px.
