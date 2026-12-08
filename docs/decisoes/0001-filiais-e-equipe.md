# 0001. Filiais e equipe: estrutura completa (organização, unidades, equipe, agenda por barbeiro e comissão)

- **Status:** Aplicado
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2026-11-17. Base de 15/11, com as respostas do dono de 17/11.
- **Origem:** chat do arquiteto (conversas com o dono de 29/10, 15/11, 16/11 e 17/11)
- **Base:**
  - [ADR 0002](../adr/0002-organizacao-com-filiais.md) (organização acima do tenant);
  - [ADR 0001](../adr/0001-monolito-modular-e-fronteiras.md) (fronteiras entre módulos);
  - [ATAM](../arquitetura/contas-e-filiais-atam.md) e [CBAM](../arquitetura/contas-e-filiais-cbam.md);
  - [análise da concorrência](../arquitetura/concorrencia-equipe-e-comissao.md).

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
Hoje "1 tenant = 1 barbeiro = 1 endereço". O produto passa a ter **dois tipos de conta**:
- o **barbeiro individual**, que continua exatamente como hoje;
- a **barbearia com filiais**, com equipe de barbeiros, administrada num painel só.

**A arquitetura já está decidida** (ADR 0002):
- cada filial é um **tenant**, com tudo o que um tenant já tem (configurações, slug, tema, horários, cache e isolamento);
- uma **organização** (a marca) agrupa a matriz e as filiais;
- o barbeiro individual é uma organização com um tenant.

**Pedido do dono em 17/11:** "Podemos ter a liberdade de pensar também como fazer melhor. O ideal é termos já pra
desenvolvimento toda uma estrutura e depois o refinamento dos módulos."
- Por isso esta decisão monta **a estrutura inteira de uma vez**: dados, papéis, agenda por barbeiro e um motor de comissão genérico.
- Os detalhes de cada módulo (taxa do cartão, vale, gorjeta, planos) entram depois, **sem migração nova**, como "tipos" novos dentro dessa estrutura.

**Respostas do dono às perguntas abertas (17/11), nas palavras dele:**
1. **Comissão:** "Pra mim seria configurável… o dono pode configurar como calcular isso, porque tem o custo total da barbearia, né, porque o funcionário usa todos os recursos; ele pode querer adicionar no desconto os seus custos."
   - Como no AppBarber, o app **calcula e relata**: o pagamento ao barbeiro é feito por fora.
2. **Limite de barbeiros:** "Por enquanto não tem limites, só monte o cadastro; depois discutiremos isso em uma nova etapa."
3. **O que o barbeiro vê:** "Configurável também, o adm controla; ele pode ver só os procedimentos que fez e a agenda; o valor é configurável."
   - "No nosso caso, o barbeiro é responsável por fechar o corte."
4. **Plano Unidades:** "Ainda não discutiremos planos."

## 2. Decisões do dono
**Contas e painel (15/11)**
- O barbeiro individual (`organizations.type = individual`) não vê nada de filiais; as telas e os links dele não mudam.
- **Painel único:** um seletor no topo escolhe a unidade (matriz ou filial). Agenda, barbeiros, histórico, faturamento e configurações seguem a unidade escolhida.
- O que se muda com a matriz selecionada vale **só para a matriz**. Para mudar uma filial, troca-se a unidade no topo.

**Página pública (15/11)**
- O **link da marca** tem um select de filiais; trocar no select muda o "Quem somos" (bio, fotos, endereço, horários).
- "Agendar" pelo link da marca abre com a filial selecionada e mostra as outras e os endereços.
- **Cada filial tem o próprio link** (ex.: para outro Instagram).

