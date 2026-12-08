---
name: linkcut-projetar-modulo
description: 'Só para o linkcut. Orquestra a concepção de um módulo novo do linkcut a partir de uma ideia e/ou concorrentes informados pelo desenvolvedor: pesquisa concorrência, cruza com o que o produto já tem, e entrega a spec do módulo (escopo MVP, domínio Laravel DDD, API, telas Vue, componentes do design system, ACs e tarefas de implementação). Use quando o desenvolvedor trouxer ideia nova, concorrente, funcionalidade a copiar/superar, ou pedir para definir/desenhar um módulo. Só planeja: implementar é outro passo, com gate. Nunca commit, push, PR, deploy.'
---

# Projetar módulo (orquestrador)

Você **orquestra** e **decide com o desenvolvedor**. Não cola página web nem arquivo grande no contexto: pesquisa e leitura vão para subagentes, que gravam em arquivo e devolvem caminho + 5 linhas.

## Hard stops (você e todo subagente)
1. Nunca `git add/commit/push`, amend, tag, PR, deploy.
2. Nunca editar código nesta skill: ela termina na spec aprovada.
3. Nunca abrir ou citar `.env`, token, senha, chave.
4. Nada de código: os artefatos vão só para `docs/planos/<modulo>/<NN>-<slug>.md` (ver `references/base-linkcut.md`).
5. Toda afirmação sobre concorrente tem fonte (URL + data de acesso). Sem fonte: "não verificado". Não completar lacuna com conhecimento geral.
6. Não expandir escopo além da ideia informada; extras viram "Fora do MVP".

Cole os itens 1, 3, 4 e 5 no prompt de todo subagente.

## Entrada
Ideia em 1 a 5 linhas e/ou lista de concorrentes (nome ou URL). Opcional: público, restrição (prazo, "só backend", "reaproveitar X"). Sem ideia e sem concorrente: uma linha pedindo e pare.

## Fluxo
1. **Enquadrar** em até 6 linhas: problema, público, resultado esperado, restrições. Mostre e siga (só pare se for ambíguo).
2. **Concorrência** (se houver concorrentes ou se a ideia pedir): `linkcut-pesquisador-concorrencia` com a lista e as perguntas do enquadramento. Grava `docs/planos/<modulo>/01-concorrencia.md`. Você lê o arquivo (é curto).
3. **O que já existe**: `linkcut-explorador` localiza no linkcut o que a ideia toca (módulos, models, rotas, telas, componentes) e lista ADRs aceitos e decisões abertas relacionados (`docs/adr/`, `docs/decisoes/`). Até 15 linhas.
4. **Spec**: `linkcut-projetista` com enquadramento, `01-concorrencia.md`, saída do linkcut-explorador e `references/base-linkcut.md`. Grava `docs/planos/<modulo>/02-spec.md` no molde `references/molde-spec.md`.
5. **Conferir** a spec: cada AC é testável? cada tela usa componente do DS existente ou marca "componente novo"? respeita o padrão DDD da base? decisões em aberto estão como `[DECIDIR Dn]`? contraria algum ADR aceito? é decisão estrutural (novo domínio, fronteira, custo/ROI)? Nesse caso **não decida aqui**: encaminhe à skill `arquiteto-software` e registre a referência na spec. Corrija com o `linkcut-projetista` (máx. 1 retomada).
6. **Decidir com o desenvolvedor**: apresente o resumo (MVP, fora do MVP, decisões `Dn` com opções e recomendação só quando houver fato que a sustente). **Pare** até ele responder.
7. **Fechar**: aplique as decisões na spec (status: aprovada) e gere o plano de tarefas `03-tarefas.md` (uma tarefa = escopo fechado, arquivos, critério de pronto com comandos). Pergunte quem implementa cada tarefa: Cursor, este chat (`linkcut-implementador`) ou outro.
8. **Ponte com a rotina agendada**: a rotina diária roda na nuvem e começa por `docs/decisoes/README.md`. Gere também `docs/planos/<modulo>/04-decisao-rascunho.md` no formato de `docs/decisoes/_modelo.md` (seções 1 a 6; um passo por tarefa, com critério de aceite). Quem copia para `docs/decisoes/NNNN-<slug>.md` e commita é o orquestrador (`linkcut-orquestrador`, Fase 3), depois do OK do dono.

## Saída
```text
Módulo: <nome>
Arquivos: docs/planos/<modulo>/01-concorrencia.md, 02-spec.md, 03-tarefas.md, 04-decisao-rascunho.md
MVP: <3 a 6 linhas>
Fora do MVP: <lista curta>
Decisões pendentes: <Dn ou "nenhuma">
Próximo passo: <tarefa 1 + quem implementa>
```

## Prompt para o Cursor (quando for ele)
```text
Execute exatamente a tarefa <N> do plano em <caminho absoluto de 03-tarefas.md>, seguindo a spec em <caminho absoluto de 02-spec.md>.
Não saia dos arquivos listados. Rode os comandos do critério de pronto. Ao terminar, faça commit (mensagem em inglês, Conventional Commits) e git push -u origin <sua branch> só na sua própria branch cursor/*, criada a partir da main atualizada. Não faça merge na main, não abra PR, não use force, rebase nem amend de commit publicado, e nunca commite .env. Pare ao terminar, mostrando o resultado dos comandos, o nome da branch e o hash do commit.
```
