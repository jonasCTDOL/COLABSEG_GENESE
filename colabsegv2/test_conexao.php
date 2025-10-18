<?php
$host = 'localhost';
$db = 'ctdolc07_colabseg-v2';
$user = 'ctdolc07_colabsegv2';
$pass = '1@Sargento2024';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
} else {
    echo "Conexão bem-sucedida!";
}
?>
