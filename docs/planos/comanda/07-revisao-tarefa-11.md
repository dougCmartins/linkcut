# Revisão independente: 0012 T11 (`Sales`: cortesia, desconto, valor e gorjeta)

Data: 31/12. Gates G5, G6 e G10, em contexto novo: sem participação na implementação, sem ler o relatório de quem
implementou nem a opinião de ninguém. Base: `03-tarefas.md` (T11, `:354-369`), `02-spec.md` (AC35 a AC39, `:86-90`;
Data e Actions da seção 5, `:104-128`), `CLAUDE.md`, `.cursor/rules/`, `base-linkcut.md`, seção 1 da skill
`arquiteto-software`, ADR `docs/adr/0004-comanda-dominio-sales.md`. Diff revisado: a mudança **não commitada** sobre o
HEAD `1da7ac2` (4 editados + 6 novos não rastreados).

`B/` = `backend/src/Domain/`.

## Veredito: **CORRIGIR**

BLOQUEANTE 0 · IMPORTANTE 1 · MENOR 5.

O comportamento do dinheiro está certo e bem provado: a soma das cotas é exata em todos os caminhos que consegui
construir, nada usa ponto flutuante, a receita nunca diverge dos itens em 1 centavo e os dois estados anteriores que a
tarefa mandava preservar continuam de pé. O que falta é um gate: **não existe teste que tente mexer no item ou no
desconto de outra barbearia** pelas Actions novas — e justamente a escrita nova do rateio (`upsert`) é o único ponto
do módulo em que o `TenantScope` **não** se aplica. Pela régua do G6 (`gates.md:20`, "❌ até ter o teste") e por
`base-linkcut.md:15` ("Toda leitura por tenant exige teste de isolamento"), isso é `❌`. A correção é um teste, não
uma mudança de produção.

| Gate | Resultado | Motivo |
|---|---|---|
| G5 | ✅ | Os 10 testes exigidos existem com o nome pedido, em AAA, e todos cairiam se a linha de produção que guardam fosse desfeita (raciocínio de mutação caso a caso na seção G5) |
| G6 | ❌ | Nenhum teste tenta alterar item/desconto de outro tenant pelas Actions novas; `TabIsolationTest` e `TabModelTenantTest` não foram estendidos e não cobrem `ChangeTabItem`, `ApplyTabDiscount` nem o `upsert` do rateio (achado I1). Fronteiras, i18n e mensagens em inglês: ✅ |
| G10 | ✅ com ressalvas | Só os 10 arquivos autorizados; `Finance/*`, `Orchestrator/*`, `frontend/` e migrations intocados; nenhum teste existente editado ou afrouxado; código e comentários em inglês; padrão Action+Data respeitado. Ressalvas: M1 a M5 |

**O que rodei:** nada que escreva ou mute. Esta execução é somente leitura (sem `php artisan test`, sem mutação de
código); uso as saídas dos gates já rodados (G1 ✅; G2 ✅ 1248 testes / 6734 asserções com `ArchitectureTest` e
`QueryBudgetTest` verdes; G3, G4, G7, G8, G9 conforme recebidos). Toda afirmação abaixo vem da leitura do código, com
`arquivo:linha`. Onde não dá para afirmar sem rodar, escrevo "não verificado".

**Escopo conferido:** `git status --porcelain` lista exatamente `B/Sales/Actions/SealTab.php`, `UnsealTab.php`,
`B/Sales/Data/TabClosingData.php`, `B/Sales/Support/TabTotals.php` (modificados) e `Actions/ApplyTabDiscount.php`,
`Actions/ChangeTabItem.php`, `Data/ApplyTabDiscountData.php`, `Data/ChangeTabItemData.php`,
`Exceptions/InvalidDiscountException.php`, `Tests/Feature/TabItemPricingTest.php` (novos). `git diff` em arquivos de
teste existentes: **vazio** — nenhuma asserção removida, trocada ou enfraquecida; fixtures de `CompleteParityTest`
intocadas (o arquivo não aparece no `status` nem no `diff`).

## G5 — ACs, um a um

Todos em `B/Sales/Tests/Feature/TabItemPricingTest.php`.

