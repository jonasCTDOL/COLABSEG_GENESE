<?php
session_start();
require 'config.php'; // Arquivo de configuração que contém a conexão com o banco de dados

// Função para registrar auditoria
function registrarAuditoria($pdo, $user_id, $username, $mensagem) {
    try {
        $query = "INSERT INTO auditoria (user_id, username, mensagem, timestamp) 
                  VALUES (:user_id, :username, :mensagem, NOW())";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':mensagem', $mensagem);
        $stmt->execute();
    } catch (PDOException $e) {
        // Caso haja erro ao registrar a auditoria
        echo "Erro ao registrar auditoria: " . $e->getMessage();
    }
}

// Verifica se o usuário está logado antes de registrar o logout
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    // Registra auditoria de logout
    registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], 'Logout realizado');
    
    // Destrói a sessão
    session_unset();
    session_destroy();
    
    // Redireciona para a página de login
    header("Location: index.html");
    exit();
} else {
    // Caso o usuário não esteja logado, redireciona para o login
    header("Location: index.html");
    exit();
}
?>
