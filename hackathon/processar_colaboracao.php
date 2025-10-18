<?php
// Inicia o buffer de saída
ob_start();

// Configurações para exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configurações do banco de dados
$host = 'localhost';
$user = 'ctdolc07_user_colabsegv3';
$pass = '1@Sargento2024';
$db = 'ctdolc07_colabsegv3';

$conn = new mysqli($host, $user, $pass, $db);

// Verifique a conexão
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

// Captura os dados do formulário
$termo_aceite = isset($_POST['termo_aceite']) ? 1 : 0;
$anonimato = isset($_POST['anonimato']) ? 1 : 0;
$nome = $_POST['nome'] ?? '';
$telefone = $_POST['telefone'] ?? '';
$email = $_POST['email'] ?? '';
$tipo_colaboracao = $_POST['tipo_colaboracao'] ?? '';
$coordenadas = $_POST['coordenadas'] ?? '';
$rua = $_POST['rua'] ?? '';
$numero = $_POST['numero'] ?? '';
$bairro = $_POST['bairro'] ?? '';
$cidade = $_POST['cidade'] ?? '';
$estado = $_POST['estado'] ?? '';
$ponto_referencia = $_POST['ponto_referencia'] ?? '';
$descricao = $_POST['descricao'] ?? '';

// Manipulação de arquivos (anexos)
$files = [];
if (!empty($_FILES['files']['name'][0])) {
    foreach ($_FILES['files']['tmp_name'] as $key => $tmp_name) {
        $file_name = $_FILES['files']['name'][$key];
        $file_tmp = $_FILES['files']['tmp_name'][$key];
        $upload_directory = 'uploads/';

        // Garante que o diretório de upload existe
        if (!is_dir($upload_directory)) {
            mkdir($upload_directory, 0755, true);
        }

        // Move o arquivo para o diretório desejado
        if (move_uploaded_file($file_tmp, $upload_directory . $file_name)) {
            $files[] = $upload_directory . $file_name;
        } else {
            echo "Erro ao fazer upload do arquivo: " . htmlspecialchars($file_name);
        }
    }
}

// Converte a lista de arquivos para JSON ou define como NULL se não houver arquivos
$filesJson = !empty($files) ? json_encode($files) : null;

// Verifique se todos os campos obrigatórios estão definidos
$campos_obrigatorios = [
    'tipo_colaboracao' => $tipo_colaboracao,
    'coordenadas' => $coordenadas,
    'rua' => $rua,
    'numero' => $numero,
    'bairro' => $bairro,
    'cidade' => $cidade,
    'estado' => $estado,
    'descricao' => $descricao
];

// Se algum campo obrigatório estiver vazio, encerra o script
if (in_array(null, $campos_obrigatorios, true) || in_array('', $campos_obrigatorios, true)) {
    die("Erro: Campos obrigatórios não preenchidos.");
}

// Captura o IP do usuário
$ip_address = $_SERVER['REMOTE_ADDR'];

// Preparar a consulta SQL
$sql = "INSERT INTO colaboracoes (
    termo_aceite, anonimato, nome, telefone, email,
    tipo_colaboracao, coordenadas, rua, numero,
    bairro, cidade, estado, ponto_referencia, descricao, files, ip_address
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)" ;

// Preparar o statement
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Prepare failed: ' . htmlspecialchars($conn->error));
}

// Usar bind_param com tipos correspondentes
$stmt->bind_param(
    "iissssssssssssss",
    $termo_aceite,
    $anonimato,
    $nome,
    $telefone,
    $email,
    $tipo_colaboracao,
    $coordenadas,
    $rua,
    $numero,
    $bairro,
    $cidade,
    $estado,
    $ponto_referencia,
    $descricao,
    $filesJson,
    $ip_address
);

// Executar a consulta e gerar a saída HTML com CSS
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmação de Colaboração</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            background-color: #f0f0f5;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
            margin: auto;
        }
        h2 {
            color: #4CAF50;
        }
        p, .buttons {
            font-size: 16px;
            margin: 10px 0;
        }
        .buttons button {
            margin: 5px;
            padding: 10px 20px;
            border: none;
            background-color: #4CAF50;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }
        .buttons button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php
        if ($stmt->execute()) {
            $colaboracao_id = $stmt->insert_id;
            $timestamp = date('Y-m-d H:i:s');

            echo '<h2>Obrigado pela sua colaboração!</h2>';
            echo '<p>Sua colaboração foi enviada com sucesso ao COLABSEG. Salve este protocolo para consultas futuras.</p>';
            echo '<p><strong>NÚMERO DE PROTOCOLO da sua colaboração:</strong> ' . htmlspecialchars($colaboracao_id) . '</p>';
            echo '<p><strong>Anonimato:</strong> ' . ($anonimato ? 'Sim' : 'Não') . '</p>';
            echo '<p><strong>Data de submissão:</strong> ' . htmlspecialchars($timestamp) . '</p>';

            echo '<div class="buttons">';
            echo '<button onclick="window.print();">Imprimir</button>';
            echo '<button onclick="window.location.href=\'index.html\';">Voltar</button>';
            echo '</div>';

            // Redirecionamento após 15 segundos
            header("refresh:15;url=index.html");
        } else {
            echo '<h2>Erro ao registrar colaboração</h2>';
            echo '<p>' . htmlspecialchars($stmt->error) . '</p>';
        }

        // Fechar a conexão
        $stmt->close();
        $conn->close();
        ?>
    </div>
</body>
</html>

<?php
// Envia o conteúdo do buffer ao navegador
ob_end_flush();
?>
