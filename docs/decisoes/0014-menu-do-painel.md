# 0014. Menu inferior do painel e página inicial enxuta

- **Status:** Em execução
- **Data da decisão:** 2026-12-24
- **Origem:** chat com o dono, skill `linkcut-projetar-modulo`
- **Base:** nenhum ADR novo. Relacionadas: 0008 (acesso do barbeiro) e 0012 (a Comanda entra na folha "Mais").

## 1. Contexto
O dono achou a página inicial poluída: "Novo agendamento, Ver agenda em grade, Comissão tudo em lista, isso não é uma boa usabilidade". Pediu um menu suspenso embaixo, atalho para Configurações nele e efeitos que não pesem.

## 2. Decisões do dono
- Menu inferior flutuante com Início, Agenda, Novo (+), Ajustes e Mais.
- Aparece em todas as telas do painel, menos no onboarding, e dá lugar à barra Salvar.
- Página inicial com a agenda primeiro e o resumo financeiro em um cartão só.
- Configurações continua também no topo.
- Efeitos leves, sem biblioteca, desligados com `prefers-reduced-motion`.

## 3. Referências
Spec com desenho e critérios: [`02-spec.md`](../planos/menu-do-painel/02-spec.md).

## 4. Como aplicar
Detalhe em [`03-tarefas.md`](../planos/menu-do-painel/03-tarefas.md).

- [x] **P1 — Menu (T1).** **Aceite:** AC1 a AC6 e AC9 com testes; gates do frontend verdes.
- [x] **P2 — Página inicial (T2).** **Aceite:** AC7 com testes; gates verdes.
- [x] **P3 — Efeitos (T3).** **Aceite:** AC8 com teste; gates verdes.

## 5. Fora do escopo
Menu da área do cliente, telas de Comanda, menu personalizável, mudanças nas abas de Configurações e notificações no menu.

## 6. Perguntas abertas
Nenhuma. Em execução no chat com o dono: a rotina não executa esta decisão.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-24 — chat com o dono (branch `claude/goofy-sutherland-ae5cdc`)
- P1 a P3 aplicados. Suíte do frontend: 918 testes verdes; typecheck e build verdes.
- Revisão independente em `docs/planos/menu-do-painel/07-revisao.md`: os dois achados importantes foram corrigidos (o aviso com "Desfazer" não rouba mais toques do menu; abrir e fechar uma folha não volta a página ao topo, `scrollBehavior` em `router.ts`). Dos menores, corrigidos M2, M3, M4 e M6; M1 esclarecido no AC5; M5 fica (são registros antigos da rotina).
- Navegador, conta de demonstração da dona: 320 px (cabe com qualquer item ativo), 375 e 1280 px, claro e escuro, voltar do celular, Esc, barra Salvar.
- Não visto no navegador, só em teste automatizado: conta de barbeiro, aviso "Desfazer" real e movimento reduzido. Também não testado em iPhone.
- Nenhuma biblioteca nova.
