# Alucinações (a mais nova em cima)

Tudo o que o Cursor, um subagente ou o orquestrador afirmou e não era verdade. Cada lição que muda o processo vira
uma linha em "Lições" no SKILL.md do linkcut-orquestrador.

<!-- modelo em .claude/skills/linkcut-orquestrador/references/registros.md -->

### 2026-12-17 (rotina 18:45) — 0011 T3
- Nenhuma alucinação nova. A revisão do ciclo 0 achou dois defeitos reais (cliente gravado antes da checagem de horário; 422 no lugar do 404 do AC11), corrigidos no 1º ciclo. O terceiro achado (`client_id` na resposta) foi reclassificado para MENOR por outra revisão em contexto novo: leitura do AC18, não afirmação falsa. Processo: o `linkcut-revisor` gravou o parecer do ciclo 1 por heredoc no Bash (só o arquivo de parecer, sem tocar código).

### 2026-12-16 (rotina 13:45) — 0006 T3
- **`linkcut-verificador`:** marcou "G3: ❌" no título e, nas linhas de baixo, mostrou typecheck, 590 testes e build todos verdes ("Não há falha de G3 no que foi executado"); marcou também G4 ❌ por advisories pré-existentes, embora a tarefa não tenha mudado dependência. Realidade: G3 verde; G4 só bloqueia com dependência nova (`references/gates.md`). Leve: o orquestrador leu as linhas de evidência, não o veredito. Lição já coberta: resposta de subagente é insumo; vale a saída do comando.

### 2026-12-12 (rotina 08:45) — 0010 T2
- **`linkcut-implementador` (ciclo 1):** disse que a religação por transferência/empréstimo "não precisa mudar" porque ficha inativa por movimento nunca recebe a marca, sem abrir os arquivos (declarou "não verifiquei"). A revisão do ciclo 1 achou um caminho real (remover B1, restaurar A1, mover A→B de novo) que deixava `active=true` com `removed_at`. Corrigido no ciclo 2. Lição já coberta: dedução sem `arquivo:linha` é "não verificado" e vai ao revisor.

### 2026-12-11 (rotina 08:45) — 0005 T6
- **`linkcut-implementador`:** disse "`grep available_weekdays backend/app` não retornou nada, então a T5 não está aplicada aqui". Realidade: a T5 está na `main`, em `backend/src/Domain/Settings` (o domínio fica em `backend/src`, não em `backend/app`). Causa: o prompt do orquestrador indicou `backend/app`. Leve: o implementador seguiu o contrato do plano, e o `linkcut-revisor` conferiu que bate com o backend. Lição: no prompt, o código de domínio do backend é `backend/src/Domain/<Domínio>`.

### 2026-12-08 — linkcut-projetista (plano da 0009)
- **Disse:** T1 AC7: com transferência, empréstimo encerrado ou tornado definitivo, "a ficha da origem NÃO é oferecida (comportamento atual: nada muda)".
- **Realidade:** (1) empréstimo encerrado religa a ficha (`CloseLoan.php:22`), que volta a ser oferecida como qualquer barbeiro (`linkcut-implementador`, confirmado pelo `linkcut-revisor`, m1); (2) depois de tornado definitivo, a ficha inativa da origem ainda é oferecida e aceita por `staff_id` (teste do implementador; revisor confirmou que já era assim antes da T1).
- **Efeito:** nenhum no código; 1 ciclo de correção (teste do definitivo) e a Q2 vai ao dono com o caso confirmado.
- **Lição:** "comportamento atual" num AC só com o teste ou a linha que o prova; senão, escrever como pergunta.

### 2026-12-08 — linkcut-projetista (plano da 0008)
- **Disse:** (1) T1 AC5: concluir o onboarding devolve 200; (2) T1 AC7: o 401 sem sessão nas escritas já é provado por `SettingsEditorTest.php:202`; (3) T2: `AssertOwner` já estava importado nas Actions de despesas.
- **Realidade:** (1) a rota responde 201 (POST com Spatie Data, `ResponsableData.php:68`), dito pelo `linkcut-implementador` e confirmado pelo `linkcut-revisor`; (2) esse teste só cobre `GET /api/settings` (revisor); (3) o import não existia, o implementador acrescentou nas 9 Actions.
- **Efeito:** nenhum no código; 1 ciclo de correção dos testes da T1 e a redação do plano corrigida.
- **Lição:** no plano, status HTTP e "já coberto por teste X" só com a linha do teste/do código conferida, não pela leitura da rota.

