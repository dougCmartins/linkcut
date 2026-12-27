# Painel do linkcut

Planos, tarefas e registros do projeto, versionados para a rotina diária executar. Conduzido pela skill
`linkcut-orquestrador` (`.claude/skills/`), com os subagentes `linkcut-*` (`.claude/agents/`).

- **Como o trabalho anda:** o dono decide no chat → o módulo ganha `docs/planos/<modulo>/` (spec e `03-tarefas.md`) e
  uma decisão `Decidido` em `docs/decisoes/` → a rotina diária executa até 1 tarefa por dia (2 se forem pequenas),
  roda os gates, faz merge na `main` e atualiza este painel. O módulo só fecha com todas as tarefas ✅.
- **O que a rotina não faz:** decidir pelo dono. Spec em rascunho e perguntas abertas esperam a resposta abaixo.
- **Material bruto de concorrência:** fica só no PC do dev (`~/Documentos/linkcut-plans/concorrencias/`, com cópia dos
  relatórios por módulo no Drive do dono); aqui estão o catálogo (`concorrencia/00-catalogo.md`, F01-F232), as lacunas
  (`concorrencia/01-lacunas.md`) e o agrupamento em módulos e ondas (`concorrencia/02-modulos.md`).

Atualizado: 2026-12-27 (rotina 08:45) · **Sem data-alvo** (decisão do dono de 07/12): a rotina roda **3 vezes por dia** (08:45, 13:45, 18:45)
e o painel mostra a previsão pelo ritmo real, com **margem de 30%**.
Backlog do foco: **~150 dias de tarefa** em 3 ondas (onda 1 ~71 · onda 2 ~41 · onda 3 ~38 + estudo de pagamento); as specs de 07/12 subiram os módulos 5 (2→9) e 6 (5→13).
Previsão inicial: com ~2 tarefas fechadas por dia útil, ~75 dias úteis + 30% ≈ **98 dias úteis (fim de abr/2027)**.
Gargalo real: specs e decisões do dono, que precisam ficar ao menos 2 módulos à frente da rotina.

**Foco:** fechar as lacunas da concorrência (`concorrencia/01-lacunas.md`: tem 17 · parcial 48 · falta 142 · fora 21 · fora? 4 de 232). Esforço = estimativa do orquestrador
(P 1-2, M 3-5, G 6-10 dias), confirmada na spec de cada módulo. A ordem segue dependência e valor, não uma data.

