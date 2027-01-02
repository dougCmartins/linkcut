# Decisões do projeto (a mais nova em cima)

### 2026-12-07 — agenda pelo painel e comanda — AC30b e D10 a D12
- **Decisão (palavras do dono):** "Aceito os 4".
- **AC30b (0011):** cliente com e-mails descadastrados não recebe e-mail nem push quando a dona o agenda pelo painel.
- **D10 (0012):** o barbeiro da equipe não abre venda avulsa nem vende produto; age só nas comandas dos próprios atendimentos.
- **D11 (0012):** pagamento acima do total é aceito; o caixa confere.
- **D12 (0012):** comanda fechada não recebe pagamento; a dona reabre.
- **Quem:** dono
- **Onde vale:** `docs/planos/agenda-recorrente-e-encaixe/02-spec.md` (AC30b), `docs/planos/comanda/02-spec.md` (seção 7), decisões 0011 e 0012.

### 2026-12-07 — conta e acesso, agenda pelo painel, comanda — D1 a D13, D1 a D10, ADR + D1 a D9
- **Decisão (palavras do dono):** "Aceito todas" — as 32 recomendações apresentadas no chat em 07/12.
- **Conta e acesso (D1-D13):** telefone e aniversário na ficha por unidade, opcionais; só a dona edita; remover com atendimentos futuros é recusado com a lista; removido perde o acesso (sessões revogadas, login recusado); trocar senha encerra as outras sessões e mantém a atual; só a senha atual, sem 2FA; senha de 8 a 72; troca de dono em dois passos com aceite em até 7 dias; a dona antiga vira barbeiro ativo; o novo dono é barbeiro da equipe com login ativo; botão "Remover" + aba "Removidos"; termos "dono da conta" e "Removidos".
- **Agenda (D1-D10):** barbeiro cria só na própria agenda; e-mail do cliente opcional; série semanal/quinzenal de 2 a 12; ocorrência ocupada é pulada e relatada; e-mail "confirmado" no avulso, nenhum por ocorrência da série, link de WhatsApp nos dois; só a dona faz encaixe; pode agendar horário de hoje já iniciado; nasce `confirmed`; exceção de jornada em tabela com intervalo de datas; D10 (sem recomendação): fica o padrão provisório da spec, o encaixe **não** ignora férias.
- **Comanda:** ADR 0004 aceito (domínio `Sales`, uma linha de receita por comanda fechada, colunas aditivas). D1 gorjeta fora da receita; D2 cortesia sem comissão; D3 desconto reduz a base da comissão; D4 só a dona dá desconto e cortesia; D5 pagamento não obrigatório para fechar no MVP; D6 bandeiras em lista fixa; D7 cliente opcional na venda avulsa; D8 bloquear fechar comanda em período de comissão fechado; D9 (sem recomendação): consumo do profissional fica fora do MVP e é decidido no módulo 9.
- **Quem:** dono
- **Onde vale:** `docs/planos/conta-e-acesso/`, `docs/planos/agenda-recorrente-e-encaixe/`, `docs/planos/comanda/`, `docs/adr/0004-comanda-dominio-sales.md`, decisões 0010, 0011, 0012.

### 2026-12-07 — projeto — Q2: ritmo da rotina e prazo
- **Decisão (palavras do dono):** "vamos aumentar a rotina de implementação, não só rodar uma vez ao dia, mais 2 pelo menos, pra tentar acelerar, não precisa colocar o prazo pra março e nem setembro, deixa rodando, mas temos que ter uma margem. Pq já vai dar 1 ano de projeto é muito tempo."
- **Quem:** dono
- **Por quê:** acelerar; o backlog das 3 ondas soma ~136 dias de tarefa.
- **Onde vale:** rotina na nuvem (3 disparos por dia: 08:45, 13:45, 18:45), SKILL.md do `linkcut-orquestrador`, painel. Sem data-alvo: o painel mostra a previsão pelo ritmo real com margem de 30%. Substitui a meta de 2027-03-31.

### 2026-12-07 — clube e pacotes — Q1: pagamento
- **Decisão (palavras do dono):** "Podemos estudar sobre integração de pagamento futuramente [...] mas não podemos fugir dela, pode construir o módulo, pagamento a gente vai ter que pensar como fazer, ainda não tenho integração com pagamento, mas daria pra usar mercado pago."
- **Quem:** dono
- **Por quê:** clube e pacotes são centrais no concorrente; a cobrança online é o caminho, mas sem integração hoje.
- **Onde vale:** módulos 16 (Pacotes) e 17 (Clube): construir com pagamento registrado na barbearia (fatura manual) e com a cobrança atrás de uma porta (interface) que um provedor online implementa depois. Item novo no backlog: "Estudo: cobrança online (Mercado Pago)", que passa pela `arquiteto-software` (ADR), porque muda a regra "o linkcut não recebe pagamentos" (`docs/brief.md:34`). Os `fora?` F173 F184 F193 F199 e as linhas de cobrança online de clube e pacote (F179 F186 F192 F194 F208) passam de `fora` para "depende do estudo".

### 2026-12-07 — empréstimo — pergunta 2 da 0003
- **Decisão (palavras do dono):** "Sim aceitar, mas deve mostrar na configuração da etapa de empréstimo que quando a opção de volta for ativada, atingindo a data a agenda dele na filial principal já é retornada, por isso sempre adicionar um tempo de espaço para o retorno dele." A origem oferece o barbeiro para depois do último dia; o formulário avisa para deixar folga; estender e tornar definitivo recusam por cima de atendimentos já marcados na origem.
- **Quem:** dono
- **Por quê:** o cliente fiel da origem não fica sem marcar com ele durante o empréstimo.
- **Onde vale:** `docs/decisoes/0009-agendar-na-origem-depois-do-emprestimo.md`.

### 2026-12-07 — telas da dona — pergunta 1 da 0001 (execução 8)
- **Decisão (palavras do dono):** "Não se ele estiver no modo de filiais, se ele for barbeiro individual aí sim." O barbeiro da equipe (`barber`) não altera página, horários, produtos, avaliações, despesas nem onboarding; o dono da conta (`owner`, inclusive o barbeiro individual) continua.
- **Quem:** dono
- **Por quê:** a API e o app deixavam o barbeiro da equipe mexer nas telas da dona.
- **Onde vale:** `docs/decisoes/0008-telas-da-dona-so-para-a-dona.md`.