### 2026-12-06 — orquestrador (painel de 05/12) — 0003
- **Afirmou:** "Executável sem pergunta: decisão 0003" (status `decidido`, esforço M 4).
- **Realidade:** a 0003 já estava implementada e verde na PR #72 desde 01/12 (seção 7 da decisão, execuções 1 a 6); faltava só o merge. O painel foi montado a partir do `docs/decisoes/README.md` da `main`, que não tinha a atualização do branch.
- **Lição:** antes de puxar uma decisão `Decidido`, conferir as PRs abertas e os branches `claude/*` que citam a decisão.

### 2026-12-07 — Cursor (aceleração) — 0012 T2
- **Afirmou:** "Não existe `ListOpenCommissionEntries` no código; AC46 provado via report+closing."
- **Realidade:** existe em `backend/src/Domain/Finance/Actions/ListOpenCommissionEntries.php` e é usado por `Orchestrator/CommissionReport/Actions/ShowPreviousUnitsCommission.php`. O AC46 ficou sem prova nessa leitura até a revisão (`d38fe77`).
- **Lição:** no prompt do Cursor, pedir `grep` do nome da classe antes de declarar que algo não existe.


### 2026-12-09 — linkcut-implementador — 0009 T2
- **Afirmou:** os warnings dos testes vêm do `file_get_contents` das chaves do Passport.
- **Realidade:** o `linkcut-verificador` mostrou que a mensagem é `file_get_contents(backend/.env)`: é o dotenv sem `.env` na nuvem (já registrado nos relatórios de 08/12). Sem efeito no código; só a explicação estava errada.
- **Lição:** causa de warning vem da mensagem literal da saída, não de suposição.

### 2026-12-09 (rotina 13:45) — 0009 T4
- Nenhuma alucinação nova (verificador e revisor com evidência conferida).

### 2026-12-09 (rotina 18:45) — 0005 T1 e T7
- Nenhuma alucinação nova. A revisão da T1 achou um defeito real (campo omitido revogava a chave), corrigido no 1º ciclo; não foi afirmação falsa.

### 2026-12-10 (rotina 08:45) — 0005 T2
- Nenhuma alucinação nova. A revisão achou um teste fraco (AC7b passaria sem o escopo de tenant), corrigido no 1º ciclo; o código estava certo. O `linkcut-verificador` relatou "485 warnings, 31 passed" pelo `php artisan test` (WARN do `.env` ausente esconde o resultado); rodado de novo com `vendor/bin/phpunit`: 516/516. Lição já conhecida: na nuvem, use `vendor/bin/phpunit`.

### 2026-12-10 (rotina 13:45) — 0005 T3 e T4
- **`linkcut-implementador` (T4):** disse "Nenhum arquivo fora da lista da T4 foi alterado", mas alterou `StaffSchedule/Tests/Concerns/StaffBlocksFixtures.php` (helper `clearPayload()`), que não está na lista; ele mesmo o listou entre os alterados. Leve: é suporte de teste e necessário.
- **Não verificado:** o implementador da T3 disse que `test_ignores_other_staff_and_non_overlapping` cobre "09:00 e 11:00 nas bordas"; a revisão da T3 (MENOR 1) diz que falta teste de adjacência exata. Fica para conferir na T8 ou numa limpeza.

### 2026-12-10 (rotina 18:45) — 0005 T5
- **`linkcut-implementador` (T5):** disse "Pint: `{\"result\":\"passed\"}`", mas o `linkcut-verificador` achou `ordered_imports` em `Settings/Tests/Feature/CloneUnitSettingsTest.php:8-13` (arquivo novo da própria tarefa). Leve: corrigido com o pint no 1º ciclo. Provável: rodou o pint antes de criar/editar o arquivo.
- **`linkcut-revisor` (ciclo 1, limite 3):** rodou `git checkout -q --` sem caminho, por engano, depois das mutações. Sem efeito (no-op; `git status` limpo conferido pelo orquestrador), mas é comando proibido aos subagentes. Reforçar no prompt do revisor: mutação só em cópia temporária, restaurar por `cp` do backup.

### 2026-12-12 (rotina 13:45) — 0010 T3
- **`linkcut-performance` (G7):** citou `UpdateStaffActive.php:109-113` para o `exists()` da ficha ativa em outra unidade; o arquivo tem 51 linhas e o trecho está em `:43-50` (achado MENOR 4 do `linkcut-revisor`). Leve: a medição em si não muda.

### 2026-12-25 (rotina 13:45) — 0015, projeto
- **`linkcut-projetista`:** a 1ª versão da spec dizia que o resultado do mês lê só `one_off_expenses`. Realidade: `ShowMonthToDate.php:28-37` soma também despesas fixas e custo dos serviços. Achado pelo `linkcut-explorador` na conferência; corrigido na revisão 2, sem efeito no desenho.

