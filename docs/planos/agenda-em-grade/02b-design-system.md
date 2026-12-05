# Agenda em grade e bloqueios: passe do design system (estender > criar)
Data: 2026-12-05. Caminhos relativos a `frontend/src` do repositório linkcut. Só leitura; nenhum valor novo de token proposto.
Referências: `.claude/skills/linkcut-evoluir-design-system/references/base-ds.md`, `checklist-ds.md`.

## Resumo
| Componente | Veredito | Base existente |
|---|---|---|
| `AgendaGrid` | NOVO de verdade (só o scroller horizontal é reaproveitável, e com ressalva) | nenhum equivalente em `components/ui` |
| `AgendaEvent` | NOVO, mas fino; deve ser parte interna do `AgendaGrid` (slot), não componente público | padrão visual de `TodayAgendaCard.vue:48-79` |
| `AgendaDayNav` | COMPOSIÇÃO de `BaseButton` (+ `utils/date`); não usar `DayPicker` | `BaseButton.vue:33-45`, `DayPicker.vue` |
| `AgendaActionSheet` | COMPOSIÇÃO: casca de folha já existe duplicada 4x; falta extrair uma casca, não criar mais uma | `ReassignSheet.vue:47-70`, `ShareSheet.vue:86-95` |
| Legenda de cores | NÃO criar componente; trecho da view | tokens `core.css:55-64` |
| `WeekdayChips` | EXTRAÇÃO justificada (padrão existe inline); estender `ChoiceChips` não serve | `StaffBlocksSection.vue:80-93` |

Maior risco: `AgendaGrid` (rolagem horizontal + eixo/cabeçalho sticky + 44 px/linha em 375 px, não provável em jsdom). Segundo: a folha ganhar mais uma cópia de casca de diálogo sem foco preso nem trava de rolagem.

## Lacunas de token (decisão do desenvolvedor, não inventei valor)
- Não há token de aviso/pendente: `core.css:55-64` só tem `page, surface, raised, ink, muted, line, accent, on-accent, danger, success`. A spec usa borda tracejada em `accent` para pendente (`02-spec.md:122,129`); cabe nos tokens, mas pendente e confirmado dependem de borda + rótulo de texto para se distinguirem (não só cor).
- `accent` muda por paleta (`core.css:109-229`, 6 paletas x 2 modos): confirmado = `accent` e concluído = `success` podem ficar parecidos em paletas verdes (`forest`). Não verificado o contraste por paleta; checar nas 12 combinações. Por isso o rótulo de texto é obrigatório (AC18 já pede).
- Opacidade em token (`bg-success/15`, `bg-danger/10`) já é usada (`TodayAgendaCard.vue:52`, `ReassignSheet.vue:62`): pode ser reusada sem token novo.
- Listras do bloqueio (`raised` com listras, `02-spec.md:129`): não existe utilitário de listras em `core.css` (grep por `@utility` mostra só `rounded-button`, `button-border`, `button-hard-shadow`, `button-soft-shadow`, `button-press-into-shadow`, `core.css:257-283`). Listras com `repeating-linear-gradient` em `line`/`raised` exigiria utilitário novo: decisão do desenvolvedor (alternativa sem nada novo: bloqueio = `raised` + ícone/rótulo "Bloqueado" + borda `line`).

