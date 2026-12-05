# Molde da spec de módulo

Preencha tudo. Sem dado: "não informado" ou `[DECIDIR Dn]`. Não invente.

```text
# <Nome do módulo> — spec
Status: rascunho | aprovada   Data: <AAAA-MM-DD>

## 1. Problema e público
## 2. Concorrência (resumo de 01-concorrencia.md)
| Concorrente | Como resolve | Ponto forte | Ponto fraco | Fonte |
Diferencial do linkcut: <1 a 3 linhas>

## 3. Escopo
MVP: <lista numerada>
Fora do MVP: <lista>

## 4. Critérios de aceite
AC1: Dado … quando … então …   (testável, um comportamento por AC)

## 5. Backend (Laravel, padrão de base-linkcut.md)
- Domínio/pasta: <...>
- Actions: <NomeAction: entrada Data → saída>
- Data (Spatie): <campos e validação>
- Models/migrations: <tabelas, colunas, índices>
- Rotas/API: <método, path, auth, resposta>
- Jobs/eventos/filas: <se houver>
- Testes: <feature/unit por AC>

## 6. Frontend (Vue)
- Telas/rotas: <...>
- Componentes do DS reutilizados: <...>
- Componentes novos (passam por linkcut-evoluir-design-system): <...>
- Estados: vazio, carregando, erro, sucesso
- Testes: <...>

## 7. Riscos e decisões
Riscos: <...>
[DECIDIR D1] <pergunta> — Opções: A) … B) …

## 8. Tarefas sugeridas
R1 backend base · R2 API + testes · R3 telas · R4 polimento (cada uma com "pare ao terminar")
```
