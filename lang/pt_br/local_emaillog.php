<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings em português do Brasil.
 *
 * @package    local_emaillog
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Log de e-mails';
$string['reportname'] = 'Log de e-mails';
$string['emaillog:view'] = 'Ver o log de e-mails';
$string['emaillog:resend'] = 'Reenviar e-mails do log';
$string['messageprovider:emailfailures'] = 'Alerta quando muitos e-mails falham';

// Configurações.
$string['patchstatus'] = 'Status do patch no core';
$string['patchok'] = 'O patch no core está aplicado: todo e-mail enviado pelo Moodle é registrado, com sucesso ou com erro.';
$string['patchmissing'] = 'O patch no core <strong>não está aplicado</strong> em <code>lib/moodlelib.php</code>. Só as falhas estão sendo registradas. No servidor, rode: <code>php local/emaillog/cli/apply_patch.php</code> (veja o README). Rode de novo após cada atualização do Moodle.';
$string['loggingdisabled'] = 'O registro está desativado nas configurações do plugin.';
$string['enabled'] = 'Ativar registro';
$string['enabled_desc'] = 'Registra todo e-mail que o Moodle entrega ao servidor de e-mail.';
$string['storebody'] = 'Guardar o conteúdo dos e-mails';
$string['storebody_desc'] = 'Guarda o corpo em texto e HTML. Necessário para ver o conteúdo e para reenviar. Contém dados pessoais (LGPD).';
$string['retentiondays'] = 'Guardar registros por (dias)';
$string['retentiondays_desc'] = 'Registros mais antigos são apagados toda noite. 0 guarda para sempre.';
$string['alerts'] = 'Alertas de falha';
$string['alertthreshold'] = 'Limite para alerta (falhas)';
$string['alertthreshold_desc'] = 'Avisa os administradores quando pelo menos esta quantidade de e-mails falhar dentro da janela abaixo. 0 desativa os alertas.';
$string['alertwindow'] = 'Janela do alerta (minutos)';
$string['alertwindow_desc'] = 'Período usado para contar as falhas. No máximo um alerta é enviado por janela.';

// Tarefas.
$string['task_resend'] = 'Reenviar e-mails do log';
$string['task_cleanup'] = 'Apagar registros antigos do log de e-mails';
$string['task_checkfailures'] = 'Verificar falhas de envio de e-mail';

// Relatório.
$string['sent24h'] = 'Aceitos nas últimas 24h';
$string['failed24h'] = 'Falhas nas últimas 24h';
$string['sent7d'] = 'Aceitos nos últimos 7 dias';
$string['failed7d'] = 'Falhas nos últimos 7 dias';
$string['datefrom'] = 'De';
$string['dateto'] = 'Até';
$string['status_all'] = 'Todos';
$string['component_all'] = 'Todos';
$string['statussent'] = 'Aceito pelo servidor';
$string['statusfailed'] = 'Falhou';
$string['statussent_help'] = 'O servidor de e-mail aceitou a mensagem: ela saiu do Moodle. A entrega na caixa de entrada depende do servidor de e-mail e do provedor do destinatário.';
$string['statusfailed_help'] = 'O e-mail não saiu do Moodle. Veja o erro abaixo.';
$string['search'] = 'Buscar';
$string['search_placeholder'] = 'E-mail, nome, assunto, erro, ID';
$string['apply'] = 'Filtrar';
$string['reset'] = 'Limpar';
$string['extrafilteractive'] = 'Há um filtro de usuário ou de curso ativo. Clique em "Limpar" para removê-lo.';
$string['col_time'] = 'Data';
$string['col_recipient'] = 'Destinatário';
$string['col_type'] = 'Tipo de notificação';
$string['col_subject'] = 'Assunto';
$string['col_status'] = 'Status';
$string['col_resends'] = 'Reenvios';
$string['col_error'] = 'Erro';
$string['col_smtpid'] = 'ID na fila do servidor';
$string['col_messageid'] = 'Message-ID';
$string['col_from'] = 'Remetente';
$string['col_component'] = 'Componente';
$string['col_origin'] = 'Origem';
$string['nosubject'] = '(sem assunto)';
$string['resendof'] = 'Reenvio do #{$a}';