## Em andamento
- **0009 aplicada** (09/12, 13:45): T1-T4 ✅ na `main` (`1507c08`, `6c69d60`, `0c3165e`; relatório `agendar-na-origem/09-relatorio.md`). Só o smoke no navegador fica com o dono (roteiro em `agendar-na-origem/00-status.md`).
- **0005 aplicada** (11/12, 13:45): T1-T8 ✅ na `main` (T8 `4283d5f`; relatório `bloqueios-e-disponibilidade/09-relatorio.md`); k6 da T5 e smokes da T6, T7 e T8 com o dono (roteiros em `bloqueios-e-disponibilidade/00-status.md`).
- **0010 aplicada** (15/12, 13:45): T1-T11 ✅ na `main` (T11 `8889770`; relatório `conta-e-acesso/09-relatorio.md`). Smokes da T4, T6, T8 e T11 com o dono (roteiros em `conta-e-acesso/00-status.md`).
- **0006 aplicada** (16/12, 18:45): T1-T5 ✅ na `main` (T4 `9bfdbc1`; relatório `preco-e-tempo-por-profissional/09-relatorio.md`). Smoke de ponta a ponta (AC34), smoke T3/T4, Lighthouse do link da bio e k6 da T1 com o dono (roteiros em `06-gates-tarefa-5.md` e `-4.md`).
- **0011 aplicada** (24/12, 18:45): 18/18 tarefas ✅ na `main` (T17 `ecdaca3`; relatório `agenda-recorrente-e-encaixe/09-relatorio.md`). Smoke dos três cortes e k6 das T2 e T13 com o dono (roteiro em `agenda-recorrente-e-encaixe/07-revisao-tarefa-17.md`).
- **0012 em execução, T6 aberta** (27/12, 08:45): F1 completa na `main`, T1 a T5 e T4b ✅ (T4b `1d442e7`, T5 `7baa03c`). O ensaio local da conferência deu diferença 0 (`comanda/08-ensaio-conferencia-f1.md`; dados de demonstração, não é produção).
- **0007 aplicada** (24/12, 13:45): 13/13 tarefas ✅ na `main` (T11 `09aa54b`; relatório `agenda-em-grade/09-relatorio.md`). Smoke no aparelho (T8 a T11) e k6 da T2 com o dono.
- **0008 aplicada** (08/12, 13:45): T1-T4 ✅ na `main`. Só o smoke no navegador fica com o dono (roteiro em `telas-da-dona/00-status.md`).
- **0004 aplicada** (07/12): só o smoke no navegador fica com o dono.
- **Bugs (24/12):** B-0014 a B-0017, achados pelo dono, corrigidos na `main` local (sem push). B-0018 (gravação na unidade errada) também corrigido. Abertos novos: B-0019 a B-0024, nenhum alto. Em 25/12: B-0029 corrigido na 0012 T5. Em 26/12: B-0022 corrigido (duas abas); abertos B-0033 (média) e B-0034 (baixa).
- **Bugs (23/12):** B-0009 (barbeiro de filial sem painel) e B-0002 (`composer audit`) corrigidos na `main`. Smoke do dono para o B-0009: entrar como `barbeiro@cortefino.app` em navegador limpo e abrir `/painel`; depois abrir `/pulse` uma vez após o próximo deploy (pacote atualizado).
- **0015 em execução** (26/12, 18:45): Caixa diário, 5/13 tarefas (`caixa-diario/`). T1 (`1a26899`), T2 (`e001ccc`), T3 (`2ddf4d6`, abrir e ver o caixa pela API), T3b (`18f5a8e`, movimentos) e T4 (`43dbde8`, fechar, reabrir e histórico) ✅ na `main`, ainda sem tela. O que resta da Fase A (T5 a T9, 4 dias) não espera ninguém; a Fase B (T10 a T12, 2 dias) espera a pergunta P1 abaixo e a 0012.
- **Fila da rotina:** 0015 → 0012. Quadro de tarefas: [`quadro.md`](quadro.md). (Próximo disparo: pedidos do dono 1 e 2 (seção abaixo), depois 0015 T5; a 0012 T6 está aberta.)
- Ritmo real (medido até 19/12): ~3,3 dias de tarefa por dia útil. Restam **~15,5 dias de tarefa** no foco já decidido (0012: 9,5; 0015: 6), ~4,7 dias úteis + 30% ≈ **6 dias úteis**, Specs executáveis à frente: **2 módulos** (0015, Fase A; 0012, F2 a partir da T6), no mínimo de 2; o próximo a projetar é o 9 (Pagamento de comissão).

## Pedidos do dono para a rotina (26/12, pelo chat)
Na ordem; cada um conta como tarefa no teto do disparo. Ao fechar, apague a linha e registre em `_registros/feitos.md`.
1. **ADR 0004, frase da linha 71 (pequena).** P1 = A: o dinheiro entra no caixa quando o pagamento é registrado. `linkcut-projetista` aplica `caixa-diario/07-adr-rascunho.md` no ADR e ajusta a spec e as tarefas T10 a T12 do caixa.
2. **Atualizar `nesbot/carbon` e `spomky-labs/pki-framework` (pequena, fecha o B-0010).** `linkcut-implementador` em sonnet: `composer update` só desses dois pacotes; `composer audit --no-dev` com saída 0 e a suíte verde.
3. **"Concluir" informando dinheiro, Pix ou cartão (depois da T9 do caixa).** `linkcut-projetista` em fable escreve a tarefa (hoje o "Concluir" de um toque não registra a forma de pagamento) e a põe depois do MVP do caixa.

