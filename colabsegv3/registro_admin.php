<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Captura os dados do formulário
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = 'admin';  // ou outro valor conforme a função do usuário
    
    // Gera o hash da senha
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        // Insere o novo usuário no banco de dados
        $stmt = $pdo->prepare("INSERT INTO usuarios (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt->execute([$username, $passwordHash, $role]);

        echo "Registro de administrador bem-sucedido!";
    } catch (PDOException $e) {
        echo "Erro ao registrar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Registrar Administrador</title>
</head>
<body>
    <h2>Registro de Administrador</h2>
    <form method="POST" action="">
        <label>Username:</label>
        <input type="text" name="username" required><br>
        
        <label>Password:</label>
        <input type="password" name="password" required><br>
        
        <button type="submit">Registrar</button>
    </form>
</body>
</html>
