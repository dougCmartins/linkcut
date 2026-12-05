# Preço e tempo por profissional — spec
Status: rascunho   Data: 2026-12-05

Prazo do projeto: 2027-02-05. Este módulo: ~4 dias (4 rodadas de até 1 dia). Cobre F25, F26, F27 do concorrente.

## 1. Problema e público
Problema: na barbearia com equipe, o mesmo serviço pode custar mais e durar mais com um barbeiro sênior. Hoje preço e duração são só do serviço (`backend/src/Domain/Settings/Models/Service.php:21`, `price_in_cents` e `duration_minutes`), e a ligação profissional × serviço (`staff_services`) só guarda "faz / não faz" (`backend/src/Domain/Team/Models/StaffService.php:14`, `$fillable = ['staff_id','service_id']`; tabela em `backend/database/migrations/2026_11_20_140000_create_staff_schedule_and_booking_staff.php:14-21`). Essa ligação só se edita pela tela da equipe (`frontend/src/Domain/Team/StaffServicesSection.vue:7`); a tela do serviço não a conhece (`frontend/src/Domain/Settings/ServiceRow.vue:12-13` só tem nome, duração, preço, custo).

Público:
- Dona (owner): configura preço e duração por profissional, pela tela do profissional ou pela do serviço.
- Cliente do link da bio: vê o preço e os horários certos ao escolher o barbeiro.
- Barbeiro sozinho: nada muda (campos vazios = valor do serviço).

Estado atual que o módulo toca (verificado):
- Agendamento público: `RequestBooking` soma serviços com `AvailableTimes::services` (`backend/src/Domain/Orchestrator/PublicBooking/Support/AvailableTimes.php:48-66`, soma duração e preço globais) e grava `duration_minutes` e `price_in_cents` no pedido (`RequestBooking.php:101,107`). Esses dois valores vêm do mesmo cálculo global, tanto para barbeiro escolhido quanto para "qualquer um": o barbeiro "qualquer um" só é sorteado depois, dentro da transação com lock (`RequestBooking.php:90-92,142-147`).
- Horários: `ShowAvailability` calcula todos os barbeiros com a mesma duração global (`ShowAvailability.php:68-77`, `durationMinutes: $service->duration_minutes`); `RequestBooking::candidate` idem (`RequestBooking.php:184`).
- Receita ao concluir: `CompleteAppointment` usa `$request->price_in_cents ?? soma do catálogo` (`CompleteAppointment.php:49`); o preço do pedido já é o congelado no agendamento. Custo vem sempre do serviço (`:50`).
- Comissão: `CalculateCommission` recebe o preço congelado e usa `catalog_price_in_cents` só como peso quando há mais de um serviço (`backend/src/Domain/Finance/Actions/CalculateCommission.php:49`); `CompleteAppointment` alimenta esse peso com o preço do catálogo (`CompleteAppointment.php:54-57`). `CommissionCalculator` é matemática pura sobre o preço (`backend/src/Domain/Finance/Support/CommissionCalculator.php:34-76`) e não muda.
- Cache público: `PublicSettingsCache` guarda por tenant `public-page`, `booking-options`, `reviews`, `products` por 600 s e `forget()` apaga os quatro (`backend/src/Domain/Settings/Support/PublicSettingsCache.php:17-48`). `booking-options` carrega o preço e a duração globais (`ShowBookingOptions.php:25,33-38`). A lista de barbeiros e a disponibilidade não são cacheadas (`ListPublicStaff.php:21-24` consulta o banco; `ShowAvailability` só cacheia via `ShowBookingOptions`). `UpdateStaffServices` hoje não chama `forget()` (`UpdateStaffServices.php:14-33`).
- Isolamento: `staff_services` não tem `tenant_id` nem `BelongsToTenant` (`StaffService.php:10-14`; migration `:14-21`). O isolamento vem de `Staff` ser escopado por tenant (`Staff.php:15`) e de toda leitura partir de `staff_id` já filtrado (`UpdateStaffServices.php:19`, `StaffServiceCoverage.php:25-27`).
- Armadilha existente: `UpdateStaffServices` apaga todas as linhas do profissional e recria (`UpdateStaffServices.php:22-29`). Com preço/duração nessas linhas, isso apagaria os valores configurados a cada salvar da tela da equipe. Precisa virar sincronização.
- Restrição de custo: o serviço exige `cost_in_cents < price_in_cents` (`backend/src/Domain/Settings/Data/ServiceInputData.php:29-31`) e custo é sempre o do serviço. O preço do profissional não pode ficar abaixo do custo (ver AC10).
- Troca de profissional pelo dono (`ReassignAppointment`) hoje só confere cobertura e horário (`ReassignAppointment.php:51-73`), sem mexer em preço (ver D4).

## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
|---|---|---|---|---|
| AppBarber/AppBeleza (F25) | "No mesmo lápis, altera o tempo do serviço só para aquele profissional" | Tempo por profissional na própria ligação | não verificado | `01-concorrencia.md` linha F25 (Associação de Profissional….pdf, p.3) |
| AppBarber/AppBeleza (F26) | "No mesmo lápis, altera o valor cobrado só para aquele profissional" | Preço por profissional na própria ligação | não verificado | `01-concorrencia.md` linha F26 (p.3) |
| AppBarber/AppBeleza (F27) | Cadastros > Serviços > Editar > aba "Associar Profissional", edita as mesmas informações pelo lápis; "útil para alterar valores de UM serviço" | Edição por serviço, para reajustar um serviço em toda a equipe | não verificado | `01-concorrencia.md` linha F27 (p.5-6) |

Sobre como o concorrente trata o agendamento público, "qualquer profissional" e o link do cliente: não verificado (o recorte não cobre).

Diferencial do linkcut: o valor do profissional vale de ponta a ponta (link da bio, horários, receita e comissão), não só no cadastro; e a dona vê o cliente escolher com o preço certo. Fonte do que o linkcut faz: este documento, seção 1.

## 3. Escopo
MVP:
1. Colunas opcionais `price_in_cents` e `duration_minutes` em `staff_services` (nulo = usa o do serviço).
2. Tela do profissional (equipe): em cada serviço marcado, campos "Preço" e "Duração" com o valor do serviço como placeholder (F25, F26).
3. Tela do serviço (Agenda): bloco "Por profissional" em cada serviço já salvo, listando a equipe com os mesmos dois campos (F27).
4. `UpdateStaffServices` passa a sincronizar sem apagar preço/duração existentes.
5. Link da bio: ao escolher o barbeiro, total e duração usam os valores dele; "qualquer um" segue a regra de D1.
6. Disponibilidade e validação do horário no pedido usam a duração do profissional.
7. Pedido grava preço e duração do profissional escolhido (e, em "qualquer um", do sorteado); receita e comissão ao concluir usam esse preço (já congelado) e o peso multi-serviço usa o preço efetivo.
8. Cache público: `forget()` ao salvar valores por profissional.

Fora do MVP:
- Custo por profissional (o custo segue global, `CompleteAppointment.php:50`).
- Percentual de comissão por profissional × serviço (já existe via `ResolveCommissionPercent`; não mexer).
- Preço/duração por filial ou por dia/horário.
- Histórico de alterações de valores.
- Reajuste em massa (% sobre todos os profissionais).
- Recalcular pedidos já criados quando a dona muda o valor (ver D3).
- Barbeiro (não dona) editar o próprio preço.
- Mostrar preços por barbeiro na página pública fora do modal de agendamento (D2).

## 4. Critérios de aceite
Convenção: "ligação" = linha em `staff_services`; "efetivo" = valor da ligação, ou do serviço se nulo.

Backend, dados e regra
- AC1: Dado profissional ligado ao serviço sem valores, quando consulto o termo efetivo, então preço e duração são os do serviço. Teste: `Domain/Team/Tests/Unit/EffectiveTermsTest::test_null_values_fall_back_to_the_service`.
- AC2: Dado profissional com preço 8000 e duração 45 no serviço (preço 5000, duração 30), quando consulto o efetivo, então é 8000 e 45; com só o preço preenchido, a duração é a do serviço (cada campo cai para o serviço sozinho). Teste: mesmo arquivo, `test_each_field_falls_back_on_its_own`.
- AC3: Dado serviços A e B escolhidos juntos e um profissional com preço próprio só em A, quando somo, então preço = A do profissional + B do serviço e duração idem. Teste: `Orchestrator/PublicBooking/Tests/Unit/StaffTermsTest::test_visit_sums_effective_terms_per_service`.
- AC4: Dado salvar a lista de serviços do profissional (`PUT team/staff/{id}/services`) mantendo um serviço que já tinha valores, quando salva, então os valores desse serviço seguem iguais; serviços removidos perdem a linha; novos entram com valores nulos. Teste: `Team/Tests/Feature/UpdateStaffServicesTest::test_sync_keeps_terms_of_kept_services`.

