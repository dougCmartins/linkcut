# agenda-em-grade — status
- **Status:** spec aprovada (2026-12-05); decisões D1 a D6 e parecer do design system fechados pelo dono
- **Decisão no repo:** 0007 "Agenda em grade" (rascunho em `04-decisao-rascunho.md`, Status Decidido; a cópia para `docs/decisoes/0007-agenda-em-grade.md` é do orquestrador)
- **Executor:** `linkcut-implementador`
- **Tarefas:** `03-tarefas.md` (T1 a T11, ~9 dias, todas ⏳): T1 `BaseSheet`; T2 leituras em lote; T3 `GET schedule/grid`; T4 cancelar pela equipe; T5 front base; T6 `AgendaGrid` estrutura; T7 `AgendaGrid` eventos/a11y; T8 view + nav + estados; T9 folha bloquear/desbloquear; T10 folha cancelar + WhatsApp; T11 acabamento e G8
- **Dependências:** 0004 "Privacidade da agenda do barbeiro" antes de qualquer leitura de agenda (T2, T3); 0005 "Bloqueios e disponibilidade" (chave `manage_own_blocks`) antes de T3 (`can_block`) e T9; `BaseSheet` (T1) antes da folha (T9). T1 e T4 podem andar em paralelo com o resto.
- **Pendências:** nenhuma
- **Próximo passo:** conferir que a 0004 e a 0005 estão aplicadas (a pasta da 0004 ainda não existe no repo); depois o orquestrador copia o rascunho para `docs/decisoes/` e despacha a T1 (e a T4, que não depende de nada)
