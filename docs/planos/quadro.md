# Quadro de tarefas

Gerado em 02/01/2027 09:19 (Brasília) a partir dos `03-tarefas.md` e das decisões. Não edite à mão: a rotina
regenera a cada disparo com `python3 .claude/skills/linkcut-orquestrador/scripts/task_board.py`.

**A fazer 10 · em execução 0 · bloqueadas 2 · com o Cursor 0 · feitas 113**
Próxima: **0015 T14**
Fila da rotina: 0015 → 0012

| Decisão | Status | Feitas | Tarefas (✅ feita · 🔄 em execução · ⛔ bloqueada · 🤖 com o Cursor · ⏳ a fazer) |
|---|---|---|---|
| 0001 Filiais e equipe | Aplicado | 6/6 | ✅ P1 Organização e unidades · ✅ P2 Link da marca com select · ✅ P3 Equipe: cadastro, papéis e permissões · ✅ P4 Agenda por barbeiro · ✅ P5 Comissão configurável · ✅ P6 Relatórios da marca |
| 0002 Filiais e equipe de ponta a ponta | Aplicado | 5/5 | ✅ P0 Trava de papel ao criar filial (backend) · ✅ P1 Tela "Nova filial" · ✅ P2 O cliente escolhe o barbeiro ou "qualquer um" (agendamento) · ✅ P3 Horários, serviços e bloqueios do barbeiro (dona) · ✅ P4 Passar um atendimento para outro barbeiro e ver quem atende |
| 0003 Transferência e empréstimo de barbeiro entre filiais | Aplicado | 4/4 | ✅ P1 Dados e transferência definitiva (backend) · ✅ P2 Empréstimo (backend) · ✅ P3 Tela do movimento (frontend) · ✅ P4 Ganhos por pessoa e por unidade |
| 0004 Privacidade da agenda do barbeiro | Aplicado | 4/4 | ✅ T1 Escopo de leitura no Schedule · ✅ T2 Orchestrator/StaffAgenda: escopo por usuário nas duas rotas · ✅ T4 Aceitar/recusar só o que é do barbeiro (P4, decisão do dono 2026-12-07) · ✅ T3 Chave see_unit_agenda ponta a ponta, isolamento e smoke final |
| 0005 Bloqueios e disponibilidade | Aplicado | 8/8 | ✅ T1 Base: migrações, models, Data, permissão · ✅ T2 Autorização dos bloqueios e isolamento · ✅ T3 Aviso de conflito ao criar bloqueio · ✅ T4 Desbloqueio em lote · ✅ T5 Serviço por dia da semana (backend) · ✅ T6 Componente WeekdayChips e dias no serviço (front) · ✅ T7 Toggle da permissão na equipe (front) · ✅ T8 Tela "Minha agenda" do barbeiro (front) |
| 0006 Serviço exclusivo de barbeiro | Aplicado | 5/5 | ✅ T1 Regras do agendamento e da equipe (backend, ~1 dia) · ✅ T2 API da tela do serviço (backend, ~1 dia) · ✅ T3 Tela do serviço (frontend, ~1 dia; depois de T2) · ✅ T4 Link da bio (frontend, ~0,5 dia) · ✅ T5 Fechamento: smoke e gates (orquestrador, ~0,5 dia) |
| 0007 Agenda em grade | Aplicado | 13/13 | ✅ T1 BaseSheet (extração da casca de folha) · ✅ T2 Backend Team: jornada do dia e bloqueios em lote · ✅ T2b Backend: agendamentos do dia e colunas do dia · ✅ T3 Backend: GET schedule/grid para a dona · ✅ T3b Backend: GET schedule/grid para o barbeiro · ✅ T4 Backend: cancelar pela equipe · ✅ T5 Front base: rota, api/store/model, layout puro, i18n · ✅ T6 AgendaGrid: estrutura · ✅ T7 AgendaGrid: eventos, cores e acessibilidade · ✅ T8 AgendaGridView + AgendaDayNav + estados + legenda + link · ✅ T9 AgendaActionSheet: bloquear e desbloquear · ✅ T10 AgendaActionSheet: atendimento, cancelar e "Avisar no WhatsApp" · ✅ T11 Acabamento: 375 px real, contraste e acessibilidade |
| 0008 Telas da dona só para o dono da conta | Aplicado | 4/4 | ✅ T1 Settings (página, horários, tema, imagens, portfólio) e onboarding só da dona · ✅ T2 Produtos, avaliações e despesas só da dona · ✅ T3 App: sem Despesas e só "Segurança" em Configurações para o barbeiro · ✅ T4 Fechamento: regressão completa, registros e roteiro de smoke |
| 0009 Durante um empréstimo, a origem aceita clientes com o… | Aplicado | 4/4 | ✅ P1 Origem oferece depois da volta · ✅ P2 Travas de estender e tornar definitivo · ✅ P3 Aviso na tela · ✅ P4 Fechamento |
| 0010 Conta e acesso | Aplicado | 11/11 | ✅ T1 Removido/desativado perde o acesso (D5, segurança) · ✅ T2 Lixeira: removed_at, backfill, remover e restaurar · ✅ T3 Lixeira: recusa com atendimentos futuros e restaurar bloqueado em outra unidade · ✅ T4 Lixeira: tela · ✅ T5 Trocar a própria senha: backend · ✅ T6 Trocar a própria senha: tela · ✅ T7 Ficha: telefone e aniversário (backend) · ✅ T8 Ficha: tela · ✅ T9 Dono da conta: pedido, consulta e cancelamento (backend) · ✅ T10 Dono da conta: aceitar e recusar (backend) · ✅ T11 Dono da conta: tela e fechamento do módulo |
| 0011 Agenda | Aplicado | 18/18 | ✅ T1 Migrations, Data e CreateBookingRequest estendidos · ✅ T2 StaffSlotCheck extraído + GET schedule/free-times · ✅ T3 POST schedule/appointments · ✅ T4 Encaixe (fit_in) e flag nas listas · ✅ T5 GET schedule/clients · ✅ T6 Front base: rota, api/store/model, i18n, códigos de erro · ✅ T7a Ajustes de backend antes da tela (P2, P3, P4) · ✅ T7 AppointmentNewView (avulso, encaixe, busca, resultado) · ✅ T8 Entrada no painel, rótulo "Encaixe" no cartão de hoje e G8 do corte 1 · ✅ T9 POST schedule/appointments/series · ✅ T10 POST schedule/series/{id}/cancel · ✅ T11 Front da série · ✅ T12 Exceção de jornada: backend · ✅ T13 HoursForDate ligado à disponibilidade, ao pedido público e ao painel · ✅ T14 Seção "Horário por período" · ✅ T15 F60: services_off_grid e aviso · ✅ T16 Integração com a grade da 0007 · ✅ T17 Acabamento, G8 completo, a11y |
| 0015 Caixa diário no domínio novo Cashier | Em execução | 15/16 | ✅ T1 Domínio Cashier: migration, models, totais e Actions (backend, ~1 dia) · ✅ T2 Sales: coluna cash_session_id e soma por caixa (backend, ~0,5 dia) · ✅ T3 API do caixa: abrir e caixa atual (backend, ~0,5 dia) · ✅ T3b API do caixa: movimentos (backend, ~1 dia) · ✅ T4 API do caixa: fechar, reabrir, histórico e movimentos (backend, ~1 dia) · ✅ T5 Exportação, exclusão, orçamento de consultas e docs (backend, ~0,5 dia) · ✅ T6 Front: base do caixa, menu, caixa atual e abertura (frontend, ~1 dia) · ✅ T7 Front: Esc no BaseSheet, folha de movimento e fechamento (frontend, ~1 dia) · ✅ T8 Front: histórico, detalhe, reabrir e texto de Despesas (frontend, ~1 dia) · ✅ T9 Fechamento da Fase A (orquestrador, ~0,5 dia) · ✅ T10 Dinheiro da comanda entra no caixa e trava o caixa fechado · ✅ T11 Fora do caixa e vendas em dinheiro no detalhe · ✅ T11b "Fora do caixa" respeita a R6 no caixa reaberto · ✅ T12 Front da Fase B e fechamento · ✅ T13 "Concluir" com pagamento: rota e Action · ⏳ T14 Front: "Concluir com pagamento" na agenda de hoje e fechamento da Fase C |
| 0012 Comanda no domínio novo Sales | Em execução | 16/18 | ✅ T1 Migrations e models (backend, ~1 dia) · ✅ T2 Finance aceita tab_id (backend, ~0,5 dia) · ✅ T3 Domínio Sales: Support e Actions (backend, ~1 dia) · ✅ T4 Orchestrator/Tab e "Concluir/Reabrir" por dentro, com paridade (backend, ~1 dia) · ✅ T4b Paridade dos consumidores do razão (backend, ~0,5 dia) · ✅ T5 LGPD, concorrência, desempenho e docs (backend, ~1 dia) · ✅ T6 Venda avulsa e itens, conferência cumprida por ensaio local em 27/12 (backend, ~1 dia) · ✅ T7 API, permissões e lista (backend, ~1 dia) · ✅ T7b Pagamentos, descarte e exportação (backend, ~1 dia) · ✅ T8 Front base e lista de comandas (frontend, ~1 dia) · ✅ T9 Tela da comanda (frontend, ~1 dia) · ✅ T10 Entrada pela agenda e fechamento da F2 (frontend + orquestrador, ~0,5 dia) · ✅ T11 Sales: cortesia, desconto, valor e gorjeta (backend, ~1 dia) · ✅ T11c Uma leitura a menos do agendamento no fechamento, folga no teto de 15 (backend, ~0,5 dia) · ✅ T12 Orchestrator/Tab: conta completa (backend, ~1 dia) · ⛔ T13 Período fechado ao fechar a comanda, D8 (backend, ~0,5 dia) · ✅ T14 Front: controles da conta completa (frontend, ~1 dia) · ⛔ T15 Fechamento da F3 (orquestrador, ~0,5 dia) |
| 0013 Escolha do barbeiro com foto | Em execução | 0/6 | ⏳ T0 Gate de arquitetura (skill arquiteto-software, ~0,5 h) · ⏳ T1 Coluna e Prune · ⏳ T2 API da foto e rota pública · ⏳ T3 Foto no painel de equipe · ⏳ T4 Seletor em cards com foto no agendamento · ⏳ T5 Fechamento (~0,5 h) |
| 0014 Menu inferior flutuante do painel e página inicial enxuta, 3… | Em execução | 0/3 | ⏳ T1 menu inferior flutuante · ⏳ T2 página inicial enxuta · ⏳ T3 efeitos leves |

## Ainda sem spec (backlog do painel)

| # | Módulo | Esforço | Onda |
|---|---|---|---|
| 9 | Pagamento de comissão | G 7 | onda 1 |
| 10 | Produtos e estoque | G 6 | onda 1 |
| 11 | Financeiro | M 5 | onda 2 |
| 12 | Relatórios gerenciais | G 8 | onda 2 |
| 13 | CRM: ficha e clientes | G 7 | onda 2 |
| 14 | Mensagens e campanhas | G 6 | onda 2 |
| 15 | Equipe: recepção, perfis, rodízio e fila | G 8 | onda 2 |
| 16 | Pacotes de serviços | G 7 | onda 2 |
| 17 | Clube de assinatura | G 10 | onda 3 |
| 18 | Clube multi-unidades | M 4 | onda 3 |
| 19 | Fidelidade | M 5 | onda 3 |
| 20 | Vitrine e catálogo | G 7 | onda 3 |
| 21 | App do profissional | P 2 | onda 3 |
| 22 | Importação de dados | M 5 | onda 3 |
| 23 | Integrações | M 5 | onda 3 |
| 24 | Estudo: cobrança online (Mercado Pago) | M 3 (estudo + ADR) | antes de cobrar online |
