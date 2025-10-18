<?php
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // Iniciar a sessão

// Conexão com o banco de dados
$mysqli = new mysqli("localhost", "ctdolc07_colabsegv2", "1@Sargento2024", "ctdolc07_colabseg-v2");

// Verifica se a conexão foi estabelecida corretamente
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

// Verifica se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Consulta para verificar o usuário
    $query = "SELECT id, password FROM usuarios WHERE username = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($user_id, $hashed_password);
        $stmt->fetch();

        // Verifica a senha
        if (password_verify($password, $hashed_password)) {
            // Login bem-sucedido
            $_SESSION['user_id'] = $user_id;

            // Registrar o login na tabela controle_acesso
            $login_time = date("Y-m-d H:i:s");
            $insert_query = "INSERT INTO controle_acesso (user_id, login_time) VALUES (?, ?)";
            $insert_stmt = $mysqli->prepare($insert_query);
            $insert_stmt->bind_param("is", $user_id, $login_time);
            $insert_stmt->execute();

            header("Location: admin.php"); // Redirecionar para a área do administrador
            exit();
        } else {
            echo "Usuário ou senha incorretos.";
        }
    } else {
        echo "Usuário ou senha incorretos.";
    }

    $stmt->close(); // Fecha a declaração
}

$mysqli->close(); // Fechar conexão com o banco de dados
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
</head>
<body>
    <form method="POST" action="login.php">
        <label for="username">Usuário:</label>
        <input type="text" id="username" name="username" required>
        
        <label for="password">Senha:</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Login</button>
    </form>
</body>
</html>
