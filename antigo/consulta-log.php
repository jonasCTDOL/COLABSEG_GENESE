<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar a sessão
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Conectar ao banco de dados
$servername = "localhost";
$username = "ctdolc07_user_colabseg-v1";
$password = "1@Sargento2024";
$dbname = "ctdolc07_colabseg-v1";

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Atualizar status
if (isset($_POST['update_status'])) {
    $status = $_POST['status'];
    $id = $_POST['id'];

    $update_query = "UPDATE denuncias SET status = '$status' WHERE id = $id";
    if ($conn->query($update_query) === TRUE) {
        $_SESSION['status_update_message'] = "Status atualizado com sucesso!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        echo "Erro ao atualizar status: " . $conn->error;
    }
}

// Filtrar registros por data e status
$date_filter = '';
$status_filter = '';
if (isset($_POST['filter_date'])) {
    $date_filter = $_POST['filter_date'];
}
if (isset($_POST['status_filter'])) {
    $status_filter = $_POST['status_filter'];
}

$query = "SELECT * FROM denuncias WHERE 1=1";
if (!empty($date_filter)) {
    $query .= " AND DATE(submission_date) = '$date_filter'";
}
if (!empty($status_filter)) {
    $query .= " AND status = '$status_filter'";
}

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultar Denúncias - ColabSeg</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        body {
            background-color: #343a40;
            color: white;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #ffffff;
        }
        h1 {
            text-align: center;
        }
        .alert {
            color: green;
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background-color: #495057;
            color: white;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ffffff;
        }
        th {
            background-color: #212529;
        }
        .aguardando {
            background-color: yellow;
            color: black;
        }
        .atendida {
            background-color: green;
            color: white;
        }
        .irrelevante {
            background-color: gray;
            color: white;
        }
        #map {
            height: 400px;
            margin: 20px auto;
            width: 80%;
        }
        .logout {
            background-color: transparent;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <header>
        <div>Bem-vindo, <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : "Usuário"; ?></div>
        <form action="logout.php" method="post">
            <button type="submit" class="logout">Logout</button>
        </form>
    </header>

    <h1>Consultar Denúncias</h1>

    <?php
    if (isset($_SESSION['status_update_message'])) {
        echo "<div class='alert'>" . $_SESSION['status_update_message'] . "</div>";
        unset($_SESSION['status_update_message']);
    }
    ?>

    <form method="post" style="text-align: center; margin-bottom: 20px;">
        <label for="filter_date">Filtrar por data:</label>
        <input type="date" id="filter_date" name="filter_date" value="<?php echo htmlspecialchars($date_filter); ?>" required>
        
        <label for="status_filter">Filtrar por status:</label>
        <select name="status_filter" id="status_filter">
            <option value="">Todos</option>
            <option value="Aguardando" <?php echo ($status_filter === 'Aguardando') ? 'selected' : ''; ?>>Aguardando</option>
            <option value="Atendido" <?php echo ($status_filter === 'Atendido') ? 'selected' : ''; ?>>Atendido</option>
            <option value="Irrelevante" <?php echo ($status_filter === 'Irrelevante') ? 'selected' : ''; ?>>Irrelevante</option>
        </select>

        <button type="submit">Filtrar</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Ocorrência</th>
                <th>Data de Submissão</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $statusClass = '';
                    if ($row['status'] === 'Aguardando') {
                        $statusClass = 'aguardando';
                    } elseif ($row['status'] === 'Atendido') {
                        $statusClass = 'atendida';
                    } elseif ($row['status'] === 'Irrelevante') {
                        $statusClass = 'irrelevante';
                    }

                    echo "<tr class='$statusClass'>";
                    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['occurrence']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['submission_date']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['latitude']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['longitude']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                    echo "<td>
                            <a href='detalhes-obs2.php?id=" . $row['id'] . "' style='color: white;'>Ver Detalhes</a>
                          </td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='7'>Nenhuma denúncia encontrada.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        // Centraliza o mapa no Rio Grande do Sul
        var map = L.map('map').setView([-30.0172, -51.2287], 7);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
        }).addTo(map);

        <?php
        // Voltar o ponteiro do resultado para o início
        $result->data_seek(0);
        
        while ($row = $result->fetch_assoc()) {
            $markerColor = 'yellow'; // Cor padrão
            if ($row['status'] === 'Atendido') {
                $markerColor = 'green';
            } elseif ($row['status'] === 'Irrelevante') {
                $markerColor = 'gray';
            }
            echo "L.marker([" . $row['latitude'] . ", " . $row['longitude'] . "], {
                icon: L.divIcon({
                    className: 'custom-marker',
                    html: '<div style=\"background-color: $markerColor; border-radius: 50%; width: 20px; height: 20px;\"></div>',
                    iconSize: [20, 20]
                })
            }).addTo(map);";
        } ?>
    </script>
</body>
</html>

<?php $conn->close(); ?>
