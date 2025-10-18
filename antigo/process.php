<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configurações de conexão com o banco de dados
$servername = "localhost";
$username = "ctdolc07_user_colabseg-v1";
$password = "1@Sargento2024";
$dbname = "ctdolc07_colabseg-v1";

// Conectar ao banco de dados
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Função para processar o upload dos arquivos
function uploadFiles($files) {
    $uploadedFiles = [];
    $uploadDir = 'uploads/'; // Diretório de upload

    // Certifique-se de que o diretório existe
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    foreach ($files['name'] as $key => $name) {
        $tmpName = $files['tmp_name'][$key];
        $uploadFilePath = $uploadDir . basename($name);

        // Movendo o arquivo para o diretório de upload
        if (move_uploaded_file($tmpName, $uploadFilePath)) {
            $uploadedFiles[] = $uploadFilePath;
        }
    }

    // Retorna os caminhos dos arquivos salvos como uma string separada por vírgulas
    return implode(',', $uploadedFiles);
}

// Verifica se o formulário foi submetido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capturar os dados do formulário
    $awareness = isset($_POST['awareness']) ? 1 : 0; // Confirmação da ciência
    $occurrence = $conn->real_escape_string($_POST['occurrence']);
    $latitude = $conn->real_escape_string($_POST['latitude']);
    $longitude = $conn->real_escape_string($_POST['longitude']);
    $cep = $conn->real_escape_string($_POST['cep']);
    $address = $conn->real_escape_string($_POST['address']);
    $number = $conn->real_escape_string($_POST['number']);
    $complement = $conn->real_escape_string($_POST['complement']);
    $suspect = $conn->real_escape_string($_POST['suspect']);

    // Processar o upload dos arquivos
    $files = uploadFiles($_FILES['files']);

    // Preparar a consulta SQL
    $sql = "INSERT INTO denuncias (awareness, occurrence, latitude, longitude, cep, address, number, complement, suspect, files)
            VALUES ('$awareness', '$occurrence', '$latitude', '$longitude', '$cep', '$address', '$number', '$complement', '$suspect', '$files')";

    // Executar a consulta e verificar sucesso
    if ($conn->query($sql) === TRUE) {
        echo "Denúncia enviada com sucesso!";
    } else {
        echo "Erro ao enviar a denúncia: " . $conn->error;
    }
}

// Fechar a conexão
$conn->close();
?>
