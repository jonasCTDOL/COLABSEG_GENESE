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
    <style>
        /* Estilos Gerais */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            color: #333;
            margin: 0;
            padding: 0;
        }

        header {
            background-color: #2c3e50;
            color: #fff;
            padding: 20px;
            text-align: center;
        }

        header h1 {
            margin: 0;
            font-size: 24px;
        }

        header a, header button {
            background-color: #3498db;
            color: #fff;
            border: none;
            padding: 10px 15px;
            margin: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            border-radius: 5px;
        }

        header a:hover, header button:hover {
            background-color: #2980b9;
        }

        main {
            padding: 20px;
            max-width: 1000px;
            margin: 0 auto;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            margin-top: 20px;
        }

        h2 {
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }

        p {
            margin: 10px 0;
        }

        strong {
            color: #2c3e50;
        }

        /* Formulário */
        form {
            margin-top: 20px;
        }

        label {
            display: block;
            margin: 10px 0 5px;
            font-weight: bold;
        }

        select, textarea, input[type="email"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }

        textarea {
            resize: vertical;
            height: 100px;
        }

        button[type="submit"] {
            background-color: #27ae60;
            color: #fff;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 16px;
            border-radius: 5px;
        }

        button[type="submit"]:hover {
            background-color: #219653;
        }

        /* Registro de Atividades */
        .atividades {
            margin-top: 30px;
        }

        .atividade-item {
            background-color: #f9f9f9;
            padding: 10px;
            border-left: 4px solid #3498db;
            margin-bottom: 10px;
            border-radius: 5px;
        }

        .atividade-item small {
            color: #777;
        }

        /* Links de Anexos */
        a[target="_blank"] {
            color: #3498db;
            text-decoration: none;
        }

        a[target="_blank"]:hover {
            text-decoration: underline;
        }
    </style>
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

        <!--<p><strong>IP Address:</strong> <?= htmlspecialchars($colaboracao['ip_address']) ?></p>  NÃO EXPOR O IP DO REGISTRO-->
        <p><strong>Criado em:</strong> <?= htmlspecialchars($colaboracao['created_at']) ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($colaboracao['status']) ?></p>
        <p><strong>Observações:</strong> <?= nl2br(htmlspecialchars($colaboracao['observacoes'])) ?></p>

        <form action="" method="post">
            <label for="status">Status:</label>
            <select name="status" id="status">
                <option value="aguardando" <?= $colaboracao['status'] == 'aguardando' ? 'selected' : '' ?>>Aguardando</option>
                <option value="atendido" <?= $colaboracao['status'] == 'atendido' ? 'selected' : '' ?>>Atendido</option>
                <option value="CONCLUIDO" <?= $colaboracao['status'] == 'CONCLUIDO' ? 'selected' : '' ?>>CONCLUÍDO</option>
                <option value="ACOLHIDO" <?= $colaboracao['status'] == 'ACOLHIDO' ? 'selected' : '' ?>>ACOLHIDO</option>
                <option value="ENCAMINHADO_SETOR_RESPONSAVEL" <?= $colaboracao['status'] == 'ENCAMINHADO_SETOR_RESPONSAVEL' ? 'selected' : '' ?>>ENCAMINHADO_SETOR_RESPONSAVEL</option>
                <option value="RESOLVIDO" <?= $colaboracao['status'] == 'RESOLVIDO' ? 'selected' : '' ?>>RESOLVIDO</option>
            </select>

            <label for="observacoes">Observações:</label>
            <textarea name="observacoes" id="observacoes"><?= htmlspecialchars($colaboracao['observacoes']) ?></textarea>

            <label for="email">Enviar Email para:</label>
            <input type="email" name="email" id="email" placeholder="Digite o email do destinatário">

            <button type="submit">Atualizar Registro</button>
        </form>

        <div class="atividades">
            <h2>Registro de Atividades</h2>
            <?php foreach ($atividades as $atividade) : ?>
                <div class="atividade-item">
                    <small><?= htmlspecialchars($atividade['timestamp']) ?></small>
                    <strong><?= htmlspecialchars($atividade['username']) ?>:</strong>
                    <?= htmlspecialchars($atividade['action']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>