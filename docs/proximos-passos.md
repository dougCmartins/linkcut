# linkcut: próximos passos

**Situação (29/10):**
- A Etapa 11 está na `main` (#40–#46), com o login com Google desligado até haver as chaves.
- Os módulos 2.1 (links livres, #47) e 2.2 (avaliações, #48) estão feitos.
- O 2.3 (vitrine) está pronto: o barbeiro cadastra em Configurações → Produtos, e o cliente vê na aba "Produtos" em `/:slug/account/products`.
- Depois vem a **Equipe** (seção 5), a próxima etapa grande.
- O mapa do sistema está em `docs/arquitetura.md`.
- **2026-11-20:** P1–P3 + P4 backend (agenda por barbeiro) na branch `claude/practical-wozniak-auyi2x` — **não revisados**; P4 frontend ainda pendente; depois P5 (comissão).
- **2026-11-21:** P5 backend (comissão configurável: regras, ajustes, foto, fechamento, relatório/CSV) na mesma branch — **não revisado**; frontend P5 pendente; depois P6.
- **2026-11-23:** P5 frontend (tela `/painel/comissao`: regras, ajustes, simulador, relatório, fechar/reabrir) na mesma branch — **não revisado**; pendentes: LGPD de comissões, P4 frontend e P6.
- **2026-11-23:** P6 (relatórios da marca: Action do Orchestrator só para a dona, `/painel/marca`, opção "Todas as unidades" no seletor) no branch `cursor/cloud-agent-1795474739908-iadbz` — **não revisado**; pendentes: LGPD de comissões e P4 frontend.
- **2026-11-25:** decisão [0002](decisoes/0002-filiais-e-equipe-telas.md): fecha o P4 frontend (cliente escolhe barbeiro, horários/serviços/bloqueios, passar atendimento) e cria a tela "Nova filial". Antes das telas, P0 trava a criação de filial só para a dona (hoje um barbeiro consegue pela API).
- **2027-01-02 (08:46):** decisão [0015](decisoes/0015-caixa-diario.md) em execução: **T13 ✅ (`6d57c9b`) abriu a Fase C** — a rota nova `POST schedule/requests/{id}/complete-with-payment` conclui o atendimento e registra, na mesma transação, o pagamento do que falta pagar na comanda (valor calculado pela API; o que o cliente enviar é ignorado). O "Concluir" de um toque **não mudou**. Sem tela ainda: a interface é a T14. Backend com **1315 testes e 7246 asserções, 0 falhas**; revisão **APROVADA**, 0 bloqueantes e 0 importantes. **O bloqueio que a tarefa carregava não era real:** o teto de 15 consultas do ADR 0004 é do `CloseTab`, que segue em 14 (15 com desconto) — a consulta a mais do dinheiro fica na rota nova, fora do teto; a resposta do dono continua sendo precisa, mas **para a 0012 T13**, que é outra tarefa. **15 de 16 tarefas.** Próximo: 0015 **T14** (front da Fase C), agora liberada.
- **2027-01-01 (13:46):** decisão [0012](decisoes/0012-comanda.md), **T12 ✅ (`8007757`)**: a conta completa da comanda ganhou rota — `PATCH sales/tabs/{id}/items/{itemId}` (cortesia, desconto de item, valor) e `PUT sales/tabs/{id}/discount`, **as duas só da dona**, mais a gorjeta como `kind` novo (fora da receita e sem comissão) e a base da comissão como `charged − tab_discount_share` dos serviços. Backend com **1279 testes, 0 falhas**; fechamento de 20 itens **inalterado** (14, ou 15 com desconto — teto de 15 do ADR 0004 de pé). A revisão reprovou o primeiro ciclo por um caminho de dinheiro sem teste: **o custo do serviço em cortesia ainda deduzia da base da comissão** com o ajuste "Custo do serviço" ativo, então o serviço de graça baixava a base do cobrado; corrigido. **15 de 18 tarefas.** Próximo: a **T13 continua travada** pelo teto (precisa da resposta do dono), então a fila segue para a **T14** (front da conta completa) ou para a **0015 Fase C**.
- **2027-01-01 (08:46):** decisão [0012](decisoes/0012-comanda.md) em execução: **T11c (`58ea4aa`) destrava a T12** — o fechamento da comanda passou a ler o agendamento **uma vez só, com trava**, em vez de duas; a data é conferida na linha já travada, dentro da transação. Tarefa de custo, **sem mudança de comportamento**: 15 → **14** consultas, e 16 → **15** com desconto da comanda, o que traz o caminho com desconto de volta para dentro do teto de 15 do ADR 0004 — **sem alterar o ADR**. Backend com 1263 testes, 0 falhas; G7 medido por dois agentes em separado. Próximo: 0012 T12 (conta completa no `Orchestrator/Tab`), que **não pode somar consulta ao fechamento** (folga 0 com desconto). A **T13 segue travada** pelo teto: a conferência de período soma 2 ou 3 consultas.
- **2026-12-30 (18:45):** decisão [0015](decisoes/0015-caixa-diario.md) em execução: **T10 (`267050e`) abriu a Fase B** — o pagamento em dinheiro da comanda entra no caixa aberto, e o caixa fechado trava remover pagamento e descartar comanda (409 `CASH_SESSION_CLOSED`). Backend com 1222 testes, 0 falhas; fechamento da comanda segue em 15 consultas, no teto do ADR 0004. Próximo: 0015 T11, depois T12 (fecha a Fase B). **Antes da T13, responder sobre o teto de consultas** (painel).
- **2026-12-30 (18:45):** decisão [0012](decisoes/0012-comanda.md) em execução: **T10 (`8d58f2a`) fecha a Fase 2 e o MVP do módulo** — o cartão de atendimento confirmado de hoje ganhou o botão "Comanda", que abre a comanda daquele atendimento; o "Concluir" de um toque não mudou. Backend e frontend com suíte completa verde (1208 e 1211 testes, 0 falhas). Smoke de 6 passos com o dono (`planos/comanda/00-status.md`). Próximo: 0015 T10 (caixa, Fase B) e, depois, a F3 da comanda.
- **2026-12-30 (13:45):** decisão [0012](decisoes/0012-comanda.md) em execução: T9 (tela da comanda: produtos, pagamentos, fechar, reabrir e descartar, `5c96d0d`) na `main`; a tela provisória saiu. Smoke com o dono (`planos/comanda/00-status.md`). Próximo: T10 (entrada pela agenda), que fecha a F2 e o MVP.
- **2026-12-22 (18:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T6 / P6 (`AgendaGrid`, estrutura, `2714625`) na `main`. Próximo: T7 (eventos, cores e acessibilidade).
- **2026-12-22 (13:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T5 / P5 (front base da grade, `c629929`) na `main`. A rota `/painel/agenda` existe, sem tela até a T8. Próximo: T6 (`AgendaGrid`, estrutura).
- **2026-12-26 (chat):** B-0022 corrigido: duas abas abertas com a sessão vencida não deslogam mais a pessoa.
- **2026-12-24 (chat):** bugs B-0014 a B-0017 corrigidos (aviso no aparelho, admin com acesso total, cores em `/account`, Confirmar/Recusar na agenda). B-0018 (gravação na unidade errada após renovar a sessão) também corrigido.
- **2026-12-23 (08:45):** bugs B-0009 (barbeiro de filial sem painel, `f213c08`) e B-0002 (dependências do backend, `f4587d9`) corrigidos; decisão [0007](decisoes/0007-agenda-em-grade.md): T7 (`73b032d`) na `main`. Próximo: T8.
- **2026-12-23 (13:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T8 / P8 (tela `/painel/agenda`, `bce6ad3`) na `main`. Smoke com o dono (`planos/agenda-em-grade/06-gates-tarefa-8.md`). Próximo: T9 (bloquear e desbloquear).
- **2026-12-23 (18:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T9 / P9 (bloquear e desbloquear pela grade, `af42930`) na `main`. Smoke com o dono (`planos/agenda-em-grade/07-revisao-tarefa-9.md`). Próximo: T10.
- **2026-12-24 (13:45, 2ª tarefa):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: T16 / P16 (agendar e cancelar série pela grade, `698d1df`) na `main`. Smoke com o dono (`planos/agenda-recorrente-e-encaixe/07-revisao-tarefa-16.md`). Próximo: T17, que fecha o módulo.
- **2026-12-24 (13:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) **aplicada**: T11 / P11 (acabamento, `09aa54b`) na `main`. Smoke no aparelho com o dono (`planos/agenda-em-grade/07-revisao-tarefa-11.md`). Próximo: 0011 T16 e T17.
- **2026-12-24 (08:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T10 / P10 (cancelar pela grade e avisar no WhatsApp, `7357bb2`) na `main`. Smoke com o dono (`planos/agenda-em-grade/07-revisao-tarefa-10.md`). Próximo: T11 (acabamento), depois 0011 T16 e T17.
- **2026-12-22 (08:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T4 / P4 (cancelar pela equipe, `POST schedule/requests/{id}/cancel`, `ac57f18`) na `main`. Próximo: T5 (front base da grade).
- **2026-12-21 (18:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T3b (`GET schedule/grid` para o barbeiro, `a9a9c90`) na `main`. Próximo: T4 (cancelar pela equipe), depois T5.
- **2026-12-21 (13:45):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: T2b (agendamentos e colunas do dia, `5265e64`) e P3 (`GET schedule/grid` para a dona, `e8e42cd`) na `main`. Próximo: T3b (barbeiro), depois T4.
- **2026-12-21 (08:45, 2ª tarefa):** decisão [0007](decisoes/0007-agenda-em-grade.md) em execução: tarefas revisadas pelo Fable (T2b e T3b criadas, contrato para a 0011 T16) e P2 (jornada do dia com exceção e bloqueios em lote, `520c453`) na `main`. Próximo: T2b ou T4, depois T3.
- **2026-12-21 (08:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: P15 (`services_off_grid` e aviso na aba Agenda, `3b6d41c`) na `main`. Smoke com o dono (`planos/agenda-recorrente-e-encaixe/00-status.md`). Próximo: P17 (acabamento); P16 espera a 0007.
- **2026-12-19 (08:45):** bug B-0001 corrigido (`npm audit` do front sem high/critical: vue-i18n 11.5.2, vite 8.4.4, `cb36f89`); decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: P8 (botão "Novo agendamento" no painel e rótulo "Encaixe", `9bb9be0`; **corte 1 completo**) e P9 (`POST schedule/appointments/series`, `9647fc1`) na `main`. Smoke do corte 1 com o dono (`planos/agenda-recorrente-e-encaixe/06-gates-tarefa-8.md`). Próximo: P10 (cancelar série).
- **2026-12-18 (18:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: P7a (backend: horários livres do painel recusam como a criação, encaixe não passa da meia-noite, sugestão de cliente com o último e-mail não vazio, `73914c9`) e P7 (tela `/painel/agenda/novo` de avulso e encaixe, `4ba9c04`) na `main`. Smoke com o dono. Próximo: P8 (botão no painel e rótulo "Encaixe").
- **2026-12-18 (08:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: P4 (encaixe só da dona, por cima de choque, intervalo e bloqueio; férias recusam, `26846f6`) e P5 (busca de cliente `GET schedule/clients` no escopo da 0004, `bf5f279`) na `main`. Próximo: P6 (front base).
- **2026-12-17 (18:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: P3 (`POST schedule/appointments`: a dona e o barbeiro criam agendamento confirmado pelo painel, com push e e-mail, `577663f`) na `main`. Próximo: P4 (encaixe).
- **2026-12-17 (13:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: P2 (regra de horário compartilhada `StaffSlotCheck` e `GET schedule/free-times` do painel, `e71ee84`) na `main`. k6 do público com o dono. Próximo: P3 (`POST schedule/appointments`).
- **2026-12-17 (08:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) em execução: P1 (tabela `booking_series` e colunas `series_id`, `is_fit_in`, `created_by_user_id` em `booking_requests`; `CreateBookingRequest` aceita status e cliente sem cadastro; exceções novas, `979c063`) na `main`. Próximo: P2 (horários livres do painel).
- **2026-12-16 (18:45):** decisão [0006](decisoes/0006-servico-exclusivo-de-barbeiro.md) **aplicada**: P4 (link da bio: serviço de um só barbeiro leva direto a ele, `9bfdbc1`) e P5 (passada final: 651 + 608 testes, 0 falhas) na `main`; relatório em `planos/preco-e-tempo-por-profissional/09-relatorio.md`. Smoke de ponta a ponta com o dono. Próximo da rotina: decisão 0011, P1.
- **2026-12-16 (13:45):** decisão [0006](decisoes/0006-servico-exclusivo-de-barbeiro.md) em execução: P3 (tela do serviço: bloco "Quem faz este serviço" na aba Agenda, `b8ef1f5`) na `main`. Smoke com o dono. Próximo: P4 (link da bio).
- **2026-12-16 (08:45):** decisão [0006](decisoes/0006-servico-exclusivo-de-barbeiro.md) em execução: P2 (API da tela do serviço: `GET team/service-staff` e `PUT team/service-staff/{serviceId}`, `5532051`) na `main`. Próximo: P3 (tela do serviço).
- **2026-12-15 (18:45):** decisão [0006](decisoes/0006-servico-exclusivo-de-barbeiro.md) em execução: P1 (barbeiro que não faz o serviço é recusado no agendamento e na disponibilidade; barbeiro novo não herda serviço exclusivo; lista vazia de serviços recusada, `41e6015`) na `main`. Próximo: P2 (API da tela do serviço).
- **2026-12-15 (13:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) **aplicada**: P11 (cartão "Dono da conta" na aba Segurança: pedir, cancelar, aceitar com a senha, recusar, `8889770`) na `main`; relatório em `planos/conta-e-acesso/09-relatorio.md`. Smoke no navegador com o dono. Próximo da rotina: decisão 0006 (serviço exclusivo de barbeiro), P1.
- **2026-12-15 (08:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P10 (dono da conta: aceitar com a senha em transação, recusar; dona antiga vira barbeiro ativo; e-mail aos dois, `ebcea87`) na `main`. Próximo: P11 (tela e fechamento do módulo).
- **2026-12-14 (18:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P9 (dono da conta: pedido com senha, consulta e cancelamento, um pendente por organização, `6235921`) na `main`. Próximo: P10 (aceitar e recusar, backend).
- **2026-12-14 (13:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P8 (tela da ficha: "Editar ficha" só da dona, telefone e aniversário, 422 no campo, `f46a22a`) na `main`. Próximo: P9 (dono da conta: pedido, consulta e cancelamento, backend).
- **2026-12-13 (18:46, 2º disparo):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P7 (ficha com telefone e aniversário, backend: `PATCH /api/team/staff/{id}` só da dona, fora da API pública, na exportação, `13c8452`) na `main`. Próximo: P8 (ficha: tela).
- **2026-12-13 (18:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P6 (tela "Senha" na aba Segurança, sessão nova guardada, outra aba não desloga o aparelho, `c5ae21d`) na `main`. Próximo: P7 (ficha: telefone e aniversário, backend).
- **2026-12-13 (08:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P5 (trocar a própria senha, backend: `POST /api/me/password`, outras sessões encerradas, limite de tentativas, `abc69bb`) na `main`. Próximo: P6 (tela da senha).
- **2026-12-12 (18:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P4 (tela da lixeira: abas Ativos/Removidos, remover com confirmação, lista do 409, restaurar, `29bfa14`) na `main`. Próximo: P5 (trocar a própria senha: backend).
- **2026-12-12 (13:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P3 (remover recusado com atendimentos futuros, restaurar recusado com `STAFF_ACTIVE_ELSEWHERE`, `a32d045`) na `main`. Próximo: P4 (tela da lixeira).
- **2026-12-12 (08:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P2 (lixeira: `removed_at` com backfill, remover/restaurar, marca limpa ao religar, `4710eee`) na `main`. Próximo: P3 (recusa com atendimentos futuros e `STAFF_ACTIVE_ELSEWHERE`).
- **2026-12-11 (18:45):** decisão [0010](decisoes/0010-conta-e-acesso.md) em execução: P1 (removido perde o acesso: sessões revogadas, login/refresh com 403 `STAFF_INACTIVE`, `2489657`) na `main`. Próximo: P2 (lixeira, `removed_at` e backfill).
- **2026-12-11 (13:45):** decisão [0005](decisoes/0005-bloqueios-e-disponibilidade.md) **aplicada**: P8 ("Minha agenda" do barbeiro com a chave, aviso de conflito, `4283d5f`) na `main`; relatório `planos/bloqueios-e-disponibilidade/09-relatorio.md`. Falta o smoke no navegador com o dono. Próximo da rotina: 0010 T1 (removido perde o acesso).
- **2026-12-11 (08:45):** decisão [0005](decisoes/0005-bloqueios-e-disponibilidade.md) em execução: P6 (dias do serviço marcados em chips na tela de serviços e no bloqueio semanal, `6586d75`) na `main`. Próximo: P8 ("Minha agenda" do barbeiro), que fecha a 0005.
- **2026-12-10 (18:45):** decisão [0005](decisoes/0005-bloqueios-e-disponibilidade.md) em execução: P5 (serviço só em certos dias da semana, backend: disponibilidade e agendamento público respeitam os dias, `6c7a2d2`) na `main`. Próximo: P6 (dias no serviço, front).
- **2026-12-10 (13:45):** decisão [0005](decisoes/0005-bloqueios-e-disponibilidade.md) em execução: P3 (criar bloqueio avisa quantos agendamentos conflitam, `8a6543a`) e P4 (desbloqueio em lote, `e27e006`) na `main`. Próximo: P5 (serviço por dia da semana, backend).
- **2026-12-10 (08:45):** decisão [0005](decisoes/0005-bloqueios-e-disponibilidade.md) em execução: P2 (barbeiro com a chave gerencia só os próprios bloqueios, na unidade atual; `e9e6285`) na `main`. Próximo: P3 (aviso de conflito) ou P5.
- **2026-12-09 (18:45):** decisão [0005](decisoes/0005-bloqueios-e-disponibilidade.md) em execução: P1 (chave `manage_own_blocks` e coluna `available_weekdays`, `2538547`) e P7 (toggle da chave na Equipe, `45fb37c`) na `main`. Próximo: P2 (autorização dos bloqueios e isolamento).
- **2026-12-09 (13:45):** decisão [0009](decisoes/0009-agendar-na-origem-depois-do-emprestimo.md) **aplicada**: P4 (regressão completa verde, `09-relatorio.md` e registros). Falta o smoke no navegador com o dono. Próximo da rotina: 0005 (bloqueios e disponibilidade).
- **2026-12-09 (08:45):** decisão [0009](decisoes/0009-agendar-na-origem-depois-do-emprestimo.md) em execução: P2 (estender e tornar definitivo recusam com 409 e a lista quando a origem já tem atendimentos com o barbeiro, `6c69d60`) e P3 (aviso de folga na data de fim no formulário e em "Movimentos ativos", `0c3165e`) na `main`. Próximo: P4 (fechamento) e depois a 0005.
- **2026-12-08 (18:45):** decisão [0009](decisoes/0009-agendar-na-origem-depois-do-emprestimo.md) em execução: P1 na `main` (a página pública da origem oferece o barbeiro emprestado a partir do dia seguinte ao fim do empréstimo, `1507c08`). Próximo: P2 (estender e tornar definitivo recusam por cima dos atendimentos da origem), P3 (aviso na tela) e P4.
- **2026-12-08 (13:45):** decisão [0008](decisoes/0008-telas-da-dona-so-para-a-dona.md) **aplicada**: P2 (o app esconde Despesas e deixa só a aba "Segurança" em Configurações para o barbeiro da equipe, `6aa678b`) e P3 (regressão completa e registros). Falta o smoke no navegador com o dono. Próximo da rotina: 0009 (agendar na origem depois do empréstimo).
- **2026-12-08 (08:45):** decisão [0008](decisoes/0008-telas-da-dona-so-para-a-dona.md) em execução: P1 na `main` (o barbeiro da equipe recebe 403 ao alterar página, horários, tema, imagens, portfólio, produtos, avaliações e despesas, ao listar despesas e ao concluir o onboarding; `dcbab5e`, `b64fa93`). Próximo: P2 (esconder Despesas e as abas da barbearia no app) e P3.
- **2026-12-07 (18:45):** decisão [0004](decisoes/0004-privacidade-da-agenda-do-barbeiro.md) **aplicada**: P4 (o barbeiro só aceita/recusa os próprios pedidos, `9ab7933`) e P3 (chave e isolamento ponta a ponta, `f5e7a6e`). Falta o smoke no navegador com o dono. Próximo da rotina: 0008 (telas da dona só para a dona).
- **2026-12-07:** decisão [0004](decisoes/0004-privacidade-da-agenda-do-barbeiro.md) em execução: P1 e P2 na `main` (o barbeiro vê só os próprios pedidos e a agenda de hoje; a dona libera a unidade pela chave `see_unit_agenda`). Próximo: P4 (aceitar/recusar só os próprios) e P3 (prova ponta a ponta e smoke).
- **2026-12-06:** decisão [0003](decisoes/0003-transferencia-e-emprestimo-de-barbeiro.md) aplicada e integrada com a `main` na branch `claude/rotina-linkcut`, esperando o merge (transferência e empréstimo de barbeiro, volta automática com aviso à dona, retorno manual, "Comissão que ele vê"). Próximo: as perguntas do [painel](planos/README.md) (P2, P3, preço D1/D2).
- **2026-11-25:** 0002 aplicada (P0 a P4) no branch `claude/decision-0002-branch-screens`: só a dona cria filial, tela "Nova filial", cliente escolhe o barbeiro ("qualquer um" divide o trabalho), agenda do barbeiro com intervalo e bloqueios, passar atendimento. Próximo: LGPD de barbeiros/convites/comissões/organização (antes de divulgar) e a [0003](decisoes/0003-transferencia-e-emprestimo-de-barbeiro.md).

**Para quem é:** este documento é o roteiro para continuar o trabalho, inclusive no Cursor. Cada item vira uma PR. Depois, cada PR passa pela revisão do Claude.

---

## 0. Regras do projeto (o Cursor deve seguir)
Leia `CLAUDE.md`, `.cursor/rules/` e `GUIA_ENGENHARIA_LIMPA.md`. Na prática:

**Geral**
- **Idioma:** o código é todo em inglês. Os textos da tela vão em `frontend/src/i18n/pt-BR.ts`. Docs e PRs em português.

**Backend** (`backend/src/Domain/<Domínio>/`)
- **Estrutura:** `Actions/` (uma ação, um `handle()`), `Data/` (Spatie Data, nada de FormRequest/JsonResource), `Models/`, `Controllers/` finos, `Routes/api.php`, `Tests/Feature` e `Tests/Unit`.
- **Orquestração:** o que junta domínios vai em `Domain/Orchestrator/<Fluxo>/Actions`.
- **Multi-tenant:**
  - models com tenant usam o trait de tenant (`TenantScope`) e `CurrentTenant`;
  - a hora local vem do `TenantClock`;
  - rotas públicas usam o middleware `tenant.slug`.
- **Erros:** no formato envelope que já existe (`code` + `message`). As exceções seguem o padrão das que já estão em `Exceptions/`.
- **Rotas:**
  - rotas públicas levam `throttle:public`;
  - leituras públicas das configurações passam pelo `PublicSettingsCache` (`Domain/Settings/Support`);
  - quem grava configurações chama `forget()`.
- **Testes:** em padrão AAA (`// Arrange`, `// Act`, `// Assert`).
  - `php artisan test` e `vendor/bin/pint --test`;
  - o `tests/Feature/QueryBudgetTest.php` falha se aparecer N+1.

**Frontend** (`frontend/src/Domain/<Domínio>/`)
- **Estrutura:**
  - `*.api.ts`: snake_case no fio, camelCase no app;
  - stores Pinia;
  - componentes de `@/components/ui`: `BaseButton`, `BaseCard`, `TextField`, `ToggleSwitch` e outros.
- **Overlays:** fecham com o "voltar" do celular, via `useQueryOverlay` (`src/composables/useQueryOverlay.ts`). Nada de `target="_blank"` para páginas internas.
- **Carregamento:** esqueletos com a altura final, para evitar CLS. Painéis pesados com `defineAsyncComponent`.
- **Testes:**
  - vitest + Testing Library, com `renderWithPlugins` (`src/utils/testRender.ts`) e `installFakeApi` (`src/utils/testFetch.ts`);
  - `npm run typecheck`, `npx vitest run`, `npm run build`.
- **Build de produção:** com `VITE_API_URL=/api`, como no `deploy/web.Dockerfile`.

**Segurança**
- **CSP estrita** no `deploy/Caddyfile` (linha `Content-Security-Policy`). Não liberar `script-src` de terceiros sem necessidade.

**O que não fazer**
- Sem app autenticador.
- Sem API oficial do WhatsApp.
- SMS desligado.
- Cobrança e planos ficam só em `docs/ideias-cobranca.md`, sem código.

**Fluxo de cada entrega**
- Uma PR por item, em português.
- CI verde: `.github/workflows/ci.yml`.
- Squash merge.

---

## 1. PR 5: login com Google para clientes (prioridade)
**Decisão do dono:** é só para clientes. O barbeiro continua com e-mail, senha e código.

### Precisa do dono antes
- **Criar o cliente OAuth no Google Cloud**, do tipo "Aplicativo da Web":
  - redirect: `https://SEU-DOMINIO/api/client/auth/google/callback`;
  - para desenvolvimento, `http://localhost:8087/api/client/auth/google/callback`.
- **Preencher `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET`** no `.env.production`, e documentar no `.env.production.example`.

### Backend
- **Instalar** `laravel/socialite`, com o provider `google` em `config/services.php`.
- **Migração:** `clients.google_id` (string, nulo, único).
- **Rotas** em `Domain/Client/Routes/api.php`, com `throttle:client-login`:

  | Rota | O que faz |
  |---|---|
  | `GET client/auth/google/redirect?volta=/conta` | Redireciona para o Google. Guarda o `volta` (só caminhos internos começando com `/`) e um `state` |
  | `GET client/auth/google/callback` | Recebe o usuário do Google |
  | `POST client/auth/google/exchange` (`{code}`) | Troca o código de uso único pela sessão |

- **Ação `SignInClientWithGoogle`** (`Domain/Client/Actions`):
  - recusa e-mail não verificado (`email_verified`);
  - procura por `google_id` e depois por e-mail. Achou pelo e-mail: grava o `google_id`. Não achou: cria o cliente com nome e e-mail do Google, sem senha. Reaproveite o `FindOrCreateClient`;
  - emite a sessão com o `IssueClientSession`, o mesmo do login normal.
- **Sem token na URL:**
  - o callback gera um **código de uso único**, aleatório, guardado no cache (Redis) por 60 s;
  - depois redireciona para `/conta/entrar/google?codigo=...&volta=...`;
  - o `exchange` apaga o código e devolve o `ClientSessionData`.
- **Erros:**
  - Google cancelado ou e-mail não verificado: redireciona para `/conta/entrar?erro=google`;
  - código inválido ou vencido: erro envelope `GOOGLE_CODE_INVALID`.
- **LGPD:** a exclusão de conta (`DeleteClient`) também zera o `google_id`; a exportação mostra que a conta está ligada ao Google.

### Frontend
- **Botão "Continuar com Google"** em três lugares:
  - `ClientAuthView.vue` (`/conta/entrar`);
  - o "Criar minha senha";
  - a tela de sucesso do agendamento, junto do `ClientPushOffer`.
- **O botão é um link normal** (`<a href="/api/client/auth/google/redirect?volta=...">`). Assim não é preciso mudar a CSP, nem carregar script do Google.
- **Nova rota `/conta/entrar/google`:**
  - lê `codigo` e `volta`;
  - chama o `exchange` pelo `client.store` (reaproveitar o que o login já faz para salvar a sessão);
  - faz `router.replace(volta)`;
  - mostra o erro se falhar.
- **Textos em `pt-BR.ts`:** botão, "Entrando com Google…" e o erro.

### Testes
- **Backend** (Socialite simulado com `Socialite::shouldReceive`):
  - cria o cliente novo;
  - liga a conta existente pelo e-mail;
  - recusa e-mail não verificado;
  - o código só vale uma vez e vence em 60 s;
  - `volta` externo (`https://...`, `//...`) vira `/conta`.
- **Frontend:** a tela `/conta/entrar/google` troca o código e navega; mostra o erro com código inválido.

---

## 2. Módulos novos (para acelerar a interface)
Cada módulo é uma PR. A ordem sugerida vai do mais simples ao mais complexo.

### 2.1 Mais links e redes (sem limite por enquanto)
- **Hoje:** as redes são fixas (`SettingsDefaults::socialNetworks()`, model `SocialLink`), e a aba Perfil das configurações edita só essas.
- **Fazer:** links livres na página pública, com título, URL e ícone opcional, ordenáveis.
  - Tabela `profile_links`, com tenant, `title`, `url`, `position`.
  - Entram no `UpdateProfileSettings`, que **precisa chamar `forget()` do cache** (já chama).
  - Aparecem no `ShowPublicPage` / `PublicProfileData`.
- **Validação:** só `https://`, até 300 caracteres. **Sem limite de quantidade** (o dono vai decidir os planos depois).
- **Frontend:**
  - editor na aba Perfil, reaproveitando o padrão das redes;
  - botões na página pública (`BioLinkView`), com o estilo de botão do tema (`useButtonStyle`).

### 2.2 Avaliações e depoimentos
- **Quem avalia:** o cliente, só depois de um atendimento **concluído**. O link vai no e-mail pós-atendimento ou em "Meus horários".
- **O que avalia:** nota de 1 a 5 e um texto opcional (até 500 caracteres, `PlainText`).
- **Backend:**
  - tabela `reviews` (tenant, `booking_request_id` único, `client_id`, `rating`, `comment`, `published_at`, `hidden_at`);
  - o barbeiro pode ocultar uma avaliação (moderação), mas não editar.
- **Página pública:**
  - média e as últimas 6 publicadas, numa seção nova;
  - entram no cache público, e qualquer avaliação nova ou ocultada chama `forget()`.
- **Painel:** lista com a opção de ocultar.

### 2.3 Produtos (vitrine)
- **O que é:** só vitrine, **sem venda nem pagamento**.
- **Cada produto tem:** nome, preço, foto (reaproveitar o `UploadImage` e as imagens do Settings), descrição curta, ativo/inativo e ordem.
- **Limite:** 50 por barbearia (`PRODUCTS_LIMIT`).
- **Backend:** domínio novo `Catalog` (ver `backend/src/Domain/Catalog` do repositório `barber-saas` como referência).
- **Painel do barbeiro:** CRUD.
- **Onde aparece: só na área do cliente** (decisão do dono, 29/10).
  - **A página pública não mostra produtos.** Ela é como um Linktree: foto, nome, bio, botões e redes, nada além dos links.
  - **Área do cliente:** o cliente logado vê os produtos ativos **das barbearias onde já agendou**, agrupados por barbearia. Feito como a aba "Produtos" da área do cliente (`/:slug/account/products`), que só aparece quando a barbearia tem produto ativo.
  - **Botão "Tenho interesse":** abre o WhatsApp da barbearia com uma mensagem pronta ("Olá! Tenho interesse em {nome}.").
  - **Endpoint:** fica sob `auth:client` e só devolve produtos de barbearias com as quais o cliente tem agendamento (senão, 404).
- **Cache:** a lista por barbearia pode ficar no cache por tenant e ser invalidada ao salvar um produto. Não entra no cache da página pública.

**Futuro: sugestão de produtos com IA.** Não é para agora; anotado a pedido do dono.
- **O que muda:** em vez de mostrar todos os produtos da barbearia, a área do cliente mostra os mais indicados **para aquele cliente**.
- **Como a IA decide:** ela olha o histórico do cliente e monta um "dossiê" com os padrões (ex.: faz barba toda semana, prefere degradê, cabelo cacheado). Usa:
  - o visagismo (formato do rosto e cortes recomendados, item 2.4);
  - os últimos cortes e serviços escolhidos;
  - a frequência de barba;
  - os procedimentos feitos.
- **De onde vêm os produtos:** o cadastro continua único, o que o barbeiro cadastrou. A IA só escolhe e ordena entre esses e explica o motivo em uma frase ("Para barba toda semana: óleo X").
- **Cuidados:**
  - LGPD: o dossiê é dado pessoal; avisar o cliente e permitir desligar;
  - custo por análise: rodar na fila, com cache por cliente;
  - funcionar sem IA: sem dossiê, mostra a lista normal.

### 2.4 Visagismo com IA (portar do `barber-saas`)

**Decisão proposta (15/11):** [ADR 0003](adr/0003-visagismo-ia.md).
- **Fase 1:** questionário com desenhos.
- **Fase 2:** análise do rosto no próprio aparelho (a foto não sai do celular).
- **Contrato `FaceAnalyzer`:** um provedor externo só entra por outro ADR.

- **De onde vem:** o repositório `barber-saas`.
  - backend `backend/src/Domain/Visagism` (`AnalyzeFaceProfile`, `VisagismResultBuilder`, limites e exclusão/restauração);
  - frontend `frontend/src/Domain/Visagism` (`VisagismFlow`, `VisagismCapture`, `VisagismResults` e modais).
- **Adaptar ao linkcut:**
  - **Tenant:** o tenant é pelo slug com o middleware `tenant.slug`, e não `barbershops/{slug}`;
  - **Cliente:** o fluxo é do **cliente** (guard `auth:client`); hoje está em `auth:api`;
  - **Sugestões de corte:** usam os **serviços** da barbearia (`ShowBookingOptions`), e o resultado leva ao agendamento com os serviços já marcados;
  - **Produtos:** só depois do item 2.3.
- **LGPD:**
  - a foto do rosto é dado sensível: pedir consentimento explícito antes da câmera;
  - não guardar a foto, só o resultado;
  - incluir o resultado na exportação e na exclusão do cliente;
  - atualizar `docs/privacidade.md` e a política.
- **Antes de começar:** confirmar com o dono se usa IA externa (custo por análise). Se usar, a chamada vai para a fila, com limite por cliente e por dia.

---

## 3. Pendências pequenas
1. **Imagem Docker de produção com Redis:** rodar `make prod-up` numa VPS ou numa máquina com acesso à internet. Conferir que o `redis` fica saudável e que o `docker compose logs app` não mostra erro de cache. No sandbox não deu para testar.
2. **PRs do Dependabot (#30 a #37):** revisar uma por uma e fazer o merge das que passarem no CI. Atualizações grandes (major) só com o changelog lido.
3. ~~**Teste do esqueleto do histórico**~~ (feito em 16/11): o `HistoryView.test.ts` confere o `role="status"` com 3 esqueletos e o `aria-busy` enquanto carrega.
4. **"Avisar neste aparelho" no Firefox** (16/11): a ativação ficou mais robusta.
   - Uma inscrição antiga, feita com outra chave VAPID, é trocada pela nova (antes era reaproveitada e os avisos não chegavam).
   - Se o serviço de push recusa com `InvalidStateError` (já existe uma inscrição), ela é apagada e a ativação tenta mais uma vez.
   - O erro no console agora diz a etapa: `client_push_failed PushDeviceError: subscribe: AbortError: ...` (ou `permission`/`register`). O painel do barbeiro passou a registrar `push_failed` da mesma forma.
   - **Falta o dono:** testar de novo no Firefox. Se ainda falhar, mandar a linha `client_push_failed` do console (F12 → Console). Numa janela privada do Firefox o push não funciona, e isso é do navegador.
5. **Depois, quando crescer:** FrankenPHP em modo worker. Ver os cuidados em `docs/escala.md`, passo 2; não é para agora.

---

## 5. Próxima etapa grande: Equipe (de barbeiro sozinho a barbearia completa)
**Visão do dono:** o linkcut continua sendo **gestão**, não marketplace.
- O cliente não procura barbearias perto dele dentro do app: chega pelo Instagram ou pela internet.
- As barbearias que ele usa aparecem em "Minhas barbearias", como hoje.
- O que muda é o lado do barbeiro: ele pode virar uma barbearia com funcionários.

**Ordem:** terminar a vitrine (2.3) e lançar a versão para barbeiro sozinho. Só depois começar a Equipe.

### Decisão de arquitetura (15/11): barbeiro individual e barbearia com filiais
A análise está no [ATAM](arquitetura/contas-e-filiais-atam.md), no [CBAM](arquitetura/contas-e-filiais-cbam.md) e no [ADR 0002](adr/0002-organizacao-com-filiais.md).

**Decisões do dono:**
- **Um painel só:** o seletor da unidade (matriz ou filial) fica no topo. Agenda, barbeiros, histórico, faturamento e configurações seguem a unidade escolhida.
- **Link principal com select de filiais:**
  - o select troca o "Quem somos";
  - "Agendar" abre com a filial escolhida e mostra as outras e os endereços;
  - cada filial também tem o próprio link.
  - Referência visual: Figma "Linktree UI Kit".
- **Cada barbeiro pertence a uma filial só.**

**Arquitetura escolhida:** cada filial é um tenant, e uma organização (a marca) agrupa os tenants. O barbeiro individual é uma organização com um tenant e não vê nada de filiais.

**Fases (uma PR cada):**
1. organização e unidades;
2. link principal com select;
3. equipe;
4. comissão;
5. relatórios da marca.

### O mínimo da Equipe
1. **Barbeiros da equipe (subusuários):**
   - o dono cadastra os funcionários, que recebem um convite por e-mail e entram com o próprio login;
   - o funcionário vê a própria agenda e os próprios atendimentos;
   - o dono vê e gerencia tudo.
2. **Agenda por barbeiro:**
   - cada um tem os próprios horários e os serviços que faz;
   - no agendamento público, o cliente escolhe o barbeiro ou "qualquer um disponível";
   - o dono pode passar um atendimento de um barbeiro para outro.
3. **Comissão:**
   - percentual por serviço, com a opção de um valor diferente por barbeiro;
   - ao concluir o atendimento, a comissão fica registrada para o barbeiro;
   - relatório do mês com o faturamento e o valor a receber de cada um.

**Sem quebrar quem trabalha sozinho:**
- toda barbearia passa a ter um "barbeiro", que é o próprio dono, criado por migração para as barbearias que já existem;
- nada muda na tela de quem trabalha sozinho;
- "Minha equipe" só aparece ao adicionar o segundo barbeiro.

**Referência:** o `barber-saas` já tem profissionais e agendamento com serviços. Ele serve de modelo, mas o código precisa ser adaptado ao tenant do linkcut, não copiado.

### Perguntas para o dono (responder quando a etapa começar)
- **Base da comissão:** sobre o preço cheio ou sobre o preço menos o custo do serviço?
- **Limite da equipe:** o plano Equipe tem limite de barbeiros (ex.: até 5)?
- **Funcionário e financeiro:** o funcionário vê o próprio faturamento ou só a agenda?

### Fica para depois (plano pago mais caro)
- Modo secretária: papel de recepção que agenda pelo balcão para todos os barbeiros.
- Programa de fidelidade.
- Várias unidades.
- Assinatura de clientes (clube mensal; depende do gateway de pagamento).

**Histórico já preparado para a Equipe:** paginação por cursor com rolagem infinita, período de até 1 ano e o CSV montado na fila e enviado por e-mail (15/11). Uma barbearia com equipe pode passar de 50 mil atendimentos por ano sem pesar a API.

---

## 4. Como o Claude vai revisar (o que o Cursor deve entregar)
**Para cada PR:**
- **CI verde e descrição em português**, com "O que muda", "Como testei" e capturas de tela no celular (390 px).
- **Regras do projeto respeitadas:**
  - código em inglês;
  - i18n;
  - Actions e Data;
  - testes AAA;
  - multi-tenant (um tenant nunca vê dado de outro: ter teste disso);
  - throttle nas rotas públicas;
  - cache invalidado.

**Na revisão, o Claude confere:**
- **Segurança:** redirect aberto no `volta`; código de uso único; CSP; IDOR entre tenants e entre clientes.
- **Desempenho:**
  - consultas por requisição (o `QueryBudgetTest`);
  - Lighthouse no celular de `/:slug` e `/:slug/agendar` (meta: performance ≥ 90, CLS < 0,1).
- **Navegação:** o "voltar" do celular fecha os overlays novos.
- **LGPD:** exportação e exclusão cobrem os dados novos.

**Para pedir a revisão:** mande o número da PR (ou PRs) ao Claude.
- **2026-12-20 (08:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md): P12 (exceção de jornada, backend, `8b26ed6`) na `main`. Próximo: T13.
- **2026-12-19 (18:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md): P11 (front da série, `cf511cd`) na `main`; corte 2 completo. Próximo: T12.
- **2026-12-19 (13:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md): P10 (`POST schedule/series/{id}/cancel`, `a63e742`) na `main`. Próximo: T11 ou T12.
- **2026-12-20 (13:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md): P13 (`HoursForDate` na disponibilidade, `8728e57`) na `main`. Próximo: T14.
- **2026-12-20 (18:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md): P14 (seção "Horário por período", `bcceebd`) na `main`. Próximo: T15.
- **2026-12-24 (18:45):** decisão [0011](decisoes/0011-agenda-criar-pelo-painel-serie-encaixe-excecoes.md) **aplicada**: T17 / P17 (acabamento, `ecdaca3`) na `main`. Smoke dos três cortes com o dono (`planos/agenda-recorrente-e-encaixe/07-revisao-tarefa-17.md`). Próximo: 0012 T4.
- **2026-12-24 (18:45, 2ª tarefa):** decisão [0012](decisoes/0012-comanda.md) em execução: T4 ("Concluir" e "Reabrir" pela comanda, `4a4c269`) na `main`. Antes de publicar, anotar a soma de receita e comissão de uma barbearia. Próximo: T4b e T5.
- **2026-12-25 (08:45):** decisão [0012](decisoes/0012-comanda.md): T4b (`1d442e7`) e T5 (`7baa03c`, com o B-0029) na `main`; F1 completa. **A T6 espera o dono** conferir receita e comissão em produção. Próximo da rotina: projetar o módulo 8 (Caixa diário).
- **2026-12-25 (13:45):** decisão [0015](decisoes/0015-caixa-diario.md) (Caixa diário) projetada pela rotina, 12 tarefas. Fase A pronta para executar; Fase B espera a P1 do dono e a 0012. Próximo: revisão do Fable e T1.
- **2026-12-25 (18:45):** 0015 T1 na `main` (`1a26899`): domínio do caixa, sem API nem tela. Próximo: T2 (coluna do caixa no pagamento) e T3 (API de abertura).
- **2026-12-26 (08:45):** 0015 T2 (`e001ccc`, caixa no pagamento) e T3 (`2ddf4d6`, abrir e ver o caixa pela API) na `main`. Próximo: T3b (movimentos do caixa).
- **2026-12-26 (13:45):** 0015 T3b (`18f5a8e`, movimentos do caixa pela API) na `main`. Próximo: T4 (fechar, reabrir e histórico).
- **2026-12-26 (18:45):** 0015 T4 (`43dbde8`, fechar, reabrir, histórico e lista de movimentos do caixa pela API) na `main`. Próximo: T5 (exportação, exclusão e orçamento de consultas) e T6 (primeira tela do caixa).
- **2026-12-27 (08:45):** decisão [0012](decisoes/0012-comanda.md): ensaio local da conferência da F1 com diferença 0 (`planos/comanda/08-ensaio-conferencia-f1.md`; não é produção). **T6 aberta.** Próximo da rotina: pedidos do dono 1 e 2 (ADR 0004 e dependências), depois 0015 T5.
- **2026-12-27 (13:45):** pedidos do dono: resposta A da P1 do caixa virou o [ADR 0005](adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md) (`b906674`) e as dependências `nesbot/carbon` e `spomky-labs/pki-framework` foram atualizadas (`b3142bb`, fecha o B-0010). 0015 T5 (`f4eacef`, exportação com o caixa e orçamento de consultas) na `main`. Próximo: 0015 T6 (primeira tela do caixa).
- **2026-12-27 (18:45):** 0015 T6 (`2a5045a`, primeira tela do caixa: abrir e ver o resumo em "Mais" → "Caixa") na `main`. Próximo: T7 (lançar movimento e fechar pela tela).
- **2026-12-28 (08:45):** 0015 T7 (`6bd6ff5`, lançar movimento, remover e fechar o caixa pela tela) na `main`. Próximo: T8 (histórico, detalhe e reabrir pela tela).
- **2026-12-28 (13:45):** 0015 T8 (`9ec1747`, histórico, detalhe e reabrir o caixa pela tela) na `main`. Próximo: T9 (fechamento da Fase A).
- **2026-12-28 (18:45):** 0015 T9 (`2943de9`): Fase A do caixa fechada, falta só o smoke do dono. Fase B espera a 0012 T7b.
- **2026-12-28 (18:45):** B-0040 (`5c8f1e4`): `composer audit --no-dev` voltou a sair 0.
- **2026-12-28 (18:45):** pedido 3 ("Concluir" com forma de pagamento) projetado: 0015 T13 e T14, depois da 0012 T7b. Próximo: 0012 T6.
- **2026-12-29 (08:45):** B-0042 (`0049a69`): Livewire atualizado, `composer audit --no-dev` voltou a sair 0. Smoke do dono: abrir `/pulse` depois do próximo deploy.
- **2026-12-29 (08:45):** 0012 T6 (`72ac5f8`): venda avulsa e itens da comanda no backend, ainda sem rota. Próximo: 0012 T7 (API, permissões e lista).
- **2026-12-29 (13:45):** 0012 T7 (`476d418`): rotas `sales/tabs` com permissões e lista, ainda sem tela. Próximo: 0012 T7b (pagamentos, descarte e exportação).
- **2026-12-29 (18:45):** 0012 T7b (`bc37ce7`): pagamentos, descarte e comandas na exportação; backend da F2 completo, ainda sem tela. Próximo: 0012 T8 (front base e lista de comandas); a 0015 T10 ficou liberada.
- **2026-12-30 (08:45):** 0012 T8 (`6c4b671`): lista de comandas e item "Comandas" no menu da dona; a tela da comanda ainda é provisória (não publicar sem a T9). Próximo: 0012 T9 (tela da comanda).
- **2026-12-30 (13:45):** 0012 T9 (`5c96d0d`): tela da comanda no lugar da provisória; o impedimento de publicar caiu. Próximo: 0012 T10 (entrada pela agenda).
- **2026-12-30 (18:45):** 0012 T10 (`8d58f2a`): botão "Comanda" no cartão de atendimento confirmado de hoje; **F2 e MVP do módulo fechados** (12 de 17 tarefas; resta a F3). G1 e G2 voltaram a rodar nesta execução (backend com 1208 testes, 0 falhas). Próximo: 0015 T10 (caixa, Fase B).
- **2026-12-30 (18:45, 2ª tarefa):** 0015 T10 (`267050e`): dinheiro da comanda entra no caixa e o caixa fechado trava remover pagamento e descartar comanda; **Fase B aberta** (11 de 15 tarefas). Backend 1222 testes, 0 falhas; G7 medido (15 consultas com e sem caixa, dinheiro +1 sobre o Pix). Próximo: 0015 T11.
- **2026-12-31 (13:45):** 0015 T11 (`101f3b4`): o dinheiro recebido **sem caixa aberto** aparece como "fora do caixa" em `cashier/current` e pode ser puxado para o caixa aberto por `POST cashier/current/include-unassigned`; o detalhe do caixa lista as vendas em dinheiro em 1 consulta, para 1 ou 30 vendas (12 de 15 tarefas). Backend 1232 testes, 0 falhas; revisão APROVADA sem bloqueante, 4 menores fechados antes do commit. Próximo: 0015 T12 (front), que fecha a Fase B — **antes, decidir o achado R6 × R7** (o "fora do caixa" em caixa reaberto de outro dia).
- **2026-12-31 (13:45, 2ª tarefa):** 0015 T11b (`6d546e6`): o "fora do caixa" passou a respeitar a R6 — caixa reaberto de outro dia não puxa mais o dinheiro dos dias seguintes para dentro dele (achado da revisão da T11, decidido e corrigido no mesmo disparo; errata da R7 e do AC44, D25 nova). Backend 1236 testes, 0 falhas. Próximo: 0015 T12 (front), que fecha a Fase B.
- **2026-12-31 (18:45):** decisão [0015](decisoes/0015-caixa-diario.md): **T12 (`59388c0`) fechou a Fase B do caixa** — a tela mostra o dinheiro em espécie recebido sem caixa aberto, com o botão "Incluir no caixa"; o detalhe lista as vendas em dinheiro (comanda, cliente, valor, hora); a tela da comanda traduz o 409 `CASH_SESSION_CLOSED` com a data do caixa. No fechamento o aviso continua sem o botão, para o caixa não acusar "Sobra" sem explicação (D26 e D27, nascidas da revisão, revisáveis). 14 de 16 tarefas; resta a Fase C (T13, T14), e a **T13 espera a resposta do dono sobre o teto de 15 consultas do ADR 0004**.
- **2026-12-31 (18:46):** decisão [0012](decisoes/0012-comanda.md): **T11 (`2b6d168`) abriu a Fase 3 da comanda** — cortesia, desconto por item, valor editável, desconto da comanda com rateio exato em centavos e gorjeta fora da receita, tudo no domínio `Sales` e **ainda sem rota**. 13 de 17 tarefas. Backend com **1254 testes, 0 falhas**; dois gates reprovaram antes de fechar e os dois achados eram reais: o rateio custava **1 consulta por item** (35 no fechamento de 20, agora **16 e constante**) e a escrita dele passava **fora do `TenantScope`** sem nenhum teste de isolamento, o que a mutação provou alcançar a linha de outro tenant. Próximo: **a T12 está bloqueada** — o gate dela exige fechamento ≤ 15 consultas e a T11 mediu **16 com desconto**, contra o teto do ADR 0004, que só o dono muda. Sem resposta, a rotina vai para a 0012 T13 ou outro módulo. **A fila executável caiu para 1 módulo** e projetar o módulo 9 virou o trabalho mais urgente.
- **2027-01-01 (18:45):** decisão [0012](decisoes/0012-comanda.md): **T14 (`440c9d8`) levou a conta completa para a tela** — cortesia, desconto do item e valor editável por item, desconto da comanda em valor ou porcentagem, e "Adicionar gorjeta" separada da receita; **selos para todos, controles só da dona** (a autorização continua no backend, 403 `OWNER_REQUIRED`). **16 de 18 tarefas.** Frontend com **1235 testes, 0 falhas**; backend intocado e reconferido (1279, 0 falhas). A revisão achou **uma armadilha de um clique**: o campo de desconto vinha pré-preenchido com o preço de um item em cortesia, e salvar sem digitar desmanchava a cortesia **sem mudar o total e sem nada na tela denunciar**, devolvendo a linha ao percentual ponderado da comissão; "Salvar valor" tinha o gêmeo. Fechados por uma regra só — **campo não alterado não envia nada** — e a mutação que prova isso foi **refeita em contexto novo**, não aceita de relato. A **T13 foi pulada** por estar travada pelo teto de 15 consultas do ADR 0004. **Próximo: o módulo 0012 está bloqueado para a rotina** — restam a T13 (só o dono destrava) e a T15 (fechamento, que depende dela). **Pendente do dono: o smoke desta tela**, que é a primeira da F3 e que ninguém viu (roteiro de 8 passos em `planos/comanda/00-status.md`).
- **2027-01-02 (08:46):** decisão [0015](decisoes/0015-caixa-diario.md): **T13 (`6d57c9b`) abriu a Fase C do caixa** — `POST schedule/requests/{id}/complete-with-payment` conclui o atendimento e registra, na mesma transação, o pagamento do que falta pagar na comanda; o valor é calculado pela API e o "Concluir" de um toque não mudou. **15 de 16 tarefas**; resta só a T14 (front). Backend com **1315 testes, 0 falhas**; revisão APROVADA (0 bloqueante, 0 importante). **O bloqueio que três disparos trataram como real não existia:** o teto de 15 consultas do ADR 0004 é do `CloseTab`, que segue em 14 (15 com desconto) — bastou medir. A decisão do dono sobre o teto continua aberta, mas **para a 0012 T13**.
- **2027-01-02 (13:46):** decisão [0016](decisoes/0016-pagamento-de-comissao.md) criada: a rotina **projetou o módulo 9 (Pagamento de comissão) de ponta a ponta** em vez de implementar a 0015 T14, como o disparo anterior tinha anotado — a T14 sozinha esgotaria a fila, e projetar repôs **26 tarefas**. Spec aprovada com **51 ACs e 31 decisões da rotina (revisáveis)**, **sem ADR novo**: o recibo fica no `Finance` (`commission_entries.paid_at` é a única coluna nova no razão) e o fluxo em `Orchestrator/CommissionPayout`. Fase A (T1-T14) **não espera nada**; Fase B liga o **vale do caixa ao desconto da comissão**, que hoje a própria tela admite ser feito à mão; Fase C paga com o dinheiro do caixa aberto. **25 das 26 tarefas são P**, então a rotina volta a encadear duas por disparo. Nada foi executado: **nenhum código, nenhum teste, nenhuma medição** — os tetos de consulta são calculados, e a T1 manda medir antes de editar. **Próximo: a 0015 T14** (front da Fase C, fecha o caixa) e, **antes da 0016 T1, a revisão das tarefas pelo Fable**. Pendente do dono: a **P1** do módulo novo (repasse da taxa da bandeira), que não bloqueia fase nenhuma.