Backend, API de configuração (dona)
- AC5: Dona salva `PUT team/staff/{id}/services/{serviceId}/terms` com `{price_in_cents: 8000, duration_minutes: 45}`, então 200 e os valores são lidos de volta por `GET team/staff/{id}/service-terms`. Teste: `Orchestrator/StaffServiceTerms/Tests/Feature/StaffServiceTermsTest::test_owner_saves_and_reads_terms`.
- AC6: Enviar `null` em um campo apaga o valor dele (volta a herdar). Teste: mesmo arquivo, `test_null_clears_one_field`.
- AC7: Dona lê `GET team/services/{serviceId}/staff-terms` e recebe, por profissional da unidade, `staff_id`, `name`, `linked`, `price_in_cents|null`, `duration_minutes|null`; profissional não ligado vem com `linked: false`. Teste: mesmo arquivo, `test_service_screen_lists_whole_team`.
- AC8: Barbeiro (não dona) recebe 403 `OWNER_REQUIRED` nos três endpoints. Teste: mesmo arquivo, `test_non_owner_is_rejected`.
- AC9: Preço fora de 1 a 1.000.000 ou duração fora de 5 a 240 ou não múltipla de 5 devolve 422 (mesmas faixas de `ServiceInputData.php:24-28`). Teste: `Orchestrator/StaffServiceTerms/Tests/Feature/StaffServiceTermsValidationTest`.
- AC10: Preço do profissional menor ou igual ao custo do serviço devolve 422 (custo é global; evita receita menor que o custo). Teste: mesmo arquivo, `test_price_must_stay_above_service_cost`.
- AC11: Salvar valores para profissional não ligado ao serviço devolve 409 `STAFF_SERVICE_UNAVAILABLE` (exceção já existe, `StaffServiceUnavailableException.php:17-19`). Teste: `test_unlinked_pair_is_rejected`.
- AC12 (isolamento por tenant): Dado tenant A e tenant B, dona de A tenta ler ou salvar valores com `staff_id` ou `serviceId` do tenant B, então 404 e nada é gravado no B; `GET team/services/{idDoB}/staff-terms` não devolve profissionais do B. Teste: `test_other_tenant_staff_and_service_are_not_found` (usa `CurrentTenant::run` como em `StaffAgendaTest`).
- AC13: Salvar valores chama `PublicSettingsCache::forget()` do tenant da dona e só dele. Teste: `test_saving_forgets_only_this_tenants_public_cache` (aquece `settings:{A}:booking-options` e `settings:{B}:booking-options`, salva no A, afirma A ausente e B presente).

Backend, link da bio
- AC14: `GET public/{slug}/staff?service_ids[]=` devolve, para cada barbeiro elegível, `price_in_cents` e `duration_minutes` efetivos do conjunto de serviços escolhidos; sem `service_ids`, esses dois campos vêm nulos. Teste: `Orchestrator/PublicBooking/Tests/Feature/PublicStaffTermsTest::test_staff_list_carries_effective_terms`.
- AC15 (cache público): Dado `booking-options` já aquecido no cache, quando a dona altera o preço de um profissional, então a próxima chamada pública de `staff` mostra o preço novo e o cache do tenant foi invalidado. Teste: `PublicStaffTermsTest::test_price_change_shows_up_with_warm_cache`.
- AC16: `GET public/{slug}/availability?staff_id=X` usa a duração efetiva de X: com serviço de 30 min, profissional de 60 min e agenda livre das 9:00 às 10:30, o último horário oferecido é 9:30. Teste: `PublicStaffTermsTest::test_availability_uses_staff_duration`.
- AC17: `GET availability` sem `staff_id` oferece um horário se algum barbeiro elegível o tem livre pela duração dele (união, como hoje em `ShowAvailability.php:77`, mas com a duração de cada um). Teste: `test_any_staff_availability_uses_each_staff_duration`.
- AC18: `POST booking-requests` com `staff_id` grava `duration_minutes` e `price_in_cents` efetivos desse profissional e o horário é validado pela duração dele (`ends_at` = início + duração dele). Teste: `test_booking_stores_staff_terms_and_ends_at`.
- AC19: `POST booking-requests` sem `staff_id` grava os valores do barbeiro sorteado (o sorteio de `PickAnyStaff.php:17-20` não muda de critério); a duração usada para checar a disponibilidade de cada candidato é a dele. Teste: `test_any_staff_booking_stores_picked_staff_terms`.
- AC20: Dado dois barbeiros livres no horário, sendo o menos carregado o de preço maior, quando "qualquer um", então o escolhido continua sendo o menos carregado (preço não entra no sorteio). Teste: `Orchestrator/PublicBooking/Tests/Unit/PickAnyStaffTest` (caso novo).
- AC21: Barbeiro sem valores próprios: pedido idêntico ao de hoje (mesmo preço, duração e horários). Teste: os testes existentes de `PublicBookingTest` e `StaffAgendaTest` passam sem alteração (regressão).
- AC22 (isolamento): Disponibilidade e pedido público no slug do tenant A nunca usam valores de profissional do tenant B, mesmo com `staff_id` do B. Teste: `PublicStaffTermsTest::test_staff_of_other_tenant_is_not_used`.

