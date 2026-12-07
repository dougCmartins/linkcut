# Painel do linkcut

Planos, tarefas e registros do projeto, versionados para a rotina diária executar. Conduzido pela skill
`linkcut-orquestrador` (`.claude/skills/`), com os subagentes `linkcut-*` (`.claude/agents/`).

- **Como o trabalho anda:** o dono decide no chat → o módulo ganha `docs/planos/<modulo>/` (spec e `03-tarefas.md`) e
  uma decisão `Decidido` em `docs/decisoes/` → a rotina diária executa até 1 tarefa por dia (2 se forem pequenas),
  roda os gates, faz merge na `main` e atualiza este painel. O módulo só fecha com todas as tarefas ✅.
- **O que a rotina não faz:** decidir pelo dono. Spec em rascunho e perguntas abertas esperam a resposta abaixo.
- **Material bruto de concorrência:** fica só no PC do dev (`~/Documentos/linkcut-plans/concorrencias/`); aqui está o
  catálogo (`concorrencia/00-catalogo.md`) e as lacunas (`concorrencia/01-lacunas.md`).

Atualizado: 2026-12-07 · Meta: **2027-03-31** (flexível, decisão do dono) · Dias úteis de 07/12 a 31/03: 83 (sem feriados)
Backlog do foco: **~54 dias** (sem a 0003, já na `main`) · cabe, com folga para revisão e correções

**Foco:** fechar as lacunas da concorrência (`concorrencias/01-lacunas.md`). Esforço = estimativa do orquestrador
(P 1-2, M 3-5, G 6-10 dias), confirmada na spec de cada módulo. A ordem segue dependência e valor, não uma data.

## Em andamento
- Nada em execução. A 0003 está na `main` desde 07/12. Fila da rotina: 0004 → 0005 → 0006 → 0007.

## Perguntas para o dono
| Desde | Item | Pergunta | Bloqueia |
|---|---|---|---|
| 2026-12-07 | 0006 | P5: barbeiro ativo precisa ter pelo menos um serviço? Sem isso, barbeiro sem ligação "faz tudo" e entra no serviço exclusivo. A T1 da 0006 já assume **sim** (barbeiro parado = desativar). Diga se não quiser. | T1 da 0006 |
| 2026-12-02 | 0001 | O barbeiro pode alterar a página e os horários da barbearia (`/api/settings/*`), os produtos, as avaliações em destaque e as despesas? Hoje a API deixa (0001, execução 8) | trava das telas da dona |
| 2026-11-30 | 1 | 0003, pergunta 2: durante um empréstimo, a origem oferece o barbeiro para datas depois da volta? | não bloqueia |

## Backlog do foco
| # | Módulo | Cobre | Valor | Esforço | Depende de | Status | Pasta / decisão |
|---|---|---|---|---|---|---|---|
| 0 | Privacidade da agenda do barbeiro | P2 | crítico: privacidade (LGPD) | 2,5 | — | decidido, 4 tarefas | `privacidade-agenda-barbeiro/` · 0004 |
| 1 | Transferência e empréstimo de barbeiro | — | alto: fecha filiais e equipe | 4 | — | ✅ aplicado, na `main` desde 07/12 | 0003 |
| 2 | Bloqueios e disponibilidade | F05 F49 F55 | médio | 6,5 | — | decidido, 8 tarefas | `bloqueios-e-disponibilidade/` · 0005 |
| 3 | Serviço exclusivo de barbeiro | F27 (F25, F26 descartados) | alto: "Corte VIP com Fulano" | 3,5 | — | decidido, 5 tarefas | `preco-e-tempo-por-profissional/` · 0006 |
| 4 | Agenda em grade | F01 F04 F06 F07 F10 F12 | alto: tela do dia da barbearia | 9 | 0004, 0005 | decidido, 11 tarefas | `agenda-em-grade/` · 0007 |
| 5 | Comanda e caixa | F37-F43 | alto; domínio novo (ATAM/CBAM/ADR) | G 9 | 3 | ideia | — |
| 6 | Pagamento de comissão | F31 F32 F34 F36 | médio: recibo, "pago", gorjeta, salário | M 4 | 5 | ideia | — |
| 7 | Agendamento recorrente | F08 F09 | médio | M 4 | 4 | ideia | — |
| 8 | Equipe: recepção, rodízio e fila | F11 F15 F17 F19 F20 F21 | médio: barbearia de ordem de chegada | G 7 | 4 | ideia | — |
| 9 | CRM: ficha, retorno e campanhas | F45 F51 F53 F54 | médio; módulo pago do roadmap | G 7 | — | ideia | — |
| 10 | Importação de dados | F57 | médio: trazer barbearia de outro sistema | M 5 | — | ideia | — |

## Fora do foco
| Item | Motivo |
|---|---|
| Billing (roadmap 12), Bilíngue (13), Painel admin (14) | não vêm da concorrência; decisão do dono de 2026-12-05 |
| Módulo fiscal (F58), zerar financeiro (F44), app nativo (F22) | baixo valor agora |
| Pagamento online (F56), créditos WhatsApp (F52) | fora do produto por decisão do dono |

## Riscos
- **Privacidade (além da 0004):** push de cancelamento vai a todos os aparelhos da unidade com o nome do cliente (`CancelClientAppointment.php:66-77`); `FindStaffByUser` usa `withoutTenantScope()->first()`, arriscado com empréstimo (0003).
- Comanda e caixa é domínio novo: passa por `arquiteto-software` antes da rodada 1.
- 0001 está `Aplicado` desde 02/12 (execução 8: P4 fechado pela 0002 e a nota LGPD feita).