### 2026-12-07 — serviço exclusivo — P5
- **Decisão:** "Sim, barbeiro ativo precisa ter pelo menos um serviço." A API recusa deixar um barbeiro ativo sem serviço; quem quiser um barbeiro parado o desativa.
- **Quem:** dono
- **Por quê:** sem nenhuma ligação o barbeiro "faz tudo" (`StaffServiceCoverage.php:34`) e entraria no serviço exclusivo.
- **Onde vale:** `docs/planos/preco-e-tempo-por-profissional/` (R3, AC8, AC14), `docs/decisoes/0006-servico-exclusivo-de-barbeiro.md` (T1).

### 2026-12-07 — privacidade da agenda — P4
- **Decisão:** "Sim, incluir" — o barbeiro só age (aceitar, recusar e demais ações por id) sobre os próprios pedidos; a dona sobre qualquer um da unidade. Entra na 0004 como tarefa nova.
- **Quem:** dono
- **Por quê:** `AcceptBooking.php:21-26` não confere o dono do atendimento; o barbeiro que souber o id de um pedido de colega recebe o WhatsApp do cliente.
- **Onde vale:** `docs/planos/privacidade-agenda-barbeiro/`, `docs/decisoes/0004-privacidade-da-agenda-do-barbeiro.md`.

### 2026-12-05 — privacidade da agenda — P2
- **Decisão:** o barbeiro vê só os próprios atendimentos; a dona pode liberar a agenda da unidade ligando `see_unit_agenda`.
- **Quem:** dono
- **Por quê:** a API devolve ao barbeiro os agendamentos de todos os colegas (`ListBookingRequests.php:24-29`, `ShowTodayAgenda.php:21-25`), contra a 0002 (:62, :155).
- **Onde vale:** `docs/planos/privacidade-agenda-barbeiro/`, agenda em grade (D5 = B).

### 2026-12-05 — bloqueios e agenda em grade — P3 (muda a 0002:34)
- **Decisão:** o barbeiro pode bloquear a própria agenda **se a dona permitir**, por uma chave nova `manage_own_blocks` (desligada por padrão). Ele ganha a tela "Minha agenda" já no módulo de bloqueios. Na grade, o barbeiro com a chave bloqueia a própria coluna.
- **Quem:** dono
- **Por quê:** substitui, só neste ponto, a regra "o barbeiro não trava a agenda dele" da 0002.
- **Onde vale:** `docs/planos/bloqueios-e-disponibilidade/` (D1 = A, D5 = B), `docs/planos/agenda-em-grade/` (D1 = B).

### 2026-12-05 — preço — D1 e D2 (muda o escopo do módulo)
- **Decisão (palavras do dono):** "Não existe corte onde cada barbeiro cobra um valor diferente, todos são iguais, valor que a dona define. Quando é corte especial aí vai estar escrito em um novo tipo 'Corte vip com Fulano' valor tanto." Ex.: corte geral R$ 65; "Corte VIP com Rafael" R$ 80. Cliente em "qualquer um" + corte normal paga o preço padrão da barbearia. Preço do barbeiro aparece só no agendamento (D2 = A).
- **Quem:** dono
- **Consequência:** o módulo "Preço e tempo por profissional" vira "Serviço exclusivo de barbeiro": sem preço nem duração por profissional no mesmo serviço; o especial é um serviço próprio, feito só pelos barbeiros associados.
- **Onde vale:** `docs/planos/preco-e-tempo-por-profissional/` (spec refeita).

### 2026-12-05 — agenda em grade e bloqueios — demais decisões (recomendações aceitas)
- **Agenda:** cancelar pela equipe mostra "Avisar no WhatsApp" (`wa.me`) (D2 = C); sem arrastar para bloquear (D3 = A); só o dia (D4 = A); o barbeiro vê os colegas só com `see_unit_agenda` (D5 = B); cancelar qualquer pendente/confirmado, inclusive passado (D6 = A); extrair `BaseSheet` das 4 folhas copiadas.
- **Bloqueios:** bloquear sobre agendamento cria e avisa a contagem (D2 = A); lote remove só bloqueios pontuais inteiros no período, máximo 366 dias (D3 = A); dias do serviço em coluna JSON `available_weekdays` (D4 = A); dia restrito só fica sem horários no link (D6, sem ajuste visual).
- **Quem:** dono ("Aceito todas")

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

### 2026-12-18 — agenda pelo painel (0011) — P2 a P5 da revisão das tarefas, antes da T7
- **Decisão:** decidido pela rotina (revisável); nenhuma é preço/cobrança nem contraria ADR (`docs/planos/agenda-recorrente-e-encaixe/00-status.md:25`). O dono pode rever qualquer uma sem migração.
- **P2:** decidido pela rotina (revisável) — `GET schedule/free-times` passa a recusar como a criação: profissional com `bookableOn` da data e cobertura de serviço (`STAFF_NOT_FOUND`, `STAFF_SERVICE_UNAVAILABLE`). Por quê: a criação confere as duas coisas (`CreateAppointmentByStaff.php:72`, `:84-86`) e a lista não (`ListPanelFreeTimes.php:38`, `:42-43`).
- **P3:** decidido pela rotina (revisável) — encaixe que passa de 23:59 é recusado com `SLOT_UNAVAILABLE`, nada gravado; sem código de erro novo. Por quê: `ends_at` é calculado só em `H:i` (`Schedule/Actions/CreateBookingRequest.php:27`) e a reserva compara horas dentro do mesmo dia (`Schedule/Models/BookingRequest.php:87`), então o encaixe não reservaria o horário.
- **P4:** decidido pela rotina (revisável) — a sugestão de cliente traz o e-mail não vazio mais recente do mesmo WhatsApp, dentro do mesmo tenant e do escopo da 0004; nome e WhatsApp seguem os do agendamento mais recente; sem migração nem índice. Por quê: hoje vem o e-mail da linha de maior id, mesmo vazio (`Schedule/Actions/SearchBookingClients.php:41-46`, `:55`).
- **P5:** decidido pela rotina (revisável) — o barbeiro sem `seePrices` não vê preço na tela de agendar (lista, resumo e resultado). Por quê: a API já zera os campos de dinheiro para ele (`backend/bootstrap/app.php:50`, `RedactMoneyForStaff.php:58`, `:121-122`, decisão 0001 P3) e o `ServiceCard` mostraria "R$ 0,00" (`frontend/src/Domain/Schedule/ServiceCard.vue:12,42`).
- **Quem:** rotina (decidido pela rotina, revisável)
- **Onde vale:** `docs/planos/agenda-recorrente-e-encaixe/03-tarefas.md` (seção "Perguntas"; tarefa nova T7a para P2, P3 e P4; AC-T7c da T7 para P5).

