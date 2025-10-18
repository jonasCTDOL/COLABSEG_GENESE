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

// Verificar se o ID foi passado via GET
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = intval($_GET['id']); // Converter o valor para um inteiro para evitar SQL Injection
    $query = "SELECT * FROM denuncias WHERE id = $id";
    $result = $conn->query($query);

    // Verificar se a consulta retornou algum resultado
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
    } else {
        die("Nenhuma denúncia encontrada com o ID fornecido.");
    }
} else {
    die("ID da denúncia não fornecido.");
}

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
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card">
        <div class="card-header">
            <h1>Detalhes da Denúncia</h1>
        </div>
        <div class="card-body">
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
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h3>Editar Observações</h3>
        </div>
        <div class="card-body">
            <form method="post" action="">
                <div class="form-group">
                    <textarea name="observacoes" class="form-control" rows="5"><?php echo $row['observacoes']; ?></textarea>
                </div>
                <button type="submit" name="atualizar_observacoes" class="btn btn-primary">Atualizar Observações</button>
            </form>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h3>Enviar Denúncia por E-mail</h3>
        </div>
        <div class="card-body">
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
                <div class="form-group">
                    <label for="email">E-mail para enviar:</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-success">Enviar</button>
            </form>
        </div>
    </div>

    <div class="mt-4">
        <a href="consultar.php" class="btn btn-secondary">Voltar</a>
    </div>
</div>

<!-- Bootstrap JS e dependências -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>

<?php
$conn->close();
?>
