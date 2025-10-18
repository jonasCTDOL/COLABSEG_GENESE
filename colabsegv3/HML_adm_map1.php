<?php
session_start();
require 'config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verifica se o usuário tem permissão para acessar a página
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Função para obter colaborações com filtros
function obterColaboracoes($pdo, $data_inicio, $data_fim, $status, $anonimato, $tipo_colaboracao) {
    $query = "SELECT id, status, anonimato, tipo_colaboracao, cidade, coordenadas FROM colaboracoes WHERE created_at BETWEEN :data_inicio AND :data_fim";
    if ($status !== 'todos') $query .= " AND status = :status";
    if ($anonimato !== 'todos') $query .= " AND anonimato = :anonimato";
    if ($tipo_colaboracao !== 'todos') $query .= " AND tipo_colaboracao = :tipo_colaboracao";
    $query .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':data_inicio', $data_inicio);
    $stmt->bindParam(':data_fim', $data_fim);
    if ($status !== 'todos') $stmt->bindParam(':status', $status);
    if ($anonimato !== 'todos') $stmt->bindParam(':anonimato', $anonimato);
    if ($tipo_colaboracao !== 'todos') $stmt->bindParam(':tipo_colaboracao', $tipo_colaboracao);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Define os filtros e obtém as colaborações
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$status_filtro = $_GET['status'] ?? 'todos';
$anonimato_filtro = $_GET['anonimato'] ?? 'todos';
$tipo_colaboracao_filtro = $_GET['tipo_colaboracao'] ?? 'todos';

$colaboracoes = obterColaboracoes($pdo, $data_inicio, $data_fim, $status_filtro, $anonimato_filtro, $tipo_colaboracao_filtro);

// Calcula a média das coordenadas para centralizar o mapa
$lat_total = $lng_total = $contador = 0;
foreach ($colaboracoes as $colaboracao) {
    $coords = explode(',', $colaboracao['coordenadas']);
    if (count($coords) == 2) {
        $lat_total += (float)$coords[0];
        $lng_total += (float)$coords[1];
        $contador++;
    }
}
$lat_media = $contador > 0 ? $lat_total / $contador : -23.5505;
$lng_media = $contador > 0 ? $lng_total / $contador : -46.6333;

