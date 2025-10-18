<?php
// Habilitar exibição de erros para depuração
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configurações do banco de dados
$host = 'localhost';
$user = 'ctdolc07_user_colabsegv3';
$pass = '1@Sargento2024';
$db = 'ctdolc07_colabsegv3';

// Criação da conexão
$conn = new mysqli($host, $user, $pass, $db);

// Verifique a conexão
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

// Consulta para buscar os dados da tabela
$sql = "SELECT * FROM colaboracoes";
$result = $conn->query($sql);

$mapData = []; // Inicialize um array para armazenar os dados do mapa

if ($result->num_rows > 0) {
    echo "<div style='font-family: Arial, sans-serif; padding: 20px;'>";

    // Início da tabela
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Telefone</th>
            <th>Email</th>
            <th>Tipo de Colaboração</th>
            <th>Rua</th>
            <th>Número</th>
            <th>Bairro</th>
            <th>Cidade</th>
            <th>Estado</th>
            <th>Ponto de Referência</th>
            <th>Descrição</th>
            <th>Termo de Aceite</th>
            <th>Anonimato</th>
            <th>IP</th>
            <th>Anexos</th>
          </tr>";

    // Exibir cada registro encontrado
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['nome']) . "</td>";
        echo "<td>" . htmlspecialchars($row['telefone']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['tipo_colaboracao']) . "</td>";
        echo "<td>" . htmlspecialchars($row['rua']) . "</td>";
        echo "<td>" . htmlspecialchars($row['numero']) . "</td>";
        echo "<td>" . htmlspecialchars($row['bairro']) . "</td>";
        echo "<td>" . htmlspecialchars($row['cidade']) . "</td>";
        echo "<td>" . htmlspecialchars($row['estado']) . "</td>";
        echo "<td>" . htmlspecialchars($row['ponto_referencia']) . "</td>";
        echo "<td>" . htmlspecialchars($row['descricao']) . "</td>";
        echo "<td>" . ($row['termo_aceite'] ? 'Sim' : 'Não') . "</td>";
        echo "<td>" . htmlspecialchars($row['anonimato']) . "</td>";
        echo "<td>" . htmlspecialchars($row['ip_address']) . "</td>";

        // Exibir anexos, se houver
        $files = json_decode($row['files']);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "<td><strong>Erro ao decodificar anexos:</strong> " . json_last_error_msg() . "</td>";
        } elseif (!empty($files)) {
            echo "<td><ul>";
            foreach ($files as $file) {
                $file = htmlspecialchars($file);
                if (file_exists($file)) {
                    echo "<li><a href='$file' target='_blank'>" . basename($file) . "</a></li>";
                } else {
                    echo "<li><strong>Arquivo não encontrado:</strong> " . basename($file) . "</li>";
                }
            }
            echo "</ul></td>";
        } else {
            echo "<td><strong>Sem anexos</strong></td>";
        }

        echo "</tr>";

        // Armazena as coordenadas e descrição do mapa
        if (!empty($row['coordenadas'])) {
            list($latitude, $longitude) = explode(',', $row['coordenadas']);
            $latitude = trim($latitude);
            $longitude = trim($longitude);

            // Adiciona dados ao array do mapa
            $mapData[] = [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'descricao' => htmlspecialchars($row['descricao'])
            ];
        }
    }

    echo "</table>"; // Fim da tabela
    echo "</div>"; // Fim do contêiner principal
} else {
    echo "Nenhuma colaboração encontrada.";
}

// Fechar a conexão
$conn->close();
?>

<!-- Inclui a biblioteca Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

<div id="map" style="height: 400px; width: 100%; margin-top: 20px;"></div>

<script>
// Dados do mapa em JavaScript para todos os registros
const mapData = <?php echo json_encode($mapData); ?>;

// Função para inicializar o mapa
function initializeMap() {
    const map = L.map('map').setView([mapData[0]?.latitude || 0, mapData[0]?.longitude || 0], 13); // Centraliza no primeiro ponto ou na posição (0,0)
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    mapData.forEach(data => {
        L.marker([data.latitude, data.longitude]).addTo(map)
            .bindPopup(`<strong>Localização</strong><br />${data.descricao}`)
            .openPopup();
    });
}

// Aguarda o carregamento completo do documento para inicializar o mapa
document.addEventListener("DOMContentLoaded", initializeMap);
</script>
