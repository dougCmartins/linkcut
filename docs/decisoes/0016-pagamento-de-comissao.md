# 0016. Pagamento de comissão: recibo no `Finance`, fluxo no `Orchestrator`

- **Status:** Decidido
  <!-- Decidido → Em execução → Aplicado. Bloqueado: o executor parou por uma pergunta aberta (ver "Execução"). -->
- **Data da decisão:** 2027-01-02
- **Origem:** rotina diária do linkcut (projeto do módulo 9), com a delegação do dono de 2026-12-18. A spec foi **decidida pela rotina e é revisável pelo dono**: nada aqui foi aceito por ele linha a linha.
- **Base:** `docs/adr/0001-monolito-modular-e-fronteiras.md`, `docs/adr/0004-comanda-dominio-sales.md` (item 2 e item 7, linha "9 Pagamento de comissão"), `docs/adr/0005-caixa-dinheiro-entra-no-registro-do-pagamento.md`. Nenhum ADR novo. Plano: [spec](../planos/pagamento-de-comissao/02-spec.md), [tarefas](../planos/pagamento-de-comissao/03-tarefas.md).

<!--
Seções 1 a 6: escreve o CHAT DO ARQUITETO. O executor não as altera.
Seção 7: escreve o EXECUTOR (skill executar-decisoes). O arquiteto só lê.
-->

## 1. Contexto
A barbearia com equipe calcula a comissão no linkcut e paga por fora, sem registrar. O sistema não sabe o que já foi pago: não há estado "pago", data de pagamento nem recibo, e o vale dado pelo caixa não desconta comissão. A dona refaz a conta em papel a cada pagamento e o barbeiro não tem comprovante. É o módulo 9 do plano de concorrência. Público: a dona paga; o barbeiro da equipe consulta os próprios recibos. O barbeiro individual não usa o módulo.

O linkcut **registra** o pagamento; ele não transfere dinheiro.

Condição herdada da 0012 e da 0015: o "Concluir" de um toque não ganha passo, não muda de resposta e não fica mais lento; nada deste módulo bloqueia concluir, fechar comanda ou registrar pagamento.

## 2. Decisões do dono
Nenhuma específica deste módulo. Todas as linhas abaixo foram **decididas pela rotina (revisáveis)**; as D1 a D31 estão na seção 9 da spec.
- `Finance` guarda o recibo e a marca `commission_entries.paid_at`; toda rota fica em `Orchestrator/CommissionPayout`. `Finance` não importa `Cashier` nem `Team`.
- Pagar não exige período fechado; leva todas as comissões não pagas do profissional no período; a data é o hoje da unidade.
- Só a dona paga, desfaz e lança; o barbeiro com `see_own_commission` vê os próprios recibos.
- Desfazer mantém o recibo marcado e apaga as linhas.
- Comanda ou atendimento com comissão paga não reabre até desfazer o pagamento.
- Pagamento, vale, bonificação e desconto não são despesa nem entram no resultado do mês.
- Vale é descontado por inteiro e uma vez só; total negativo é recusado; vale descontado não sai do caixa.
- Pagar com o dinheiro do caixa aberto é a última fase; saldo insuficiente não bloqueia; caixa fechado recusa o desfazer.
- Salário fixo, caixinha, comissão de produto, auxiliar e líquido da taxa ficam fora.
- Aba "Pagamentos" na tela de comissão que já existe; nenhum componente novo de design system (só a opção desabilitada no `ChoiceChips`).
- Ajustes do plano de tarefas sobre a spec (E1 a E4, em `03-tarefas.md`): recusa de total negativo conferida antes de "valores mudaram"; comissões travadas antes do caixa e dos vales; `PresentCommissionReport` também passa `paid_at`; o envio do front muda junto quando a API passa a exigir campo novo.

## 3. Referências
- **`barber-saas`:** não se aplica.
- **Planos:** [spec](../planos/pagamento-de-comissao/02-spec.md) (51 ACs, regras R1 a R17, API, textos), [design system](../planos/pagamento-de-comissao/02b-design-system.md), [mapa](../planos/pagamento-de-comissao/00-mapa-codigo.md), [concorrência](../planos/pagamento-de-comissao/01-concorrencia.md).
- **Figma, telas e prints:** nenhum. Tela nova: `/painel/comissao/pagamentos/:id`; aba nova em `/painel/comissao`.

## 4. Como aplicar
Passos em ordem; detalhes, ACs literais, arquivos, "não tocar", testes e comandos em [03-tarefas.md](../planos/pagamento-de-comissao/03-tarefas.md). O passo `P<n>` é a tarefa `T<n>`. Cada passo para ao terminar e só segue após revisão. **Os passos P1 a P26 não são a "pergunta P1 do dono" da seção 6.**

**Fase A — pagar, recibo e desfazer**
- [ ] **P1 — Esquema e `paid_at` no relatório (T1).** Duas tabelas, coluna nova, tetos medidos antes.
  - **Aceite:** AC1, AC7 (banco), AC14, AC17 (modelos) e teto do relatório em `QueryBudgetTest`.
- [ ] **P2 — Trava de reabertura (T2).**
  - **Aceite:** AC11 e AC12; reabrir comanda não paga com o mesmo número de consultas.
- [ ] **P3 — `Finance`: totais, travar e gravar (T3).**
  - **Aceite:** AC5, AC7 (trava por id) e AC17 (lote).
- [ ] **P4 — API da prévia (T4).**
  - **Aceite:** AC2, AC3, AC15 e AC17 na rota; ≤ 10 consultas.
- [ ] **P5 — API de pagar (T5).**
  - **Aceite:** AC4, AC6, AC7 e AC13; ≤ 14 consultas; paridade sem alterar asserts.
