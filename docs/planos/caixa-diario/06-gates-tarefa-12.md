# 0015 T12 — gates (front da Fase B)

Rodados em 2026-12-31 (rotina 18:45) pelo `linkcut-verificador`, em ambiente com `composer install`, `npm ci`,
`php8.3-gmp` e `backend/.env` prontos. Colagem das saídas, sem opinião.

| Gate | Resultado | Prova |
|---|---|---|
| G1 formato/lint | ✅ n.a. | O front **não tem** lint nem formatação. `frontend/package.json` scripts = `{dev: "vite", build: "vue-tsc --noEmit && vite build", preview: "vite preview", typecheck: "vue-tsc --noEmit", test: "vitest run"}`; filtro de `devDependencies` por `eslint|prettier|biome|oxlint|lint|format` devolveu `[]`; `ls -a frontend \| grep -iE 'eslint\|prettier\|biome\|oxlint'` devolveu vazio |
| G2 testes | ✅ | `cd frontend && npx vitest run` **sem filtro de caminho**: `Test Files 145 passed (145)`, `Tests 1218 passed (1218)`, 0 falhas |
| G3 typecheck | ✅ | `npm run typecheck` (`vue-tsc --noEmit`): sem erros, exit 0 |
| G4 build | ✅ | `npm run build`: exit 0, "built in 1.67s"; nenhum aviso novo (o grep por `warn/error/(!)` só casou nomes de chunk) |
| Auditoria do front | ✅ | `npm audit --omit=dev`: "found 0 vulnerabilities" |
| Backend intocado | ✅ | `git diff --stat -- backend/`: saída vazia, exit 0 |
| G7 performance | n.a. | **Nenhum arquivo de `backend/` mudou** (prova acima), então nenhuma consulta mudou. O custo das duas rotas que a tela passa a chamar já foi **medido na T11** (`08-performance-tarefa-11.md`): detalhe do caixa em 6 consultas com 0, 1 e 30 vendas, e `POST include-unassigned` em 11 com 1 e com 30 pagamentos soltos. O G4 cobre o tamanho do pacote |
| G8 navegador | n.a. | Não há navegador na nuvem. Roteiro de smoke para o dono em `00-status.md` |
| G5, G6, G10 | ver `07-revisao-tarefa-12.md` | `linkcut-revisor` em `opus`, contexto novo |

**Escopo do G2.** A tarefa mexe em `frontend/src/i18n/pt-BR.ts`, consumido pelo app inteiro, então o G2 é a suíte toda
(lição 2 do disparo de 31/12 13:45: "G2 verde" só vale com a suíte inteira), não só os 11 arquivos da tarefa.

## Segunda rodada — depois das correções D26 e D27

A revisão (`07-revisao-tarefa-12.md`) voltou **APROVADA COM MENORES**, 0 bloqueante e 2 IMPORTANTES. Os dois viraram
decisão da rotina (**D26** e **D27**, em `09-decisao-aviso-fora-do-caixa-t12.md`), foram aplicados, e com eles 4 menores
mais um teste que faltava. O `linkcut-verificador` rodou de novo:

| Gate | Resultado | Prova |
|---|---|---|
| G2 testes | ✅ | `cd frontend && npx vitest run` (suíte inteira): `Test Files 145 passed (145)`, `Tests 1224 passed (1224)`, 0 falhas (eram 1218 antes da tarefa; +6 testes nesta rodada) |
| G3 typecheck | ✅ | `npm run typecheck`: sem erros, exit 0 |
| G4 build | ✅ | `npm run build`: "built in 1.59s", exit 0, nenhum aviso novo |
| Backend intocado | ✅ | `git diff --stat -- backend/`: vazio |

### Provas de queda dos testes desta rodada
Cada mutação foi feita uma linha de produção por vez, com o arquivo restaurado depois.

| Teste | Mutação | Falha vista |
|---|---|---|
| `shows only the outside cash warning while cash is outside the session` | sem `count === 0` na condição do hint | `expected <p> to be null` |
| idem | sempre `closingWarning` | frase exata diferente (`toBe`) |
| `keeps the outside cash warning without the button while closing` | sempre `warning` | frase exata diferente |
| idem | botão sem `v-if="!isClosing"` | `expected <button> to be null` |
| idem | `&& !isClosing` de volta ao bloco do aviso | `Unable to find … /fora do caixa/` |
| `offers the inclusion again after giving up the closing` | sem `count === 0` no hint | `expected <p> to be null` |
| idem | sempre `closingWarning` | `expected <p> to be null` |
| `warns about cash outside the session by its count, not its total` | condição por `totalInCents > 0` | `Unable to find … /fora do caixa/` |
| `shows the no-cash hint only once while closing` | sem `&& !isClosing` em `CashierView.vue:254` | `expected [ <p>, <p> ] to have a length of 1 but got 2` |
| `clear drops the cash outside the session of the previous unit` | sem o reset de `unassigned` no `clear()` | `expected {4500, 2} to deeply equal {0, 0}` |

Os testes nasceram comparando a **frase inteira** com `toBe`, não com regex: `/fora do caixa/` casaria com os dois textos
(`warning` e `closingWarning`) e deixaria a escolha entre eles passar por acidente. O caso do `clear()` cobre uma linha que
**já existia sem teste nenhum**: removê-la deixava os 77 testes do Cashier verdes, e ela é isolamento por conta/unidade.
