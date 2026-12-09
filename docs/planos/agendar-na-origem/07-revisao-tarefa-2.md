# Revisão da T2 (agendar-na-origem) — G5, G6, G10

Veredito: **APROVADA COM RESSALVAS** (0 bloqueantes, 0 maiores, 3 menores). Base: diff não commitado + arquivo novo. Gates (pint, testes, arquitetura, QueryBudget) conforme saídas recebidas; não reexecutados por mim.

## ACs → evidência
| AC | Código | Teste | Status |
|---|---|---|---|
| AC1 extend com atendimento da origem até a nova data → 409 + lista, `ends_on` intacto | ManageLoan.php:47-49, :76-82; ListUpcomingStaffBookings.php:25 | LoanOriginGuardTest.php:41-53 (`test_extending_over_a_booking_of_the_origin_row_is_refused_with_the_list`) | ✅ |
| AC2 atendimento depois da nova data → 200 | ListUpcomingStaffBookings.php:25 (filtro `until`) | LoanOriginGuardTest.php:55-66 | ✅ |
| AC3 make-permanent com qualquer futuro → 409, segue ativo | ManageLoan.php:67-73 (`until = null`) | LoanOriginGuardTest.php:68-80 | ✅ |
| AC4 `end` segue permitido, atendimento mantido | `end` intocado, ManageLoan.php:54-57 | LoanOriginGuardTest.php:82-95 | ✅ |
| AC5 sem atendimento, definitivo OK | ManageLoan.php:70-72 | LoanOriginGuardTest.php:97-107 | ✅ |
| AC6 outra marca 404 / barbeiro 403, sem lista | `loan()` (ManageLoan.php:84-87, `owner()` e escopo por organização) roda antes do guard (:69-70, :43) | LoanOriginGuardTest.php:109-130 | ✅ |
| AC7 pint/arquitetura/suíte verdes | Team intocado; Orchestrator importa Schedule (permitido) | Saídas de G1/G2 recebidas (491 testes, 0 falhas; ArchitectureTest 2 passed) | ✅ |

Contagem: 7 ✅ / 0 ❌.

## Conferências pedidas
- Tenant: a consulta roda em `currentTenant->run($loan->from_tenant_id, ...)` (ManageLoan.php:78), padrão de ReturnFromLoan.php:42. O teste cria o atendimento no tenant da origem (ScheduleFixtures.php:124) e exige 409, então rodar no tenant errado falharia. A ficha usada é `from_staff_id`.
- Fronteiras: Team (ExtendLoan/MakeLoanPermanent) não foi tocado; os imports novos ficam em Orchestrator (ManageLoan.php:9-11).
- Sem `until` o comportamento é idêntico: `when($data->until !== null, ...)` (ListUpcomingStaffBookings.php:25), padrão `null` (StaffBookingsQueryData.php:12). Os chamadores MoveStaff.php:87 e ReturnFromLoan.php:42 não passam `until`.
- Q4: o guard só roda se a data for válida (ManageLoan.php:47). Essa condição repete ExtendLoan.php:18 com a lógica invertida, então data inválida cai em `LoanEndInvalidException` antes do 409. Não há teste que prove essa ordem (ver M1).
- Testes em AAA e em inglês. Sem texto de UI novo, sem segredo, sem migração.
- Consulta a mais por estender/definitivo, só em rota de dono. A justificativa de não ter entrada no QueryBudgetTest está no spec (03-tarefas.md:114).

## Achados
- **MENOR M1** — LoanOriginGuardTest.php (sem teste): a ordem de erros da Q4 (data inválida antes do 409) é comportamento deliberado em ManageLoan.php:46-47, mas nenhum teste a prova. Regra: teste que prova o comportamento (GUIA/CLAUDE.md regra 4). Sugestão: estender com data inválida (<= hoje ou <= fim atual) com atendimento da origem e esperar o erro de data.
- **MENOR M2** — LoanOriginGuardTest.php:41-66: falta o caso de borda `date == nova data` (inclusivo, ListUpcomingStaffBookings.php:25 `<=`). Um `<` por engano passaria nos testes atuais (28/10 e 05/11 estão longe de 30/10).
- **MENOR M3** — LoanOriginGuardTest.php:126-129: os 404/403 já vinham dos guards anteriores, então o teste não distingue antes/depois da mudança. Está de acordo com o AC ("como hoje"), mas só `assertJsonMissingPath('data.appointments')` prova que a lista não vaza. Aceitável; sem ação obrigatória.

Observação (não é achado): ManageLoan.php:47 repete a regra de validação de ExtendLoan.php:18 (duplicação intencional por causa da fronteira Team/Schedule e da Q4). Se uma das regras mudar, as duas precisam mudar juntas.
