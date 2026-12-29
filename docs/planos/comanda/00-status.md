# Comanda (módulo 7) — status

- **Status:** em execução. Spec aprovada (2026-12-07); ADR 0004 Aceito; D1 a D12 resolvidas pelo dono (D1 a D9 "Aceito todas"; D10, D11, D12 com o padrão A, 2026-12-07). T1 a T7b e T4b feitas (F1 completa em 25/12; T6 ✅ em 29/12, `72ac5f8`; T7 ✅ em 29/12, `476d418`; **T7b ✅ em 29/12**, `bc37ce7`: backend da F2 completo). Próxima: T8.
- **Spec:** `02-spec.md` (47 ACs: AC1 a AC17 e AC43 a AC47 na F1, AC18 a AC34 na F2, AC35 a AC42 na F3). Concorrência: `01-concorrencia.md`. Análises: `05-atam.md`, `06-cbam.md`. Mapa do código: `00-mapa-codigo.md` (de 07/12; as referências atuais estão em `03-tarefas.md`).
- **Decisão no repo:** `docs/decisoes/0012-comanda.md` (Decidido; seção 7 com a execução de T1 a T3 e a revisão de 07/12). ADR 0001 está em `docs/adr/0001-monolito-modular-e-fronteiras.md`.
- **Executor:** `linkcut-implementador`
- **Tarefas:** `03-tarefas.md`, 17 tarefas, 14,5 dias; 9 feitas (T1 a T7b e T4b), 8 pendentes, 6,5 dias.
  - F1 (6 tarefas, 5 dias): T1 ✅ migrations e models; T2 ✅ `Finance` aceita `tab_id`; T3 ✅ domínio `Sales`; T4 `Orchestrator/Tab` + "Concluir/Reabrir" + paridade; T4b paridade dos consumidores do razão; T5 LGPD, concorrência, desempenho, docs.
  - F2 (6 tarefas, 5,5 dias; fecha o MVP): T6 venda avulsa e itens; T7 API, permissões e lista; T7b pagamentos, descarte e exportação; T8 front base e lista; T9 tela da comanda; T10 entrada pela agenda e fechamento.
  - F3 (5 tarefas, 4 dias; depois do MVP): T11 `Sales` cortesia/desconto/valor/gorjeta; T12 `Orchestrator/Tab` conta completa; T13 período fechado (D8); T14 front; T15 fechamento.
- **MVP:** F1 + F2 = 12 tarefas, 10,5 dias (o CBAM estimou 6,5; a diferença é a separação de front e back, as tarefas de paridade e fechamento, e a quebra de T4 e T7 em 24/12).
- **Dependências:** cadeia T4 → T4b → T5 → **conferência do dono** → T6 → T7 → T7b → T8 → T9 → T10 → T11 → T12 → T13 → T14 → T15. Paridade (T4) é a porta: divergência = parar e levar ao dono, não ajustar o teste.
- **CONDIÇÃO ANTES DA T6 (cumprida em 27/12 por ensaio local, dados de demonstração, não é produção):** diferença 0 em contagem e soma de receita e de comissão e nas respostas de `finance/history`, `finance/month-to-date` e do relatório de comissão, em 4 tenants, antes e depois de migrar para a `main` (`08-ensaio-conferencia-f1.md`). Desvio: o `PerformanceSeeder` não roda em SQLite; a comissão foi gerada pelas rotas do app antigo. Não cobre MySQL, volume nem dado real. Texto original: com a F1 em produção, o dono confere em produção a soma e a contagem do histórico de um tenant real antes e depois da F1, diferença 0 (ADR 0004, "Como validar"). A T6 não abre sem a resposta registrada aqui. Resposta do dono (26/12, chat): não vai conferir em produção; delegou à rotina um ensaio local (pedido 1 do painel). A T6 abre quando o ensaio der diferença 0.
- **Dependências externas:** nenhuma de outro módulo em andamento. A API de produtos do painel existe (`GET /api/products`, `backend/src/Domain/Orchestrator/Catalog/Routes/api.php:9`, lida também pela equipe) e atende a T9. O "Concluir" de um toque vive em `frontend/src/Dashboard/TodayAgendaCard.vue:86-96`; a agenda em grade (0007) não tem "Concluir". `BaseSheet` não é usado; a comanda é página.
- **Tarefas revisadas pelo Fable (24/12):** T4 a T15 reconferidas contra o código atual (0005, 0006, 0007, 0010, 0011 entraram depois de 07/12). T4 reescrita para execução direta (desenho passo a passo, 24 casos de paridade, ordem de erros, comandos); T4 e T7 quebradas (T4b consumidores do razão, T7b pagamentos, descarte e exportação); T5 passou a 1 dia (enxugar consultas do fechamento, exclusão da barbearia). Achados: o código de erro real é `COMMISSION_PERIOD_CLOSED` (a spec diz `PERIOD_CLOSED`); o AC5 literal contradiz um teste existente (repetir o "Concluir" hoje dá 409), resolvido como ACN1; o fechamento estimado em cerca de 18 consultas contra o teto de 15 do ADR (T5 trata; se não couber, volta ao dono); rotas entram por `require` em `backend/routes/api.php`; erros do front têm três arquivos. 14 ACs novos (ACN1 a ACN14), todos "decidido pela rotina (revisável)": reatribuição, serviço exclusivo, descarte de comanda aberta, comanda de atendimento cancelado, exportação e exclusão da barbearia, menu só da dona, botão "Comanda" só no cartão de hoje, cortesia fora do percentual ponderado. Total foi de 15 tarefas e 12,5 dias para 17 tarefas e 14,5 dias.

