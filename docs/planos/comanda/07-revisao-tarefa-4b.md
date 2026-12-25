# Revisão independente: 0012 T4b (paridade dos consumidores do razão)

Data: 25/12. Revisor: G5, G6 e G10, sem participação na implementação. Base: `03-tarefas.md:206-217`, `02-spec.md:52`, `.cursor/rules/`.
Escopo: `backend/tests/Feature/LedgerConsumersParityTest.php` (não commitado, lido inteiro) e o código de produção que ele exercita. `git status --short` em `backend/` mostra só esse arquivo: nenhum código de produção mudou.

**Veredito vigente: APROVADA no ciclo 1, condicionada ao G1 e ao G2 da versão nova (ver "Ciclo 1", no fim).** O que segue até lá é o ciclo 0, com as linhas de então.

**Ciclo 0 só por leitura. Nenhum teste e nenhuma mutação foi executado pelo revisor.** As mutações foram pedidas, mas as regras do revisor limitam o Bash a `git diff/log/show`, `ls` e `grep` e a escrita a `docs/planos/`; copiar o backend e rodar PHP fica fora disso. As saídas de G1 e G2 não tinham sido recebidas.

## Veredito do ciclo 0: **APROVADA**, condicionada

Vale só com o G2 verde incluindo `LedgerConsumersParityTest`. A prova por mutação continua pendente (roteiro abaixo).

## AC

| AC | Teste (arquivo › método) | O que prova | |
|---|---|---|---|
| AC12 | `LedgerConsumersParityTest` › `test_history_month_csv_and_brand_report_do_not_change` (:87), `test_commission_report_and_closing_do_not_change` (:102), `test_mixed_legacy_and_tab_rows_add_up` (:143) | Respostas iguais entre os dois caminhos e totais fixos no conjunto misto | ✅ (condicionado ao G2) |

**Total: 1 ✅ / 0 ❌.**

## Conferência

- **Consumidores:** todos os da tarefa são lidos pela rota: histórico (:202), mês até hoje (:203), CSV do histórico (:204), relatório da marca (:205) e seu CSV (:206), relatório de comissão da dona (:220-221) e do barbeiro nas visões `final` e `full` (:225-229), CSV de comissão (:222, :230), fechamento e lista de fechamentos (:236-237), relatório depois de fechar (:238).
- **Não é tautológico:** o conjunto A vem de `LegacyCompletion`, que não passa `tab_id` (`src/Domain/Orchestrator/Tab/Tests/Support/LegacyCompletion.php:53-70`), e o teste exige 4 linhas com `tab_id` NULL em cada tabela (:270-271). O B vem da rota real (:294) e exige 4 `tab_id` distintos em cada tabela (:298-304). No misto, 2 e 2 (:155-158).
- **Não é vazio:** além da igualdade, há totais fixos (:99, :127-140).
- **Campo retirado:** só `tab_id`, nas entradas de comissão (:114-124), e só depois de conferir NULL no antigo e inteiro no novo. Justificável: é a chave que define os dois conjuntos. Os `id` continuam na comparação.
- **Conta refeita:** receita 5000 + 9000 + 4000 + 7200 = 25200; ticket 25200 / 4 = 6300; custo 600 + 1000 + 600 + 1000 = 3200. Percentual de dois serviços: (500 × 5000 + 300 × 4000) / 9000 = 411,1, arredondado para 411 décimos (`CalculateCommission.php:100-114`). Comissões 2500, 3699, 2000 e 2959 (2959,2 arredondado, `CommissionCalculator.php:109-112`): dona 6199, barbeiro 4959, total 11158. Todas batem com :45-57.
- **Atendimentos, não itens:** são 4 atendimentos e 6 serviços; o teste exige 4 no histórico (:177), na marca (:186) e nos CSVs (:183, :135, :165).
- **Base nula na visão `final`** (:132): correta; quem oculta é `app/Http/Middleware/RedactMoneyForStaff.php:106-107`.
- **G6:** sem leitura nova, sem rota nova; n.a. conforme a tarefa.

## Achados

CRITICAL: 0. IMPORTANTE: 0. MENOR: 3.

