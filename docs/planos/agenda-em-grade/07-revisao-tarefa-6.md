# Revisão independente: 0007 T6 (`AgendaGrid`, estrutura)

Data: 22/12. Revisor: G5/G6/G10, sem participação na implementação. Base: `03-tarefas.md:253-270` (T6), `02-spec.md:97,107,140`, `02b-design-system.md:23-34`, `CLAUDE.md`, `.cursor/rules/`.
Escopo lido inteiro: `frontend/src/components/ui/AgendaGrid.vue` e `AgendaGrid.test.ts` (novos, não commitados).
Testes não executados pelo revisor. Saída recebida do G3: typecheck ok; Vitest 750/750 (118 arquivos); build ok; `npm audit` com 0 vulnerabilidades.

## Veredito: **APROVADA**

Nenhum CRITICAL ou IMPORTANTE. Quatro MENORES, nenhum bloqueia.

## ACs

Testes em `frontend/src/components/ui/AgendaGrid.test.ts`; código em `AgendaGrid.vue`, mesma pasta.

| AC | Teste (caso) | O que prova | |
|---|---|---|---|
| AC17 (estrutura) | `draws one time axis, a header per column and each event at its time with a proportional height` (:47) | 1 eixo, 3 cabeçalhos com o nome, topo de 11rem para 2 h e alturas de 5,5rem (60 min) e 8,25rem (90 min). | ✅ |
| AC19 | `greys a closed column, shows its text and emits nothing` (:82); `emits nothing out of the working hours or in the break, which is labelled` (:95) | Coluna fechada cinza, com texto e sem emissão; fora da jornada e intervalo cinza e sem emissão; rótulo "Intervalo" na posição certa. Textos por prop. | ✅ |
| AC28 | `keeps axis and header sticky in a single scroller with the minimum column and row sizes` (:161) | Contêiner único, `overscroll-x-contain`, `sticky` no eixo e no cabeçalho, `min-w-[140px]`, célula `h-11` (44 px). A rolagem real fica para o G8 da T8 e da T11, como a tarefa manda (`03-tarefas.md:259`). | ✅ |
| AC-T6a | `keeps the events of a closed column over the grey, with the closed text still there` (:123); o cinza da coluna fechada é conferido em :91 | Evento dentro da coluna fechada e texto de fechado no cabeçalho. | ✅ |
| AC-T6b | `applies the lane of each event, also when two kinds share an id` (:135); `still selects the slot under an event that does not take its time` (:149) | `left` e `width` por `lane`, `span` e `lanes`; a célula sob o cancelado emite. | ✅ |
| `slot-select` | `emits slot-select with the column and the time of a free slot` (:71); `emits nothing in a column that is not selectable or over a time that is taken` (:111); :82 e :95 | Emite `{ columnId, time }` só em horário livre, coluna aberta e `selectable`. | ✅ |

**Total: 6 ✅ / 0 ❌.**

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `frontend/src/components/ui/AgendaGrid.vue:39` | A grade exige `occupies` em cada evento, mas o layout da T5 não o devolve: `PositionedEvent` não tem o campo (`frontend/src/Domain/Schedule/useAgendaGridLayout.ts:22-34`) e `isCancelled` é descartado (`:131`). A T8 não menciona isso. | Registrar na T8 que o layout passa a devolver `occupies` (`!isCancelled`), ou que a view o calcula. Contrato claro entre camadas (`CLAUDE.md`, regra 3). |
| M2 | MENOR | `frontend/src/components/ui/AgendaGrid.vue:73-80` | A regra de horário livre existe também em `isSlotFree` (`useAgendaGridLayout.ts:148-157`), que não tem uso fora dos testes. A grade não pode importar domínio (`03-tarefas.md:267`), então a cópia é justificada, mas as duas podem divergir. | Na T8, usar `isSlotFree` ou removê-la com os seus testes. KISS (`CLAUDE.md`, regra 2). |
| M3 | MENOR | `frontend/src/components/ui/AgendaGrid.vue:76-78` e `:85-87` | `isFree` e `isOff` repetem as mesmas condições de fechado, jornada e intervalo. | `isFree` = `!isOff(column, from)` e nenhum evento que ocupa. KISS (`CLAUDE.md`, regra 2). |
| M4 | MENOR | `frontend/src/components/ui/AgendaGrid.test.ts:65-68` | O caso do AC17 confere posição e altura, mas não a coluna: se os eventos fossem desenhados na coluna errada, ele continuaria verde. | Buscar cada evento com `within` da sua `agenda-column`. Teste de comportamento (`.cursor/rules/vue-frontend.md`, seção 5). |

CRITICAL: 0 · IMPORTANTE: 0 · MENOR: 4.

## Conferências

- **Fronteira.** A grade importa só `vue` e `@/utils/time` (`AgendaGrid.vue:2-3`); sem `BookingStatus`, sem i18n e sem domínio.
- **G6.** Sem leitura por unidade, rota ou cache: isolamento e `throttle` não se aplicam. Nenhum texto solto no template; os rótulos vêm por prop (`AgendaGrid.vue:119,154`). Sem segredo.
- **Design system.** Só tokens, sem hex e sem `rounded-button`; foco com `outline-accent` (`AgendaGrid.vue:107,141`). Não há `HorizontalScroller` aninhado.
- **Camadas.** Cabeçalho `z-20`, eixo `z-10` e colunas com `isolate` (`AgendaGrid.vue:109,124,133`): pela leitura, os eventos não passam por cima do eixo nem do cabeçalho. Confirmar no G8.
- **Chave de evento.** Inclui `kind` (`AgendaGrid.vue:159`), como a T5 pediu.
- **Para a T7.** Cada célula é hoje um ponto de tabulação (`AgendaGrid.vue:137-146`); o foco único é o AC31. Ao mover o foco por setas, a célula pode parar sob o cabeçalho ou o eixo fixos: prever `scroll-padding` ou `scroll-margin`.
- **Escopo.** `git status --short` mostrou só os dois arquivos da tarefa (antes deste parecer).
