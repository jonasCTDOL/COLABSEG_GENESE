<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Iniciar a sessão antes de qualquer saída
session_start();

// Conectar ao banco de dados
$servername = "localhost";
$username = "ctdolc07_user_colabseg-v1"; // Substitua pelo seu nome de usuário
$password = "1@Sargento2024"; // Substitua pela sua senha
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
        header("Location: " . $_SERVER['PHP_SELF']); // Redireciona para a mesma página
        exit; // Para garantir que o script não continue executando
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

$query = "SELECT * FROM denuncias WHERE 1=1"; // Base da consulta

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
    <title>Consultar Denúncias</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        /* Estilos básicos */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 80%;
            max-width: 1000px;
            margin: 20px auto;
            background-color: #fff;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table, th, td {
            border: 1px solid #ccc;
            padding: 10px;
        }
        th {
            background-color: #f2f2f2;
        }
        #map {
            height: 400px;
            margin-top: 20px;
        }
        button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #45a049;
        }
        .alert {
            color: green;
            margin-bottom: 20px;
        }
        .aguardando {
            background-color: yellow;
        }
        .atendida {
            background-color: green;
            color: white;
        }
        .irrelevante {
            background-color: gray;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Consultar Denúncias</h1>

        <?php
        // Exibir mensagem de status, se existir
        if (isset($_SESSION['status_update_message'])) {
            echo "<div class='alert'>" . $_SESSION['status_update_message'] . "</div>";
            unset($_SESSION['status_update_message']);
        }
        ?>

        <form method="post">
            <label for="filter_date">Filtrar por data:</label>
            <input type="date" id="filter_date" name="filter_date" value="<?php echo $date_filter; ?>">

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
                        // Define a classe de estilo com base no status
                        $statusClass = '';
                        if ($row['status'] === 'Aguardando') {
                            $statusClass = 'aguardando';
                        } elseif ($row['status'] === 'Atendido') {
                            $statusClass = 'atendida';
                        } elseif ($row['status'] === 'Irrelevante') {
                            $statusClass = 'irrelevante';
                        }

                        echo "<tr class='$statusClass'>";
                        echo "<td>" . $row['id'] . "</td>";
                        echo "<td>" . $row['occurrence'] . "</td>";
                        echo "<td>" . $row['submission_date'] . "</td>";
                        echo "<td>" . $row['latitude'] . "</td>";
                        echo "<td>" . $row['longitude'] . "</td>";
                        echo "<td>" . $row['status'] . "</td>";
                        echo "<td>
                            <a href='consulta-boot.php?id=" . $row['id'] . "'>Ver Detalhes</a> | 
                            <a href='editar.php?id=" . $row['id'] . "'>Editar</a> | 
                            <form action='' method='post' style='display:inline;'>
                                <input type='hidden' name='id' value='" . $row['id'] . "'>
                                <select name='status'>
                                    <option value='Aguardando'" . ($row['status'] === 'Aguardando' ? ' selected' : '') . ">Aguardando</option>
                                    <option value='Atendido'" . ($row['status'] === 'Atendido' ? ' selected' : '') . ">Atendido</option>
                                    <option value='Irrelevante'" . ($row['status'] === 'Irrelevante' ? ' selected' : '') . ">Irrelevante</option>
                                </select>
                                <button type='submit' name='update_status'>Atualizar</button>
                            </form>
                        </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7'>Nenhum registro encontrado</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <div id="map"></div>
    </div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        var map = L.map('map').setView([-30.0346, -51.2177], 13); // Ponto inicial do mapa (Porto Alegre)

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // Adiciona marcadores com base nos dados do banco
        <?php
        $result->data_seek(0); // Retorna o ponteiro do resultado para o início
        while ($row = $result->fetch_assoc()) {
            $markerColor = '';
            if ($row['status'] === 'Aguardando') {
                $markerColor = 'yellow';
            } elseif ($row['status'] === 'Atendido') {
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
            }).addTo(map).bindPopup('Ocorrência: " . addslashes($row['occurrence']) . "');";
        }
        ?>
    </script>
</body>
</html>

<?php
$conn->close();
?>