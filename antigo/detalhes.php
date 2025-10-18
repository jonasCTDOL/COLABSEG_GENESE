<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar a sessão
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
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

// Obter o ID da denúncia
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Consultar detalhes da denúncia
$query = "SELECT id, occurrence, latitude, longitude, cep, address, number, complement, suspect, files FROM denuncias WHERE id = $id";
$result = $conn->query($query);
$denuncia = $result->fetch_assoc();

// Verificar se a denúncia existe
if (!$denuncia) {
    die("Denúncia não encontrada.");
}

// Função para registrar log
function registrarLog($conn, $user_id, $username, $action, $denuncia_id) {
    $timestamp = date("Y-m-d H:i:s");
    $query = "INSERT INTO log_acoes (user_id, username, action, denuncia_id, timestamp) VALUES ('$user_id', '$username', '$action', '$denuncia_id', '$timestamp')";
    $conn->query($query);
}

// Adicionar nova observação
if (isset($_POST['add_observacao'])) {
    $observacao = $conn->real_escape_string($_POST['observacao']);
    $updateObservacaoQuery = "UPDATE denuncias SET observacoes = CONCAT(IFNULL(observacoes, ''), '$observacao\n') WHERE id = $id";
    if ($conn->query($updateObservacaoQuery) === TRUE) {
        registrarLog($conn, $_SESSION['user_id'], $_SESSION['username'], 'Adicionou observação', $id);
        $_SESSION['observacao_message'] = "Observação adicionada com sucesso!";
        header("Location: detalhes.php?id=$id");
        exit();
    } else {
        echo "Erro ao adicionar observação: " . $conn->error;
    }
}

// Enviar email
if (isset($_POST['send_email'])) {
    $to = $_POST['email_to'];
    $subject = "Nova observação sobre a denúncia ID: $id";
    $message = $_POST['email_message'];
    $headers = "From: no-reply@seusite.com"; // Substitua pelo seu e-mail

    if (mail($to, $subject, $message, $headers)) {
        registrarLog($conn, $_SESSION['user_id'], $_SESSION['username'], 'Enviou email', $id);
        $_SESSION['email_message'] = "Email enviado com sucesso!";
    } else {
        $_SESSION['email_message'] = "Erro ao enviar email.";
    }
    header("Location: detalhes.php?id=$id");
    exit();
}

// Alterar o status da denúncia
if (isset($_POST['change_status'])) {
    $new_status = $conn->real_escape_string($_POST['status']);
    $updateStatusQuery = "UPDATE denuncias SET status = '$new_status' WHERE id = $id";
    if ($conn->query($updateStatusQuery) === TRUE) {
        registrarLog($conn, $_SESSION['user_id'], $_SESSION['username'], "Alterou status para '$new_status'", $id);
        $_SESSION['status_message'] = "Status alterado para '$new_status' com sucesso!";
        header("Location: detalhes.php?id=$id");
        exit();
    } else {
        echo "Erro ao alterar status: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Denúncia - ColabSeg</title>
    <style>
        body { background-color: #343a40; color: #ffffff; font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .header { background-color: #212529; padding: 10px; display: flex; justify-content: space-between; align-items: center; }
        .header a { color: #ffffff; text-decoration: none; padding: 5px 10px; border: 1px solid #ffffff; border-radius: 5px; transition: background-color 0.3s; }
        .header a:hover { background-color: #ffffff; color: #212529; }
        h1, h5 { color: #ffffff; }
        pre { background-color: #444; padding: 10px; border-radius: 5px; }
        form { margin-top: 20px; }
        input[type="email"], textarea { width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ccc; border-radius: 5px; }
        button { background-color: #007bff; color: #ffffff; border: none; padding: 10px 15px; border-radius: 5px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
        .alert { margin-top: 20px; padding: 10px; border-radius: 5px; color: #fff; background-color: #28a745; }
        .alert-info { background-color: #17a2b8; }
    </style>
</head>
<body>
    <div class="header">
        <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <div>
            <a href="consulta-log.php">Voltar para Consultas</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    <div>
        <h1>Detalhes da Denúncia #<?php echo $denuncia['id']; ?></h1>
        <h5>Ocorrência:</h5>
        <p><?php echo htmlspecialchars($denuncia['occurrence']); ?></p>

        <h5>Localização:</h5>
        <p>Latitude: <?php echo $denuncia['latitude']; ?>, Longitude: <?php echo $denuncia['longitude']; ?></p>

        <h5>Endereço:</h5>
        <p>CEP: <?php echo $denuncia['cep']; ?>, <?php echo htmlspecialchars($denuncia['address']); ?>, Nº <?php echo $denuncia['number']; ?>, <?php echo htmlspecialchars($denuncia['complement']); ?></p>

        <h5>Suspeito:</h5>
        <p><?php echo htmlspecialchars($denuncia['suspect']); ?></p>

        <h5>Anexo:</h5>
        <?php if (!empty($denuncia['files'])): ?>
            <a href="<?php echo $denuncia['files']; ?>" target="_blank">Ver Anexo</a>
            <br><br>
            <img src="<?php echo $denuncia['files']; ?>" alt="Anexo" style="max-width: 300px; max-height: 300px;">
        <?php else: ?>
            <p>Sem anexo.</p>
        <?php endif; ?>

        <h5>Adicionar Observação:</h5>
        <form method="post">
            <textarea name="observacao" rows="3" required></textarea>
            <button type="submit" name="add_observacao">Adicionar Observação</button>
        </form>

        <h5>Enviar Email:</h5>
        <form method="post">
            <input type="email" name="email_to" placeholder="Para:" required>
            <textarea name="email_message" placeholder="Mensagem:" rows="3" required></textarea>
            <button type="submit" name="send_email">Enviar Email</button>
        </form>

        <h5>Alterar Status:</h5>
        <form method="post">
            <select name="status" required>
                <option value="atendido">Atendido</option>
                <option value="irrelevante">Irrelevante</option>
            </select>
            <button type="submit" name="change_status">Alterar Status</button>
        </form>

        <?php
        // Mensagens de sucesso
        if (isset($_SESSION['observacao_message'])) {
            echo "<div class='alert'>" . $_SESSION['observacao_message'] . "</div>";
            unset($_SESSION['observacao_message']);
        }
        if (isset($_SESSION['email_message'])) {
            echo "<div class='alert alert-info'>" . $_SESSION['email_message'] . "</div>";
            unset($_SESSION['email_message']);
        }
        if (isset($_SESSION['status_message'])) {
            echo "<div class='alert'>" . $_SESSION['status_message'] . "</div>";
            unset($_SESSION['status_message']);
        }
        ?>
    </div>
</body>
</html>
