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

// Função para registrar a ação na tabela de auditoria
function registrarAuditoria($pdo, $user_id, $username, $action, $denuncia_id) {
    $stmt = $pdo->prepare("INSERT INTO auditoria (user_id, username, action, ip_address, denuncia_id) VALUES (?, ?, ?, ?, ?)");
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $stmt->execute([$user_id, $username, $action, $ip_address, $denuncia_id]);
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
                       <p><strong>Email:</strong> {$colaboracao['email']}</p>
                       <p><strong>Descrição:</strong> {$colaboracao['descricao']}</p>";

        foreach ($attachments as $attachment) {
            $mail->addAttachment($attachment);
        }
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Processa o envio dos dados ao clicar em "Atualizar Registro"
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];
    $observacoes = trim($_POST['observacoes']);
    $email_destinatario = trim($_POST['email']);
    
    $stmt = $pdo->prepare("UPDATE colaboracoes SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $colaboracao_id])) {
        registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "Atualizou o status para '$status'", $colaboracao_id);
    }
    
    if (!empty($observacoes)) {
        $stmt = $pdo->prepare("UPDATE colaboracoes SET observacoes = ? WHERE id = ?");
        if ($stmt->execute([$observacoes, $colaboracao_id])) {
            registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "Registrou observação", $colaboracao_id);
        }
    }
    
    if (!empty($email_destinatario)) {
        $subject = "Detalhes de REGISTRO COLABSEG #$colaboracao_id";
        $attachments = !empty($colaboracao['files']) ? json_decode($colaboracao['files'], true) : [];
        
        if (enviarEmail($email_destinatario, $subject, $colaboracao, $attachments)) {
            registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "Enviou email para '$email_destinatario'", $colaboracao_id);
        }
    }

    header("Location: detalhes.php?id=$colaboracao_id&registro_atualizado=1");
    exit();
}

// Obtenha a colaboração
$colaboracao = obterColaboracao($pdo, $colaboracao_id);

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
        <p><strong>Arquivos:</strong> <?= htmlspecialchars($colaboracao['files']) ?></p>
        <p><strong>IP Address:</strong> <?= htmlspecialchars($colaboracao['ip_address']) ?></p>
        <p><strong>Criado em:</strong> <?= htmlspecialchars($colaboracao['created_at']) ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($colaboracao['status']) ?></p>
        <p><strong>Observações:</strong> <?= nl2br(htmlspecialchars($colaboracao['observacoes'])) ?></p>

        <form method="post">
            <label for="status">Atualizar Status:</label>
            <select name="status" id="status">
                <option value="Aguardando" <?= $colaboracao['status'] == 'Aguardando' ? 'selected' : '' ?>>Aguardando</option>
                <option value="Atendido" <?= $colaboracao['status'] == 'Atendido' ? 'selected' : '' ?>>Atendido</option>
                <option value="Irrelevante" <?= $colaboracao['status'] == 'Irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
            </select>

            <label for="observacoes">Observações:</label>
            <textarea name="observacoes" id="observacoes"><?= htmlspecialchars($colaboracao['observacoes']) ?></textarea>

            <label for="email">Enviar email para:</label>
            <input type="email" name="email" id="email">

            <button type="submit">Atualizar Registro</button>
        </form>

        <div class="activity-log">
            <h3>Registro de Atividades</h3>
            <?php if (!empty($atividades)): ?>
                <ul>
                    <?php foreach ($atividades as $atividade): ?>
                        <li><strong><?= htmlspecialchars($atividade['action']) ?></strong> - <?= htmlspecialchars($atividade['timestamp']) ?> por <?= htmlspecialchars($atividade['username']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Nenhuma atividade registrada.</p>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Seu Nome. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