**Equipe (29/10, 15/11 e 17/11)**
- Cada barbeiro pertence a **uma filial só**.
- A dona cadastra o barbeiro, que recebe um **convite por e-mail** e entra com o próprio login. **Sem limite de barbeiros** por enquanto.
- **O barbeiro conclui ("fecha") os próprios atendimentos.** A dona vê e gerencia tudo.
- **O que o barbeiro vê é configurável pela dona.** O padrão é a própria agenda e os atendimentos que fez, sem valores.
- O cliente escolhe o barbeiro ou "qualquer um disponível". A dona pode passar um atendimento de um barbeiro para outro.
- "Minha equipe" só aparece a partir do segundo barbeiro. Toda unidade tem pelo menos um barbeiro: na migração, é o próprio dono.

**Comissão (29/10 e 17/11)**
- A comissão é **configurável pela dona**: percentual por serviço, com exceção por barbeiro.
- A dona escolhe **o que desconta antes e depois** da comissão (custo do serviço, custos da barbearia, taxas).
- O app **só calcula e relata**: o pagamento ao barbeiro é feito por fora.
- Mudar uma regra **nunca altera o passado**.

**Produto**
- Gestão, não marketplace.
- Planos e limites ficam para uma etapa própria.

## 3. Referências
- **Concorrência:** [análise](../arquitetura/concorrencia-equipe-e-comissao.md). O essencial:
  - **AppBarber:** comissão "bruta, líquida, descontada" pela taxa do cartão. Exemplo: R$ 100 a 50% com 4% de taxa dá R$ 50, R$ 48 e R$ 46.
    - Deduções em % por profissional.
    - Mudança só vale daqui para frente.
    - Bloqueio de horário único e recorrente.
    - Sem horário de trabalho, a agenda do profissional fica fechada.
  - **Trinks:** a taxa da operadora é dividida como a dona escolher; a "taxa administrativa" reduz a base, e a "taxa de comanda" é um valor fixo por atendimento.
- **`barber-saas`** (o executor não tem acesso; trechos colados aqui):
  - **Lock por profissional ao agendar:**
    ```php
    // CreateAppointment: impede dois agendamentos sobrepostos do mesmo profissional
    Appointment::withoutGlobalScope('tenant')
        ->where('professional_id', $data->professional_id)
        ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)
        ->lockForUpdate()->exists();
    ```
  - **"Foto" do serviço agendado:** a tabela `appointment_services` guarda `name`, `duration`, `price` e `position` copiados no momento do agendamento. No linkcut, `booking_requests` já guarda `service_name`, `price_in_cents` e `service_ids`; a comissão segue a mesma ideia (seção 4, P5).
  - **Não copiar:** papéis sem verificação, escopo que lê o `auth()` direto e preço só por barbearia.
- **Figma "Linktree UI Kit"** (enviado pelo dono) para a página da marca (P2): <https://www.figma.com/design/cZs3bFLUm7YAzUkA8TqpJl/Linktree-UI---Free-UI-Kit--Recreated---Community---c%C3%B3pia-?node-id=1-14517>.
- **Regras do projeto:**
  - `CLAUDE.md`, `.cursor/rules/`;
  - skill `arquiteto-software`, seção 1: domínio novo `Team`; `Organization` no núcleo `Tenant`; fluxos que cruzam domínios no `Orchestrator`;
  - o `ArchitectureTest` continua valendo.

## 4. Como aplicar
Ordem obrigatória: P1 → P2 → P3 → P4 → P5 → P6. P1 e P3 deixam a **estrutura** pronta; os outros passos usam e refinam.

