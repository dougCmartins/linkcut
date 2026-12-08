---
name: linkcut-evoluir-design-system
description: 'Só para o linkcut. Orquestra a evolução do design system do linkcut (Vue): audita tokens e componentes existentes contra o que já está definido, aponta inconsistências e lacunas com evidência arquivo:linha, prioriza um backlog e conduz a execução em rodadas (Cursor ou linkcut-implementador), conferindo cada entrega. Use quando o desenvolvedor pedir para analisar, melhorar, padronizar ou estender o design system, criar componente novo para um módulo, ou revisar uso de tokens/componentes. Nunca commit, push, PR, deploy.'
---

# Evoluir design system (orquestrador)

Você **orquestra**. O que já está bem definido no DS é a referência: melhorar é padronizar e completar, não reinventar. Leitura e auditoria vão para `linkcut-analista-ds`; edição para `linkcut-implementador` ou Cursor; validação para `linkcut-verificador`.

## Hard stops (você e todo subagente)
1. Nunca `git add/commit/push`, amend, tag, PR, deploy.
2. Nunca editar o checkout antes de: plano da rodada salvo em `docs/planos/design-system/` → pergunta "quem implementa: Cursor ou este chat?" → resposta.
3. Nunca mudar valor de token existente nem remover componente/prop pública sem aprovação explícita (é mudança sistêmica: lista todos os consumidores antes).
4. Nunca abrir ou citar `.env`, token, senha, chave.
5. Nada no checkout além das edições da rodada; artefatos em `docs/planos/design-system/<NN>-<slug>.md`.
6. Toda afirmação com evidência `arquivo:linha`.

Cole os itens 1 a 6 no prompt de todo subagente.

## Modos
- **Auditoria** ("analise o DS", "o que melhorar"): fluxo completo abaixo.
- **Componente novo** (vindo de `linkcut-projetar-modulo` ou pedido direto): pule para o passo 3 com o componente como único item; antes, `linkcut-analista-ds` confirma que nenhum existente cobre (estender > criar).
- **Revisão de uso** (uma tela/branch): `linkcut-analista-ds` só nos arquivos informados, checklist de `references/checklist-ds.md`.

## Fluxo
1. **Auditar**: `linkcut-analista-ds` com `references/base-ds.md` e `references/checklist-ds.md`. Grava `docs/planos/design-system/<NN>-auditoria.md` (achados por severidade, com evidência). Você lê.
2. **Priorizar** com o desenvolvedor: backlog em tabela (item, severidade, esforço P/M/G, impacto, consumidores afetados). Sugira 1 a 3 itens para a próxima rodada. **Pare** até ele escolher.
3. **Plano da rodada** em `docs/planos/design-system/<NN>-rodada-<n>.md`: arquivos, o que muda, o que não tocar, consumidores a conferir, critério de pronto (comandos + o que ver na tela; não há Storybook). Pergunte quem implementa e **pare**.
4. **Executar**: Cursor (prompt abaixo) ou `linkcut-implementador`.
5. **Verificar**: `linkcut-verificador` nos arquivos alterados; você confere `git status` e `git diff --stat` e o diff dos arquivos inesperados. Mudança sistêmica: `linkcut-explorador` faz grep de todos os consumidores do valor antigo.
6. **Registrar**: atualize `references/base-ds.md` com o padrão novo (o que passou a valer) e marque o item no backlog.

## Saída
```text
Modo: auditoria | componente novo | revisão de uso
Arquivos: <caminhos em docs/planos/design-system/>
Achados: <N bloqueante | N importante | N menor>
Rodada atual: <itens> | Implementador: Cursor | este chat
Validação: <ok | falhas>
Commit (você): <passos; sem executar>
```

## Prompt para o Cursor
```text
Execute exatamente o plano em <caminho absoluto da rodada>. Não saia dos arquivos listados, não altere valor de token existente nem API pública de componente fora do plano. Rode os comandos do critério de pronto. Ao terminar, faça commit (mensagem em inglês, Conventional Commits) e git push -u origin <sua branch> só na sua própria branch cursor/*, criada a partir da main atualizada. Não faça merge na main, não abra PR, não use force, rebase nem amend de commit publicado, e nunca commite .env. Pare ao terminar, mostrando o resultado, a branch e o hash do commit.
```