## Decisões
D1 a D12 aceitas pelo dono em 2026-12-07 e não mudam. D9 (consumo do profissional) fica fora do MVP e é decidida no módulo 9.

Decididas pela rotina em 24/12 (revisáveis; detalhe e fato de cada uma em `03-tarefas.md`):
| ACN | Regra | Tarefa |
|---|---|---|
| ACN1 | Repetir o "Concluir" pela rota segue 409 `INVALID_STATUS_TRANSITION`; a idempotência do AC5 vale na Action `CloseTab` e em `POST sales/tabs/{id}/close` | T4, T7 |
| ACN2 | Encaixe, série e atendimento reatribuído concluem com paridade; comissão no barbeiro atual do agendamento | T4 |
| ACN3 | Excluir a barbearia remove as comandas dela (teste) | T5 |
| ACN4 | Comanda aberta segue a reatribuição: comissão e `tabs.staff_id` do barbeiro atual | T6 |
| ACN5 | Serviço em venda avulsa exige profissional ativo que faça o serviço | T6 |
| ACN6 | Comissão de venda avulsa aparece no relatório e no CSV | T6 |
| ACN7 | "Agendamento próprio" do barbeiro é o `staff_id` atual do agendamento | T7 |
| ACN8 | Abrir comanda pela agenda: só atendimento confirmado de hoje | T7 |
| ACN9 | A dona descarta comanda aberta (venda criada por engano, atendimento cancelado ou de outro dia) | T7b, T9 |
| ACN10 | Comanda de atendimento cancelado ou de outro dia não fecha (409), nada gravado | T7b |
| ACN11 | Exportação de dados da barbearia inclui as comandas | T7b |
| ACN12 | Menu "Comandas" e lista só da dona; barbeiro chega pela agenda | T8 |
| ACN13 | Botão "Comanda" só no cartão de atendimento confirmado de hoje; agenda em grade fica fora | T10 |
| ACN14 | Serviço em cortesia fica fora do percentual ponderado da comissão | T12 |

## Pendências
- Conferência em produção do dono antes da T6 (ver acima).
- Errata da spec (`02-spec.md`), a cargo do orquestrador e do projetista: trocar `PERIOD_CLOSED` por `COMMISSION_PERIOD_CLOSED` (AC9, AC30, AC41, AC42 e seção 5); ajustar o AC5 conforme ACN1; incluir ACN1 a ACN14; fixar o cenário do AC16 (1 serviço + 19 produtos); chaves de erro do front em `errors.api.<camelCase>`.
- Decisão 0012, seção 4 (do arquiteto): P4 passa a cobrir T4 + T4b e P7 a cobrir T7 + T7b; a seção 6 ainda lista D10 a D12 como abertas, embora o cabeçalho já registre o aceite.
- Teto de 15 consultas do AC16 (ADR 0004): a T5 chegou a 15 com 1 serviço; com 2 serviços dá 17 e com 3 dá 19, e a T13 soma até 2. Pergunta no painel; precisa de resposta antes da T13.

