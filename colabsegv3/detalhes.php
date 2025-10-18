<?php
session_start();
require 'config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verifica se o usuário está logado e é um administrador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Verifica se o ID da colaboração foi passado
if (!isset($_GET['id'])) {
    die("ID da colaboração não especificado.");
}

$colaboracao_id = $_GET['id'];

// Função para buscar a colaboração específica
function obterColaboracao($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM colaboracoes WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Função para enviar email com anexos
function enviarEmail($to, $subject, $colaboracao, $attachments = []) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'mail.ctdol.com.br';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'anexus@ctdol.com.br';
        $mail->Password   = '1@Sargento2024';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('anexus@ctdol.com.br', 'COLABSEG');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = "<h2>Detalhes da Colaboração</h2>
                       <p><strong>ID:</strong> {$colaboracao['id']}</p>
                       <p><strong>Status:</strong> {$colaboracao['status']}</p>
                       <p><strong>Nome:</strong> {$colaboracao['nome']}</p>
                       <p><strong>Telefone:</strong> {$colaboracao['telefone']}</p>
                       <p><strong>Email:</strong> {$colaboracao['email']}</p>
                       <p><strong>Tipo de Colaboração:</strong> {$colaboracao['tipo_colaboracao']}</p>
                       <p><strong>Coordenadas:</strong> {$colaboracao['coordenadas']}</p>
                       <p><strong>Endereço:</strong> {$colaboracao['rua']}, {$colaboracao['numero']} - {$colaboracao['bairro']}, {$colaboracao['cidade']} - {$colaboracao['estado']}</p>
                       <p><strong>Ponto de Referência:</strong> {$colaboracao['ponto_referencia']}</p>
                       <p><strong>Descrição:</strong> " . nl2br(htmlspecialchars($colaboracao['descricao'])) . "</p>
                       <p><strong>IP Address:</strong> {$colaboracao['ip_address']}</p>
                       <p><strong>Criado em:</strong> {$colaboracao['created_at']}</p>
                       <p><strong>Status:</strong> {$colaboracao['status']}</p>
                       <p><strong>Observações:</strong> " . nl2br(htmlspecialchars($colaboracao['observacoes'])) . "</p>";

        // Adiciona os anexos
        foreach ($attachments as $attachment) {
            $filePath = __DIR__ . '/' . $attachment; // Ajusta o caminho se necessário
            if (file_exists($filePath)) {
                $mail->addAttachment($filePath);
            }
        }
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Obtenha a colaboração
$colaboracao = obterColaboracao($pdo, $colaboracao_id);

// Processa o envio dos dados ao clicar em "Atualizar Registro"
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];
    $observacoes = trim($_POST['observacoes']);
    $email_destinatario = trim($_POST['email']);
    
    // Atualiza o status da colaboração
    $stmt = $pdo->prepare("UPDATE colaboracoes SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $colaboracao_id])) {
        registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "Atualizou o status para '$status'", $colaboracao_id);
    }
    
    // Atualiza as observações da colaboração
    if (!empty($observacoes)) {
        $stmt = $pdo->prepare("UPDATE colaboracoes SET observacoes = ? WHERE id = ?");
        if ($stmt->execute([$observacoes, $colaboracao_id])) {
            registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "Registrou observação", $colaboracao_id);
        }
    }
    
    // Envia e-mail com os detalhes
    if (!empty($email_destinatario)) {
        $subject = "Detalhes de REGISTRO COLABSEG #$colaboracao_id";
        $attachments = !empty($colaboracao['files']) ? json_decode($colaboracao['files'], true) : [];
        
        if (enviarEmail($email_destinatario, $subject, $colaboracao, $attachments)) {
            registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "Enviou email para '$email_destinatario'", $colaboracao_id);
        }
    }

    // Redireciona para a página de detalhes com mensagem de sucesso
    header("Location: detalhes.php?id=$colaboracao_id&registro_atualizado=1");
    exit();
}