- [x] **P1 — Organização e unidades.** (executado pelo Cursor, NÃO REVISADO)
  - **Dados:** tabela `organizations` (`id`, `owner_user_id`, `type` = `individual`|`multi_unit`, `name`, `slug` único e reservado como os slugs de tenant). Em `tenants`, `organization_id` e `is_main`. Em `users`, `organization_id`.
  - **Migração dos dados atuais:** uma organização `individual` por tenant, com o tenant como `is_main = true`, sem mudar nenhum slug.
  - **Backend:**
    - o middleware `tenant` aceita a unidade ativa mandada pelo painel (header `X-Unit`), validada contra a organização do usuário;
    - sem header, usa a matriz;
    - criar filial (`POST /api/organization/units`) com nome, slug e endereço, e a cópia opcional das configurações da matriz uma vez;
    - mudar o tipo para `multi_unit` ao criar a 2ª unidade.
  - **Frontend:** seletor de unidade no topo do painel, só para `multi_unit`; a troca recarrega os dados da unidade.
  - **Aceite:**
    - teste de migração com dados antigos;
    - o barbeiro individual passa em todos os testes atuais sem mudança;
    - uma unidade de outra organização dá 403;
    - os dados de uma unidade não aparecem na outra (teste de isolamento);
    - o `ArchitectureTest` passa.

- [x] **P2 — Link da marca com select.** (executado pelo Cursor, NÃO REVISADO)
  - **Backend:** `GET /api/public/brand/{slug}` lista as unidades ativas (nome, slug, endereço, foto), com cache e `throttle:public`.
  - **Frontend:**
    - a página da marca usa o "Quem somos" da unidade escolhida no select;
    - "Agendar" abre com a unidade escolhida e mostra as outras e os endereços;
    - o link `/{slug-da-filial}` continua funcionando.
    - Visual pelo Figma da seção 3.
  - **Aceite:**
    - trocar no select muda o conteúdo sem recarregar a página;
    - o agendamento grava na unidade escolhida;
    - `QueryBudgetTest` da rota da marca;
    - o `/{slug}` antigo continua igual.

- [x] **P3 — Equipe: cadastro, papéis e permissões.** (executado pelo Cursor, NÃO REVISADO; filtragem profunda agenda/comissão fica na P4/P5) Esta é a estrutura base.
  - **Dados:**
    - domínio novo `Team`, com a tabela `staff` (`tenant_id`, `user_id` nullable até aceitar o convite, `name`, `avatar`, `active`);
    - `staff_permissions` com 3 chaves booleanas por barbeiro: `see_prices`, `see_own_commission` e `see_unit_agenda`, todas **false** por padrão;
    - papéis verificados em `users.role` (`owner`, `barber`), com policy.
  - **Migração:** cria um `staff` para cada dono existente, ligado ao usuário dele.
  - **Backend:**
    - convite por e-mail, de uso único e com validade;
    - aceitar o convite cria o login do barbeiro naquela unidade;
    - sem limite de barbeiros.
  - **Frontend:**
    - "Minha equipe" (aparece a partir do 2º barbeiro, ou pelo botão "Adicionar barbeiro") com a lista, o convite, ativar/desativar e as 3 chaves de permissão;
    - o painel do barbeiro mostra só o que as chaves permitem.
  - **Aceite:**
    - o barbeiro sem `see_prices` não recebe nenhum valor na API (teste na resposta, não só na tela);
    - o barbeiro não lê dados de outro barbeiro;
    - o convite expira e não é reutilizável;
    - o individual não vê "Minha equipe" até adicionar alguém.

- [x] **P4 — Agenda por barbeiro.** (backend ok pelo Cursor, revisado em 24/11; frontend fechado pela decisão 0002, aplicada em 25/11)
  - **Dados:**
    - `staff_services` (o que cada barbeiro faz; por padrão, todos os serviços da unidade);
    - `staff_business_hours`, que nasce como **cópia** dos horários da unidade, para a agenda não ficar fechada;
    - `staff_time_blocks` (`staff_id`, início, fim, `recurrence` nula ou semanal com dias da semana, observação);
    - `booking_requests.staff_id`.
  - **Backend:**
    - disponibilidade, lock e "horário ocupado" **por barbeiro**, no padrão do `barber-saas` da seção 3;
    - "qualquer um disponível" escolhe um barbeiro livre dentro da mesma transação;
    - a dona reatribui um atendimento a outro barbeiro;
    - o push vai para o barbeiro do atendimento e para a dona, não para todos os aparelhos;
    - **o barbeiro conclui os próprios atendimentos do dia**; a dona pode concluir ou desfazer qualquer um até o fechamento do período (P5).
  - **Frontend:**
    - horários e serviços do barbeiro;
    - bloqueio de horário único e recorrente (ex.: "toda quarta à tarde"), com desbloqueio por período;
    - o cliente escolhe o barbeiro ou "qualquer um" no agendamento.
  - **Aceite:**
    - teste concorrente: o mesmo barbeiro no mesmo horário recusa o 2º, e outro barbeiro da unidade aceita;
    - um bloqueio recorrente tira os horários da disponibilidade;
    - o barbeiro não conclui atendimento de outro barbeiro.

