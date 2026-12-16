# Gates da tarefa 0006 T5 — Fechamento do módulo (rotina 16/12 18:45)

| Gate | Veredito | Evidência |
|---|---|---|
| G1 estilo PHP | ✅ | `vendor/bin/pint --test` passou |
| G2 testes backend | ✅ | `APP_LOCALE=pt_BR APP_KEY=<efêmera, só variável> php artisan test --log-junit`: 651 testes, 3379 asserções, 0 falhas, 0 erros (620 warnings = `.env` ausente). **AC33:** `ArchitectureTest` 2/2 e `QueryBudgetTest` 13/13 dentro da suíte |
| G3 frontend | ✅ | `npx vitest run` 102 arquivos, 608 testes, 0 falhas; `npm run typecheck` 0 erros; `npm run build` ok |
| G4 dependências | ✅ | nenhuma dependência nova no módulo (`composer.json/lock`, `package.json/lock` sem diff). Pré-existentes: `npm audit` vite 8.3.0-8.3.6 critical (GHSA-p4f5-76q4-ffq7, dev server) e vue-i18n/@intlify high; `composer audit` 40 advisories em 13 pacotes (laravel/framework, symfony/*, phpseclib, guzzle, pulse, jwt, livewire). Perguntas no painel |
| G5 ACs | ✅ AC1-AC33 · ⏳ AC34 | AC1-AC32 provados nas T1-T4 (`06-gates-tarefa-1.md` a `-4.md`); AC33 acima; AC34 é o smoke de ponta a ponta no navegador (com o dono) |
| G6 isolamento e i18n | ✅ | provados por tarefa (T2 AC16 isolamento; textos das T3/T4 em `pt-BR.ts`) |
| G7 performance | ✅ com ressalva | `QueryBudgetTest` verde (lista da tela do serviço com consultas fixas, T2); T4 estático (`06-gates-tarefa-4-g7.md`). k6 `loadtest/public.js` (T1) e Lighthouse do link da bio: sem stack na nuvem, com o dono |
| G8 smoke | n.a. | sem navegador na nuvem; roteiro do AC34 abaixo |
| G9 escopo | ✅ | T5 não muda código |
| G10 revisão | ✅ | T1 ciclo 2, T2 ciclo 0, T3 ciclo 0, T4 ciclo 1 (`07-revisao-tarefa-1.md` a `-4.md`) |

## Nota de ambiente
- A primeira rodada do G2 sem `APP_LOCALE=pt_BR` deu 45 falhas (código de SMS e textos traduzidos); com a variável, como nas rodadas anteriores, 0 falhas.

## Smoke AC34 para o dono (`dona@cortefino.app`, 375 px e desktop)
1) Configurações > Agenda: criar "Corte VIP com Rafael" R$ 80 e, em "Quem faz este serviço", ligar só o Rafael; salvar. 2) Abrir o link da bio: o VIP aparece; escolher → Rafael já selecionado, sem "Qualquer um"; agendar → sai por R$ 80 com o Rafael. 3) Escolher o Corte (R$ 65): "Qualquer um" e todos os barbeiros. 4) Rodar Lighthouse celular (≥ 90, CLS ≤ 0,1) e o k6 de `06-gates-tarefa-1.md`.