## 2026-12-19 · 0011 P6 (série e cliente global)
- **P6:** decidido pela rotina (revisável) — a série segue o padrão da T3: o `Client` global só é resolvido dentro da transação, depois de haver ao menos uma ocorrência livre; se todas falham (AC48), nenhum `Client`, agendamento ou `booking_series` é gravado. Por quê: o "nada é gravado" da T3 vale para toda recusa do pedido inteiro; um `Client` criado por pedido recusado é dado pessoal sem uso.
- **Quem:** rotina (decidido pela rotina, revisável)
- **Onde vale:** `docs/planos/agenda-recorrente-e-encaixe/03-tarefas.md` (Perguntas, P6; T9, AC48).

## 2026-12-21 · 0007 revisão das tarefas pelo Fable (R1 a R15)
- **Decidido pela rotina (revisável):** R1 a R15 em `docs/planos/agenda-em-grade/03-tarefas.md`; nenhuma é preço nem contraria ADR aceito. As que mais mudam a spec: R1 (3 consultas em vez de 2, jornada por `HoursForDate`), R2 (coluna extra para quem não trabalha no dia mas tem atendimento), R4 (jornada fechada devolve horas nulas), R6 (férias da barbearia não pintam a grade, fora do MVP), R10 (recarrega ao voltar à aba, sem `useLiveRefresh`/polling). T2b e T3b criadas (T4-T11 não renumeradas); total ~10,75 dias.
- **Quem:** rotina, `linkcut-projetista` em fable.

## 2026-12-21 · 0007 T3b (R16 e R17)
- **Decidido pela rotina (revisável):** R16, nota do bloqueio de colega não aparece para o barbeiro na grade; R17, coluna extra fica com `can_block = false` mesmo que a rota de bloqueio aceite.
- **Quem:** rotina.
- **Onde vale:** `docs/planos/agenda-em-grade/03-tarefas.md` (R16, R17).

## 2026-12-23 · 0007 T9 (R18)
- **Decidido pela rotina (revisável):** R18, o valor `?folha=bloquear.*` leva o dia da grade; dia diferente fecha a folha, para recarregar a página nunca bloquear outro dia.
- **Quem:** rotina.
- **Onde vale:** `docs/planos/agenda-em-grade/03-tarefas.md` (T9 e contrato da 0011 T16).

## 2026-12-24 · 0007 T10 (folha do atendimento)
- **Decidido pela rotina (revisável):** "Avisar no WhatsApp" só aparece para o atendimento cancelado nesta tela (não diz "foi cancelado" quando foi o cliente que cancelou) e some ao recarregar; a folha pode ser fechada durante o envio e a recusa aparece na página, até trocar de dia.
- **Quem:** rotina.
- **Onde vale:** `frontend/src/Domain/Schedule/AgendaActionSheet.vue`, `AgendaGridView.vue`.

## 2026-12-24 · Bugs do ambiente local (B-0014 a B-0017)
- **Decidido pelo dono:** (1) o admin (dono da conta) tem acesso a tudo, sempre; limitações só existem na ficha dos outros barbeiros. (2) Quem veio de `/<slug>` mantém as cores daquela barbearia em toda a área do cliente; o tema padrão fica para as páginas da linkcut e para quem nunca abriu uma barbearia no aparelho. (3) A folha da agenda ganha Confirmar e Recusar; Concluir continua no painel inicial (muda o "fora do MVP" da 0007).
- **Quem:** dono, no chat.
- **Onde vale:** `TeamView.vue`, `UpdateStaffPermissions.php`, `App.vue`, `AgendaActionSheet.vue`, `docs/planos/agenda-em-grade/02-spec.md`.

## 2026-12-24 · 0012 revisão das tarefas pelo Fable (ACN1 a ACN14)
- **Decidido pela rotina (revisável):** ACN1 a ACN14 em `docs/planos/comanda/03-tarefas.md`; nenhuma é preço nem contraria ADR aceito. As que mais mudam o produto: ACN1 (repetir o "Concluir" segue 409, como hoje), ACN2 e ACN4 (a comissão vai para o barbeiro atual do atendimento), ACN8 (comanda pela agenda só para atendimento confirmado de hoje), ACN9 e ACN10 (a dona descarta comanda aberta), ACN12 (menu "Comandas" só para a dona).
- **Quem:** rotina, `linkcut-projetista` em fable.

## 2026-12-24 · 0011 T17 (alvo de toque no design system)
- **Decidido pela rotina (revisável):** `ToggleSwitch` ganhou área de toque invisível de 44 px e `ChoiceChips` passou de 40 para 44 px de altura, em todas as telas que os usam.
- **Quem:** rotina, com parecer do `linkcut-analista-ds`.
- **Onde vale:** `docs/planos/design-system/parecer-alvo-toque-44px.md`.

## 2026-12-24 · 0012 ACN15 (reabrir e concluir de novo)
- **Decidido pela rotina (revisável):** a comanda reaberta mantém o preço e o custo dos itens da 1ª conclusão; regras e ajustes de comissão continuam sendo relidos. Efeito para a dona: corrigir o custo do serviço, reabrir e concluir de novo não corrige mais o número, até existir o descarte de comanda (T7b, ACN9).
- **Por quê:** o ADR 0004 (`:52`) manda a comanda voltar a `open` com itens e pagamentos.
- **Quem:** rotina, com parecer do `linkcut-revisor`.
- **Onde vale:** `docs/planos/comanda/03-tarefas.md` (ACN15).

