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
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-d', strtotime('-30 days')); // Data padrão de 30 dias atrás
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d'); // Data padrão é hoje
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
    <title>Mapa de Colaborações - ColabSeg V3</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <style>
        #map {
            width: 100%;
            height: 500px;
            margin-top: 20px;
        }
        .filters {
            margin-bottom: 20px;
        }
    </style>
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
</head>
<body>
    <header>
        <h1>Mapa de Colaborações</h1>
        <p>Usuário: <?= htmlspecialchars($username) ?> | Tempo de login: <?= $login_time ?> | <a href="logout.php">Sair</a></p>
    </header>

    <main>
        <h2>Visualize as Colaborações no Mapa</h2>

        <div class="filters">
            <form method="GET" action="">
                <label for="data_inicio">Data Início:</label>
                <input type="date" name="data_inicio" value="<?= $data_inicio ?>" required>

                <label for="data_fim">Data Fim:</label>
                <input type="date" name="data_fim" value="<?= $data_fim ?>" required>

                <label for="status">Status:</label>
                <select name="status">
                    <option value="todos">Todos</option>
                    <option value="aguardando" <?= $status === 'aguardando' ? 'selected' : '' ?>>Aguardando</option>
                    <option value="atendido" <?= $status === 'atendido' ? 'selected' : '' ?>>Atendido</option>
                    <option value="irrelevante" <?= $status === 'irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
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
                    <option value="tipo1" <?= $tipo_colaboracao === 'tipo1' ? 'selected' : '' ?>>Tipo 1</option>
                    <option value="tipo2" <?= $tipo_colaboracao === 'tipo2' ? 'selected' : '' ?>>Tipo 2</option>
                    <option value="tipo3" <?= $tipo_colaboracao === 'tipo3' ? 'selected' : '' ?>>Tipo 3</option>
                </select>

                <button type="submit">Filtrar</button>
            </form>
        </div>

        <div id="map"></div>

        <script>
            // Inicializa o mapa com as coordenadas médias
            var map = L.map('map').setView([<?= $lat_media ?>, <?= $lng_media ?>], 10); // Coordenadas médias

            // Camada de fundo do OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
            }).addTo(map);

            // Função para escolher a cor do marcador com base no status
            function getMarkerColor(status) {
                switch (status) {
                    case 'aguardando':
                        return 'yellow';
                    case 'atendido':
                        return 'green';
                    case 'irrelevante':
                        return 'gray';
                    default:
                        return 'red'; // Desconhecido
                }
            }

            // Adiciona marcadores ao mapa
            var colaboracoes = <?= json_encode($colaboracoes) ?>; // Passa as colaborações do PHP para JavaScript
            colaboracoes.forEach(function(colaboracao) {
                var status = colaboracao.status.toLowerCase();
                var color = getMarkerColor(status);

                // Separa latitude e longitude
                var coords = colaboracao.coordenadas.split(',');
                if (coords.length === 2) {
                    var lat = parseFloat(coords[0]);
                    var lng = parseFloat(coords[1]);

                    // Cria um marcador e adiciona ao mapa
                    var marker = L.circleMarker([lat, lng], {
                        radius: 8,
                        fillColor: color,
                        color: color,
                        weight: 1,
                        opacity: 1,
                        fillOpacity: 0.6
                    }).addTo(map);

                    // Adiciona um popup ao marcador com informações da colaboração
                    marker.bindPopup('<b>ID:</b> ' + colaboracao.id + '<br><b>Status:</b> ' + status + '<br><b>Anonimato:</b> ' + colaboracao.anonimato + '<br><b>Tipo:</b> ' + colaboracao.tipo_colaboracao + '<br><b>Cidade:</b> ' + colaboracao.cidade);
                } else {
                    console.error('Coordenadas inválidas para ID: ' + colaboracao.id);
                }
            });
        </script>
    </main>

    <footer>
        <p>&copy; <?= date("Y") ?> ColabSeg. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