// Obtem nome e tempo de login do usuário
$username = htmlspecialchars($_SESSION['username']);
$login_time = isset($_SESSION['login_time']) ? date("H:i:s", $_SESSION['login_time']) : 'Desconhecido';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração e Mapa - ColabSeg V3</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    <style>
        body {
            margin: 20px;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background-color: #f4f4f4;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        header p {
            margin: 0;
        }
        .container {
            display: flex;
            gap: 20px;
        }
        .filters {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 15px; /* Aumenta o espaçamento interno */
            background-color: #f5f5f5; /* Ajuste a cor conforme desejado */
            border-radius: 8px;
            overflow-x: auto;
            white-space: nowrap;
            max-width: 100%;
            box-sizing: border-box;
            margin-bottom: 20px; /* Ajuste o espaçamento inferior */
        }

        .filters form {
            display: flex;
            align-items: center;
            gap: 10px; /* Ajusta a distância entre os elementos */
        }


        .colaboracoes-table {
            width: 100%;
            border-collapse: collapse;
        }
        .colaboracoes-table th, .colaboracoes-table td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
        }
        #map {
            width: 100%;
            height: 600px;
            border-radius: 8px;
        }
        .table-container {
            flex: 1;
        }
        .map-container {
            flex: 1;
        }
        /* Estilos de cores para os status */
        tr.status-aguardando { background-color: #ffff99 !important; }
        tr.status-atendido { background-color: #b3ffb3 !important; }
        tr.status-irrelevante { background-color: #d9d9d9 !important; }
        tr.status-desconhecido { background-color: #ffcccb !important; }
    </style>
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
</head>
<body>
<header>
    <h1>Administração e Mapa de Colaborações</h1>
    <p>Usuário: <?= $username ?> | Tempo de login: <?= $login_time ?> | <a href="logout.php">Sair</a></p>
</header>
<div class="filters">
    <form method="GET" action="" style="display: flex; align-items: center; gap: 5px;">
        <label for="data_inicio">Data Início:</label>
        <input type="date" name="data_inicio" value="<?= htmlspecialchars($data_inicio) ?>" required>
        
        <label for="data_fim">Data Fim:</label>
        <input type="date" name="data_fim" value="<?= htmlspecialchars($data_fim) ?>" required>
        
        <label for="status">Status:</label>
        <select name="status">
            <option value="todos">Todos</option>
            <option value="Aguardando" <?= $status_filtro === 'Aguardando' ? 'selected' : '' ?>>Aguardando</option>
            <option value="Atendido" <?= $status_filtro === 'Atendido' ? 'selected' : '' ?>>Atendido</option>
            <option value="Irrelevante" <?= $status_filtro === 'Irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
        </select>
        
        <label for="anonimato">Anonimato:</label>
        <select name="anonimato">
            <option value="todos">Todos</option>
            <option value="sim" <?= $anonimato_filtro === 'sim' ? 'selected' : '' ?>>Sim</option>
            <option value="nao" <?= $anonimato_filtro === 'nao' ? 'selected' : '' ?>>Não</option>
        </select>
        
        <label for="tipo_colaboracao">Tipo de Colaboração:</label>
        <select name="tipo_colaboracao">
            <option value="todos">Todos</option>
            <option value="denuncia" <?= $tipo_colaboracao_filtro === 'denuncia' ? 'selected' : '' ?>>Denúncia</option>
            <option value="elogio" <?= $tipo_colaboracao_filtro === 'elogio' ? 'selected' : '' ?>>Elogio</option>
            <option value="pedido" <?= $tipo_colaboracao_filtro === 'pedido' ? 'selected' : '' ?>>Pedido</option>
        </select>
        
        <button type="submit">Filtrar</button>
    </form>
</div>

<div class="container">
    <div class="table-container">
        <table class="colaboracoes-table">
            <thead>
                <tr><th>ID</th><th>Status</th><th>Anonimato</th><th>Tipo</th><th>Cidade</th><th>Detalhes</th></tr>
            </thead>
            <tbody>
                <?php foreach ($colaboracoes as $colaboracao): 
                    $status_class = 'status-desconhecido';
                    switch (strtolower($colaboracao['status'])) {
                        case 'aguardando': $status_class = 'status-aguardando'; break;
                        case 'atendido': $status_class = 'status-atendido'; break;
                        case 'irrelevante': $status_class = 'status-irrelevante'; break;
                    }
                ?>
                    <tr class="<?= $status_class ?>">
                        <td><?= htmlspecialchars($colaboracao['id']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['status']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['anonimato']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['tipo_colaboracao']) ?></td>
                        <td><?= htmlspecialchars($colaboracao['cidade']) ?></td>
                        <td><a href="detalhes.php?id=<?= $colaboracao['id'] ?>">Visualizar</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="map-container">
        <div id="map"></div>
    </div>
</div>

<script>
    var map = L.map('map').setView([<?= $lat_media ?>, <?= $lng_media ?>], 10);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
    var markers = L.markerClusterGroup();
    <?php foreach ($colaboracoes as $colaboracao): ?>
        <?php if (!empty($colaboracao['coordenadas'])): ?>
            var coords = [<?= htmlspecialchars($colaboracao['coordenadas']) ?>];
            var marker = L.marker(coords).bindPopup("<b>ID:</b> <?= $colaboracao['id'] ?><br><b>Status:</b> <?= htmlspecialchars($colaboracao['status']) ?><br><a href='detalhes.php?id=<?= $colaboracao['id'] ?>'>Mais detalhes</a>");
            markers.addLayer(marker);
        <?php endif; ?>
    <?php endforeach; ?>
    map.addLayer(markers);
</script>

</body>
</html>