## Perguntas para o dono
- **0015 P1: respondida em 26/12, opção A** (ver "Pedidos do dono para a rotina"). Texto original:  em que momento o dinheiro da comanda entra no caixa? O ADR 0004 (linha 71) diz no fechamento da comanda. A) Quando o pagamento é registrado: nenhuma consulta a mais no fechamento; muda essa frase do ADR (rascunho em `caixa-diario/07-adr-rascunho.md`). B) Manter o ADR: 2 consultas a mais no fechamento, que já está no teto de 15, e um 7º passo onde o ADR prevê até 6. Recomendo A.
- **0015, regras do caixa (média, decididas pela rotina, revisáveis):** um caixa por unidade; só a dona opera; saída maior que o saldo é aceita com confirmação; vale só para profissional ativo da unidade; a diferença do fechamento fica registrada e não vira receita nem despesa. Mudar alguma? Melhor responder antes da T3. Lista completa (D1 a D24) em `caixa-diario/02-spec.md`.
- **0015 T4 (regra, baixa, decidida pela rotina, revisável):** na lista de movimentos do caixa, o total por tipo mostra sempre os quatro tipos do período inteiro, mesmo quando a lista está filtrada por um tipo. Manter assim? Não bloqueia.
- **Dependências do backend: autorizado em 26/12** (pedido 3 acima). Texto original:  o `composer audit` passou a acusar também 2 avisos novos no `nesbot/carbon` (um médio, um baixo, publicados em 26/12), além do B-0010. A rotina não muda dependência sem pedido. Quer uma tarefa para atualizar os dois pacotes?
- **0015, limite do caixa: respondido em 26/12, sim** (pedido 4 acima). Texto original:  o "Concluir" de um toque não registra a forma de pagamento. Quem só usa o "Concluir" verá, no fechamento, uma diferença igual ao dinheiro vendido; a tela avisa. Até a 0012 T7b e a Fase B, isso vale para todos. Quer que "concluir informando dinheiro, Pix ou cartão" vire a tarefa seguinte ao MVP do caixa? Não bloqueia.
- **0012, conferência antes da T6: feita pela rotina em 27/12 por ensaio local, diferença 0** (`comanda/08-ensaio-conferencia-f1.md`). Não é produção: não cobre MySQL, volume nem dado real, e o `PerformanceSeeder` não roda em SQLite (a comissão foi gerada pelas rotas do app antigo). Se quiser a conferência em produção mesmo assim, os passos seguem em `comanda/00-status.md`. Não bloqueia. Texto original:  a F1 está completa na `main` (`7baa03c`). Antes de publicar, anote a soma e a contagem de receita e de comissão de uma barbearia; publique; compare (a diferença tem de ser 0) e responda aqui. Depois de publicar, confira também se sobrou comanda com nome de cliente que já excluiu a conta. Passos em `comanda/00-status.md`.
- **0012 ACN15 (regra de dinheiro, média, decidida pela rotina, revisável):** ao reabrir um atendimento e concluir de novo, ficam o preço e o custo da 1ª conclusão. Antes, corrigir o custo do serviço, reabrir e concluir corrigia o número; agora não corrige, até existir o descarte de comanda (T7b). As regras de comissão continuam sendo relidas. Base: ADR 0004, linha 52. Manter assim? Não bloqueia.
- **0012 teto de consultas (técnica, média):** o fechamento caiu de 19 para 15 consultas com 1 serviço, no limite do ADR 0004. Com 2 serviços dá 17 e com 3 dá 19, porque a comissão consulta a regra serviço por serviço. Recomendo uma tarefa pequena no `Finance` para ler as regras de uma vez, em vez de subir o teto. Posso criar? Precisa de resposta antes da T13.
- **0012 ACN1 (baixa, decidida pela rotina, revisável):** repetir o "Concluir" num atendimento já concluído continua dando erro (409), como hoje; a spec dizia "devolve o mesmo resultado". Manter? Não bloqueia.
- **0011 T17 (textos, baixa):** a recusa de cancelar a série ("Só a dona ou o barbeiro da série pode cancelar a série.") e o fim da mensagem do WhatsApp ("Me chame se quiser conferir se ficou algum marcado.") são rascunho da rotina. Quer outra redação? Não bloqueia.
- **0011 T16 (textos, baixa):** os textos de cancelar a série pela grade ("Cancelar a série…", "Vai cancelar a série: …", e a mensagem do WhatsApp) são rascunho da rotina em `frontend/src/i18n/pt-BR.ts`. Quer outra redação? Não bloqueia.
- **Contraste (design system, média):** o vermelho dos avisos e dos botões de cancelar (`--danger`, `frontend/src/styles/core.css:92`) fica entre 4,04 e 4,37 nos seis temas claros, abaixo do mínimo de 4,5; o destaque (`--accent`, `core.css:137`) dá 4,42 em classic escuro. Escurecer o vermelho resolve, mas muda todas as telas (64 arquivos usam `text-danger`). Recomendo uma tarefa própria de design system. Posso criar? Medição em `agenda-em-grade/06-gates-tarefa-11.md`. Não bloqueia.
- **0007 T10 (texto e regra, baixa):** a mensagem de cancelamento enviada pelo WhatsApp (`frontend/src/i18n/pt-BR.ts:991`) é rascunho da rotina, e o botão só aparece para o que foi cancelado naquela tela (some ao recarregar). Smoke em `agenda-em-grade/07-revisao-tarefa-10.md`. Não bloqueia.
- **0007 T8 (textos, baixa):** textos novos da grade (`agendaGrid.*` em `frontend/src/i18n/pt-BR.ts`: "Ver agenda em grade", "Nenhuma agenda para mostrar neste dia. Se você atende nesta unidade, peça à dona para conferir seu cadastro na equipe." etc.) são rascunho da rotina. Quer outra redação? Smoke da tela em `agenda-em-grade/06-gates-tarefa-8.md`. Não bloqueia.
- **0007 R16 (privacidade, decidida pela rotina em 21/12, revisável):** na grade, o barbeiro não vê a nota do bloqueio dos colegas, só a das próprias colunas; isso inclui a nota que a dona escreveu na agenda dele, mesmo sem a chave `manage_own_blocks`. Pode ver a nota escrita pela dona? Não bloqueia.
- **0011 P6 (decidida pela rotina em 19/12, revisável):** série em que todas as ocorrências falham não grava `Client` (padrão da T3). Não bloqueia.
- **0011 T8 (textos, baixa):** "Novo agendamento" (`dashboard.newAppointment`) e "Encaixe" (`dashboard.agenda.fitIn`) em `frontend/src/i18n/pt-BR.ts` são rascunho do executor; o push resumo da série (`backend/lang/pt_BR/notification.php`, `panel_series`) também. Não bloqueia.
- **Dependências do front (B-0001 resolvido em 19/12):** a rotina atualizou vue-i18n (11.5.2) e vite (8.4.4) porque o caçador de bugs classificou como alta; `npm audit` completo (com dev) ainda lista 4 high e 5 moderate só de desenvolvimento, incluindo `@intlify/shared` 11.4.15 de dev. Quer uma tarefa para as de dev? Não bloqueia.
- **0011 P2-P5 (decididas pela rotina em 18/12, revisáveis):** P2 horários livres do painel recusam como a criação; P3 encaixe que termina à meia-noite ou depois é recusado (`SLOT_UNAVAILABLE`); P4 sugestão de cliente usa o último e-mail não vazio; P5 barbeiro sem `see_prices` não vê preço na tela de agendar. Detalhe em `_registros/decisoes.md`. Mudar alguma? Não bloqueia.
- **0011 T7 (textos, baixa):** textos novos da tela de agendar (`appointmentNew.*` em `frontend/src/i18n/pt-BR.ts`: "Voltar ao painel", "Escolha o profissional, os serviços e o dia para ver os horários.", "{client}, {day}, às {time}.", "Oi, {client}! Seu horário na {barbershop} está marcado para {day}, às {time}.", "Seu usuário não está na equipe desta barbearia. Fale com a dona para poder agendar.") e `errors.api.bookingForbidden` agora neutro ("Você não tem acesso a este agendamento.") são rascunho do executor. Quer outra redação? Não bloqueia.
- **0011 T5 (técnica, baixa):** a busca de clientes usa `LIKE '%x%'` e `GROUP BY client_whatsapp` sem índice (R11 da spec). Medir com `EXPLAIN` na base do `PerformanceSeeder` e, se pesar, criar índice `(tenant_id, client_whatsapp, id)`? A rotina não cria migração sem o seu ok.
- **0011 T3 (AC18, baixa):** a resposta de `POST schedule/appointments` traz o `client_id` (o AC19 pede `client_id` na resposta; e-mail novo também devolve id, então não revela se a conta já existia; nome e WhatsApp da conta não aparecem). O AC18 diz "nenhum dado da conta do cliente além do que foi enviado": o id pode ficar, ou devo tirar da resposta do painel? Não bloqueia.
- **0011 T3 (desvios aplicados, avisar):** (1) o cliente (`Client` global) só é criado depois que o horário passa na checagem, dentro da transação; a spec punha antes, mas aí uma recusa deixava um cliente gravado. (2) serviço de outra unidade devolve 404 `SERVICE_NOT_FOUND` (AC11 literal); o link público segue 422. Não bloqueia.
- **0006 T2 (regra, baixa):** na tela do serviço, um barbeiro ativo que ainda não tem nenhum serviço marcado ("faz tudo") não pode ficar fora da lista de quem faz o serviço: o `PUT` recusa com 422 (regra R3 da spec, "nunca deixar barbeiro ativo sem serviço"). Na prática a dona só consegue tornar um serviço exclusivo depois de marcar os serviços desses barbeiros. Manter assim? Não bloqueia.
- **0006 T1 (regra, baixa):** a troca de dono (0010) também usa a regra nova de barbeiro novo (`AcceptOwnershipTransfer.php:129` → `SeedStaffSchedule::forStaff`): a dona antiga que vira barbeiro passa a receber só os serviços que todos os outros barbeiros fazem (sem os exclusivos), não mais todos. Manter assim ou ligar a ex-dona a todos? E quando os barbeiros não têm nenhum serviço em comum, o novo é ligado a todos (`SeedStaffSchedule.php:73-74`, desvio do texto literal do plano, aceito pela revisão porque lista vazia já é "faz tudo"). Não bloqueia.
- **0010 T11 (textos, baixa):** os textos do cartão "Dono da conta" (`account.ownership.*` em `frontend/src/i18n/pt-BR.ts:472` em diante: "Quem é o dono da conta cuida da barbearia, da equipe e dos dados.", "Você é barbeiro individual: não há outro barbeiro da equipe para passar a conta.", "Passar a conta para…", "Aguardando {name} aceitar. O pedido vale até {date}.", "{name} quer passar a conta para você, dono da conta. O convite vale até {date}.", "Senha incorreta." etc.) são rascunho do executor; a revisão achou longos o `description` e o `noCandidates`. Quer outra redação? Não bloqueia.
- **0010 T10 (textos, baixa):** o e-mail de aceite da troca de dono (`backend/lang/pt_BR/ownership_mail.php`, `accepted_new_owner`/`accepted_previous_owner`) e o erro de pedido vencido (`errors.api.ownershipTransferExpired` em `frontend/src/i18n/pt-BR.ts`) são rascunho do executor. Quer outra redação? Não bloqueia.
- **0010 T9 (textos, baixa):** as mensagens de erro da troca de dono (`errors.api.ownershipTransferInvalidTarget`, `ownershipTransferPending`, `ownershipTransferNotFound` em `frontend/src/i18n/pt-BR.ts:942-944`) e o e-mail ao alvo (`backend/lang/pt_BR/ownership_mail.php`) são rascunho do executor. Quer outra redação? Não bloqueia.
- **0010 T8 (textos e formato, baixa):** os textos da ficha (`team.profile.*` em `frontend/src/i18n/pt-BR.ts`: "Editar ficha", "Ficha de {name}", "Com DDD, só números. Ex.: 11999998888. Deixe vazio para apagar.", "Telefone inválido. Use de 10 a 15 números, com DDD.", "Data inválida. Use uma data passada, a partir de 1900.") são rascunho do executor. E o aniversário aparece com dia da semana ("quinta-feira, 17 de maio de 1990", `TeamView.vue:264`): prefere só dia e mês ("17 de maio")? Não bloqueia.
- **0010 T7 (técnica, baixa):** a validação do aniversário usa o "hoje" em UTC (`UpdateStaffProfileData.php:23`), não o fuso da unidade: entre 21h e 24h de Brasília a data de hoje é aceita. Ajustar para o fuso da unidade numa limpeza? Não bloqueia (4 MENOR em `conta-e-acesso/06-gates-tarefa-7.md`).
- **0010 T6 (textos, baixa):** os textos do cartão "Senha" (`settings.security.password.*` em `frontend/src/i18n/pt-BR.ts`: "Trocar senha", "Senha atual incorreta.", "Senha alterada. Os outros aparelhos foram desconectados." etc.) são rascunho do executor. Quer outra redação? Não bloqueia.
- **Dependências (média → alta) — resolvido em 19/12 pelo B-0001 (`cb36f89`):** `npm audit --omit=dev` agora acusa também **vite 8.3.0-8.3.6 critical** (GHSA-p4f5-76q4-ffq7, execução remota no dev server; afeta só quem roda `npm run dev` exposto), além de 3 high e 2 moderate pré-existentes na cadeia `vue-i18n`/`@intlify` (GHSA-786j-gfwp-vhm5, GHSA-9qc3-h48f-7h96; faixa 11.1.10-11.4.21). Quer uma tarefa para atualizar o `vue-i18n`? A rotina não muda dependência sem pedido.
- **0010 T4 (textos, baixa):** os textos da lixeira ("Remover {name}?", "Ele perde o acesso e sai da agenda. Você pode restaurar na aba Removidos.", "Antes de remover, passe estes atendimentos para outro barbeiro:", "Nenhum barbeiro removido.", "Removido em {date}" etc., `team.remove.*`/`team.removed.*` em `frontend/src/i18n/pt-BR.ts`) são rascunho do executor. Quer outra redação? Não bloqueia.
- **0010 T3 (texto, baixa):** a recusa de restaurar quem já está ativo em outra unidade diz "Este barbeiro já está ativo em outra unidade. Nada mudou." (`frontend/src/i18n/pt-BR.ts`, `errors.api.staffActiveElsewhere`), rascunho do executor. Quer outra redação? Não bloqueia.
- **0010 T1 (texto, baixa):** a mensagem de login recusado do removido ficou "Seu acesso a esta barbearia foi removido." (`frontend/src/i18n/pt-BR.ts`, `errors.api.staffInactive`), rascunho do executor. Quer outra redação? Não bloqueia.
- **0005 I3 (lote, baixa):** no desbloqueio em lote, `recurring_untouched` conta só os bloqueios semanais cuja linha (data âncora) cai inteira dentro do período, leitura literal do AC18. Um semanal criado antes do período (ex.: almoço toda terça) conta 0, embora continue bloqueando dias do período. Contar também esses? Nenhum semanal é apagado em nenhum caso; é só o número que a tela vai mostrar (T8). Detalhe em `bloqueios-e-disponibilidade/06-gates-tarefa-4.md`.
- **0005 (spec, baixa):** a revisão da T2 apontou que `bloqueios-e-disponibilidade/02-spec.md:104` manda achar o staff (404) antes de conferir a permissão; o código confere a permissão do barbeiro antes (exigido pelo AC7b e mais seguro). Posso corrigir o texto da spec para a ordem implementada? Não bloqueia.
- **0009 Q2 (agenda pública, segurança leve):** depois de **tornar definitivo** um empréstimo, a ficha antiga do barbeiro na origem (desligada) ainda aceita pedido público se o `staff_id` dela for enviado (o seletor não a mostra; só um link ou chamada direta chega nela). Já era assim antes da 0009, confirmado por teste e revisão (`agendar-na-origem/07-revisao-tarefa-1.md`). Recusar **toda** ficha desligada por `staff_id` (recomendo: 1 tarefa pequena)? A rotina não muda sem o seu ok.
- **0009 Q1:** o barbeiro que volta do empréstimo deve aparecer no seletor de barbeiros da página da origem (hoje só entra pelo "Qualquer um")? Q3 (texto do 409) em `agendar-na-origem/00-status.md`; não bloqueia. Q4 aplicada no padrão do plano: data inválida (422) antes do 409, com teste. Na T3 o aviso deixou de mencionar o e-mail de retorno (o plano permitia reduzir); se quiser a frase de volta, é 1 linha em `pt-BR.ts:1019-1020`.
- **Índice (técnica):** `staff_moves` não tem índice em `from_staff_id`/`to_staff_id`, usados nas consultas da agenda pública (0003 e 0009). Criar a migração de índice? Sem dado alterado; a rotina não faz sem o seu ok.
- **0008 Q2 (telas da dona), já aplicada no padrão:** o cartão "Despesas" do painel ficou sem link para o barbeiro, mas o valor do mês segue visível a quem tem `see_prices` (`DashboardView.vue:257`); o aviso "endereço da barbearia" sumiu para o barbeiro (`DashboardView.vue:225`). Quer esconder também o valor? Só UI, reversível com uma tarefa pequena.
- **Ambiente de teste (sugestão):** sem `.env` na nuvem o backend usa locale `en` e 29 testes falham; a rotina exporta `APP_LOCALE=pt_BR` no shell. Fixar `APP_LOCALE`/`APP_FALLBACK_LOCALE=pt_BR` no `backend/phpunit.xml`? (mudança pequena; a rotina não faz sem o seu ok).
- **0008 Q1 (técnica) e Q3 (baixa):** em `telas-da-dona/00-status.md`; não bloqueiam.
- AC30b (0011) e D10-D12 (0012) aceitos pelo dono em 07/12 com os padrões propostos.