## 2026-12-25 · 0012 T5 (comandas de contas já excluídas)
- **Decidido pela rotina (revisável antes de publicar):** uma migration troca por "Cliente removido" o nome nas comandas ligadas a agendamentos já anonimizados pela exclusão de conta. Não tem volta depois de rodar. Só alcança agendamento com nome trocado, WhatsApp e e-mail vazios e sem conta ligada.
- **Por quê:** desde a T4 todo "Concluir" grava o nome na comanda; corrigir só daqui para a frente deixaria o nome de quem já pediu a exclusão (B-0029).
- **Quem:** rotina, com parecer do `linkcut-revisor`.
- **Onde vale:** `backend/database/migrations/2026_12_25_100000_anonymize_tabs_of_deleted_clients.php`.

### 2026-12-25 — caixa diário (0015) — D1 a D24, menos D16
- **Decidido pela rotina (revisável):** domínio `Cashier`; um caixa aberto por unidade; só a dona opera; saída acima do saldo aceita com confirmação; diferença registrada sem virar receita nem despesa; vale só para profissional ativo; só o tipo despesa cria despesa avulsa; F79 vai inteira para o módulo 9; a Fase A roda antes de a 0012 terminar.
- **Não decidido:** D16 (P1), porque muda uma frase do ADR 0004. Espera o dono.
- **Quem:** rotina, pelo `linkcut-projetista` (fable).
- **Onde vale:** `docs/planos/caixa-diario/02-spec.md` (seção de decisões), decisão 0015.

### 2026-12-25 — caixa diário (0015) — quem removeu um movimento
- **Decidido pela rotina (revisável):** `DeleteCashMovement` recebe o usuário e o registra no log; a T3 foi dividida em T3 (abrir e caixa atual) e T3b (movimentos).
- **Quem:** rotina, a partir da revisão da T1 e da revisão das tarefas pelo `linkcut-projetista` (fable).
- **Onde vale:** `docs/planos/caixa-diario/03-tarefas.md`.

### 2026-12-26 — respostas do dono no chat (depois da rotina 18:45)
- **0015 P1 = A:** o dinheiro da comanda entra no caixa quando o pagamento é registrado. Muda a frase do ADR 0004 (linha 71), pelo rascunho `docs/planos/caixa-diario/07-adr-rascunho.md`. A Fase B do caixa passa a esperar só a 0012 (T7b; a T12 também a T9).
- **0012, conferência antes da T6:** o dono não vai rodar a conferência em produção; pediu que a rotina faça um ensaio local no lugar. Limite: o ensaio usa dados de demonstração, não os de produção.
- **Dependências do backend:** pode atualizar `nesbot/carbon` e `spomky-labs/pki-framework` (fecha o B-0010).
- **"Concluir" informando a forma de pagamento:** vira a tarefa seguinte ao MVP do caixa. Ideia para depois (sem tarefa): no onboarding, exigir a configuração da forma de pagamento para ativar a barbearia.
- **Teto de consultas da 0012:** ainda sem resposta; o dono pediu uma explicação simples.
- **Quem:** dono, no chat. O dono pediu que tudo isso vá para a rotina, não para o chat.
- **Onde vale:** painel ("Pedidos do dono para a rotina"), `caixa-diario/00-status.md`, `comanda/00-status.md`.

## 2026-12-27 · rotina 08:45 · ensaio da conferência da 0012 sem o `PerformanceSeeder`
- **Decidido pela rotina (revisável):** o pedido do dono citava banco SQLite e o `PerformanceSeeder`, mas o seeder recusa SQLite (`backend/database/seeders/PerformanceSeeder.php:38`) e não gera comissão. A rotina manteve o SQLite e gerou comissão pelas rotas do app antigo (regras, atendimentos concluídos e reabertos, fechamentos) em 3 tenants. Diferença 0; T6 aberta.
- **Modelo do verificador:** `linkcut-verificador` rodou em sonnet neste ensaio (o padrão é haiku), por ser conferência de dinheiro com scripts próprios.
- **Onde vale:** `comanda/08-ensaio-conferencia-f1.md`, `comanda/00-status.md`.

## 2026-12-27 · rotina 13:45 · P1 do caixa aplicada como ADR novo, não como edição do 0004
- **Decidido pela rotina (revisável):** o dono pediu mudar a frase da linha 71 do ADR 0004. `docs/adr/README.md:10` diz que ADR aceito não se edita; a resposta A foi gravada como ADR 0005, que complementa o 0004, e o 0004 ficou intacto.
- **Modelo do implementador na 0015 T5:** opus (o `00-status.md` previa sonnet), por tocar exportação e exclusão de dados (LGPD).
- **MENOR da revisão da T5:** não corrigidos neste disparo (teto de 3 tarefas); anotados na T9.
- **Onde vale:** `docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md`, `caixa-diario/03-tarefas.md` (T9).

## 2026-12-27 · rotina 18:45 · 0015 T6
- **Decidido pela rotina (revisável):** cartão "Entradas" = só reposições, "Saídas" = sangria + despesa + vale (a spec não define); limite de R$ 100.000,00 na abertura validado no aparelho, com texto novo `cashier.validation.amountRange`; `frontend/src/App.vue` incluído na T6 para limpar o caixa na saída da conta (achado I3 da revisão); no 409 de caixa já aberto, a tela recarrega e mostra o caixa.
- **MENOR da revisão da T6:** M3, N1, N2 e N3 anotados na T7; registro do texto novo e do `App.vue` na spec, na T9.
- **Onde vale:** `caixa-diario/00-status.md`, `caixa-diario/03-tarefas.md` (T7, T9), `caixa-diario/06-gates-tarefa-6.md`.

## 2026-12-28 · rotina 08:45 · 0015 T7
- **Decidido pela rotina (revisável):** limites da tela iguais aos da API, com dois textos novos (`cashier.validation.movementAmountRange`, `cashier.validation.countedRange`); "Fechar caixa" abre o formulário no lugar dos botões e oculta a remoção de movimento; depois de fechar, resumo e "Abrir novo caixa" com foco no título; a folha de movimento usa `?movimento=1` e não fecha por Esc, X ou toque fora durante o envio; `cashier.store.test.ts` incluído na T7 a pedido da revisão.
- **MENOR da revisão da T7:** N1 (voltar do navegador fecha a folha durante o envio) anotado na T8; M4 (textos novos na spec) na T9.
- **Onde vale:** `caixa-diario/00-status.md`, `caixa-diario/03-tarefas.md` (T8, T9), `caixa-diario/06-gates-tarefa-7.md`.

