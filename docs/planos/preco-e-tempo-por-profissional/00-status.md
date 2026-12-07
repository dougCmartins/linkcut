# preco-e-tempo-por-profissional — status
- **Módulo:** "Serviço exclusivo de barbeiro" (escopo mudou por decisão do dono em 2026-12-05; F25 e F26 descartados)
- **Status:** spec aprovada (2026-12-05); tarefas planejadas, nada executado
- **Decisão no repo:** rascunho em `04-decisao-rascunho.md` (0006), ainda não copiada para `docs/decisoes/`
- **Executor:** este chat (`linkcut-implementador`); Cursor só se o dono pedir
- **Tarefas (`03-tarefas.md`):** T1 backend regras ⏳ (~1 dia) · T2 backend API ⏳ (~1 dia) · T3 tela do serviço ⏳ (~1 dia, depois de T2) · T4 link da bio ⏳ (~0,5 dia) · T5 smoke e gates ⏳ (~0,5 dia)
- **Decisões pendentes:** nenhuma. Hipótese técnica a confirmar com o dono se quiser (spec R3): API recusa barbeiro ativo sem nenhum serviço
- **Achado fora do MVP:** `UpdateStaffServices.php:23-28` não confere se o serviço é da unidade (não verificado se explorável)
- **Próximo passo:** orquestrador copia `04-decisao-rascunho.md` para `docs/decisoes/0006-servico-exclusivo-de-barbeiro.md` e inicia T1
