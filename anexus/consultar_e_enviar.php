<?php
// Configuração do banco de dados
$host = 'localhost';
$dbname = 'ctdolc07_colabseg-v2';
$username = 'ctdolc07_colabsegv2';
$password = '1@Sargento2024';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Consulta os registros na tabela anexos_teste
    $stmt = $pdo->query("SELECT id, timestamp, anexo FROM anexos_teste");
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Erro na conexão com o banco de dados: " . $e->getMessage();
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Consulta e Envio de Anexos por E-mail</title>
</head>
<body>
    <h2>Consulta de Anexos</h2>
    <form action="enviar_selecionados.php" method="post">
        <table border="1">
            <thead>
                <tr>
                    <th>Selecionar</th>
                    <th>ID</th>
                    <th>Timestamp</th>
                    <th>Anexo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registros as $registro): ?>
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="<?= $registro['id'] ?>"></td>
                        <td><?= htmlspecialchars($registro['id']) ?></td>
                        <td><?= htmlspecialchars($registro['timestamp']) ?></td>
                        <td><?= htmlspecialchars(basename($registro['anexo'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <br>
        <label for="email">E-mail Destinatário:</label>
        <input type="email" name="email" required>
        <button type="submit">Enviar Selecionados</button>
    </form>
</body>
</html>