### 2026-12-26 (chat) — B-0022
- **Orquestrador (desenho):** supus que o `localStorage` gravado sob a trava já estaria visível para a próxima aba. Realidade: no Firefox ele chega alguns ms depois, e a correção passava nos testes com trava falsa mas falhava no navegador. Corrigido com 200 ms de folga. Regra: corrida entre abas se prova em navegador real.

### 2026-12-29 (rotina 13:45) — 0012 T7
- **`linkcut-implementador` (número):** disse que fechar a comanda pela rota nova, como dona, usa 20 consultas. Realidade: a medição independente do `linkcut-performance` deu 18 (`comanda/08-performance-tarefa-7.md`); o barbeiro (23) conferiu. Sem efeito no código. Regra que já vale: número de consulta só entra no registro depois do G7.
- **`linkcut-implementador` (roteiro):** depois da correção, o roteiro de MySQL ainda lia `->id` do retorno de `OpenTabFromAgenda`, que passou a ser `OpenedTabData`. Achado pelo `linkcut-revisor`; corrigido para `->tab->id`.

### 2026-12-29 (rotina 18:45) — 0012 T7b
- Nenhuma. As contagens de consulta do `linkcut-implementador` (12/17, 13/18, 9/4) bateram com a medição independente do `linkcut-performance`. Ele avisou por conta própria que a lista do barbeiro carregava mais linhas; o G7 mediu e virou correção.

### 2026-12-30 (rotina 08:45) — 0012 T8
- Nenhuma. As contagens de teste do `linkcut-implementador` (1176 e 1184) bateram com as do `linkcut-verificador`. Ele mesmo avisou que a largura em 375 px não foi verificada em navegador; a revisão achou o estouro por leitura do CSS e virou correção.

### 2026-12-30 (rotina 13:45) — 0012 T9
- Nenhuma afirmação falsa. As contagens de teste do `linkcut-implementador` (1199 e depois 1203) bateram com as do `linkcut-verificador`, e ele avisou por conta própria que não tinha conferido se `GET /api/products` esconde o preço do barbeiro — a revisão confirmou que esconde (`backend/app/Http/Middleware/RedactMoneyForStaff.php:118-127`) e isso virou o achado M1.
- **Achado de processo (não é alucinação):** um teste entregue na correção passava mesmo com a correção desfeita, porque o destino errado e o certo davam o mesmo caminho final. A revisão pegou; o teste passou a espiar `router.replace` e a exigir o argumento. Lição: teste de navegação confere o argumento da chamada, não só o caminho final.

### 2026-12-30 (rotina 18:45) — 0012 T10
- Nenhuma afirmação falsa. As contagens do `linkcut-implementador` (1208 e depois 1211) bateram com as do `linkcut-verificador`, e o implementador avisou por conta própria o que não tinha verificado (375 px, suíte de backend).
- **Quase-erro evitado, vale como lição:** o `linkcut-verificador` devolveu **G2 ❌ com 50 falhas de backend** e, corretamente, marcou a causa como "não verificado", dizendo que pareciam de ambiente. Tomar aquilo como regressão teria parado a tarefa à toa; tomar como "pode ignorar" teria escondido um erro real. O que resolveu foi montar o ambiente que faltava (`cp .env.example .env && php artisan key:generate`): a suíte passou a 1208 testes e 0 falhas. **Lição: falha de suíte em arquivo que o diff não tocou (`git status --short -- backend` vazio) é primeiro suspeita de ambiente; conferir o ambiente antes de tratar como ❌ de gate.**
- **Lição da T9 aplicada:** cada teste do ciclo de correção foi provado desfazendo a correção, uma de cada vez (4 de 4 pegaram a regressão). O implementador apontou sozinho que, com `fireEvent` em vez de `click()` nativo, o teste de toque duplo passaria sem a guarda.

### 2026-12-30 (rotina 18:45) — 0015 T10
- Nenhuma afirmação falsa. As contagens do `linkcut-implementador` (1221 e depois 1222) e os números de orçamento (15/15, 10/11) bateram com os do `linkcut-verificador` e os do `linkcut-performance`, medidos por caminhos diferentes.
- **Desvio relatado por conta própria, e que estava certo:** o implementador avisou que não tinha seguido ao pé da letra o passo "remover e descartar chamam `AssertCashSessionsOpen` só se algum pagamento tem caixa", e explicou por quê. Foi levado à revisão como ponto a julgar, **sem dizer a ela qual lado eu achava certo**; a revisão confirmou, por conta própria e com `arquivo:linha`, que o código segue o ADR 0005 e que a leitura literal do texto seria pior. **Lição: desvio relatado com justificativa vai para a revisão como pergunta neutra, não como erro nem como fato aceito.**
- **Achado de teste frouxo, pego pela revisão (não é alucinação):** um assert do `CompleteThroughTabTest` filtrava SQL procurando `"cash_sessions"` **com as aspas do SQLite**; em MySQL o filtro não casaria nada e o teste passaria provando o vazio. Corrigido para casar o nome da tabela com qualquer citação. **Lição: assert que procura texto de SQL não pode depender do caractere de citação do driver, senão vira teste vazio ao trocar de banco.**

