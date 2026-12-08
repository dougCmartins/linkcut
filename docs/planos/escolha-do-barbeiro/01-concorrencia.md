# Escolha do barbeiro com foto — referência visual

Data de acesso: 2026-12-08. Fonte única: arquivo do Figma indicado pelo dono como "projeto modelo" a partir de agora:
https://www.figma.com/design/hSoYi7zoSMQMkWGhP3nToJ/Barber-app--Community---Copy-?node-id=1003-8056 (visto no navegador, modo leitura, sem login).

Não é concorrente: é a referência visual que o dono escolheu. Não houve pesquisa de concorrentes nesta rodada (não verificado).

## O que o modelo mostra (observado nas telas)

| Tela (nome do frame) | Como trata o profissional |
|---|---|
| Início-carregado, bloco "Conheça os barbeiros" | Fileira com rolagem horizontal de cards em retrato (cerca de 2 visíveis por vez). A foto ocupa o card inteiro; nome no canto inferior esquerdo sobre a foto; nota com estrela no canto inferior direito; botão de favoritar no canto superior direito. Título da seção à esquerda e "Ver mais" à direita. |
| Agendar (node 1003-8056) | O barbeiro já vem escolhido: foto grande no topo com nome e nota; o formulário ("Agende seu corte") sobe como bottom-sheet por cima: mês, "Escolha um dia" (chips de dia), "Escolha um horário" (chips), "Escolha os serviços". |
| bottom-sheet "Resumo" | Linha "Barbeiro" com avatar redondo pequeno + nome. |

## O que vale levar para o linkcut
- O seletor precisa parecer um seletor: card com foto grande e nome é reconhecível de longe; o chip com inicial não é.
- Foto como protagonista; nome sobreposto com gradiente para leitura.
- Resumo da reserva repete o avatar pequeno + nome.

## O que fica fora (não é pedido agora)
- Nota/estrela por barbeiro (o linkcut não tem avaliação por profissional; não verificado no código).
- Favoritar barbeiro, "Ver mais", tela de perfil do barbeiro com foto em destaque.
- Inverter o fluxo (escolher barbeiro antes do serviço).
