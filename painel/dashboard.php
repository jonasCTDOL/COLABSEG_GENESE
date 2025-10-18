<?php
session_start();
require 'conexao.php'; // Arquivo com a conexão PDO

// Verifica se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Consulta os dados do banco de dados
$stmt = $pdo->prepare("SELECT * FROM sua_tabela"); // Substitua "sua_tabela" pelo nome da tabela
$stmt->execute();
$dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Registra a ação de visualização do painel na auditoria
registrarAuditoria($pdo, $_SESSION['user_id'], $_SESSION['username'], 'Acesso ao painel de dados');
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Dados</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="dashboard-container">
        <h1>Bem-vindo, <?php echo $_SESSION['username']; ?>!</h1>
        <a href="logout.php" class="logout-btn">Sair</a>

        <h2>Dados do Banco de Dados</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Email</th>
                    <!-- Adicione mais colunas conforme necessário -->
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dados as $row): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['nome']; ?></td>
                        <td><?php echo $row['email']; ?></td>
                        <!-- Adicione mais colunas conforme necessário -->
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>