### 2026-12-31 (rotina 13:45) — 0015 T11
- Nenhuma afirmação falsa. As contagens do `linkcut-implementador` (109 testes no filtro) bateram com as do `linkcut-verificador` (suíte inteira, 1232) e com as do `linkcut-performance`, medidas por caminhos diferentes — o performance mediu em cópias fora do repositório, comparando com o HEAD, e achou o mesmo que os outros dois.
- **Afirmação do implementador que a revisão conferiu e confirmou:** "o `UPDATE` sai sem subconsulta em `tabs`". Verdadeira (`AttachUnassignedCashPayments.php:20-31`, confirmada no log de SQL pelo performance **e** pela revisão, de forma independente). Mas a revisão viu o que faltava em volta: **não havia teste guardando isso**, então a afirmação era verdadeira hoje e frágil amanhã. **Lição (L): "está certo no código" e "está protegido contra regressão" são duas perguntas; cobre as duas quando a propriedade é invisível no resultado** (ordem de travas, ausência de subconsulta, número de consultas).
- **Lição da T10 aplicada com sucesso:** o teste novo de travas da T11 nasceu casando o nome da tabela sem depender das aspas do SQLite, justamente porque a T10 tinha sido pega nisso. A lição do registro anterior pegou.

### 2026-12-31 (rotina 13:45) — 0015 T11b
- Nenhuma afirmação falsa. Os números do `linkcut-implementador` (79 testes no filtro) e do `linkcut-verificador` (1236 na suíte inteira) são coerentes entre si.
- **Erro de processo do orquestrador, pego pela revisão (vale registrar porque é meu):** o passo 5 do plano mandava gravar a prova de queda dos testes em `06-gates-tarefa-11b.md`, e eu não escrevi o arquivo — o implementador anotou no `05`, porque foi o caminho que **eu** dei a ele. A revisão marcou como IMPORTANTE. **Lição (L): quando o plano nomeia o arquivo onde uma prova tem de ficar, o prompt do subagente tem de citar esse arquivo, mesmo que a parte dele seja outra; o gate não é só rodar, é deixar a prova onde o plano combinou.**
- **Escopo estreitado por um subagente, não é alucinação mas quase virou gate falso:** na confirmação final, o `linkcut-verificador` rodou `php artisan test` **só nos 3 arquivos tocados** e devolveu "G2 ✅ (41 passed)", dizendo que a regra de escopo dele manda filtrar. Para uma tarefa que mexe numa consulta compartilhada por dois domínios e que ia ser mergeada na `main`, isso **não** é o G2. Pedi a suíte inteira com autorização explícita: 1236 passed, 0 falhas. **Lição (L): "G2 verde" só vale com a suíte inteira; se a resposta vier com contagem pequena, confira o comando antes de aceitar — contagem filtrada prova o arquivo, não a ausência de regressão.**

### 2026-12-31 (rotina 18:45) — 0015 T12
- **Nenhuma afirmação falsa.** Os números do `linkcut-implementador` (1223 e depois 1224 na suíte inteira) bateram com os
  do `linkcut-verificador` nas duas rodadas (1218 antes da tarefa, 1224 depois), e a revisão refez as mutações do zero,
  numa cópia fora do repositório, chegando aos mesmos resultados.
- **Afirmação do implementador que a revisão conferiu e confirmou:** "o `cashier.store.ts` não precisou de edição, o reset
  já existia; só faltava o teste". Verdadeira — e é justamente o tipo de coisa que a lição 1 de 31/12 (13:45) manda cobrir:
  a linha estava certa e desprotegida. Removê-la deixava os 77 testes do Cashier verdes.
- **Armadilha de teste pega pelo próprio implementador, antes da revisão (vale registrar como acerto):** a primeira versão
  do teste da hora **passou com a linha de produção desfeita**, porque o ISO cru (`2026-10-02T14:30:00`) também contém
  "14:30". Ele apertou a asserção para a linha inteira (`Comanda nº 12 · 14:30`) e então o teste caiu. É o mesmo gênero de
  falso verde da lição 1: `toContain` num texto que casa por acidente.
- **Lição 1 de 31/12 aplicada de propósito nesta tarefa:** os testes de texto nasceram comparando a **frase inteira** com
  `toBe`, não com regex, porque `/fora do caixa/` casaria com os dois textos (`warning` e `closingWarning`) e deixaria a
  escolha entre eles passar por acidente. A revisão confirmou mutação por mutação que nenhum dos 6 casos novos passa por
  acidente.
