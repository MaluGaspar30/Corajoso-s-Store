
<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function enviarEmailLoja($destinatario, $nomeDestinatario, $assunto, $corpoHtml, $corpoTexto = '')
{
    require_once __DIR__ . '/vendor/autoload.php';

    $config = require 'C:/xampp/config/smtp.php';

    if (!is_array($config) || empty($config['usuario']) || empty($config['senha'])) {
        error_log('Configuração SMTP inválida.');
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['usuario'];
        $mail->Password   = $config['senha'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($config['usuario'], "Corajoso's Store");
        $mail->addAddress($destinatario, $nomeDestinatario);

        $mail->isHTML(true);
        $mail->Subject = $assunto;
        $mail->Body    = $corpoHtml;
        $mail->AltBody = $corpoTexto !== '' ? $corpoTexto : strip_tags($corpoHtml);

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log('Erro PHPMailer: ' . $mail->ErrorInfo);
        return false;
    }
}