## 2026-12-28 · 0015 Fase C · "Concluir" informando a forma de pagamento (pedido 3 do dono)
- **Decidido pela rotina (revisável):** nenhuma é preço nem contraria ADR aceito (0004 e 0005 relidos).
- **C1:** vira a Fase C do caixa (0015), tarefas T13 (backend) e T14 (tela), 2 dias. Por quê: é o primeiro item de "Fora do MVP" da spec do caixa e o dono pediu "a tarefa seguinte ao MVP do caixa".
- **C2:** o "Concluir atendimento" de um toque continua sem pagamento; informar é opcional, por um botão novo "Concluir com pagamento". Por quê: condição de ouro da spec e D5 do ADR 0004.
- **C3:** rota nova `complete-with-payment`, que registra o pagamento pelo `RecordTabPayment` e conclui pelo `CompleteAppointment` na mesma transação; `CompleteAppointment` e `CloseTab` não são editados. Por quê: ADR 0005, itens 1 e 2.
- **C4:** o valor é o que falta pagar na comanda, calculado pela API; a tela não mostra nem envia valor. Por quê: o barbeiro sem `see_prices` não recebe preço (`RedactMoneyForStaff.php:117-128`).
- **C5:** comanda já paga ou atendimento de preço 0 conclui sem pagamento novo, sem erro.
- **C6:** cartão pede tipo e bandeira, como na comanda (AC24 da 0012); não há atalho com bandeira "outra".
- **C7:** o barbeiro da equipe também usa, no próprio atendimento; o dinheiro cai no caixa da unidade (AC36 da spec já previa).
- **C8:** "Desfazer" reabre e depois remove o pagamento (duas chamadas); se a remoção falhar a tela avisa e o dinheiro não duplica.
- **C9:** sem caixa aberto, o dinheiro é registrado "fora do caixa" e a agenda não avisa (o barbeiro não vê o caixa, D3).
- **C10:** o aviso do caixa sem vendas em dinheiro (`cashier.noCashSalesHint`) passa a citar "Concluir com pagamento".
- **C11:** dependências: 0012 T7b e 0015 T10 (T13); a tela não espera a 0012 T9.
- **Quem:** rotina, `linkcut-projetista` em fable.
- **Onde vale:** `docs/planos/caixa-diario/03-tarefas.md` (Fase C), decisão 0015 (P13, P14).

## 2026-12-29 · rotina 08:45 · 0012 T6
- **ACN5 com 409 (decidido pela rotina, revisável):** profissional que não faz o serviço em venda avulsa devolve 409 `STAFF_SERVICE_UNAVAILABLE`, o status da exceção existente de `Team`, e não 422 como o plano escrevia. Por quê: o plano pedia "a mesma exceção" da reatribuição; mudar o status afetaria a reatribuição e o agendamento pelo painel.
- **Profissional gravado no fechamento:** o `SealTab` recebe o profissional e grava o `staff_id` no UPDATE do fechamento; `UpdateTabStaff` não foi criado. Por quê: o UPDATE separado levava o fechamento de atendimento reatribuído a 16 consultas, acima do teto de 15 do ADR 0004.
- **Itens e pagamentos lidos sob trava:** a leitura com trava do `FindTab` trava também `tab_items` e `tab_payments`. Por quê: achado I1 da revisão (em MySQL o "Concluir" podia fechar com itens antigos). Risco de deadlock vira exigência da T7.
- **Serviço extra em comanda de agendamento (decidido pela rotina, revisável):** passa a exigir que o barbeiro atual do agendamento faça o serviço, com a mesma recusa do ACN5; entra na T7. Por quê: coerência com o serviço exclusivo (0006) e com o ACN5.
- **Quem:** rotina (orquestrador, com os achados do `linkcut-revisor` e do `linkcut-performance`).
- **Onde vale:** `docs/planos/comanda/03-tarefas.md` (T6, T7, T8), `06-gates-tarefa-6.md`.

### 2026-12-29 (rotina 13:45) — 0012 T7, decidido pela rotina (revisável)
- **Barbeiro em venda avulsa:** 403 `OWNER_REQUIRED`, não 404. Por quê: o teste da T6 já exigia; a venda avulsa é só da dona (D10).
- **Reabrir comanda já aberta:** 409 `INVALID_STATUS_TRANSITION`.
- **Lista:** `status` (`open` ou `closed`) é obrigatório; `date` só vale para as fechadas, pela data do fechamento no fuso do tenant.
- **`from-booking`:** 201 ao criar, 200 quando a comanda já existia (achado M5 da revisão).
- **Fechar pela rota:** `CloseTab::handleForUser` trava o agendamento antes da comanda e confere a permissão; o "Concluir" segue em `handle`.
- **Teto de 15 consultas:** continua medido só no passo de fechar (`03-tarefas.md:227`); a rota inteira dá 18 e 23. Pergunta ao dono no painel.
- **Quem:** rotina (orquestrador, com os achados do `linkcut-revisor` e do `linkcut-performance`).
- **Onde vale:** `docs/planos/comanda/03-tarefas.md` (T7, T7b), `06-gates-tarefa-7.md`.

### 2026-12-29 (rotina 18:45) — 0012 T7b, decidido pela rotina (revisável)
- **Teto do pagamento:** de 1 a 10.000.000 centavos (R$ 100.000,00), 422 fora disso. Por quê: mesmo limite do caixa (`backend/src/Domain/Cashier` `AddCashMovementData.php:28`) e evita estourar a coluna; a spec só pedia valor > 0.
- **Respostas:** `POST payments` 201 e `DELETE payments/{paymentId}` 200, com a comanda atualizada (como as rotas de item); `DELETE sales/tabs/{id}` 204 sem corpo.
- **Barbeiro que tenta descartar:** 403 `OWNER_REQUIRED` antes de qualquer busca, mesmo que a comanda não exista.
- **Comanda sem itens aceita pagamento:** nenhum AC proíbe; D11 já aceita pagamento maior que o total.
- **Pagamento sem vínculo com o caixa:** `cash_session_id` nulo; o vínculo é da 0015 T10 (AC36 a AC39).
- **Lista do barbeiro:** `Sales\ListTabs` recebe uma função do Orchestrator que diz quais agendamentos são do barbeiro e só então carrega itens e pagamentos (o revisor conferiu a fronteira; precedente em `ReassignBookingRequest.php:28`).
- **Quem:** rotina (orquestrador, com os achados do `linkcut-revisor` e do `linkcut-performance`).
- **Onde vale:** `docs/planos/comanda/03-tarefas.md` (T7b, T8), `06-gates-tarefa-7b.md`.