- [ ] **P6 — API de recibo e lista (T6).**
  - **Aceite:** AC8, AC9, AC15 e AC16; ≤ 8 consultas.
- [ ] **P7 — API de desfazer (T7).**
  - **Aceite:** AC10 e o fim do AC11; ≤ 12 consultas.
- [ ] **P8 — Exportação, exclusão e arquitetura (T8).**
  - **Aceite:** AC19 com dois tenants; linha do fluxo em `docs/arquitetura.md`.
- [ ] **P9 — Front: base, abas e store (T9).**
  - **Aceite:** AC21 e AC28 (store) com Vitest.
- [ ] **P10 — Front: relatório e erro ao reabrir (T10).**
  - **Aceite:** AC22, AC26 e AC27; a data aparece também ao desfazer pela agenda.
- [ ] **P11 — Front: recibo e desfazer (T11).**
  - **Aceite:** AC25 e AC28 (recibo); "Mais" ativo no recibo.
- [ ] **P12 — Front: prévia e registrar (T12).**
  - **Aceite:** AC23.
- [ ] **P13 — Front: lista de pagamentos (T13).**
  - **Aceite:** AC24.
- [ ] **P14 — Fechamento da Fase A (T14).**
  - **Aceite:** AC29; `06-gates-tarefa-14.md` com G1 a G10 e smoke em 375 px e desktop.

**Fase B — vale, bonificação e desconto**
- [ ] **P15 — Avulsos no `Finance` (T15).**
  - **Aceite:** AC30 e AC31 (domínio) e a única de `commission_extra_id`.
- [ ] **P16 — API dos avulsos e exportação (T16).**
  - **Aceite:** AC30, AC31 e a parte de avulsos do AC39.
- [ ] **P17 — Leitura dos vales e trava no caixa (T17).**
  - **Aceite:** AC32, AC36 e a remoção do AC38.
- [ ] **P18 — Vales e avulsos na prévia, no pagamento e no desfazer (T18).**
  - **Aceite:** AC33, AC34, AC35, AC37, AC38 e AC39.
- [ ] **P19 — Front: painel de avulsos (T19).**
  - **Aceite:** AC40.
- [ ] **P20 — Front: vales na prévia, recibo e textos (T20).**
  - **Aceite:** AC41 e AC42.
- [ ] **P21 — Fechamento da Fase B (T21).**
  - **Aceite:** AC51 (parte B); `06-gates-tarefa-21.md` com G1 a G10.

**Fase C — pagar com o dinheiro do caixa**
- [ ] **P22 — Caixa: tipo `payout` e recusas (T22).**
  - **Aceite:** AC43, AC47 e `cashier/current` sem consulta a mais.
- [ ] **P23 — Front: o tipo novo nas telas do caixa (T23).**
  - **Aceite:** AC50.
- [ ] **P24 — Pagar e desfazer pelo caixa (T24).**
  - **Aceite:** AC44, AC45, AC46 e AC48.
- [ ] **P25 — Front: origem do pagamento (T25).**
  - **Aceite:** AC49; `ChoiceChips` com opção desabilitada, sem mudar os consumidores.
- [ ] **P26 — Fechamento da Fase C (T26).**
  - **Aceite:** AC51 e AC48; `06-gates-tarefa-26.md` com G1 a G10.

Consequências:
- `Finance` cresce e ganha a noção de "pago"; um fluxo novo no `Orchestrator`.
- `paid_at` e, na Fase C, `payouts_in_cents` mudam respostas conferidas por teste com JSON exato.
- Vales lançados antes do módulo aparecem como pendentes no primeiro pagamento, mesmo já acertados à mão; a dona os desliga (Rk5 da spec).
- "Pago" é só registro: nada prova que o dinheiro saiu, salvo quando sai do caixa (Rk1).
- Travas só rodam em SQLite na suíte; a ordem R17 não foi provada em MySQL (Rk2).
- Se o prazo apertar, a spec recomenda parar depois da Fase B.

## 5. Fora do escopo
- Salário fixo como cadastro; caixinha e gorjeta no recibo; comissão de produto; auxiliar no serviço; líquido da taxa da bandeira.
- Seleção comissão a comissão; pagamento parcial; vale descontado em parte ou saldo devedor; editar avulso; avulso recorrente.
- Chave de equipe para pagar; barbeiro confirmando recebimento; imprimir, PDF ou envio do recibo; coluna "pago em" no CSV.
- Comissão no resultado do mês; contas a pagar; várias unidades de uma vez; mudar "Filial anterior".
- Componentes novos de design system.
- Preço ou cobrança do módulo (do dono). Editar `.env*`, tokens ou configuração.

## 6. Perguntas abertas
- **Pergunta P1 do dono (única aberta; não bloqueia nenhuma fase):** quando existir a taxa da bandeira do cartão (módulo 11), o linkcut deve oferecer o repasse dessa taxa ao barbeiro, e com que regra?
  - A) Não repassar: a comissão continua sobre o valor cobrado.
  - B) Repassar por escolha de cada barbearia, desligado por padrão (falta dizer se sai inteira ou proporcional ao percentual).
  - C) Não tratar no linkcut: quem quiser cadastra um ajuste percentual, como já dá para fazer.
  - Recomendação da rotina, sem decidir: A agora (é o que o código faz) e rever com a B quando o módulo 11 trouxer a taxa por bandeira.
- As decisões da seção 2 são revisáveis; o dono troca quando quiser.

## 7. Execução
<!-- Preenchido pelo executor. Uma entrada por execução, a mais nova em cima. -->
