<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configurações do banco de dados
$host = 'localhost';
$user = 'ctdolc07_user_colabsegv3';
$pass = '1@Sargento2024';
$db = 'ctdolc07_colabsegv3';

$conn = new mysqli($host, $user, $pass, $db);

// Verifique a conexão
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

// Consulta para buscar os dados da tabela
$sql = "SELECT * FROM colaboracoes";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    // Início do contêiner principal
    echo "<div style='font-family: Arial, sans-serif; padding: 20px;'>";

    // Inicialize um array para armazenar os dados do mapa
    $mapData = [];

    // Exibir cada registro encontrado
    while ($row = $result->fetch_assoc()) {
        echo "<div style='border: 1px solid #ccc; padding: 20px; margin-bottom: 20px;'>";

        // Exibindo todos os campos do registro
        echo "<h2>Colaboração #{$row['id']}</h2>";
        echo "<p><strong>Nome:</strong> " . htmlspecialchars($row['nome']) . "</p>";
        echo "<p><strong>Telefone:</strong> " . htmlspecialchars($row['telefone']) . "</p>";
        echo "<p><strong>Email:</strong> " . htmlspecialchars($row['email']) . "</p>";
        echo "<p><strong>Tipo de Colaboração:</strong> " . htmlspecialchars($row['tipo_colaboracao']) . "</p>";
        echo "<p><strong>Rua:</strong> " . htmlspecialchars($row['rua']) . "</p>";
        echo "<p><strong>Número:</strong> " . htmlspecialchars($row['numero']) . "</p>";
        echo "<p><strong>Bairro:</strong> " . htmlspecialchars($row['bairro']) . "</p>";
        echo "<p><strong>Cidade:</strong> " . htmlspecialchars($row['cidade']) . "</p>";
        echo "<p><strong>Estado:</strong> " . htmlspecialchars($row['estado']) . "</p>";
        echo "<p><strong>Ponto de Referência:</strong> " . htmlspecialchars($row['ponto_referencia']) . "</p>";
        echo "<p><strong>Descrição:</strong> " . htmlspecialchars($row['descricao']) . "</p>";
        echo "<p><strong>Termo de Aceite:</strong> " . ($row['termo_aceite'] ? 'Sim' : 'Não') . "</p>";
        echo "<p><strong>Anonimato:</strong> " . htmlspecialchars($row['anonimato']) . "</p>";
        echo "<p><strong>IP:</strong> " . htmlspecialchars($row['ip_address']) . "</p>";

        // Mostrar o mapa com base nas coordenadas (usando OpenStreetMap e Leaflet)
        if (!empty($row['coordenadas'])) {
            list($latitude, $longitude) = explode(',', $row['coordenadas']);
            $latitude = trim($latitude);
            $longitude = trim($longitude);

            // Armazena as coordenadas e descrição do mapa
            $mapData[] = [
                'id' => $row['id'],
                'latitude' => $latitude,
                'longitude' => $longitude,
                'descricao' => htmlspecialchars($row['descricao'])
            ];

            // Cria um contêiner para o mapa
            echo "<div id='map{$row['id']}' style='height: 400px; width: 100%; margin-top: 10px;'></div>";
        }

        // Exibir anexos, se houver
        $files = json_decode($row['files']);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "<p><strong>Erro ao decodificar anexos:</strong> " . json_last_error_msg() . "</p>";
        } elseif (!empty($files)) {
            echo "<p><strong>Anexos:</strong></p><ul>";
            foreach ($files as $file) {
                $file = htmlspecialchars($file);
                if (file_exists($file)) {
                    echo "<li><a href='$file' target='_blank'>" . basename($file) . "</a></li>";
                } else {
                    echo "<li><strong>Arquivo não encontrado:</strong> " . basename($file) . "</li>";
                }
            }
            echo "</ul>";
        } else {
            echo "<p><strong>Sem anexos</strong></p>";
        }

        echo "</div>"; // Fim do contêiner de cada colaboração
    }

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

<script>
// Dados do mapa em JavaScript para todos os registros
const mapData = <?php echo json_encode($mapData); ?>;

// Função para inicializar mapas
function initializeMaps() {
    mapData.forEach(data => {
        // Inicializa o mapa para cada colaboração
        const map = L.map(`map${data.id}`).setView([data.latitude, data.longitude], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(map);
        L.marker([data.latitude, data.longitude]).addTo(map)
            .bindPopup(`<strong>Localização</strong><br />${data.descricao}`)
            .openPopup();
    });
}

// Aguarda o carregamento completo do documento para inicializar os mapas
document.addEventListener("DOMContentLoaded", initializeMaps);
</script>