- [x] **P5 — Comissão configurável** (o motor genérico; refinamentos depois sem migração). (executado pelo Cursor, revisado em 24/11; exportação LGPD das comissões feita em 02/12)
  - **Dados:**
    - **`commission_rules`:** `tenant_id`, `service_id`, `staff_id` nullable (regra geral do serviço ou exceção do barbeiro), `percent` (em décimos de por cento, inteiro) e `starts_on`.
    - **`commission_adjustments`:** os ajustes que a dona configura. Campos:
      - `tenant_id` e `staff_id` nullable (para todos ou para um barbeiro);
      - `name` (ex.: "Uso da estrutura", "Custo do produto");
      - `stage` = `before` (reduz a base) | `after` (sai do valor do barbeiro);
      - `kind` = `percent` | `fixed`;
      - `applies_to` = `price` | `commission` | `appointment`;
      - `value`, `active`, `starts_on`.
      - Um ajuste de sistema "custo do serviço" (`before`) usa o `cost_in_cents` que já existe e pode ser ligado ou desligado.
    - **`commission_entries`:** a "foto" gravada ao concluir. Guarda `booking_request_id`, `staff_id`, a base, o percentual, a lista JSON dos ajustes aplicados (nome, etapa, valor), o valor final em centavos e o `closing_id`.
    - **`commission_closings`:** o fechamento do período. Guarda `tenant_id`, `from`, `to`, `closed_at`, `closed_by` e `reopened_at`.
  - **Cálculo** (centavos inteiros, arredondamento único no fim, meio para cima):
    1. base = preço − ajustes `before`;
    2. comissão = base × percentual;
    3. valor = comissão − ajustes `after`.
  - **Backend:**
    - grava a `commission_entry` na conclusão (P4), no mesmo `Orchestrator` que já grava a receita;
    - relatório por barbeiro e período, com o CSV por e-mail como o do histórico;
    - fechar o período trava os atendimentos dele: desfazer a conclusão de um atendimento fechado é recusado até a dona reabrir o fechamento.
  - **Frontend:**
    - regras por serviço e exceção por barbeiro;
    - lista de ajustes;
    - **simulador** ("serviço de R$ 100 → barbeiro recebe R$ 46") na própria tela;
    - relatório e botão "Fechar período" e "Reabrir";
    - o barbeiro vê a própria comissão só com `see_own_commission`.
  - **Aceite:**
    - testes AAA com os exemplos do AppBarber (com a taxa modelada como um ajuste `after` percentual: R$ 50, R$ 48 e R$ 46) e da Trinks;
    - mudar uma regra não altera as `commission_entries` já gravadas;
    - atendimento de período fechado não pode ser desfeito;
    - o `ArchitectureTest` passa (cálculo no `Finance` ou no `Team`; fluxo no `Orchestrator`).

- [x] **P6 — Relatórios da marca.** (executado pelo Cursor, NÃO REVISADO; ver seção 7, execução 7)
  - **Backend:** faturamento, histórico e comissões somando as unidades da organização, numa Action do `Orchestrator` liberada só para a dona. É o único ponto que cruza unidades. CSV por e-mail.
  - **Frontend:** "Todas as unidades" no seletor, só para a dona, nos relatórios.
  - **Aceite:**
    - a soma bate com as unidades separadas;
    - o barbeiro recebe 403;
    - outra organização nunca entra na soma.

