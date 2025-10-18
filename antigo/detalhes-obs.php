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

// Obter o ID da denúncia a ser visualizada
$id = $_GET['id'];
$query = "SELECT * FROM denuncias WHERE id = $id";
$result = $conn->query($query);
$row = $result->fetch_assoc();

// Verificar se o formulário de atualização de observações foi enviado
if (isset($_POST['atualizar_observacoes'])) {
    $nova_observacao = $conn->real_escape_string($_POST['observacoes']);
    $update_query = "UPDATE denuncias SET observacoes = '$nova_observacao' WHERE id = $id";
    
    if ($conn->query($update_query) === TRUE) {
        echo "Observações atualizadas com sucesso.";
        // Atualizar o valor da variável para exibir as novas observações
        $row['observacoes'] = $nova_observacao;
    } else {
        echo "Erro ao atualizar observações: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Denúncia</title>
</head>
<body>
    <h1>Detalhes da Denúncia</h1>

    <p><strong>ID:</strong> <?php echo $row['id']; ?></p>
    <p><strong>Ocorrência:</strong> <?php echo $row['occurrence']; ?></p>
    <p><strong>Data de Submissão:</strong> <?php echo $row['submission_date']; ?></p>
    <p><strong>Latitude:</strong> <?php echo $row['latitude']; ?></p>
    <p><strong>Longitude:</strong> <?php echo $row['longitude']; ?></p>
    <p><strong>CEP:</strong> <?php echo $row['cep']; ?></p>
    <p><strong>Endereço:</strong> <?php echo $row['address'] . ', ' . $row['number'] . ' ' . $row['complement']; ?></p>
    <p><strong>Suspeito:</strong> <?php echo $row['suspect']; ?></p>
    <p><strong>Observações:</strong> <?php echo $row['observacoes']; ?></p>

    <h3>Anexos:</h3>
    <?php
    if (!empty($row['files'])) {
        $files = explode(',', $row['files']); // Supondo que os arquivos estão separados por vírgula
        foreach ($files as $file) {
            echo "<a href='$file' target='_blank'>$file</a><br>";
        }
    } else {
        echo "Nenhum anexo encontrado.";
    }
    ?>

    <h3>Editar Observações</h3>
    <form method="post" action="">
        <textarea name="observacoes" rows="5" cols="50"><?php echo $row['observacoes']; ?></textarea><br>
        <button type="submit" name="atualizar_observacoes">Atualizar Observações</button>
    </form>

    <h3>Enviar Denúncia por E-mail</h3>
    <form method="post" action="enviar_email.php">
        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
        <input type="hidden" name="occurrence" value="<?php echo $row['occurrence']; ?>">
        <input type="hidden" name="submission_date" value="<?php echo $row['submission_date']; ?>">
        <input type="hidden" name="latitude" value="<?php echo $row['latitude']; ?>">
        <input type="hidden" name="longitude" value="<?php echo $row['longitude']; ?>">
        <input type="hidden" name="cep" value="<?php echo $row['cep']; ?>">
        <input type="hidden" name="address" value="<?php echo $row['address']; ?>">
        <input type="hidden" name="number" value="<?php echo $row['number']; ?>">
        <input type="hidden" name="complement" value="<?php echo $row['complement']; ?>">
        <input type="hidden" name="suspect" value="<?php echo $row['suspect']; ?>">
        <input type="hidden" name="files" value="<?php echo $row['files']; ?>">
        <label for="email">E-mail para enviar:</label>
        <input type="email" id="email" name="email" required>
        <button type="submit">Enviar</button>
    </form>

    <a href="consultar.php">Voltar</a>
</body>
</html>

<?php
$conn->close();
?>