- **Divergência entre spec e código que ninguém tinha visto:** a tabela de textos da spec chamava a chave de
  `unassigned.notice` (`02-spec.md:277`) e o código usou `unassigned.warning`. A primeira revisão comparou o **texto** e
  disse que batia; o nome da chave só apareceu quando a segunda revisão conferiu por string fixa (`grep -c -F`). Não houve
  afirmação falsa, mas a lição é de método: comparar o texto não é comparar a chave. A spec recebeu errata.

## 2026-12-31 · rotina 18:46 · 0012 T11 (comanda, Fase 3)
**Nenhuma afirmação falsa.** As três afirmações de peso do implementador foram conferidas por medição independente e
**todas se sustentaram**: que sem desconto o fechamento não gasta consulta nova (15, confirmado), que o rateio fica numa
instrução só (confirmado, 16 constante), e que a `Opção 1` — pegar carona na instrução que sela os itens — é impossível
(confirmado: `SealTab::seal()` escreve só a linha de `tabs`, `SealTab.php:160-166`, e no fechamento os itens são apenas
lidos com lock, `FindTab.php:25-30`). Três lições, duas delas sobre o mesmo buraco:

1. **"Agrupado" não é "constante".** O implementador descreveu a primeira versão do rateio como "junta as linhas de mesma
   cota num `UPDATE` só" — verdade literal, e mesmo assim o pior caso era **1 `UPDATE` por item**, porque cotas iguais só
   acontecem com preços iguais, que é o caso raro. A descrição estava certa e a conclusão que ela sugeria, errada. **Regra:
   quando a afirmação for sobre custo, peça o número no caso ruim, não a forma do código.** Foi o que virou o G7 ❌ e o
   achado mais caro do disparo (35 consultas contra o teto de 15).
2. **A lição 1 de 31/12 (manhã) cobrou de novo, e noutro lugar: a escrita fora do `TenantScope`.** O `upsert` do rateio é
   a única escrita do módulo que não passa pelo escopo de tenant (escopo vira `WHERE`, e `INSERT` não tem `WHERE`) nem
   pelo guarda `updating` do `BelongsToTenant`, e escolhe a linha **só pelo `id`**. Estava **certo** — os ids vinham de
   leitura escopada — e **completamente desprotegido**: a mutação `'id' => $item->id + 1` grava mesmo na linha do outro
   tenant, e as cotas em memória continuam certas, porque o cálculo é puro. Nada na suíte acusava. **Regra: escrita que
   sai do escopo automático precisa de teste de isolamento próprio, com sentinela de valor próprio na linha do vizinho —
   comparar com o padrão da coluna (0) passa por acidente.**
3. **Teste de isolamento entre tenants não prova o filtro que ele parece provar.** O caso cruzado (`tab_id` de A com
   `item_id` de B) é pego pelo `TenantScope` sozinho: removendo o filtro `where('tab_id', …)` de `ChangeTabItem.php:33`,
   o teste **continuava passando**. Quem olhasse a bateria concluiria que o filtro estava coberto. O que ele guarda é o
   cruzamento **dentro do mesmo tenant** — duas comandas da mesma barbearia —, e isso exigiu um teste separado (sem o
   filtro, dava para reprecificar item de comanda **fechada** passando o `tab_id` de uma **aberta**, desatualizando
   totais já congelados). Achado da revisão, confirmado por mutação pelo implementador. **Regra: ao cobrir um filtro
   composto, mute cada condição em separado; o `TenantScope` mascara a outra.**

## 2027-01-01 · rotina 08:46 · 0012 T11c

**Afirmações falsas de subagente: 0.** As duas afirmações de peso do disparo foram conferidas por medição independente e se sustentaram: a base de 15/16 consultas (medida por um agente, batendo com o que a T11 registrara) e o resultado de 14/15 (medido de novo por outro agente, sem ver o relatório do implementador). Os seis cenários deram o mesmo número nas duas medições.

**Três correções de registro, todas em documento meu, nenhuma de subagente:**

1. **O plano da T13 dizia "até 2 consultas" e eram até 3.** `AssertAppointmentNotInClosedPeriod` faz até 3 leituras (`AssertAppointmentNotInClosedPeriod.php:14-37`: a entrada `:22`; o fechamento por id `:24`, só quando há `closing_id`; o `exists` `:30-34`), das quais 2 num fechamento comum. O número errado vinha do `03-tarefas.md` e foi repetido pelo painel por três disparos, sempre como "soma até 2". **Regra: número de custo copiado de um plano antigo vale o que vale um `não verificado` — confira no arquivo antes de repetir, sobretudo quando ele é o que decide se a tarefa cabe no teto.**

