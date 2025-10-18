<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php'; // Certifique-se de que este arquivo contém a conexão com o banco de dados ($pdo)

// Verifica se o token foi passado na URL
if (!isset($_GET['token']) || empty($_GET['token'])) {
    $_SESSION['erro'] = "Token inválido ou ausente.";
    header("Location: login.php");
    exit();
}

$token = $_GET['token'];

// Busca o usuário com o token fornecido
try {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE reset_token = ? AND reset_token_expira > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['erro'] = "Token inválido ou expirado.";
        header("Location: login.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Erro ao buscar token: " . $e->getMessage());
    $_SESSION['erro'] = "Erro ao processar solicitação. Tente novamente mais tarde.";
    header("Location: login.php");
    exit();
}

// Processamento do formulário de redefinição de senha
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $nova_senha = trim($_POST['nova_senha']);
    $confirmar_senha = trim($_POST['confirmar_senha']);

    if (empty($nova_senha) || empty($confirmar_senha)) {
        $_SESSION['erro'] = "Por favor, preencha todos os campos.";
    } elseif ($nova_senha !== $confirmar_senha) {
        $_SESSION['erro'] = "As senhas não coincidem.";
    } else {
        // Hash da nova senha
        $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);

        // Atualiza a senha e limpa o token no banco de dados
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ?, reset_token = NULL, reset_token_expira = NULL WHERE id = ?");
            $stmt->execute([$nova_senha_hash, $user['id']]);

            $_SESSION['sucesso'] = "Senha redefinida com sucesso. Faça login com sua nova senha.";
            header("Location: login.php");
            exit();
        } catch (PDOException $e) {
            error_log("Erro ao redefinir senha: " . $e->getMessage());
            $_SESSION['erro'] = "Erro ao redefinir senha. Tente novamente mais tarde.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            width: 100%;
            max-width: 400px;
        }
        .alert-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        .alert-danger {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        .reset-container {
            background-color: #fff;
            padding: 20px 40px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            margin-bottom: 20px;
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin: 10px 0 5px;
            color: #555;
            font-weight: bold;
            text-align: left;
        }
        input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        button {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <?php if (isset($_SESSION['erro'])): ?>
        <div class="alert alert-danger">
            <?= $_SESSION['erro']; unset($_SESSION['erro']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['sucesso'])): ?>
        <div class="alert alert-success">
            <?= $_SESSION['sucesso']; unset($_SESSION['sucesso']); ?>
        </div>
    <?php endif; ?>

    <div class="reset-container">
        <h2>Redefinir Senha</h2>
        <form method="POST" action="">
            <label for="nova_senha">Nova Senha:</label>
            <input type="password" name="nova_senha" id="nova_senha" required>
            
            <label for="confirmar_senha">Confirmar Nova Senha:</label>
            <input type="password" name="confirmar_senha" id="confirmar_senha" required>
            
            <button type="submit" name="reset_password">Redefinir Senha</button>
        </form>
    </div>
</body>
</html>