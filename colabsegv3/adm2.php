<?php
session_start();
require 'config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verificação de permissão otimizada
if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Função de consulta otimizada com prepared statements
function obterColaboracoes($pdo, $data_inicio, $data_fim, $status, $anonimato, $tipo_colaboracao) {
    $params = [
        ':data_inicio' => $data_inicio,
        ':data_fim' => $data_fim
    ];
    
    $query = "SELECT id, status, anonimato, tipo_colaboracao, cidade, coordenadas 
              FROM colaboracoes 
              WHERE created_at BETWEEN :data_inicio AND :data_fim";
    
    // Adiciona condições dinâmicas aos filtros
    if ($status !== 'todos') {
        $query .= " AND status = :status";
        $params[':status'] = $status;
    }
    if ($anonimato !== 'todos') {
        $query .= " AND anonimato = :anonimato";
        $params[':anonimato'] = $anonimato;
    }
    if ($tipo_colaboracao !== 'todos') {
        $query .= " AND tipo_colaboracao = :tipo_colaboracao";
        $params[':tipo_colaboracao'] = $tipo_colaboracao;
    }
    
    $query .= " ORDER BY id DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Processamento de filtros otimizado
$default_start = date('Y-m-d', strtotime('-30 days'));
$default_end = date('Y-m-d');
$filters = [
    'data_inicio' => $_GET['data_inicio'] ?? $default_start,
    'data_fim' => $_GET['data_fim'] ?? $default_end,
    'status' => $_GET['status'] ?? 'todos',
    'anonimato' => $_GET['anonimato'] ?? 'todos',
    'tipo_colaboracao' => $_GET['tipo_colaboracao'] ?? 'todos'
];

$colaboracoes = obterColaboracoes($pdo, $filters['data_inicio'], $filters['data_fim'], $filters['status'], $filters['anonimato'], $filters['tipo_colaboracao']);

// Cálculo de coordenadas médias otimizado
$coordenadas = array_filter(array_column($colaboracoes, 'coordenadas'));
$coordenadas_medias = array_reduce($coordenadas, function($carry, $item) {
    list($lat, $lng) = explode(',', $item);
    $carry['lat'] += (float)$lat;
    $carry['lng'] += (float)$lng;
    $carry['count']++;
    return $carry;
}, ['lat' => 0, 'lng' => 0, 'count' => 0]);

$lat_media = $coordenadas_medias['count'] ? $coordenadas_medias['lat'] / $coordenadas_medias['count'] : -23.5505;
$lng_media = $coordenadas_medias['count'] ? $coordenadas_medias['lng'] / $coordenadas_medias['count'] : -46.6333;

// Dados de usuário
$user_data = [
    'username' => htmlspecialchars($_SESSION['username']),
    'login_time' => isset($_SESSION['login_time']) ? date("H:i:s", $_SESSION['login_time']) : 'Desconhecido'
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Administração e Mapa - ColabSeg V3</title>
    <link rel="preload" href="styles/admin.css" as="style">
    <link rel="stylesheet" href="styles/admin.css">
    <link rel="preload" href="https://unpkg.com/leaflet/dist/leaflet.css" as="style" crossorigin>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
</head>
<body>
    <header>
        <h1>Administração e Mapa de Colaborações</h1>
        <p>Usuário: <?= $user_data['username'] ?> | Tempo de login: <?= $user_data['login_time'] ?> | <a href="logout.php">Sair</a></p>
    </header>

    <button class="filters-button" aria-label="Abrir filtros">Abrir Filtros</button>

    <div id="filtersModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Filtros</h2>
                <button class="close-modal" aria-label="Fechar">&times;</button>
            </div>
            <form method="GET">
                <label for="data_inicio">Data Início:</label>
                <input type="date" name="data_inicio" value="<?= htmlspecialchars($filters['data_inicio']) ?>" required>
                
                <label for="data_fim">Data Fim:</label>
                <input type="date" name="data_fim" value="<?= htmlspecialchars($filters['data_fim']) ?>" required>
                
                <label for="status">Status:</label>
                <select name="status">
                    <option value="todos">Todos</option>
                    <option value="Aguardando" <?= $filters['status'] === 'Aguardando' ? 'selected' : '' ?>>Aguardando</option>
                    <option value="Atendido" <?= $filters['status'] === 'Atendido' ? 'selected' : '' ?>>Atendido</option>
                    <option value="Irrelevante" <?= $filters['status'] === 'Irrelevante' ? 'selected' : '' ?>>Irrelevante</option>
                </select>
                
                <label for="anonimato">Anonimato:</label>
                <select name="anonimato">
                    <option value="todos">Todos</option>
                    <option value="sim" <?= $filters['anonimato'] === 'sim' ? 'selected' : '' ?>>Sim</option>
                    <option value="nao" <?= $filters['anonimato'] === 'nao' ? 'selected' : '' ?>>Não</option>
                </select>
                
                <label for="tipo_colaboracao">Tipo de Colaboração:</label>
                <select name="tipo_colaboracao">
                    <option value="todos">Todos</option>
                    <option value="denuncia" <?= $filters['tipo_colaboracao'] === 'denuncia' ? 'selected' : '' ?>>Denúncia</option>
                    <option value="elogio" <?= $filters['tipo_colaboracao'] === 'elogio' ? 'selected' : '' ?>>Elogio</option>
                    <option value="pedido" <?= $filters['tipo_colaboracao'] === 'pedido' ? 'selected' : '' ?>>Pedido</option>
                </select>
                
                <button type="submit">Filtrar</button>
            </form>
        </div>
    </div>

    <div class="container">
        <div class="table-container">
            <table class="colaboracoes-table" aria-label="Lista de colaborações">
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
            <div id="map" aria-label="Mapa de colaborações"></div>
        </div>
    </div>

    <!-- Scripts otimizados com defer e pré-carregamento -->
    <link rel="preload" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" as="style">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css">
    
    <script defer src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script defer src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <script defer src="scripts/admin.js"></script>
    
    <!-- Dados para o JavaScript -->
    <script>
        window.colaboracoesData = {
            center: [<?= $lat_media ?>, <?= $lng_media ?>],
            markers: <?= json_encode(array_filter($colaboracoes, function($c) { 
                return !empty($c['coordenadas']); 
            })) ?>
        };
    </script>
</body>
</html>