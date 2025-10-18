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

// Função para buscar todas as colaborações
function obterColaboracoes($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM colaboracoes");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Função para registrar a ação na tabela de auditoria
function registrarAuditoria($pdo, $user_id, $username, $action, $denuncia_id, $mensagem = '') {
    $stmt = $pdo->prepare("INSERT INTO auditoria (user_id, username, action, timestamp, denuncia_id, mensagem) VALUES (?, ?, ?, NOW(), ?, ?)");
    $stmt->execute([$user_id, $username, $action, $denuncia_id, $mensagem]);
}

// Obtenha todas as colaborações
$colaboracoes = obterColaboracoes($pdo);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Colaborações</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Lista de Colaborações</h1>
        <a href="admin.php">Voltar</a>
    </header>

    <main>
        <table border="1">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Termo de Aceite</th>
                    <th>Anonimato</th>
                    <th>Nome</th>
                    <th>Telefone</th>
                    <th>Email</th>
                    <th>Tipo de Colaboração</th>
                    <th>Coordenadas</th>
                    <th>Rua</th>
                    <th>Bairro</th>
                    <th>Cidade</th>
                    <th>Estado</th>
                    <th>Ponto de Referência</th>
                    <th>Descrição</th>
                    <th>Files</th>
                    <th>IP Address</th>
                    <th>Data de Criação</th>
                    <th>Status</th>
                    <th>Observações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($colaboracoes as $colaboracao): ?>
                    <tr>
                        <td><?= htmlspecialchars($colaboracao['id']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['termo_aceite']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['anonimato']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['nome']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['telefone']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['email']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['tipo_colaboracao']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['coordenadas']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['rua']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['bairro']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['cidade']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['estado']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['ponto_referencia']) ?></td>
                        <td><?= nl2br(htmlspecialchars($colaboracao['descricao'])) ?></td>
                        <td><?= htmlspecialchars($colaboracao['files']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['ip_address']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['created_at']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['status']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['observacoes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Seu Nome. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
