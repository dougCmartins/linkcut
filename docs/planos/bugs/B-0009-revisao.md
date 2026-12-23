# B-0009: revisão independente (G5, G6, G10)

Escopo: diff não commitado dos 7 arquivos da tarefa, sobre `688989d`.
Limite: o revisor não roda testes. As saídas de G1 a G4 foram recebidas do orquestrador; o "falha sem a correção" do AC5 foi conferido por leitura.

## Critérios de aceite

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | Barbeiro de filial em navegador limpo usa a própria unidade; nenhuma chamada com `X-Unit` de outra | ✅ | `organization.store.test.ts › a branch barber in a clean browser works on their own unit` (confere os headers enviados); `CreateUnitTest.php › test_show_organization_lists_only_the_own_unit_to_a_barber` |
| 2 | Unidade inválida gravada é descartada e a tela volta sem sair da conta, inclusive com 403 em `/organization` | ✅ | `organization.store.test.ts › discards a stored unit that is no longer the barber's, even when /organization refuses it`, `› recovers every call sent at the same time with the old unit`, `› follows a barber moved to another unit while the panel is open`, `› an invite accepted in a browser with another session's unit opens the panel on the barber's unit`. Ressalva no achado 1 |
| 3 | A dona escolhe e mantém qualquer unidade entre recargas | ✅ | `organization.store.test.ts › the owner starts on the main unit and keeps the chosen branch between page loads`; `CreateUnitTest.php › test_show_organization_lists_units` |
| 4 | Backend segue recusando com 403 | ✅ | `ResolveTenant.php` fora do diff; `CreateUnitTest.php › test_show_organization_lists_only_the_own_unit_to_a_barber` (`$onMain`); `MoveStaffTest.php:61-65`; `ResolveTenantTest.php › test_a_unit_from_another_organization_is_forbidden` |
| 5 | Testes novos falham sem a correção, em AAA | ✅ | Por leitura: sem o filtro, a API devolve 2 unidades; sem o front, a ativa vira a matriz ou o 403 não é repetido. Dois testes novos passam também sem a correção e são guardas de regressão: `client.test.ts › never repeats a write...` e o da dona |

Contagem: 5 ✅ / 0 ❌.

## Pontos conferidos sem achado

- **Isolamento:** `ShowOrganization.php:29-30` mantém o filtro por `organization_id` e soma o da unidade do barbeiro. `Orchestrator` pode importar `Identity`.
- **Repetição (`client.ts:113-124`):** só GET, só com `UNIT_FORBIDDEN` e unidade enviada, uma vez, sem laço. Após o refresh de 401 pode haver mais uma, também limitada.
- **Dona com id inválido gravado:** o middleware dá 403, o id é descartado, a leitura repete sem header e ela cai na matriz, que fica gravada. Escrita recusada não é repetida.
- **Consumidores de `/organization`:** transferência (`TeamView.vue:45`, `:206`), `UnitsCard.vue:23` e "Nova filial" são só da dona. O seletor some para o barbeiro (`UnitSelector.vue:55`), coerente com ter uma só unidade.
- **Configurações da unidade antiga:** o barbeiro não as grava na nova; as escritas de `Settings` exigem dona (`AssertOwner`).
- Sem migração, rota pública, N+1, texto solto ou segredo no diff.

## Achados

1. **MENOR** `frontend/src/Domain/Tenant/organization.store.ts:54-59`
   - Está: `discardUnit` troca a unidade e recarrega só a organização. `settings`, `tenant`, `team` e a grade da agenda continuam com os dados da unidade antiga se já estavam carregados.
   - Efeito: barbeiro transferido com o painel aberto vê serviços e equipe antigos em `AppointmentNewView.vue:145` até recarregar a página. Recarregar resolve; não precisa sair da conta.
   - Deveria: limpar e recarregar essas stores, como `selectUnit` faz em `:104-114`.
2. **MENOR** `frontend/src/Domain/Tenant/__tests__/organization.store.test.ts:161`
   - Está: nenhum teste cobre a dona com id inválido gravado; só o barbeiro.
   - Deveria: um caso com `linkcut.active-unit` = 99 e papel `owner`, terminando na matriz (gate G6).
3. **MENOR** `frontend/src/composables/useApiErrors.ts:5-66`
   - Está: `UNIT_FORBIDDEN` entrou em `apiErrorCode.ts:23`, mas não no mapa de mensagens. Uma escrita recusada mostra o erro genérico, e a unidade só é descartada na próxima leitura.
   - Deveria: mensagem própria no i18n, orientando a recarregar (o front traduz `code` pelo i18n, `base-linkcut.md`).
4. **MENOR** `frontend/src/Domain/Tenant/__tests__/UnitSelector.test.ts:162` e `:176`
   - Está: os testes de barbeiro usam duas unidades, resposta que a API não dá mais a esse papel.
   - Deveria: um caso com só a unidade do barbeiro, conferindo que o seletor não aparece.

Total: 0 CRITICAL, 0 IMPORTANTE, 4 MENOR.

## Observação sobre os gates

G8 veio como `n.a.` sem motivo. O bug é de tela; os ACs têm prova por teste de store e rota, mas `gates.md` pede o motivo registrado ou o smoke com `barbeiro@cortefino.app`.

## Veredito

**APROVADA**. Nenhum achado bloqueia; o 1 é o que mais vale corrigir junto.
