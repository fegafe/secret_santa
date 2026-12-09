<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';
require_once __DIR__ . '/PHPMailer/Exception.php';

// ---------------------------------------------------------------------------
// Email layout (shared by every email; inline styles for email clients)
// ---------------------------------------------------------------------------

function email_paragraph($html) {
    return '<p style="margin:0 0 16px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;color:#3d3428">'
         . $html . '</p>';
}

const EMAIL_LIST_STYLE = 'margin:6px 0 6px 22px;padding:0';

/** User-written text (wishlist, message) shown as a quote card. Escapes it, keeps the light formatting. */
function email_quote($text) {
    return '<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="margin:8px 0 8px">'
         . '<tr><td style="background:#fbf7ef;border:1px solid #eadfcb;border-radius:12px;padding:20px 22px;'
         . 'font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;color:#2a241d">'
         . format_text($text, EMAIL_LIST_STYLE) . '</td></tr></table>';
}

/**
 * Renders modules/mail_layout.html. Options:
 *   preheader, eyebrow, title, greeting (plain text)
 *   content (HTML, already escaped), button_url, button_label, note, footer (plain text)
 */
function render_email(array $o) {
    $tpl = file_get_contents(__DIR__ . '/mail_layout.html');
    if ($tpl === false) throw new RuntimeException('Email template not found');

    $button = '';
    if (!empty($o['button_url'])) {
        $url = e($o['button_url']);
        $button = '<table role="presentation" border="0" cellspacing="0" cellpadding="0" align="center" style="margin:28px auto 0">'
                . '<tr><td align="center" bgcolor="#b3243b" style="border-radius:999px">'
                . '<a href="' . $url . '" target="_blank" style="display:inline-block;padding:15px 34px;'
                . 'font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;'
                . 'text-decoration:none;border-radius:999px">' . e($o['button_label'] ?? 'Abrir') . '</a></td></tr></table>'
                . '<p style="margin:16px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;'
                . 'color:#8a7f72;text-align:center">¿El botón no funciona? Copia este link:<br>'
                . '<a href="' . $url . '" style="color:#b3243b;word-break:break-all">' . $url . '</a></p>';
    }
    if (!empty($o['note'])) {
        $button .= '<p style="margin:14px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.5;'
                 . 'color:#8a7f72;text-align:center">🔒 ' . e($o['note']) . '</p>';
    }

    $footer = trim((string)($o['footer'] ?? ''));
    $footer_block = '';
    if ($footer !== '') {
        $footer_block = '<tr><td style="padding:0 40px 36px">'
            . '<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0"><tr>'
            . '<td style="background:#fbf7ef;border-left:4px solid #c9a24a;border-radius:8px;padding:16px 20px;'
            . 'font-family:Georgia,\'Times New Roman\',serif;font-style:italic;font-size:17px;line-height:1.5;color:#3d3428">'
            . format_text($footer, EMAIL_LIST_STYLE) . '</td></tr></table></td></tr>';
    }

    $image = (string)cfg('mail_image', '');
    $img   = $image !== ''
        ? '<img src="' . e($image) . '" width="88" alt="" style="display:block;margin:0 auto 14px;border:0;max-width:88px;height:auto">'
        : '';

    // strtr replaces all placeholders in one pass, so user text can't inject new ones.
    return strtr($tpl, [
        '{{PREHEADER}}'    => e($o['preheader'] ?? ''),
        '{{EYEBROW}}'      => e($o['eyebrow'] ?? 'Amigo Secreto'),
        '{{TITLE}}'        => e($o['title'] ?? ''),
        '{{IMG}}'          => $img,
        '{{GREETING}}'     => e($o['greeting'] ?? ''),
        '{{CONTENT}}'      => $o['content'] ?? '',
        '{{BUTTON}}'       => $button,
        '{{FOOTER_BLOCK}}' => $footer_block,
    ]);
}

/** Sends one email. Returns 'OK' or an error description. */
function sendmail($to, $to_name, $from, $from_name, $subject, $html, $txt) {
    $smtp = cfg('smtp');
    $mail = new PHPMailer(true);
    try {
        $mail->SMTPDebug  = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = $smtp['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp['user'];
        $mail->Password   = $smtp['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = (int)$smtp['port'];
        $mail->CharSet    = PHPMailer::CHARSET_UTF8;

        $mail->setFrom($from, $from_name);
        $mail->addAddress($to, $to_name);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $txt;

        $mail->send();
        return 'OK';
    } catch (Exception $e) {
        error_log('sendmail failed: ' . $mail->ErrorInfo);
        return 'Message could not be sent. Mailer Error: ' . $mail->ErrorInfo;
    }
}