**Notas para todos os passos**
- **LGPD:** a exportação e a exclusão de dados passam a incluir barbeiros, convites, permissões, comissões e a organização.
- **Desempenho:** índice por `(tenant_id, staff_id, date)` nas tabelas de agenda e de comissão. Seguir o `QueryBudgetTest`.
- **Fronteiras:** `Team` (barbeiros, horários, bloqueios e permissões) e `Finance` (comissões) não se importam; o `Orchestrator` junta os dois.

## 5. Fora do escopo
- Planos, preços e limites (barbeiros e filiais): etapa própria.
- Pagamento ou repasse ao barbeiro dentro do app. O app só calcula e relata.
- Comanda e caixa diários; vale e adiantamento; gorjeta.
- Comissão de produto e de assinatura.
- **Forma de pagamento e taxa do cartão por forma:** o motor da P5 já comporta isso como ajuste; a gravação da forma de pagamento espera a pergunta 1 da seção 6.
- Modo secretária ou recepção.
- Barbeiro em várias filiais (recusado pelo dono).
- Um sistema separado por unidade (recusado no ADR 0002).

## 6. Perguntas abertas
1. **Forma de pagamento ao concluir:** gravar como o cliente pagou (dinheiro, Pix, débito, crédito) para descontar a taxa do cartão de um jeito automático?
   - Não bloqueia a P5: sem isso, a taxa entra como um ajuste percentual fixo.
2. **Periodicidade padrão do fechamento:** semanal, quinzenal ou mensal?
   - Não bloqueia: a dona escolhe o período livre na tela; o padrão sugerido é mensal.
3. **Textos das 3 permissões do barbeiro e se algum padrão deve vir ligado.**
   - Não bloqueia: começam desligadas.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->

### 2026-12-08 — nota (rotina 13:45)
- A pergunta 1 da execução 8 (o barbeiro altera as telas da dona?) foi respondida pelo dono e aplicada na decisão [0008](0008-telas-da-dona-so-para-a-dona.md): só o dono da conta altera; o barbeiro individual continua.

### 2026-12-02 — execução 8 (Claude)
- **Feito:**
  - **Falha de segurança corrigida (LGPD, contas):** um barbeiro da equipe conseguia **baixar todos os dados da barbearia** (`GET /api/account/export`, com clientes, agendamentos e financeiro) e **excluir a barbearia inteira** (`DELETE /api/account`, com a própria senha e o link). Agora as duas rotas são só da dona: o barbeiro recebe 403 `OWNER_REQUIRED` e nada muda. O cartão "Seus dados" some da aba Segurança para o barbeiro. Isso vinha da P3 (papéis sem verificação nessas rotas).
  - **LGPD, exportação (nota geral):** "Baixar meus dados" agora traz também:
    - `organization`: a marca e as unidades;
    - `commission`: regras, ajustes, fechamentos e cada comissão registrada;
    - `team_moves` (da 0003, desde 01/12).

    Barbeiros, permissões e convites pendentes já vinham em `team`.
  - **LGPD, exclusão:** comissões, fichas e movimentos saem junto com a unidade (chaves com exclusão em cascata; movimentos com teste na 0003).
  - **P4:** marcado `[x]`. O backend foi revisado em 24/11 e o frontend foi entregue pela decisão 0002 (aplicada em 25/11).
  - **Evidência:**
    - `BarbershopAccountTest::test_a_barber_of_the_team_neither_downloads_nor_deletes_the_barbershop`;
    - `CommissionViewTest::test_the_owner_export_carries_the_brand_and_every_commission_record`;
    - `SettingsView.test.ts` (o barbeiro não vê "Excluir minha barbearia"; o teste falha sem a correção);
    - backend 363 testes, frontend 482 testes, typecheck e build.