| # | Sev. | Onde | O que está | O que deveria (regra) |
|---|---|---|---|---|
| M1 | MENOR | `backend/tests/Feature/LedgerConsumersParityTest.php:120-121` | Exige `tab_id` nulo na visão `final`. Isso fixa o descarte atual do campo (`PresentCommissionReport.php:73-83`), que o ACN6 manda corrigir na T6 (`03-tarefas.md:253`, `:255`). A T6 também exige a T4b verde (`:258`) e não lista este arquivo para editar: as duas regras vão se chocar. | Não fixar o valor na visão `final` (só retirar a chave), ou incluir a troca dessa linha na T6. Resolver antes de abrir a T6. |
| M2 | MENOR | `backend/tests/Feature/LedgerConsumersParityTest.php:73-84` | Nenhum ajuste de comissão ativo: `adjustments` é sempre `[]` e essa parte da comparação do relatório não prova nada. A gravação com ajuste já está em `CompleteParityTest.php:99-104`. | Um ajuste ativo no cenário, com os totais refeitos, provaria também a leitura (AC12, relatório de comissão). |
| M3 | MENOR | `backend/tests/Feature/LedgerConsumersParityTest.php:98`, `:125` | A igualdade inclui os `id` das linhas e do fechamento e depende de o rollback devolver a sequência. Vale no SQLite, forçado em `backend/phpunit.xml:26-27`; no MySQL o autoincremento não volta. | Aceitável hoje. Se a suíte passar a rodar em MySQL, retirar os `id` como faz `CompleteParityTest.php:36-38`. |

## O teste falha se um consumidor quebrar?

Pela leitura, sim nos três casos abaixo. **No ciclo 0 era previsão, não resultado** (resultado no ciclo 1).

| Mutação sugerida | Onde deve falhar |
|---|---|
| `ListHistory.php:26`: acrescentar `->whereNull('tab_id')` | :98 (B vazio, A com 4) e total do misto (:176) |
| `BuildBrandReport.php:44`: acrescentar `->whereNotNull('tab_id')` em `$commissions` | :98 (comissão de A vira 0) e :185 no misto |
| `CloseCommissionPeriod.php:32`: acrescentar `->whereNull('tab_id')` | :125 (`closing_id` nulo em B) e :166 no misto |

Limite: uma quebra igual nos dois conjuntos só é pega onde há valor fixo. Exemplo: tirar a coluna do agendamento de `WriteCommissionCsv.php:47` passaria. Não é o que o AC12 pede.

---

## Ciclo 1 (25/12)

O teste mudou por causa de M1 e M2. Relido inteiro; linhas abaixo são as da versão nova. Continua sendo o único arquivo de código alterado.

### Veredito final: **APROVADA**, condicionada

Falta só o G1 e o G2 da versão nova, em execução. AC12 ✅ (1 ✅ / 0 ❌). Se um dos dois falhar, o veredito passa a CORRIGIR.

### Achados anteriores

- **M1: resolvido.** A visão `final` não fixa mais o valor de `tab_id`; a chave só sai da comparação (:117-130). Nas outras quatro respostas, NULL no antigo e inteiro no novo seguem exigidos (:120-128). A T6 pode passar a enviar o campo sem derrubar este teste.
- **M2: resolvido.** Há um ajuste ativo de 4% sobre a comissão, criado pela rota (:79, :349-362). Os valores lidos são conferidos no relatório da dona e na visão `full` (:137-138), com exatamente 1 ajuste por entrada (:192).
- **M3: segue aberto, aceito.** Depende do SQLite forçado em `backend/phpunit.xml:26-27`; não pede ação hoje.

### Conta refeita com o ajuste

O desconto incide sobre a comissão ainda sem arredondar (`CommissionCalculator.php:55-73`, `:92`).

| Atendimento | Comissão antes | Ajuste de 4% | Final |
|---|---|---|---|
| 1. dona, 5000 a 50% | 2500 | 100 | 2400 |
| 2. dona, 9000 a 41,1% | 3699 | 147,96, exibido 148 | 3551,04, grava 3551 |
| 3. barbeiro, 4000 a 50% | 2000 | 80 | 1920 |
| 4. barbeiro, 7200 a 41,1% | 2959,2 | 118,368, exibido 118 | 2840,832, grava 2841 |

Dona 2400 + 3551 = 5951; barbeiro 1920 + 2841 = 4761; total 10712. Batem com :54-58, :135-138, `28,41` (:147) e `107,12` (:218). Receita, ticket, custo e base não mudam: o ajuste é do estágio `after`.

### Gates e mutações (executados por terceiros, informados ao revisor)

- **Versão anterior do teste:** G1 `pint` exit 0; G2 suíte inteira, 129 arquivos, 952 testes, 0 falhas.
- **Mutações, sobre a versão nova, em cópias isoladas:** as três derrubaram o teste, nas asserções que a leitura prevê.

| Mutação | Linhas que falharam |
|---|---|
| `ListHistory.php:26` | :100 e :201 |
| `BuildBrandReport.php:44` | :100 e :210 |
| `CloseCommissionPeriod.php:32` | :132 e :176 |

### Achados novos

Nenhum. CRITICAL 0, IMPORTANTE 0, MENOR 1 aberto (M3).