2. **O painel afirmava que a 0015 T13 "soma até 2 consultas ao fechamento", e isso não se confirmou.** O projetista foi ao plano do caixa e achou o contrário: `CloseTab.php` fica fora do diff daquela tarefa (`docs/planos/caixa-diario/03-tarefas.md:598,620`), o pagamento é registrado **antes** e fora do `CloseTab::handle` (`:610-611`) e o gate dela é **relativo** (dinheiro = Pix + 1, `:599`). A origem do "até 2" ficou **não verificada**. Efeito prático: por três disparos o painel listou a 0015 T13 como travada pelo teto, e ela pode não estar. **Regra: "a tarefa X soma N consultas" é afirmação sobre código e precisa de `arquivo:linha` do plano ou do código, como qualquer outra; sem isso não entra no painel como bloqueio.**

3. **Ponteiros `arquivo:linha` vencidos por causa desta própria tarefa.** O bug aberto B-0044 e três linhas do `03-tarefas.md` apontavam a recusa por data para `MarkBookingRequestCompleted.php:26`, que depois do corte é parte do `return`. Achado pela revisão e corrigido nos quatro lugares. **Regra: tarefa que move uma regra de arquivo tem de varrer quem a citava por linha — o quadro de bugs inclusive.**

**Uma lição de método (não é alucinação, é limite de ferramenta que eu precisava ter previsto):**

4. **Mandei o revisor refazer as mutações "numa cópia fora do repositório", e ele não tem ferramenta para isso.** O `linkcut-revisor` só alcança `git diff`/`log`/`show`, `ls` e `grep`: não roda `php artisan test`. Ele **disse isso com todas as letras** em "o que eu NÃO verifiquei", o que é o comportamento certo, mas metade do que pedi era impossível de cumprir. As provas de queda executadas vieram do implementador, com saída real do PHPUnit; a revisão as confirmou só por leitura. **Regra: prova de mutação executada se pede a quem roda a suíte (implementador ou verificador); do revisor se pede o julgamento de se o assert prova o que diz — e, quando a prova executada importar, mande o verificador refazê-la em contexto novo.**

## 2027-01-01 (rotina 13:46, 2º disparo) — 0012 T12
**Nenhuma afirmação falsa de subagente.** Duas coisas valem registro, e as duas são do mesmo tipo: **teste que passava sem provar o que o nome dele diz.**

5. **Um caso de teste cujo nome negava a regra de hoje.** `WalkInTabTest::invalidItems()` tinha `'tip is not offered yet'`, escrito quando a gorjeta não existia. A T12 passou a oferecer a gorjeta e o caso **seguiu verde**, porque a recusa da forma foi pendurada no mesmo campo (`kind`) que ele afirmava. Não era assert vazio — ainda provava que gorjeta com `ref_id` e sem valor é recusada — mas provava **só a chave do campo**, nunca o motivo, sob um nome que nega a regra. Achado pela revisão, renomeado e o motivo passou a ser afirmado. **Regra: tarefa que passa a oferecer o que um teste chama de "não oferecido ainda" tem de varrer os nomes dos casos dos provedores que tocam aquele campo — um nome que virou mentira é pior que um teste faltando, porque parece cobertura.**
6. **A trava das escritas novas não era guardada por teste nenhum, e isso se repetiu pela segunda vez em dois disparos.** As duas Actions novas pedem `lock: true` e dizem "the lock comes first" em comentário, mas **trocar por `false` deixava a suíte inteira verde**: o provedor de `CloseTabConcurrencyTest` listava só `close`, `add item` e `remove item`, e ninguém o atualizou. É a mesma forma do que a T11c já tinha mostrado (a conferência estar **dentro da transação** não era pega por teste nenhum): **propriedade invisível no resultado**. O que a corrige é sempre o mesmo gesto — acrescentar a entrada no provedor que já existe para isso. **Regra (repetida, e agora com duas ocorrências): escrita nova num domínio que tem provedor de concorrência entra no provedor na mesma tarefa, e a prova é a mutação (`lock: false` tem de derrubar exatamente os casos novos), nunca a leitura do comentário.**

**Uma correção de registro, em documento meu:**

7. **O painel vinha chamando a 0012 T12 de "bloqueada pelo gate de 15 consultas" e o `00-status.md` dizia que a rotina a pularia.** Depois da T11c isso deixou de valer (o fechamento com desconto voltou a 15), e o próprio relatório de 01/01 08:46 já dizia que ela estava aberta — mas o "Próximo passo" do `00-status.md` continuou com o texto antigo, que manda pular a T12 e ir para a T13. Corrigido neste disparo. **Regra: tarefa que destrava outra tem de editar o "Próximo passo" do `00-status.md`, não só a linha da tarefa e o painel.**