// Detalhes.
$string['details'] = 'E-mail';
$string['backtoreport'] = 'Voltar ao log de e-mails';
$string['emailchanged'] = 'O endereço atual do usuário é {$a}. O reenvio vai para o endereço atual.';
$string['allemailsofuser'] = 'Todos os e-mails deste usuário';
$string['replyto'] = 'Responder para';
$string['mailer'] = 'Método de envio';
$string['attachment'] = 'Anexo';
$string['attachnotresent'] = '(anexos não são reenviados)';
$string['requestedby'] = 'Reenvio solicitado por';
$string['body'] = 'Conteúdo';
$string['bodyhtml'] = 'Conteúdo HTML';
$string['bodytext'] = 'Conteúdo em texto';
$string['bodynotstored'] = 'O conteúdo deste e-mail não foi guardado.';

// Reenvio.
$string['resendselected'] = 'Reenviar selecionados';
$string['resendallfailed'] = 'Reenviar todas as falhas deste filtro ({$a})';
$string['resendhelp'] = 'Os reenvios rodam em segundo plano (cron) em poucos minutos. Cada tentativa aparece como uma nova linha ligada ao original. É usado o endereço atual do perfil do usuário.';
$string['resendtitle'] = 'Reenviar e-mails';
$string['resendconfirm'] = '{$a} e-mail(s) serão reenviados em segundo plano com o conteúdo guardado. Continuar?';
$string['resendconfirmbutton'] = 'Reenviar';
$string['resendqueued'] = '{$a} e-mail(s) na fila para reenvio. Atualize esta página em alguns minutos para ver o resultado.';
$string['noselection'] = 'Nenhum e-mail selecionado.';
$string['toomany'] = 'E-mails demais. Refine o filtro para no máximo {$a}.';
$string['error_nobody'] = 'Não reenviado: o conteúdo do e-mail original não foi guardado.';
$string['error_userdeleted'] = 'Não reenviado: o usuário foi excluído.';
$string['error_usersuspended'] = 'Não reenviado: o usuário está suspenso ou não pode fazer login.';
$string['error_noaddress'] = 'Não reenviado: sem endereço de e-mail.';
$string['error_blocked'] = 'Não enviado: o Moodle barrou o e-mail antes do servidor (endereço vazio ou inválido, usuário excluído ou limite de devoluções atingido).';
$string['error_skipped'] = 'Não enviado: o Moodle ignorou o e-mail ($CFG->noemailever ou usuário suspenso).';
$string['error_nopatch'] = 'O Moodle informou sucesso, mas sem o patch no core não é possível saber a resposta do servidor de e-mail.';

// Alertas.
$string['alertsubject'] = '[{$a->site}] {$a->count} e-mails falharam nos últimos {$a->minutes} minutos';
$string['alertbody'] = '{$a->count} e-mails não conseguiram sair do Moodle nos últimos {$a->minutes} minutos.

Último erro: {$a->lasterror}

Log de e-mails: {$a->url}';
$string['alertsmall'] = '{$a->count} e-mails falharam nos últimos {$a->minutes} minutos';

