# 0006. Serviço exclusivo de barbeiro

- **Status:** Aplicado (2026-12-16, rotina 18:45)
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-12-05
- **Origem:** chat do arquiteto (resumo da conversa com o dono)
- **Base:** nenhum (relacionadas: `docs/decisoes/0001-filiais-e-equipe.md`, `docs/decisoes/0002-filiais-e-equipe-telas.md`)

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
O módulo nasceu como "Preço e tempo por profissional" (mesmo serviço com preço e duração diferentes por barbeiro, como o concorrente F25/F26). O dono descartou isso, nas palavras dele: "Não existe corte onde cada barbeiro cobra um valor diferente, todos são iguais, valor que a dona define. Quando é corte especial aí vai estar escrito em um novo tipo 'Corte vip com Fulano' valor tanto."

Exemplo dele: corte geral R$ 65; "Corte VIP com Rafael" R$ 80, que só o Rafael faz. Cliente em "qualquer um" + corte normal paga o preço padrão da barbearia. O preço do barbeiro aparece só no agendamento (no especial, é o preço do próprio serviço).

O módulo vira "Serviço exclusivo de barbeiro": um serviço comum (nome, preço e duração definidos pela dona) que só os barbeiros associados fazem. A associação serviço × barbeiro já existe (`staff_services`); faltam a edição pela tela do serviço (F27), as travas do agendamento e o atalho no link da bio.

## 2. Decisões do dono
- Não existe preço nem duração por barbeiro dentro do mesmo serviço (F25 e F26 descartados). Nenhuma coluna nova em `staff_services`.
- O serviço especial é um serviço próprio, com nome, preço e duração da dona (ex.: "Corte VIP com Rafael", R$ 80); só os barbeiros associados o fazem.
- O cliente em "Qualquer um" com serviço normal paga o preço padrão da barbearia.
- O serviço exclusivo é identificado na página pública pelo próprio nome; sem selo nem preço por barbeiro.
- Barbeiro ativo precisa ter pelo menos um serviço (dono, 07/12): a API recusa deixá-lo sem nenhum; barbeiro parado se desativa.
- Verificável: com o VIP ligado só ao Rafael, a lista pública de barbeiros do VIP traz só o Rafael; pedido do VIP com outro barbeiro recebe 409 `STAFF_SERVICE_UNAVAILABLE`; barbeiro novo não entra no VIP; a tela do serviço mostra "Quem faz este serviço".

## 3. Referências
- **`barber-saas`:** não se aplica.
- **Planos:** `docs/planos/preco-e-tempo-por-profissional/` (`02-spec.md` com os 34 ACs e as evidências `arquivo:linha`, `03-tarefas.md` com T1 a T5, `01-concorrencia.md`). Registro da decisão: `docs/planos/_registros/decisoes.md:15-19`.
- **Figma, telas e prints:** nenhum. Telas: bloco "Quem faz este serviço" no card do serviço na aba Agenda (interruptores por barbeiro, botão "Salvar barbeiros"); seletor de barbeiro do modal de agendamento sem "Qualquer um" quando só um barbeiro faz o serviço.

## 4. Como aplicar
Passos em ordem. Detalhes, arquivos, "não tocar" e comandos em `docs/planos/preco-e-tempo-por-profissional/03-tarefas.md`.

- [x] **P1 — Regras do agendamento e da equipe (T1).** `RequestBooking` e `ShowAvailability` recusam barbeiro que não faz o serviço; `SeedStaffSchedule::forStaff` não liga barbeiro novo aos serviços exclusivos; `PUT team/staff/{id}/services` recusa lista vazia.
  - **Aceite:** AC1 a AC9 com os testes `StaffAgendaTest`, `NewStaffServicesTest` e `StaffServicesTest`; `php artisan test` e `vendor/bin/pint --test` verdes.