Backend, receita e comissão
- AC23: Concluir um atendimento agendado com barbeiro de preço 8000 grava receita 8000 e entrada de comissão sobre 8000, mesmo se o serviço custar 5000. Teste: `Orchestrator/CompleteAppointment/Tests/Feature/CommissionOnCompleteTest::test_staff_price_is_revenue_and_commission_base`.
- AC24: Dona muda o preço do profissional depois do agendamento; concluir usa o preço congelado no pedido (não o novo). Teste: `CommissionOnCompleteTest::test_later_price_change_does_not_touch_frozen_booking` (confirma a regra D3, opção A).
- AC25: Pedido com vários serviços: o peso por serviço em `catalog_price_in_cents` usa o preço efetivo do profissional do pedido. Teste: `CommissionOnCompleteTest::test_multi_service_weights_use_staff_prices`.
- AC26: Pedido antigo com `price_in_cents` nulo e profissional com valores usa o preço efetivo do profissional (não o do catálogo). Teste: `CommissionOnCompleteTest::test_null_frozen_price_falls_back_to_staff_price`.

Frontend
- AC27: Na tela do profissional, serviço marcado mostra campos Preço e Duração vazios com o valor do serviço como placeholder; serviço desmarcado não mostra campos. Teste: `frontend/src/Domain/Team/__tests__/StaffServicesSection.test.ts`.
- AC28: Salvar na tela do profissional envia só os pares alterados e mostra erro do 422 no campo certo. Teste: `StaffAgendaView.test.ts` (casos novos).
- AC29: Na tela do serviço, serviço já salvo mostra o bloco "Por profissional" com a equipe; serviço novo (sem id) mostra aviso "salve para definir por profissional" e nenhum campo. Teste: `frontend/src/Domain/Settings/__tests__/ServiceStaffTerms.test.ts`.
- AC30: Unidade com um único profissional não mostra o bloco "Por profissional" na tela do serviço (barbeiro sozinho não vê mudança). Teste: mesmo arquivo.
- AC31: No modal de agendamento, escolher o barbeiro troca o total ("Total: 1h15 · R$ 90,00") para os valores dele; voltar a "qualquer um" aplica D1. Teste: `frontend/src/Domain/Schedule/__tests__/BookingModal.test.ts` (casos novos).
- AC32: Mudar o barbeiro recarrega os horários (já recarrega em `BookingModal.vue:193`) e o total muda junto. Teste: mesmo arquivo.
- AC33: Estados vazio (sem valor, herdado), carregando, erro (rede e 422) e sucesso (toast ou texto de salvo) das duas telas, textos só via i18n `pt-BR.ts`. Teste: `StaffAgendaView.test.ts` e `ServiceStaffTerms.test.ts`.

Guardas
- AC34: `ArchitectureTest` e `QueryBudgetTest` seguem verdes; a lista pública de barbeiros e a de equipe do serviço fazem número fixo de consultas, sem N+1. Teste: caso novo em `QueryBudgetTest` para `GET public/{slug}/staff?service_ids[]=` com 5 barbeiros.

## 5. Backend (Laravel, padrão de base-linkcut.md)
Domínios: `Team` (dado e leitura), `Orchestrator/StaffServiceTerms` (novo; cruza Team + Settings: validar custo, existência do serviço, cache), `Orchestrator/PublicBooking` (cálculo efetivo no link), `Orchestrator/CompleteAppointment` (peso multi-serviço). `Team` e `Settings` não se importam (regra em `base-linkcut.md`, fronteiras em `backend/tests/Feature/ArchitectureTest.php`).

