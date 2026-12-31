# Decisões para executar

Esta pasta é a passagem entre os dois chats do linkcut e a porta de entrada da rotina diária. O detalhe de cada módulo (spec, tarefas, gates, revisão) fica em [`docs/planos/`](../planos/README.md); a decisão daqui aponta para lá.

- **Chat do arquiteto:** conversa com o dono, decide e escreve aqui o que foi decidido e como aplicar. Usa a skill `arquiteto-software`.
- **Chat executor:** lê esta pasta, confere o que já está no código, implementa o que falta e devolve o feedback no próprio arquivo. Usa a skill `executar-decisoes`.

O executor não decide nada que não esteja escrito aqui. Se faltar informação, ele para naquele passo e pergunta.

## Como escrever uma decisão (chat do arquiteto)
1. Copie `_modelo.md` para `NNNN-titulo-em-kebab-case.md`, com o próximo número livre.
2. Preencha as seções 1 a 6. Em "Como aplicar", cada passo precisa de um critério de aceite.
3. Adicione uma linha na tabela abaixo, com status `Decidido`.
4. Faça commit na `main` (ou numa PR) para o executor enxergar.
5. Uma mudança de rumo vira um arquivo novo, que substitui o antigo. Ajuste a decisão antiga só enquanto ela estiver `Decidido`; depois disso, não.

Decisões de arquitetura grandes continuam virando ADR em `docs/adr/`. O arquivo daqui aponta para o ADR e detalha a execução.

## Status
| Status | Significado |
|---|---|
| `Rascunho` | Spec em `docs/planos/<modulo>/` esperando o dono responder as perguntas. **Não executar.** |
| `Decidido` | Pronto para executar |
| `Em execução` | O executor aplicou parte dos passos |
| `Bloqueado` | O executor parou por uma pergunta aberta (ver a seção "Execução" do arquivo) |
| `Aplicado` | Todos os passos feitos e verificados |
| `Substituído por NNNN` | Uma decisão mais nova tomou o lugar desta |