## 2027-01-01 (rotina 18:46, 3º disparo) — 0012 T14
**Nenhuma afirmação falsa de subagente.** O que apareceu foi **um erro meu de endereçamento**, um **teste que passava
com o defeito** e uma **tabela de registro desatualizada há seis dias**.

**Erro de método, meu, e é a segunda ocorrência da mesma forma em dois disparos:**

8. **Mandei o `linkcut-verificador` editar um arquivo para refazer uma mutação, e ele não tem ferramenta de escrita.**
   O agente é "somente validação local" (`Read`, `Grep`, `Glob`, `Bash`): não tem `Write` nem `Edit`. Ele **recusou com
   a razão certa**, mediu a base antes de parar e devolveu exatamente o que dava para devolver — comportamento correto,
   pedido impossível. É a **mesma falha do item 4** (pedi ao revisor prova executada, que ele não pode dar), só que
   espelhada: daquela vez pedi execução a quem só lê, desta vez pedi escrita a quem só roda. A regra do item 4 resolvia
   metade do problema e eu a apliquei pela metade. **Regra corrigida, e agora por ferramenta, não por papel: antes de
   montar o prompt, confira o que o agente tem em `.claude/agents/`. Mutação = editar + rodar, e só o
   `linkcut-implementador` faz as duas coisas; o verificador roda mas não edita; o revisor não faz nenhuma das duas.
   Para ter mutação executada e independente ao mesmo tempo, use uma instância NOVA de implementador, que é o que
   funcionou aqui** — ela mutou, mediu, restaurou e conferiu o sha256.

**Teste que passava com o defeito (achado e corrigido dentro da tarefa):**

9. **A primeira versão do teste do modo do desconto passava mesmo com o bug que ela deveria pegar.** O defeito era o
   formulário voltar sozinho de "Porcentagem" para "Valor" depois de aplicar uma porcentagem, porque o `:key` incluía o
   valor do desconto e remontava o componente. O teste lia o rádio **antes** da remontagem, ou seja, **um nó que já não
   estava na tela**, e por isso via o estado antigo e passava. O implementador percebeu sozinho, reescreveu para
   reconsultar o rádio depois de aplicar, e **relatou a correção em vez de entregar o teste verde em silêncio**.
   **Regra: teste de estado de componente que é remontado tem de reconsultar o nó depois da ação — ler a referência
   capturada antes prova o passado. E vale a pergunta de rotina em toda asserção de UI: "este assert cairia se eu
   desfizesse a correção?", que é o que pegou este.**

**Correção de registro, em documento meu (a mais antiga até agora):**

10. **A tabela "Ordem, esforço e dependências" do `comanda/03-tarefas.md` estava parada em 24/12.** Dez linhas ainda
    diziam `⏳` para tarefas concluídas havia dias — T4b, T5, T6, T7, T7b, T8, T9, T11 e T12 — e a parada do dono antes
    da T6 continuava aberta, embora tenha sido cumprida em 27/12. Os disparos anteriores (eu incluído) vinham marcando
    só o **título** de cada tarefa, que é o que o `task_board.py` lê, e a tabela de cima, que é o que **uma pessoa** lê
    primeiro ao abrir o arquivo, ficou para trás. Ninguém foi enganado porque o quadro gerado estava certo, mas o
    documento contradizia o quadro. Corrigido nas dez linhas neste disparo. **Regra: quando um arquivo tem duas
    representações do mesmo estado — uma para a ferramenta, outra para a pessoa — a tarefa atualiza as duas, ou uma
    delas vira mentira em silêncio. O alvo do script não é o alvo do leitor.**

11. **Reescrevi a linha "Fila da rotina" do painel e o quadro passou a apontar uma decisão que não tinha nada a ver.**
    O `task_board.py` lê a ordem da fila por
    `re.search(r"\*\*Fila da rotina:\*\*\s*([0-9 →]+)", panel)` (`scripts/task_board.py:96`): ele exige **dígitos, espaços
    ou setas imediatamente depois do rótulo**. Eu escrevi `**Fila da rotina:** **0015 Fase C** → (0012 F3 bloqueada)`,
    começando por `**`, então a busca não casou, a fila virou lista vazia e o quadro anunciou
    `next={'decision': '0013', 'id': 'T0'}` — uma decisão que eu nem toquei. **O script não reclamou**: fila vazia é um
    estado válido para ele, e o "próximo" caiu num padrão qualquer. Só peguei porque li a saída. Corrigido voltando a
    linha para `0015 → 0012` seguido da explicação em prosa, e o quadro voltou a `next={'decision': '0015', 'id':
    'T13'}`. **Regra: a linha da fila é entrada de máquina antes de ser texto — os números vêm primeiro, crus, e
    qualquer ênfase ou parêntese vai depois. E a saída do `task_board.py` se lê: o `next=` é a conferência de que o
    painel continua legível para ele, não um enfeite do log.**

