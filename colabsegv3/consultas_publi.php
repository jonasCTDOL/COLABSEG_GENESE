<?php
// Configurações de conexão com o banco de dados
$servername = "localhost";
$username = "ctdolc07_user_colabsegv3";
$password = "1@Sargento2024";
$dbname = "ctdolc07_colabsegv3";

// Estabelece a conexão com o banco de dados
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica se a conexão falhou
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

$mensagem = "";
$registro = null; // Inicializa a variável $registro

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = intval($_POST['id']); // Obtém o ID do formulário
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $date_time = date("Y-m-d H:i:s");

    // Insere o log de solicitação
    $stmt_log = $conn->prepare("INSERT INTO consultas_log (id_consultado, data_hora, ip) VALUES (?, ?, ?)");
    if ($stmt_log) {
        $stmt_log->bind_param("iss", $id, $date_time, $ip_address);
        $stmt_log->execute();
        $stmt_log->close();
    } else {
        die("Erro ao preparar a declaração de log: " . $conn->error);
    }

    // Consulta o registro na tabela 'colaboracoes'
    // Substituído 'data_registro' por 'created_at' e 'tipo' por 'tipo_colaboracao'
    $stmt = $conn->prepare("SELECT id, anonimato, tipo_colaboracao, created_at, status FROM colaboracoes WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $registro = $result->fetch_assoc();
        } else {
            $mensagem = "Registro não encontrado.";
        }

        $stmt->close();
    } else {
        die("Erro ao preparar a declaração de consulta: " . $conn->error);
    }
}

// Fecha a conexão
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Status de Colaboração</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            background-color: #f4f4f9;
        }
        .container {
            width: 100%;
            max-width: 500px;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #333;
        }
        label, .result {
            display: block;
            margin-top: 10px;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .message {
            margin-top: 15px;
            color: red;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Consulta de Status de Colaboração</h2>
    <form method="POST" action="">
        <label for="id">Digite o ID do Registro:</label>
        <input type="text" id="id" name="id" required>
        <button type="submit">Consultar</button>
    </form>

    <?php if (isset($registro)): ?>
        <div class="result">
            <h3>Detalhes do Registro</h3>
            <p><strong>ID:</strong> <?= htmlspecialchars($registro['id']) ?></p>
            <p><strong>Anonimato:</strong> <?= htmlspecialchars($registro['anonimato']) ?></p>
            <p><strong>Tipo de Colaboração:</strong> <?= htmlspecialchars($registro['tipo_colaboracao']) ?></p>
            <p><strong>Data de Registro:</strong> <?= htmlspecialchars($registro['created_at']) ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($registro['status']) ?></p>
        </div>
    <?php elseif ($mensagem): ?>
        <p class="message"><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>
</div>

</body>
</html>
