# Agenda em grade — tarefas
Spec: `docs/planos/agenda-em-grade/02-spec.md` (aprovada, 2026-12-05). Parecer DS: `02b-design-system.md`. Decisão: `docs/decisoes/0007-agenda-em-grade.md`. Executor: `linkcut-implementador`. Gates: `.claude/skills/linkcut-orquestrador/references/gates.md`. Cada tarefa pára ao terminar e só segue após revisão (G10).

Todos os caminhos são relativos à raiz do repositório linkcut. Siglas: `B/` = `backend/src/Domain/`, `F/` = `frontend/src/`.
Comandos de pronto (sem Docker; com Docker use os alvos do `Makefile`):
- Backend: `cd backend && vendor/bin/pint --test && php artisan test` (G1, G2). Para iterar: `php artisan test --filter=<Classe>`.
- Frontend: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` (G3).
- G4 só se a tarefa adicionar dependência (nenhuma prevista).
Em todas: G9 (`git status --short`, `git diff --stat`: só arquivos da tarefa) e G10. Testes em AAA. Textos de tela só em `F/i18n/pt-BR.ts` (G6). Código em inglês. Todo teste de leitura ou escrita por unidade inclui o caso "outra unidade não vê e não altera" (G6). Privacidade 0004: todo teste de barbeiro cobre "sem `see_unit_agenda` não enxerga o colega" na leitura e "não age no colega" na escrita.

## Revisão do plano (21/12, antes da T2)
Tarefas pendentes (T2 a T11) conferidas contra a spec, o código da `main` e o que a 0004, 0005, 0006, 0009, 0010 e 0011 entregaram. O detalhe está em cada tarefa, marcado "Revisão 21/12". Resumo:
1. **Status.** T1 está feita e na `main` (`5667bac` do Cursor + `d38fe77` da revisão; registro em `docs/decisoes/0007-agenda-em-grade.md:73-79` e `docs/delegacao/README.md:13`; `F/components/ui/BaseSheet.vue` e `BaseSheet.test.ts` existem e já são usados por `F/Domain/Team/TeamView.vue` e `StaffProfileForm.vue`). O `00-status.md` dizia "todas ⏳": corrigido. Não conferi o `git log` (sem terminal nesta revisão); a prova é o código e os dois registros.
2. **0004 e 0005 estão aplicadas** (07/12 e 11/12). As regras "parar se a pasta não existir" viraram referência de código: `ResolveAgendaScope`, `AgendaScopeData`, `BookingRequest::scopeVisibleTo`, `AssertCanActOnBooking`, `authorizeBlocks`.
3. **T2 x 0011 T13 (jornada por período).** A grade passa a ler a jornada por `HoursForDate::resolve` (`B/Team/Support/HoursForDate.php:24`): a exceção que cobre a data vence a linha semanal. A leitura em lote faz 3 consultas fixas (jornada semanal, exceções da data, bloqueios), não 2 como a spec dizia. ACs novos AC-T2a a AC-T2e (exceção, isolamento, paridade com a regra da agenda pública).
4. **T2 toca código da rota pública** (extrai o cálculo de `ListStaffBlockRangesForDate`, usado por `StaffSlotCheck.php:65`). O G7 estava "n.a.": corrigido para k6 ou "com ressalva", mais regressão de `PublicBooking` antes e depois.
5. **Tarefas acima de 1 dia divididas.** T2 perdeu a leitura de agendamentos e ganhou as exceções; nasceu a **T2b** (agendamentos do dia + colunas do dia, 0,5 d). T3 ficou com o caminho da dona; nasceu a **T3b** (barbeiro: visibilidade, contato, `can_block`, `can_cancel`, 0,75 d). Os números T4 a T11 não mudaram (a 0011 T16 cita T8, T9, T10).
6. **Referências erradas ou vencidas.** `ListActiveStaff` não existe (a spec cita em `02-spec.md:115`): as colunas vêm da Action nova `ListAgendaStaff` (T2b). O índice de `booking_requests` existe (`backend/database/migrations/2026_11_20_140000_create_staff_schedule_and_booking_staff.php:59`): nenhuma migração. As rotas do Orchestrator são um `require` por pasta em `backend/routes/api.php:8-38`: T3 e T4 acrescentam a linha. `utils/date.ts` não tem "somar dias": T5 cria. Os códigos de erro do front são chaves camelCase por `F/composables/useApiErrors.ts` e já existem todos (T5 não cria código).
7. **A 0004 não esconde o WhatsApp do colega** (nenhum `client_whatsapp` em `B/Orchestrator/StaffAgenda/Actions/`): o "contato só nos próprios" (AC6, AC16c) é regra nova da grade, feita na T3b. O que se reusa da 0004 é o escopo de leitura.
8. **T4 reusa `AssertCanActOnBooking`** (0004) em vez de copiar `CompleteAppointment::assertCanManage`, que não confere a unidade do barbeiro. AC novo: `see_unit_agenda` não dá direito de cancelar o do colega.
9. **Lacunas de comportamento** que a spec não cobria e viraram AC: jornada fechada devolve horas nulas (a exceção fechada vem com `00:00`, `HoursForDate.php:18,33-34`, e estragaria a janela de horas); atendimento de quem não trabalha no dia aparece numa coluna extra; atendimentos sobrepostos (encaixe da 0011, cancelado com novo por cima) dividem a coluna em faixas; resposta de um dia antigo não sobrescreve o dia novo; bloqueio que cobre atendimento mostra o aviso de conflito da 0005; bloqueio de vários dias avisa antes de desbloquear.
10. **Decisões que estavam "definir na tarefa"** foram fechadas: formato da folha na URL (T9), pasta dos testes de `components/ui` (ao lado do componente), teclado da grade (T7), "Hoje" sem calcular data no front (T5, T8).
11. **Contrato para a 0011 T16.** `is_fit_in` e `series_id` já saem em `GET schedule/grid` (T3), para a T16 não mexer no backend da 0007. Seção "Contrato para a 0011 T16" no fim.
12. **Concorrência.** As seis lacunas do recorte (`01-concorrencia.md`) têm tarefa e AC; tabela abaixo. Nenhuma ficou sem dono.

### Lacunas da concorrência x tarefas
| ID | Lacuna (`../concorrencia/01-lacunas.md:14-25`) | Onde fecha | AC |
|---|---|---|---|
| F01 | Bloquear horário rápido (falta) | T9 | AC20, AC22 |
| F04 | Desbloquear clicando (parcial) | T9 | AC21 |
| F06 | Aviso de dia sem horário (parcial) | T3, T6 | AC8, AC-T3a, AC19 |
| F07 | Vários profissionais lado a lado (parcial) | T3, T6, T8 | AC1, AC17 |
| F10 | Cores por status (parcial) | T5, T7, T8 | AC18 |
| F12 | Equipe cancela agendamento (falta) | T4, T10 | AC12 a AC15, AC23, AC23b |
Fora deste módulo, por decisão: arrastar para bloquear vários horários (F01, D3 = A) e o rótulo "Encaixe" na grade (0011 T16).

### Decidido pela rotina em 21/12 (revisável)
Nenhuma é preço ou cobrança, nem contraria ADR aceito. Perguntas abertas: nenhuma.
- **R1. Três consultas na leitura em lote do `Team`** (a spec diz 2, `02-spec.md:117`). Fato: a jornada do dia depende de `staff_hour_overrides` (0011 T12), tabela que não existia quando a spec foi escrita. O AC11 (consultas iguais com 1 e 5 barbeiros) continua valendo.
- **R2. Coluna extra para quem não trabalha no dia mas tem atendimento nele** (barbeiro desativado, removido, emprestado). Vem com `is_open = false`, horas nulas e `can_block = false`. Fato: sem isso um atendimento pendente ou confirmado some da grade da dona. O AC1 não muda (o inativo do AC1 não tem atendimento). Ampliada na T3 (21/12, revisão M1): a coluna extra vem para atendimento em **qualquer** status listado (também concluído e cancelado), para nenhum atendimento da grade ficar sem coluna; o caso de teste com só cancelado entra na T3b.
- **R3. Quem é coluna no dia** = o mesmo critério de "agendável no dia" da agenda pública (`B/Team/Actions/ListActiveStaffForServices.php:22-27`: ativo e `bookableOn`, ou emprestado que já voltou), sem o filtro de serviço. Fato: decisões 0003 e 0009 já definem quem atende em cada dia.
- **R4. Jornada fechada devolve `opens_at`, `closes_at` e intervalo nulos.** Fato: `HoursForDate.php:18,33-34` devolve `00:00` na exceção fechada.
- **R5. `is_fit_in` e `series_id` no atendimento da grade** e `multi_day` no bloqueio (campos aditivos). Fato: a 0011 T16 precisa dos dois primeiros (`agenda-recorrente-e-encaixe/03-tarefas.md:435`); o terceiro evita apagar sem aviso um bloqueio de vários dias (`DELETE` apaga o bloqueio inteiro).
- **R6. Férias da barbearia não pintam a grade** (fora do MVP). Fato: a spec não cita, e exigiria ler `Settings` na grade. Risco anotado: em dia de férias a coluna aparece aberta; a criação pelo painel continua recusando (0011 AC4).
- **R7. Sobreposição na coluna:** eventos que se cruzam dividem a largura em faixas iguais; o cancelado não ocupa o horário (fica numa faixa de um terço, à direita, e a célula embaixo continua livre, como pede o AC23). Fato: o encaixe da 0011 (`CreateBookingRequest` pula a checagem de choque) e o cancelado que continua na lista (AC3) produzem sobreposição real.
- **R8. Evento com menos de 30 min é desenhado com a altura de 30 min** (44 px, alvo de toque do AC28).
- **R9. "Hoje" chama a API sem `date`** e o dia mostrado é o `date` da resposta; anterior e próximo somam ou tiram 1 dia desse valor. Fato: `02-spec.md:154` proíbe o front de calcular "hoje".
- **R10. Recarregar ao voltar para a aba com um `visibilitychange` próprio da view**, sem `useLiveRefresh`. Fato: `F/composables/useLiveRefresh.ts:19-52` também consulta a cada 30 s e a cada push, e a spec deixa isso fora do MVP (`02-spec.md:66`).
- **R11. Folha na URL:** `useQueryOverlay('folha')` com `bloquear.<staffId>.<HHmm>`, `desbloquear.<staffId>.<blockId>` ou `atendimento.<id>`; valor que não bate com a grade carregada fecha a folha.
- **R12. Testes de `components/ui` ao lado do componente** (`AgendaGrid.test.ts` junto de `AgendaGrid.vue`), como `BaseSheet.test.ts`, `ShareSheet.test.ts` e `BaseTabs.test.ts`. A spec citava `__tests__/`, onde só há `WeekdayChips.test.ts`.
- **R13. Teclado da grade:** o foco anda por horário e coluna; horário coberto por evento foca o evento; fechado e intervalo recebem foco e são lidos, mas Enter não faz nada (`aria-disabled`).
- **R14. Mensagem de cancelamento do WhatsApp em `F/Domain/Schedule/appointmentMessage.ts`** (criado pela 0011), não num arquivo novo.
- **R15. Teste do AC16 dividido** em um por arquivo (`test_grid_requires_authentication`, `test_cancel_requires_authentication`); o nome único da spec estava em duas classes.
- **R16. Nota do bloqueio é dado pessoal** (21/12, T3b): `blocks[].note` vem nulo nas colunas de colegas quando quem chama é barbeiro; a dona vê todas e o barbeiro vê as próprias. Fato: `GET team/staff/{id}/blocks` de um colega já responde 403 para ele. Sem `manage_own_blocks`, essa rota dá 403 até na própria ficha, mas a grade mostra ao barbeiro a nota da própria coluna (também a escrita pela dona): em "Perguntas para o dono".
- **R17. Coluna extra com `can_block = false` é só mais restritiva que a rota** (21/12, T3b): a rota de bloqueio (`B/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:154-174`) não confere se o barbeiro trabalha no dia. O AC-T3g vale para as colunas de quem trabalha no dia; na coluna extra a grade só deixa de oferecer o bloqueio.

## Ordem e dependências
| # | Tarefa | Esforço | Depende de | Status |
|---|---|---|---|---|
| T1 | `BaseSheet` (extração da casca de folha) | 0,5 d | nada | ✅ (07/12, `5667bac` + `d38fe77`) |
| T2 | Backend `Team`: jornada do dia (com exceção da 0011) e bloqueios em lote | 1 d | 0004, 0005 e 0011 T13 (aplicadas) | ✅ (21/12, `520c453`) |
| T2b | Backend: agendamentos do dia (`Schedule`) e colunas do dia (`Team`) | 0,5 d | 0004 (aplicada) | ✅ (21/12, `5265e64`) |
| T3 | Backend: `GET schedule/grid` para a dona (ação, Data, rota, orçamento) | 1 d | T2, T2b | ✅ (21/12, `e8e42cd`) |
| T3b | Backend: `GET schedule/grid` para o barbeiro (visibilidade, contato, `can_block`, `can_cancel`) | 0,75 d | T3 | ✅ (21/12, `a9a9c90`) |
| T4 | Backend: `POST schedule/requests/{id}/cancel` | 0,75 d | 0004 (aplicada) | ✅ (22/12, `ac57f18`) |
| T5 | Front base: rota, api/store/model, layout puro, i18n | 1 d | T3, T3b e T4 (contrato) | ✅ (22/12, `c629929`) |
| T6 | `AgendaGrid`: estrutura, sticky, colunas, linhas, posição, fechado/intervalo | 1 d | T5 | ✅ (22/12, `2714625`) |
| T7 | `AgendaGrid`: eventos, cores/rótulos, teclado e leitor de tela | 1 d | T6 | ✅ (23/12, `73b032d`) |
| T8 | `AgendaGridView` + `AgendaDayNav` + estados + legenda + link na dashboard | 1 d | T5, T7 | ✅ (23/12, `bce6ad3`) |
| T9 | `AgendaActionSheet`: bloquear e desbloquear | 1 d | T1, T8 | ✅ (23/12, `af42930`) |
| T10 | `AgendaActionSheet`: atendimento, cancelar e "Avisar no WhatsApp" | 0,75 d | T9, T4 | ✅ (24/12, `7357bb2`) |
| T11 | Acabamento: 375 px real, contraste 12 combinações, a11y, G8 completo | 0,5 d | T10 | ✅ (24/12, `09aa54b`) |

Total 10,75 dias (era ~9; +0,5 da T2b, +0,75 da T3b, +0,25 da T5 e +0,25 de escopo real na T2); faltam 10,25 (21/12 13:45: faltam 8,75, T2b e T3 ✅; 18:45: faltam 8, T3b ✅; 22/12 08:45: faltam 7,25, T4 ✅; 13:45: faltam 6,25, T5 ✅). Prontas agora, sem depender uma da outra: **T2**, **T2b** e **T4**. Ordem sugerida: T2, T2b, T3, T3b, T4, T5 a T11 (T4 pode entrar em qualquer ponto antes da T5). A 0011 T16 destrava quando a T10 fechar.

Regras duras (parar e avisar o orquestrador; não improvisar):
- Se `B/Team/Support/HoursForDate.php` ou `B/Team/Actions/ListStaffHourOverridesInRange.php` não existirem, a T2 pára (0011 T12 e T13 fora da `main`).
- A grade nunca cria regra de visibilidade própria: o escopo vem de `ResolveAgendaScope` (0004). A autorização de bloquear é a das rotas de bloqueio (0005); a grade só informa `can_block`.
- Qualquer mudança no resultado da disponibilidade pública na T2 = parar.

---

## T1. `BaseSheet` (extração da casca de folha) · ✅ (07/12, 5667bac+d38fe77)
Esforço 0,5 d. Dependência: nenhuma. Status ✅ (07/12, revisada, na `main`). Não refazer.
Objetivo: componente único de folha inferior, extraído das cópias existentes, para o `AgendaActionSheet` (T9) não ser a 5ª cópia.
ACs literais:
- AC30: "Dado `BaseSheet` aberta, então tem `role="dialog" aria-modal="true"` com `aria-labelledby` de id único por instância, recebe o foco ao abrir e o devolve ao elemento que abriu ao fechar, prende o Tab dentro da folha, fecha com Esc (só a folha, sem fechar outra aberta por baixo), trava a rolagem do `body` enquanto aberta e a destrava ao fechar/desmontar, tem botão fechar rotulado e `pb-[max(1.25rem,env(safe-area-inset-bottom))]`." Teste: `BaseSheet.test.ts`.
Arquivos:
- Criar `F/components/ui/BaseSheet.vue` (slot padrão, prop `title`, evento `close`) e `BaseSheet.test.ts` (na mesma pasta de testes do `ShareSheet.test.ts`; conferir a pasta).
- Base de leitura (copiar a casca, não editar): `F/components/ui/ShareSheet.vue:86-109` (alça, fechar rotulado, trava de rolagem `:71,76`), `F/Domain/Schedule/ReassignSheet.vue:36-44,56` (foco, Esc, `safe-area`).
- Editar `F/i18n/pt-BR.ts` só se precisar de rótulo "Fechar" novo (reusar chave existente do `ShareSheet.vue:99-108` se houver).
Não tocar: `ShareSheet.vue`, `ReassignSheet.vue`, `BookingModal.vue`, `LegalDialog.vue` (migração é fora do MVP), `core.css`, `BaseButton.vue`, backend.
Testes exigidos (Vitest, AAA): `BaseSheet.test.ts` com um caso por cláusula do AC30: role/aria-modal/labelledby único (montar duas e comparar ids), foco inicial e devolução, Tab/Shift+Tab preso (último → primeiro), Esc fecha só a folha (com um segundo listener aberto por baixo, não fecha), `document.body` trava e destrava (também em `unmount`), botão fechar com `aria-label`.
Gates: G1 n.a. (sem PHP); G2 n.a.; G3, G5, G6, G9, G10 aplicáveis; G7 n.a. (sem rota); G8 n.a. nesta tarefa (sem uso em tela; o smoke vem na T9).
Pronto: `cd frontend && npm run typecheck && npx vitest run src/components/ui && VITE_API_URL=/api npm run build`.
Entregue (para a T9): o título usa `useId` (`BaseSheet.vue:20,108,114`), o fechar reusa `share.close`, e a casca **não** tem altura máxima nem rolagem interna (`BaseSheet.vue:110`).

## T2. Backend `Team`: jornada do dia e bloqueios em lote · ✅ (21/12, 520c453)
Esforço 1 d. Dependência: 0004, 0005 e 0011 T13 aplicadas (conferido em 21/12). Status ⏳.
Objetivo: uma leitura do `Team` que devolve, para uma lista de profissionais e uma data, a jornada daquele dia (com a exceção de jornada da 0011) e os bloqueios do dia com `id`, em 3 consultas, com a mesma regra que a agenda pública usa.
Revisão 21/12: a leitura de agendamentos saiu daqui (T2b); entraram as exceções de jornada; o G7 deixou de ser "n.a."; o índice e o carregamento das rotas foram conferidos (itens 3, 4 e 6 da revisão).
ACs literais (os de endpoint são da T3):
- AC8 (base): "Dado um bloqueio semanal naquele dia da semana, então ele vem em `blocks` com `id`, `starts_at`, `ends_at` do dia e `recurring = true`; dado um bloqueio único de outro dia, então não vem." Testes: `B/Team/Tests/Feature/ListStaffDaySchedulesTest::test_weekly_block_is_expanded_for_the_requested_day` e `::test_one_off_block_of_another_day_is_ignored`.
- AC9 (base): "Dado um barbeiro com intervalo 12:00-13:00, então a coluna traz `break_starts_at = 12:00` e `break_ends_at = 13:00`." Teste: `::test_break_is_returned`.
- AC7 (base): "nada de outra unidade aparece." Teste: `::test_never_returns_another_tenant_data` (jornada, exceção e bloqueio de outra unidade, pedindo o `staff_id` dela: lista vazia para esse id).
- AC-T2a (Revisão 21/12; jornada por período da 0011): "Dado uma exceção de jornada cobrindo a data, então o dia vem com o horário e o intervalo da exceção: abre um dia que a semana fecha, fecha um dia que a semana abre (`is_open = false`), e fora do período vale a linha semanal; sem linha semanal e sem exceção, o dia vem fechado." Teste: `::test_hour_override_wins_over_the_weekly_row` (provider com os quatro casos, incluindo o primeiro e o último dia do período).
- AC-T2b (Revisão 21/12): "Dado bloqueio semanal, então não vem antes da data de início nem depois da última ocorrência (regra de `ListStaffBlockRangesForDate.php:37-44`); dado bloqueio único que atravessa a meia-noite ou vários dias, então vem recortado ao dia (`00:00` e `23:59` nas pontas) com `multi_day = true`; bloqueio único dentro do dia vem com `multi_day = false`." Teste: `::test_block_edges`.
- AC-T2c (Revisão 21/12; paridade): "Dado o mesmo profissional e a mesma data, então a jornada do lote é igual a `HoursForDate::resolve(ListStaffBusinessHours, ListStaffHourOverridesInRange, data)` e as faixas dos bloqueios do lote são iguais às de `ListStaffBlockRangesForDate`." Teste: `::test_matches_the_single_staff_rules` (um cenário com exceção, bloqueio semanal e bloqueio único).
- AC-T2d (Revisão 21/12): "O número de consultas é 3 com 1 e com 5 profissionais, e com 0 e 5 exceções." Teste: `::test_takes_three_queries_whatever_the_staff_count`.
- AC-T2e (regressão): "Depois de extrair o cálculo da faixa, a disponibilidade pública e o pedido público respondem como antes." Rodar `php artisan test --filter=PublicBooking` antes e depois e anotar as duas saídas (base da 0011 T13: 54 testes); os testes atuais passam sem edição.
Arquivos:
- Criar `B/Team/Support/StaffBlockDayRange.php` (puro: um bloqueio + o dia → a faixa `[H:i, H:i]` do dia ou nada; é o corpo do laço de `ListStaffBlockRangesForDate.php:31-59`). `ListStaffBlockRangesForDate` passa a usá-lo e mantém assinatura e resultado.
- Criar `B/Team/Actions/ListStaffDaySchedules.php` (era `ListStaffDayScheduleForStaff`, nome provisório): `handle(array $staffIds, string $date)`; 3 consultas com `whereIn('staff_id', ...)`: `StaffBusinessHour`, `StaffHourOverride` que tocam a data (mesmo filtro de `ListStaffHourOverridesInRange.php:18-22`), `StaffTimeBlock`. A jornada de cada um sai de `HoursForDate::resolve` (`B/Team/Support/HoursForDate.php:24`); os bloqueios, de `StaffBlockDayRange`.
- Criar `B/Team/Data/StaffDayScheduleData.php` (`staff_id`, `hours: ?StaffBusinessHourData`, `blocks`) e `B/Team/Data/StaffDayBlockData.php` (`id`, `starts_at`, `ends_at` em `H:i`, `note`, `recurring`, `multi_day`).
- Criar `B/Team/Tests/Feature/ListStaffDaySchedulesTest.php` e `B/Team/Tests/Unit/StaffBlockDayRangeTest.php` (a pasta `Unit` já existe, criada pela 0011 T13).
Não tocar: `HoursForDate.php`, `ListStaffHourOverridesInRange.php`, `ListStaffBusinessHours.php`, `B/Orchestrator/PublicBooking/**` (`StaffSlotCheck` segue chamando `ListStaffBlockRangesForDate`), `ManageStaffSchedule.php`, migrações (nenhuma: os índices `staff_business_hours(tenant_id, staff_id)` e `staff_time_blocks(tenant_id, staff_id, starts_at)` existem, `2026_11_20_140000_create_staff_schedule_and_booking_staff.php:34,48`), rotas, controllers, frontend.
Testes exigidos (PHPUnit, AAA): os acima; `ArchitectureTest` verde (`Team` não importa `Schedule`); `QueryBudgetTest` verde sem edição (`test_a_public_booking_stays_within_its_query_budget`, `test_availability_query_count_with_overrides`). Se a contagem de consultas do público mudar, PARAR.
Gates: G1, G2, G5, G6, G7, G9, G10. G7: código da rota pública tocado pela extração: k6 `loadtest/public.js` contra a base de `docs/performance.md` (p95 21 ms página, 15 ms horários); stack fora = fecha "com ressalva" e registra o comando `docker run --rm --network host -v $PWD/loadtest:/k6 grafana/k6 run /k6/public.js`. G3 n.a. (sem front); G8 n.a. (sem tela).
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T2b. Backend: agendamentos do dia e colunas do dia · ✅ (21/12, 5265e64)
Esforço 0,5 d. Dependência: 0004 aplicada (`AgendaScopeData`, `scopeVisibleTo`). Pode andar junto com a T2. Status ⏳. Criada na Revisão 21/12 (saiu da T2 e da T3).
Objetivo: as duas leituras que faltam para a grade, cada uma no seu domínio, sem N+1.
ACs literais:
- AC3 (base): "vêm pendente, confirmado, concluído e cancelado, cada um com `status`, e o rejeitado não vem." Teste: `B/Schedule/Tests/Feature/ListBookingRequestsForDateTest::test_lists_every_status_but_rejected`.
- AC7 (base): "nada de outra unidade aparece." Testes: `ListBookingRequestsForDateTest::test_never_returns_another_tenant_data` e `B/Team/Tests/Feature/ListAgendaStaffTest::test_never_returns_another_tenant_staff` (nem quando o id da outra unidade vem na lista de ids extras).
- AC-T2f (Revisão 21/12; escopo da 0004): "Dado `AgendaScopeData::ofStaff(id)`, então só vêm os agendamentos desse profissional; `wholeUnit()`, todos; `none()`, nenhum." Teste: `ListBookingRequestsForDateTest::test_follows_the_agenda_scope`.
- AC-T2g (Revisão 21/12): "Só vêm os agendamentos da data pedida, em ordem de horário." Teste: `ListBookingRequestsForDateTest::test_only_the_requested_day_in_time_order`.
- AC1 (base das colunas): "Dado uma unidade com 2 barbeiros ativos e 1 inativo, ... 2 colunas (uma por barbeiro ativo)." Teste: `ListAgendaStaffTest::test_lists_the_active_staff_of_the_unit`.
- AC-T2h (Revisão 21/12; R3, decisões 0003, 0009 e 0010): "Dado a data D, então vêm os ativos agendáveis em D e o emprestado a outra unidade que já voltou antes de D; não vêm o emprestado recebido cujo empréstimo termina antes de D, a linha de origem durante o empréstimo, o desativado e o removido." Teste: `ListAgendaStaffTest::test_follows_who_works_on_the_day` (provider com os seis casos).
- AC-T2i (Revisão 21/12; R2): "Dado ids extras (quem tem atendimento na data), então esses profissionais da unidade vêm mesmo desativados ou removidos, marcados com `works_on_day = false`." Teste: `ListAgendaStaffTest::test_extra_ids_come_flagged_as_not_working`.
- AC-T2j (Revisão 21/12): "Cada leitura faz 1 consulta, com 1 e com 5 profissionais." Teste: um caso em cada classe.
Arquivos:
- Criar `B/Schedule/Actions/ListBookingRequestsForDate.php`: `handle(string $date, AgendaScopeData $scope)` → `DataCollection<BookingRequestData>`; `where('date')`, `where('status', '!=', Rejected)`, `visibleTo($scope)` (`B/Schedule/Models/BookingRequest.php:59`), `chronological()` (`:75`). Molde: `B/Schedule/Actions/ShowTodayAgenda.php:20-30`.
- Criar `B/Team/Actions/ListAgendaStaff.php`: `handle(string $date, array $alsoIds = [])` → lista de `B/Team/Data/AgendaStaffData.php` (`id`, `name`, `user_id`, `works_on_day`), por `id`. Critério de quem trabalha no dia copiado de `B/Team/Actions/ListActiveStaffForServices.php:22-27` com os scopes `bookableOn` e `lentOut` (`B/Team/Models/Staff.php:52,72`), mais `orWhereIn('id', $alsoIds)`; `works_on_day` calculado na mesma consulta (subconsulta ou segundo critério em PHP sobre as colunas lidas), sem segunda ida ao banco.
- Criar os dois arquivos de teste citados.
Não tocar: `ListActiveStaffForServices.php` (copiar o critério, 3 linhas; não editar, é da rota pública), `ShowTodayAgenda.php`, `ListBookingRequests.php`, `ListStaff.php`, `Staff.php`, migrações (o índice `booking_requests(tenant_id, staff_id, date)` existe, `2026_11_20_140000_...:59`, e `(tenant_id, date, status)` também, `2026_10_22_100000_create_booking_requests_table.php:30`), rotas, frontend.
Testes exigidos (PHPUnit, AAA): os acima; `ArchitectureTest` verde.
Gates: G1, G2, G5, G6, G9, G10; G7 n.a. (sem endpoint; o orçamento do endpoint é da T3; nenhum código da rota pública tocado); G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T3. Backend: `GET schedule/grid` para a dona · ✅ (21/12, e8e42cd)
Esforço 1 d. Dependências: T2, T2b. Status ⏳.
Objetivo: o endpoint da grade com o caminho da dona completo. O barbeiro é da T3b; nesta tarefa o barbeiro recebe `columns: []` (falha fechada), provado por teste, para a rota nunca ficar aberta entre as duas tarefas.
Revisão 21/12: dividida (T3b); horas nulas quando fechado; coluna extra; campos `is_fit_in`, `series_id`, `multi_day`; rota registrada em `backend/routes/api.php`; nomes de campo conferidos contra o middleware de dinheiro.
ACs literais:
- AC1: "Dado uma unidade com 2 barbeiros ativos e 1 inativo, quando a dona chama `GET schedule/grid?date=D`, então recebe 2 colunas (uma por barbeiro ativo), cada uma com `staff_id`, `staff_name`, `is_open`, `opens_at`, `closes_at`, `break_starts_at`, `break_ends_at`, `can_block`, `appointments` e `blocks`." `test_owner_gets_one_column_per_active_staff`. A resposta traz também `date` (o dia usado).
- AC2: "Dado que `date` não foi enviada, a data usada é o 'hoje' da unidade (`TenantClock`), não o do servidor." `test_missing_date_defaults_to_the_unit_today` (relógio perto da virada do dia, unidade em fuso diferente do app; confere o campo `date` da resposta).
- AC3: "vêm pendente, confirmado, concluído e cancelado, cada um com `status`, e o rejeitado não vem." `test_grid_lists_every_status_but_rejected`.
- AC4: "Dado `date` inválida (`2026-13-40`, texto), 422 e nada é lido." `test_invalid_date_is_rejected`.
- AC7: "nada de outra unidade aparece." `test_grid_never_returns_another_tenant_data` (agendamentos, bloqueios, barbeiros e exceções de jornada da outra unidade).
- AC8: `is_open = false` em dia fechado; bloqueio semanal expandido com `id`, `recurring = true`; único de outro dia não vem. `test_closed_weekday_is_flagged`, `test_weekly_block_is_expanded_for_the_requested_day`.
- AC9: `break_starts_at = 12:00`, `break_ends_at = 13:00`. `test_break_is_returned`.
- AC10: "A resposta de um atendimento não contém `price_in_cents` nem custo." `test_grid_appointments_have_no_money_fields`.
- AC11: "O número de consultas ao banco é igual com 1 e com 5 barbeiros." `backend/tests/Feature/QueryBudgetTest.php::test_agenda_grid_query_count_is_constant_by_staff` (também igual com 1 e 20 atendimentos e com 0 e 5 exceções de jornada).
- AC16 (grade): "Rotas sem login respondem 401." `test_grid_requires_authentication` (R15).
- AC16b (parte da dona): "`can_block`: dona = true em todas; ... `can_cancel`: dona = true em pendente/confirmado; ... concluído/cancelado = false." `test_owner_can_block_every_column_and_cancel_pending_or_confirmed`.
- AC16c (parte da dona): "`client_whatsapp` vem ... (dona: todos)". `test_owner_sees_every_contact`.
- AC-T3a (Revisão 21/12; exceção da 0011): "Dado uma exceção de jornada na data, então a coluna segue a exceção: `is_open = true` com o horário e o intervalo dela num dia que a semana fecha; `is_open = false` num dia que a semana abre." `test_hour_override_opens_or_closes_the_column`.
- AC-T3b (Revisão 21/12; R4): "Dado `is_open = false`, então `opens_at`, `closes_at`, `break_starts_at` e `break_ends_at` vêm nulos." `test_closed_column_has_no_hours`.
- AC-T3c (Revisão 21/12; R2): "Dado um barbeiro desativado com atendimento pendente ou confirmado na data, então ele vem como coluna extra com o atendimento, `is_open = false`, horas nulas e `can_block = false`; sem atendimento na data, não vem." `test_staff_not_working_but_booked_gets_a_column`.
- AC-T3d (Revisão 21/12; R5): "Cada atendimento traz `is_fit_in` e `series_id`; cada bloqueio traz `multi_day`." `test_grid_exposes_fit_in_series_and_multi_day`.
- AC-T3e (Revisão 21/12; falha fechada até a T3b): "Dado um barbeiro, então 200 com `columns: []`." `test_barber_gets_no_columns_yet` (a T3b troca este teste pelos dela).
Arquivos:
- Criar `B/Orchestrator/AgendaGrid/Actions/ShowAgendaGrid.php`; `Data/{AgendaGridQueryData,AgendaGridData,AgendaColumnData,AgendaAppointmentData,AgendaBlockData}.php` (campos da spec seção 5, mais `is_fit_in`, `series_id` no atendimento e `multi_day` no bloqueio); `Controllers/AgendaGridController.php` (fino: `return $action->handle($data)`); `Routes/api.php` (`GET schedule/grid`, `auth:api` + `tenant`); `Tests/Feature/AgendaGridTest.php`.
- Editar `backend/routes/api.php`: uma linha `require base_path('src/Domain/Orchestrator/AgendaGrid/Routes/api.php');` junto das demais (linhas 16-20).
- Editar `backend/tests/Feature/QueryBudgetTest.php` (1 caso novo).
- Ordem dentro da Action: data (`TenantClock` se faltar) → escopo → `ListBookingRequestsForDate` → `ListAgendaStaff(data, ids de quem tem atendimento)` → `ListStaffDaySchedules(ids das colunas, data)` → montar. Coluna de quem tem `works_on_day = false`: fechada, sem bloqueios, `can_block = false`.
- Nomes de campo: o middleware `backend/app/Http/Middleware/RedactMoneyForStaff.php:117-128` zera, para o barbeiro sem `see_prices`, toda chave que contenha `price`, `cost`, `total`, `amount`, `revenue`, `commission` ou termine em `_in_cents`. Nenhum campo da grade pode usar essas palavras.
Não tocar: `ManageStaffSchedule.php` e as rotas de bloqueio, `ResolveAgendaScope.php`, `ShowTodayAgenda`, `ListBookingRequests`, o que a T2 e a T2b criaram (se faltar algo, é correção delas), frontend, migrações.
Testes exigidos (PHPUnit, AAA): os acima, `ArchitectureTest`, `QueryBudgetTest`.
Gates: G1, G2, G5, G6, G7 (endpoint novo de lista no `QueryBudgetTest`; anotar a contagem da dona no relatório), G9, G10; G3 n.a.; G8 n.a. (sem tela).
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T3b. Backend: `GET schedule/grid` para o barbeiro · ✅ (21/12, a9a9c90)
Esforço 0,75 d. Dependência: T3. Status ⏳. Criada na Revisão 21/12 (saiu da T3). Dado pessoal de cliente e permissão: revisão com atenção de segurança.
Objetivo: o barbeiro vê o que a 0004 deixa, só tem o contato dos próprios clientes e só recebe `can_block` e `can_cancel` onde as rotas de escrita aceitariam.
ACs literais:
- AC5: "Dado um barbeiro com `see_unit_agenda = false`, recebe só a coluna do próprio `staff_id`." `test_barber_without_unit_agenda_permission_gets_only_own_column` (a coluna própria vem mesmo sem atendimento no dia).
- AC6: "Dado um barbeiro com `see_unit_agenda = true`, recebe todas as colunas e `client_whatsapp` só nos atendimentos dele (nulo nos dos colegas)." `test_barber_with_unit_agenda_permission_sees_all_columns_but_not_colleagues_contacts`.
- AC16b: "`can_block`: dona = true em todas; barbeiro com `manage_own_blocks = true` = true só na própria coluna; barbeiro sem a chave = false; `can_cancel`: dona = true em pendente/confirmado; barbeiro = true só nos próprios pendente/confirmado; concluído/cancelado = false." `test_can_block_follows_owner_and_manage_own_blocks`, `test_can_cancel_follows_role_and_status`.
- AC16c: "`client_whatsapp` vem onde o usuário pode ver (dona: todos; barbeiro: os próprios) e é nulo nos demais." `test_whatsapp_only_where_the_user_may_see_it`.
- AC7 (barbeiro): `test_barber_never_gets_another_tenant_data`.
- AC11 (barbeiro): "consultas iguais com 1 e 5 barbeiros" também no caminho do barbeiro com `see_unit_agenda`. `QueryBudgetTest::test_agenda_grid_query_count_is_constant_for_a_barber`.
- AC-T3f (Revisão 21/12; falha fechada, como a 0004): "Dado um barbeiro sem registro de equipe na unidade atual (ou com registro só em outra unidade), então 200 com `columns: []` e nenhuma leitura de agendamento." `test_barber_without_staff_in_the_unit_gets_nothing`.
- AC-T3g (Revisão 21/12; coerência com as rotas de escrita): "Dado `can_block = true` numa coluna, então `POST team/staff/{id}/blocks` dessa coluna responde 201 para o mesmo usuário; dado `can_block = false`, responde 403. Dado `can_cancel = true` num atendimento, então `POST schedule/requests/{id}/cancel` responde 200; dado `false`, não responde 200." `test_flags_match_what_the_write_routes_accept` (a parte do cancelar entra quando a T4 existir; se a T4 ainda não estiver aplicada, registrar no relatório e cobrir na T4).
Arquivos:
- Editar `B/Orchestrator/AgendaGrid/Actions/ShowAgendaGrid.php` e `Tests/Feature/AgendaGridTest.php`; `backend/tests/Feature/QueryBudgetTest.php` (1 caso).
- Visibilidade: `B/Orchestrator/StaffAgenda/Actions/ResolveAgendaScope.php:25` (dona e barbeiro com a chave: unidade inteira; barbeiro sem a chave: só ele; sem registro: nada). `ofStaff` → só a coluna própria; `none` → `columns: []` sem ler mais nada.
- "Próprio" e `manage_own_blocks`: `B/Team/Actions/FindStaffByUserInCurrentUnit.php:14`, o mesmo que a autorização das rotas de bloqueio usa (`B/Orchestrator/StaffSchedule/Actions/ManageStaffSchedule.php:154-174`).
- `can_cancel`: status em `isCancellableByClient()` (`B/Schedule/Enums/BookingStatus.php:21`) e (dona, ou `staff_id` do atendimento = o próprio).
- `client_whatsapp` nulo nos atendimentos de colega: regra nova, feita aqui (a 0004 não esconde contato; item 7 da revisão). `client_name` e `service_name` continuam visíveis para quem tem `see_unit_agenda`.
Não tocar: `ResolveAgendaScope.php`, `AssertCanActOnBooking.php`, `ManageStaffSchedule.php`, `RedactMoneyForStaff.php`, Data da T3 (o contrato não muda), frontend, migrações.
Testes exigidos (PHPUnit, AAA): os acima; o teste `test_barber_gets_no_columns_yet` da T3 sai (substituído); `ArchitectureTest`, `QueryBudgetTest`.
Gates: G1, G2, G5, G6, G7 (caso do barbeiro no `QueryBudgetTest`; anotar a contagem), G9, G10; G3 n.a.; G8 n.a.
Herdado da revisão da T3 (21/12, `07-revisao-tarefa-3.md`): M1 — em `test_staff_not_working_but_booked_gets_a_column`, um caso com barbeiro desativado que só tem atendimento cancelado (vem a coluna extra, R2 ampliada); M2 — provar com `DB::listen` que o barbeiro sem escopo não lê `booking_requests` (AC-T3f).
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T4. Backend: cancelar pela equipe · ✅ (22/12, ac57f18)
Esforço 0,75 d. Dependência: 0004 aplicada (`AssertCanActOnBooking`). Não depende da T2, T2b, T3 nem T3b. Status ⏳.
Revisão 21/12: autorização pela Action da 0004; rota registrada em `backend/routes/api.php`; ACs novos de privacidade, corrida e série.
ACs literais:
- AC12: "Dado atendimento pendente ou confirmado, quando a dona chama `POST schedule/requests/{id}/cancel` para o atendimento de qualquer barbeiro, então 200, status `cancelled`, e o horário volta a aparecer em `GET public/{slug}/availability`." `test_owner_cancels_any_appointment_and_the_time_is_free_again`.
- AC12b: "Dado atendimento pendente ou confirmado cuja data já passou (ontem), a dona cancela com 200 e `cancelled`." `test_owner_can_cancel_a_past_appointment`.
- AC13: "barbeiro cancela próprio (pendente/confirmado): 200 e `cancelled`; de outro barbeiro: 403 `BookingForbiddenException` e o status não muda." `test_barber_cancels_own_appointment`, `test_barber_cannot_cancel_a_colleagues_appointment`.
- AC14: "concluído, rejeitado ou já cancelado: `InvalidStatusTransitionException` e o status não muda." `test_only_pending_or_confirmed_can_be_cancelled` (provider; no concluído, conferir que os lançamentos de `Finance` do atendimento ficam intactos).
- AC15: "id de outra unidade ou inexistente: `BookingRequestNotFoundException` e nada muda." `test_cancel_of_another_tenant_booking_is_not_found`.
- AC16 (cancelar): "Rotas sem login respondem 401." `test_cancel_requires_authentication` (R15).
- Sem aviso automático: `Mail::fake()`/`Queue::fake()`/push não registram envio no cancelamento pela equipe. `test_staff_cancel_sends_no_email_and_no_push`.
- AC-T4a (Revisão 21/12; privacidade 0004): "Dado um barbeiro com `see_unit_agenda = true`, quando cancela o atendimento de um colega, então 403 `BOOKING_FORBIDDEN` e o status não muda (a chave é só de leitura)." `test_see_unit_agenda_does_not_allow_cancelling_a_colleague`.
- AC-T4b (Revisão 21/12; falha fechada): "Dado um barbeiro sem registro de equipe na unidade atual, então 403 e nada muda." `test_barber_without_staff_in_the_unit_cannot_cancel`.
- AC-T4c (Revisão 21/12; duas pessoas ao mesmo tempo): "Dado o mesmo atendimento cancelado duas vezes em seguida, então a segunda chamada recebe `InvalidStatusTransitionException` e o atendimento continua `cancelled`." `test_second_cancel_is_refused` (a trava de linha já existe em `B/Schedule/Actions/ChangeBookingStatus.php:21-25`).
- AC-T3g (metade do cancelar, herdada da T3b): "Dado `can_cancel = true` num atendimento da grade, então `POST schedule/requests/{id}/cancel` responde 200 para o mesmo usuário; dado `false`, não responde 200." Completar `AgendaGridTest::test_flags_match_what_the_write_routes_accept` (arquivo a mais desta tarefa).
- AC-T4d (Revisão 21/12; série da 0011): "Dado uma ocorrência de série, quando cancelada por esta rota, então só ela muda; as outras ocorrências e a linha de `booking_series` ficam como estavam." `test_cancelling_one_occurrence_keeps_the_series`.
Arquivos:
- Criar `B/Orchestrator/CancelAppointment/Actions/CancelAppointmentByStaff.php`, `Controllers/CancelAppointmentController.php`, `Routes/api.php` (`POST schedule/requests/{id}/cancel`, `whereNumber('id')`, `auth:api` + `tenant`; molde `B/Orchestrator/CompleteAppointment/Routes/api.php:8-12`), `Tests/Feature/CancelAppointmentTest.php`.
- Editar `backend/routes/api.php`: uma linha `require` da pasta nova, junto das demais.
- Autorização: `B/Orchestrator/StaffAgenda/Actions/AssertCanActOnBooking.php:25` (404 se não achar na unidade; dona passa; barbeiro só o próprio, na unidade atual). Não copiar `CompleteAppointment::assertCanManage` (`CompleteAppointment.php:87-101`), que não confere a unidade. Depois, ler o status atual e chamar `CancelBookingRequest::handle($id, $status)` (`B/Schedule/Actions/CancelBookingRequest.php:17`). Resposta: `BookingRequestData`.
- Sem prazo mínimo e sem filtro de data (D6 = A).
Não tocar: `CancelClientAppointment` (fluxo do cliente, prazo `client.cancel_until_hours`), `CancelBookingRequest.php`, `ChangeBookingStatus.php`, `AssertCanActOnBooking.php`, `CompleteAppointment.php`, `CancelAppointmentSeries.php` (0011), `BookingEmailKind`, Notification, frontend, migrações.
Testes exigidos (PHPUnit, AAA): os acima, `ArchitectureTest`.
Gates: G1, G2, G5, G6, G9, G10; G7 n.a. (escrita, não lista; nenhum código da rota pública tocado); G3 n.a.; G8 n.a.
Pronto: `cd backend && vendor/bin/pint --test && php artisan test`.

## T5. Front base: rota, api/store/model, layout puro, i18n · ✅ (22/12, c629929)
Esforço 1 d (era 0,75; entraram sobreposição, "somar dias" e a corrida de respostas). Dependências: T3, T3b e T4 (contrato das respostas). Status ⏳.
Contrato a consumir (sucesso sem envelope):
- `GET /schedule/grid?date=YYYY-MM-DD` (sem `date` = hoje da unidade) → `{ date, columns: [{ staff_id, staff_name, is_open, opens_at, closes_at, break_starts_at, break_ends_at, can_block, appointments: [{ id, staff_id, client_name, client_whatsapp|null, service_name, starts_at, ends_at, status, can_cancel, is_fit_in, series_id|null }], blocks: [{ id, starts_at, ends_at, note|null, recurring, multi_day }] }] }`. Horas em `HH:mm`, nulas quando `is_open = false`.
- `POST /schedule/requests/{id}/cancel` → corpo de `BookingRequestData` (o mesmo das listas; mapear com `toRequest` de `F/Domain/Schedule/booking.api.ts:27`). Para o barbeiro sem `see_prices`, `price_in_cents` chega `null`.
- Erros: `INVALID_STATUS_TRANSITION`, `BOOKING_REQUEST_NOT_FOUND`, `BOOKING_FORBIDDEN`, `OWNER_REQUIRED`, `STAFF_FORBIDDEN`, `STAFF_NOT_FOUND`, `VALIDATION_FAILED`. Todos já têm código (`F/types/apiErrorCode.ts:27,28,45,47,50,63`) e chave em `F/composables/useApiErrors.ts`: esta tarefa não cria código de erro.
ACs literais:
- AC25 (parte): "a grade pede `schedule/grid?date=` com a data certa (sem `new Date(string)`, usando `utils/date`)." `F/Domain/Schedule/__tests__/agendaGrid.api.test.ts`, `agendaGrid.store.test.ts`.
- AC29: "Todo texto da tela está em `frontend/src/i18n/pt-BR.ts` (grupo `agendaGrid.*`); `npm run typecheck`, `npx vitest run`, `npm run build` passam."
- Janela de horas (spec seção 6): do menor `opens_at` ao maior `closes_at` das colunas abertas, ampliada para conter qualquer atendimento ou bloqueio; sem colunas abertas, o intervalo dos atendimentos; sem nada, 08:00-18:00; sempre arredondada para fora em 30 min. `useAgendaGridLayout.test.ts` (um caso por regra; posição e altura por minuto).
- Mapeamento `snake_case` ↔ `camelCase` na camada api (todos os campos do contrato acima). `agendaGrid.api.test.ts`: `fetchGrid('2026-12-21')` chama `schedule/grid?date=2026-12-21`; `fetchGrid(null)` chama sem `date`; `cancelAppointment(7)` faz `POST schedule/requests/7/cancel` e devolve o agendamento em camelCase.
- AC18 (base): `agendaStatusStyle.test.ts`: classes distintas por status; pendente com borda tracejada; todo estado tem rótulo.
- AC-T5a (Revisão 21/12): "Dado a rota `/painel/agenda` (`name: 'agenda-grid'`, `requiresAuth`, sem `requiresOwner`), então dona e barbeiro com sessão chegam nela e, sem sessão, vai ao login." `F/Domain/Schedule/__tests__/agendaGrid.routes.test.ts` (molde: `appointmentNew.routes.test.ts`).
- AC-T5b (Revisão 21/12; R9): "Dado o dia D carregado, então 'próximo' pede D+1 e 'anterior' pede D-1 (virada de mês e de ano inclusive), e 'hoje' pede sem `date`; o dia mostrado é sempre o `date` da resposta." `agendaGrid.store.test.ts` e `F/utils/date.test.ts` (função nova de somar dias a uma data ISO, feita com `fromIsoDate`/`toIsoDate`, `F/utils/date.ts:12,19`).
- AC-T5c (Revisão 21/12): "Dado duas cargas seguidas (dia A e depois dia B), quando a resposta de A chega depois da de B, então a grade fica com B." `agendaGrid.store.test.ts` (primeira resposta segurada).
- AC-T5d (Revisão 21/12): "Dado falha numa recarga, então o store guarda o erro e mantém a última grade carregada." `agendaGrid.store.test.ts` (base do AC26).
- AC-T5e (Revisão 21/12; R7, R8): "Dado dois eventos que se cruzam na mesma coluna, então cada um recebe uma faixa (largura dividida igualmente); o cancelado não conta como ocupado e vai para uma faixa de um terço à direita; evento com menos de 30 min ocupa a altura de 30 min; um horário de 30 min é 'livre' quando nenhum pendente, confirmado, concluído, bloqueio, intervalo ou fechado o cruza." `useAgendaGridLayout.test.ts` (um caso por regra).
Arquivos:
- Criar `F/Domain/Schedule/{agendaGrid.api.ts,agendaGrid.store.ts,agendaGrid.model.ts,useAgendaGridLayout.ts,agendaStatusStyle.ts}` e os testes em `F/Domain/Schedule/__tests__/` (API falsa com `installFakeApi` de `F/utils/testFetch.ts`).
- Criar `F/Domain/Schedule/AgendaGridView.vue` como stub mínimo, sem texto (um `<main>` vazio), só para a rota e o build; a T8 substitui.
- Editar `F/router.ts` (rota nova junto de `appointment-new`, linhas 86-91; molde das linhas 50-55), `F/i18n/pt-BR.ts` (grupo `agendaGrid.*`), `F/utils/date.ts` e `F/utils/date.test.ts` (somar dias).
- `agendaStatusStyle.ts`: mapa único status → classes de token e chave do rótulo (confirmado, pendente, concluído, cancelado, bloqueio, intervalo, fechado) conforme spec seção 6; usa `AppointmentStatus` (`F/types/appointmentStatus.ts`).
- O store não chama bloqueio: criar e apagar bloqueio seguem em `F/Domain/Team/staffSchedule.api.ts:121-137`, usados pela T9.
Não tocar: `core.css`, `components/ui/*`, `StaffBlocksSection.vue`, `staffSchedule.api.ts`, `booking.api.ts` (só importar `toRequest`), `apiErrorCode.ts`, `useApiErrors.ts`, backend.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G9, G10; G1, G2, G7 n.a.; G8 n.a. (sem tela ainda).
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` (o Vitest inteiro: os testes de rota e de `utils` ficam fora de `src/Domain/Schedule`).

## T6. `AgendaGrid`: estrutura · ✅ (22/12, 2714625)
Esforço 1 d. Dependência: T5. Status ✅ (`2714625`).
Herdado da T5 (22/12): o layout devolve `lane`, `lanes` e `span` (`PositionedEvent` em `F/Domain/Schedule/useAgendaGridLayout.ts`). A grade usa `left = lane/lanes` e `width = span/lanes`, e a chave da lista de eventos inclui `kind` (atendimento e bloqueio podem ter o mesmo id).
ACs literais:
- AC17 (estrutura): "há 1 eixo de horas, 3 cabeçalhos com o nome do barbeiro e cada atendimento aparece na linha do seu horário, com altura proporcional à duração." `F/components/ui/AgendaGrid.test.ts` (R12).
- AC19: "coluna com `is_open = false` fica cinza com o texto 'Sem horário de trabalho neste dia' e tocar nela não abre folha nenhuma; o mesmo vale para o que está fora de `opens_at`-`closes_at` e para o intervalo (rótulo 'Intervalo')." `AgendaGrid.test.ts`. Os textos chegam por prop (a grade não importa i18n de domínio).
- AC28: "Em 375 px o eixo de horas e o cabeçalho ficam fixos na rolagem (contêiner único de rolagem nos dois eixos), cada coluna tem largura mínima de 140 px, cada linha de 30 min tem pelo menos 44 px, e a página não rola na horizontal fora da grade." Teste de classes/estilos `min-w-[140px]`, linha >= 44 px, `sticky` no eixo e no cabeçalho, `overscroll-x-contain`; rolagem real = G8 (T8 e T11).
- AC-T6a (Revisão 21/12; R2): "Dado uma coluna fechada que tem eventos, então os eventos aparecem sobre o cinza e o texto de fechado continua lido." `AgendaGrid.test.ts`.
- AC-T6b (Revisão 21/12; R7): "Dado eventos com faixa (`lane`, `lanes`) vinda do layout, então a grade aplica a posição horizontal e a largura da faixa; a célula sob um evento que não ocupa o horário continua emitindo `slot-select`." `AgendaGrid.test.ts`.
- `slot-select { columnId, time }` só em horário livre de coluna aberta e com `selectable = true` na coluna (a view passa `can_block`); fora disso, nada é emitido. `AgendaGrid.test.ts`.
Arquivos:
- Criar `F/components/ui/AgendaGrid.vue` (genérico, props `columns` (`id`, `title`, `closed`, `closedLabel`, `openFrom`, `openTo`, `disabledRanges`, `selectable`), `events` por coluna (com posição e faixa já calculadas pelo layout), `startMinute`, `endMinute`, `slotMinutes = 30`; sem `BookingStatus`) e `AgendaGrid.test.ts` na mesma pasta.
- Contêiner único `overflow-auto` (não aninhar em `HorizontalScroller`), `bg-surface`, `rounded-card`, linhas `border-line`, hora `text-muted`, coluna fechada `bg-raised`, foco `outline-accent`; sem `rounded-button` nas células; só tokens, sem hex.
- Esta tarefa renderiza o posicionamento por minuto usando um slot `#event` (conteúdo real é da T7).
Não tocar: `HorizontalScroller.vue`, `DayPicker.vue`, `core.css`, `BaseTabs.vue`, tokens (nenhum valor novo), `F/Domain/**` (a grade não importa domínio).
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G9, G10; G8 n.a. aqui (sem rota ligada a dados; o primeiro smoke é da T8); G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run src/components/ui && VITE_API_URL=/api npm run build`.

## T7. `AgendaGrid`: eventos, cores e acessibilidade · ✅ (23/12, 73b032d)
Herdado da T6 (22/12): as células já são `<button>` com `aria-label` provisório e todas entram no Tab (roving tabindex e motivo no rótulo são desta tarefa); ao mover o foco por setas, prever `scroll-padding`/`scroll-margin` para a célula não parar sob o cabeçalho ou o eixo fixos. Para a T8: o evento da grade exige `occupies` (`false` só no cancelado), que o layout da T5 não devolve; `isSlotFree` do layout repete a regra da grade (usar ou remover).
Esforço 1 d. Dependência: T6. Status ✅ (`73b032d`).
ACs literais:
- AC18: "Dado atendimentos pendente, confirmado, concluído e cancelado, cada um tem classe de cor distinta e rótulo de texto do status (a cor nunca é a única pista; pendente e confirmado se distinguem por borda e rótulo)." `AgendaGrid.test.ts` + `agendaStatusStyle.test.ts`.
- AC31: "A navegação por teclado entra com um único ponto de tabulação (roving tabindex), setas movem entre horários/colunas, Enter ativa o horário livre ou o evento, e cada célula e evento tem `aria-label` ('Fulano, 14:30, livre'; 'Cliente, serviço, 10:00-10:30, confirmado')." `AgendaGrid.test.ts`.
- AC19 (bloqueio): bloqueio com rótulo "Bloqueado" e borda `line`, sem listras.
- Evento emite `event-select { eventId, kind }`; bloco de 30 min não estoura a altura (texto truncado; rótulo de status em `sr-only` + abreviatura visível quando curto).
- AC-T7a (Revisão 21/12; R13, o AC31 dito por tecla): "Seta para cima/baixo anda um horário na mesma coluna; esquerda/direita troca de coluna no mesmo horário; Home/End vão ao primeiro e ao último horário da coluna; o horário coberto por um evento foca o evento, e a próxima seta para baixo vai ao primeiro horário depois do fim dele; Enter e Espaço ativam o horário livre ou o evento; em toda a grade só um elemento tem `tabindex="0"`." `AgendaGrid.test.ts` (um caso por tecla).
- AC-T7b (Revisão 21/12; R13): "Horário fechado, fora da jornada ou de intervalo recebe o foco pelas setas, tem `aria-label` com o motivo ('Fulano, 12:00, intervalo') e `aria-disabled="true"`, e Enter/Espaço não emitem nada; o mesmo para o horário livre de coluna com `selectable = false`." `AgendaGrid.test.ts`.
- AC-T7c (Revisão 21/12): "Evento com `interactive = false` (a view decide) não emite `event-select` e não parece clicável." `AgendaGrid.test.ts`.
Arquivos:
- Editar `F/components/ui/AgendaGrid.vue` e `AgendaGrid.test.ts`; criar evento interno (`F/components/ui/AgendaEvent.vue`, NÃO exportado como componente público do DS; documentar no topo do arquivo).
- A grade fica sem `BookingStatus`: o evento recebe `variant`, `label`, `tone`, `ariaLabel`, `interactive` genéricos; o mapeamento a partir de `agendaStatusStyle.ts` é da T8.
- Modelo de teclado: `F/components/ui/BaseTabs.vue:22-34` (leitura).
Não tocar: `BaseTabs.vue`, `core.css`, tokens, `F/Domain/**`.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G9, G10; G8 n.a. (smoke na T8 e na T11); G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run src/components/ui && VITE_API_URL=/api npm run build`.

## T8. `AgendaGridView` + `AgendaDayNav` + estados + legenda + link · ✅ (23/12, bce6ad3)
Esforço 1 d. Dependências: T5, T7. Status ✅.
Herdado da T7 (23/12, `07-revisao-tarefa-7.md`): a view passa `cellLabels { free, taken, outOfHours }` por i18n (chaves ainda não existem em `pt-BR.ts`) e, por evento, `occupies`, `variant`, `label`, `tone`, `ariaLabel` e `interactive`; decidir o texto do horário livre em coluna com `selectable = false` (M1); teste do nome "ocupado" (M2); limpar a repetição `isFree`/`isOff` se tocar (M3); um caso com o mapa real de `agendaStatusStyle` em `AgendaGridView.test.ts` (M4).
Herdado da T5 (22/12, `07-revisao-tarefa-5.md`): "Tentar de novo" chama `retry()` (repete o dia que falhou); voltar para a aba e recarregar depois de uma ação chama `reload()` (dia mostrado).
ACs literais:
- AC-T8b (22/12, M5 da revisão da T5): "Dado a grade aberta, quando a unidade ativa muda, então a grade antiga some e a view carrega a da unidade nova." `AgendaGridView.test.ts` (`selectUnit` só limpa o store, `F/Domain/Tenant/organization.store.ts`).
- AC-T8c (22/12, M2 da revisão da T5): "Dado uma carga em andamento, então 'Dia anterior', 'Hoje' e 'Próximo dia' ficam desabilitados." `AgendaDayNav.test.ts`.
- AC17 (carga): "Dado a resposta com 3 colunas e atendimentos, quando `/painel/agenda` abre, há 1 eixo de horas, 3 cabeçalhos e cada atendimento na linha do seu horário." `F/Domain/Schedule/__tests__/AgendaGridView.test.ts`.
- AC25: "Dado os botões 'Dia anterior', 'Hoje', 'Próximo dia', a grade pede `schedule/grid?date=` com a data certa (sem `new Date(string)`, usando `utils/date`) e mostra o esqueleto com a altura final enquanto carrega; botões `BaseButton size="lg"` com `aria-label`; data com `aria-live="polite"`." `AgendaDayNav.test.ts`, `AgendaGridView.test.ts`. "Hoje" pede sem `date` (R9); a data mostrada é a da resposta, por extenso (`formatLongDate`, `F/utils/date.ts:35`).
- AC26: "Dado falha na carga, aparece o erro com 'Tentar de novo' (a grade anterior não é apagada se já havia dados); dado resposta sem colunas, aparece o vazio explicando o motivo." `AgendaGridView.test.ts`.
- AC27: "Dado a dashboard, há um link 'Ver agenda em grade' para `/painel/agenda` e os testes atuais de `DashboardView` passam sem alteração." `F/Dashboard/__tests__/DashboardView.test.ts` (existe) + 1 caso novo com os dois papéis.
- AC29: textos em `pt-BR.ts`.
- Legenda inline com as 6 amostras (`aria-hidden`) + texto, `flex-wrap`, mesma fonte `agendaStatusStyle`. `AgendaGridView.test.ts` (os seis rótulos aparecem).
- Recarrega ao abrir, ao trocar o dia e ao voltar para a aba. `AgendaGridView.test.ts` (dispara `visibilitychange` com a aba visível e confere a nova chamada). Listener próprio da view, removido ao desmontar; não recarrega com uma carga em andamento (R10).
- AC-T8a (Revisão 21/12): "A view passa para a grade `selectable = can_block` por coluna e `interactive` por evento (bloqueio: `can_block` da coluna; atendimento: sempre, para ver os dados)." `AgendaGridView.test.ts`.
Arquivos:
- Substituir o stub `F/Domain/Schedule/AgendaGridView.vue`; criar `AgendaDayNav.vue` e os testes em `F/Domain/Schedule/__tests__/`.
- Editar `F/Dashboard/DashboardView.vue`: link para `{ name: 'agenda-grid' }` junto dos atalhos em `RouterLink` (linhas 292-314; ao lado de "Novo agendamento", linhas 292-296), para os dois papéis; `F/Dashboard/__tests__/DashboardView.test.ts` (1 caso); `F/i18n/pt-BR.ts`.
Não tocar: `DayPicker.vue`, `HorizontalScroller.vue`, `TodayAgendaCard.vue`, lógica existente da dashboard, `BaseButton.vue` (sem variante nova), `useLiveRefresh.ts`.
Testes exigidos (Vitest, AAA): acima. Toque em horário livre ou evento ainda não abre folha (T9/T10): garantir que o evento emitido existe e não quebra.
Gates: G3, G5, G6, G9, G10; G8 (primeiro smoke): `make up`, SPA em `http://localhost:5173`, login `dona@cortefino.app` do `make seed`: abrir `/painel/agenda` em 375 px e no desktop, trocar de dia (anterior/hoje/próximo), ver coluna cinza, intervalo, legenda, estado de erro (derrubar a API) e vazio; criar uma exceção de jornada na equipe ("Horário por período") e ver a coluna mudar no dia; login `barbeiro@cortefino.app`: ver só a própria coluna. Anotar o que viu. Sem stack na rotina: fecha "com ressalva" e o roteiro vai para o dono. G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T9. `AgendaActionSheet`: bloquear e desbloquear · ✅ (23/12, af42930)
Esforço 1 d. Dependências: T1 (feita), T8. A 0005 está aplicada. Status ⏳.
**R18 (23/12, decidido pela rotina, revisável):** no modo bloquear o valor é `bloquear.<staffId>.<HHmm>.<YYYY-MM-DD>`; dia diferente do da grade carregada fecha a folha (recarregar nunca bloqueia outro dia). Vale sobre o formato literal da R11 e do AC-T9c; `desbloquear` e `atendimento` não mudam.
Revisão 21/12: formato da folha na URL fechado (R11); altura e rolagem ficam no conteúdo, porque a `BaseSheet` não tem; aviso de conflito da 0005 e aviso de bloqueio de vários dias.
ACs literais:
- AC20: "Dado quem pode bloquear a coluna (`can_block = true`) e um horário livre, ao tocar, abre a folha 'Bloquear horário' com início = horário tocado e fim = início + 30 min; ao salvar envia `POST team/staff/{staffId}/blocks` com `starts_at`/`ends_at` em `YYYY-MM-DD HH:mm`, `recurrence: null`, `weekdays: null`, `note`, e a grade recarrega mostrando o bloqueio. Fim anterior ou igual ao início mostra erro e não envia." `F/Domain/Schedule/__tests__/AgendaActionSheet.test.ts`, `AgendaGridView.test.ts`. O dia do corpo é o dia mostrado na grade.
- AC21: "Dado quem pode bloquear a coluna e um bloqueio, ao tocar, a folha mostra o intervalo e 'Desbloquear'; ao confirmar envia `DELETE team/staff/{staffId}/blocks/{id}` e o bloqueio some; se for semanal, a folha avisa que desbloquear remove todas as semanas." `AgendaActionSheet.test.ts`.
- AC22: "Coluna com `can_block = false` (barbeiro sem `manage_own_blocks`, ou barbeiro na coluna de colega): tocar num horário livre ou num bloqueio não abre nada. Barbeiro com `manage_own_blocks` (`can_block = true` na própria coluna): a folha abre como na dona; na coluna do colega continua sem abrir." `AgendaGridView.test.ts` com `role = barber` (3 casos).
- AC24: "Erro da API ao bloquear/desbloquear: a folha continua aberta com `t('errors.api.' + messageKey)` e nada muda na grade." `AgendaGridView.test.ts` (`messageKey` de `F/composables/useApiErrors.ts`; casos `OWNER_REQUIRED` e `STAFF_FORBIDDEN`).
- AC-T9a (Revisão 21/12; aviso da 0005 T3): "Dado que a criação responde `conflicting_bookings` maior que zero, então depois de salvar aparece o aviso com a quantidade de agendamentos que o bloqueio cobre (mesmo texto de `team.agenda.blocks.conflict`, `F/Domain/Team/StaffBlocksSection.vue:63-64`), com `role="status"`." `AgendaGridView.test.ts`.
- AC-T9b (Revisão 21/12; R5): "Dado um bloqueio com `multiDay = true`, então a folha avisa que ele cobre mais de um dia e que desbloquear remove o bloqueio inteiro." `AgendaActionSheet.test.ts`.
- AC-T9c (Revisão 21/12; R11): "Dado a folha aberta, então a URL tem `?folha=bloquear.<staffId>.<HHmm>` ou `?folha=desbloquear.<staffId>.<blockId>`, e o 'voltar' do celular fecha a folha; dado a página recarregada com esse valor, então a folha abre depois que a grade carrega se a coluna tiver `can_block` e (no desbloquear) o bloqueio existir; senão a folha fecha sozinha e o valor sai da URL." `F/Domain/Schedule/__tests__/agendaSheetTarget.test.ts` (função pura que lê e escreve o valor: válidos, texto solto, coluna sem permissão, bloqueio inexistente) e `AgendaGridView.test.ts`.
- AC-T9d (Revisão 21/12): "Enquanto envia, 'Salvar' e 'Desbloquear' ficam desabilitados (um toque duplo não cria dois bloqueios)." `AgendaActionSheet.test.ts`.
- AC-T9e (Revisão 21/12): "O conteúdo da folha tem altura máxima e rolagem interna." `AgendaActionSheet.test.ts` (teste de classe no contêiner do conteúdo, dentro do slot; a `BaseSheet` não muda).
Arquivos:
- Criar `F/Domain/Schedule/AgendaActionSheet.vue` (modos bloquear e desbloquear; usa `BaseSheet`, `BaseButton`, `TextField type="time" step="900"` como `StaffBlocksSection.vue:83-84`, `useApiErrors` com `role="alert"`), `F/Domain/Schedule/agendaSheetTarget.ts` e os dois testes.
- Editar `F/Domain/Schedule/AgendaGridView.vue` (ligar `slot-select`/`event-select` do bloqueio com `useQueryOverlay('folha')`, `F/composables/useQueryOverlay.ts:16-36`; recarregar depois da ação) e `AgendaGridView.test.ts`; `F/i18n/pt-BR.ts`.
- Usa `createStaffBlock` e `deleteStaffBlock` de `F/Domain/Team/staffSchedule.api.ts:121-137` (não duplicar chamada).
- Deixar o corpo do modo "horário livre" pronto para receber mais uma ação: a 0011 T16 acrescenta "Agendar aqui" nessa mesma folha.
Não tocar: `StaffBlocksSection.vue`, `staffSchedule.api.ts`, `ManageStaffSchedule.php` e rotas de bloqueio, `BaseSheet.vue` (só consumir; ajuste vira correção da T1), `useQueryOverlay.ts`, backend.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G9, G10; G8: dona bloqueia 14:00-14:30 numa coluna e vê o bloqueio; bloqueia por cima de um atendimento e vê o aviso de conflito; toca e desbloqueia; bloqueio semanal mostra o aviso; barbeiro sem a chave não abre nada; ligar `manage_own_blocks` na equipe e o barbeiro bloqueia só a própria coluna; recarregar a página com a folha aberta; botão "voltar" do celular fecha a folha; teclado virtual não cobre o botão Salvar (375 px). Sem stack: "com ressalva" e roteiro com o dono. G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`.

## T10. `AgendaActionSheet`: atendimento, cancelar e "Avisar no WhatsApp" · ✅ (24/12, 7357bb2)
Esforço 0,75 d. Dependências: T9, T4. Status ⏳.
ACs literais:
- AC23: "Dado um atendimento com `can_cancel = true`, ao tocar, a folha mostra cliente, serviço, horário e status e o botão 'Cancelar agendamento'; o primeiro toque pede confirmação, o segundo envia `POST schedule/requests/{id}/cancel`, o atendimento passa a 'cancelado' sem recarregar a página e o horário fica livre para bloquear. Concluído ou cancelado não mostram o botão." `AgendaActionSheet.test.ts`.
- AC23b: "Depois do cancelamento, aparece o botão/link 'Avisar no WhatsApp' apontando para `buildWhatsappUrl(client_whatsapp, mensagem)` com o primeiro nome do cliente, o dia e a hora; sem `client_whatsapp` o botão não aparece; nenhum e-mail é disparado." `AgendaActionSheet.test.ts` e `F/Domain/Schedule/__tests__/appointmentMessage.test.ts` (R14: função nova de mensagem de cancelamento ao lado de `buildAppointmentMessage`, `F/Domain/Schedule/appointmentMessage.ts:17`).
- AC24: "Erro da API ao cancelar: a folha continua aberta com `t('errors.api.' + messageKey)` e nada muda na grade." `AgendaGridView.test.ts` (caso `INVALID_STATUS_TRANSITION`: outra pessoa cancelou antes).
- Confirmação em 2 toques com `aria-live` (rótulo troca); `BaseButton variant="danger"`; desabilitado enquanto envia.
- AC-T10a (Revisão 21/12): "Dado um atendimento com `can_cancel = false` (o de um colega, para o barbeiro com `see_unit_agenda`), então a folha abre só com cliente, serviço, horário e status: sem 'Cancelar agendamento' e sem WhatsApp (o contato veio nulo)." `AgendaActionSheet.test.ts`.
- AC-T10b (Revisão 21/12; R11): "A folha do atendimento usa `?folha=atendimento.<id>`; recarregar a página com um id que não está na grade do dia fecha a folha." `agendaSheetTarget.test.ts`, `AgendaGridView.test.ts`.
- AC-T10c (Revisão 21/12): "Depois de cancelar, o store troca o status do atendimento para cancelado e `canCancel` para falso com a resposta da API, sem nova chamada a `schedule/grid`; a célula daquele horário volta a aceitar toque para bloquear (se `can_block`)." `agendaGrid.store.test.ts`, `AgendaGridView.test.ts`.
Arquivos:
- Editar `F/Domain/Schedule/AgendaActionSheet.vue` (modo atendimento), `agendaSheetTarget.ts`, `AgendaGridView.vue`, `agendaGrid.store.ts`, `appointmentMessage.ts`, os testes e `F/i18n/pt-BR.ts` (mensagem do WhatsApp, estilo de `dashboard.agenda.remindMessage`, `F/Dashboard/TodayAgendaCard.vue:37-43`).
- Reusar `buildWhatsappUrl` de `F/utils/phone` sem alterá-lo.
- Atendimento de série (`seriesId` preenchido): aqui só "Cancelar agendamento" (esta ocorrência). "Cancelar a série…" é da 0011 T16.
Não tocar: `TodayAgendaCard.vue`, `utils/phone.ts`, backend (e-mail/push de cancelamento), `BaseSheet.vue`.
Testes exigidos (Vitest, AAA): os acima.
Gates: G3, G5, G6, G9, G10; G8: dona cancela confirmado de um barbeiro; folha mostra "Avisar no WhatsApp" e o link abre `wa.me` com a mensagem; o horário vira livre e pode ser bloqueado; o barbeiro cancela só o dele; o cliente cancelado some da disponibilidade pública (conferir em `public/{slug}`); cancelar atendimento de ontem. Sem stack: "com ressalva" e roteiro com o dono. G1, G2, G7 n.a.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build`. Ao fechar, avisar o orquestrador: a 0011 T16 destravou.

## T11. Acabamento: 375 px real, contraste e acessibilidade · ✅ (24/12, 09aa54b)
Esforço 0,5 d. Dependência: T10. Status ⏳.
ACs literais:
- AC28 (verificação real): "eixo de horas e cabeçalho fixos na rolagem, coluna mínima 140 px, linha de 30 min >= 44 px, a página não rola na horizontal fora da grade." Evidência: capturas em 375 px na PR.
- AC18 (contraste): AA (4,5:1 no texto) em tema claro e escuro nas 12 combinações paleta x modo (`02b-design-system.md:19`), com a medição anotada por combinação em `06-gates-tarefa-11.md`; onde falhar, ajustar o mapa em `agendaStatusStyle.ts` (só tokens, sem token novo).
- AC31 e AC30: leitor de tela e foco conferidos no navegador (anotar o que foi possível; VoiceOver/TalkBack não verificado se não houver dispositivo).
- AC29: grep por texto solto nos `.vue` do diff do módulo (saída no relatório), `npm run typecheck`, `npx vitest run`, `npm run build`.
Arquivos: só ajustes em `F/Domain/Schedule/agendaStatusStyle.ts`, `F/components/ui/AgendaGrid.vue`, `AgendaEvent.vue`, `F/Domain/Schedule/AgendaActionSheet.vue` e seus testes; docs: `docs/planos/agenda-em-grade/06-gates-tarefa-<n>.md` (feito pelo orquestrador).
Não tocar: `core.css` e tokens (se o contraste exigir token novo, parar e levar ao dono), backend.
Testes exigidos (Vitest, AAA): ajustes viram teste de regressão do que mudou.
Gates: G3, G5, G6, G9, G10; G8 completo (roteiro abaixo); G1, G2, G7 n.a.

Roteiro G8 no celular (375 px no navegador embutido; no aparelho real, se houver):
1. `make up`, SPA em `http://localhost:5173`, `make seed`. Login `dona@cortefino.app`.
2. `/painel/agenda` (e pelo link da dashboard): 375 px, ver 2 colunas e meia, rolar na horizontal e na vertical com o dedo: eixo de horas e cabeçalho ficam fixos; a página em si não rola na horizontal; "voltar" do navegador não dispara ao rolar na borda.
3. Dia anterior, Hoje, Próximo dia; esqueleto com a mesma altura da grade; data anunciada.
4. Coluna cinza com "Sem horário de trabalho neste dia"; intervalo rotulado; tocar nelas não abre nada. Criar uma exceção de jornada ("Horário por período") para o dia e ver a coluna seguir a exceção.
5. Toque em horário livre: folha sobe, teclado virtual não cobre Salvar, fim anterior ao início mostra erro; salvar cria o bloqueio; tocar no bloqueio e desbloquear; bloqueio semanal avisa; bloqueio por cima de atendimento mostra o aviso de conflito.
6. Toque em atendimento confirmado: cancelar em 2 toques, "Avisar no WhatsApp", horário livre. Um encaixe por cima de outro atendimento aparece lado a lado.
7. Login `barbeiro@cortefino.app`: só a própria coluna (sem `see_unit_agenda`); com a chave ligada pela dona, vê todas e o contato dos colegas não aparece; sem `manage_own_blocks` nada de bloqueio abre; com a chave, só na própria coluna.
8. Tema claro e escuro e uma paleta verde: cores distinguíveis, rótulos legíveis.
9. Desktop (largura >= 1024): grade ocupa a largura, teclado (Tab, setas, Enter, Esc) funciona.
Pronto: `cd frontend && npm run typecheck && npx vitest run && VITE_API_URL=/api npm run build` e `cd backend && vendor/bin/pint --test && php artisan test`.

---

## Contrato para a 0011 T16 (o que ela encontra quando a T10 fechar)
- Arquivos: `F/Domain/Schedule/AgendaGridView.vue`, `AgendaActionSheet.vue`, `agendaSheetTarget.ts`, `agendaGrid.api.ts`, `agendaGrid.store.ts`, `agendaGrid.model.ts`; grade genérica em `F/components/ui/AgendaGrid.vue` (eventos `slot-select { columnId, time }` e `event-select { eventId, kind }`).
- `GET schedule/grid` já devolve `is_fit_in` e `series_id` por atendimento (T3, AC-T3d): a T16 não precisa mexer no backend da 0007 para o rótulo "Encaixe" nem para "Cancelar a série…".
- A folha do horário livre abre por `?folha=bloquear.<staffId>.<HHmm>.<YYYY-MM-DD>` (R18) só em coluna com `can_block = true`; é nela que a T16 acrescenta "Agendar aqui" (`/painel/agenda/novo?staff=&date=&time=`, com o `date` mostrado pela grade).
- A folha do atendimento abre por `?folha=atendimento.<id>`; "Cancelar agendamento" cancela só a ocorrência.
- A grade lê a jornada por `HoursForDate`: exceção de jornada criada na seção "Horário por período" (0011 T14) aparece na coluna sem nenhuma mudança na T16.

## Fora do MVP registrado nesta revisão
- Férias da barbearia pintando a grade (R6).
- Linha de "agora" na grade.
- Migrar `CompleteAppointment` para `AssertCanActOnBooking` (já anotado no relatório da 0004).
