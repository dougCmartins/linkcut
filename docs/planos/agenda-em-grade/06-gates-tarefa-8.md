# Gates: 0007 T8 (`AgendaGridView`, `AgendaDayNav`, estados, legenda e link) · não commitado, ciclo 1

G3 e G4: saídas recebidas pelo revisor, não reexecutadas por ele.

| Gate | Comando | Resultado | Evidência |
|---|---|---|---|
| G1 | `vendor/bin/pint --test` | n.a. | Só frontend. |
| G2 | `php artisan test` | n.a. | Só frontend. |
| G3 | `npm run typecheck && npx vitest run && npm run build` | ✅ | Repetido no ciclo 1: typecheck exit 0, Vitest 799/799 (121 arquivos), build ok. |
| G4 | `npm audit --omit=dev` | ✅ | 0 vulnerabilidades (ciclo 0; o ciclo 1 não mexeu em dependências). |
| G5 | revisão independente | ✅ | 10/10 ACs (`07-revisao-tarefa-8.md`). Ciclo 0: 9/10, faltava o AC26. |
| G6 | revisão independente | ✅ | Troca de unidade e saída limpam o store; sem texto solto, hex ou segredo. |
| G7 | k6 / `QueryBudgetTest` | n.a. | Sem backend. |
| G8 | smoke de tela | pendente, com o dono | Sem stack nem navegador na rotina: a tarefa fecha "com ressalva". Roteiro abaixo. |
| G9 | `git status --short` | ✅ | 11 arquivos de código, todos da tarefa ou dos herdados da T5, T6 e T7, mais os dois pareceres. |
| G10 | revisão independente | ✅ APROVADA | Ciclo 0 CORRIGIR (I1, texto do vazio); ciclo 1 com 0 CRITICAL, 0 IMPORTANTE, 2 MENOR. |

## Roteiro do G8 (dono)

Preparo: `make up`, `make seed`, SPA em `http://localhost:5173`. Fazer em 375 px e no desktop, e anotar o que viu.

Como `dona@cortefino.app`:

1. No painel, tocar em "Ver agenda em grade": abre `/painel/agenda` no dia de hoje.
2. Rolar nos dois eixos: horas e cabeçalho ficam fixos, e a página não rola na horizontal fora da grade.
3. Tocar em "Próximo dia", "Dia anterior" e "Hoje": a data por extenso muda, os botões travam durante a carga e o esqueleto não faz a tela pular (M1). Olhar também um dia de jornada curta.
4. Conferir coluna cinza de quem não trabalha no dia, faixa "Intervalo" e as seis amostras da legenda, visíveis no tema claro e no escuro.
5. Num atendimento de 30 min, o texto não estoura o bloco.
6. Na equipe, criar uma exceção em "Horário por período" e voltar à grade naquele dia: a coluna muda.
7. Derrubar a API e tocar em "Próximo dia": aparece o erro com "Tentar de novo" e a grade anterior continua. Subir a API e tentar de novo: abre o dia que falhou.
8. Trocar de aba e voltar: a grade se atualiza sem esqueleto.
9. Trocar de unidade com a grade aberta: a grade antiga some e entra a da unidade nova.
10. No desktop, entrar na grade com Tab (uma parada só) e andar com as setas: o foco não fica escondido sob o cabeçalho ou as horas.
11. Tocar em horário livre e em atendimento: nada abre ainda (T9 e T10).

Como `barbeiro@cortefino.app`:

12. O link aparece no painel e a grade mostra só a própria coluna.

Vazio:

13. Com um barbeiro sem registro de equipe na unidade: aparece "Nenhuma agenda para mostrar neste dia..." com a orientação de falar com a dona.
