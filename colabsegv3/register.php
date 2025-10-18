<?php
// Conexão com o banco de dados
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];  // Campo de confirmação de senha
    
    // Validação e hash da senha
    if (!empty($username) && !empty($email) && !empty($password) && !empty($confirm_password)) {
        // Verifica se as senhas coincidem
        if ($password === $confirm_password) {
            // Realiza o hash da senha
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Inserir usuário no banco de dados
            $stmt = $pdo->prepare("INSERT INTO usuarios (username, email, password_hash) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $email, $password_hash])) {
                header("Location: login.php");
            } else {
                echo "Erro ao cadastrar usuário.";
            }
        } else {
            $error_message = "As senhas não coincidem.";
        }
    } else {
        $error_message = "Todos os campos são obrigatórios.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar-se</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            color: #333;
            padding: 20px;
            margin: 0;
        }

        .container {
            max-width: 400px;
            margin: 50px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #4CAF50;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #45a049;
        }

        .message {
            color: red;
            font-size: 14px;
            text-align: center;
        }

        .success {
            color: green;
        }
    </style>
</head>
<body>

    <div class="container">
        <h2>COLABSEG Registro de Novo Usuário</h2>

        <?php if (!empty($error_message)) : ?>
            <p class="message"><?php echo $error_message; ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            <label for="username">Username:</label>
            <input type="text" name="username" id="username" required>
            
            <label for="email">Email:</label>
            <input type="email" name="email" id="email" required>
            
            <label for="password">Password:</label>
            <input type="password" name="password" id="password" required>
            
            <label for="confirm_password">Confirmar Password:</label>
            <input type="password" name="confirm_password" id="confirm_password" required>
            
            <button type="submit">Registrar</button>
        </form>
    </div>

</body>
</html>