12. **A revisão (opus) sugeriu um conserto que faria o teste falhar.** No menor 1 da T13 da 0015 ela pediu para fixar
    `assertSame([200, ...array_fill(0, 9, 409)], $statuses)`. O status de sucesso real da rota é **201**: o controller
    devolve um `Data` e o `ResponsableData` responde `HTTP_CREATED` em POST
    (`backend/vendor/spatie/laravel-data/src/Concerns/ResponsableData.php:66-68`). Com 200 o teste cairia na 1ª posição —
    e o achado era **justamente** que aquela posição nunca podia falhar. Peguei porque o prompt do ciclo mandava conferir
    o status **na fonte** em vez de confiar no número do prompt; o implementador conferiu e corrigiu para 201, e a própria
    revisão confirmou o erro no adendo. **Regra: conserto sugerido por subagente é hipótese, não receita — o valor
    literal (status, código, chave de texto) se confere na fonte antes de entrar no teste, ainda mais quando o achado é
    sobre o teste mentir.**

13. **A mesma revisão subestimou o alcance das guardas em dois pontos, por leitura.** Previu que a mutação da guarda do
    restante mínimo derrubaria **3** casos: caíram **4** (o AC58 também a carrega, porque depois do `reopen` o restante é
    0). E juntou o caso `card without kind` no bolo dos `ProhibitedUnless`, quando quem o segura é o `RequiredIf`. Nenhuma
    das duas é afirmação falsa sobre o código — são enumerações incompletas do que uma mutação derruba, e as duas foram
    para o lado seguro (mais proteção do que o afirmado). Registro porque é o limite da técnica: **rastrear a guarda por
    leitura diz que o teste cai, não quantos casos caem nem quais.** A execução é que responde isso.

## 2027-01-02 · rotina 13:46 · módulo 9 projetado (0016)

Disparo sem código: os achados abaixo são de **afirmações sobre o código dentro da spec**, pegas pelos dois gates de
projeto (auditoria de DS e quebra em tarefas) antes de qualquer implementação. É o melhor lugar possível para pegá-las.

14. **O projetista (fable) afirmou três coisas sobre o front que não eram verdade, todas do mesmo tipo: "não existe".**
    Escreveu que "não há selo/badge" e que o selo seria texto simples; há um **padrão inline de selo** em uso
    (`CashierHistoryView.vue:224`). Escreveu que o `ChoiceChips` teria uma opção **desabilitada** na Fase C; o componente
    **não aceita** opção desabilitada (`ChoiceChips.vue:2-5`), e isso virou alteração do componente dentro da T25.
    Escreveu `pb-28` como o espaço do menu flutuante; quem cobre o menu é um **espaçador** (`PanelNav.vue:63-64`). As três
    vieram de citação de segunda mão — o mapa e a spec do caixa —, e o próprio projetista avisou disso no "Não
    verificado", o que é o comportamento certo. **Regra: afirmação da forma "não existe componente X" é afirmação sobre
    código e precisa do comando de busca e do resultado, não da ausência de menção no mapa; num módulo com tela, a
    auditoria de DS tem de rodar antes de a spec ser dada por fechada, não depois.**

15. **Duas regras da seção 4 da spec se contradiziam com os próprios ACs dela, e uma delas deixaria um AC impossível.**
    A ordem de conferências punha `COMMISSION_PAYOUT_STALE` **antes** da recusa de total negativo — e como o total
    esperado é sempre ≥ 0 naquele desenho, a recusa nunca seria alcançada e o **AC34 falharia**. A ordem das travas punha
    o caixa e os vales **antes** das comissões, contra a R17, o AC38 e o AC48 da mesma spec. Nenhuma das duas é um
    `arquivo:linha` errado: são **incoerências internas** de um documento de 51 ACs escrito de uma vez. Quem pegou foi a
    quebra em tarefas, ao tentar transformar a seção 4 em passos executáveis. **Regra: a spec não é prova de si mesma —
    quebrar em tarefas é o gate que testa a coerência entre as regras e os ACs, e o que ele corrigir vira errata no
    `00-status.md` em vez de edição silenciosa da spec.**

16. **O orquestrador (eu) mandou a auditoria de DS conferir se "`ToggleSwitch` existe".** A própria spec já trazia
    `F/components/ui/ToggleSwitch.vue:18` na lista do que reaproveitar: era pergunta já respondida no arquivo que eu tinha
    lido. Custo pequeno, mas é trabalho pedido duas vezes. **Regra: antes de pedir a um subagente que confira se algo
    existe, procure a afirmação na seção "o que já existe e será reaproveitado" da spec — o que estiver lá com
    `arquivo:linha` se confere de graça.**
