<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';
require '../config.php'; // Inclui a conexão PDO e outras configurações

try {
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ids']) && isset($_POST['email'])) {
        $selectedIds = $_POST['ids'];
        $recipientEmail = $_POST['email'];

        // Busca os registros selecionados no banco de dados
        $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
        $sql = "SELECT anexo FROM anexos_teste WHERE id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($selectedIds);
        $anexos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Configura e envia o e-mail com PHPMailer
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $smtp_host; // Usar variáveis do config.php
            $mail->SMTPAuth = true;
            $mail->Username = $smtp_user; // Usar variáveis do config.php
            $mail->Password = $smtp_pass; // Usar variáveis do config.php
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            // Configura remetente e destinatário
            $mail->setFrom('anexus@ctdol.com.br', 'JONAS SPINDLER');
            $mail->addAddress($recipientEmail);

            // Configura o corpo do e-mail
            $mail->isHTML(true);
            $mail->Subject = 'Envio de Anexos Selecionados';
            $mail->Body = 'Este e-mail contém os anexos selecionados.';

            // Adiciona os arquivos selecionados como anexos
            foreach ($anexos as $anexo) {
                $filePath = $anexo['anexo'];
                if (file_exists($filePath)) {
                    $mail->addAttachment($filePath);
                } else {
                    echo "Erro: Arquivo {$filePath} não encontrado.<br>";
                }
            }

            // Envia o e-mail
            $mail->send();
            echo 'E-mail enviado com sucesso com os anexos selecionados.';
        } catch (Exception $e) {
            echo "Erro ao enviar e-mail: {$mail->ErrorInfo}<br>";
            echo "Detalhes do erro: " . $e->getMessage();
        }
    } else {
        echo 'Nenhum registro foi selecionado ou e-mail destinatário não foi fornecido.';
    }
} catch (PDOException $e) {
    echo "Erro na conexão com o banco de dados: " . $e->getMessage();
}
?>
