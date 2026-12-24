# Gates — 0011 T17 (acabamento, a11y; fecha o módulo) — 24/12, 18:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1, G2, G4, G7 | — | n.a. | só front, sem dependência nova, sem rota pública nem consulta nova |
| G3 | `npm run typecheck`; `npx vitest run`; `VITE_API_URL=/api npm run build` | ✅ | exit 0 nos três; 131 arquivos, 1058/1058 testes (ciclo 1) |
| G5 | revisão | ✅ | AC86, AC87, AC-T17a (`07-revisao-tarefa-17.md`) |
| G6 | revisão + busca de texto solto nos 14 `.vue` do módulo (executor) | ✅ | 0 ocorrências; fora do i18n só as setas "←" e "→" |
| G8 | navegador | n.a. na rotina | medido no Chromium com API falsa, 375 px; roteiro dos três cortes para o dono em `07-revisao-tarefa-17.md` |
| G9 | `git status --short` | ✅ | só arquivos do front do escopo; `ToggleSwitch` e `ChoiceChips` entraram pelo parecer do DS |
| G10 | `linkcut-revisor` | ✅ | ciclo 0 CORRIGIR (I1: alvos de 28 e 40 px), ciclo 1 APROVADA; N1 (vão entre interruptores) corrigida antes do commit |

## Medidas (Chromium, 375 px, API falsa)
- "Encaixe" e "Repetir": desenho 48 x 28; clique 7 px acima e abaixo aciona, 9 px não aciona (área de 44 px).
- Chips de "Frequência": 44 px de altura. Largura da página: 375 em 375, sem rolagem lateral.

## Contraste (AC-T17a), mínimo de 4,5:1
Executor (cores computadas) e revisor (cálculo pelos tokens) chegaram aos mesmos mínimos.

| Item | Pior tema | Razão |
|---|---|---|
| Selo "Encaixe" no cartão | classic escuro | 12,23 |
| Rótulo do interruptor | classic claro | 14,93 |
| Aviso do encaixe | ocean claro | 4,67 |
| Evento na grade (não cancelado) | classic escuro | 8,91 |
| Evento cancelado na grade | ocean claro | 5,18 |

Não medido: cor de destaque personalizada pela barbearia.
