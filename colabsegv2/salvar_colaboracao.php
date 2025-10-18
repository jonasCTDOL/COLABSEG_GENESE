<?php
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Conexão com o banco de dados
$mysqli = new mysqli("localhost", "ctdolc07_colabsegv2", "1@Sargento2024", "ctdolc07_colabseg-v2");

if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

// Verificar e capturar os dados do formulário
$termo_aceite = isset($_POST['termo_aceite']) ? 1 : 0;
$latitude = isset($_POST['latitude']) ? $_POST['latitude'] : null;
$longitude = isset($_POST['longitude']) ? $_POST['longitude'] : null;
$tipo_colaboracao = isset($_POST['tipo_colaboracao']) ? $_POST['tipo_colaboracao'] : null;
$descricao = isset($_POST['descricao']) ? $_POST['descricao'] : null;

// Verificar se todos os campos obrigatórios estão preenchidos
if ($latitude && $longitude && $tipo_colaboracao && $descricao) {
    // Preparar e executar a query de inserção
    $stmt = $mysqli->prepare("INSERT INTO colaboracoes (termo_aceite, latitude, longitude, tipo_colaboracao, descricao) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iddss", $termo_aceite, $latitude, $longitude, $tipo_colaboracao, $descricao);

    if ($stmt->execute()) {
        echo "Colaboração enviada com sucesso!";
    } else {
        echo "Erro ao enviar colaboração: " . $stmt->error;
    }

    $stmt->close();
} else {
    echo "Erro: Todos os campos obrigatórios devem ser preenchidos.";
}

// Fechar conexão com o banco de dados
$mysqli->close();
?>