| AC | Teste que prova (`arquivo › método`) | O que prova (observável) | |
|---|---|---|---|
| **AC35** — cortesia zera o cobrado e mantém o preço de catálogo | `TabItemPricingTest.php:36` › `test_courtesy_zeroes_charge_and_keeps_list_price` | `charged = 0`, `discount_in_cents = 5000` (o valor tirado, como manda a precisão da tarefa), `list_price = 5000` intacto, subtotal e total 0. Os itens vêm de uma releitura do banco (`ChangeTabItem.php:38`), então a asserção prova a **gravação**, não só o objeto em memória | ✅ |
| **AC35** — desfazer a cortesia devolve o cobrado | `:64` › `test_undoing_courtesy_restores_the_charge` | Depois de `is_courtesy: false`: `charged` volta a 5000, `discount` a 0, subtotal 5000. Sem a linha `ChangeTabItem.php:79-81` o cobrado ficaria em 0 e as três asserções cairiam | ✅ |
| **AC36** — desconto do item reduz o cobrado e a base da comissão | `:91` › `test_item_discount_reduces_charge_and_commission_base` | Item de 5000 com desconto 1200: `charged = 3800`, `discount = 1200`, catálogo 5000; e o que `Sales` entrega ao `Finance`/Orchestrator: `service_lines[0].charged_in_cents = 3800` e `revenue_in_cents = 3800`. A base da comissão em si é da T12; aqui prova-se o insumo (`TabClosingData.php:12-14` define base = `charged − share`) | ✅ |
| **AC36** — desconto acima do valor do item: 422 `INVALID_DISCOUNT` | `:120` › `test_item_discount_above_the_item_is_refused` | 5001 sobre item de 5000 lança `InvalidDiscountException` com `INVALID_DISCOUNT` e 422 (código **e** status conferidos), e logo depois 5000 (o limite exato) é aceito — prova que a fronteira é `>` e não `>=` | ✅ |
| **AC37** — valor editável fixa o cobrado e zera o desconto do item | `:155` › `test_edit_value_sets_charge_and_clears_discount` | Item com desconto 1000 recebe valor 7000: `charged = 7000`, `discount = 0`, `is_courtesy = false`, catálogo 5000 (não vira o novo valor), subtotal 7000. Sem o `'discount_in_cents' => 0` de `ChangeTabItem.php:63` a segunda asserção cairia | ✅ |
| **AC38** — rateio entre serviço e produto com soma exata, gravado ao selar | `:183` › `test_tab_discount_split_sums_exactly` | 1000 + 2000 + 3000 + gorjeta 500, desconto 1000: cotas `[167, 333, 500, 0]` **na resposta do fechamento e relidas do banco** (`:199-200`), soma 1000, gorjeta com 0, subtotal 6000, receita 5000, total 5500. Cai por três vias se a implementação regredir: sem `writeShares` (`SealTab.php:144`) o `$stored` vira `[0,0,0,0]`; sem passar `$items` ao `seal` (`:46`) as cotas da resposta somem; com maior resto errado o 167 vira 166 | ✅ |
| **AC38** — porcentagem inteira com arredondamento meio para cima | `:260` › `test_percent_discount_rounds_half_up` | Subtotal 1010, 15% = 151,5 → `discount = 152` e total 858. Com `intdiv($subtotal * $percent, 100)` (sem o `+ 50` de `ApplyTabDiscount.php:65`) daria 151 e o teste cairia. Matemática inteira pura, sem `round()` nem float | ✅ |
| **AC38** — maior que o subtotal: 422 `INVALID_DISCOUNT` | `:282` › `test_discount_above_subtotal_is_refused` | Serviço 5000 **+ gorjeta 1000**: 5001 é recusado (código e status conferidos) e 5000 é aceito. Prova de quebra a regra do AC39 no teto do desconto: se a gorjeta entrasse no subtotal, 5001 passaria e o `fail()` da linha 296 dispararia | ✅ |
| **AC39** — gorjeta fora do subtotal; total = receita + gorjeta | `:310` › `test_tip_stays_out_of_subtotal_and_adds_to_total` | Serviço 5000 + gorjeta 700 − desconto 500: subtotal 5000, `tip_in_cents = 700`, `revenue_in_cents = 4500`, `total = 5200` (= 4500 + 700), e `service_lines` com **1** linha (a gorjeta não vira linha de serviço, logo não vira comissão) | ✅ |
| **Comanda fechada recusa as duas Actions com `TAB_CLOSED`** | `:334` › `test_closed_tab_refuses_pricing_changes` | Depois do `SealTab`, `ChangeTabItem` e `ApplyTabDiscount` lançam `TabClosedException` com `TAB_CLOSED` e 409. Sem as guardas (`ChangeTabItem.php:29-31`, `ApplyTabDiscount.php:28-30`) os dois `fail()` disparariam | ✅ |
| **(extra, da precisão)** desselar zera o rateio | `:216` › `test_unsealing_clears_the_discount_split` | Depois de selar com desconto 900 e reabrir, as cotas são `[0, 0]`. Sem `UnsealTab.php:27-28` ficariam `[300, 600]` e o teste cairia. É a linha que sustenta o invariante do rateio (ver "Dinheiro em centavos", ponto 4) | ✅ |

**Contagem: 6 ACs ✅ / 0 ❌** (AC35, AC36, AC37, AC38, AC39 e a recusa `TAB_CLOSED`), mais 1 requisito de gate `❌`
(isolamento do G6, achado I1).

### Tentativas de derrubar os testes novos (desconfiança do G5)

Raciocínio de mutação, sem editar a árvore (a instrução desta revisão proíbe mexer em código):

- Tirar `writeShares` (`SealTab.php:47`): cai `test_tab_discount_split_sums_exactly` na asserção do `$stored`.
- Tirar o `+ 50` do arredondamento (`ApplyTabDiscount.php:65`): cai `test_percent_discount_rounds_half_up` (151 ≠ 152).
- Trocar `>` por `>=` em `ApplyTabDiscount.php:41` ou em `ChangeTabItem.php:67`: cai na segunda metade dos dois testes
  de recusa, que aceitam o valor exatamente igual ao limite.
- Tirar o `'discount_in_cents' => $value` da cortesia (`ChangeTabItem.php:75`): cai a asserção dos 5000 em
  `test_courtesy_zeroes_charge_and_keeps_list_price`.
- Fazer a gorjeta entrar no subtotal (`TabTotals.php:27-31`): cai em quatro testes (recusa acima do subtotal, gorjeta
  fora do subtotal, rateio exato e o total do AC39).
- Dar cota à gorjeta (tirar o `continue` de `TabTotals.php:59-61`): cai `test_tab_discount_split_sums_exactly` (a
  quarta cota deixaria de ser 0).
