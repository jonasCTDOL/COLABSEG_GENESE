<?php
session_start();
require 'config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verifica se o usuário tem permissão para acessar a página
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Função para verificar se a tabela existe
function tabelaExiste($pdo, $tabela) {
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE :tabela");
        $stmt->bindParam(':tabela', $tabela, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Função para obter contagem de registros
function obterContagemRegistros($pdo, $tabela, $condicao = '') {
    if (!tabelaExiste($pdo, $tabela)) {
        return "Tabela não encontrada";
    }
    
    $query = "SELECT COUNT(*) AS total FROM " . $tabela . " " . $condicao;
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Define as tabelas e condições para auditoria
$contagens = [
    'total_colaboracoes' => obterContagemRegistros($pdo, 'colaboracoes'),
    'aguardando' => obterContagemRegistros($pdo, 'colaboracoes', "WHERE status = 'aguardando'"),
    'atendido' => obterContagemRegistros($pdo, 'colaboracoes', "WHERE status = 'atendido'"),
    'irrelevantes' => obterContagemRegistros($pdo, 'colaboracoes', "WHERE status = 'irrelevante'")
];

// Função para adicionar um novo usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_usuario'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (username, email, password_hash) VALUES (:username, :email, :password_hash)");
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password_hash', $password);
        $stmt->execute();
        echo "Usuário adicionado com sucesso!";
    } catch (PDOException $e) {
        echo "Erro ao adicionar usuário: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoria</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Painel de Auditoria</h1>
    <p>Usuário: <?= htmlspecialchars($_SESSION['username']) ?> | <a href="logout.php">Sair</a></p>
</header>

<h2>Total de Colaborações</h2>
<ul>
    <li>Total: <?= htmlspecialchars($contagens['total_colaboracoes']) ?></li>
    <li>Aguardando: <?= htmlspecialchars($contagens['aguardando']) ?></li>
    <li>Atendidas: <?= htmlspecialchars($contagens['atendido']) ?></li>
    <li>Irrelevantes: <?= htmlspecialchars($contagens['irrelevantes']) ?></li>
</ul>

<h2>Adicionar Novo Usuário</h2>
<form method="post">
    <label for="username">Usuário:</label>
    <input type="text" id="username" name="username" required>
    
    <label for="email">Email:</label>
    <input type="email" id="email" name="email" required>
    
    <label for="password">Senha:</label>
    <input type="password" id="password" name="password" required>
    
    <button type="submit" name="novo_usuario">Adicionar Usuário</button>
</form>
</body>
</html>
