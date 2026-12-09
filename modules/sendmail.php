<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';
require_once __DIR__ . '/PHPMailer/Exception.php';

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