- Tirar `UnsealTab.php:27-28`: cai `test_unsealing_clears_the_discount_split`.
- Gravar o rateio com um `update` por linha em vez de um statement: cai
  `test_the_discount_split_costs_the_same_for_five_or_twenty_items` (`:241`).
- **Nenhuma asserção frouxa:** não há `assertStringContainsString`, regex, `assertTrue(count > 0)` nem teto no lugar
  de igualdade; tudo é `assertSame` com valor exato. As duas únicas asserções "sem risco" são apontadas em M5.

## G6 — isolamento, fronteiras e segurança

### Isolamento por tenant: ❌ (achado I1)

- **No código, a leitura está certa.** `ChangeTabItem.php:28` e `ApplyTabDiscount.php:27` buscam a comanda por
  `Tab::query()->find()`, que leva o `TenantScope` global do `BelongsToTenant`
  (`B/Sales/Models/Tab.php`, trait em `B/Tenant/Models/Concerns/BelongsToTenant.php:24`), e o escopo falha fechado
  (`TenantScope.php:19` chama `CurrentTenant::id()`, que lança sem tenant, `CurrentTenant.php:40-43`). Item de outra
  barbearia → `TabNotFoundException` (404) no `find`, ou `TabItemNotFoundException` (404) no
  `ChangeTabItem.php:33-34`, que ainda prende o item ao `tab_id`. Nada filtra tenant na unha nessas Actions
  (`grep tenant_id` em `B/Sales/Actions/`: só `SealTab.php:126` e o `ListCashPaymentsBySession.php:24` pré-existente).
- **Mas não há teste que tente.** `TabItemPricingTest` tem um tenant só em todos os casos; `TabIsolationTest.php:30`
  cobre `FindTab`, `DeleteTabItem` e `DeleteTabPayment` (não as Actions novas) e `TabModelTenantTest.php:22` cobre só
  **leitura** por Model. Nenhum dos dois foi tocado nesta tarefa. O plano pede explicitamente
  "G6 (isolamento: item de outro tenant, 404)" (`03-tarefas.md:369`).
- **Agravante:** a escrita nova do rateio é a única do módulo que **não** passa pelo `TenantScope` (ver abaixo), então
  é a que mais precisa de rede de teste.

### A gravação em lote do rateio (pergunta explícita desta revisão)

`SealTab.php:144`: `TabItem::query()->upsert($rows, uniqueBy: ['id'], update: ['tab_discount_share_in_cents'])`.

1. **Pode inserir?** Pode. `upsert` é um `INSERT` com cláusula de conflito; se a linha de `tab_items` não existisse
   mais (apagada entre a leitura e a gravação), ela seria **recriada** com o `id` original. O payload é a linha
   inteira (`SealTab.php:124-138`), então todas as colunas `NOT NULL` da migration vão preenchidas — `tenant_id`,
   `tab_id`, `kind`, `name`, `list_price_in_cents`, `charged_in_cents`
   (`2026_12_07_100000_create_sales_tables.php:34-48`) — e `created_at`/`updated_at` são acrescentados pelo próprio
   Eloquent (`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Builder.php:1299-1303`,
   `addTimestampsToUpsertValues` + `addUpdatedAtToUpsertColumns`). O `tenant_id` vai correto porque vem de
   `CurrentTenant::id()` (`SealTab.php:118`), o helper do kernel, e não de um `where` manual. Ou seja: a ressurreição
   seria consistente com os totais que acabaram de ser gravados na comanda, não uma linha quebrada.
   Na prática o caminho é inalcançável quando quem fecha é o Orchestrator, porque as linhas foram lidas sob
   `lockForUpdate` na mesma transação (`FindTab.php:27-32` com `$lockLines`); fora de transação (como nos testes) é
   teoricamente possível. Registro como M3, não como defeito.
2. **Efeito colateral real:** o `upsert` **ignora o `TenantScope`** (o escopo vira um `where`, e `where` não existe em
   `INSERT`) e também o guarda `updating` do `BelongsToTenant` (`:40-47`), que só roda em Model carregado. O alvo é
   escolhido apenas pelo `id`. Hoje os ids vêm de uma leitura já escopada por tenant, então não há vazamento; é por
   isso que o teste de isolamento do I1 importa: ele é a única coisa que impediria uma regressão futura aqui.
3. **SQLite (testes) × MySQL (produção): mesmo comportamento, por sorte da tabela.** SQLite compila
   `... on conflict ("id") do update set "tab_discount_share_in_cents" = "excluded"."tab_discount_share_in_cents"`
   (`SQLiteGrammar.php:337-349`) — conflito **só** na coluna apontada. MySQL compila
   `... on duplicate key update \`tab_discount_share_in_cents\` = values(...)` (`MySqlGrammar.php:412-432`) e
   **ignora o `uniqueBy`**: o conflito vale para **qualquer** índice único da tabela. Como `tab_items` tem um único
   índice único — a chave primária (`id`); `tab_id` é só índice comum, `:50` — os dois bancos resolvem pelo mesmo
   critério e o resultado é idêntico. Se um dia a tabela ganhar outro índice único, MySQL e SQLite divergem: vale a
   pena deixar isso dito no comentário (M4).

### Fronteiras de domínio: ✅

- `grep "Finance|Orchestrator"` nos 10 arquivos: a única ocorrência é a palavra no docblock de
  `TabClosingData.php:10` ("Snapshot SealTab hands to Finance / Orchestrator"), não um `use`. `Sales` importa só
  `Sales` e `Tenant` (o `use Domain\Tenant\Context\CurrentTenant` de `SealTab.php:18` é núcleo compartilhado, liberado
  por `base-linkcut.md:14-15` e pela seção 1 da skill `arquiteto-software`, item 2).
