# Revisão independente da T5 (0011, `GET schedule/clients`, busca de clientes no escopo da 0004)

Escopo: working tree não commitado (3 arquivos alterados, 5 criados; `git status --short`). Não reexecutei a suíte: uso as saídas de gate recebidas (G1 ok; G2 720 testes, 3679 asserções, 0 falhas; PublicBooking 49/212 igual à base; QueryBudgetTest 15/67; G7 ok com ressalva: 3 queries constantes, `LIKE '%x%'` sem índice, registrado como R11 na spec). Leitura de código e testes. Abreviações: `S` = `backend/src/Domain/Schedule/Actions/SearchBookingClients.php`, `O` = `backend/src/Domain/Orchestrator/CreateAppointment/Actions/SearchBookingClients.php`, `Q` = `.../CreateAppointment/Data/ClientSearchQueryData.php`, `D` = `backend/src/Domain/Schedule/Data/ClientSuggestionData.php`, `T` = `.../CreateAppointment/Tests/Feature/SearchBookingClientsTest.php`.

## Critérios de aceite

| AC | Res. | Teste que prova |
|---|---|---|
| AC21 | ✅ | `T:35` `test_finds_previous_clients_by_name_or_phone` (2 agendamentos com o mesmo WhatsApp viram 1 resultado `T:51`; busca por telefone formatado `(11) 92222` acha Bruno `T:52`; `q=a` 422 `T:53`; sem `q` 422 `T:54`); limite de 10 em `T:57` `test_returns_at_most_ten_distinct_clients` (12 clientes, 10 devolvidos) |
| AC22 | ✅ | `T:73` `test_search_follows_the_agenda_scope` (barbeiro sem a chave só vê `Cliente Barbeiro` `T:92`; barbeiro com `see_unit_agenda` vê 2 `T:93`; dona vê 2 `T:94`); regra reusada de `ResolveAgendaScope` + `scopeVisibleTo` (`BookingRequest.php:59-72`), sem regra nova |
| AC23 | ✅ | `T:97` `test_never_returns_other_tenants_or_unbooked_global_clients` (cliente de outra barbearia e `Client` global sem agendamento ficam de fora; só `Cliente Daqui` `T:111`) |
| AC24 | ✅ | `T:114` `test_wildcards_are_escaped` (`%%` sem resultado `T:129`, sem escape casaria tudo; `0%` e `0%_F` acham só `100%_Fiel` `T:130-131`; `A_` não casa `Ana` `T:132`) |
| AC25 | ✅ | `T:135` `test_suggestion_has_no_money_or_notes` (`assertExactJson` com só `name`, `whatsapp`, `email`, com `client_notes`, `price_in_cents` e `client_id` gravados na linha `T:139,146`) |
| AC15 (parte) | ✅ | `T:149` `test_requires_authentication` (401) |

Resultado: 6 ✅, 0 ❌.

## Achados

### CRITICAL
Nenhum.

### IMPORTANTE
Nenhum.

### MENOR

1. `S:74`, `S:80-81`. O ramo por telefone entra sempre que `q` tem ao menos 1 dígito. `q = "Ana 2"` ou `"a1"` vira `client_whatsapp LIKE '%2%'`/`'%1%'` em `OR` com o nome, e devolve até 10 clientes quaisquer do escopo cujo WhatsApp contém esse dígito (praticamente todos, já que os números começam com DDD). Não vaza nada fora do escopo (o `OR` está dentro do `where` agrupado, `S:78`, e `visibleTo` fica fora, `S:77`), mas a sugestão fica errada. O teste de curinga escolheu WhatsApps sem `0` (`T:118-119`) e por isso não pega isso. Deveria: só aplicar o filtro de telefone com 2 ou mais dígitos (mesmo mínimo do `Q:43`, AC21 "com 2 ou mais caracteres"), com caso em teste.
2. `S:59`, `S:84`. "O agendamento mais recente vence" por WhatsApp: se o último agendamento foi criado sem e-mail (D2 = B grava `''`), a sugestão sai sem e-mail mesmo havendo e-mail num agendamento anterior do mesmo WhatsApp. É exatamente o arranjo de `T:39-40` (e-mail só no primeiro), e o teste não faz asserção sobre o e-mail (`T:51`). O AC21 literal está atendido (o campo existe), mas a sugestão perde o e-mail, que liga ao `Client` global (spec seção 3, item 3). Deveria: escolher o e-mail não vazio mais recente (ou registrar a decisão) e cobrir no teste.
3. `D:118`. `email` declarado `?string`, mas a coluna é `NOT NULL default ''` (`database/migrations/2026_10_25_100000_create_clients_tables.php:58`) e `BookingRequestData.php:28` usa `string` com `''`. A API nunca devolve `null`; o contrato diz que pode. Deveria: `string $email` para o front da T6 tratar um único "vazio" (`''`). Regra: DTO como contrato (CLAUDE.md item 3).

