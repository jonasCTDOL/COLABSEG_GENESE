<?php
// Ativar a exibição de erros para depuração
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar sessão para identificar o usuário
session_start();
if (!isset($_SESSION['user_id'])) {
    die("Acesso negado. Faça login para acessar esta página.");
}

// Configurações de conexão com o banco de dados
$servername = "localhost";
$username = "ctdolc07_user_colabseg-v1"; // Substitua pelo seu nome de usuário
$password = "1@Sargento2024"; // Substitua pela sua senha
$dbname = "ctdolc07_colabseg-v1";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Função para exibir valores com segurança
function safeHtml($string) {
    return htmlspecialchars($string ?? 'Não especificado');
}

// Função para registrar ações na tabela log_acoes
function logAction($conn, $user_id, $username, $action, $denuncia_id) {
    $log_query = "INSERT INTO log_acoes (user_id, username, action, denuncia_id, timestamp) VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($log_query);
    $stmt->bind_param("issi", $user_id, $username, $action, $denuncia_id);
    $stmt->execute();
    $stmt->close();
}

// Função para enviar e-mail com ou sem anexo
function sendEmail($to, $subject, $message, $attachmentPath = null) {
    $headers = "From: no-reply@colabseg.ctdol.com.br\r\n";
    $headers .= "Reply-To: no-reply@colabseg.ctdol.com.br\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    if ($attachmentPath) {
        $separator = md5(time());
        $headers .= "\r\nMIME-Version: 1.0";
        $headers .= "\r\nContent-Type: multipart/mixed; boundary=\"" . $separator . "\"";
        
        // Corpo do e-mail com anexo
        $body = "--" . $separator . "\r\n";
        $body .= "Content-Type: text/plain; charset=\"utf-8\"\r\n";
        $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $body .= $message . "\r\n\r\n";
        
        // Incluir o anexo
        $body .= "--" . $separator . "\r\n";
        $body .= "Content-Type: application/octet-stream; name=\"" . basename($attachmentPath) . "\"\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n";
        $body .= "Content-Disposition: attachment; filename=\"" . basename($attachmentPath) . "\"\r\n\r\n";
        $body .= chunk_split(base64_encode(file_get_contents($attachmentPath))) . "\r\n";
        $body .= "--" . $separator . "--";
    } else {
        $headers .= "\r\nContent-Type: text/plain; charset=UTF-8";
        $body = $message;
    }

    // Enviar o e-mail
    return mail($to, $subject, $body, $headers);
}

// Obter o ID da denúncia
$id = $_GET['id'];
$query = "SELECT * FROM denuncias WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

// Função para atualizar status
if (isset($_POST['alterar_status'])) {
    $novo_status = $_POST['status'];
    $status_query = "UPDATE denuncias SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($status_query);
    $stmt->bind_param("si", $novo_status, $id);
    if ($stmt->execute()) {
        echo "Status atualizado para $novo_status com sucesso.";
        
        // Registrar ação no log
        $user_id = $_SESSION['user_id'];
        $username = $_SESSION['username'];
        logAction($conn, $user_id, $username, "Status alterado para $novo_status", $id);
    } else {
        echo "Erro ao atualizar status.";
    }
    $stmt->close();
}

// Função para adicionar observações
if (isset($_POST['atualizar_observacoes'])) {
    $observacoes = $conn->real_escape_string($_POST['observacoes']);
    $observacoes_query = "UPDATE denuncias SET observacoes = ? WHERE id = ?";
    $stmt = $conn->prepare($observacoes_query);
    $stmt->bind_param("si", $observacoes, $id);
    if ($stmt->execute()) {
        echo "Observações atualizadas com sucesso.";
        
        // Registrar ação no log
        $user_id = $_SESSION['user_id'];
        $username = $_SESSION['username'];
        logAction($conn, $user_id, $username, "Observações atualizadas", $id);
    } else {
        echo "Erro ao atualizar observações.";
    }
    $stmt->close();
}

// Enviar e-mail com os dados da denúncia
if (isset($_POST['enviar_email'])) {
    $destinatario = $_POST['destinatario'];
    $assunto = "Informações da Denúncia - ID $id";
    
    // Conteúdo do e-mail
    $mensagem = "Detalhes da Denúncia:\n\n";
    foreach ($row as $campo => $valor) {
        $mensagem .= ucfirst($campo) . ": " . safeHtml($valor) . "\n";
    }

    // Anexos
    $anexo = null;
    if (!empty($row['files'])) {
        $files = explode(',', $row['files']);
        $anexo = $files[0];  // Considerando o primeiro anexo, caso existam vários
    }

    // Enviar o e-mail
    if (sendEmail($destinatario, $assunto, $mensagem, $anexo)) {
        echo "E-mail enviado com sucesso para $destinatario.";
        
        // Registrar ação no log
        $user_id = $_SESSION['user_id'];
        $username = $_SESSION['username'];
        logAction($conn, $user_id, $username, "E-mail enviado para $destinatario", $id);
    } else {
        echo "Erro ao enviar e-mail.";
    }
}

// Obter o histórico de ações da tabela log_acoes
$log_query = "SELECT * FROM log_acoes WHERE denuncia_id = ? ORDER BY timestamp DESC";
$stmt = $conn->prepare($log_query);
$stmt->bind_param("i", $id);
$stmt->execute();
$log_result = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Detalhes da Denúncia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Detalhes da Denúncia - ID <?php echo safeHtml($row['id']); ?></h1>

    <h3>Informações da Denúncia</h3>
    <?php foreach ($row as $campo => $valor) { ?>
        <p><strong><?php echo ucfirst($campo); ?>:</strong> <?php echo safeHtml($valor); ?></p>
    <?php } ?>

    <h3>Alterar Status</h3>
    <form method="post" action="">
        <select name="status">
            <option value="Atendido">Atendido</option>
            <option value="Irrelevante">Irrelevante</option>
        </select>
        <button type="submit" name="alterar_status">Atualizar Status</button>
    </form>

    <h3>Adicionar Observações</h3>
    <form method="post" action="">
        <textarea name="observacoes" rows="5" cols="50"><?php echo safeHtml($row['observacoes']); ?></textarea><br>
        <button type="submit" name="atualizar_observacoes">Salvar Observações</button>
    </form>

    <h3>Enviar E-mail</h3>
    <form method="post" action="">
        <label for="destinatario">Destinatário:</label>
        <input type="email" name="destinatario" required><br>
        <button type="submit" name="enviar_email">Enviar E-mail</button>
    </form>

    <h3>Histórico de Ações</h3>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Usuário</th>
            <th>Ação</th>
            <th>Data/Hora</th>
        </tr>
        <?php while ($log_row = $log_result->fetch_assoc()) { ?>
        <tr>
            <td><?php echo safeHtml($log_row['id']); ?></td>
            <td><?php echo safeHtml($log_row['username']); ?></td>
            <td><?php echo safeHtml($log_row['action']); ?></td>
            <td><?php echo safeHtml($log_row['timestamp']); ?></td>
        </tr>
        <?php } ?>
    </table>
</body>
</html>
