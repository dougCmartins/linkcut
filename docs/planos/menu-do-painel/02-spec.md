# Menu do painel — spec
Status: aprovada   Data: 2026-12-24

## 1. Problema e público
O `/painel` mistura indicadores, agenda e uma lista de links (Novo agendamento, Ver agenda em grade, Comissão, Minha agenda, Adicionar barbeiro). A navegação não se destaca e empurra a agenda para baixo. As outras telas também não têm menu: para trocar de área é preciso voltar ao início.

**Resultado esperado:** um menu inferior flutuante em todo o painel, no estilo do mood e do Figma (item ativo vira pílula com ícone e rótulo), e uma página inicial com a agenda primeiro. Só frontend: sem API, migração ou dependência nova.

Público: dono e barbeiro da equipe, no celular na maior parte do uso.

## 2. Concorrência
Nenhum concorrente informado, então não houve pesquisa. Referências visuais do dono: mood enviado no chat (24/12/2026),
[Figma, node 1136-9967](https://www.figma.com/design/hSoYi7zoSMQMkWGhP3nToJ/Barber-app--Community---Copy-?node-id=1136-9967)
(é uma imagem, sem componentes) e [simple-website-animations](https://github.com/dougCmartins/simple-website-animations) (MIT).

## Decisões do dono (24/12/2026)
- **Itens:** Início · Agenda · Novo (+) · Ajustes · Mais.
- **Onde aparece:** todas as telas do painel, menos o onboarding. Dá lugar à barra Salvar quando há alteração pendente.
- **Página inicial:** agenda primeiro, com o resumo financeiro em um cartão só.
- **Configurações** continua também no topo, como hoje.
- **Ajuste após ver pronto (24/12/2026):** o menu fica só com ícones, sem rótulo no item ativo; os nomes ficam para um futuro tour com tooltips. Cada item da folha "Mais" tem um ícone. Vale sobre o que o desenho abaixo diz de rótulo.

## Desenho

### Menu
| Item | Destino | Fica ativo também em | Quem vê |
|---|---|---|---|
| Início | `dashboard` | — | todos |
| Agenda | `agenda-grid` | — | todos |
| Novo (+) | `appointment-new` | — | todos |
| Ajustes | `settings` | `unit-new` | todos (o barbeiro da equipe já cai só em Segurança) |
| Mais | abre a folha | telas listadas abaixo | quem tiver ao menos um item na folha |

**Folha "Mais"**, com as mesmas regras de acesso de hoje:
- Equipe / Adicionar barbeiro: só a dona.
- Comissão: dona ou `seeOwnCommission`.
- Histórico: dona ou `seePrices`.
- Despesas: só a dona.
- Minha agenda: barbeiro com `manageOwnBlocks`.

`staff-agenda` e `brand-report` também acendem "Mais". A Comanda (decisão 0012) entra depois como mais uma linha.

**Visual:** barra `fixed`, centralizada, `max-w-md`, `rounded-full`, `bg-surface/95`, `ring-line`, `shadow-float`, `z-30`, com safe-area. O ativo usa `bg-accent text-on-accent`, então segue o tema de cada barbearia, sem amarelo fixo. O "+" usa `bg-raised`, para haver um só destaque por vez. Alvos de toque de 44 px no mínimo.

### Página inicial, na ordem
1. Cabeçalho atual (Ver minha página, Configurações, Sair).
2. Alerta de endereço, quando houver.
3. Filtro de barbeiro, quando houver equipe.
4. Agenda de hoje.
5. Solicitações pendentes.
6. Resumo do mês: Faturamento em destaque (→ Histórico) e uma linha com Despesas (→ Despesas, só a dona), Lucro e Margem (com o aviso de 25% e a explicação).
7. Próximos atendimentos.
8. PushPrompt.

Sem permissão de ver preços, a seção 6 some inteira.

### Efeitos (sem biblioteca, adaptados de `simple-website-animations`, MIT)
| Efeito | Base | Onde |
|---|---|---|
| Transição de cor do item ativo | mood | menu |
| Fundo translúcido | demo 15 Glass Nav | menu (o mesmo `backdrop-blur-md` da SaveBar) |
| Entrada em cascata, `opacity` + `translateY`, uma vez | demo 10 Bento Grid | seções da página inicial |
| Contagem do Faturamento, ~600 ms, só na primeira carga | demo 13 Number Counter | resumo |
| Toque: `active:scale-95` | — | menu e folha |

Tudo desliga com `prefers-reduced-motion`. Ficam de fora os efeitos de cursor (magnetic, tilt, spotlight), que não funcionam no toque, e os de rolagem ou troca de página, que atrasam uma ferramenta de trabalho.

## Critérios de aceite
- **AC1** Dada a dona em qualquer tela do painel, exceto o onboarding, então vê os 5 itens, e só o da tela atual tem `aria-current="page"` e destaque. O menu mostra só ícones, e todos têm nome acessível.
- **AC2** Dadas páginas públicas, login ou área do cliente, então o menu não aparece.
- **AC3** Dado um barbeiro da equipe, então a folha "Mais" mostra só o que ele pode ver. Sem nenhum item, "Mais" não aparece.
- **AC4** Dada a folha aberta, quando usa voltar, Esc ou toca fora, então ela fecha na mesma tela. Depois de escolher um destino, voltar leva à tela de origem, sem reabrir a folha.
- **AC5** Dada alteração não salva em Ajustes ou na agenda do barbeiro, então a barra Salvar aparece e o menu some. Ao salvar ou descartar, ele volta. (Em Ajustes a barra Salvar é por aba, como já era: em outra aba o menu aparece, e sair pede confirmação.)
- **AC6** Dado um aviso com "Desfazer", então ele aparece acima do menu, e o fim de cada tela não fica coberto.
- **AC7** Dado o `/painel`, então a lista de links não existe e as seções seguem a ordem acima.
- **AC8** Dado `prefers-reduced-motion`, então não há animação e o valor final aparece direto.
- **AC9** Em 320 px de largura, os 5 itens cabem sem rolagem horizontal, nos modos claro e escuro.

## Backend
Nenhuma mudança: sem rota, migração ou dado novo.

## Fora do escopo
Menu da área do cliente (`ClientLayout.vue`), telas de Comanda, menu personalizável, mudanças nas abas de Configurações e notificações no menu.

## Riscos
- **Conflito com a rotina diária:** ela ainda vai mexer na agenda (0007 T11, 0011 T16 e T17). Atualizar com a `main` antes de cada tarefa.
- **Aviso de cookies** (`z-40`) cobre o menu até a pessoa decidir. Mantido, porque só aparece até a escolha.
- **Valores longos** na linha de três colunas em 320 px: conferir com valores negativos de cinco dígitos.
