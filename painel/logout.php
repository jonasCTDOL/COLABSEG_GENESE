<?php
session_start();
require 'conexao.php'; // Arquivo com a conexão PDO

if (isset($_SESSION['user_id'])) {
    // Registra a ação de logout na auditoria
    registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], 'Logout realizado');

    // Destrói a sessão
    session_destroy();
}

header('Location: index.php');
exit;
?>