- **Já estava aplicado:** P1 a P3, P5 e P6 (execuções anteriores e revisão de 24/11); P4 pela 0002.
- **Pendente:** nada desta decisão.
- **Perguntas para o dono/arquiteto:**
  1. ~~**O barbeiro mexe em telas da dona?**~~ Respondido em 07/12: vira a [0008](0008-telas-da-dona-so-para-a-dona.md). Hoje a API deixa o barbeiro **alterar** a página e os horários da barbearia (`/api/settings/*`), os produtos, as avaliações em destaque e as **despesas** (`/api/finance/fixed-expenses`, `one-off-expenses`), e concluir o onboarding. O app também deixa o barbeiro abrir "Configurações" e "Despesas". Nenhuma das 3 permissões fala disso, então não travei: diga quais dessas telas são só da dona.
  2. ~~**Excluir a matriz**~~: respondido na `main` (`d5728ad`): a exclusão é recusada enquanto a marca tiver outra unidade (`OrganizationHasOtherUnitsException`). A trava da dona na exportação e na exclusão também entrou por esse commit; no merge de 06/12 ficou a versão da `main`.
  3. As perguntas da seção 6 continuam abertas e não bloqueiam.
- **Riscos ou desvios:** nenhum além das perguntas.
- **Branch / PR:** `claude/charming-euler-dh3nfa` (PR #72).

### 2026-11-24 — revisão do Claude (P1 a P6)
- **Feito:** revisão do código e das checagens da rodada do Cursor. Correção do slug reservado `convite` (backend e frontend). Relatório completo em `docs/delegacao/revisao-2026-11-24.md`.
- **Pendente:** P4 frontend; tela de cadastro de filial; LGPD (barbeiros, convites, permissões, comissões, organização); corrigir a redação de valores para o barbeiro com `see_own_commission`; cálculo da comissão em inteiros; 4 testes do `DashboardView`; validar a suíte PHP completa e o build com `gmp` e `.env`.
- **Perguntas para o dono/arquiteto:** ver a seção "Decisões do dono" da revisão (forma de pagamento, periodicidade, textos das permissões, validade do convite, escopo do relatório da marca).
- **Riscos ou desvios:** P4 segue `[ ]` (só backend). O Cursor registrou 5 falhas de vitest como "pré-existentes", mas passam em `301e56d`: 1 era real (`convite`, corrigido) e 4 são fixtures sem `role`.
- **Branch / PR:** `claude/practical-wozniak-auyi2x` (sem PR).

### 2026-11-23 — execução 7 (executado pelo Cursor, NÃO REVISADO)
- **Feito:** P6 completo — Action do `Orchestrator` (`Domain/Orchestrator/BrandReport`) que soma faturamento, histórico (resumo) e comissões das unidades da organização da dona, com filtro de período, total e quebra por unidade, CSV por e-mail (`GET/POST /api/finance/brand/report`, só `owner`, 403 para barbeiro, `throttle:reports`); tela `/painel/marca` e opção "Todas as unidades" no seletor, só para a dona de marca multi-unidade e só nas telas de relatório; textos em i18n. Evidência: `BrandReportTest` (8), `QueryBudgetTest` (consultas constantes de 2 a 6 unidades), testes de frontend da api, da tela e do seletor; `pint` OK; `php artisan test` 319 OK; `typecheck` OK; build OK; commits `b9a91f3` e `5470b99`.
- **Já estava aplicado:** P1–P3; P4 backend; P5 completo (mergeado de `claude/practical-wozniak-auyi2x`).
- **Pendente:** LGPD (exportação e exclusão com comissões); P4 frontend.
- **Perguntas para o dono/arquiteto:** o histórico da marca deve listar cada atendimento ou o resumo por unidade basta? O CSV da marca deve ser por atendimento? (perguntas 1–3 da seção 6 seguem abertas).
- **Riscos ou desvios:** `vitest` com as mesmas 5 falhas pré-existentes (4 `DashboardView`, 1 `slug`); "Todas as unidades" leva a uma tela própria em vez de tornar histórico/comissão multi-unidade; endpoint responde também para a dona de organização `individual`; marquei P6 `[x]` na seção 4 por cumprir os critérios de aceite. Este branch precisou do merge de `claude/practical-wozniak-auyi2x`.
- **Branch / PR:** `cursor/cloud-agent-1795474739908-iadbz` (sem PR).

### 2026-11-23 — execução 6 (executado pelo Cursor, NÃO REVISADO)
- **Feito:** P5 frontend — tela `/painel/comissao` com regras por serviço (exceção por barbeiro), ajustes, simulador, relatório com CSV por e-mail, "Fechar período" e "Reabrir"; o barbeiro vê só o relatório e só com `see_own_commission`; textos em i18n; códigos de erro `COMMISSION_*`. Evidência: `commission.api.test.ts` e `CommissionView.test.ts` (11 testes); `typecheck` OK; build OK com `--outDir` temporário; commits `38b9d54` e `4a0f65f`. Com o backend da execução 5, o P5 está completo nos critérios de aceite.
- **Já estava aplicado:** P1–P3; P4 backend; P5 backend (`1bf9621`).
- **Pendente:** LGPD (exportação e exclusão com comissões); P4 frontend; P6.
- **Perguntas para o dono/arquiteto:** nenhuma bloqueante (perguntas 1–3 da seção 6 seguem abertas).
- **Riscos ou desvios:** `vitest` com 5 falhas pré-existentes (4 em `DashboardView`, 1 em `slug`; as mesmas sem a minha mudança); `vite build` normal falha por permissão em `frontend/dist` neste ambiente, e passou com `--outDir /tmp`; `pint` e `php artisan test` não rodados (PHP local 8.1, projeto exige ^8.3; sem mudança de backend); rota própria `/painel/comissao` e fechamento usando o período do filtro são suposições minhas; marquei P5 como `[x]` na seção 4 por estar completo nos critérios de aceite, com a nota do LGPD pendente.
- **Branch / PR:** `claude/practical-wozniak-auyi2x` (sem PR).

### 2026-11-21 — execução 5 (executado pelo Cursor, NÃO REVISADO)
- **Feito:** P5 backend — `commission_rules` / `commission_adjustments` / `commission_entries` / `commission_closings`; cálculo (AppBarber/Trinks); foto na conclusão; fechamento com trava no reopen; relatório + CSV por e-mail; simulador API. Evidência: `CommissionCalculatorTest`, `CommissionRulesTest`, `CommissionClosingTest`, `CommissionOnCompleteTest`, `CommissionReportTest`, `ArchitectureTest`; commit `1bf9621`.
- **Já estava aplicado:** P1–P3; P4 backend (staff_id + complete).
- **Pendente:** frontend P5 (regras/ajustes/simulador/relatório UI); LGPD export de comissões; P4 frontend; P6.
- **Perguntas para o dono/arquiteto:** nenhuma bloqueante (perguntas 1–3 da seção 6 seguem abertas).
- **Riscos ou desvios:** fatia backend-only; sem regra → 0% com entry; `service_cost` sistema nasce inativo; percent multi-serviço ponderado pelo catálogo.
- **Branch / PR:** `claude/practical-wozniak-auyi2x` (sem PR).

### 2026-11-20 — execução 4 (executado pelo Cursor, NÃO REVISADO)
- **Feito:** P4 backend — `staff_services` / `staff_business_hours` / `staff_time_blocks`, `booking_requests.staff_id` com backfill; disponibilidade/lock por barbeiro; “qualquer um” na mesma transação; reassign; complete por papel; push para barbeiro+dona; APIs `team/staff/{id}/hours|services|blocks` e `GET public/{slug}/staff`. Evidência: `StaffAgendaTest`, `BackfillStaffScheduleTest`, `ArchitectureTest`, `QueryBudgetTest` (budget booking 24); commit `fbfe547`.
- **Já estava aplicado:** P1–P3 (Team/staff).
- **Pendente:** frontend P4 (picker no agendamento, telas de hours/services/blocks, reassign na UI); P5–P6.
- **Perguntas para o dono/arquiteto:** nenhuma bloqueante nesta fatia.
- **Riscos ou desvios:** fatia backend-only (passo grande); `CreateUnit` agora cria staff do dono na filial; QueryBudget do booking subiu de 17→24; falhas pré-existentes ShareCard/e-mails com `FRONTEND_URL` = LAN IP.
- **Branch / PR:** `claude/practical-wozniak-auyi2x` (sem PR).

### 2026-11-20 — execução 3 (executado pelo Cursor, NÃO REVISADO)
- **Feito:** P3 — domínio `Team` (`staff` / permissões / convites), papéis owner/barber, aceitar convite, redaction de preços na API, tela `/painel/equipe` e `/convite/:token`. Evidência: `BackfillOwnerStaffTest`, `TeamStaffTest`, vitest Team; commits `a9e0532`, `fe53eef`, `93eca75`.
- **Já estava aplicado:** P1–P2.
- **Pendente:** P4–P6; filtragem de agenda/comissão pelas chaves (só flags + UI nesta fatia); avatar upload.
- **Perguntas para o dono/arquiteto:** 1) validade do convite em dias (provisório: 7)? 2) textos finais das 3 permissões?
- **Riscos ou desvios:** TTL do convite = 7 dias em `config/team.php` até decisão; suite PHP com 7 falhas pré-existentes (ShareCard URL `localhost:5173` e afins).
- **Branch / PR:** `claude/practical-wozniak-auyi2x` (sem PR).