// Limite mensal.
$string['messageprovider:monthlyquota'] = 'Alerta de limite mensal de e-mails';
$string['task_checkquota'] = 'Verificar o limite mensal de e-mails';
$string['monthlyquota'] = 'Limite mensal de e-mails';
$string['monthlyquota_desc'] = 'Para planos com quantidade contratada de e-mails por mês. Todo e-mail registrado conta (aceitos + falhas, incluindo reenvios), por mês do calendário no fuso horário do site. O relatório mostra a barra de uso e os administradores recebem uma notificação (sino + e-mail) ao atingir o percentual de aviso e novamente ao chegar a 100%. Os registros do mês atual nunca são apagados pela limpeza automática.';
$string['monthlylimit'] = 'E-mails contratados por mês';
$string['monthlylimit_desc'] = 'Exemplo: 10000. 0 desativa o limite mensal.';
$string['monthlywarnpercent'] = 'Avisar ao atingir (%)';
$string['monthlywarnpercent_desc'] = 'Percentual do limite mensal que dispara o primeiro alerta. O segundo alerta é enviado em 100%.';
$string['upgradepercent'] = 'Mostrar botão "contratar mais envios" a partir de (%)';
$string['upgradepercent_desc'] = 'A partir deste percentual de uso, o relatório mostra um botão de WhatsApp para contratar mais envios no mês atual.';
$string['whatsappnumber'] = 'WhatsApp para contratar mais envios';
$string['whatsappnumber_desc'] = 'Com código do país e DDD, só números (exemplo: 5511900000000). Deixe vazio para esconder o botão.';
$string['buymore'] = 'Contratar mais envios pelo WhatsApp';
$string['buymore_help'] = 'Aumente o limite do mês atual.';
$string['whatsappmessage'] = 'Olá! Quero contratar mais envios de e-mail para este mês na plataforma {$a->site} ({$a->wwwroot}). Uso atual: {$a->total} de {$a->limit} e-mails ({$a->percent}%) em {$a->month}.';
$string['quota_title'] = 'Limite mensal ({$a->month}):';
$string['quota_usage'] = '{$a->total} de {$a->limit} e-mails ({$a->percent}%)';
$string['quota_details'] = 'Aceitos: {$a->sent} · Falhas: {$a->failed} · Restantes: {$a->remaining}';
$string['quota_warning'] = 'Atenção: {$a->percent}% do limite mensal já foi usado (alerta em {$a->warnpercent}%).';
$string['quota_exceeded'] = 'Limite mensal atingido: {$a->total} de {$a->limit} e-mails contratados.';
$string['quotawarning_subject'] = '[{$a->site}] {$a->percent}% do limite mensal de e-mails usado';
$string['quotawarning_body'] = 'A plataforma já enviou {$a->total} dos {$a->limit} e-mails contratados neste mês ({$a->percent}%).

Aceitos: {$a->sent}
Falhas: {$a->failed}
Restantes: {$a->remaining}

Log de e-mails: {$a->url}';
$string['quotaexceeded_subject'] = '[{$a->site}] Limite mensal de e-mails atingido ({$a->total} de {$a->limit})';
$string['quotaexceeded_body'] = 'A plataforma atingiu o limite mensal de e-mails: {$a->total} dos {$a->limit} e-mails contratados ({$a->percent}%).

Aceitos: {$a->sent}
Falhas: {$a->failed}

O Moodle continua enviando e-mails; verifique o contrato com o seu provedor de e-mail.

Log de e-mails: {$a->url}';

// Privacidade.
$string['privacy:metadata:local_emaillog'] = 'Registro dos e-mails enviados pelo Moodle.';
$string['privacy:metadata:local_emaillog:userid'] = 'Usuário destinatário.';
$string['privacy:metadata:local_emaillog:toemail'] = 'Endereço para o qual o e-mail foi enviado.';
$string['privacy:metadata:local_emaillog:subject'] = 'Assunto do e-mail.';
$string['privacy:metadata:local_emaillog:bodytext'] = 'Conteúdo do e-mail (texto).';
$string['privacy:metadata:local_emaillog:bodyhtml'] = 'Conteúdo do e-mail (HTML).';
$string['privacy:metadata:local_emaillog:status'] = 'Se o servidor de e-mail aceitou a mensagem.';
$string['privacy:metadata:local_emaillog:errormessage'] = 'Erro retornado quando o envio falhou.';
$string['privacy:metadata:local_emaillog:timecreated'] = 'Quando o e-mail foi enviado.';
