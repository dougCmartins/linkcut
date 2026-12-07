# 07 — Revisão independente, tarefa 3 (privacidade-agenda-barbeiro, decisão 0004)

Recorte: `git diff` não commitado na branch `claude/rotina-linkcut` (HEAD `d3a9b65`, T4 já na branch). Só muda `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php` (+59 linhas: 5 imports em `:11-14` e `:18`, dois testes em `:249-301`). `git diff main...HEAD --stat` vazio para esse arquivo. Plano: `03-tarefas.md:160-187`.
O revisor não rodou os testes (o Bash só permite leitura). As evidências de execução vêm das saídas dos gates recebidas: pint ✅; StaffAgendaTest 12 testes, 48 assertions, 0 falhas; ArchitectureTest e TeamStaffTest sem falhas; suíte com 412 testes, 2077 assertions e 0 falhas (os risky vêm do `backend/.env` ausente na nuvem).

## ACs

Caminho base: `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php`.

| AC | Status | Prova | AAA |
|---|---|---|---|
| AC6 | ✅ | `StaffAgendaTest › test_the_key_never_opens_another_unit_or_tenant` (:249-277). O barbeiro tem `see_unit_agenda = true` (:253). Há uma 2ª unidade da mesma organização (`Tenant::factory` com `organization_id` da dona, :256; settings e staff da dona da filial, :257-259) e outra barbearia (`barbershop('navalha')`, :260). Cada uma tem um pendente, um confirmado futuro e um confirmado de hoje (:261-265). As duas rotas (`/requests` pending e confirmed, `/today`, :269-271) devolvem só os bookings do barbeiro (:274-276) | sim |
| AC10 | ✅ | `StaffAgendaTest › test_turning_the_key_on_and_off_changes_the_next_response` (:279-301). O barbeiro começa sem a chave (:283). A dona liga a chave por `PATCH /api/team/staff/{id}/permissions` (:290), e a resposta seguinte inclui o pendente da dona (:299). Ela desliga (:294), e a resposta seguinte volta a só o dele (:300). Os perfis são alternados com `forgetGuards` (`actingAsOwner`, `ScheduleFixtures.php:101-105`; `actingAsUser`, `StaffAgendaTest.php:34-38`) | sim (ver M3) |

Total: 2 ✅ / 0 ❌.

## O teste falharia se o filtro sumisse?

- **Tenant (AC6):** com a chave ligada, o resolvedor devolve `wholeUnit()` (`ResolveAgendaScope.php:42-43`), sem filtro de staff. Nesse caso, o único filtro que separa unidades é o `TenantScope` (`Tenant/Models/Concerns/TenantScope.php:19`, aplicado por `BelongsToTenant.php:24`), com o tenant que `ResolveTenant.php:43-53` resolve a partir do `users.tenant_id` do barbeiro. Os 6 bookings estrangeiros (:261-265) caem nas mesmas datas e janelas das duas rotas: o pendente em 20/10, o confirmado em 21/10 e o confirmado em 19/10 às 14:00, depois do "agora" congelado às 08:00 (`ScheduleFixtures.php:44-47`). Sem o escopo de tenant, eles apareceriam e os `assertSame` de :274-276 falhariam. A organização da filial é mesmo a da dona: `UserFactory.php:21` deriva `organization_id` do tenant, e `:256` reutiliza esse valor.
- **Chave (AC10):** se a gravação do PATCH não chegasse à leitura (cache, relação velha), `$withKey` (:299) ou `$withoutKey` (:300) falhariam. `FindStaffByUser`, `FindStaffPermissionsForUser` e `UpdateStaffPermissions` não usam cache (grep de `cache` sem resultado), então não há invalidação a revisar.

## Revisão do diff

- Escopo: só o arquivo de teste permitido (`03-tarefas.md:172`). Nenhum código de produção, `Domain/Team/**`, `ArchitectureTest.php`, front ou migration aparece no `git status`. `ScheduleFixtures.php` também ficou intocado.
- Fronteira: os novos imports (`Settings\Actions\CreateDefaultSettings`, `Team\Actions\CreateOwnerStaff`, `Tenant\Models\Tenant`, :11-18) estão num teste de Orchestrator, que pode depender de qualquer domínio. ArchitectureTest passou.
- Inglês: nomes de métodos, variáveis e closures em inglês (:249-301). Os slugs `filial` e `navalha` são dados de fixture, como o `rafael` de `ScheduleFixtures.php:49`.
- Sem endpoint novo: throttle, i18n, envelope, N+1, migração e segredo não se aplicam. Não há segredo no diff.
- A criação da filial (:256-259) repete o miolo de `barbershop()` (`ScheduleFixtures.php:49-66`) sem `Organization::update(owner_user_id)`. O plano permitia um helper em `ScheduleFixtures` (`03-tarefas.md:173`), mas a cópia inline tem 4 linhas e é aceitável. Não é achado.

## Achados

CRITICAL: nenhum.

IMPORTANTE: nenhum.

MENOR
- **M1** `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php:254-255`: na unidade do barbeiro, só existem bookings dele. Por isso, este teste sozinho não mostra que a chave está ativa. Se a chave fosse ignorada (`ofStaff`), o filtro por `staff_id` também esconderia os estrangeiros, e o teste passaria sem exercitar o `TenantScope`. Hoje isso fica coberto por `test_barber_with_the_key_gets_the_whole_unit_requests` (:108) e `..._today_agenda` (:128). O correto, para o teste se provar sozinho (CLAUDE.md regra 4; item "teste que não prova nada"), é acrescentar um booking da dona da mesma unidade e exigir que ele apareça. Não bloqueia.
- **M2** `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php:269-271`: o teste não envia `X-Unit: <filial>`. Esse é o caminho que um barbeiro usaria para tentar abrir a outra unidade. A proteção é do middleware compartilhado (`ResolveTenant.php:43-45` lança `UnitForbiddenException`) e já tem teste em outra rota (`StaffInvite/Tests/Feature/TeamStaffTest.php:183-186`, 403). O AC6 literal não pede o header. Uma chamada com `X-Unit` às rotas da agenda, exigindo 403, fecharia o caso ponta a ponta. Não bloqueia.
- **M3** `backend/src/Domain/Orchestrator/StaffAgenda/Tests/Feature/StaffAgendaTest.php:290,294`: há `->assertOk()` dentro do bloco `// Act` (CLAUDE.md regra 4, AAA). É uma pré-condição razoável, porque sem ela uma falha do PATCH apareceria como lista errada. O mais limpo é guardar as respostas e verificar `assertOk()` no `// Assert`. Não bloqueia.

## Veredito

- **G5 (ACs cobertos):** ✅, 2/2 (AC6, AC10).
- **G6 (isolamento tenant/unidade):** ✅. Com a chave ligada, bookings de outra unidade da mesma organização e de outra barbearia ficam fora das duas rotas, e o teste falharia sem o `TenantScope`. A ressalva de M1 não bloqueia, porque a chave é provada em `:108` e `:128`.
- **G10 (padrão do projeto):** APROVADA. Só teste, em inglês, AAA (M3 é menor), dentro dos arquivos permitidos.

Achados: CRITICAL 0, IMPORTANTE 0, MENOR 3 (M1, M2, M3).

**Veredito: APROVADA**
