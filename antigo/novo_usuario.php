<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verifica se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Conecta ao banco de dados
    $conn = new mysqli('localhost', 'ctdolc07', '1@Sargento2024', 'ctdolc07_colabseg-v1');

    // Verifica conexão
    if ($conn->connect_error) {
        die("Falha de conexão: " . $conn->connect_error);
    }

    // Captura e escapa os dados do formulário
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash da senha

    // Verifica se o nome de usuário já existe
    $checkQuery = "SELECT * FROM `login_user` WHERE `username` = '$username' OR `email` = '$email'";
    $checkResult = $conn->query($checkQuery);

    if ($checkResult->num_rows > 0) {
        echo "Usuário ou e-mail já cadastrado. Tente outro.";
    } else {
        // Consulta de inserção
        $query = "INSERT INTO `login_user` (`username`, `password`, `email`) VALUES ('$username', '$password', '$email')";

        // Executa a consulta e verifica se deu certo
        if ($conn->query($query)) {
            echo "Usuário registrado com sucesso!";
        } else {
            echo "Erro ao registrar usuário: " . $conn->error;
        }
    }

    // Fecha a conexão
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Novo Usuário</title>
</head>
<body>
    <h2>Registrar Novo Usuário</h2>
    
    <!-- Formulário de registro de usuário -->
    <form action="" method="POST">
        <label for="username">Nome de usuário:</label>
        <input type="text" name="username" id="username" placeholder="Nome de usuário" required>
        
        <label for="email">E-mail:</label>
        <input type="email" name="email" id="email" placeholder="E-mail" required>
        
        <label for="password">Senha:</label>
        <input type="password" name="password" id="password" placeholder="Senha" required>
        
        <button type="submit">Registrar</button>
    </form>
</body>
</html>
