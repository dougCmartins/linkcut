# Revisão independente: 0007 T8 (`AgendaGridView`, `AgendaDayNav`, estados, legenda e link)

Data: 23/12. Revisor: G5/G6/G10, sem participação na implementação. Base: `03-tarefas.md:292-313` (T8), R9/R10/R13, `02-spec.md:104-108,135-145`, `CLAUDE.md`, `.cursor/rules/`.
Escopo lido inteiro (não commitado): os 11 arquivos da tarefa. Leitura de apoio: `agendaGrid.store.ts`, `organization.store.ts`, `http/client.ts`, `ShowAgendaGrid.php`, `ListAgendaStaff.php`.
Testes não executados pelo revisor. Saídas recebidas no ciclo 1: typecheck ok; Vitest 799/799 (121 arquivos); build ok. `npm audit --omit=dev` com 0 vulnerabilidades, do ciclo 0.

## Veredito: **APROVADA** (ciclo 1)

- **Ciclo 0: CORRIGIR**, por I1 (texto do vazio com o motivo errado; AC26 ❌).
- **Ciclo 1: APROVADA.** I1 corrigido em `pt-BR.ts:988` e no teste `AgendaGridView.test.ts:166`. Pelas datas dos arquivos já versionados e dos `.vue`, só o `pt-BR.ts` mudou desde o ciclo 0, além do teste. Restam dois MENORES, que não bloqueiam.

## ACs

`View` = `AgendaGridView.test.ts`, `Nav` = `AgendaDayNav.test.ts`, em `frontend/src/Domain/Schedule/__tests__/`.

| AC | Teste (caso) | O que prova | |
|---|---|---|---|
| AC-T8b | View `drops the grid of the previous unit and loads the new one` (:300); `agendaGrid.session.test.ts` `is cleared when the unit changes` (:50) | Nova chamada com `X-Unit` 2, coluna da unidade antiga fora da tela; o store é limpo na troca. | ✅ |
| AC-T8c | Nav `disables the three buttons while a day loads` (:35); View :125 | Os três desabilitados em carga; a view passa `store.isLoading`. | ✅ |
| AC17 (carga) | View `draws one time axis, three headers and each appointment at its time` (:86) | 1 eixo, 3 cabeçalhos, cada atendimento na sua coluna e na altura do seu horário. | ✅ |
| AC25 | View `"%s" asks %s and shows the skeleton meanwhile` (:114) e `asks today without date...` (:101); Nav :10, :23 | `date` certo para anterior e próximo; "Hoje" sem `date`; esqueleto; `aria-label`, 44 px, data por extenso com `aria-live`. Ver M1 sobre a altura. | ✅ |
| AC26 | View `keeps the previous grid with the error...` (:130), `shows the error...` (:151), `explains an empty day` (:161) | Erro com "Tentar de novo" e grade anterior mantida; o vazio traz um texto que vale para o dia sem ninguém e para o barbeiro sem cadastro na equipe. | ✅ |
| AC27 | `DashboardView.test.ts` `links the %s to the agenda grid` (:75) | Link para `/painel/agenda` para dona e barbeiro. O diff do teste só acrescenta. | ✅ |
| AC29 | Busca por texto solto nos `Agenda*.vue`: nada; typecheck, Vitest e build recebidos | Textos em `pt-BR.ts:976-1011`. | ✅ |
| Legenda | View `has a legend with the six states...` (:170) | Seis rótulos, amostra `aria-hidden`, `flex-wrap`, classes de `agendaStatusStyle`. | ✅ |
| Recarga | View `reloads the day on screen when the tab comes back...` (:266); `does not reload for a hidden tab, during a load or after leaving...` (:285) | Recarrega o dia mostrado sem esqueleto; não recarrega oculta, em carga ou desmontada. | ✅ |
| AC-T8a | View `passes can_block as selectable per column...` (:227) | `aria-disabled` por coluna e por evento; atendimento sempre ativo. | ✅ |

**Total: 10 ✅ / 0 ❌.** Exigência extra (o toque ainda não abre nada e não quebra): View :251, atendida.

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| I1 | IMPORTANTE, **corrigido no ciclo 1** | `frontend/src/i18n/pt-BR.ts:988` (usado em `AgendaGridView.vue:153`) | No ciclo 0, sem colunas, a tela dizia "Ninguém da equipe atende neste dia. Escolha outro dia.", falso para o barbeiro sem registro de equipe, que recebe `columns: []` em qualquer dia (`ShowAgendaGrid.php:54-58`). | O vazio explica o motivo (AC26; `02-spec.md:145`). Agora: "Nenhuma agenda para mostrar neste dia. Se você atende nesta unidade, peça à dona para conferir seu cadastro na equipe.". |
| M1 | MENOR | `frontend/src/Domain/Schedule/AgendaGridView.vue:144` | O esqueleto tem sempre `70dvh`, e a grade tem `max-h-[70dvh]` (`AgendaGrid.vue:239`). Num dia curto ou tela alta a grade fica menor e o layout pula. No horário de 09:00 às 19:00 (880 px de linhas) coincide até cerca de 1.300 px de altura de tela. | "Esqueleto com a altura final, sem pular layout" (`02-spec.md:145`). Conferir no G8; aceitável se o dono não notar. |
| M2 | MENOR | `frontend/src/Domain/Schedule/AgendaGridView.vue:106-112` | No primeiro acesso direto à tela, sem unidade guardada, `activeUnitId` passa de nulo para a unidade carregada (`organization.store.ts:71-75`) e a view pede a grade duas vezes. O resultado é correto, porque só a última resposta vale. | Evitar a chamada repetida, se for simples. Sem efeito nos dados; pode ficar. |

Abertos: CRITICAL 0 · IMPORTANTE 0 · MENOR 2.

## Conferências

- **Tenant:** `selectUnit` muda a unidade e limpa o store na mesma volta; o `watch` roda depois e carrega a nova. Resposta da unidade antiga em voo é descartada por `latestLoad` (`agendaGrid.store.ts:27`). A saída da sessão limpa o store (`App.vue:67`). Unidade recusada pela API também passa por `clear()` quando a organização está carregada.
- **Corrida de cargas:** navegação desabilitada em carga; a recarga ao voltar para a aba não começa com outra em andamento.
- **Listener:** um só, próprio da view, removido em `onBeforeUnmount`; sem `useLiveRefresh` (R10).
- **Fronteiras:** a view usa o store de `Tenant`, como `TeamView.vue:16`. `AgendaGrid` continua sem domínio e sem i18n.
- **Design system:** só tokens, sem hex; `BaseButton` sem variante nova. Nenhum arquivo de "Não tocar" foi alterado.
- **Herdados:** T7 M1 (`freeLocked`), M2 (`AgendaGrid.test.ts:219`), M3 (`isFree` por `isOff`) e M4 (View :182, mapa real) resolvidos. T6 M1 (`occupies` no layout), M2 (`isSlotFree` removida, sem uso restante), M3 e M4 (`within` por coluna) resolvidos. Os casos de horário livre seguem cobertos na grade.
- **Throttle, cache, envelope, N+1, migração:** n.a., só frontend. O erro é lido por `useApiErrors`. Nenhum segredo no diff.
- **Escopo:** `AgendaGrid.vue` e `useAgendaGridLayout.ts` não estão em "Arquivos", mas vêm dos herdados da tarefa.
