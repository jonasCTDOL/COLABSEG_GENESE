<?php 
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // Iniciar a sessão para verificar se o usuário está logado

// Verificação de login
if (!isset($_SESSION['user_id'])) {
    // Adiciona uma mensagem para o usuário antes de redirecionar
    $_SESSION['login_error'] = "Você precisa estar logado para acessar esta página.";
    header("Location: login.php");
    exit();
}

// Conexão com o banco de dados
$mysqli = new mysqli("localhost", "ctdolc07_colabsegv2", "1@Sargento2024", "ctdolc07_colabseg-v2");

// Verifica se a conexão foi estabelecida corretamente
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

// Consulta para obter dados da tabela `colaboracoes`
$query = "SELECT id, termo_aceite, latitude, longitude, tipo_colaboracao, descricao, data_criacao FROM colaboracoes";
$result = $mysqli->query($query);

// Verificar se a consulta retornou resultados
if (!$result) {
    die("Erro na consulta: " . $mysqli->error);
}

// Preparar dados para exibição
$colaboracoes = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $colaboracoes[] = $row;
    }
} else {
    echo "Nenhuma colaboração encontrada.";
}

$mysqli->close(); // Fechar conexão com o banco de dados
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Colaborações</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Área do Administrador - Colaborações Registradas</h1>
        <form method="POST" action="logout.php">
            <button type="submit" name="logout">Logout</button>
        </form>
    </header>

    <main>
        <?php if (isset($_SESSION['login_error'])): ?>
            <div class="error-message">
                <?= htmlspecialchars($_SESSION['login_error']) ?>
                <?php unset($_SESSION['login_error']); // Limpa a mensagem após exibi-la ?>
            </div>
        <?php endif; ?>

        <section>
            <h2>Colaborações Registradas</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Termo de Aceite</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Tipo de Colaboração</th>
                        <th>Descrição</th>
                        <th>Data de Criação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($colaboracoes as $colaboracao): ?>
                        <tr>
                            <td><?= htmlspecialchars($colaboracao['id']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['termo_aceite']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['latitude']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['longitude']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['tipo_colaboracao']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['descricao']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['data_criacao']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
