<?php
// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;


require_once 'PHPMailer/PHPMailer.php';
require_once 'PHPMailer/SMTP.php';
require_once 'PHPMailer/Exception.php';

// Load Composer's autoloader (if using Composer)
// require 'vendor/autoload.php';

// Or include PHPMailer files manually if not using Composer:
// require 'path/to/PHPMailer/src/Exception.php';
// require 'path/to/PHPMailer/src/PHPMailer.php';
// require 'path/to/PHPMailer/src/SMTP.php';
function sendmail($to,$to_name,$from,$from_name,$subject,$html,$txt){
    // Create an instance
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->SMTPDebug = SMTP::DEBUG_OFF;                      // Disable verbose debug output (use DEBUG_SERVER for troubleshooting)
        $mail->isSMTP();                                         // Send using SMTP
        $mail->Host       = 'mail.gfsoluciones.cl';                  // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                                // Enable SMTP authentication
        $mail->Username   = 'secretsanta@gfsoluciones.cl';            // SMTP username
        $mail->Password   = 'REDACTED';                     // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;      // Enable TLS encryption; PHPMailer::ENCRYPTION_SMTPS for SSL
        $mail->Port       = 465;                                 // TCP port (587 for TLS, 465 for SSL)

        // Recipients
        $mail->setFrom($from, $from_name);
        $mail->addAddress($to, $to_name);     // Add a recipient
        // $mail->addReplyTo('noreply@example.com', 'Reply To Name');
        
        // You can add more recipients
        // $mail->addCC('cc@example.com');
        // $mail->addBCC('bcc@example.com');

        // Attachments (optional)
        // $mail->addAttachment('/path/to/file.pdf');         // Add attachments
        // $mail->addAttachment('/path/to/image.jpg', 'new-name.jpg');    // Optional name

        // Content
        $mail->isHTML(true);                                  // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $txt;

        $mail->send();
        return 'OK';
    } catch (Exception $e) {
        return "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}
?>