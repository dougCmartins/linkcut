# 0010 T2 — gates (rotina 12/12 08:45)
| Gate | Resultado | Evidência |
|---|---|---|
| G1 estilo | ✅ | `vendor/bin/pint --test` passed no projeto todo (linkcut-verificador, 3 rodadas) |
| G2 testes + arquitetura | ✅ | `vendor/bin/phpunit` completo: 579 testes, 2859 asserções, 0 falhas (antes das correções: 574/2828). Rodado com `APP_LOCALE=pt_BR` e `APP_KEY` gerado no shell (sem `.env` na nuvem). `ArchitectureTest` e `QueryBudgetTest` sem edição de regra; `RemoveStaff` 14, `StaffMove` 36, `Loan` 24 OK |
| G3 front | n.a. | `git diff --stat origin/main -- frontend` vazio |
| G4 dependências | ✅ | sem dependência nova (`composer.json`/`lock` inalterados). `composer audit --no-dev` lista 11 advisories pré-existentes (laravel/framework 6, phpseclib 3, guzzle 1, lcobucci/jwt 1) |
| G5 ACs | ✅ | AC17-AC20, AC23, AC24, AC26, AC27 em `Team/Tests/Feature/RemoveStaffTest.php` — `07-revisao-tarefa-2.md` |
| G6 isolamento/segurança | ✅ | `test_remove_and_restore_are_tenant_scoped` (outra organização) e `test_remove_and_restore_do_not_reach_staff_of_another_unit_of_the_same_brand` (filial da mesma marca) |
| G7 performance | ✅ | `QueryBudgetTest::test_the_team_list_with_removed_staff_takes_the_same_queries_whatever_the_team_size` (1 × 5 fichas, 4 removidas); k6/Lighthouse n.a. (sem rota pública) — `06-gates-tarefa-2-g7.md` |
| G8 navegador | n.a. | sem tela (a tela da lixeira é a T4) |
| G9 escopo | ✅ | arquivos do recorte + `StaffPhotoUrls.php` (onde `PresentStaffList` remonta o `StaffData`) e `PlaceStaffInUnit.php`/`CloseLoan.php` (1 linha cada, correção do ciclo 2) |
| G10 revisão independente | ✅ | `linkcut-revisor` (modelo padrão: migração com dado existente), ciclo 2: APROVADA; 4 MENOR abertos |

Ciclos de correção: 2.
- Ciclo 0 → IMPORTANTE: remover ficha já inativa por movimento gravava `removed_at` (ia para "Removidos", contra o AC24). Corrigido: marca só na transição ativo→inativo, com teste.
- Ciclo 1 → IMPORTANTE: transferência e fim de empréstimo religavam ficha marcada como removida sem limpar a marca (`active=true` com `removed_at`). Corrigido em `PlaceStaffInUnit.php:22` e `CloseLoan.php:22`, com `test_move_back_to_a_removed_row_clears_the_removal_mark`.

MENOR abertos (sem ação nesta tarefa): 3 `down` da migration sem teste; 4 `RemoveStaffTest.php:75-90` conta `commission_entries` sem nenhuma linha criada; 6 `LinkStaffUser.php:22-26` (aceite de convite) religa ficha pendente sem limpar a marca — só alcançável chamando a API direto, a tela não mostra o interruptor para ficha pendente (`TeamView.vue:200-201`); 7 ramo do empréstimo (`CloseLoan.php:22`) sem teste próprio.
Escolhas do executor aceitas pela revisão: remover ficha já removida mantém o `removed_at` original; backfill com `COALESCE(updated_at, created_at, CURRENT_TIMESTAMP)`; backfill exclui fichas em `from_staff_id` e `to_staff_id` de `staff_moves`. Migração rodou só em SQLite; em MySQL não verificado.
