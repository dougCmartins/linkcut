# Revisão T6 (G5, G6, G10) — chips de dias da semana

Vitest dos 4 arquivos da tarefa: 4 arquivos, 13 testes, todos passam (rodado na revisão).
Contrato com o backend: `available_weekdays`, `number[]|null`, 0=domingo (backend ServiceWeekdaysTest.php:33-63). Front envia em settings.api.ts:260 e lê em settings.api.ts:180. Nome e formato batem.

## ACs
| AC | Status | Prova |
|---|---|---|
| AC34 | ✅ | settings.api.test.ts › "sends available_weekdays sorted"; › "sends null when no weekday is marked"; ServiceRow.test.ts › "shows todos os dias..." ; › "emits availableWeekdays sorted..."; › "emits null when the last marked day is cleared" |
| AC36 | ✅ | WeekdayChips.test.ts › "renders seven checkbox chips..." (role, aria-checked, ordem seg..dom); › "has a 44px touch height and a keyboard focus ring" (min-h-11, focus-visible); › "emits the marked days sorted" |
| AC37 | ✅ | StaffBlocksSection.test.ts › "renders the weekday chips...", › "requires at least one day...", › "marks and unmarks days and emits them sorted" |
| AC35 (parte) | ✅ | pt-BR.ts:656-658; nenhum texto solto nos .vue do diff |

Contagem: 4 ✅ / 0 ❌.

## Achados
IMPORTANTE (0), CRITICAL (0).

MENOR
1. ServiceRow.test.ts (arquivo todo): não há teste de serviço que já vem com lista. Não confere que os chips vêm marcados (`aria-checked=true` em ServiceRow.vue:107) nem que o rótulo "Todos os dias" some e dá lugar à dica (ServiceRow.vue:111). A edição que preserva os dias só é provada pelo emit (teste 2), não pela exibição. Faltou um teste de ida e volta com lista.
2. settings.api.test.ts: o teste de leitura cobre lista e null (índices 0 e 1). Não há teste da leitura via GET `/settings` (toService é compartilhado, settings.api.ts:173, então o risco é baixo).
3. ServiceRow.vue:111: com dias marcados, o texto auxiliar fica "Sem nenhum dia marcado, o serviço vale para todos os dias" (pt-BR.ts:658). Isso não descreve o estado atual, e o rótulo de dias marcados poderia listá-los. Texto pouco útil, sem bug.
4. WeekdayChips.test.ts: não há teste de teclado. Os chips são `<button>` nativo (WeekdayChips.vue:21-30), então Enter e Espaço disparam click sem código extra. Aceitável. O teste do anel de foco confere só a classe (WeekdayChips.test.ts, teste 2), o que é inevitável em jsdom.
5. WeekdayChips.vue:1-3: o `export const WEEK_ORDER` em bloco `<script>` separado não é usado fora do componente. É exportação desnecessária, pode ser `const` simples.

## Demais verificações
- Os testes falhariam sem a implementação: ordenação (clicar domingo com [3] só dá [0,3] se houver sort, WeekdayChips.vue:15), null com vazio (ServiceRow.vue:107; settings.api.ts:260), role/aria-checked (WeekdayChips.vue:25-26).
- StaffBlocksSection.vue:47 removeu o `.sort()` (que era lexicográfico, mas inofensivo para 0-6) e passa a confiar nos chips. O teste prova [0,1].
- Fronteira: arquivos alterados dentro da lista permitida; StaffAgendaView, store, rotas e backend intocados.
- Sem N+1, segredo, migração ou cache envolvidos.

## Veredito: APROVADA