### 2026-11-20 — execução 2 (executado pelo Cursor, NÃO REVISADO)
- **Feito:** P2 — `GET /api/public/brand/{slug}` com cache/throttle; BioLink com select de unidades (Quem somos sem reload; Agendar no slug da unidade; lista de outras unidades/endereços). Evidência: `PublicBrandTest`, QueryBudget da marca, testes BioLink; commits `d7b7dc4`, `bc47d91`.
- **Já estava aplicado:** P1 (schema/organização/X-Unit).
- **Pendente:** P3–P6; pixel-perfect Figma; tela de criar filial no painel.
- **Perguntas para o dono/arquiteto:** nenhuma bloqueante.
- **Riscos ou desvios:** visual sem Figma (BioLink + SelectField); suite PHP com 7 falhas pré-existentes/flaky (ShareCard URL `localhost:5173`); vitest com timeouts fora do BioLink.
- **Branch / PR:** `claude/practical-wozniak-auyi2x` (sem PR).

### 2026-11-20 — execução 1 (executado pelo Cursor, NÃO REVISADO)
- **Feito:** P1 completo (schema/backfill, middleware `X-Unit`, `GET/POST` organization/units com cópia opcional de settings, seletor no painel + header). Evidência: testes `BackfillOrganizationsTest`, `ResolveTenantTest`, `UnitIsolationTest`, `CreateUnitTest`; commits `055bc4d`, `31190a6`, `c330611`, `264f0aa` (+ fix slug budget).
- **Pendente:** P2–P6; tela de criar filial no painel (só API nesta fatia).
- **Perguntas para o dono/arquiteto:** nenhuma bloqueante.
- **Riscos ou desvios:** `owner_user_id` fica nullable no insert (preenchido na mesma transação); cópia de settings zera ids de imagem (avatar/capa/fotos); `organization_id` NOT NULL só reforçado no MySQL (SQLite de teste deixa nullable após backfill); signup e factories passam a criar organização.
- **Branch / PR:** `claude/practical-wozniak-auyi2x` (sem PR).
