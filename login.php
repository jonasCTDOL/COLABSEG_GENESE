<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php'; // Certifique-se de que este arquivo contém a conexão com o banco de dados ($pdo)

// Função para registrar auditoria
function registrarAuditoria($pdo, $user_id, $username, $mensagem) {
    try {
        $query = "INSERT INTO auditoria (user_id, username, mensagem, created_at) VALUES (:user_id, :username, :mensagem, NOW())";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':mensagem', $mensagem);
        $stmt->execute();
    } catch (PDOException $e) {
        error_log("Erro ao registrar auditoria: " . $e->getMessage());
    }
}

// Função para enviar e-mail de recuperação de senha
function enviarEmailRecuperacao($email, $token) {
    $assunto = "Recuperação de Senha";
    $mensagem = "Clique no link abaixo para redefinir sua senha:\n\n";
    $mensagem .= "http://colabseg.ctdol.com.br/reset_password.php?token=" . urlencode($token);
    $headers = "From: nao-responder@colabseg.ctdol.com.br\r\n";
    $headers .= "Reply-To: nao-responder@colabseg.ctdol.com.br\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    if (mail($email, $assunto, $mensagem, $headers)) {
        return true;
    } else {
        error_log("Falha ao enviar e-mail para: " . $email);
        return false;
    }
}

// Processamento do formulário de login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $_SESSION['erro'] = "Nome de usuário ou senha não podem estar vazios.";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], 'Login realizado');
            header("Location: admin.php");
            exit();
        } else {
            $_SESSION['erro'] = "Nome de usuário ou senha inválidos.";
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    } catch (PDOException $e) {
        error_log("Erro ao verificar credenciais: " . $e->getMessage());
        $_SESSION['erro'] = "Erro ao verificar credenciais. Tente novamente mais tarde.";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// Processamento da recuperação de senha
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['recuperar_senha'])) {
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['erro_recuperacao'] = "Por favor, informe um e-mail válido.";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $token = bin2hex(random_bytes(50));
            $stmt = $pdo->prepare("UPDATE usuarios SET reset_token = ?, reset_token_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?");
            $stmt->execute([$token, $user['id']]);
            
            // Enviar e-mail com o link de recuperação
            if (enviarEmailRecuperacao($user['email'], $token)) {
                $_SESSION['sucesso'] = "Um link para redefinir sua senha foi enviado para seu e-mail.";
            } else {
                $_SESSION['erro_recuperacao'] = "Erro ao enviar e-mail. Tente novamente mais tarde.";
            }
        } else {
            $_SESSION['erro_recuperacao'] = "E-mail não encontrado.";
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } catch (PDOException $e) {
        error_log("Erro ao processar recuperação: " . $e->getMessage());
        $_SESSION['erro_recuperacao'] = "Erro ao processar solicitação. Tente novamente mais tarde.";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login e Recuperação de Senha</title>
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
            text-align: center;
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
        .login-container {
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
            text-align: center;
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
        .separator {
            margin: 20px 0;
            border-top: 1px solid #ddd;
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

    <div class="login-container">
        <h2>Login</h2>
        <form method="POST" action="">
            <label for="username">Usuário:</label>
            <input type="text" name="username" id="username" required>
            
            <label for="password">Senha:</label>
            <input type="password" name="password" id="password" required>
            
            <button type="submit" name="login">Entrar</button>
        </form>
    </div>

    <div class="login-container">
        <h2>Recuperar Senha</h2>
        <?php if (isset($_SESSION['erro_recuperacao'])): ?>
            <div class="alert alert-danger">
                <?= $_SESSION['erro_recuperacao']; unset($_SESSION['erro_recuperacao']); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label for="email">E-mail cadastrado:</label>
            <input type="email" name="email" id="email" required>
            
            <button type="submit" name="recuperar_senha">Enviar Link de Recuperação</button>
        </form>
    </div>
</body>
</html>