## Backlog do foco
| # | Módulo | Cobre | Valor | Esforço | Depende de | Status | Pasta / decisão |
|---|---|---|---|---|---|---|---|
| 0 | Privacidade da agenda do barbeiro | P2 | crítico: privacidade (LGPD) | 2,5 | — | ✅ aplicado, na `main` desde 07/12 (smoke com o dono) | `privacidade-agenda-barbeiro/` · 0004 |
| 1 | Transferência e empréstimo de barbeiro | — | alto: fecha filiais e equipe | 4 | — | ✅ aplicado, na `main` desde 07/12; complemento 0009 (agendar na origem depois da volta) aplicado em 09/12 | 0003 · 0009 |
| 2 | Bloqueios e disponibilidade | F05 F49 F55 | médio | 6,5 | — | aplicado (11/12): T1-T8 ✅ | `bloqueios-e-disponibilidade/` · 0005 |
| 3 | Serviço exclusivo de barbeiro | F27 (F25, F26 descartados) | alto: "Corte VIP com Fulano" | 3,5 | — | Aplicado (16/12): T1-T5 ✅; smoke com o dono | `preco-e-tempo-por-profissional/` · 0006 |
| 4 | Agenda em grade | F01 F04 F06 F07 F10 F12 | alto: tela do dia da barbearia | 9 | 0004, 0005 | ✅ aplicado (24/12): 13/13; smoke com o dono | `agenda-em-grade/` · 0007 |
| 5 | Conta e acesso | F13 F65 F123 F169 F231 | médio: trocar senha, trocar o dono, lixeira | 11 (11 tarefas) | — | ✅ aplicado (15/12): T1-T11 ✅ (smokes com o dono) | `conta-e-acesso/` · 0010 |
| 6 | Agenda: criar pelo painel, recorrente, encaixe e exceções | F08 F09 F59 F60 F61 F124 | alto: hoje a dona não cria agendamento | 13 (17 tarefas, 3 cortes) | 0004, 0005; só a tela na grade espera a 0007 | ✅ aplicado (24/12): 18/18; smoke com o dono | `agenda-recorrente-e-encaixe/` · 0011 |
| 7 | Comanda | F36 F37 F41 F64 F80 F81 F84-F89 F95 F98 | alto; domínio novo `Sales` (ADR 0004 aceito) | 14,5 (17 tarefas; MVP F1+F2 = 10,5) | 0007 | em execução: F1 ✅ (6/17); T6 aberta (27/12) | `comanda/` · 0012 |
| 8 | Caixa diário | F38-F40 F42 F43 F69 F83 F161 (F79 foi para o 9) | alto | 10 (13 tarefas; Fase A 8) | Fase A: nada; Fase B: 7 e P1 do dono | em execução: 5/13 (T1 a T4 ✅) | `caixa-diario/` · 0015 |
| 9 | Pagamento de comissão | F31 F32 F34 F66 F68 F70-F72 F77 F79 F91 | alto: recibo, "pago", vale, salário, caixinha | G 7 | 7, 8 | ideia · onda 1 | — |
| 10 | Produtos e estoque | F135-F144 | médio | G 6 | 7 | ideia · onda 1 | — |
| 11 | Financeiro | F92 F93 F96 F97 | médio | M 5 | 7, 8 | ideia · onda 2 | — |
| 12 | Relatórios gerenciais | F146-F148 F154-F160 F162 F163 | médio | G 8 | 7, 8, 10 | ideia · onda 2 | — |
| 13 | CRM: ficha e clientes | F45 F102-F108 F149-F153 | médio; módulo pago do roadmap | G 7 | — | ideia · onda 2 | — |
| 14 | Mensagens e campanhas | F50 F51 F53 F54 F125-F130 F133 F134 | médio | G 6 | 13 | ideia · onda 2 | — |
| 15 | Equipe: recepção, perfis, rodízio e fila | F11 F15 F17 F19-F21 F62 F170 | médio: barbearia de ordem de chegada | G 8 | 0004, 0008 | ideia · onda 2 | — |
| 16 | Pacotes de serviços | F67 F122 F198-F205 | alto; pago na barbearia, cobrança atrás de uma porta | G 7 | 7, 11 | ideia · onda 2 | — |
| 17 | Clube de assinatura | F73-F76 F78 F145 F172-F197 F206 | alto; estrutural; fatura manual, cobrança atrás de uma porta | G 10 | 7, 9, 16 | ideia · onda 3 | — |
| 18 | Clube multi-unidades | F219-F223 | médio | M 4 | 17 | ideia · onda 3 | — |
| 19 | Fidelidade | F210-F218 | médio | M 5 | 7 | ideia · onda 3 | — |
| 20 | Vitrine e catálogo | F63 F109-F113 F115 F118 F164-F167 F171 F207 F224 F229 | médio | G 7 | — | ideia · onda 3 | — |
| 21 | App do profissional | F119-F121 | baixo | P 2 | 0008 | ideia · onda 3 | — |
| 22 | Importação de dados | F57 | médio: trazer barbearia de outro sistema | M 5 | 13 | ideia · onda 3 | — |
| 23 | Integrações | F227 F228 | baixo | M 5 | — | ideia · onda 3 | — |
| 24 | Estudo: cobrança online (Mercado Pago) | F179 F186 F192 F194 F208 (+ parte online de F173 F184 F193 F199) | alto: assinatura e pacote no cartão/Pix | M 3 (estudo + ADR) | 16, 17 | ideia · antes de cobrar online | — |

