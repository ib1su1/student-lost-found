<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer
require_once __DIR__ . '/../vendor/autoload.php';


function sendEmail($recipientEmail, $recipientName, $subject, $message)
{
    $mail = new PHPMailer(true);

    try {

        // ==================================
        // 1. SMTP CONFIGURATION
        // ==================================

        $mail->isSMTP();

        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = 'studentlostandfoundnys@gmail.com';

        // Enter your Google App Password privately here
        $mail->Password = 'YOUR_APP_PASSWORD_HERE';

        // Gmail secure connection (SSL/TLS)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;

        $mail->Timeout = 30;

        // ==================================
        // 2. DEBUGGING
        // ==================================

        $mail->SMTPDebug = 2;
        $mail->Debugoutput = 'html';

        // ==================================
        // 3. SENDER DETAILS
        // ==================================

        $mail->setFrom(
            'studentlostandfoundnys@gmail.com',
            'Student Lost and Found System'
        );

        // ==================================
        // 4. RECIPIENT DETAILS
        // ==================================

        $mail->addAddress($recipientEmail, $recipientName);

        // ==================================
        // 5. EMAIL CONTENT
        // ==================================

        $mail->isHTML(true);

        $mail->Subject = $subject;

        $mail->Body = $message;

        $mail->AltBody = strip_tags($message);

        // ==================================
        // 6. SEND EMAIL
        // ==================================

        $mail->send();

        return true;

    } catch (Exception $e) {

        echo "<p style='color:red;'>";

        echo "Email could not be sent: ";

        echo htmlspecialchars($mail->ErrorInfo);

        echo "</p>";

        return false;
    }
}

?>