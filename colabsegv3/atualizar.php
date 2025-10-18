<?php
session_start();
require 'config.php';

// Verifica se o usuário está logado e é um administrador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $colaboracao_id = $_POST['id'];
    $novo_status = $_POST['status'];
    $destinatario = $_POST['email'];

    // Atualiza o status da colaboração
    $stmt = $pdo->prepare("UPDATE colaboracoes SET status = ? WHERE id = ?");
    $stmt->execute([$novo_status, $colaboracao_id]);

    // Registro de auditoria para alteração de status
    registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "Status alterado para $novo_status");

    // Envio do e-mail
    mail($destinatario, "Atualização sobre sua Colaboração", "O status da sua colaboração foi atualizado.");
    
    // Registro de auditoria para envio de e-mail
    registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], "E-mail enviado para $destinatario");

    header("Location: painel_admin.php");
    exit();
}
?>
