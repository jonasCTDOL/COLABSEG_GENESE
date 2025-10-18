<?php
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Conexão com o banco de dados
$servername = "localhost"; // Substitua pelo seu servidor de banco de dados
$username_db = "ctdolc07_colabsegv2"; // Substitua pelo seu nome de usuário do banco de dados
$password_db = "1@Sargento2024"; // Substitua pela sua senha do banco de dados
$dbname = "ctdolc07_colabseg-v2"; // Substitua pelo nome do seu banco de dados

// Criar conexão
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Verificar a conexão
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = $_POST['email'];

    // Preparar e executar a query de inserção
    $query = "INSERT INTO usuarios (username, password, email) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($query);
    
    // Verifica se a preparação da declaração foi bem-sucedida
    if ($stmt) {
        $stmt->bind_param("sss", $username, $password, $email);

        if ($stmt->execute()) {
            echo "Usuário criado com sucesso!";
        } else {
            echo "Erro ao criar usuário: " . $stmt->error; // Mostra o erro da execução
        }

        $stmt->close(); // Fecha a declaração
    } else {
        echo "Erro na preparação da declaração: " . $conn->error; // Mostra o erro da preparação
    }
}

// Fechar conexão com o banco de dados
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Novo Usuário</title>
</head>
<body>
    <form action="novo_usuario.php" method="post">
        <label for="username">Usuário:</label>
        <input type="text" id="username" name="username" required>

        <label for="password">Senha:</label>
        <input type="password" id="password" name="password" required>

        <label for="email">E-mail:</label>
        <input type="email" id="email" name="email" required>

        <button type="submit">Criar Usuário</button>
    </form>
</body>
</html>
