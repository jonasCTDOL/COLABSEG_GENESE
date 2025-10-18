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
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <!-- Header -->
    <header class="bg-primary text-white py-4 text-center">
        <div class="container">
            <img src="colabseg.png" alt="Logo ColabSeg" class="mb-3" style="max-width: 120px;">
            <h1 class="h3 mb-0">ColabSeg - Consulta de Status</h1>
        </div>
    </header>
    
    <!-- Conteúdo principal -->
    <div class="container mt-4">
        <div class="card mx-auto shadow-sm" style="max-width: 500px; border-radius: 10px;">
            <div class="card-body">
                <h2 class="text-center text-primary">Consultar Status</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="id">Digite o ID do Registro:</label>
                        <input type="text" id="id" name="id" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Consultar</button>
                </form>
                
                <?php if (isset($registro)): ?>
                    <div class="mt-4">
                        <h4 class="text-center text-success">Detalhes do Registro</h4>
                        <ul class="list-group">
                            <li class="list-group-item"><strong>ID:</strong> <?= htmlspecialchars($registro['id']) ?></li>
                            <li class="list-group-item"><strong>Anonimato:</strong> <?= htmlspecialchars($registro['anonimato']) ?></li>
                            <li class="list-group-item"><strong>Tipo de Colaboração:</strong> <?= htmlspecialchars($registro['tipo_colaboracao']) ?></li>
                            <li class="list-group-item"><strong>Data de Registro:</strong> <?= htmlspecialchars($registro['created_at']) ?></li>
                            <li class="list-group-item"><strong>Status:</strong> <?= htmlspecialchars($registro['status']) ?></li>
                        </ul>
                    </div>
                <?php elseif ($mensagem): ?>
                    <div class="alert alert-warning mt-3 text-center" role="alert">
                        <?= htmlspecialchars($mensagem) ?>
                    </div>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="index.html" class="btn btn-secondary">Voltar</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-primary text-white text-center py-3 mt-4">
        <div class="container">
            <p class="mb-0">&copy; 2024 ColabSeg - Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
