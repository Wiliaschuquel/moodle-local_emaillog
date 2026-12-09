# Log de e-mails (local_emaillog)

Plugin local para Moodle 4.2. Ele registra **cada e-mail que o Moodle entrega ao servidor de e-mail**: quando saiu, para quem, qual tipo de notificação, se o servidor aceitou ou qual erro deu. Também permite reenviar em lote.

## O que significa cada status

| Status | Significado |
|---|---|
| **Aceito pelo servidor** | O servidor SMTP (ex.: `smtp.seudominio.com.br:465`) aceitou a mensagem. O e-mail **saiu do Moodle**. Quando o servidor informa um ID de fila (ex.: `queued as 4F2A1B`), ele aparece na coluna "ID na fila do servidor". Use esse ID para rastrear o e-mail nos logs do servidor de e-mail. |
| **Falhou** | O e-mail não saiu. A mensagem de erro do PHPMailer/SMTP fica guardada (ex.: `SMTP connect() failed`, `Could not authenticate`). |

> O Moodle não tem como saber se o e-mail chegou na caixa de entrada ou caiu no spam. Isso depende do servidor de e-mail e do provedor do aluno.

## Instalação

1. Em *Administração do site → Plugins → Instalar plugins*, envie o `local_emaillog.zip`. Outra opção é copiar a pasta `emaillog` para `moodle/local/emaillog`.
2. Conclua a atualização do banco de dados.
3. **Aplique o patch no core** (obrigatório para registrar os envios com sucesso). No servidor, a partir da pasta raiz do Moodle:

```bash
sudo -u www-data php local/emaillog/cli/apply_patch.php
```

Troque `www-data` pelo usuário do servidor web (`apache`, `nginx`...) ou rode como root. O script:
- altera 1 trecho em `lib/moodlelib.php` (função `email_to_user()`);
- cria um backup em `lib/moodlelib.php.emaillog-bak`.

Se o OPcache estiver com `validate_timestamps=0`, reinicie o PHP-FPM ou o Apache depois.

Outros comandos:

```bash
php local/emaillog/cli/apply_patch.php --check    # só verifica
php local/emaillog/cli/apply_patch.php --revert   # remove o patch
```

> ⚠️ **Toda atualização do Moodle sobrescreve o `lib/moodlelib.php` e remove o patch.** Rode o `apply_patch.php` de novo depois de cada atualização. Sem o patch, o relatório mostra um aviso amarelo e só as falhas continuam sendo registradas.

### Patch manual (se o script não puder ser usado)

Em `lib/moodlelib.php`, dentro de `email_to_user()`, troque a linha:

```php
    if ($mail->send()) {
```

por:

```php
    // LOCAL_EMAILLOG_PATCH_BEGIN (local_emaillog). Revert: php local/emaillog/cli/apply_patch.php --revert
    $localemaillogsent = $mail->send();
    component_callback('local_emaillog', 'after_email_send',
        [$mail, $user, $from, $subject, $messagetext, $messagehtml, $attachname, $localemaillogsent]);
    // LOCAL_EMAILLOG_PATCH_END
    if ($localemaillogsent) {
```

O patch é seguro: se o plugin for desinstalado, `component_callback()` não faz nada. Qualquer erro dentro do plugin é ignorado, então o envio de e-mail nunca é afetado.

## Onde fica

- **Relatório:** *Administração do site → Relatórios → Log de e-mails* (`/local/emaillog/index.php`)
- **Configurações:** *Administração do site → Plugins → Plugins locais → Log de e-mails*

Por padrão, só administradores acessam (permissões `local/emaillog:view` e `local/emaillog:resend`).

## Funcionalidades

- **Cards de resumo:** aceitos e falhas nas últimas 24h e nos últimos 7 dias.
- **Filtros:** período, status, componente e busca livre (e-mail, nome, assunto, erro, ID da fila, Message-ID). Exporta para CSV, Excel e outros formatos.
- **Tipo de notificação:** para notificações da API de mensagens, mostra o nome do tipo (ex.: "Notificações de postagens do fórum", `mod_forum`). Para envios diretos do core, mostra a função de origem (ex.: `send_password_change_confirmation_email`).
- **Detalhes de cada e-mail:** cabeçalhos, erro completo, ID da fila SMTP, Message-ID, conteúdo HTML (exibido em área isolada, sem scripts) e texto.
- **Reenvio em lote:** marque as linhas e clique em "Reenviar selecionados", ou use "Reenviar todas as falhas deste filtro".
  - Roda em segundo plano (tarefa ad hoc do cron), em lotes de 100, com no máximo 5.000 por vez.
  - Usa o **endereço atual** do perfil, então um e-mail corrigido recebe o reenvio.
  - Cada tentativa vira uma nova linha ligada ao original ("Reenvio do #123").
  - Anexos não são reenviados.
- **Alerta de falhas:** a cada 5 minutos, se houver ≥ *limite* falhas na *janela* (padrão: 10 falhas em 60 min), os administradores recebem uma notificação no sino do Moodle e por e-mail. É enviado no máximo um alerta por janela.
- **Limite mensal de envios (plano contratado):** em *Configurações → Limite mensal de e-mails*, informe quantos e-mails o cliente contratou por mês (ex.: `10000`) e o percentual de aviso (padrão `80`).
  - Conta **aceitos + falhas** (incluindo reenvios) desde o dia 1º do mês, às 00:00, no fuso horário do site.
  - O relatório mostra uma barra de uso com o total, os aceitos, as falhas e os restantes. A barra fica verde, depois **amarela** ao atingir o percentual de aviso e **vermelha** ao atingir 100%.
  - Os administradores recebem uma notificação (sino + e-mail) ao atingir o percentual de aviso e outra ao atingir 100%: no máximo 2 alertas por mês. A verificação roda a cada 15 minutos.
  - A partir de **90%** de uso (configurável), a barra mostra o botão **"Contratar mais envios pelo WhatsApp"**. Ele abre o WhatsApp do número configurado com uma mensagem pronta: nome e endereço da plataforma, uso atual e mês. Se o campo do número ficar vazio, o botão não aparece.
  - O plugin só avisa, não bloqueia o envio.
  - Os registros do mês atual nunca são apagados pela limpeza automática.
- **Retenção:** apaga registros com mais de 90 dias (configurável) toda noite às 03:15.
- **Privacidade (LGPD):** implementa a Privacy API (exportar e apagar os dados de um usuário).

## O que NÃO é registrado

E-mails que o próprio Moodle barra **antes** de chegar ao servidor SMTP não são registrados no envio normal:
- usuário suspenso ou com autenticação "nologin";
- endereço vazio ou inválido;
- limite de devoluções (bounces) atingido;
- `$CFG->noemailever` ativo.

No reenvio, esses casos aparecem como "Falhou" com o motivo.

## Arquivos

```
emaillog/
├── cli/apply_patch.php          aplica / verifica / reverte o patch
├── classes/logger.php           grava o log e identifica a origem do e-mail
├── classes/patcher.php          lógica do patch
├── classes/resender.php         reenvio de um e-mail
├── classes/filters.php          filtros do relatório
├── classes/observer.php         fallback: registra falhas sem o patch
├── classes/output/log_table.php tabela do relatório
├── classes/task/                limpeza, alerta e reenvio em lote
├── classes/privacy/provider.php LGPD
├── db/                          tabela, permissões, tarefas, eventos, mensagens
├── lang/en, lang/pt_br          idiomas
├── index.php                    relatório
├── view.php                     detalhes de um e-mail
└── resend.php                   confirmação do reenvio
```