## 1. AgendaGrid (`components/ui`, genérico)
- Existente: nada cobre grade. Mais próximo: `HorizontalScroller.vue:9-124` (rolagem horizontal, `snap-x snap-proximity`, máscara de fade nas bordas, arrasto de mouse, `role` só `radiogroup|tablist` em `:14`, `:16`).
- O que falta: grade 2D com eixo de horas e cabeçalho sticky, colunas `min-w-[140px]`, linhas de 30 min >= 44 px, posicionamento absoluto por minuto, navegação por teclado.
- Por que não estender `HorizontalScroller`: ele assume filhos com `aria-checked`/`aria-selected` (`HorizontalScroller.vue:44`), `role` limitado (`:14`), máscara de fade (`:34-40`) que cortaria o cabeçalho sticky, `overflow-x-auto` sem eixo vertical sticky, e `onClickCapture` engole clique após arrasto (`:87-91`), arriscado em células de toque. Recomendação: grade com seu próprio contêiner `overflow-auto` (um só contêiner de rolagem nos 2 eixos é o que faz sticky funcionar); NÃO aninhar dentro de `HorizontalScroller`. Reusar só a ideia (`scrollbar-none`, `overscroll-x-contain`, `snap-x`).
- Tokens: fundo `bg-surface`, colunas fechadas `bg-raised`, linhas `ring-line`/`border-line`, rótulo de hora `text-muted`, foco `outline-accent` (padrão `BaseButton.vue:59`, `ChoiceChips.vue:21`). Raio: `rounded-card` (`core.css:68`) no contêiner; sem `rounded-button` nas células (altura da célula não é `--control-height`).
- Risco:
  - Mobile 375 px: eixo 56 px + 140 px por coluna = só ~2 colunas visíveis; sticky no eixo e no cabeçalho exige contêiner único; `overscroll-x-contain` para não disparar "voltar" do navegador (relevante em Instagram/WhatsApp, `useQueryOverlay.ts:4-8`). AC28 já admite que jsdom não prova.
  - Teclado/leitor de tela: sem equivalente no DS. Recomendar `role="grid"` com `gridcell`s focáveis (roving tabindex, setas, como `BaseTabs.vue:22-34`), ou, mais simples e acessível, células livres como `<button>` com `aria-label` ("Fulano, 14:30, livre") e eventos como `<button>` com rótulo ("Cliente, corte, 10:00-10:30, confirmado"). Dezenas de botões livres por coluna é ruído para leitor de tela: alternativa é dar tabindex só ao horário focado + setas. Não verificado como se comporta com VoiceOver/TalkBack.
  - Tema claro/escuro: só tokens, sem hex; ok se seguir. Cor nunca é a única pista (AC18).
  - `data-button-shape`: células e eventos NÃO são botões de ação; não aplicar `rounded-button` (altura variável, `core.css:257-259` depende de `--control-height`). Usar `rounded-card`/`rounded-lg` fixo. Os botões dentro da folha herdam a forma via `BaseButton`.
- Teste: base-ds diz que a maioria dos componentes base não tem teste (`base-ds.md:8`); `AgendaGrid.test.ts` planejado (`02-spec.md:132`) ok.
- Esforço G. É o único novo de verdade. Mantê-lo em `components/ui` só vale se de fato genérico (sem `BookingStatus`); a spec já pede isso (`02-spec.md:124`).

## 2. AgendaEvent
- Existente: o padrão de cartão por status está em `TodayAgendaCard.vue:48` (concluído/cancelado em `bg-raised/60`), `:52` (`bg-success/15 text-success`), `:73-79` (rótulos "concluído"/"cancelado"). `UpcomingAppointmentCard.vue` e `PendingRequestCard.vue` não lidos a fundo (não verificado se trazem outra convenção de cor).
- O que falta: bloco posicionado por minuto com variantes `appointment|block|closed|break`, truncamento em blocos curtos (30 min = 44 px: só cabe 1-2 linhas).
- Recomendação: não criar arquivo público em `components/ui`; manter como componente interno do `AgendaGrid` (mesma pasta, ou slot `#event`) para o grid ser genérico. O mapa status -> classes/rótulo fica em um módulo de domínio (`Domain/Schedule`), não no DS. Reusar `AppointmentStatus` (`types/appointmentStatus`, importado em `TodayAgendaCard.vue:7`).
- Tokens: confirmado `bg-accent/15 ring-accent` (usar opacidade como `TodayAgendaCard.vue:52`), concluído `bg-success/15 text-success`, cancelado `bg-raised/60 text-muted line-through`, pendente `ring-accent` tracejado, bloqueio `bg-raised ring-line`, `text-ink` para texto. Texto sobre `bg-accent` cheio usa `text-on-accent` (`BaseButton.vue:34`).
- Risco: contraste de `text-success`/`text-accent` sobre `/15` nas 12 combinações paleta x modo (não verificado); blocos de 30 min têm pouco espaço, então rótulo de status em `sr-only` + ícone/abreviatura visível evita estourar altura (a spec exige rótulo de texto, `02-spec.md:125`); alvo de toque do bloco >= 44 px (AC28). `data-button-shape` irrelevante (não é botão do kit).
- Esforço M.

