# Entregas (a mais nova em cima)

<!-- uma entrada por rodada fechada; modelo em .claude/skills/linkcut-orquestrador/references/registros.md -->

### 2026-12-06 — transferência e empréstimo (0003) — integração com a main (branch `claude/rotina-linkcut`)
- **Executor:** orquestrador (rotina). A 0003 já estava pronta e verde na PR #72 (`claude/charming-euler-dh3nfa`, execuções 1 a 6 da seção 7); faltava entrar na `main`. Merge feito na branch; o push da `main` foi recusado pelo ambiente e espera o dono.
- **ACs provados:** os da 0003, pelos testes `MoveStaffTest`, `LoanTest`, `MoveOptionsTest`, `EarningsAcrossUnitsTest`, `CommissionViewTest`, `StaffMovePrivacyTest`, `MoveStaff.test.ts`, `TeamView.test.ts`.
- **Conflitos resolvidos com a main:** redação de valores (lista por rota da `main` + "Comissão que ele vê"), exportação/exclusão da conta (versão da `main` + `team_moves`), nome `OrganizationUnitData` (o da `main` fica; o movimento usa `UnitOfOrganizationData`).
- **Gates:** G1 pint ✅ · G2 backend 370 testes ✅ (inclui `ArchitectureTest` e `QueryBudgetTest`, G7) · G3 typecheck ✅ · G4 vitest 484 ✅, build ✅, `composer audit` ✅ depois de subir o Laravel 12.72 → 12.75 (17 alertas novos) · G8 n.a. (nuvem; roteiro no relatório da rotina) · G5/G6/G10 n.a. por subagente: os `linkcut-*` não estavam carregados nesta sessão; revisão do próprio orquestrador nos arquivos em conflito.
- **Commit:** `8ec8058 Merge decision 0003 ...`
- **Dias:** estimado M 4 · real: integração em 1 disparo (o código já existia)