- [x] **P2 — API da tela do serviço (T2).** `GET team/service-staff` e `PUT team/service-staff/{serviceId}` (só dona), com Actions em `Team` e orquestração em `Orchestrator/ServiceStaff`.
  - **Aceite:** AC10 a AC18 com `ServiceStaffTest` e o caso novo do `QueryBudgetTest` (inclui isolamento entre unidades); `ArchitectureTest` verde.
- [x] **P3 — Tela do serviço (T3).** Bloco "Quem faz este serviço" em `ServiceRow` via `ServiceStaffPicker`, com estados vazio, carregando, erro e sucesso e textos em `pt-BR.ts`.
  - **Aceite:** AC19 a AC26 com `ServiceStaffPicker.test.ts`; `npm run typecheck`, `npx vitest run` e `npm run build` verdes; conferência no navegador em 375 px e desktop.
- [x] **P4 — Link da bio (T4).** Serviço com um só barbeiro leva direto a ele (sem "Qualquer um"); com vários, "Qualquer um" sorteia só entre eles; nenhum preço por barbeiro.
  - **Aceite:** AC27 a AC32 com `BookingModalStaff.test.ts`; casos existentes sem alteração.
- [x] **P5 — Fechamento (T5).** Suítes completas e smoke de ponta a ponta.
  - **Aceite:** AC33 e AC34; `06-gates-tarefa-5.md` com os gates G1 a G10.

## 5. Fora do escopo
- Preço ou duração por barbeiro; custo ou comissão por barbeiro nesta frente.
- Selo "só com Rafael" na lista pública de serviços (mexeria no cache `booking-options`).
- Aviso ou migração de atendimentos já agendados quando um barbeiro sai de um serviço.
- Criar o serviço já com a lista de barbeiros (hoje salva a Agenda e depois restringe).
- Conferir na API da equipe que `service_ids` são da unidade (achado em `UpdateStaffServices.php:23-28`, a tratar à parte).
- Mudar a regra "barbeiro sem ligação faz tudo" (`StaffServiceCoverage.php:34`); só se impede chegar a esse estado.

## 6. Perguntas abertas
- Nenhuma. Hipótese técnica registrada na spec (R3): a API passa a recusar barbeiro ativo sem nenhum serviço; quem quiser um barbeiro parado o desativa.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-16 (rotina 18:45) — P5 (T5) aplicado · decisão **Aplicada**
- **Feito:** passada final do módulo: `pint --test` ok; `php artisan test` 651 testes, 0 falhas, com `ArchitectureTest` e `QueryBudgetTest` (AC33); vitest 608 testes, typecheck e build ok. Relatório em `planos/preco-e-tempo-por-profissional/09-relatorio.md`.
- **Provas:** `planos/preco-e-tempo-por-profissional/06-gates-tarefa-5.md`.
- **Pendente:** AC34 (smoke de ponta a ponta no navegador), Lighthouse e k6 com o dono (roteiros no gates).

### 2026-12-16 (rotina 18:45) — P4 (T4) aplicado
- **Feito:** no link da bio, serviço feito por um só barbeiro leva direto a ele (só ele no seletor, já marcado, sem "Qualquer um"; horários e pedido com o `staff_id` dele); com 2+ "Qualquer um" fica escolhido; escolha automática volta a "Qualquer um" ao tirar o serviço, escolha manual fica enquanto o barbeiro faz os serviços; falha da lista não escolhe ninguém sozinho; 409 `STAFF_SERVICE_UNAVAILABLE` mostra o erro e recarrega a lista. Lógica pura em `frontend/src/Domain/Schedule/staffSelection.ts`; `StaffPicker` ganhou `showAny`. Horários protegidos contra resposta antiga.
- **Commits:** `306ff77`, `af98b5a`, `9bfdbc1` (wip, com o código), mais o merge na `main`.
- **Provas:** `BookingModalStaff.test.ts` (AC27-AC32 + corrida e falha da lista) e `staffSelection.test.ts`; 608 testes de frontend, 0 falhas. Gates em `planos/preco-e-tempo-por-profissional/06-gates-tarefa-4.md`, revisão em `07-revisao-tarefa-4.md` (APROVADA no ciclo 1).
- **Pendente:** smoke e Lighthouse com o dono (roteiro no gates); 2 MENOR (horários antigos visíveis enquanto a lista recarrega; teste sem afirmar recarga após falha).

