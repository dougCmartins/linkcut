# Gates da tarefa 0010 T9 — Dono da conta: pedido, consulta e cancelamento (commit 6235921)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passed (`linkcut-verificador`, 2 rodadas) |
| G2 testes backend | ✅ | `--filter=OwnershipTransfer` 15 testes, 108 assertions, 0 falhas; `php artisan test` completo 0 falhas (3139 assertions); `ArchitectureTest` verde. Warnings = `file_get_contents(.env)` do ambiente sem `.env` |
| G3 frontend | ✅ | só `pt-BR.ts` (3 chaves): typecheck sem erros, vitest 562 testes 0 falhas, build ok |
| G4 dependências | ✅ | sem dependência nova; `npm audit` com os 5 pré-existentes (vue-i18n/@intlify); `composer audit --no-dev` acusa advisories pré-existentes (2 high em phpseclib via passport/socialite e medium/low de laravel/framework, lcobucci/jwt, livewire, guzzle) |
| G5 ACs | ✅ | AC28-AC32, AC41, AC43, AC44 e o cancelar do AC38 em `RequestOwnershipTransferTest.php` (`07-revisao-tarefa-9.md`) |
| G6 contrato/fronteiras/isolamento | ✅ | tudo pela `organization_id` do logado; candidatos e e-mail só da própria organização; sem escrita em Tenant/Identity |
| G7 performance | ✅ | GET de candidatos: 5 queries com 1 e com 5 candidatos (`QueryBudgetTest.php:157-173`; `06-gates-tarefa-9-g7.md`); k6/Lighthouse n.a. (rota autenticada) |
| G8 smoke | n.a. | sem tela (a tela é a T11) |
| G9 escopo | ✅ | `Orchestrator/OwnershipTransfer/**`, migration, `lang/pt_BR/ownership_mail.php`, `routes/api.php` (1 linha), caso novo no `QueryBudgetTest`, `pt-BR.ts` (3 chaves) |
| G10 revisão | ✅ | ciclo 0 APROVADA: 0 IMPORTANTE, 6 MENOR; 1 (throttle `password-change` no pedido), 2 (cancelar só `pending`) e 3 (teste de expiração na leitura) corrigidos, +2 testes |

## Escolha do pedido único
Coluna `pending_organization_id` nula e UNIQUE: guarda a organização enquanto `pending`, vira NULL ao cancelar/expirar (e, na T10, ao aceitar/recusar). Atômica em MySQL e SQLite; corrida vira 409. A T10 deve zerá-la e usar `lockForUpdate` no aceite.

## MENOR abertos (da revisão)
4. `Notification::fake` não prova `ShouldQueue` nem o `toMail` renderizado.
5. As 3 chaves `errors.api.ownershipTransfer*` não têm o código em `types/apiErrorCode.ts` nem em `useApiErrors.ts` (fica para a T11); o texto de `ownerRequired` fala em "gerenciar a equipe" e agora também aparece na troca de dono.
6. O GET faz UPDATE para expirar (a spec permite, sem job).
Nota para a T10: o 404 do AC38 ("o alvo não aceita mais") só pode ser provado com a rota `accept` real.
