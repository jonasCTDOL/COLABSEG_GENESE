<?php
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Verificação de login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['login_error'] = "Você precisa estar logado para acessar esta página.";
    header("Location: login.php");
    exit();
}

// Conexão com o banco de dados
$mysqli = new mysqli("localhost", "ctdolc07_colabsegv2", "1@Sargento2024", "ctdolc07_colabseg-v2");

// Verifica se a conexão foi estabelecida corretamente
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

// Verificar e obter o ID da colaboração
if (!isset($_GET['id'])) {
    die("ID da colaboração não especificado.");
}
$colaboracao_id = (int)$_GET['id'];

// Obter os detalhes da colaboração
$query = "SELECT * FROM colaboracoes WHERE id = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $colaboracao_id);
$stmt->execute();
$result = $stmt->get_result();
$colaboracao = $result->fetch_assoc();
$stmt->close();

if (!$colaboracao) {
    die("Colaboração não encontrada.");
}

// Processar a alteração de status e envio de e-mail
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novo_status = $_POST['status'] ?? $colaboracao['status'];
    $observacao = $_POST['observacoes'] ?? '';
    $email_destino = $_POST['email_destino'] ?? '';

    // Atualizar status e observações no banco de dados
    $update_query = "UPDATE colaboracoes SET status = ?, observacoes = CONCAT(COALESCE(observacoes, ''), '\n', ?) WHERE id = ?";
    $stmt = $mysqli->prepare($update_query);
    $stmt->bind_param("ssi", $novo_status, $observacao, $colaboracao_id);
    $stmt->execute();
    $stmt->close();

    // Registrar log de alteração de status
    $log_query = "INSERT INTO logs (colaboracao_id, tipo_log, descricao, data_criacao) VALUES (?, 'Status Atualizado', 'Status alterado para $novo_status', NOW())";
    $stmt = $mysqli->prepare($log_query);
    $stmt->bind_param("i", $colaboracao_id);
    $stmt->execute();
    $stmt->close();

    // Enviar e-mail se solicitado
    if (isset($_POST['send_email']) && filter_var($email_destino, FILTER_VALIDATE_EMAIL)) {
        $subject = "Detalhes da Colaboração ID: $colaboracao_id";
        $message = "Detalhes da Colaboração:\n\n" .
                   "ID: {$colaboracao['id']}\n" .
                   "Tipo: {$colaboracao['tipo_colaboracao']}\n" .
                   "Descrição: {$colaboracao['descricao']}\n" .
                   "Status: $novo_status\n" .
                   "Observações: $observacao\n";
        $headers = "From: seuemail@exemplo.com";

        if (mail($email_destino, $subject, $message, $headers)) {
            // Gravar log de envio de e-mail
            $log_query = "INSERT INTO logs (colaboracao_id, tipo_log, descricao, data_criacao) VALUES (?, 'E-mail', 'E-mail enviado para $email_destino', NOW())";
            $stmt = $mysqli->prepare($log_query);
            $stmt->bind_param("i", $colaboracao_id);
            $stmt->execute();
            $stmt->close();
            echo "E-mail enviado com sucesso!";
        } else {
            echo "Erro ao enviar o e-mail.";
        }
    }

    // Redirecionar para evitar reenvio de formulário
    header("Location: detalhes.php?id=$colaboracao_id");
    exit();
}

// Obter o histórico de logs para a colaboração específica
$log_query = "SELECT tipo_log, descricao, data_criacao FROM logs WHERE colaboracao_id = ? ORDER BY data_criacao DESC";
$stmt = $mysqli->prepare($log_query);
$stmt->bind_param("i", $colaboracao_id);
$stmt->execute();
$log_result = $stmt->get_result();
$logs = [];
if ($log_result->num_rows > 0) {
    while ($log = $log_result->fetch_assoc()) {
        $logs[] = $log;
    }
}
$stmt->close();

// Fechar conexão com o banco de dados
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Colaboração - ID <?= htmlspecialchars($colaboracao_id) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Detalhes da Colaboração - ID <?= htmlspecialchars($colaboracao_id) ?></h1>
        <a href="index.php">Voltar para a lista</a>
    </header>

    <main>
        <section>
            <h2>Informações da Colaboração</h2>
            <p><strong>ID:</strong> <?= htmlspecialchars($colaboracao['id'] ?? '') ?></p>
            <p><strong>Tipo:</strong> <?= htmlspecialchars($colaboracao['tipo_colaboracao'] ?? '') ?></p>
            <p><strong>Descrição:</strong> <?= htmlspecialchars($colaboracao['descricao'] ?? '') ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($colaboracao['status'] ?? '') ?></p>
            <p><strong>Observações:</strong> <br><?= nl2br(htmlspecialchars($colaboracao['observacoes'] ?? '')) ?></p>
            <p><strong>Data de Criação:</strong> <?= htmlspecialchars($colaboracao['data_criacao'] ?? '') ?></p>
        </section>

        <section>
            <h2>Alterar Status, Observações e Enviar E-mail</h2>
            <form method="POST">
                <label for="status">Status:</label>
                <select name="status">
                    <option value="Aguardando" <?= $colaboracao['status'] == 'Aguardando' ? 'selected' : '' ?>>Aguardando</option>
                    <option value="Atendido" <?= $colaboracao['status'] == 'Atendido' ? 'selected' : '' ?>>Atendido</option>
                    <option value="Irrelevante" <?= $colaboracao['status'] == 'Irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
                </select>

                <label for="observacoes">Observações:</label>
                <textarea name="observacoes" rows="4" placeholder="Adicione observações aqui..."></textarea>

                <label for="email_destino">E-mail para envio (opcional):</label>
                <input type="email" name="email_destino" placeholder="destinatario@exemplo.com">

                <button type="submit">Salvar Alterações</button>
                <button type="submit" name="send_email">Salvar e Enviar por E-mail</button>
            </form>
        </section>

        <section>
            <h2>Histórico de Atualizações e Envio de E-mails</h2>
            <?php if (empty($logs)): ?>
                <p>Não há registros de alterações ou envios de e-mail para esta colaboração.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Tipo</th>
                            <th>Descrição</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= htmlspecialchars($log['data_criacao']) ?></td>
                                <td><?= htmlspecialchars($log['tipo_log']) ?></td>
                                <td><?= htmlspecialchars($log['descricao']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