### 2026-12-30 (rotina 08:45) — 0012 T8, decidido pela rotina (revisável)
- **Tela provisória da comanda:** `/painel/comandas/:id` abre `TabPlaceholderView.vue` até a T9; "Nova venda" já cria a comanda. Por isso a T8 não deve ser publicada sem a T9.
- **Menu:** "Comandas" entra em "Mais", depois de "Caixa", só para a dona (ACN12); "Mais" fica marcado nas rotas de comanda (`PanelNav.vue`, fora da lista literal da T8).
- **Lista:** mostra o total da aba ("Total em aberto" / "Total fechado hoje"); sem nome de cliente, o título é "Venda avulsa" ou "Atendimento"; valor que o barbeiro não pode ver aparece como "—".
- **Comissão de venda avulsa no relatório:** "Venda avulsa #número em data".
- **Limpeza da store:** `clear()` na troca de unidade e no logout, como no Caixa (`App.vue`, `organization.store.ts`, fora da lista literal da T8; achado M1 da revisão).
- **Quem:** rotina (orquestrador, com os achados do `linkcut-revisor`).
- **Onde vale:** `docs/planos/comanda/03-tarefas.md` (T8, T9), `06-gates-tarefa-8.md`.

### 2026-12-30 (rotina 13:45) — 0012 T9, decidido pela rotina (revisável)
- **Quantidade do item:** o seletor de produtos sempre lança quantidade 1; não há campo de quantidade. Para dois do mesmo produto, a dona adiciona duas vezes.
- **Remover pagamento:** a tela não oferece, embora a rota exista desde a T7b, porque o AC32 só pede registrar. Pagamento errado em comanda aberta se desfaz descartando a comanda.
- **Descartar:** a confirmação usa o `confirm` do navegador, não um diálogo próprio.
- **Voltar e troca de unidade:** a dona vai para a lista de comandas e o barbeiro para `/painel`, porque a lista é só da dona (ACN12).
- **Preço oculto:** produto com preço escondido pela redação de valores aparece como "—" (`sales.hiddenValue`), não como R$ 0,00 (achado M1 da revisão).
- **Textos novos:** bloco `sales.tab.*` em `frontend/src/i18n/pt-BR.ts`; os textos da tela provisória (`sales.placeholder.*`) foram apagados.
- **Quem:** rotina (orquestrador, com os achados do `linkcut-revisor`).
- **Onde vale:** `docs/planos/comanda/03-tarefas.md` (T9, T10), `06-gates-tarefa-9.md`, `07-revisao-tarefa-9.md`.

## 2026-12-31 · 0015 T11 (caixa diário, Fase B) · decidido pela rotina (revisável)
- **Onde aparece:** `cash_payments` (a lista de vendas em dinheiro) só no detalhe `GET cashier/sessions/{id}`; em `cashier/current` e nas listas vem `null`, como já acontece com `movements`. O AC45 e a seção 7 da spec só pedem no detalhe.
- **Sem caixa aberto:** `unassigned` vem `{total_in_cents: 0, count: 0}` e **não custa nenhuma consulta** (medido: 4 consultas, igual a antes).
- **`include-unassigned` sem caixa aberto:** 409 `CASH_SESSION_NOT_OPEN`, o mesmo código de `POST current/movements`. A spec não definia.
- **Ordem da lista:** da venda mais nova para a mais antiga, como os movimentos.
- **Arquivo fora da lista do plano:** `B/Sales/Support/UnassignedCashPayments.php`, para o resumo e a ligação usarem a mesma consulta e nunca divergirem entre o que é mostrado e o que é ligado. A revisão conferiu que não é acoplamento novo.
- **Log:** `cashier_unassigned_cash_included`, sem nome de cliente.
- **Quem:** rotina (orquestrador, com os achados do `linkcut-revisor` em opus).
- **Onde vale:** `docs/planos/caixa-diario/03-tarefas.md` (T11), `06-gates-tarefa-11.md`, `07-revisao-tarefa-11.md`, `08-performance-tarefa-11.md`, `00-status.md`.
- **Não decidido pela rotina, foi para o dono:** o "fora do caixa" em **caixa reaberto de outro dia** (R6 × R7). O código segue o texto literal da R7 e do AC44; a R6, que o `RecordTabPayment` já aplica, diz o contrário. Recomendação registrada no painel: opção **A** (respeitar a R6), que a rotina segue na T12 se não houver resposta.