Models/migrations
- Migration nova: `staff_services` ganha `price_in_cents` (unsignedInteger, nullable) e `duration_minutes` (unsignedSmallInteger, nullable). Sem `tenant_id` novo (a tabela não tem, seguimos o desenho atual; isolamento via `Staff`, ver Riscos). Reversível (`down` remove as colunas).
- `StaffService`: `$fillable` e `casts` ganham os dois campos.

Data (Spatie)
- `Team/Data/StaffServiceTermsData`: `service_id`, `price_in_cents ?int`, `duration_minutes ?int` (saída da lista por profissional).
- `Orchestrator/StaffServiceTerms/Data/UpdateStaffServiceTermsData`: `price_in_cents` `#[Nullable, IntegerType, Between(1, 1_000_000)]`, `duration_minutes` `#[Nullable, IntegerType, Between(5, 240), MultipleOf(5)]` (os dois sempre presentes no corpo; nulo apaga).
- `Orchestrator/StaffServiceTerms/Data/ServiceStaffTermsData`: `staff_id`, `name`, `linked` bool, `price_in_cents ?int`, `duration_minutes ?int`.
- `Team/Data/PublicStaffData`: ganha `price_in_cents ?int` e `duration_minutes ?int` (nulos sem serviços escolhidos).

Actions
- `Team\Actions\UpdateStaffServices` (alterar): sincroniza; apaga só as linhas de serviços removidos, cria as novas, mantém as demais intocadas (AC4).
- `Team\Actions\ListStaffServiceTerms`: `StaffIdData` → lista de `StaffServiceTermsData` (só ligados). Consulta sempre por `staff_id` de `Staff` escopado.
- `Team\Actions\SaveStaffServiceTerms`: `StaffIdData`, `service_id`, `UpdateStaffServiceTermsData` → atualiza a ligação existente (409 `STAFF_SERVICE_UNAVAILABLE` se não existir).
- `Team\Actions\ListTermsForStaffAndServices`: `list<int>` staff, `list<int>` services → mapa `[staff_id][service_id] => {price, duration}` numa consulta (usada pelo link da bio e por `CompleteAppointment`).
- `Orchestrator\StaffServiceTerms\Actions\ManageStaffServiceTerms`: métodos `forStaff`, `forService`, `save`. Todos chamam `ensureOwner` (padrão de `ManageStaffSchedule.php:101-108`), `FindStaffById` (escopo de tenant), `ShowService` (404 de outro tenant; fornece o custo para AC10) e, ao salvar, `PublicSettingsCache::forget()` (padrão de `UpdateScheduleSettings.php:65`). `forService` lista `Staff` do tenant e junta as ligações pelo `staff_id` desses profissionais, nunca por `service_id` sozinho.
- `Orchestrator\PublicBooking\Support\StaffTerms` (puro): dado `PublicServiceData`s escolhidos + mapa de termos de um profissional → `PublicServiceData` somado, com a regra do AC2/AC3. `AvailableTimes::services` fica como está (valor "base" do serviço).
- `Orchestrator\PublicBooking\Actions\ListPublicStaffWithTerms` (novo): chama `ListPublicStaff` + `ListTermsForStaffAndServices` + `ShowBookingOptions`, devolve `PublicStaffData` com preço/duração. O controller `staff` passa a chamar esta Action.
- `ShowAvailability` e `RequestBooking::candidate/resolveStaffId` (alterar): duração por profissional via `StaffTerms`; `RequestBooking` grava `duration_minutes`/`price_in_cents` do barbeiro final (`RequestBooking.php:101,107`). Em "qualquer um", o preço e a duração vêm do barbeiro devolvido por `PickAnyStaff::pick`, calculados dentro do lock (`RequestBooking.php:91-109`).
- `CompleteAppointment` (alterar): `catalog_price_in_cents` por linha vira o preço efetivo do profissional (AC25); fallback AC26. Custo segue o do serviço.
- `ReassignAppointment`: não muda (D4).

