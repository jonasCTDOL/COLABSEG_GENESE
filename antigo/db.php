<?php
$servername = "localhost";
$username = "ctdolc07_user_colabseg-v1"; // Substitua pelo seu nome de usuário
$password = "1@Sargento2024"; // Substitua pela sua senha
$dbname = "ctdolc07_colabseg-v1";

// Conectar ao banco de dados
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    // Configurar o modo de erro PDO para exceção
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Erro de conexão: " . $e->getMessage();
    die();
}
?>