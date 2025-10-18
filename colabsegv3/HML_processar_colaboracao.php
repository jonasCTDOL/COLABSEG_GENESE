<?php
// HML_processar_colaboracao.php

// Função para capturar o IP do usuário
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        // IP do proxy
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // IP do servidor compartilhado
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        // IP remoto
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

// Captura o IP e armazena no banco de dados junto com os dados do formulário
$ip = getUserIP();

// Exemplo de conexão com o banco de dados e inserção (substitua os valores conforme necessário)
$conn = new mysqli("localhost", "ctdolc07_user_colabsegv3", "1@Sargento2024", "ctdolc07_colabsegv3");


// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Dados do formulário
$termo_aceite = $_POST['termo_aceite'];
$anonimato = $_POST['anonimato'];
$nome = $_POST['nome'];
$telefone = $_POST['telefone'];
$email = $_POST['email'];
$tipo_colaboracao = $_POST['tipo_colaboracao'];
$coordenadas = $_POST['coordenadas'];
$descricao = $_POST['descricao'];

// Query de inserção com IP
$sql = "INSERT INTO colaboracoes (termo_aceite, anonimato, nome, telefone, email, tipo_colaboracao, coordenadas, descricao, ip_address) 
        VALUES ('$termo_aceite', '$anonimato', '$nome', '$telefone', '$email', '$tipo_colaboracao', '$coordenadas', '$descricao', '$ip')";

if ($conn->query($sql) === TRUE) {
    echo "Colaboração registrada com sucesso!";
} else {
    echo "Erro: " . $sql . "<br>" . $conn->error;
}

$conn->close();
?>