Detalhe de cada módulo (o que cobre e por quê) em `concorrencia/02-modulos.md`. A rotina não executa `ideia`: cada módulo
vira spec (rascunho → perguntas → aprovada) com o dono, na ordem acima, até 3 por vez.

## Fora do foco
| Item | Motivo |
|---|---|
| Billing (roadmap 12), Bilíngue (13), Painel admin (14) | não vêm da concorrência; decisão do dono de 2026-12-05 |
| Módulo fiscal (F58), zerar financeiro (F44), app nativo (F22) | baixo valor agora |
| Pagamento online avulso e conta digital (F56 F90 F94 F99-F101 F114 F209 F225; a cobrança de clube e pacote foi para o estudo, item 24), SMS e WhatsApp oficial (F52 F131 F132 F226) | fora do produto por decisão do dono |
| Preço e tempo por profissional (F25, F26) | descartados pelo dono em 05/12 |
| Trava fiscal da comanda (F82), app de loja com marca própria (F117), planos do linkcut (F230) | dependem de fiscal, app nativo e billing, já fora do foco |

## Riscos
- **Segurança (07/12):** barbeiro desativado talvez continue entrando: sem checagem de `staff.active` no login nem no middleware `tenant` (spec conta-e-acesso, D5; não verificado em produção).
- **Comissão (07/12):** `CompleteAppointment.php:39-85` conclui atendimento dentro de período de comissão já fechado; só a reabertura confere (`ReopenAppointment.php:42`). Comanda D8.
- **Privacidade (além da 0004):** push de cancelamento vai a todos os aparelhos da unidade com o nome do cliente (`CancelClientAppointment.php:66-77`); `FindStaffByUser` usa `withoutTenantScope()->first()`, arriscado com empréstimo (0003).
- Comanda e caixa é domínio novo: passa por `arquiteto-software` antes da rodada 1.
- 0001 está `Aplicado` desde 02/12 (execução 8: P4 fechado pela 0002 e a nota LGPD feita).