- **O que o `ArchitectureTest` cobre de fato:** só `^use Domain\X\` em arquivos não-teste sob `src/Domain`
  (`backend/tests/Feature/ArchitectureTest.php:69-80`). Não pegaria nome totalmente qualificado inline
  (`\Domain\Finance\...`), string em `app('Domain\...')` nem acesso por tabela. Conferi à mão: nada disso existe nos
  10 arquivos (o único `app(...)` do diff está no teste, e só com classes de `Sales`/`Tenant`).
- O consumidor das linhas de serviço continua desacoplado: `RecordTabLedger.php:78-81` remonta a linha com as duas
  chaves de que o `Finance` precisa, então as duas chaves novas (`tab_discount_share_in_cents`, `is_courtesy`) não
  vazam para o `Finance` nem quebram `RecordCommissionData` (`B/Finance/Data/RecordCommissionData.php:10`).

### Texto, i18n e envelope: ✅

- Tarefa só de backend; nenhum `.vue`, nenhuma chave de i18n, nenhum texto de UI novo. Nenhum `__()` novo.
- Mensagens de exceção em inglês: "Discount or value is out of range." (`InvalidDiscountException.php:13`),
  "A change asks for exactly one of..." (`ChangeTabItem.php:53`), "A tab discount is given either in cents or as a
  percent, never both." (`ApplyTabDiscount.php:57`). Comentários e nomes em inglês. Bate com o `CLAUDE.md`, regra 1.
- Envelope de erro: `InvalidDiscountException` estende `DomainException` e tem `getErrorCode`/`getHttpStatus`
  (`:16-24`), exatamente o contrato que `backend/bootstrap/app.php:104-109` exige para virar envelope — mesmo formato
  de `TabClosedException` e `TabItemNotFoundException`.
- Rota pública, throttle, cache, segredo, migração: nada no diff (sem rota, sem migration, sem dependência; `.env` não
  foi aberto).

## Dinheiro em centavos (dimensão pedida)

1. **Soma exata.** A cota vem de `AllocateCents::proportional` (`TabTotals.php:70`), maior resto com empate pela ordem
   e `intdiv`/`%` apenas (`AllocateCents.php:35-51`) — nenhum float em todo o caminho; o único arredondamento é o
   `intdiv($subtotal * $percent + 50, 100)` de `ApplyTabDiscount.php:65` (meio para cima em inteiros). Casos que
   conferi: **resto** (1000 sobre 1000/2000/3000 → 167+333+500, provado em `:205-207`); **porcentagem** (provado em
   `:277`); **1 item** (peso único recebe tudo); **item de valor 0 / cortesia misturada** — o peso 0 tem fração 0
   (`AllocateCents.php:36`) e o resto a distribuir nunca passa do número de frações não nulas, então **linha em
   cortesia jamais recebe centavo** (sem teste: M5); **todos os pesos 0** (cairia no rateio igual de
   `AllocateCents.php:26-29`, o que daria cota a uma cortesia) é inalcançável, porque com todos os cobrados em 0 o
   subtotal é 0 e o limite de `TabTotals.php:34` zera o desconto, e `discountShares` sai antes (`:66-68`);
   **só gorjeta** → `weights === []` → cotas todas 0, sem divisão por zero.
2. **Receita × soma dos itens: nunca diverge em 1 centavo.** `revenue_in_cents = subtotal − discount`
   (`SealTab.php:72`) e a soma das cotas é exatamente `discount` (mesmo valor já limitado, porque `discountShares`
   reaproveita `compute()`, `TabTotals.php:53`), logo `Σ(charged − share)` dos itens de serviço e produto = receita,
   por construção. Também provei que **nenhuma linha fica negativa**: como `discount ≤ Σpesos`, cada cota é
   `≤ charged` da própria linha.
3. **Desconto parado na comanda (`tabs.discount_in_cents`) maior que o subtotal atual** (dar cortesia depois de aplicar
   desconto): o limite de `TabTotals.php:34` segura, o valor gravado ao selar é o **limitado** (`SealTab.php:46,163`) e
   o rateio usa o mesmo limitado — os três números continuam coerentes. O valor antigo fica guardado na linha da
   comanda e volta a valer se um item for somado de novo; é o comportamento que já existia antes da tarefa
   (observação O2, não achado).
4. **Invariante do rateio.** O `upsert` só grava cota `> 0` (`SealTab.php:121-123`), então uma cota que precise voltar
   a 0 depende de `UnsealTab.php:27-28`. Conferi que não há caminho que diminua uma cota sem passar por lá: desconto e
   item só mudam com a comanda `open`, e abrir sempre passa pelo `UnsealTab`. O invariante está provado em
   `TabItemPricingTest.php:216`.

## Achados

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| **I1** | **IMPORTANTE** | `B/Sales/Tests/Feature/TabItemPricingTest.php:31` (ausência), para `ChangeTabItem.php:28,33` e `ApplyTabDiscount.php:27` e a escrita de `SealTab.php:144` | Toda a bateria nova roda com **um** tenant. Nenhum teste cria a comanda da barbearia B e tenta, logada como A, dar cortesia, desconto de item, valor ou desconto de comanda nela. `TabIsolationTest.php:30` (as Actions antigas) e `TabModelTenantTest.php:22` (leitura por Model) não foram estendidos. Como o `upsert` do rateio escolhe a linha **só pelo `id`**, fora do `TenantScope`, não há nada hoje que faça uma regressão nesse ponto aparecer na suíte | Um caso no molde do `TabIsolationTest` (mesmo `CurrentTenant::run` de dois tenants) provando `TabNotFoundException`/`TabItemNotFoundException` (404) nas duas Actions novas sobre dados de B, **e** que a linha de B segue com `tab_discount_share_in_cents` inalterado depois de um fechamento em A. Regra: `gates.md:20` ("❌ até ter o teste"), `base-linkcut.md:15` ("Toda leitura por tenant exige teste de isolamento") e `03-tarefas.md:369` ("G6 (isolamento: item de outro tenant, 404)") |
| M1 | MENOR | `B/Sales/Actions/ApplyTabDiscount.php:33-38` | O subtotal é somado à mão ("todo item que não é `Tip`"), duplicando a regra que já existe em `TabTotals::compute` (`TabTotals.php:25-32`), que é justamente o lugar das "funções puras" de totais (`02-spec.md:112`). Se a regra do que entra no subtotal mudar (hoje `tip`; amanhã, p.ex., um `kind` novo), a recusa do AC38 passa a usar uma base diferente da do fechamento, sem nenhum teste acusando | Usar `TabTotals::compute($rows, 0)['subtotal_in_cents']`, como `SealTab.php:40-46` e `TabData::fromModels` (`TabData.php:84`) já fazem. Regra: KISS/SoC do `CLAUDE.md` (uma regra, um lugar) |
| M2 | MENOR | `B/Sales/Actions/ApplyTabDiscount.php:61-63` | O limite "porcentagem inteira de 1 a 100" do AC38 não tem teste. Apagar as três linhas não derruba nada: `percent = 101` continuaria recusado por tabela (cai no `> subtotal` de `:41`) e `percent = 0` viraria desconto 0 em silêncio; já um `percent` negativo gravaria desconto negativo em coluna `unsignedInteger` (`migration:24`) — erro de banco em MySQL estrito | Dois casos curtos no `TabItemPricingTest`: `percent: 0` e `percent: 101` recusados com `INVALID_DISCOUNT`/422. Regra: `gates.md:19` (AC sem prova = `❌`); o AC38 cita o intervalo literalmente |
| M3 | MENOR | `B/Sales/Actions/ChangeTabItem.php:59-61` | O piso "valor ≥ 0" do AC37 também não tem teste; o único caso de valor usa 7000. Sem a guarda, um valor negativo iria para `charged_in_cents` (`unsignedInteger`) | Um caso com `charged_in_cents: -1` recusado com `INVALID_DISCOUNT`/422, e, se quiser fechar o AC, um com `0` aceito (valor editável "≥ 0") |
| M4 | MENOR | `B/Sales/Actions/SealTab.php:110-112` (comentário) e `:144` | O comentário diz "Same shape as the weekly hours (`Settings\UpdateScheduleSettings`)", mas o precedente usa `uniqueBy: ['tenant_id', 'weekday']` (`UpdateScheduleSettings.php:53`) — chave de negócio, em que inserir é o caminho esperado. Aqui o `uniqueBy` é `['id']`, em que inserir significa **ressuscitar uma linha apagada**, e o comentário não diz que em MySQL o `uniqueBy` é ignorado (o conflito vale para qualquer índice único; funciona hoje só porque `tab_items` tem apenas a PK, `migration:34-51`) | Trocar a frase por uma que diga as duas coisas: que a linha só é inserida se tiver sumido depois da leitura sob trava, e que a equivalência MySQL × SQLite depende de `tab_items` não ganhar outro índice único. Regra: comentário explica o porquê e não induz ao erro (`CLAUDE.md`, `.cursor/rules/01-philosophy.md`) |
| M5 | MENOR | `B/Sales/Tests/Feature/TabItemPricingTest.php:115` e `:255-256` | Duas asserções não provam nada sozinhas: `:115` exige `tab_discount_share_in_cents === 0` num cenário **sem** desconto de comanda, onde 0 já é o padrão da coluna (`migration:46`); `:255-256` (`assertCount(20, array_unique(...))`) prova só que as cotas são distintas, não que a soma fecha para 20 linhas. Falta também o caso que a precisão da tarefa mais pede e que o AC40 só vai cobrir na T12: **cortesia misturada com desconto de comanda** (a propriedade "linha em cortesia não recebe cota" é hoje garantida só pela matemática do `AllocateCents`) | As duas asserções podem ficar (são baratas), mas o teste do rateio deveria ganhar um item em cortesia e afirmar que a cota dele é 0 **e** que a soma das cotas segue igual ao desconto. Regra: `.cursor/rules/05-testing.md` §1 (cobrir o caminho crítico) e a precisão de T11 em `03-tarefas.md:362` |

## Estado anterior que a tarefa mandava preservar: ✅

| O que a tarefa manda (`03-tarefas.md:363`) | Situação |
|---|---|
| `TabTotals::compute` **limita** o desconto ao subtotal, como guarda | Segue na mesma linha 34: `$discount = max(0, min($discountInCents, $subtotal));`. O `git diff` em `TabTotals.php` é só adição (o método `discountShares`, `:44-75`); nenhuma linha de `compute` foi tocada |
| `SealTab` devolve `revenue_in_cents` = subtotal − desconto | Segue, agora em `SealTab.php:72`, com a mesma expressão |
| A recusa do AC38 nasce em `ApplyTabDiscount` | Sim: `ApplyTabDiscount.php:41-43`, antes de qualquer gravação (`:45-46`) |

## Observações (não são achados)

- **O1 — efeito funcional do excedente de consultas do G7:** nenhum que eu consiga ver. O custo extra é **um**
  statement a mais no fechamento **com** desconto (`SealTab.php:144`) e **um** `update` a mais em toda reabertura
  (`UnsealTab.php:27-28`, que roda mesmo quando nenhuma linha tem cota — o `where ... != 0` evita a escrita, não a
  consulta). Nenhum dos dois muda número, ordem de erro ou isolamento; o teto de 15 do ADR 0004 (`:198`) é desempenho,
  e o fechamento **sem** desconto segue em 15, como o G7 mediu. Registro só que o teste novo de contagem
  (`TabItemPricingTest.php:241`) compara 5 × 20 itens mas **não** afirma o teto do ADR, e que o `QueryBudgetTest` não
  tem caso de fechamento com desconto — é lá que o teto deveria morar quando o item em aberto for resolvido.
- **O2 — desconto "parado" acima do subtotal:** depois de `ApplyTabDiscount` aceitar 1000 num subtotal de 1000, dar
  cortesia no item deixa `tabs.discount_in_cents = 1000` com subtotal 0. Enquanto aberta a comanda mostra desconto 0
  (o limite de `TabTotals.php:34`, aplicado ao vivo em `TabData.php:94`) e ao selar grava o limitado — nada
  inconsistente. Só que, se um item for somado depois, o desconto antigo volta a valer inteiro, sem a pessoa pedir de
  novo. O limite já existia antes da tarefa; se isso incomodar, é decisão de produto para a T12 (a tela é que vai
  expor).
- **O3 — `InvalidArgumentException` para pedido ambíguo** (`ChangeTabItem.php:53`, `ApplyTabDiscount.php:57`) não tem
  `getErrorCode`, então viraria 500 no envelope (`bootstrap/app.php:104`). É exatamente o padrão já usado pelo módulo
  para combinação impossível de entrada (`StoreTabPayment.php:46,51,58`, do AC24), cuja validação de verdade mora na
  camada de rota — aqui, a T12. Fica o alerta de que a T12 precisa validar "exatamente um" no request, senão um
  cliente mal-educado tira um 500 em vez de 422.
- **O4 — nomes das entradas:** `02-spec.md:128` descreve a Data da F3 com `action: courtesy|discount|value`,
  `value_in_cents` e `discount_percent`; o que foi criado em `Sales` é `ChangeTabItemData` com três campos anuláveis
  (`is_courtesy`, `discount_in_cents`, `charged_in_cents`) e `ApplyTabDiscountData` com `percent`. Aquela linha da spec
  fala das entradas de `Orchestrator/Tab/Data` (T12), então não é divergência de escopo — mas a T12 vai ter de mapear
  os nomes, e `percent` × `discount_percent` é fácil de trocar sem querer.
- **O5 — `MySQL ... values(col)`:** a gramática de upsert do MySQL usa `values()` (`MySqlGrammar.php:431`), descontinuado
  desde MySQL 8.0.20, porque `use_upsert_alias` não está configurado (`grep` em `backend/config/`: nada). Vale para
  todo upsert do projeto, inclusive o pré-existente de `UpdateScheduleSettings.php:45`; não é desta tarefa.
- **O6 — `SealTab.php:118`** chama `CurrentTenant::id()` antes de saber se há alguma cota para gravar, então todo
  fechamento (mesmo sem desconto) exige tenant resolvido. Na prática já era obrigatório: `FindTab` lê `TabItem` sob o
  `TenantScope`, que falha fechado. Sem efeito.

## O que não deu para verificar

1. **Nada foi executado nesta revisão** (somente leitura, sem mutação): o verde da suíte, o `pint` e as contagens de
   consultas vêm das saídas de G1, G2 e G7 que me foram passadas. As quedas de teste descritas em "Tentativas de
   derrubar" são raciocínio sobre o código, não execuções.
2. **Comportamento real em MySQL:** a análise do `upsert` é pela gramática do framework e pela migration; não há MySQL
   nesta máquina. Se houver dúvida, o ponto a observar em homologação é um fechamento com desconto numa comanda de 20
   itens (um único `INSERT ... ON DUPLICATE KEY UPDATE`).
3. **Comissão, permissão (`OWNER_REQUIRED`), rotas e AC40** são T12 por ordem da tarefa; não avaliei.

## Perguntas para o dono

Nenhuma além do item de consultas já registrado pelo G7.

---

# Adendo (31/12): confirmação do ciclo de correção

Segunda passagem sobre os mesmos 10 arquivos, depois do ciclo de correção. **Não recebi nem li o relatório de quem
corrigiu.** Base: releitura integral de `ApplyTabDiscount.php`, `ChangeTabItem.php`, `SealTab.php` e
`TabItemPricingTest.php`, mais `git diff --stat` e `git status --porcelain`. Suíte informada: 1253 testes / 6766
asserções (era 1248 / 6734 — **+5 testes e +32 asserções**, exatamente os 5 casos novos que encontrei no arquivo de
teste), `pint` ✅, `ArchitectureTest` + `QueryBudgetTest` ✅ (32 testes / 182 asserções).

**Também nesta passagem não executei nada e não mutei código** (a instrução de base desta revisão proíbe editar
código); `git status --porcelain` ao final lista só os 10 arquivos da tarefa mais os dois documentos de
`docs/planos/comanda/`. As respostas de mutação abaixo são dedução sobre o código, com o efeito exato que a mutação
produziria em cada asserção — e onde a dedução **não** fecha, digo que não fecha (é o caso de N1).

## Veredito do adendo: **CONFIRMADA COM MENORES**

BLOQUEANTE 0 · IMPORTANTE 0 · MENOR 1 (novo: N1, cobertura; nada de comportamento errado).

## Achados anteriores, um por linha

| # | Situação | Como provei |
|---|---|---|
| **I1** (isolamento por tenant) | **fechado** | Dois testes novos. `TabItemPricingTest.php:435` › `test_pricing_changes_do_not_reach_another_tenant` cobre `ChangeTabItem` e `ApplyTabDiscount` sobre a comanda de B (`TAB_NOT_FOUND`), o caso cruzado (`TAB_ITEM_NOT_FOUND`) e, no contexto de B, que nada mudou (`:478-485`: desconto 0, cobrado **7000** — valor próprio de B, diferente dos 5000 de A —, desconto do item 0, `is_courtesy` false, e o item de A invisível para B). `TabItemPricingTest.php:492` › `test_the_discount_split_does_not_reach_another_tenant` ataca o `upsert` de `SealTab.php:154`. Detalhe decisivo na seção seguinte; resíduo em N1 |
| **M1** (subtotal somado à mão) | **fechado** | `ApplyTabDiscount.php:32-37` agora deriva o subtotal de `TabTotals::compute(...)['subtotal_in_cents']`, a mesma fonte do fechamento (`SealTab.php:40-46`) e do cálculo ao vivo (`TabData.php:84`). Semântica idêntica à soma anterior (as duas usavam `max(0, …)` e excluíam `Tip`), por isso nenhum teste existente podia mudar de resultado — e nenhum mudou: `git diff --stat -- '*Test.php' '*Tests*'` é **vazio** e a suíte só cresceu nos 5 casos novos |
| **M2** (faixa 1 a 100 do percentual) | **fechado** | `:378` › `test_percent_outside_one_to_hundred_is_refused`: 0, 101 e −5 recusados com `INVALID_DISCOUNT`/422, depois `FindTab` confirma desconto ainda 0 e `percent: 1` dá exatamente 50 (1% de 5000, limite inferior **aceito**). Mutação: sem `ApplyTabDiscount.php:60-62`, `percent: 0` devolveria 0 sem exceção (dispara o `fail()` de `:392`) e `percent: -5` devolveria `intdiv(-24950, 100) = -249`, que não é `> subtotal`, passaria pela guarda de `:40` e gravaria desconto negativo — dois dos três casos caem. (101 sozinho não provaria nada: cairia no `> subtotal`) |
| **M3** (valor ≥ 0) | **fechado** | `:407` › `test_edit_value_accepts_zero_and_refuses_negative`: valor 0 aceito (cobrado 0, desconto 0, `is_courtesy` false, subtotal 0) e −1 recusado com código e status. Mutação: sem `ChangeTabItem.php:59-61`, o −1 seria aceito e o `fail()` de `:426` dispara |
| **M4** (comentário do `upsert`) | **fechado** | `SealTab.php:105-124` agora diz as três coisas: que `uniqueBy: ['id']` **não** é chave de negócio e inserir significaria ressuscitar linha apagada (ao contrário de `UpdateScheduleSettings:53`); que o MySQL ignora `uniqueBy` e pega qualquer índice único enquanto o SQLite escreve `on conflict ("id")`, e que os dois **só concordam porque `tab_items` não tem outro índice único**; e que o `upsert` é um INSERT, então nem o `TenantScope` nem o guarda `updating` do `BelongsToTenant` alcançam — apontando o teste que cobre isso. Confere com as gramáticas (`MySqlGrammar.php:412-432`, `SQLiteGrammar.php:337-349`) e com a migration (`create_sales_tables:34-51`) |
| **M5** (asserções frouxas + cortesia misturada) | **fechado** | As duas foram apertadas: `:118-126` agora compara a **linha de serviço inteira** com `assertSame` (chaves e valores exatos, pega chave a mais ou a menos) e `:267-268` afirma a soma exata das cotas (4100 para 20 itens, 650 para 5) em vez de só a contagem de valores distintos. O caso que faltava existe: `:349` › `test_courtesy_takes_no_share_of_the_tab_discount` — cortesia de 4000 + 1000 + 3000, 10% sobre o subtotal de 4000: cotas `[0, 100, 300]`, soma 400, receita 3600, `service_lines[0].is_courtesy` true e cota 0. Confere com o maior resto (pesos `[0, 1000, 3000]`, frações todas 0, resto 0) |

## A pergunta direta sobre o `upsert`

**A mutação `'id' => $item->id + 1` em `SealTab.php:135` é detectada? Sim.** E os ids de B **são** vizinhos dos de A no
cenário do teste: com `RefreshDatabase`, A cria a comanda e os 3 itens primeiro (`:499-506` → `tab_items` 1, 2, 3) e B
logo em seguida (`:507-515` → 4, 5, 6), nessa ordem, no mesmo método, sem nenhum outro `tab_items` pelo meio. Com a
mutação, o `upsert` de A escreveria ids 2, 3, 4 com 167, 333, 500 — e o id 4 é a **primeira linha de B**: a asserção
`:527-528` (`[99, 99, 99]`) viria `[500, 99, 99]` e o teste cai. O sentinela 99 é gravado de propósito em `:512`, então
a comparação é com **valor próprio de B**, não com o 0 que é padrão da coluna (`migration:46`) — era exatamente a
ressalva do pedido, e está atendida. `:529` (`count() === 3` no contexto de B) ainda fecha a porta de uma linha extra
aparecer para B.

**"Só por esse teste"? Não.** A mesma mutação também derruba `:194` › `test_tab_discount_split_sums_exactly`: lá as
cotas iriam para os ids 2, 3, 4 e o `$stored` (`:210-211`, lido do banco por ordem de id) viria `[0, 167, 333, 500]` em
vez de `[167, 333, 500, 0]`. Ou seja, o deslocamento de id é pego por dois testes; o que é **exclusivo** do teste de
isolamento é a parte que importa para o G6 — provar que a linha vizinha **pertence a outro tenant** e continua intacta,
coisa que o `TenantScope` não garante nesse caminho porque um INSERT não tem `WHERE`.

## Achado novo

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| **N1** | MENOR | `B/Sales/Tests/Feature/TabItemPricingTest.php:463` (ausência de caso), guardando `B/Sales/Actions/ChangeTabItem.php:33` | O caso "cruzado" do teste usa `tab_id` de **A** com `item_id` de **B**, isto é, de **outro tenant** — e esse caso é pego pelo `TenantScope` sozinho: com `ChangeTabItem.php:33` reduzido a `TabItem::query()->whereKey($data->item_id)->first()`, o item de B segue invisível para A (`TenantScope.php:19` acrescenta `where tenant_id = A`), o `TabItemNotFoundException` continua sendo lançado e **o teste passa igual**. Respondendo à pergunta do pedido: **essa mutação não é detectada**. O que o filtro `where('tab_id', …)` realmente guarda é o cruzamento **dentro do mesmo tenant** — item de outra comanda da **mesma** barbearia —, e isso não tem teste nenhum (nem aqui, nem em `TabIsolationTest.php:30`, que usa comanda e item ambos de B). Não é teórico: a Action confere o status só da comanda **recebida** (`:29-31`), então, sem o filtro, um item de comanda **fechada** poderia ser reprecificado passando o id de uma comanda **aberta** do mesmo tenant, deixando os totais congelados da fechada desatualizados | Um caso no mesmo teste: duas comandas de A (uma aberta e uma fechada), chamando `ChangeTabItem` com `tab_id` da aberta e `item_id` da fechada, exigindo `TAB_ITEM_NOT_FOUND` **e** que o item da fechada siga com o cobrado original. Regra: `.cursor/rules/05-testing.md` §1 (caminho crítico coberto) e `gates.md:19` (prova do comportamento observável). O mesmo vale, de brinde, para `DeleteTabItem.php:20-26`, que tem o filtro idêntico e a mesma lacuna — pré-existente, fora do escopo da T11 |

## Testes que poderiam passar por acidente (revisto nos 5 casos novos)

- `:480-483` (comanda de B inalterada) compara com valor **próprio** de B onde importa (cobrado 7000) e com "0 / false"
  onde o 0 é justamente o estado que a mutação quebraria (se a Action alcançasse B, `is_courtesy` viraria true e o
  cobrado 0). Aceitável.
- `:399` (`discount_in_cents` ainda 0 depois das três recusas) é comparação com o padrão da coluna, mas aqui é o que
  prova "nada foi gravado" — e o caminho do `percent: -5` gravaria −249 se a guarda sumisse. Serve.
- `:527-528` usa sentinela 99: o melhor tipo de asserção para este caso.
- `:265` segue comparando contagem de consultas entre 5 e 20 itens (igualdade, não teto) — a questão do teto do ADR 0004
  é o item já registrado do G7; não repito como achado.
- Nenhuma asserção nova usa regex, `assertStringContainsString`, teto no lugar de igualdade ou contagem no lugar de
  valor; todas são `assertSame`/`assertTrue`/`assertFalse`/`assertNull` com valor exato.

## Diff de testes e fixtures

`git diff --stat -- '*Test.php' '*Tests*'`: **vazio**. `git diff --stat` mostra apenas os 4 arquivos de produção
modificados (`SealTab.php` +112/−, `UnsealTab.php` +4, `TabClosingData.php` +5/−1, `TabTotals.php` +33);
`TabItemPricingTest.php` é novo (não rastreado). Nenhuma asserção existente foi removida, trocada ou enfraquecida;
`CompleteParityTest` e suas fixtures seguem intocados. O limite do desconto ao subtotal continua em `TabTotals.php:34`
(o diff do arquivo é só adição) e a recusa do AC38 segue nascendo em `ApplyTabDiscount.php:40-42`, agora sobre a
**mesma** base do fechamento (M1).

## Gates reemitidos

- **G5: ✅** — os 6 ACs seguem provados (mesmos testes do parecer, com asserções mais apertadas em `:118-126` e
  `:267-268`), mais 3 casos de borda novos (percentual fora da faixa, valor 0 e negativo, cortesia com desconto da
  comanda) que fecham as bordas literais de AC37 e AC38.
- **G6: ✅** — isolamento por tenant agora **tentado e provado** nas duas Actions novas (`:435`) e na escrita do rateio
  (`:492`, com sentinela 99 em linha de outro tenant de id vizinho); fronteiras de domínio, ausência de texto de UI e
  mensagens em inglês seguem como antes. N1 é cruzamento dentro do mesmo tenant, fora da régua do G6.
- **G10: ✅** — só os 10 arquivos da tarefa; nenhum teste existente tocado; comentário do `upsert` agora verdadeiro e
  útil (`SealTab.php:105-124`); regra do subtotal em um lugar só; código e comentários em inglês; sem
  over-engineering. Único resíduo: N1 (MENOR, cobertura).