### 2026-12-16 (rotina 13:45) — P3 (T3) aplicado
- **Feito:** na aba Agenda, cada serviço salvo ganhou o bloco "Quem faz este serviço" (`ServiceStaffPicker`, no slot do `ServiceRow`): um interruptor por barbeiro ativo, resumo "Todos os barbeiros" / "Só X" / "X e Y", salvar próprio (`PUT team/service-staff/{id}`), estados de espera, erro e sucesso; serviço novo pede para salvar a agenda antes; unidade com 1 barbeiro e onboarding sem o bloco. O 422 `last_service` virou texto em `pt-BR.ts`.
- **Commits:** `996c5a2` (wip), `b8ef1f5`, mais o merge na `main`.
- **Provas:** `frontend/src/Domain/Settings/__tests__/ServiceStaffPicker.test.ts` (AC19-AC25 + rede e outro 422); 591 testes de frontend, 0 falhas. Gates em `planos/preco-e-tempo-por-profissional/06-gates-tarefa-3.md`, revisão em `07-revisao-tarefa-3.md` (APROVADA, ciclo 0).
- **Pendente:** smoke no navegador com o dono (roteiro em `07-revisao-tarefa-3.md`); sem teste de integração da aba (MENOR).

### 2026-12-16 (rotina 08:45) — P2 (T2) aplicado
- **Feito:** `GET team/service-staff` (barbeiros ativos com os `service_ids`, 2 consultas fixas) e `PUT team/service-staff/{serviceId}` (só a dona; troca quem faz o serviço em transação; recusa lista vazia e lista que deixaria barbeiro ativo sem serviço com 422; staff ou serviço de outro tenant e barbeiro inativo → 404).
- **Commits:** `8852b29`, `248a179` (wip), `5532051`, mais o merge na `main`.
- **Provas:** `ServiceStaffTest` (AC10-AC17 + inativo e "faz tudo"), `QueryBudgetTest::test_service_staff_list_takes_the_same_queries_whatever_the_team_size` (AC18); suíte 651 testes, 0 falhas. Gates em `planos/preco-e-tempo-por-profissional/06-gates-tarefa-2.md`, revisão em `07-revisao-tarefa-2.md` (APROVADA, ciclo 0).
- **Pendente:** sem `lockForUpdate` no `PUT` (MENOR, risco baixo); a tela (T3) traduz o erro `last_service`.

### 2026-12-15 (rotina 18:45) — P1 (T1) aplicado
- **Feito:** agendamento e disponibilidade com `staff_id` recusam barbeiro que não faz o serviço (409 `STAFF_SERVICE_UNAVAILABLE`, nenhum pedido gravado; dias sem horários); barbeiro novo é ligado só aos serviços que todos os outros barbeiros ativos fazem (o primeiro, ou quando não há serviço comum, a todos); `PUT team/staff/{id}/services` recusa lista vazia (422).
- **Commits:** `f6c3017`, `f17ae1b`, `6708b83`, `41e6015` (wip), mais o merge na `main`.
- **Provas:** `StaffAgendaTest` (AC1-AC5, AC9 e staff de outro tenant), `NewStaffServicesTest` (AC6, AC7, outro tenant, fallback), `StaffServicesTest` (AC8); suíte 640 testes, 0 falhas. Gates em `planos/preco-e-tempo-por-profissional/06-gates-tarefa-1.md`, revisão em `07-revisao-tarefa-1.md` (APROVADA, ciclo 2).
- **Pendente:** k6 com o dono; a ex-dona que vira barbeiro na troca de dono (0010) agora recebe só a interseção dos serviços (pergunta no painel).