## 3. AgendaDayNav
- Existente que cobre: `BaseButton` (`BaseButton.vue:6-8,33-45`, `variant` ghost/secondary, `size` md = 40 px, lg = 44 px) para "Dia anterior / Hoje / Próximo"; `formatWeekdayShort`, `formatDayMonth`, `toIsoDate`, `fromIsoDate` em `utils/date.ts:12,19,24` (AC25 exige `utils/date`).
- NÃO reaproveitar `DayPicker.vue`: é seletor de lista de datas passadas por `days: Date[]` (`:8`), com `role="radio"` (`:43`) e `HorizontalScroller`; serve para o agendamento do cliente, não para navegação sequencial. Não verificado se `utils/date.ts` tem "somar dias" (grep de `addDays` não retornou export); se faltar, é utilitário puro, não DS.
- Falta: só layout (3 botões + rótulo da data com `aria-live="polite"`). Botões só com seta precisam de `aria-label` (checklist `checklist-ds.md:8`).
- Recomendação: componente de domínio em `Domain/Schedule` (como a spec já diz, `02-spec.md:126`), NÃO `components/ui`. Sem variante nova de botão.
- Tokens: `BaseButton variant="ghost"`, `text-ink`/`text-muted`. Alvo 44 px: usar `size="lg"` (`BaseButton.vue:44`), pois `md` tem 40 px (abaixo dos 44 px do AC28 para alvo de toque).
- Risco: três botões `lg` + data cabem em 375 px? (3 x ~96 px + data: apertado; empilhar data acima). `data-button-shape`: herdado do `BaseButton` automaticamente (`rounded-button`, `BaseButton.vue:57`), sem custo. Teclado: botões nativos, ok.
- Esforço P.

## 4. AgendaActionSheet
- Existente que cobre: a casca de folha inferior. Existe em 4 cópias: `ShareSheet.vue:86-152` (em `components/ui`, com alça `:96`, botão fechar rotulado `:99-108`, trava de rolagem `:71,76`, teste `ShareSheet.test.ts`), `ReassignSheet.vue:47-70` (sem trava de rolagem: `:40-44` só Esc e foco), `BookingModal.vue:308`, `LegalDialog.vue:39`. Todas com `role="dialog" aria-modal`, `tabindex=-1`, foco no `onMounted`, Esc na `window`, fundo `bg-black/60 backdrop-blur-sm`, painel `rounded-t-[28px] bg-page shadow-float ring-1 ring-line` (`ShareSheet.vue:94`, `ReassignSheet.vue:56`).
- `ShareSheet` NÃO serve como base: o conteúdo é fixo (cartão da página + redes, `ShareSheet.vue:111-150`); só tem `props url/name/imageUrl/title` (`:11`) e nenhum slot. `ReassignSheet` também é conteúdo fixo (lista de barbeiros).
- Veredito: AgendaActionSheet é COMPOSIÇÃO de casca + `BaseButton` + `TextField` (`StaffBlocksSection.vue:94-105` mostra o formulário com `type="time" step="900"` e `TextField`) + `useApiErrors` (`ReassignSheet.vue:15,28-30` mostra o padrão de erro `errors.api.*` em `role="alert"`, `:62`). O que falta no DS é uma casca única de folha (slot padrão, `title`, `@close`, trava de rolagem, retorno de foco). Recomendação em ordem:
  1. (preferida, M) extrair `components/ui/BaseSheet.vue` copiando `ShareSheet.vue:86-109` (casca, alça, fechar) + `ReassignSheet.vue:36-44`; usar nele só no AgendaActionSheet agora e migrar Share/Reassign depois (fora de escopo, porque migrar toca telas que funcionam).
  2. (mínima, P) copiar a casca no `AgendaActionSheet` como o `ReassignSheet` fez: piora a duplicação (5 cópias) e repete as falhas abaixo.
  Decisão do desenvolvedor: 1 ou 2.
- Falhas herdadas que o novo uso exporia (achados do DS, existentes hoje):
  - importante: `ReassignSheet.vue:40-44` não trava a rolagem do `body` (`ShareSheet.vue:71` trava): em grade com rolagem, o fundo rola atrás da folha.
  - importante: nenhuma das 4 cópias prende o foco (Tab sai da folha) nem devolve o foco ao elemento que abriu; Esc é ouvido em `window` (`ShareSheet.vue:72`, `ReassignSheet.vue:41`), então com folha aberta sobre `SelectField` o Esc fecha as duas (o `SelectField` cuida disso em `SelectField.test.ts:164-170`; confirmar no AgendaActionSheet, que terá `TextField`/talvez select).
  - menor: `aria-labelledby` com id fixo (`reassign-title`, `share-title`): dois sheets abertos duplicam id; usar id único.