## Decisões
| # | Decisão | Status | Branch / PR |
|---|---|---|---|
| [0001](0001-filiais-e-equipe.md) | Filiais e equipe: estrutura completa (organização, unidades, equipe, agenda por barbeiro e comissão) | Aplicado | `claude/practical-wozniak-auyi2x` (P1–P6 pelo Cursor, revisado em 24/11); P4 frontend pela 0002; LGPD e trava das contas em `claude/charming-euler-dh3nfa` (02/12) |
| [0002](0002-filiais-e-equipe-telas.md) | Filiais e equipe de ponta a ponta: telas que faltam (P4 frontend e "Nova filial") | Aplicado | `claude/decision-0002-branch-screens`, mergeado na `main` em 25/11 (sem PR) |
| [0003](0003-transferencia-e-emprestimo-de-barbeiro.md) | Transferência e empréstimo de barbeiro entre filiais (horário novo no destino, estender, encerrar, tornar definitivo) | Aplicado | `claude/charming-euler-dh3nfa` (PR #72), integrada em `claude/rotina-linkcut` (06/12) e mergeada na `main` em 07/12 |
| [0004](0004-privacidade-da-agenda-do-barbeiro.md) | Privacidade da agenda do barbeiro: só os próprios atendimentos; a dona libera a unidade por `see_unit_agenda` e o barbeiro só age nos próprios pedidos ([plano](../planos/privacidade-agenda-barbeiro/03-tarefas.md), 4 tarefas) | Aplicado | P1-P4 na `main` (07/12: `7e6ccba`, `c57daa9`, `9ab7933`, P3 `f5e7a6e`); smoke no navegador com o dono |
| [0005](0005-bloqueios-e-disponibilidade.md) | Bloqueios e disponibilidade: barbeiro bloqueia a própria agenda com a chave da dona, desbloqueio em lote, serviço por dia da semana ([plano](../planos/bloqueios-e-disponibilidade/03-tarefas.md), 8 tarefas) | Aplicado | P1-P8 ✅ (09-11/12); smoke no navegador com o dono |
| [0006](0006-servico-exclusivo-de-barbeiro.md) | Serviço exclusivo de barbeiro ("Corte VIP com Fulano"): barbeiros escolhidos na tela do serviço, agendamento só com eles ([plano](../planos/preco-e-tempo-por-profissional/03-tarefas.md), 5 tarefas) | Aplicado | P1-P5 ✅ (15-16/12; P4 `9bfdbc1`; relatório `planos/preco-e-tempo-por-profissional/09-relatorio.md`); smoke com o dono |
| [0007](0007-agenda-em-grade.md) | Agenda em grade: o dia em colunas por barbeiro, cores, bloquear e cancelar pela grade ([plano](../planos/agenda-em-grade/03-tarefas.md), 11 tarefas) | Aplicado | T1 ✅ (Cursor, revisada 07/12), P2 ✅ (21/12, `520c453`), T2b ✅ (21/12, `5265e64`), P3 ✅ (21/12, `e8e42cd` dona, `a9a9c90` barbeiro), P4 ✅ (22/12, `ac57f18`), P5 ✅ (22/12, `c629929`), P6 ✅ (22/12, `2714625`), P7 ✅ (23/12, `73b032d`), P8 ✅ (23/12, `bce6ad3`), P9 ✅ (23/12, `af42930`), P10 ✅ (24/12, `7357bb2`), P11 ✅ (24/12, `09aa54b`; relatório `planos/agenda-em-grade/09-relatorio.md`); smoke com o dono |
| [0008](0008-telas-da-dona-so-para-a-dona.md) | Telas da dona só para o dono da conta: o barbeiro da equipe não altera página, horários, produtos, avaliações, despesas nem onboarding; o barbeiro individual (dono) continua ([plano](../planos/telas-da-dona/03-tarefas.md), 4 tarefas) | Aplicado | P1-P3 na `main` (08/12: T1 `dcbab5e`, T2 `b64fa93`, T3 `6aa678b`, T4 registros); smoke no navegador com o dono |
| [0009](0009-agendar-na-origem-depois-do-emprestimo.md) | Durante um empréstimo, a origem aceita clientes com o barbeiro para depois da volta; o formulário avisa para deixar folga; estender e tornar definitivo recusam por cima desses atendimentos | Aplicado | P1-P4 ✅ na `main` (08-09/12: `1507c08`, `6c69d60`, `0c3165e`; fechamento 09/12 13:45); falta o smoke com o dono ([relatório](../planos/agendar-na-origem/09-relatorio.md)) |
| [0010](0010-conta-e-acesso.md) | Conta e acesso: removido perde o acesso, trocar a própria senha, lixeira "Removidos", ficha com telefone e aniversário, trocar o dono da conta ([plano](../planos/conta-e-acesso/03-tarefas.md), 11 tarefas) | Aplicado | P1 ✅ (11/12, `2489657`), P2 ✅ (12/12, `4710eee`), P3 ✅ (12/12, `a32d045`), P4 ✅ (12/12, `29bfa14`), P5 ✅ (13/12, `abc69bb`), P6 ✅ (13/12, `c5ae21d`), P7 ✅ (13/12, `13c8452`), P8 ✅ (14/12, `f46a22a`), P9 ✅ (14/12, `6235921`), P10 ✅ (15/12, `ebcea87`), P11 ✅ (15/12, `8889770`); aplicado em 15/12, smoke com o dono |
| [0011](0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) | Agenda: a dona cria pelo painel, série recorrente, encaixe e exceção de jornada ([plano](../planos/agenda-recorrente-e-encaixe/03-tarefas.md), 17 tarefas) | Aplicado | P1 ✅ (17/12, `979c063`), P2 ✅ (17/12, `e71ee84`), P3 ✅ (17/12, `577663f`), P4 ✅ (18/12, `26846f6`), P5 ✅ (18/12, `bf5f279`), P6 ✅ (18/12, `27dc893`), P7a ✅ (18/12, `73914c9`), P7 ✅ (18/12, `4ba9c04`), P8 ✅ (19/12, `9bb9be0`), P9 ✅ (19/12, `9647fc1`), P10 ✅ (19/12, `a63e742`), P11 ✅ (19/12, `cf511cd`), P12 ✅ (20/12, `8b26ed6`), P13 ✅ (20/12, `8728e57`), P14 ✅ (20/12, `bcceebd`), P15 ✅ (21/12, `3b6d41c`); P16 ✅ (24/12, `698d1df`); próximo P17; P17 ✅ (24/12, `ecdaca3`; relatório `planos/agenda-recorrente-e-encaixe/09-relatorio.md`); smoke com o dono |
| [0012](0012-comanda.md) | Comanda no domínio novo `Sales` (ADR 0004): itens, pagamentos registrados, gorjeta, cortesia, desconto ([plano](../planos/comanda/03-tarefas.md), 17 tarefas) | Em execução | T1-T3 ✅ (Cursor, revisadas 07/12); T4, T4b e T5 ✅ (24 e 25/12, rotina; F1 completa); T6 ✅ (29/12, `72ac5f8`); T7 ✅ (29/12, `476d418`); T7b ✅ (29/12, `bc37ce7`); T8 ✅ (30/12, `6c4b671`, lista de comandas); T9 ✅ (30/12, `5c96d0d`, tela da comanda); **T10 ✅ (30/12, `8d58f2a`, entrada pela agenda): a F2 e o MVP fecharam, 12 de 17 tarefas**; resta a F3 (T11 a T15, conta completa), fora do MVP |
| [0013](0013-escolha-do-barbeiro-com-foto.md) | Escolha do barbeiro com foto: cards em retrato no agendamento (referência Figma), foto do barbeiro pelo `Image` existente, dono troca no painel de equipe ([plano](../planos/escolha-do-barbeiro/03-tarefas.md), 6 tarefas) | Em execução | T0 ✅ (gate do arquiteto, 08/12); T1-T5 pelo **Cursor**, revisadas pelo Claude: a rotina não executa esta decisão |
| [0014](0014-menu-do-painel.md) | Menu inferior flutuante do painel e página inicial enxuta ([plano](../planos/menu-do-painel/03-tarefas.md), 3 tarefas) | Em execução | No chat com o dono (branch `claude/goofy-sutherland-ae5cdc`): a rotina não executa esta decisão |
| [0015](0015-caixa-diario.md) | Caixa diário no domínio novo `Cashier`: abrir, movimentos, vale, fechar com conferência, histórico e reabrir ([plano](../planos/caixa-diario/03-tarefas.md), 15 tarefas) | Em execução | Pela rotina (25/12, revisável). P1 ✅ (`1a26899`), P2 ✅ (`e001ccc`), P3 ✅ (T3 `2ddf4d6`, T3b `18f5a8e`), P4 ✅ (`43dbde8`), P5 ✅ (`f4eacef`), P6 ✅ (`2a5045a`, primeira tela), P7 ✅ (`6bd6ff5`, movimento e fechamento pela tela); P8 ✅ (`9ec1747`, histórico, detalhe e reabrir); P9 ✅ (`2943de9`, Fase A fechada); P13 e P14 (Fase C, "Concluir" com pagamento) e P10 a P12 estão liberadas: a 0012 T7b e a T9 fecharam (a P1 do dono virou o ADR 0005). P10 ✅ (30/12, `267050e`): o dinheiro da comanda entra no caixa e o caixa fechado trava remover pagamento e descartar comanda. **P11 ✅ (31/12, `101f3b4`): o dinheiro recebido sem caixa aberto aparece como "fora do caixa" e pode ser puxado para o caixa aberto; o detalhe lista as vendas em dinheiro em 1 consulta. **P11b ✅ (31/12, `6d546e6`): em caixa reaberto o "fora do caixa" passou a respeitar a R6, e não puxa mais o dinheiro dos dias seguintes (decisão A da rotina, D25 nova na spec).** Falta só a P12 (front) para fechar a Fase B. Próxima P12 |
