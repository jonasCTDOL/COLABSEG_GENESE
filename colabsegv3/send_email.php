<?php
session_start();
require 'config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verifica se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo "Usuário não autenticado.";
    exit();
}

// Função para enviar email
function enviarEmail($to, $subject, $message, $attachments = []) {
    $mail = new PHPMailer(true);

    try {
        // Configurações do servidor de e-mail
        $mail->isSMTP();
        $mail->Host = 'mail.ctdol.com.br';
        $mail->SMTPAuth = true;
        $mail->Username = 'anexus@ctdol.com.br';
        $mail->Password = '1@Sargento2024';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 465;

        // Remetente e destinatário
        $mail->setFrom('no-reply@seusite.com', 'Nome do Remetente');
        $mail->addAddress($to);

        // Conteúdo do e-mail
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = nl2br($message);

        // Anexar arquivos, se houver
        if (!empty($attachments)) {
            $files = json_decode($attachments, true);
            if (is_array($files)) {
                foreach ($files as $file) {
                    $file = trim($file);
                    $mail->addAttachment($file);
                }
            } else {
                $mail->addAttachment(trim($attachments));
            }
        }

        // Enviar e-mail
        $mail->send();
        echo "E-mail enviado com sucesso.";
    } catch (Exception $e) {
        echo "Erro ao enviar e-mail: {$mail->ErrorInfo}";
    }
}

// Processa o envio do e-mail
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'], $_POST['message'])) {
    $to = $_POST['email'];
    $message = $_POST['message'];
    $attachments = $_POST['attachments'] ?? '';

    enviarEmail($to, 'Detalhes da Colaboração', $message, $attachments);
} else {
    echo "Dados inválidos.";
}
?>