## 2026-12-31 · 0015 T11b (caixa diário) · decidido pela rotina (revisável) · **D25 da spec**
- **A pergunta:** o "fora do caixa" devia alcançar as vendas de data **≥** a do caixa aberto mesmo quando o caixa foi **reaberto de outro dia**? A R7 dizia que sim ao pé da letra; a R6, já aplicada no registro do pagamento (`RecordTabPayment.php:68`, AC38), dizia que não.
- **Decisão: A.** O "fora do caixa" segue a R6. Caixa **nunca reaberto**: comandas com data ≥ `business_date`. Caixa **reaberto**: só comandas da **própria** data de referência. Predicado `reopened_at !== null`, o mesmo que o código já usava, sem relógio, para a regra não ter duas definições.
- **Fundamento:** sem isso, "Incluir no caixa" desfazia a R6 com um toque — o mesmo dinheiro que a R6 recusa no registro entrava no caixa logo depois. Efeito: saldo previsto de um dia antigo inflado com dinheiro que não esteve na gaveta (R2), fechamento acusando falta inexistente (R3), e o aviso de tela já aprovado ("As vendas de hoje não entram nele.", `02-spec.md:252`) virando mentira. A própria D9 dá o motivo da R6.
- **Não contraria o ADR 0005** (o dinheiro continua entrando no registro do pagamento, `CloseTab` e vizinhos intocados, ordem de travas inalterada) e não envolve preço nem cobrança.
- **Errata aplicada:** R7 (`02-spec.md:75`), AC44 (`:135`) e a linha D25 na tabela de decisões. R6, AC38, `reopenedWarning`, tabela de custos e contrato da API inalterados.
- **Quem:** rotina — `linkcut-projetista` em `fable` decidiu e escreveu a errata e a tarefa; o orquestrador colou e executou pelo `linkcut-implementador`.
- **Onde vale:** `docs/planos/caixa-diario/09-decisao-r6-r7-t11b.md`, `02-spec.md` (R7, AC44, D25), `03-tarefas.md` (T11b e a dependência da T12), `06-gates-tarefa-11b.md`, `07-revisao-tarefa-11b.md`, `00-status.md`.
- **Aberto para o dono (regra nova, não decidida):** dinheiro recebido num dia **sem caixa nenhum**, anterior à data do caixa de hoje, não é oferecido por caixa nenhum. Quer um destino para ele?

## 2026-12-31 · rotina 18:46 · 0012 T11 (comanda, Fase 3) · decidido pela rotina (revisável)
A tarefa deixava estes pontos em aberto; a rotina decidiu com base no código existente e no texto da spec. Tudo revisável pelo dono.

| # | Decisão | Fundamento |
|---|---|---|
| 1 | **Uma mudança por chamada** em `ChangeTabItem`: cortesia, desconto do item e valor editado não vêm juntos; mais de um é `InvalidArgumentException` | São três formas de dizer quanto a linha vale e se sobrescreveriam. Precedente do próprio repo: `Orchestrator/Tab/Actions/AddTabItem.php:51`. O mesmo vale para "em centavos ou em porcentagem" no desconto da comanda |
| 2 | **Porcentagem fora de 1 a 100** e **valor de item negativo** são recusados com 422 `INVALID_DISCOUNT` | São faixas informadas pelo usuário; a validação HTTP nasce na T12. Sem a faixa, `percent: 0` viraria desconto 0 em silêncio e `percent: -5` gravaria desconto negativo, que não cai na recusa por "maior que o subtotal" |
| 3 | **Desconto ou valor editado desmarcam a cortesia** (`is_courtesy => false`); já `is_courtesy: false` numa linha que não é cortesia não mexe em nada | Com cobrado > 0 a linha não é cortesia. A assimetria evita apagar o desconto do item sem ninguém ter pedido |
| 4 | O rateio é gravado em **uma instrução em lote** (`upsert` por `id`), não com SQL cru nem com um `UPDATE` por item | O `UPDATE ... CASE` pelo query builder **não é portável**: a ordem dos parâmetros do `SET` muda entre a gramática do SQLite (onde os testes rodam) e a do MySQL (produção), e acertar uma quebraria a outra. A alternativa seria SQL à mão com `tenant_id` repetido na unha, contra a regra do kernel (`Domain/Tenant/Context/CurrentTenant.php:12-13`). Mesmo formato já usado em `Settings/Actions/UpdateScheduleSettings.php:45-55` |

- **Nada aqui é preço ou cobrança** (são regras de faixa e de forma de gravação) e **nada contraria ADR aceito**. O único ponto que encosta num ADR — o teto de 15 consultas do 0004 — **não foi decidido pela rotina**: virou pergunta ao dono, porque mexer em ADR aceito é parada obrigatória.
- **Quem:** rotina — `linkcut-implementador` em `opus` propôs, com o fato de cada uma; o orquestrador aceitou e a revisão independente conferiu.
- **Onde vale:** `backend/src/Domain/Sales/Actions/{ChangeTabItem,ApplyTabDiscount,SealTab}.php`, `docs/planos/comanda/{06-gates-tarefa-11.md,07-revisao-tarefa-11.md,00-status.md}`, `docs/decisoes/0012-comanda.md` (seção 7).

## 2027-01-01 · rotina 08:46 · 0012 T11c — enxugar consulta em vez de esperar o dono (decidido pela rotina, revisável)

**A decisão.** Desde 31/12 o teto de 15 consultas do ADR 0004 trava as próximas tarefas da fila, e a pergunta ao dono oferecia três saídas: (a) subir o teto do ADR; (b) uma tarefa pequena de enxugar consultas; (c) pular as tarefas e seguir para o módulo 9. Passados três disparos sem resposta, **a rotina tomou a (b)**.

| # | Decisão | Fato |
|---|---|---|
| 1 | A rotina **pode** fazer a (b) sem o dono | Enxugar consultas para caber sob o teto **respeita** o ADR 0004; quem o contraria é a (a), subir o teto, e essa segue sendo parada obrigatória. A (b) é escopo técnico, que a rotina decide (Limites, item 4) |
| 2 | Entrou **só um corte**: a leitura duplicada de `booking_requests` no `CloseTab::handle` | É o único que aparece no número que o `QueryBudgetTest` mede, e é o que destrava a T12. Medido: 15 → 14 sem desconto, 16 → 15 com desconto |
| 3 | **Ficou de fora** a trava descartada de `CloseTab.php:52` | Real, mas fora do caminho medido (`handleForUser` não é medido) e não destrava gate nenhum; cortá-la exigiria `ChangeBookingStatus` aceitar linha já travada, mexendo na garantia de que trava e conferência de status andam juntas |
| 4 | **Ficou de fora** ler as regras de comissão em lote | Não muda nada no cenário de 1 serviço que o teste mede, mexe na precedência barbeiro × geral e é dinheiro. Vira tarefa própria, e é uma das saídas do `[DECIDIR D13]` |
| 5 | A data passou a ser conferida **na linha travada**, dentro da transação e antes do `update` | Fora da transação, um chamador sem transação própria deixaria o agendamento `completed` e devolveria 409. O teste novo guarda isso pelo `transactionLevel` |

