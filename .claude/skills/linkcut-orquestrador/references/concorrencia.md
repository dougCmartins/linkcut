# Da concorrência aos módulos

## Material
`~/Documentos/linkcut-plans/concorrencias/` (só no PC do dev, fora do git): PDFs de central de ajuda (ex.: AppBarber/AppBeleza), anotações em `.md`, links.
- Não leia nem repasse `acesso app barber`: contém credenciais.
- Não crie conta, não faça login, não baixe nada de concorrente.

## 1. Catálogo (`docs/planos/concorrencia/00-catalogo.md`)

O `linkcut-analista-concorrencia` lê cada PDF com `pdftotext -layout "<arquivo>" -` (sem gravar `.txt` no repositório) e
grava uma linha por funcionalidade:

```markdown
| ID | Área | Funcionalidade | Como o concorrente faz (1 linha) | Regra/limite citado | Fonte (arquivo, pág.) |
|---|---|---|---|---|---|
| F01 | Agenda | Bloquear horário | Bloqueio por profissional, com motivo e repetição | — | Como bloquear… .pdf, p.1 |
```

Áreas fixas: Agenda, Profissionais e equipe, Comissão, Comanda e caixa, Financeiro, Clientes/CRM, Agendamento online,
App do profissional, Notificações, Produtos e estoque, Relatórios, Configurações, Outros.

Regras: sem fonte não entra; não completar com conhecimento geral; citação ≤ 15 palavras; arquivo já catalogado não é
relido (o catálogo guarda, no fim, a lista "Arquivos lidos" com a data).

## 2. Lacunas (`docs/planos/concorrencia/01-lacunas.md`)

Um `linkcut-explorador` por área confere no código:

```markdown
| ID | Funcionalidade | linkcut | Evidência | Observação |
|---|---|---|---|---|
| F01 | Bloquear horário | tem | backend/src/Domain/Schedule/...:42 | por barbeiro desde a 0002 |
| F07 | Reabrir comanda | falta | — | não há comanda |
```

`tem` só com `arquivo:linha`; `parcial` diz o que falta; `falta` é o padrão quando nada foi achado (diga onde procurou).
Funcionalidade fora do produto por decisão do dono (`base-linkcut.md`, "Fora do produto": SMS, WhatsApp oficial,
receber pagamentos) = `fora`, não lacuna.

## 3. Módulos

Agrupe as linhas `falta`/`parcial` por fluxo entregável. Um módulo:
- resolve um trabalho do barbeiro do começo ao fim (ex.: "Comanda e caixa": abrir, lançar serviço/produto, fechar, reabrir);
- cabe num domínio ou num fluxo do `Orchestrator`;
- leva os IDs `Fxx` que cobre (rastreabilidade até a fonte).

Não copie o concorrente: o diferencial do linkcut (link da bio, simplicidade para o barbeiro sozinho, custo zero de
SMS/WhatsApp) entra na spec, seção 2.

## 4. Promoção a plano

Para cada módulo do foco, o recorte do catálogo vira `docs/planos/<modulo>/01-concorrencia.md` (as linhas
`Fxx` do módulo + a fonte) e segue o passo 3 em diante da `linkcut-projetar-modulo`. Só chame o
`linkcut-pesquisador-concorrencia` (web) se o catálogo não responder uma pergunta da spec.