- Abrir/fechar: `useQueryOverlay` (`useQueryOverlay.ts:16-35`) cobre o "voltar do celular", o uso é igual a `DashboardView.vue:127,336,411-415` (`open(String(id))`). Limitação: o valor do query é string (`:21-22`), então o modo e os ids devem caber em `?agenda=bloquear:ID:HH:mm` ou usar um estado local + `open()` só como flag; definir formato. O `useQueryOverlay` deixa a pessoa recarregar a página com a folha aberta: a folha precisa abrir sem dados da grade carregados (ou fechar sozinha se o id não existir).
- Tokens: `bg-page`, `shadow-float`, `ring-line`, `bg-black/60`, erro `bg-danger/10 text-danger` (`ReassignSheet.vue:62`), aviso de bloqueio semanal em `text-muted`/`bg-raised`. "Cancelar agendamento" = `BaseButton variant="danger"` (`BaseButton.vue:37`), confirmação em 2 toques (AC23): trocar rótulo + `aria-live`.
- Risco: mobile 375: `max-h` + rolagem interna da folha (o teclado virtual cobre o formulário de bloqueio; `ReassignSheet.vue:56` usa `pb-[max(1.25rem,env(safe-area-inset-bottom))]`: copiar esse padrão, não o `pb-8` fixo do `ShareSheet.vue:94`); `TextField type="time"` no iOS abre seletor nativo, ok. Acessibilidade: erro com `role="alert"` (padrão existente). Tema: só tokens. `data-button-shape`: botões via `BaseButton`; o painel usa `rounded-t-[28px]` fixo (já é assim nas outras, não segue a forma, aceitável).
- Esforço M (com `BaseSheet`) ou P (cópia).

## 5. Legenda de cores
- Não criar componente. Uso único, 6 itens (confirmado, pendente, concluído, cancelado, bloqueio, intervalo).
- Recomendação: lista inline na `AgendaGridView`, cada item = amostra pequena + texto. Reusa o mesmo mapa status -> classes do `AgendaEvent` (fonte única, para legenda e evento não divergirem). Se virar `components/ui` depois, só com 2 usos.
- Risco: 375 px, usar `flex-wrap`. A amostra deve ter `aria-hidden` e o texto é o que o leitor lê. Tokens: os mesmos do evento. Esforço P.

## 6. WeekdayChips (spec bloqueios, `bloqueios-e-disponibilidade/02-spec.md:124`)
- Existente: padrão inline em `Domain/Team/StaffBlocksSection.vue:80-93`: `role="group"` com `aria-label` (`:80`), botões `role="checkbox"` + `aria-checked` (`:85-86`), `h-9 rounded-button px-3 text-xs font-bold ring-1` (`:87`), ativo `bg-accent text-on-accent ring-accent`, inativo `bg-surface ring-line` (`:88`), `WEEK_ORDER = [1..6,0]` (`:18`, duplicado em `WorkingHoursEditor.vue:10`), rótulo `formatWeekdayLong` (`utils/date.ts:29`).
- Por que não `ChoiceChips` (`ChoiceChips.vue:7-33`): é escolha única (`role="radiogroup"`/`radio`, `defineModel<T>` único em `:8`, `:14,19`), `h-10 rounded-full`; o chip de dia é multiseleção. Estender `ChoiceChips` com `multiple` mudaria `role` e modelo (sistêmico); melhor um componente irmão com a mesma aparência.
- Veredito: extração justificada (2 usos já na spec: bloqueios e `ServiceRow`; hoje só 1 uso real, `ServiceRow.vue` existe em `Domain/Settings/ServiceRow.vue`). Contrato sugerido: `defineModel<number[]>`, props `label`, `order` (default `[1,2,3,4,5,6,0]`), emite ordem estável. Mover a constante de ordem para `utils/date.ts` (ou para o próprio componente) e fazer `WorkingHoursEditor` usar a mesma.
- Achados a corrigir na extração (`StaffBlocksSection.vue`):
  - importante `:87`: `h-9` = 36 px, abaixo do alvo de 44 px do restante do DS (`BaseButton.vue:42` fala em 44 px como mínimo confortável; `ChoiceChips.vue:21` usa `h-10`). Sugestão: `h-10` como `ChoiceChips` e `min-w-[2.75rem]`. Decisão do desenvolvedor (vale 40 ou 44).
  - importante `:87`: sem `focus-visible:outline-*`, enquanto `ChoiceChips.vue:21`, `BaseTabs.vue:54` e `BaseButton.vue:59` têm; foco de teclado invisível (checklist: foco visível).
  - menor `:87`: `rounded-button` com `--control-height` padrão 2.75rem (`core.css:258`) mas altura 2.25rem: o raio não segue o botão real em `rounded` (8 px vs 6,2 px); definir `[--control-height:2.5rem]` junto da altura como faz `BaseButton.vue:43`. Este é o único chip que segue `data-button-shape`; `ChoiceChips` usa `rounded-full` fixo (consistente com `base-ds.md:14`, que diz que só o `SelectField` segue o botão). Escolher: seguir o padrão do `ChoiceChips` (`rounded-full`) ou manter `rounded-button`. Decisão do desenvolvedor; recomendo `rounded-full` por consistência com `ChoiceChips`/`TextField`, para chip não variar com a forma do botão.
  - menor `:91`: `formatWeekdayLong` ("segunda-feira") em `text-xs` num chip de 36 px quebra/estoura em 375 px (7 chips); usar `formatWeekdayShort` no texto e o nome longo em `aria-label`. `formatWeekdayShort` recebe `Date` (`utils/date.ts:24`) e não `number`: falta helper de nome curto por número do dia; seria utilitário em `utils/date.ts`, não DS.
  - menor `:85`: `role="checkbox"` em `<button>` está correto; adicionar teste de teclado (Espaço/Enter já nativos de `<button>`).