Rotas/API (`auth:api` + `tenant`, em `Orchestrator/StaffServiceTerms/Routes/api.php`; públicas seguem `throttle:public` + `tenant.slug`)
- `GET team/staff/{id}/service-terms` → lista `StaffServiceTermsData`.
- `PUT team/staff/{id}/services/{serviceId}/terms` → `StaffServiceTermsData`. Um par por chamada.
- `GET team/services/{serviceId}/staff-terms` → lista `ServiceStaffTermsData`.
- `GET public/{slug}/staff` (existente): resposta ganha `price_in_cents`, `duration_minutes`.
- Sucesso devolve o Data, sem envelope; erro pelo envelope de `bootstrap/app.php` (base-linkcut.md). Controller fino (`return $action->handle(...)`).

Jobs/eventos/filas: nenhum.

Testes (PHPUnit 11, AAA, dentro de `Domain/<X>/Tests/`): um por AC conforme a seção 4. Isolamento: AC12, AC13, AC22. Regressão do barbeiro sozinho: AC21.

## 6. Frontend (Vue)
Telas/rotas (nenhuma rota nova):
- Tela do profissional: `frontend/src/Domain/Team/StaffAgendaView.vue`, seção `StaffServicesSection.vue` ganha os campos por serviço marcado. Store em `staffSchedule.store.ts`; API em `staffSchedule.api.ts` (`/team/staff/${id}`, `:24`).
- Tela do serviço: `frontend/src/Domain/Settings/ServiceRow.vue` ganha um bloco colapsável "Por profissional" (componente novo abaixo). Os valores por profissional salvam por conta própria (PUT por par), não pelo botão de salvar da Agenda, porque aquele salva o formulário inteiro (`UpdateScheduleSettings`).
- Link da bio: `frontend/src/Domain/Schedule/BookingModal.vue` (total em `:51-56`, seletor em `:392-393`) e `booking.api.ts` (`fetchPublicStaff`, `:49-53`, passa a ler `price_in_cents`/`duration_minutes` → `priceInCents`/`durationMinutes`).

Componentes do DS reutilizados: `TextField` (`components/ui/TextField.vue`, usado em `ServiceRow.vue:4`), `SettingsCard` (usado em `StaffServicesSection.vue:18`), `StaffPicker` (usado em `BookingModal.vue:393`), `formatBRL`/`formatMoneyInput`/`parseMoneyInput` (`@/utils/currency`, `ServiceRow.vue:7`), padrão `useMoneyField` de `ServiceRow.vue:21-31` (extrair para reuso, sem criar componente de DS).

Componentes novos (passam por linkcut-evoluir-design-system):
- `StaffTermsFields.vue` (Domain/Team): par Preço + Duração com placeholder do valor herdado e botão "Usar o do serviço" (limpar). Reaproveita `TextField`. Avaliar na rodada 3 se é componente de domínio (provável) ou do DS.
- `ServiceStaffTerms.vue` (Domain/Settings): lista da equipe do serviço, usa `StaffTermsFields`.

Estados: vazio (herdando, mostra o valor do serviço), carregando (esqueleto/desabilitado), erro (rede; 422 por campo; 409 "profissional não faz este serviço"), sucesso (confirmação de salvo). Textos em `pt-BR.ts`.

Testes (vitest): `StaffServicesSection.test.ts`, `StaffAgendaView.test.ts`, `ServiceStaffTerms.test.ts`, `BookingModal.test.ts`, `booking.api.test.ts` (leitura dos campos novos). Comandos de `base-linkcut.md`.

## 7. Riscos e decisões
Riscos:
- R1 `UpdateStaffServices` apaga e recria (`:22-29`): sem o AC4 a dona perde os valores ao editar a lista de serviços. Mitigação: AC4 na primeira rodada.
- R2 `staff_services` sem `tenant_id`: qualquer consulta nova por `service_id` sozinho vaza entre tenants. Mitigação: sempre partir de `Staff` escopado; AC12/AC22. Alternativa maior (adicionar `tenant_id` + `BelongsToTenant`) fica de fora do MVP; se a dona/dev preferir, decidir antes da rodada 1 (não levantado como Dn porque não muda o produto, mas muda o esforço).
- R3 Pedido já criado mantém o preço congelado (`RequestBooking.php:107`); a dona pode estranhar ao mudar o valor e ver pedidos antigos com o antigo (D3).
- R4 "Qualquer um": o preço só é conhecido ao sortear, dentro do lock (`RequestBooking.php:91-92`); o cliente pode ver um preço diferente do final (D1).
- R5 Custo global com preço do profissional: AC10 evita receita abaixo do custo, mas pode barrar um preço promocional legítimo.
- R6 `BookingModal` cresce (total, seletor, disponibilidade); manter lógica de total em função pura testável.
- R7 Barbeiro sozinho: staff row existe e a UI esconde o bloco (AC30); sem equipe, nada muda (AC21).
- R8 Texto do front de conclusão diz "preço atual do serviço" (`booking.api.ts:133`), desatualizado; ajustar no polimento.

