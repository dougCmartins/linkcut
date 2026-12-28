# B-0040: revisão independente (dependências do backend)

Escopo: diff não commitado sobre `b60e8b6`, só `backend/composer.lock`.
Limite: as regras deste revisor só permitem `git diff/log/show`, `ls` e `grep`. O audit, a suíte e a comparação de versões foram executados por outros subagentes, e os resultados chegaram pelo orquestrador. O revisor não os repetiu.

## Critérios de aceite

| # | AC | Status | Evidência |
|---|----|--------|-----------|
| 1 | `composer audit --no-dev` sai 0 | ✅ | Saída recebida (linkcut-verificador): "No security vulnerability advisories found.", exit 0 |
| 2 | Só os três pacotes mudam, por patch/minor compatível | ✅ | `git diff`: `egulias/email-validator` 4.0.5 → 4.0.7, `league/commonmark` 2.11.1 → 2.12.0, `nette/utils` 4.1.6 → 4.1.7. Constraints no lock: `^3.2.1\|^4.0` (`:1387`), `^2.8.1` (`:1400`), `^4.0` (`:3306`). `content-hash` e `require` dos três sem mudança |
| 3 | A validação de e-mail não abre risco | ✅ com ressalva | Resultado recebido (linkcut-implementador): 4.0.5 × 4.0.7 com cerca de 60 mil entradas, 97 divergências, descritas como só bordas; `a. b@x.com` passa a ser aceito pela regra do app. Ressalva: o efeito em login, cadastro e envio foi analisado por leitura, sem reprodução nas rotas |

Contagem: 3 ✅ / 0 ❌.

Suíte com o lock novo (recebida): `php artisan test` exit 0, 41 passed, 1086 warnings, 5814 asserções, 0 falhas.

## AC3: caminho de `ana. souza@example.com`, por leitura

- **Regra:** passa. `LocalPart.php:137-140` libera texto depois do espaço quando o caractere anterior é um ponto. `#[Email]` sem modo usa `rfc`, que não recusa avisos.
- **Login** (`StartLogin.php:38-45`): procura o texto exato. Sem conta com esse texto, a resposta é o mesmo `InvalidCredentialsException` de senha errada. Não encontra a conta `ana.souza@example.com`.
- **Cadastro** (`SendSignUpCode.php:26-43`): só tira espaço das pontas. Grava e envia o código para o endereço com espaço, e a tela recebe a resposta normal. Concluir ainda exige o código (`ConsumeSignUpCode.php:26-37`), ligado ao texto exato.
- **Agendamento e convite** (`FindOrCreateClient.php:21`, `CreateStaffInvite.php:24`): gravam o endereço com espaço, sem exigir código.
- **Envio:** o `Address` do Symfony também aceita (`vendor/symfony/mime/Address.php:166-181`, que usa o mesmo `LocalPart`). O comando fica `RCPT TO:<ana. souza@example.com>` (`SmtpTransport.php:275`). O esperado é o servidor SMTP recusar e o job da fila falhar; não testado.
- **Injeção:** quebra de linha é recusada pela regra do Laravel (`ValidatesAttributes.php:1297`) e caracteres de controle, tab incluído, pelo `Address.php:64`. `<`, `>`, vírgula e ponto e vírgula fora de aspas são recusados em `LocalPart.php:18-27`.
- **Limite de envio:** variações com espaço geram chaves diferentes no limite por e-mail (`AppServiceProvider.php:79` e `:98`). Só importa se o servidor SMTP remover o espaço, e o limite de 20 por hora por IP continua valendo. Comentários entre parênteses na parte local, aceitos pela mesma regra, já permitem variações assim.

Não há caminho visível para tomar a conta de outra pessoa.

## Achados

1. **MENOR, não bloqueia** `backend/src/Domain/Identity/Data/SignUpCodeRequestData.php:16`
   - Está: `#[Email]` sem modo aceita espaço depois do ponto. O mesmo vale para `SignUpData.php:22`, `BookingRequestInputData.php:32`, `CreateAppointmentData.php:39`, `CreateSeriesData.php:49` e `InviteStaffData.php:18`.
   - Efeito: um erro de digitação passa pela validação, e o código, a confirmação ou o convite não chega.
   - Deveria: recusar na entrada, com registro próprio. `#[Email(Email::RfcValidation, Email::FilterEmailValidation)]` recusa espaço sem aspas. Antes, conferir o efeito em e-mails com acento, que o modo `filter` recusa.
2. **MENOR, não bloqueia** `docs/planos/caixa-diario/06-gates-tarefa-9.md:10`
   - Está: diz que o aviso "vira B-0040", mas `docs/planos/bugs/README.md` não tem essa linha.
   - Situação: o orquestrador informou que inclui a linha no commit de registros.

Total: 0 CRITICAL, 0 IMPORTANTE, 2 MENOR.

Observação: pela data no lock, `egulias/email-validator` 4.0.7 e `league/commonmark` 2.12.0 saíram em 28/12, o dia desta revisão.

## Veredito

**APROVADA**. O primeiro parecer era CORRIGIR só por falta de prova; as saídas do audit, da suíte e da comparação de versões foram recebidas depois. O achado 1 pede registro próprio.
