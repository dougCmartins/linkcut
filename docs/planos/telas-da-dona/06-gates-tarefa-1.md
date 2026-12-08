# Gates — 0008 T1 (Settings e onboarding só da dona) · 08/12/2026, rotina 08:45

| Gate | Resultado | Evidência |
|---|---|---|
| G1 pint | ✅ | `vendor/bin/pint --test` exit 0 (linkcut-verificador, 2 rodadas) |
| G2 testes PHP | ✅ | suíte completa `php artisan test`: 0 failures, 0 errors, 2122 assertions; warnings = `file_get_contents` do Passport (nuvem sem chaves/.env), pré-existentes. ArchitectureTest e QueryBudgetTest verdes |
| G3 front | n.a. | frontend intocado |
| G4 dependências | n.a. | nenhuma dependência nova |
| G5 ACs | ✅ | AC1-AC7 com teste (`07-revisao-tarefa-1.md`); 1 ciclo de correção (AC7 sem teste, status exato, snapshot, AC5 = 201) |
| G6 isolamento/segurança | ✅ | `AssertOwner::handle()` como primeira instrução nas 6 Actions; 403 `OWNER_REQUIRED` no envelope padrão |
| G7 performance | n.a. | sem consulta nova (checa o usuário em sessão) |
| G8 smoke | n.a. | sem tela; roteiro na T4 (`00-status.md`) |
| G9 escopo | ✅ | `git status` só com os arquivos da T1 |
| G10 revisão independente | ✅ | linkcut-revisor (modelo padrão: controle de acesso), APROVADA na 2ª rodada |
