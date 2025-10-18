<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar a sessão
session_start();

// Verificar se o ID do usuário está definido na sessão
if (!isset($_SESSION['user_id'])) {
    die("Usuário não autenticado. Faça login novamente.");
}

// Conectar ao banco de dados
$servername = "localhost";
$username = "ctdolc07_user_colabseg-v1"; // Substitua pelo seu nome de usuário
$password = "1@Sargento2024"; // Substitua pela sua senha
$dbname = "ctdolc07_colabseg-v1";

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Obter o ID da denúncia a ser visualizada
$id = $_GET['id'];
$query = "SELECT * FROM denuncias WHERE id = $id";
$result = $conn->query($query);
$row = $result->fetch_assoc();

// Verificar se o formulário de atualização de observações foi enviado
if (isset($_POST['atualizar_observacoes'])) {
    $nova_observacao = $conn->real_escape_string($_POST['observacoes']);
    $update_query = "UPDATE denuncias SET observacoes = '$nova_observacao' WHERE id = $id";
    
    if ($conn->query($update_query) === TRUE) {
        echo "Observações atualizadas com sucesso.";
        // Atualizar o valor da variável para exibir as novas observações
        $row['observacoes'] = $nova_observacao;
    } else {
        echo "Erro ao atualizar observações: " . $conn->error;
    }
}

// Verificar se o formulário de atualização de status foi enviado
if (isset($_POST['atualizar_status'])) {
    $novo_status = $conn->real_escape_string($_POST['status']);
    $update_status_query = "UPDATE denuncias SET status = '$novo_status' WHERE id = $id";
    
    if ($conn->query($update_status_query) === TRUE) {
        echo "Status atualizado para '$novo_status'.";
        // Atualizar o valor da variável para exibir o novo status
        $row['status'] = $novo_status;
    } else {
        echo "Erro ao atualizar status: " . $conn->error;
    }
}

// Obter o histórico de e-mails enviados
$email_logs_query = "SELECT * FROM email_logs WHERE denuncia_id = $id";
$email_logs_result = $conn->query($email_logs_query);

// Obter o nome de usuário
$user_id = $_SESSION['user_id']; // Agora está garantido que esta variável existe
$user_query = "SELECT username FROM login_user WHERE id = $user_id";
$user_result = $conn->query($user_query);
if ($user_result) {
    $user_row = $user_result->fetch_assoc();
    $username = $user_row['username'];
} else {
    die("Erro ao buscar o nome de usuário: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Denúncia</title>
</head>
<body>
    <header>
        <h1>Detalhes da Denúncia</h1>
        <p><strong>Usuário:</strong> <?php echo htmlspecialchars($username); ?></p>
        <a href="consulta-log.php">Voltar à Consulta de Logs</a>
        <a href="logout.php">Logout</a>
    </header>

    <p><strong>ID:</strong> <?php echo htmlspecialchars($row['id']); ?></p>
    <p><strong>Ocorrência:</strong> <?php echo htmlspecialchars($row['occurrence']); ?></p>
    <p><strong>Data de Submissão:</strong> <?php echo htmlspecialchars($row['submission_date']); ?></p>
    <p><strong>Latitude:</strong> <?php echo htmlspecialchars($row['latitude']); ?></p>
    <p><strong>Longitude:</strong> <?php echo htmlspecialchars($row['longitude']); ?></p>
    <p><strong>CEP:</strong> <?php echo htmlspecialchars($row['cep']); ?></p>
    <p><strong>Endereço:</strong> <?php echo htmlspecialchars($row['address'] . ', ' . $row['number'] . ' ' . $row['complement']); ?></p>
    <p><strong>Suspeito:</strong> <?php echo htmlspecialchars($row['suspect']); ?></p>
    <p><strong>Observações:</strong> <?php echo htmlspecialchars($row['observacoes']); ?></p>
    <p><strong>Status:</strong> <?php echo htmlspecialchars($row['status']); ?></p>

    <h3>Anexos:</h3>
    <?php
    if (!empty($row['files'])) {
        $files = explode(',', $row['files']); // Supondo que os arquivos estão separados por vírgula
        foreach ($files as $file) {
            echo "<a href='" . htmlspecialchars($file) . "' target='_blank'>" . htmlspecialchars($file) . "</a><br>";
        }
    } else {
        echo "Nenhum anexo encontrado.";
    }
    ?>

    <h3>Editar Observações</h3>
    <form method="post" action="">
        <textarea name="observacoes" rows="5" cols="50"><?php echo htmlspecialchars($row['observacoes']); ?></textarea><br>
        <button type="submit" name="atualizar_observacoes">Atualizar Observações</button>
    </form>

    <h3>Alterar Status</h3>
    <form method="post" action="">
        <select name="status" required>
            <option value="atendido">Atendido</option>
            <option value="irrelevante">Irrelevante</option>
        </select>
        <button type="submit" name="atualizar_status">Atualizar Status</button>
    </form>

    <h3>Enviar Denúncia por E-mail</h3>
    <form method="post" action="enviar_email.php">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($row['id']); ?>">
        <input type="hidden" name="occurrence" value="<?php echo htmlspecialchars($row['occurrence']); ?>">
        <input type="hidden" name="submission_date" value="<?php echo htmlspecialchars($row['submission_date']); ?>">
        <input type="hidden" name="latitude" value="<?php echo htmlspecialchars($row['latitude']); ?>">
        <input type="hidden" name="longitude" value="<?php echo htmlspecialchars($row['longitude']); ?>">
        <input type="hidden" name="cep" value="<?php echo htmlspecialchars($row['cep']); ?>">
        <input type="hidden" name="address" value="<?php echo htmlspecialchars($row['address']); ?>">
        <input type="hidden" name="number" value="<?php echo htmlspecialchars($row['number']); ?>">
        <input type="hidden" name="complement" value="<?php echo htmlspecialchars($row['complement']); ?>">
        <input type="hidden" name="suspect" value="<?php echo htmlspecialchars($row['suspect']); ?>">
        <input type="hidden" name="files" value="<?php echo htmlspecialchars($row['files']); ?>">
        <label for="email">E-mail para enviar:</label>
        <input type="email" id="email" name="email" required>
        <button type="submit">Enviar</button>
    </form>

    <h3>Histórico de E-mails Enviados</h3>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Data</th>
            <th>Para</th>
            <th>Assunto</th>
            <th>Status</th>
        </tr>
        <?php while ($email_row = $email_logs_result->fetch_assoc()): ?>
        <tr>
            <td><?php echo htmlspecialchars($email_row['id']); ?></td>
            <td><?php echo htmlspecialchars($email_row['sent_at']); ?></td>
            <td><?php echo htmlspecialchars($email_row['recipient']); ?></td>
            <td><?php echo htmlspecialchars($email_row['subject']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <?php
    // Fechar a conexão
    $conn->close();
    ?>
</body>
</html>