## Próximo passo
**Dono:** conferir em produção a soma e a contagem de receita e de comissão de uma barbearia, antes e depois de publicar a F1 (diferença 0), e registrar a resposta em "CONDIÇÃO ANTES DA T6". Depois de publicar, conferir também se sobrou comanda com nome de cliente que já excluiu a conta (M5 em `06-gates-tarefa-5.md`).
**Rotina:** T8 (front base e lista de comandas), com o `linkcut-implementador` em sonnet (frontend, complexidade média). Ler antes a nota da T7b no topo da T8 em `03-tarefas.md`. Menores da revisão da T7b ainda abertos (não bloqueiam): M2 bloco de travas copiado em 5 Actions de `Orchestrator/Tab` (unificar junto da 0015 T10, que edita os mesmos arquivos); M3 descarte e remoção de pagamento sem log estruturado; M4 teste dos limites 1 e 10.000.000 do valor; M5 caso de isolamento entre duas unidades da mesma marca.

## Execução
- **T4** ✅ 24/12 18:45 (`4a4c269`; gates `06-gates-tarefa-4.md`, revisão `07-revisao-tarefa-4.md`: ciclo 0 CORRIGIR, ciclo 1 APROVADA). Suíte 949. Decisão nova ACN15: a comanda reaberta mantém preço e custo da 1ª conclusão. M1 anotado na T7, M2 na T5, travas antigas no B-0028.
- **Antes de publicar esta versão em produção:** anotar a soma e a contagem de receita e comissão de um tenant. Sem o "antes", a conferência da F1 não tem com o que comparar.
- **T4b** ✅ 25/12 08:45 (`1d442e7`; gates `06-gates-tarefa-4b.md`, revisão `07-revisao-tarefa-4b.md`: APROVADA no ciclo 1). Histórico, mês, CSV, marca e comissão dão os mesmos números com linhas antigas e de comanda.
- **T5** ✅ 25/12 08:45 (`7baa03c`; gates `06-gates-tarefa-5.md`, revisão `07-revisao-tarefa-5.md`: APROVADA). Fecha a F1 e o B-0029. Suíte 960. Trava e migration não testadas em MySQL.
- **T6** ✅ 29/12 08:45 (`72ac5f8`; gates `06-gates-tarefa-6.md`, revisão `07-revisao-tarefa-6.md`: ciclo 0 CORRIGIR, ciclo 1 APROVADA). Venda avulsa, itens de produto e de serviço, fechamento sem agendamento. Suíte com 0 falhas (5923 asserções). Decisões da rotina (revisáveis): ACN5 com 409; serviço extra em comanda de agendamento passa a exigir barbeiro que o faça (entra na T7). Sem rota nem tela: G8 n.a., sem smoke. Travas não testadas em MySQL; risco de deadlock anotado como exigência da T7.
- **T7** ✅ 29/12 13:45 (`476d418`; gates `06-gates-tarefa-7.md`, revisão `07-revisao-tarefa-7.md`: ciclo 0 CORRIGIR, ciclo 1 APROVADA; G7 em `08-performance-tarefa-7.md`). Rotas `sales/tabs` (lista, detalhe, venda avulsa, abrir pela agenda, itens, fechar, reabrir) com as permissões do AC28 e do ACN7. Suíte: 1185 testes, 0 falhas. Sem tela: G8 n.a., sem smoke. Travas não testadas em MySQL: roteiro para o dono em `08-roteiro-mysql-travas.md`. Decisões da rotina (revisáveis): barbeiro em venda avulsa recebe 403 `OWNER_REQUIRED`; reabrir comanda já aberta dá 409; `status` é obrigatório na lista; `from-booking` devolve 201 ao criar e 200 se já existia.
- **T7b** ✅ 29/12 18:45 (`bc37ce7`; gates `06-gates-tarefa-7b.md`, revisão `07-revisao-tarefa-7b.md`: APROVADA no ciclo 0, 5 menores; G7 em `08-performance-tarefa-7b.md`, 1 ciclo de correção). Rotas `POST sales/tabs/{id}/payments`, `DELETE sales/tabs/{id}/payments/{paymentId}` e `DELETE sales/tabs/{id}` (descarte, só a dona); a exportação da barbearia traz a chave `sales` com comandas, itens e pagamentos; `Orchestrator/Tab` não lê mais o model `Tab` direto. Suíte: 1208 testes, 0 falhas. Sem tela: G8 n.a., sem smoke. Decisões da rotina (revisáveis): teto de R$ 100.000,00 por pagamento; comanda sem itens aceita pagamento; pagamento nasce sem vínculo com o caixa (`cash_session_id` nulo, a 0015 T10 liga). Nada rodou em MySQL.
