<?php
session_start();
require 'config.php';

// Exibe erros de PHP (para desenvolvimento; remova em produção)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verifica se o usuário está logado e é um administrador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Função para buscar registros de colaborações com filtros
function obterColaboracoes($pdo, $data_inicio, $data_fim, $status, $anonimato, $tipo_colaboracao) {
    $query = "SELECT id, status, anonimato, tipo_colaboracao, cidade, coordenadas FROM colaboracoes WHERE created_at BETWEEN :data_inicio AND :data_fim";
    
    if ($status !== 'todos') {
        $query .= " AND status = :status";
    }
    if ($anonimato !== 'todos') {
        $query .= " AND anonimato = :anonimato";
    }
    if ($tipo_colaboracao !== 'todos') {
        $query .= " AND tipo_colaboracao = :tipo_colaboracao";
    }
    
    $query .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':data_inicio', $data_inicio);
    $stmt->bindParam(':data_fim', $data_fim);
    
    if ($status !== 'todos') {
        $stmt->bindParam(':status', $status);
    }
    if ($anonimato !== 'todos') {
        $stmt->bindParam(':anonimato', $anonimato);
    }
    if ($tipo_colaboracao !== 'todos') {
        $stmt->bindParam(':tipo_colaboracao', $tipo_colaboracao);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Define os valores padrão dos filtros
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-d', strtotime('-30 days'));
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');
$status = isset($_GET['status']) ? $_GET['status'] : 'todos';
$anonimato = isset($_GET['anonimato']) ? $_GET['anonimato'] : 'todos';
$tipo_colaboracao = isset($_GET['tipo_colaboracao']) ? $_GET['tipo_colaboracao'] : 'todos';

// Obtenha as colaborações com base nos filtros
$colaboracoes = obterColaboracoes($pdo, $data_inicio, $data_fim, $status, $anonimato, $tipo_colaboracao);

// Calcular a média das coordenadas para centralizar o mapa
$lat_total = 0;
$lng_total = 0;
$contador = 0;

foreach ($colaboracoes as $colaboracao) {
    $coords = explode(',', $colaboracao['coordenadas']);
    if (count($coords) == 2) {
        $lat_total += floatval($coords[0]);
        $lng_total += floatval($coords[1]);
        $contador++;
    }
}

if ($contador > 0) {
    $lat_media = $lat_total / $contador;
    $lng_media = $lng_total / $contador;
} else {
    $lat_media = -23.5505; // Valor padrão (São Paulo)
    $lng_media = -46.6333; // Valor padrão (São Paulo)
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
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
        #map {
            width: 100%;
            height: 500px;
            margin-top: 20px;
        }
    </style>
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
</head>
<body>
    <header>
        <h1>Administração e Mapa de Colaborações</h1>
        <p>Usuário: <?= htmlspecialchars($username) ?> | Tempo de login: <?= $login_time ?> | <a href="logout.php">Sair</a></p>
    </header>

    <main>
        <h2>Visualize as Colaborações na Tabela e no Mapa</h2>

        <div class="filters">
            <form method="GET" action="">
                <label for="data_inicio">Data Início:</label>
                <input type="date" name="data_inicio" value="<?= $data_inicio ?>" required>

                <label for="data_fim">Data Fim:</label>
                <input type="date" name="data_fim" value="<?= $data_fim ?>" required>

                <label for="status">Status:</label>
                <select name="status">
                    <option value="todos">Todos</option>
                    <option value="Aguardando" <?= $status === 'Aguardando' ? 'selected' : '' ?>>Aguardando</option>
                    <option value="Atendido" <?= $status === 'Atendido' ? 'selected' : '' ?>>Atendido</option>
                    <option value="Irrelevante" <?= $status === 'Irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
                </select>

                <label for="anonimato">Anonimato:</label>
                <select name="anonimato">
                    <option value="todos">Todos</option>
                    <option value="sim" <?= $anonimato === 'sim' ? 'selected' : '' ?>>Sim</option>
                    <option value="nao" <?= $anonimato === 'nao' ? 'selected' : '' ?>>Não</option>
                </select>

                <label for="tipo_colaboracao">Tipo de Colaboração:</label>
                <select name="tipo_colaboracao">
                    <option value="todos">Todos</option>
                    <option value="denuncia" <?= $tipo_colaboracao === 'denuncia' ? 'selected' : '' ?>>Denúncia</option>
                    <option value="elogio" <?= $tipo_colaboracao === 'elogio' ? 'selected' : '' ?>>Elogio</option>
                    <option value="pedido" <?= $tipo_colaboracao === 'pedido' ? 'selected' : '' ?>>Pedido</option>
                </select>

                <button type="submit">Filtrar</button>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Status</th>
                    <th>Anonimato</th>
                    <th>Tipo</th>
                    <th>Cidade</th>
                    <th>Detalhes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($colaboracoes as $colaboracao): ?>
                    <?php 
                        $status = !empty($colaboracao['status']) ? strtolower(trim($colaboracao['status'])) : 'desconhecido';
                        $anonimato = !empty($colaboracao['anonimato']) ? htmlspecialchars($colaboracao['anonimato']) : 'sem_dados';
                        $tipo_colaboracao = !empty($colaboracao['tipo_colaboracao']) ? htmlspecialchars($colaboracao['tipo_colaboracao']) : 'sem_dados';
                        $cidade = !empty($colaboracao['cidade']) ? htmlspecialchars($colaboracao['cidade']) : 'sem_dados';
                        $classeStatus = "status-$status";
                    ?>
                    <tr class="<?= $classeStatus ?>">
                        <td><?= htmlspecialchars($colaboracao['id']) ?></td>
                        <td><?= htmlspecialchars(ucfirst($status)) ?></td>
                        <td><?= $anonimato ?></td>
                        <td><?= $tipo_colaboracao ?></td>
                        <td><?= $cidade ?></td>
                        <td><a href="detalhes.php?id=<?= $colaboracao['id'] ?>">Ver Detalhes</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div id="map"></div>
    </main>

    <script>
        // Inicializa o mapa
        var map = L.map('map').setView([<?= $lat_media ?>, <?= $lng_media ?>], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(map);

        // Inicializa o cluster de marcadores
        var markers = L.markerClusterGroup();

        // Definindo ícones personalizados para cada status
        var icons = {
            'aguardando': L.icon({ iconUrl: 'https://via.placeholder.com/20/FFFF00/000000?text=+', iconSize: [20, 20] }),
            'atendido': L.icon({ iconUrl: 'https://via.placeholder.com/20/008000/FFFFFF?text=+', iconSize: [20, 20] }),
            'irrelevante': L.icon({ iconUrl: 'https://via.placeholder.com/20/808080/FFFFFF?text=+', iconSize: [20, 20] }),
            'desconhecido': L.icon({ iconUrl: 'https://via.placeholder.com/20/FF0000/FFFFFF?text=+', iconSize: [20, 20] })
        };

        <?php foreach ($colaboracoes as $colaboracao): ?>
            var coords = '<?= $colaboracao['coordenadas'] ?>';
            if (coords) {
                var latLng = coords.split(',');
                var status = '<?= strtolower(trim($colaboracao['status'])) ?>';
                var icon = icons[status] || icons['desconhecido'];

                var marker = L.marker([latLng[0], latLng[1]], { icon: icon });
                marker.bindPopup('ID: <?= $colaboracao['id'] ?><br>Status: <?= $colaboracao['status'] ?>');

                // Adiciona o marcador ao cluster
                markers.addLayer(marker);
            }
        <?php endforeach; ?>

        // Adiciona o cluster ao mapa
        map.addLayer(markers);
    </script>
</body>
</html>
