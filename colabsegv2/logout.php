<?php
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Conexão com o banco de dados
$mysqli = new mysqli("localhost", "ctdolc07_colabsegv2", "1@Sargento2024", "ctdolc07_colabseg-v2");

// Verifica se a conexão foi estabelecida corretamente
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $logout_time = date("Y-m-d H:i:s");

    // Atualizar o tempo de logout
    $query = "UPDATE controle_acesso SET logout_time = ? WHERE user_id = ? ORDER BY login_time DESC LIMIT 1";
    $stmt = $mysqli->prepare($query);

    if ($stmt) {
        $stmt->bind_param("si", $logout_time, $user_id);
        $stmt->execute();
        $stmt->close(); // Fecha a declaração
    } else {
        echo "Erro na preparação da declaração: " . $mysqli->error; // Mostra erro de preparação
    }

    session_destroy(); // Destroi a sessão
}

// Redirecionar após o logout
header("Location: https://colabseg.ctdol.com.br/colabsegv2");
exit();
?>
