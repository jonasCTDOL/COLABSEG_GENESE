<?php
// Configuração do banco de dados
$host = 'localhost';
$dbname = 'ctdolc07_colabseg-v2';
$username = 'ctdolc07_colabsegv2';
$password = '1@Sargento2024';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['anexo'])) {
        $anexos = $_FILES['anexo'];
        $totalArquivos = count($anexos['name']);

        // Limite o número de anexos a 10
        if ($totalArquivos > 10) {
            echo "Selecione no máximo 10 arquivos.";
            exit();
        }

        // Caminho para salvar os anexos
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Processa cada arquivo e salva no servidor e no banco de dados
        for ($i = 0; $i < $totalArquivos; $i++) {
            if ($anexos['error'][$i] == UPLOAD_ERR_OK) {
                $fileTmpPath = $anexos['tmp_name'][$i];
                $fileName = basename($anexos['name'][$i]);
                $filePath = $uploadDir . time() . '_' . $fileName;

                // Move o arquivo para o diretório de uploads
                if (move_uploaded_file($fileTmpPath, $filePath)) {
                    // Insere o registro no banco de dados
                    $stmt = $pdo->prepare("INSERT INTO anexos_teste (timestamp, anexo) VALUES (NOW(), ?)");
                    $stmt->execute([$filePath]);
                }
            }
        }

        echo 'Arquivos anexados e registrados no banco de dados com sucesso.';
    } else {
        echo 'Nenhum arquivo foi selecionado.';
    }
} catch (PDOException $e) {
    echo "Erro na conexão com o banco de dados: " . $e->getMessage();
}
?>