// Função para obter o registro de atividades
function obterRegistroDeAtividades($pdo, $colaboracao_id) {
    $stmt = $pdo->prepare("SELECT * FROM auditoria WHERE denuncia_id = ? ORDER BY timestamp DESC");
    $stmt->execute([$colaboracao_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$atividades = obterRegistroDeAtividades($pdo, $colaboracao_id);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Colaboração</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Detalhes da Colaboração</h1>
        <a href="admin.php">Voltar</a>
        <button onclick="window.print()">Imprimir</button>
    </header>

    <main>
        <h2>ID: <?= htmlspecialchars($colaboracao['id']) ?></h2>
        <p><strong>Termo de Aceite:</strong> <?= htmlspecialchars($colaboracao['termo_aceite'] ? 'Sim' : 'Não') ?></p>
        <p><strong>Anonimato:</strong> <?= htmlspecialchars($colaboracao['anonimato']) ?></p>
        <p><strong>Nome:</strong> <?= htmlspecialchars($colaboracao['nome']) ?></p>
        <p><strong>Telefone:</strong> <?= htmlspecialchars($colaboracao['telefone']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($colaboracao['email']) ?></p>
        <p><strong>Tipo de Colaboração:</strong> <?= htmlspecialchars($colaboracao['tipo_colaboracao']) ?></p>
        <p><strong>Coordenadas:</strong> <?= htmlspecialchars($colaboracao['coordenadas']) ?></p>
        <p><strong>Endereço:</strong> <?= htmlspecialchars($colaboracao['rua']) ?>, <?= htmlspecialchars($colaboracao['numero']) ?> - <?= htmlspecialchars($colaboracao['bairro']) ?>, <?= htmlspecialchars($colaboracao['cidade']) ?> - <?= htmlspecialchars($colaboracao['estado']) ?></p>
        <p><strong>Ponto de Referência:</strong> <?= htmlspecialchars($colaboracao['ponto_referencia']) ?></p>
        <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($colaboracao['descricao'])) ?></p>
        <p><strong>Arquivos:</strong> <?php $arquivos = json_decode($colaboracao['files'], true); if ($arquivos && is_array($arquivos)) {
    foreach ($arquivos as $arquivo) {
        $url = htmlspecialchars($arquivo);
        echo "<a href='$url' target='_blank'>Abrir Anexo</a><br>";
    }
} else {
    echo "Nenhum arquivo anexado.";
}
?></p>

        <p><strong>IP Address:</strong> <?= htmlspecialchars($colaboracao['ip_address']) ?></p>
        <p><strong>Criado em:</strong> <?= htmlspecialchars($colaboracao['created_at']) ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($colaboracao['status']) ?></p>
        <p><strong>Observações:</strong> <?= nl2br(htmlspecialchars($colaboracao['observacoes'])) ?></p>

        <form action="" method="post">
            <label for="status">Status:</label>
            <select name="status" id="status">
                <option value="aguardando" <?= $colaboracao['status'] == 'aguardando' ? 'selected' : '' ?>>Aguardando</option>
                <option value="atendido" <?= $colaboracao['status'] == 'atendido' ? 'selected' : '' ?>>atendido</option>
                <option value="irrelevante" <?= $colaboracao['status'] == 'irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
            </select>

            <label for="observacoes">Observações:</label>
            <textarea name="observacoes" id="observacoes"><?= htmlspecialchars($colaboracao['observacoes']) ?></textarea>

            <label for="email">Enviar Email para:</label>
            <input type="email" name="email" id="email" placeholder="Digite o email do destinatário">

            <button type="submit">Atualizar Registro</button>
        </form>

        <h2>Registro de Atividades</h2>
        <?php foreach ($atividades as $atividade) : ?>
            <p><?= htmlspecialchars($atividade['timestamp']) ?> - <?= htmlspecialchars($atividade['username']) ?>: <?= htmlspecialchars($atividade['action']) ?></p>
        <?php endforeach; ?>
    </main>
</body>
</html>
