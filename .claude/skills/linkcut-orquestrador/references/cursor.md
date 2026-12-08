# Cursor como executor

**Só quando o dono pedir no chat.** O padrão é este chat executar com o `linkcut-implementador` (decisão de 2026-12-05).

O Cursor implementa, commita e dá push **só na própria branch** `cursor/*` (decisão do dono de 2026-12-08: sem push o Claude não enxerga o trabalho, que roda em agente de nuvem). O orquestrador decide, revisa a branch (`git fetch` + diff contra a `main`) e faz o merge na `main`. O Cursor **não** decide, **não** faz merge na `main`, **não** abre PR, **não** usa force/rebase/amend de commit publicado.

## Prompt da tarefa (`docs/planos/<modulo>/05-cursor-tarefa-<n>.md`)

Quem gera: `linkcut-projetista`, a partir de `03-tarefas.md` e da spec. O orquestrador só entrega ao dono.

Preencha os `<>` com caminhos absolutos. Os ACs vão **literais**, nunca resumidos.

```text
Você é o executor do linkcut (Laravel 12 + Vue 3). Execute SÓ a tarefa <n> do módulo <módulo>.

LEIA ANTES: CLAUDE.md, .cursor/rules/, a spec <caminho 02-spec.md>,
o plano <caminho 03-tarefas.md> (tarefa <n>) e a decisão docs/decisoes/<NNNN>.md.

ACs DESTA RODADA (literais):
<AC1 …>
<AC2 …>

ARQUIVOS QUE PODE CRIAR/EDITAR: <lista>
NÃO TOCAR: <lista> · nenhum outro arquivo. Se precisar de outro, PARE e escreva o motivo no relatório.

REGRAS: código em inglês; textos de tela só via i18n (pt-BR.ts); Actions + Data do Spatie (sem Form Request,
JsonResource, Repository); erro pelo envelope; domínio não importa domínio (Orchestrator para fluxo cruzado);
leitura por tenant/unidade com teste de isolamento; throttle em rota pública; testes AAA para cada AC.
Não decida nada que não esteja escrito: dúvida = pare naquele item, registre a pergunta e siga no que for independente.
NÃO abra nem commite .env. NÃO faça merge na main, PR, force, rebase nem amend de commit publicado.
AO FINAL: commit (inglês, Conventional Commits) e git push -u origin <sua branch cursor/*>, criada a partir da main atualizada.

TESTES EXIGIDOS: <AC → arquivo de teste e o que ele prova>

CHECAGENS (rode e cole o resultado real, sem inventar):
cd backend && vendor/bin/pint --test && php artisan test
cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build

AO TERMINAR, escreva em <caminho 05-cursor-tarefa-<n>.md>, seção "Relatório do Cursor":
1. arquivos criados/alterados; 2. cada AC → teste que prova (arquivo › método) ou "não feito";
3. saída resumida de cada checagem (número de testes, erros); 4. o que NÃO foi feito e por quê;
5. suposições que você fez; 6. perguntas para o dono.
Commite também esse relatório, dê push e informe a branch e o hash. Depois pare. Não comece outra tarefa.
```

## Prompt de correção (`05-cursor-tarefa-<n>-correcao-<c>.md`)

```text
Corrija SÓ os itens abaixo da tarefa <n> do módulo <módulo>. Mesmas regras e mesma lista de arquivos do
<caminho 05-cursor-tarefa-<n>.md>.
<item 1: arquivo:linha · o que está · o que deve ficar · teste que tem de passar>
Rode as checagens, atualize o relatório (seção "Correção <c>"), commite e dê push na mesma branch `cursor/*` e pare.
```

## Acompanhar (quando o dono avisa que o Cursor terminou)

1. O orquestrador lê o relatório do Cursor e roda `git status --short` / `git diff --stat`.
2. `linkcut-explorador` confere cada afirmação do relatório no diff (arquivo, rota, teste existe?) e
   `linkcut-verificador` roda as checagens que o Cursor disse ter rodado. Divergência → `alucinacoes.md`
   (quem: Cursor), com o texto afirmado e a realidade.
3. Relatório ausente ou vazio: segue a conferência pelo diff e registra "Cursor não relatou".
4. Siga a Fase 5 (gates) e a Fase 6 (fechar) do SKILL.md.

## Quando o dono pede o Cursor
O orquestrador gera o prompt e para. Mesmo pedido, avise em uma linha se a tarefa mexe em fronteira entre domínios,
migração com dado existente ou segurança/LGPD: nesses casos este chat é mais seguro. A decisão é do dono.
