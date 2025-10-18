<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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

// Filtrar registros por data
$date_filter = '';
if (isset($_POST['filter_date'])) {
    $date_filter = $_POST['filter_date'];
    $query = "SELECT * FROM denuncias WHERE DATE(submission_date) = '$date_filter'";
} else {
    $query = "SELECT * FROM denuncias";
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
    </style>
</head>
<body>
    <div class="container">
        <h1>Consultar Denúncias</h1>

        <form method="post">
            <label for="filter_date">Filtrar por data:</label>
            <input type="date" id="filter_date" name="filter_date" value="<?php echo $date_filter; ?>">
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
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row['id'] . "</td>";
                        echo "<td>" . $row['occurrence'] . "</td>";
                        echo "<td>" . $row['submission_date'] . "</td>";
                        echo "<td>" . $row['latitude'] . "</td>";
                        echo "<td>" . $row['longitude'] . "</td>";
                        echo "<td>
                            <a href='detalhes.php?id=" . $row['id'] . "'>Ver Detalhes</a> | 
                            <a href='editar.php?id=" . $row['id'] . "'>Editar</a>
                        </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>Nenhum registro encontrado</td></tr>";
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
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Adiciona marcadores com base nos dados do banco
        <?php
        $result->data_seek(0); // Retorna o ponteiro do resultado para o início
        while ($row = $result->fetch_assoc()) {
            echo "L.marker([" . $row['latitude'] . ", " . $row['longitude'] . "]).addTo(map).bindPopup('Ocorrência: " . addslashes($row['occurrence']) . "');";
        }
        ?>
    </script>
</body>
</html>

<?php
$conn->close();
?>
