<?php
require 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];

    // Verificar se o e-mail existe
    $query = "SELECT * FROM usuarios WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        // Enviar e-mail com link de redefinição de senha
        $reset_link = "https://seusite.com/redefinir_senha.php?token=" . md5($email . time());
        mail($email, "Recuperação de senha", "Clique no link para redefinir sua senha: " . $reset_link);
        echo "Instruções de redefinição de senha enviadas para o seu e-mail.";
    } else {
        echo "E-mail não encontrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Recuperar Senha</title>
</head>
<body>
    <form action="recuperar_senha.php" method="post">
        <label for="email">E-mail:</label>
        <input type="email" id="email" name="email" required>

        <button type="submit">Recuperar Senha</button>
    </form>
</body>
</html>
