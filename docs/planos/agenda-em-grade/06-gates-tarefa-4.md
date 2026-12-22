# Gates — 0007 T4 (`POST schedule/requests/{id}/cancel`)

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `cd backend && vendor/bin/pint --test` | ✅ | Saída do executor: `passed`. |
| G2 | `cd backend && php artisan test` | ✅ | Saída do executor: `OK (898 tests, 4483 assertions)`, com `ArchitectureTest` e `QueryBudgetTest`. O revisor não executou os testes (Bash restrito). |
| G3 | `npm run typecheck && npx vitest run && npm run build` | n.a. | Sem frontend (`03-tarefas.md:222`). |
| G4 | auditoria de dependência | n.a. | Nenhuma dependência nova: o diff não toca `composer.*` nem `package*.json`. |
| G5 | revisão de código independente | ✅ | `07-revisao-tarefa-4.md`: autorização por `AssertCanActOnBooking` (`CancelAppointmentByStaff.php:28`), 200 igual à rota irmã (`AppointmentSeriesController.php:20-23`), fronteiras com precedente (`RejectBooking.php:9`). Achados: 0 CRITICAL, 0 IMPORTANTE, 2 MENOR. |
| G6 | isolamento, privacidade, i18n | ✅ | Outra unidade e outra barbearia dão 404 (`CancelAppointmentTest.php:172-196`). `see_unit_agenda` não cancela o colega (`:239-254`). Barbeiro sem equipe na unidade dá 403 (`:256-276`). Sem texto de UI. |
| G7 | k6 / `QueryBudgetTest` | n.a. | Rota de escrita, não de lista, e nenhum código da rota pública foi tocado (`03-tarefas.md:222`). `QueryBudgetTest` verde no G2. |
| G8 | smoke de tela | n.a. | Sem tela. |
| G9 | `git diff --stat` + `ls` da pasta nova | ✅ | O diff mostra só `backend/routes/api.php` (+1) e `AgendaGridTest.php` (+24/-1). A pasta nova `B/Orchestrator/CancelAppointment/` tem só `Actions/CancelAppointmentByStaff.php`, `Controllers/CancelAppointmentController.php`, `Routes/api.php` e `Tests/Feature/CancelAppointmentTest.php`. O revisor não rodou `git status --short` (fora dos comandos permitidos); o G9 do executor diz "só os arquivos acima". |
| G10 | revisão da tarefa contra os ACs | ✅ APROVADA | 12/12 ACs com teste (`07-revisao-tarefa-4.md`). |
