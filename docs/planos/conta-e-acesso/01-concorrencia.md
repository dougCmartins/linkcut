# Conta e acesso — recorte da concorrência

Data: 2026-12-07. Concorrente único catalogado: AppBarber/AppBeleza (central de ajuda, PDFs de 16/11/2026 e relatórios de 07/12/2026). Recorte literal de `docs/planos/concorrencia/00-catalogo.md` (tabela principal, linhas 19, 78, 136, 182, 244; "Fontes adicionais", linhas 263-264). Abreviações da coluna Fonte como no catálogo (PROF = Profissionais, PRO = app do profissional, GER = gestão).

## Linhas do catálogo

| ID | Área | Funcionalidade | Como o concorrente faz | Regra/limite citado | Fonte |
|---|---|---|---|---|---|
| F13 | Profissionais e equipe | Cadastro de profissional em abas | Dados pessoais, Associação de Serviços, Horários de Trabalho, usuário (e-mail/senha) e Endereço; ao salvar avança de aba | Endereço é opcional; e-mail e senha obrigatórios para quem vai logar | "Como cadastrar um profissional… recepção.pdf", p.2-5 |
| F65 | Profissionais e equipe | Excluir/desativar profissional (soft delete) | Lixeira em Cadastros > Profissionais move para aba "Removidos"; histórico preservado | Bloqueia se houver comandas abertas associadas | PROF, "1. Como excluir/desativar um profissional?" |
| F123 | App do profissional | Trocar senha pelo app | Existe artigo sobre mudar a senha pelo aplicativo | passagem; relatório não leu o artigo | PRO, 2.8 Senha pelo Aplicativo |
| F169 | Configurações | Alterar senha do WebAdmin | Perfil > Conta > Alterar Senha, senha do profissional logado | — | GER, 2.1 Segurança e Controle de Acesso |
| F231 | Outros | Troca de titularidade da conta do sistema | Pedida em Perfil > Conta > Troca de Titularidade | Titularidade ligada ao documento cadastrado | GER, 2.11 Gestão da Conta e Planos |

## Fontes adicionais

| IDs | Informação | Fonte |
|---|---|---|
| F13 | Cadastro de profissional também pelo app (Nome, DDI, Celular, Apelido, Aniversário, E-mail, Senha) | PRO, 2.4 Cadastros no Aplicativo |
| F13, F15, F18 | Recepção: "Disponível no Aplicativo" e "Disponível na Apresentação" = NÃO, associação MANUAL, sem horário de trabalho | PROF, "8. Como cadastrar um profissional/usuário para a recepção?" |

## Leitura para o linkcut

- Só F13 tem detalhe (campos). F123 é "citada de passagem" (o relatório não leu o artigo): não há regra do concorrente para copiar; o desenho de F123/F169 segue o precedente do próprio linkcut (troca de senha do cliente).
- F65: o limite do concorrente é "comandas abertas". O linkcut não tem comanda neste módulo; o análogo em código são os atendimentos futuros (decisão 0003, `STAFF_HAS_UPCOMING_APPOINTMENTS`). Ver D4 em `02-spec.md`.
- F231: "ligada ao documento cadastrado". O linkcut não tem CPF/CNPJ na barbearia (`00-mapa-codigo.md`, F231); a troca vai por vínculo de conta, não por documento. Ver Fora do MVP.
- Lacunas (`docs/planos/concorrencia/01-lacunas.md`): F13 parcial (l.32), F65 parcial (l.105), F123 falta (l.120), F231 falta (l.227), F169 falta (l.290). Pacote "Conta e acesso" em `02-modulos.md` l.17.
