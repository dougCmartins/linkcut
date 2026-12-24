# G7 Performance - tarefa 4 (modal de agendamento: seleção automática do barbeiro)

Escopo: só frontend (`BookingModal.vue`, `StaffPicker.vue`, `staffSelection.ts` e testes). Nenhum arquivo de backend alterado.

| Medida | Base | Agora | Veredito |
|---|---|---|---|
| Lighthouse celular, página pública (critério da tarefa >= 90; base docs/performance.md:116-123 >= 93) | 95 (`/:slug`, `/:slug/agendar`) | não medido | não medido |
| CLS (critério <= 0,1; base 0 a 0,006) | 0 a 0,006 | não medido; análise estática abaixo | não medido (risco baixo) |
| LCP | 2,6 s | não medido | não medido |
| Chunk `BookingModal` (build de produção, vite build local) | 22.592 B, 7.523 B gzip | 23.141 B, 7.734 B gzip (+549 B, +211 B gzip) | ✅ |
| Chunk de entrada `index-*.js` (carga inicial da página) | 131.977 B | 131.977 B (idêntico) | ✅ |
| k6 `loadtest/public.js` (p95 base 21 ms) | 21 ms | n.a. | n.a. |
| QueryBudgetTest | n.a. | n.a. | n.a., não aplicável: nenhum arquivo de backend alterado; continua valendo para a API de staff (tarefa 2). |

## Por que não medido
- Lighthouse: a página pública `/:slug` carrega perfil e opções pela API; `backend/vendor` não existe (sem composer install) e não há MySQL nem Docker (`docker ps`: sem socket). Um `vite preview` sem API só renderiza estado de erro, e esse número não representaria a página. Não estimei valor.
- k6: Docker indisponível, e nenhuma rota pública foi alterada.
- Comando para o dono, com a stack de pé: `npx --yes lighthouse@12 http://127.0.0.1:8081/<slug> --preset=perf --form-factor=mobile --quiet --chrome-flags="--headless --no-sandbox" --output=json --output-path=docs/planos/preco-e-tempo-por-profissional/lh-slug.json` (repetir para `/<slug>/agendar`). O modal só abre com clique, então o Lighthouse (carga fria) não o exercita; para o CLS do modal, usar Playwright com CPU 4x mais lenta, como no docs/performance.md:128.

## Análise estática
- Carga inicial intacta: o modal é lazy (`App.vue:22`, `defineAsyncComponent`); o chunk de entrada ficou byte a byte do mesmo tamanho (131.977 B). O custo extra (+211 B gzip) só é baixado quando o visitante abre o modal. Impacto no Lighthouse da página: nenhum esperado.
- CLS do seletor: a altura do seletor é mantida.
  - `StaffPicker.vue` esconde "Qualquer um" com `v-if="showAny"` (linha 31), mas os chips continuam `h-12` (linhas 36 e 47 do arquivo atual) dentro do mesmo `HorizontalScroller` com `pt-2 pb-8`; a linha tem a mesma altura com 1 ou 2 chips.
  - O placeholder de carregamento (`h-12`, `pt-2 pb-2`) continua igual à linha do seletor, e o `-mb-6` no seletor compensa o `pb-8`. Isso não foi alterado no diff.
  - A troca é só horizontal (um chip a menos), sem mudar a altura. A seleção automática acontece depois do `loadEligibleStaff` (`BookingModal.vue:132-147`), que já mostrava o placeholder (`isLoadingStaff`), então não há salto novo.
  - O seletor só aparece com 2 ou mais barbeiros (`BookingModal.vue:117`); com 1 barbeiro nada muda.
- Trabalho extra: `resolveStaffSelection` e `offersAnyStaff` (`staffSelection.ts:16-27`) são funções puras sobre listas de poucos barbeiros; sem laço aninhado.
- Chamadas à API: uma `GET /public/{slug}/staff` extra só após erro `StaffServiceUnavailable` (`BookingModal.vue:266`). A rota e a consulta já estão cobertas pelo budget da tarefa 2. Nada novo por visita.
- N+1: nenhum (sem backend no diff).

Veredito G7: ✅ para peso (bundle) e risco de CLS na análise estática; Lighthouse, CLS medido e k6 não medidos (stack indisponível), sem estimativa de número.
