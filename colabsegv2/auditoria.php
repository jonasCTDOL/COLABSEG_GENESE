<?php
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar a sessão
session_start();

// Conexão com o banco de dados
$mysqli = new mysqli("localhost", "ctdolc07_colabsegv2", "1@Sargento2024", "ctdolc07_colabseg-v2");

// Verifica se a conexão foi estabelecida corretamente
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

// Consulta para obter os registros de controle de acesso e usuários
$query = "
    SELECT ca.user_id, u.username, ca.login_time, ca.logout_time
    FROM controle_acesso ca
    JOIN usuarios u ON ca.user_id = u.id
    ORDER BY ca.login_time DESC
";
$result = $mysqli->query($query);

// Verificar se a consulta retornou resultados
if (!$result) {
    die("Erro na consulta: " . $mysqli->error);
}

// Preparar dados para exibição
$acessos = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $acessos[] = $row;
    }
} else {
    echo "Nenhum registro de acesso encontrado.";
}

$mysqli->close(); // Fechar conexão com o banco de dados
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoria de Acessos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Auditoria de Acessos ao Sistema</h1>
        <form method="POST" action="logout.php">
            <button type="submit" name="logout">Logout</button>
        </form>
    </header>

    <main>
        <section>
            <h2>Registros de Acesso</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID do Usuário</th>
                        <th>Usuário</th>
                        <th>Data de Login</th>
                        <th>Data de Logout</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($acessos as $acesso): ?>
                        <tr>
                            <td><?= htmlspecialchars($acesso['user_id'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($acesso['username'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($acesso['login_time'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($acesso['logout_time'] ?? 'N/A') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