- Consumidores afetados: `StaffBlocksSection.vue:80-93`; `ServiceRow.vue` (novo uso, spec bloqueios); `WorkingHoursEditor.vue` não usa chips (lista de linhas, `:50`), só a constante `WEEK_ORDER`.
- Risco: mobile 375: 7 chips `flex-wrap` com gap-2 (8 px): 7 x ~48 + 6 x 8 = ~384 px em uma linha, então quebra em 2 linhas; aceitável, mas não deixar altura mudar entre estados. Tema: tokens. Esforço P-M.

## O que já está bom (não mexer)
- Tokens e utilitário `rounded-button` / `[data-button-shape]` (`core.css:246-259`): reusar sem alterar.
- `BaseButton` com `size lg` 44 px, variantes `secondary/ghost/danger` e foco visível (`BaseButton.vue:33-45,59`).
- `useQueryOverlay` + `leaveTo` (`useQueryOverlay.ts:9-36`) para voltar do celular; já usado em 5 telas.
- Casca da folha do `ShareSheet` (alça, `aria-modal`, rótulo no fechar, trava de rolagem, teste) é a melhor cópia para extrair.
- `BaseTabs` (`BaseTabs.vue:22-34`) como modelo de teclado com setas/Home/End para a grade.
- Padrão de erro `errors.api.*` + `role="alert"` (`ReassignSheet.vue:15,28-30,62`).
- `ChoiceChips`, `HorizontalScroller`, `DayPicker`: não tocar; não servem à grade.

## Backlog sugerido
| Item | Sev. | Esforço |
|---|---|---|
| Extrair `BaseSheet` (casca de `ShareSheet.vue:86-109` + trava de rolagem + foco/Esc + id único) e usar no `AgendaActionSheet` | importante | M |
| `AgendaGrid` + `AgendaEvent` interno (contêiner de rolagem único, sticky, 44 px, teclado) | importante (novo) | G |
| Mapa status -> classes/rótulo único (evento + legenda), fora do DS | importante | P |
| `WeekdayChips` extraído, com `h-10`, foco visível, nome curto + `aria-label` longo, teste | importante | P-M |
| `AgendaDayNav` com `BaseButton size="lg"` e `aria-live` na data | menor | P |
| Trava de rolagem em `ReassignSheet.vue:40-44` (ao migrar para `BaseSheet`) | importante | P |
| Legenda inline na view | menor | P |
| Duplicação de `WEEK_ORDER` (`WorkingHoursEditor.vue:10`, `StaffBlocksSection.vue:18`) | menor | P |
| Checar contraste do mapa de cores nas 12 combinações paleta x modo | importante | M |

## Decisões do desenvolvedor
1. `BaseSheet` agora (recomendado) ou copiar a casca do `ReassignSheet`.
2. Bloqueio com listras (utilitário novo em `core.css`) ou só rótulo + borda com tokens atuais.
3. Chip de dia: `rounded-full` (como `ChoiceChips`) ou `rounded-button`; altura 40 ou 44 px.
4. Formato do valor do `useQueryOverlay` para os modos da folha, ou estado local sem histórico.
