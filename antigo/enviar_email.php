<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Função para enviar e-mail com anexos
function sendEmailWithAttachments($to, $subject, $message, $attachments = []) {
    $boundary = md5(time());

    // Cabeçalhos
    $headers = "From: noreply@seusite.com\r\n";
    $headers .= "Reply-To: noreply@seusite.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

    // Mensagem
    $body = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $body .= $message . "\r\n";

    // Anexos
    foreach ($attachments as $file) {
        if (file_exists($file)) {
            $file_name = basename($file);
            $file_type = mime_content_type($file);
            $file_content = chunk_split(base64_encode(file_get_contents($file)));

            $body .= "--$boundary\r\n";
            $body .= "Content-Type: $file_type; name=\"$file_name\"\r\n";
            $body .= "Content-Disposition: attachment; filename=\"$file_name\"\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= $file_content . "\r\n";
        }
    }

    $body .= "--$boundary--";

    // Enviar e-mail
    return mail($to, $subject, $body, $headers);
}

// Verificar se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];
    $occurrence = $_POST['occurrence'];
    $submission_date = $_POST['submission_date'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $cep = $_POST['cep'];
    $address = $_POST['address'];
    $number = $_POST['number'];
    $complement = $_POST['complement'];
    $suspect = $_POST['suspect'];
    $files = $_POST['files'];
    $email = $_POST['email'];

    $subject = "Denúncia ID: $id";
    $message = "Detalhes da Denúncia:\n\n";
    $message .= "ID: $id\n";
    $message .= "Ocorrência: $occurrence\n";
    $message .= "Data de Submissão: $submission_date\n";
    $message .= "Latitude: $latitude\n";
    $message .= "Longitude: $longitude\n";
    $message .= "CEP: $cep\n";
    $message .= "Endereço: $address, $number $complement\n";
    $message .= "Suspeito: $suspect\n";
    
    // Preparar anexos
    $attachments = [];
    if (!empty($files)) {
        $attachments = explode(',', $files); // Supondo que os arquivos estão separados por vírgula
    }

    // Enviar e-mail
    if (sendEmailWithAttachments($email, $subject, $message, $attachments)) {
        echo "E-mail enviado com sucesso!";
    } else {
        echo "Falha ao enviar o e-mail.";
    }
} else {
    echo "Método de requisição inválido.";
}
?>
