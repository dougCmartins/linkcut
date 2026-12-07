# Registros do projeto (`docs/planos/`)

Versionados no repositório. Só o orquestrador escreve em `docs/planos/_registros/` e no painel.

```text
docs/planos/                      (versionado; a rotina na nuvem lê e escreve aqui)
├── README.md                     painel: meta, perguntas para o dono, backlog do foco, fora do foco, riscos
├── _registros/
│   ├── decisoes.md               toda decisão tomada (dono ou arquiteto), a mais nova em cima
│   ├── feitos.md                 toda tarefa fechada, com commit e gates
│   ├── alucinacoes.md            o que alguém afirmou e não era verdade, com a lição
│   └── rotina/AAAA-MM-DD.md      relatório de cada disparo da rotina
├── concorrencia/
│   ├── 00-catalogo.md            funcionalidades dos concorrentes, com fonte
│   └── 01-lacunas.md             catálogo × linkcut: tem / parcial / falta / fora
├── design-system/                da skill linkcut-evoluir-design-system
└── <modulo>/                     um por módulo (kebab-case); fecha só com todas as tarefas ✅
    ├── 00-status.md              estado atual do módulo (fonte única)
    ├── 01-concorrencia.md        recorte do catálogo para o módulo
    ├── 02-spec.md                molde da linkcut-projetar-modulo
    ├── 03-tarefas.md             tarefas de até 1 dia, cada uma com ACs, arquivos, testes e gates
    ├── 04-decisao-rascunho.md    vira docs/decisoes/NNNN-<modulo>.md
    ├── 05-cursor-tarefa-<n>.md   só se o dono pedir o Cursor
    ├── 06-gates-tarefa-<n>.md
    ├── 07-revisao-tarefa-<n>.md
    ├── 08-performance-tarefa-<n>.md
    └── 09-relatorio.md

~/Documentos/linkcut-plans/concorrencias/   (só no PC do dev, fora do git: PDFs brutos)
```

## `docs/planos/README.md`

```markdown
# Painel do linkcut
Atualizado: AAAA-MM-DD · Sem data-alvo · Backlog do foco: N dias de tarefa · Ritmo: N tarefas/dia útil · Fim previsto: data (+30%)

## Em andamento
<módulo · tarefa · executor · desde>

## Backlog
| # | Módulo | Valor | Esforço (dias) | Depende de | Grátis/pago | Status | Pasta |
|---|---|---|---|---|---|---|---|
<!-- status: ideia · spec rascunho · spec aprovada · em execução · aplicado · fora do foco -->

## Fora do foco

## Riscos do prazo
```

## `docs/planos/_registros/decisoes.md` (a mais nova em cima)

```markdown
### AAAA-MM-DD — <módulo ou "projeto"> — <título curto>
- **Decisão:** <nas palavras do dono quando importar>
- **Quem:** dono | arquiteto (este chat)
- **Por quê:** <fato ou fonte>
- **Onde vale:** <spec, docs/decisoes/NNNN, ADR>
```

## `docs/planos/_registros/feitos.md` (a mais nova em cima)

```markdown
### AAAA-MM-DD — <módulo> tarefa <n> — <título>
- **Executor:** Cursor | linkcut-implementador
- **ACs provados:** AC1 (`arquivo › teste`), AC2 (smoke G8)
- **Gates:** G1 ✅ G2 ✅ … (ver 06-gates-tarefa-<n>.md)
- **Commit:** `abc1234 feat(...)`
- **Dias:** estimado N · real N
- **Ficou de fora:** <ou "nada">
```

## `docs/planos/_registros/alucinacoes.md` (a mais nova em cima)

Registre toda vez que o Cursor, um subagente ou você mesmo afirmou algo falso: arquivo, rota, teste, comportamento,
resultado de comando, fonte de concorrente.

```markdown
### AAAA-MM-DD — <quem: Cursor | linkcut-<agente> | orquestrador> — <módulo/tarefa>
- **Afirmou:** "<texto curto>"
- **Realidade:** <o que é, com arquivo:linha ou saída do comando>
- **Como foi pego:** <gate, revisão, smoke>
- **Impacto:** nenhum | retrabalho N h | chegou ao commit
- **Lição:** <regra para não repetir> → aplicada em <SKILL.md L<n> | prompt do Cursor | agente X | ainda não>
```

## `<modulo>/00-status.md`

```markdown
# <módulo> — status
- **Status:** spec rascunho | spec aprovada | em execução | aplicado
- **Decisão no repo:** docs/decisoes/NNNN-... (ou "ainda não")
- **Executor:** Cursor | este chat
- **Tarefas:** R1 ✅ (commit) · R2 em execução (Cursor, desde AAAA-MM-DD) · R3 ⏳
- **Decisões pendentes:** <Dn ou "nenhuma">
- **Próximo passo:** <...>
```