## Verificações sem achado

- Privacidade 0004 / LGPD: escopo resolvido no servidor (`O:24` → `ResolveAgendaScope.php:25-45`), nunca por parâmetro HTTP (0004 linha 26). Barbeiro sem `staff` na unidade cai em `none()` → `1 = 0` (`BookingRequest.php:71`). Barbeiro com `see_unit_agenda` vê os clientes da unidade: é leitura, compatível com P4. Campos devolvidos: só nome, WhatsApp e e-mail (`S:88`, `D:116-118`), o mínimo do AC21; nem `client_id`, nem preço, nem notas, nem status, nem data.
- Isolamento por tenant: as duas consultas partem de `BookingRequest` (`BelongsToTenant`), a interna com `visibleTo` (`S:76-77`) e a externa só por ids da interna (`S:89`); a tabela global `clients` não é lida (nenhum import de `Domain\Client` em `S`/`O`), conforme spec seção 5 (linha 214). Provado em `T:97`.
- Escape do `LIKE`: `strtr` troca `!` antes de `%`/`_` (`S:73`) e `ESCAPE '!'` em `S:79` (portável SQLite/MySQL); o ramo de telefone só recebe dígitos (`S:74`), sem curinga possível. Valores vão por binding (`?`), a constante interpolada é fixa: sem injeção SQL.
- Validação de `q`: `Required, StringType, Min(2), Max(60)` (`Q:43`); `q` só de espaços vira `null` pelo `TrimStrings` e cai em `Required`. Erros pelo envelope 422 padrão do laravel-data.
- Status: não há filtro de status, então entram clientes de pedidos recusados/cancelados. A spec fala em "clientes anteriores da unidade" (AC21, seção 3 item 3) sem restringir status; compatível.
- Distinct e limite: `GROUP BY client_whatsapp` com `MAX(id)` (`S:84-85`), válido com `ONLY_FULL_GROUP_BY`; `LIMIT 10` (`S:65`, `S:91`).
- Desempenho (G7): uma consulta com subconsulta, sem laço por item (sem N+1); `QueryBudgetTest.php:200-218` prova contagem igual com 1 e 15 correspondências. `LIKE '%x%'` sem índice já é o risco R11 da spec (linha 244), aceito.
- Fronteiras: `S` importa só `Domain\Schedule` e Spatie; `O` (Orchestrator) importa `Orchestrator\StaffAgenda\Actions\ResolveAgendaScope` e `Domain\Schedule`, padrão já usado entre casos de uso do Orchestrator (`CreateAppointmentByStaff.php:15-19`) e permitido pelo `ArchitectureTest.php:29`. Arquitetura pedida pela spec (seção 5, linha 190) seguida. "Não tocar" respeitado: `clients`, `FindOrCreateClient`, `ResolveAgendaScope` e frontend fora do diff.
- Rota: `GET schedule/clients` no grupo `auth:api` + `tenant` (`Routes/api.php:8-10`); não é pública, então o throttle de rota pública não se aplica.
- Hygiene: código e comentários em inglês, sem texto de UI, sem segredo, sem migração, sem cache envolvido, testes AAA contra HTTP e banco reais (sem mock), nenhum teste existente editado; `QueryBudgetTest` só ganhou caso novo.

## Veredito: APROVADA

Todos os ACs provados por teste; escopo da 0004 aplicado no servidor, outro tenant e `clients` global de fora, curingas escapados, resposta mínima. Sem CRITICAL nem IMPORTANTE; 3 MENOR. O item 1 (1 dígito ativa a busca por telefone) e o item 2 (e-mail perdido) valem corrigir antes da T7, que vai usar a sugestão para preencher o formulário.

Contagem: CRITICAL 0, IMPORTANTE 0, MENOR 3.
