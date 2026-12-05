# Decisões do projeto (a mais nova em cima)

### 2026-12-05 — projeto — Execução contínua pela rotina diária, planos no repositório
- **Decisão:** "nesse momento todas as execuções serão por esse chat, caso pedido o Cursor." A rotina diária na nuvem pega os planos e executa com os agentes existentes, até finalizar o projeto. Agentes, skills e planos passam a ser versionados (`.claude/`, `docs/planos/`); a rotina "trabalha numa branch e faz push e merge no projeto linkcut apenas". Módulos com suas tarefas; um módulo só fecha ao fim de todas as tarefas. Frequência: uma vez por dia, no máximo 1 tarefa por disparo (2 se pequenas). O material bruto da concorrência fica local.
- **Quem:** dono
- **Por quê:** executar sem depender do Cursor e sem estourar o limite de uso.
- **Onde vale:** `.claude/skills/linkcut-orquestrador/SKILL.md` (Modo Rotina), `docs/decisoes/README.md`, rotina "Resumo semanal do linkcut".

### 2026-12-05 — projeto — Prazo flexível até março de 2027 e foco na concorrência
- **Decisão:** "não aperte tanto os prazos, vamos deixar para o ano que vem e terminar o que precisamos em relação à concorrência. Não precisa fixar tanto o prazo, mas coloque até março/2027." Meta: até 2027-03-31, sem linha de corte rígida. Prioridade: módulos que fecham lacunas do catálogo de concorrência.
- **Quem:** dono
- **Por quê:** pedido do dono; substitui o prazo de 2027-02-05.
- **Onde vale:** `docs/planos/README.md`, SKILL.md do linkcut-orquestrador
- **Consequência:** P1 resolvida — Comanda e caixa entra; Billing, Bilíngue e Painel admin saem do foco (não vêm da concorrência).

### 2026-12-05 — projeto — Orquestração de ponta a ponta
- **Decisão:** o linkcut passa a ser conduzido pela skill `linkcut-orquestrador`. As decisões ficam no chat do Claude; o Cursor só executa as rodadas e relata; o Claude confere, roda os gates e commita.
- **Quem:** dono
- **Por quê:** alinhar com o fluxo já usado no projeto Directus e terminar os módulos no prazo.
- **Onde vale:** `.claude/skills/linkcut-orquestrador/SKILL.md`

### 2026-12-05 — projeto — Prazo
- **Decisão:** "Temos mais 2 meses para finalizar o projeto." Prazo fixado em 2027-02-05.
- **Quem:** dono
- **Por quê:** pedido do dono.
- **Onde vale:** `docs/planos/README.md`
