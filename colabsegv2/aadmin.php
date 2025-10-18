<?php
// Ativar exibição de erros para rastrear problemas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar a sessão
session_start();

// Verificação de login
if (!isset($_SESSION['user_id'])) {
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

// Recuperar o username do usuário logado
$user_id = $_SESSION['user_id'];
$user_query = "SELECT username FROM usuarios WHERE id = ?";
$stmt = $mysqli->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username);
$stmt->fetch();
$stmt->close();

// Inicializar variáveis para filtros
$status_filter = isset($_POST['status']) ? $_POST['status'] : '';
$date_filter = isset($_POST['date']) ? $_POST['date'] : '';
$id_filter = isset($_POST['id']) ? $_POST['id'] : '';

// Consulta para obter as colaborações com filtros
$query = "SELECT c.id, c.termo_aceite, c.latitude, c.longitude, c.tipo_colaboracao, c.descricao, 
                 c.data_criacao, c.status 
          FROM colaboracoes c 
          WHERE 1=1";

if ($status_filter) {
    $query .= " AND c.status = '" . $mysqli->real_escape_string($status_filter) . "'";
}
if ($date_filter) {
    $query .= " AND DATE(c.data_criacao) = '" . $mysqli->real_escape_string($date_filter) . "'";
}
if ($id_filter) {
    $query .= " AND c.id = " . (int)$id_filter;
}

$query .= " ORDER BY c.data_criacao DESC";
$result = $mysqli->query($query);

// Verificar se a consulta retornou resultados
if (!$result) {
    die("Erro na consulta: " . $mysqli->error);
}

// Preparar dados para exibição
$colaboracoes = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['username'] = $username; // Adiciona o username à colaboração
        $colaboracoes[] = $row;
    }
} else {
    echo "Nenhuma colaboração encontrada.";
}

// Fechar conexão com o banco de dados
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Colaborações</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
</head>
<body>
    <header>
        <h1>Área do Administrador</h1>
        <p>Usuário: <?= htmlspecialchars($username ?? 'Usuário não encontrado.') ?></p>
        <form method="POST" action="logout.php">
            <button type="submit" name="logout">Logout</button>
        </form>
    </header>

    <main>
        <section>
            <h2>Filtro de Pesquisa</h2>
            <form method="POST">
                <label>Status:</label>
                <select name="status">
                    <option value="">Todos</option>
                    <option value="Aguardando" <?= $status_filter == 'Aguardando' ? 'selected' : '' ?>>Aguardando</option>
                    <option value="Atendido" <?= $status_filter == 'Atendido' ? 'selected' : '' ?>>Atendido</option>
                    <option value="Irrelevante" <?= $status_filter == 'Irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
                </select>
                <label>Data:</label>
                <input type="date" name="date" value="<?= htmlspecialchars($date_filter) ?>">
                <label>ID:</label>
                <input type="number" name="id" value="<?= htmlspecialchars($id_filter) ?>">
                <button type="submit">Filtrar</button>
            </form>
        </section>

        <section>
            <h2>Colaborações Registradas</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Termo de Aceite</th>
                        <th>Tipo de Colaboração</th>
                        <th>Descrição</th>
                        <th>Data de Criação</th>
                        <th>Status</th>
                        <th>Usuário</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($colaboracoes as $colaboracao): ?>
                        <tr style="background-color: <?= $colaboracao['status'] == 'Aguardando' ? 'yellow' : ($colaboracao['status'] == 'Atendido' ? 'green' : 'lightgray') ?>;">
                            <td><?= htmlspecialchars($colaboracao['id']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['termo_aceite']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['tipo_colaboracao']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['descricao']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['data_criacao']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['status']) ?></td>
                            <td><?= htmlspecialchars($colaboracao['username'] ?? 'Desconhecido') ?></td>
                            <td><a href="detalhes.php?id=<?= htmlspecialchars($colaboracao['id']) ?>">Detalhes</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section>
            <h2>Mapa de Colaborações</h2>
            <div id="map" style="height: 400px;"></div>
            <script>
                const map = L.map('map').setView([-23.550520, -46.633308], 10); // Posição inicial

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                }).addTo(map);

                <?php foreach ($colaboracoes as $colaboracao): ?>
                    <?php if (!empty($colaboracao['latitude']) && !empty($colaboracao['longitude'])): ?>
                        const marker = L.marker([<?= htmlspecialchars($colaboracao['latitude']) ?>, <?= htmlspecialchars($colaboracao['longitude']) ?>])
                            .addTo(map)
                            .bindPopup("ID: <?= htmlspecialchars($colaboracao['id']) ?><br>Status: <?= htmlspecialchars($colaboracao['status']) ?><br>Usuário: <?= htmlspecialchars($colaboracao['username'] ?? 'Desconhecido') ?>");
                    <?php endif; ?>
                <?php endforeach; ?>
            </script>
        </section>
    </main>
</body>
</html>
