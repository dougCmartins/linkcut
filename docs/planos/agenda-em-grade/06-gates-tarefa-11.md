# Gates — T11 (acabamento: 375 px, contraste e acessibilidade) — 24/12, 13:45

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1, G2 | — | n.a. | tarefa só de front |
| G3 | `npm run typecheck`; `npx vitest run`; `VITE_API_URL=/api npm run build` | ✅ | exit 0; 129 arquivos, 1001/1001 testes; typecheck e build ok (depois dos MENOR) |
| G4 | — | n.a. | sem dependência nova |
| G5 | revisão | ✅ | AC28, AC18, AC30, AC31, AC29 (`07-revisao-tarefa-11.md`) |
| G6 | revisão | ✅ | sem chamada nova à API; nenhum texto solto nos `.vue` |
| G7 | — | n.a. | sem rota pública nem consulta nova |
| G8 | navegador | n.a. na rotina | medido no Chromium com API falsa (abaixo); falta o roteiro no aparelho, com o dono |
| G9 | `git status --short` | ✅ | 6 arquivos de código, todos do escopo |
| G10 | `linkcut-revisor` | ✅ | APROVADA no ciclo 0; M1, M3 e M4 corrigidos depois; M2 aberto (contraste, com o dono) |

## Contraste (AC18), menor razão medida no Chromium
| Combinação | Confirmado / Aguardando | Concluído | Cancelado / Livre | Bloqueio / Intervalo / Fechado |
|---|---|---|---|---|
| default escuro | 10,68 | 10,34 | 6,91 | 13,96 |
| default claro | 12,15 | 14,15 | 5,38 | 16,61 |
| classic escuro | 10,73 | 8,91 | 6,69 | 12,23 |
| classic claro | 11,02 | 11,92 | 5,62 | 13,91 |
| ocean escuro | 9,86 | 9,39 | 6,66 | 12,91 |
| ocean claro | 12,14 | 12,65 | 5,18 | 14,81 |
| forest escuro | 9,64 | 9,30 | 7,25 | 12,89 |
| forest claro | 11,32 | 11,94 | 5,38 | 13,99 |
| wine escuro | 11,22 | 10,68 | 6,98 | 14,25 |
| wine claro | 11,29 | 12,55 | 5,77 | 14,61 |
| minimal escuro | 9,04 | 10,39 | 6,76 | 14,20 |
| minimal claro | 12,12 | 14,13 | 5,33 | 16,57 |

Reprovam e ficam para o dono, por exigirem mudar token: `text-danger` nos seis temas claros (4,04 a 4,37) e
`text-accent` em classic escuro (4,42).

## 375 px (AC28) e foco (AC30, AC31)
- Página sem rolagem horizontal (375 = 375; em 1280, 1280 = 1280); eixo e cabeçalho fixos com a grade rolada.
- Colunas de 140 px; linha de 30 min e menor evento com 44 px.
- O menu flutuante cobre a base da grade com a página no topo; rolando a página, a grade fica livre.
- Teclado: um ponto de Tab na grade, setas com o item visível, foco preso na folha, Esc devolve ao item de origem.
- Não verificado: VoiceOver, TalkBack e aparelho real. As capturas ficaram só na sessão da rotina, não no repositório.
