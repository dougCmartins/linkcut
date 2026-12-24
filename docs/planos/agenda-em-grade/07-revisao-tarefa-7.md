# Revisão independente: 0007 T7 (`AgendaGrid`: eventos, cores e acessibilidade)

Data: 23/12. Revisor: G5/G6/G9/G10, sem participação na implementação. Base: `03-tarefas.md:272-290` (T7), R13 (`03-tarefas.md:51`), `02-spec.md:96-97,110,140`, `CLAUDE.md`, `.cursor/rules/`.
Escopo lido inteiro (não commitado): `frontend/src/components/ui/AgendaGrid.vue`, `AgendaGrid.test.ts`, `AgendaEvent.vue` (novo). Leitura de apoio: `agendaStatusStyle.ts` e o seu teste, `useAgendaGridLayout.ts`, `BaseTabs.vue`.
Testes não executados pelo revisor. Saídas recebidas: typecheck ok; Vitest 785/785; build ok; `npm audit --omit=dev` com 0 vulnerabilidades.

## Veredito: **APROVADA**

Nenhum CRITICAL ou IMPORTANTE. Quatro MENORES, nenhum bloqueia.

## ACs

Testes em `frontend/src/components/ui/AgendaGrid.test.ts`, salvo indicação.

| AC | Teste (caso) | O que prova | |
|---|---|---|---|
| AC18 | `gives each appointment status its own classes and a text label` (:215); `agendaStatusStyle.test.ts` (:8, :16, :25) | Os quatro status chegam ao evento com classes distintas e rótulo visível. No mapa, pendente é tracejado e confirmado não. | ✅ |
| AC31 | `has a single tab stop that follows the focus` (:289); `moves with %s from "%s" to "%s"` (:303); `activates the free slot and the event with "%s"` (:341) | Um só ponto de tabulação, setas, Enter e nomes acessíveis no formato pedido ("Ana, 09:30, livre"; "Rui, Corte, 10:00-11:00, confirmado"). | ✅ |
| AC19 (bloqueio) | `draws a block with its label, the line border and no stripes` (:238) | "Bloqueado" visível, `border-line` mesmo sem borda no `tone`, sem gradiente. | ✅ |
| `event-select` | `emits event-select with the id and the kind` (:264) | Emite `{ eventId, kind }`. | ✅ |
| Bloco de 30 min | `truncates a short block and keeps the whole label for screen readers beside an abbreviation` (:251) | Rótulo inteiro em `sr-only`, "Conf." visível e conteúdo com `truncate`. É prova por classe; a altura real fica para o G8 da T8. | ✅ |
| AC-T7a | `moves with %s ...` (:303, 11 casos); :289; :341 | Cada seta, Home e End; entrada no evento e saída para o primeiro horário depois do fim; horário mantido ao trocar de coluna; Enter e Espaço; um só `tabindex="0"` depois de cada tecla. | ✅ |
| AC-T7b | `focuses a slot %s, names why and activates nothing` (:354, 4 casos) | Fechado, fora da jornada, intervalo e `selectable = false`: recebe foco pela seta, tem nome, `aria-disabled="true"` e não emite com Enter nem Espaço. Ver M1 sobre o nome no último caso. | ✅ |
| AC-T7c | `emits nothing and does not look clickable when the event is not interactive` (:275) | Não emite; `aria-disabled`, `cursor-default` e sem `hover:`. | ✅ |

**Total: 8 ✅ / 0 ❌.**

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `frontend/src/components/ui/AgendaGrid.vue:130-131` | Horário livre de coluna com `selectable = false` é lido como "livre" e `aria-disabled`, sem dizer por que não ativa. O teste fixa esse nome (`AgendaGrid.test.ts:358`). | O AC-T7b pede "o motivo" e "o mesmo" para esse caso; o texto é ambíguo, porque "livre" é verdade. Decidir na T8, que fornece `cellLabels`, se entra um texto próprio (ex.: "livre, sem permissão para bloquear"). |
| M2 | MENOR | `frontend/src/components/ui/AgendaGrid.vue:128-129` | O nome "ocupado" da célula coberta não é conferido por nenhum teste: o texto só aparece como prop (`AgendaGrid.test.ts:47`). | Um caso que confira "Ana, 10:00, ocupado". O AC31 pede `aria-label` em cada célula. |
| M3 | MENOR | `frontend/src/components/ui/AgendaGrid.vue:108-122` | `isFree` e `isOff` continuam com as mesmas condições de fechado, jornada e intervalo (M3 da revisão da T6), embora a tarefa tenha editado as duas. | `isFree` = `!isOff(column, from) && !takenBy(column.id, from)`. KISS (`CLAUDE.md`, regra 2). |
| M4 | MENOR | `frontend/src/components/ui/AgendaGrid.test.ts:217-222` | As classes dos quatro status são cópia manual de `agendaStatusStyle.ts:17-27`. A cópia é justificada (a grade não importa domínio), mas não acompanha mudanças do mapa. | Na T8, um caso em `AgendaGridView.test.ts` com o mapa real ligado aos eventos. |

CRITICAL: 0 · IMPORTANTE: 0 · MENOR: 4.

## Conferências

- **Fronteiras:** a grade e o evento só importam `utils/time` e um ao outro; sem `BookingStatus` nem domínio. `AgendaEvent.vue:5` se declara interno e só a grade o usa.
- **i18n e tokens:** nenhum texto solto nos `.vue`; tudo chega por prop. Sem hex.
- **Teclado:** eventos que se cruzam são todos alcançáveis por cima/baixo; o cancelado vem depois do seu horário, que continua livre. Se uma recarga remove o item ativo, o ponto de tabulação cai num item existente (`AgendaGrid.vue:187-193`).
- **Rolagem:** `scroll-pt-20` e `scroll-pl-14` atendem à herança da T6; o efeito real não foi verificado e fica para o G8 da T8 e da T11.
- **Tenant, throttle, cache, envelope, N+1, migração:** n.a., só frontend sem chamada de API. Nenhum segredo no diff.
- **Para a T8:** `cellLabels`, `occupies`, `variant`, `label`, `tone`, `ariaLabel` e `interactive` são obrigatórios e ainda não têm quem os forneça.
