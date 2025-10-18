<?php
// Ativar a exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Configurações de conexão com o banco de dados
$servername = "localhost";
$username = "ctdolc07"; // Ajuste se necessário
$password = "1@Sargento2024"; // Ajuste se necessário
$dbname = "ctdolc07_colabseg-v1"; // Ajuste se necessário

// Conecta ao banco de dados
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica conexão
if ($conn->connect_error) {
    die("Falha de conexão: " . $conn->connect_error);
}

// Função de login
function login($conn) {
    if (isset($_POST['login'])) {
        $username = $conn->real_escape_string($_POST['username']);
        $password = $_POST['password'];

        // Consulta segura para evitar SQL injection
        $query = "SELECT * FROM login_user WHERE username=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = $username;
                header("Location: index.php?action=dashboard");
                exit;
            } else {
                echo "Login falhou. Verifique suas credenciais.";
            }
        } else {
            echo "Login falhou. Verifique suas credenciais.";
        }
    }
}

// Função de logout
function logout() {
    session_destroy();
    header("Location: index.php?action=login");
    exit;
}

// Função de novo usuário
function novoUsuario($conn) {
    if (isset($_POST['novo_usuario'])) {
        $username = $conn->real_escape_string($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $query = "INSERT INTO login_user (username, password) VALUES (?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ss', $username, $password);

        if ($stmt->execute()) {
            echo "Usuário cadastrado com sucesso!";
        } else {
            echo "Erro ao cadastrar usuário: " . $conn->error;
        }
    }
}

// Função de dashboard
function dashboard() {
    echo "<h2>Bem-vindo ao Dashboard!</h2>";
    echo "<p><a href='index.php?action=consultar'>Consultar Denúncias</a></p>";
    echo "<p><a href='index.php?action=novo_usuario'>Cadastrar Novo Usuário</a></p>";
    echo "<p><a href='index.php?action=logout'>Sair</a></p>";
}

// Roteamento de ações
$action = isset($_GET['action']) ? $_GET['action'] : 'login';
switch ($action) {
    case 'login':
        login($conn);
        echo "<h2>Login</h2>";
        echo "<form method='POST'>
                <input type='text' name='username' placeholder='Nome de usuário' required>
                <input type='password' name='password' placeholder='Senha' required>
                <button type='submit' name='login'>Entrar</button>
              </form>";
        break;
    case 'logout':
        logout();
        break;
    case 'novo_usuario':
        novoUsuario($conn);
        echo "<h2>Cadastrar Novo Usuário</h2>";
        echo "<form method='POST'>
                <input type='text' name='username' placeholder='Nome de usuário' required>
                <input type='password' name='password' placeholder='Senha' required>
                <button type='submit' name='novo_usuario'>Cadastrar</button>
              </form>";
        break;
    case 'dashboard':
        if (!isset($_SESSION['user'])) {
            header("Location: index.php?action=login");
            exit;
        }
        dashboard();
        break;
    default:
        header("Location: index.php?action=login");
        exit;
}

// Fecha a conexão
$conn->close();
?>
