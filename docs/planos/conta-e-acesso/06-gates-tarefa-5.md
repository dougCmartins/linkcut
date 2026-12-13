# 0010 T5 — gates (rotina 13/12 08:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test` passed (linkcut-verificador) |
| G2 testes + arquitetura | ✅ | `vendor/bin/phpunit` completo: 592 testes, 2966 asserções, 0 falhas (+8 da `ChangeUserPasswordTest`); `ArchitectureTest` e `QueryBudgetTest` verdes sem edição. `php artisan test` imprime warnings de ambiente (sem `backend/.env`), por isso a contagem veio do phpunit |
| G3 front | n.a. | frontend intocado (`git status --short`) |
| G4 dependências | ✅ | sem dependência nova (`composer.json`/`composer.lock` sem diff); `composer audit --no-dev` 11 advisories pré-existentes |
| G5 ACs | ✅ | AC1-AC8 em `backend/src/Domain/Identity/Tests/Feature/ChangeUserPasswordTest.php` — `07-revisao-tarefa-5.md` |
| G6 isolamento | ✅ | usuário só de `auth('api')` (`ChangeUserPassword.php:32`), nenhum id do request; AC2 prova que o colega da mesma unidade não muda; limiter por `user_id` |
| G7 performance | n.a. | rota autenticada, não pública |
| G8 navegador | n.a. | sem tela (a tela é a T6) |
| G9 escopo | ✅ | só os 6 arquivos do recorte (Identity, `AppServiceProvider`) |
| G10 revisão independente | ✅ | `linkcut-revisor` (modelo padrão, tarefa de segurança), ciclo 0: APROVADA; 0 IMPORTANTE, 3 MENOR |

Ciclos de correção: 0. Commit: `abc69bb`.
D8 conferida: o cadastro da dona (`Orchestrator/Onboarding/Data/SignUpData.php:24`) e o aceite de convite (`AcceptStaffInviteData.php:18`) já usam 8 a 72; nada a alinhar.
Comportamento a levar para a T6: a troca revoga todas as sessões, inclusive o token da própria chamada, e devolve um par novo (`SessionData`); a tela precisa trocar access e refresh pelos da resposta.
MENOR abertos: 1 `ChangeUserPasswordTest.php:142-156` o teste do throttle passaria igual com chave por IP (falta caso com outro usuário no mesmo IP); 2 `ChangeUserPassword.php:39` o log `user_sessions_revoked` é gravado dentro da transação (registraria revogação desfeita num rollback); 3 `ChangeUserPassword.php:33-38` conferência da senha atual sem lock (duas trocas simultâneas com a senha certa passam; impacto baixo).
