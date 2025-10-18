<?php
// Teste de conexão ao banco de dados

try {
    // Cria uma nova conexão PDO
    $pdo = new PDO("mysql:host=localhost;dbname=ctdolc07_colabsegv3;charset=utf8mb4", 'ctdolc07_user_colabsegv3', '1@Sargento2024');
    
    // Configura o PDO para lançar exceções em caso de erro
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Se a conexão for bem-sucedida, exibe a mensagem abaixo
    echo "Conexão bem-sucedida como ctdolc07_user_colabsegv3!";
    
} catch (PDOException $e) {
    // Exibe uma mensagem de erro se a conexão falhar
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}
?>
