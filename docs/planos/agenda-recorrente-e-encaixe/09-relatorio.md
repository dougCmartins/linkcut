# 0011 · Agenda: criar pelo painel, série, encaixe e exceções — relatório final

- **Fechado em:** 2026-12-24 (rotina 18:45) · **Status:** Aplicado · **Executor:** `linkcut-implementador` (rotina)
- **O que o produto ganhou:** a dona e o barbeiro agendam pelo painel ou pela grade. A dona faz encaixe, repete o horário
  em série (semanal ou quinzenal, de 2 a 12 vezes), cancela a série e muda a jornada de um barbeiro só por um período. A tela de
  configurações avisa quando a duração de um serviço não combina com o intervalo da agenda.

| Tarefa | Commit | Revisão |
|---|---|---|
| T1 Migrations, Data e `CreateBookingRequest` | `979c063` | `07-revisao-tarefa-1.md` |
| T2 `StaffSlotCheck` e horários livres | `e71ee84` | `07-revisao-tarefa-2.md` |
| T3 `POST schedule/appointments` | `577663f` | `07-revisao-tarefa-3.md` |
| T4 Encaixe | `26846f6` | `07-revisao-tarefa-4.md` |
| T5 Busca de clientes | `bf5f279` | `07-revisao-tarefa-5.md` |
| T6 Front base | `27dc893` | `07-revisao-tarefa-6.md` |
| T7a Ajustes de backend (P2 a P4) | `73914c9` | `07-revisao-tarefa-7a.md` |
| T7 Tela de agendar | `4ba9c04` | `07-revisao-tarefa-7.md` |
| T8 Entrada no painel | `9bb9be0` | `07-revisao-tarefa-8.md` |
| T9 Série | `9647fc1` | `07-revisao-tarefa-9.md` |
| T10 Cancelar série | `a63e742` | `07-revisao-tarefa-10.md` |
| T11 Front da série | `cf511cd` | `07-revisao-tarefa-11.md` |
| T12 Exceção de jornada | `8b26ed6` | `07-revisao-tarefa-12.md` |
| T13 Exceção na disponibilidade | `8728e57` | `07-revisao-tarefa-13.md` |
| T14 Seção "Horário por período" | `bcceebd` | `07-revisao-tarefa-14.md` |
| T15 Aviso de tempo fora do intervalo | `3b6d41c` | `07-revisao-tarefa-15.md` |
| T16 Agendar e cancelar série pela grade | `698d1df` | `07-revisao-tarefa-16.md` |
| T17 Acabamento e acessibilidade | `ecdaca3` | `07-revisao-tarefa-17.md` |

- **Suíte final do front:** 131 arquivos, 1058/1058 testes; typecheck e build ok. Backend sem mudança na T17 (não rodado nela).
- **Pendente com o dono:** smoke dos três cortes no aparelho (roteiro em `07-revisao-tarefa-17.md`), k6 das T2 e T13, índice da busca de
  clientes (T5) e revisão dos textos novos (lista no painel).
- **Bugs abertos ligados ao módulo:** B-0003 a B-0008 e B-0025 a B-0027 em `../bugs/README.md`.
- **Não verificado:** toque em aparelho real; contraste com cor de destaque personalizada pela barbearia.