Decisões:
- [DECIDIR D1] Qual preço mostrar quando o cliente escolhe "qualquer um"? Opções: A) "a partir de R$ X" (menor preço entre os barbeiros elegíveis) no total, e o valor final na confirmação; B) preço do serviço (global), cobrando o do barbeiro sorteado, que pode diferir; C) mostrar a faixa "R$ X a R$ Y"; D) só permitir "qualquer um" quando todos os elegíveis tiverem o mesmo preço, senão o cliente escolhe o barbeiro. Fato: o barbeiro é sorteado só no envio, dentro do lock (`RequestBooking.php:90-92`), e o critério do sorteio não considera preço (`PickAnyStaff.php:9-12`), então A e C nunca prometem menos do que será cobrado só se o sorteado for o mais barato. Sem recomendação (depende da política da dona).
- [DECIDIR D2] A página pública lista preço por barbeiro? Opções: A) só no modal de agendamento, depois de escolher serviço (o endpoint `staff` já devolve o total por barbeiro, AC14, e o `StaffPicker` pode mostrar ao lado do nome); B) também na lista de serviços da página (ex.: "a partir de" por serviço); C) nunca mostrar por barbeiro, só o total depois de escolher. Fato: a lista de serviços da página vem do cache `booking-options` com preço global (`ShowBookingOptions.php:33-38`); a opção B exige incluir "a partir de" nesse cache e invalidá-lo (já coberto por AC13). MVP assume A.
- [DECIDIR D3] Mudança de valor depois do pedido feito: Opções: A) pedido mantém o preço congelado (comportamento atual de `CompleteAppointment.php:49`); B) pedidos pendentes/confirmados recalculam ao concluir; C) a dona escolhe no momento de concluir (campo de preço editável). MVP assume A (AC24).
- [DECIDIR D4] Dona troca o profissional de um pedido (`ReassignAppointment`): Opções: A) mantém preço e duração originais (hoje) ; B) recalcula com os valores do novo profissional (e rechecha horário pela nova duração, `ReassignAppointment.php:62-66`); C) bloqueia a troca se os valores diferirem, exceto confirmação da dona. Fato: hoje a checagem de horário usa `ends_at` do pedido; com B a duração pode estourar a agenda do novo barbeiro. MVP assume A; B/C ficam para depois se a dona pedir.
- [DECIDIR D5] Preço do profissional pode ser menor que o custo do serviço? Opções: A) não (AC10, 422); B) sim, custo continua global; C) custo também por profissional (aumenta o escopo, fora do MVP). MVP assume A.
- [DECIDIR D6] Quem edita? Opções: A) só a dona (AC8); B) barbeiro também edita o próprio valor. Fato: hoje só a dona edita serviços e agenda do profissional (`ManageStaffSchedule.php:101-108`). MVP assume A.

## 8. Rodadas sugeridas
R1 backend base (dia 1): migration, `StaffService` (fillable/casts), `UpdateStaffServices` sincronizando (AC4), `StaffTerms` puro e `ListTermsForStaffAndServices` (AC1-AC3). Pare ao terminar.
R2 API + testes (dia 2): `ManageStaffServiceTerms` e rotas de configuração (AC5-AC13), `ListPublicStaffWithTerms`, `ShowAvailability`, `RequestBooking`, `CompleteAppointment` (AC14-AC26, AC34). Pare ao terminar.
R3 telas (dia 3): `StaffTermsFields`, seção do profissional, bloco por serviço, `BookingModal` e `booking.api.ts` (AC27-AC33). Pare ao terminar.
R4 polimento (dia 4): regressão do barbeiro sozinho (AC21, AC30), estados vazio/erro, textos do texto desatualizado (R8), a11y dos campos, gates completos de `base-linkcut.md`. Pare ao terminar.

Dependência: as decisões D1 e D4 precisam estar resolvidas antes da R2 (D1 define o contrato de `staff` para "qualquer um"); D2 antes da R3.