- **Nada aqui é preço ou cobrança.** O teto do ADR 0004 **não foi alterado**: ele continua em 15, e a tarefa existe justamente para caber nele.
- **O que a decisão NÃO resolve, dito sem arredondar:** a 0012 T13 continua travada (a conferência de período soma 2 ou 3 consultas: daria 16/17 sem desconto e 17/18 com). A T12 cabe, mas com **folga 0** no caminho com desconto. A pergunta ao dono **segue aberta** e agora é mais estreita: ela vale para a T13, não mais para a T12.
- **Quem:** rotina — `linkcut-projetista` em `fable` projetou a tarefa e decidiu o recorte; `linkcut-implementador` em `opus` aplicou; `linkcut-performance` mediu antes e depois, em separado; `linkcut-revisor` em `opus` conferiu.
- **Onde vale:** `backend/src/Domain/Schedule/Actions/{ChangeBookingStatus,MarkBookingRequestCompleted}.php`, `docs/planos/comanda/{03-tarefas.md,06-gates-tarefa-11c.md,07-revisao-tarefa-11c.md,00-status.md}`, `docs/decisoes/0012-comanda.md` (seção 7).

## 2027-01-02 (rotina 13:46) — módulo 9: 31 decisões da rotina, 1 pergunta ao dono

**Decidido pela rotina (revisável pelo dono), pela delegação de 2026-12-18.** Texto completo na seção 9 de
`docs/planos/pagamento-de-comissao/02-spec.md` (D1 a D31); decisão no repositório em
`docs/decisoes/0016-pagamento-de-comissao.md`. Resumo do que muda o produto:

| # | Decisão | Por quê |
|---|---|---|
| D1, D2 | O recibo mora no `Finance`; as rotas em `Orchestrator/CommissionPayout`; `commission_entries.paid_at` é a **única coluna nova no razão**, e o vínculo fica nas linhas do recibo | O ADR 0004 item 2 diz que o `Finance` é dono do razão, e `Finance` não pode importar `Cashier` nem `Team` (ADR 0001). **Nenhum ADR novo foi preciso** |
| D3 | Pagar **não exige** fechar o período; `closing_id` continua não sendo pagamento | Fechar período e pagar são coisas diferentes, e hoje só a primeira existe (`CloseCommissionPeriod.php:17-49`) |
| D4, D12 | Paga **todas as comissões não pagas** do profissional no período, sem escolher linha a linha; total negativo é recusado, sem saldo devedor | O concorrente também gera o pagamento por profissional e período (`00-catalogo.md:37,280`); seleção linha a linha é escopo que não fecha lacuna |
| D6, D7 | Só a dona paga, desfaz e lança; o barbeiro vê os próprios recibos com `see_own_commission`; **nenhuma permissão nova** | É o recorte que `PresentCommissionReport.php:39-55` já aplica; chave nova de equipe seria decisão de produto sem lacuna que a peça |
| D8, D9 | Desfazer mantém o recibo marcado e apaga as linhas; comanda com comissão paga **não reabre** antes disso (F79) | A trava entra por dentro do `AssertAppointmentNotInClosedPeriod` que já existe (`:23-36`), com **+0 consultas**, sem editar `ReopenTab` nem `ReopenAppointment` |
| D10 | Pagamento de comissão **não é despesa** e não entra no resultado do mês | `ShowMonthToDate.php:28-47` não referencia comissão hoje; mexer nisso mudaria o número que o dono já lê |
| D11, D14 | O `Finance` guarda o id do vale descontado; o vale entra **inteiro e uma vez só**; vale já descontado não sai do caixa (409) | `cash_movements.staff_id` é anulável e **sem FK** (`2026_12_26_100000:53`): o vínculo tem de ser guardado do lado de quem desconta |
| D15, D16, D17 | Origem "por fora" ou "do caixa aberto"; saldo insuficiente **não** bloqueia; desfazer pagamento de caixa fechado dá 409 | Pagar pelo caixa cruza `Finance` × `Cashier` e por isso fica no `Orchestrator` (ADR 0001); não bloquear por saldo é o mesmo diferencial já adotado no caixa |
| D20 a D24 | **Fora do MVP:** salário fixo (F34), caixinha e gorjeta (F91), comissão de produto (F71), auxiliar (F66) e o "líquido" da taxa (F72) | F71 depende do módulo 10, que **não existe**; F66 pede uma segunda comissão por comanda; cada um ficou com o ponto de encaixe escrito |
| D25, D26 | Aba "Pagamentos" na tela de comissão que já existe, mais a rota do recibo; **nenhum componente novo** de design system | A auditoria confirmou o veredito (0 bloqueantes), com uma exceção: o `ChoiceChips` ganha opção desabilitada na T25 |

- **Nada aqui é preço ou cobrança**, e **nenhuma decisão contraria os ADRs 0001, 0004 ou 0005**.
- **A única pergunta que ficou para o dono (P1, não bloqueia nenhuma fase):** quando existir a taxa da bandeira do cartão
  (módulo 11), o linkcut deve oferecer o **repasse dessa taxa ao barbeiro**, e com que regra? A rotina não decidiu de
  propósito: a taxa é dinheiro de terceiro e a regra diz quanto a barbearia cobra de quem. O catálogo registra só que o
  "líquido" é o valor "após taxa da bandeira dividida entre as partes", com a **regra do rateio não detalhada**
  (`concorrencia/00-catalogo.md:85`). Recomendação, sem decidir: **(A) não repassar agora**, que é o que o código já faz
  (`RecordTabLedger.php:85-88`; ADR 0004 item 5), e rever com a (B) quando o módulo 11 trouxer a taxa por bandeira.
- **Quem:** rotina — `linkcut-explorador` × 2 (mapa do código, backend e frontend), `linkcut-projetista` em `fable`
  (spec, as 31 decisões e a aprovação), `linkcut-analista-ds` (auditoria das telas), `linkcut-projetista` em `sonnet`
  (26 tarefas e o rascunho da decisão). **Nenhum implementador, nenhum verificador: não houve código.**
- **Onde vale:** `docs/planos/pagamento-de-comissao/{00-mapa-codigo,01-concorrencia,02-spec,02b-design-system,03-tarefas,04-decisao-rascunho,00-status}.md`, `docs/decisoes/0016-pagamento-de-comissao.md`, `docs/decisoes/README.md`, `docs/planos/README.md`.
