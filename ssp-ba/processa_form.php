<?php
/**
 * ARQUIVO: processa_form.php
 * Processa a submissão do formulário, conecta ao BD e insere os dados.
 * ATENÇÃO: As credenciais estão INCLUÍDAS AQUI para FINS DE TESTE.
 */

// =================================================================
// 1. CONFIGURAÇÕES DE CONEXÃO COM O BANCO DE DADOS (PARA TESTE!)
// -----------------------------------------------------------------
// !!! SUBSTITUA COM SEUS DADOS REAIS ABAIXO !!!
// =================================================================
define('DB_SERVIDOR', 'localhost'); 
define('DB_USUARIO', 'ctdolc07_user_colabsegv3'); 
define('DB_SENHA', '1@Sargento2024'); // <-- Senha que funcionou no teste!
define('DB_NOME', 'ctdolc07_colabsegv3');
// =================================================================

// Inicializa as variáveis de resposta
$sucesso = false;
$mensagem = "Erro desconhecido ao processar a manifestação.";
$processo_nro_final = '';

// Verifica se a requisição é POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 2. CONEXÃO COM O BANCO DE DADOS
    $conn = new mysqli(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_NOME);

    if ($conn->connect_error) {
        $mensagem = "Falha na conexão com o banco de dados. Erro: " . $conn->connect_error;
    } else {

        // 3. COLETA E PREPARAÇÃO DOS DADOS (Usando sintaxe compatível: isset)
        $processo_nro = isset($_POST['processo_nro']) ? $_POST['processo_nro'] : '';
        $solicitante_nome = isset($_POST['solicitante_nome']) ? $_POST['solicitante_nome'] : '';
        $solicitante_endereco = isset($_POST['solicitante_endereco']) ? $_POST['solicitante_endereco'] : '';
        $solicitante_contato = isset($_POST['solicitante_contato']) ? $_POST['solicitante_contato'] : '';
        $local_fato = isset($_POST['local_fato']) ? $_POST['local_fato'] : '';
        $especie = isset($_POST['especie']) ? $_POST['especie'] : '';
        $tipo_manifestante = isset($_POST['tipo_manifestante']) ? $_POST['tipo_manifestante'] : 'Anônimo';
        $tipo_manifestante_outros = isset($_POST['tipo_manifestante_outros']) ? $_POST['tipo_manifestante_outros'] : '';
        $retornar_para = isset($_POST['retornar_para']) ? $_POST['retornar_para'] : '';
        $retornar_motivo = isset($_POST['retornar_motivo']) ? $_POST['retornar_motivo'] : '';
        $observacoes = isset($_POST['observacoes']) ? $_POST['observacoes'] : '';
        
        // Checkboxes
        $canal_recebimento = isset($_POST['canal_recebimento']) ? implode(', ', $_POST['canal_recebimento']) : '';
        $encaminhamento = isset($_POST['encaminhamento']) ? implode(', ', $_POST['encaminhamento']) : '';

        // 4. INSERÇÃO SEGURA (Prepared Statement)
        $sql = "INSERT INTO ouvidoria_manifestacoes (
                    processo_nro, canal_recebimento, solicitante_nome, solicitante_endereco,
                    solicitante_contato, tipo_manifestante, tipo_manifestante_outros, local_fato,
                    especie, encaminhamento, retornar_para, retornar_motivo, observacoes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param(
                "sssssssssssss",
                $processo_nro, $canal_recebimento, $solicitante_nome, $solicitante_endereco,
                $solicitante_contato, $tipo_manifestante, $tipo_manifestante_outros, $local_fato,
                $especie, $encaminhamento, $retornar_para, $retornar_motivo, $observacoes
            );

            if ($stmt->execute()) {
                $sucesso = true;
                $processo_nro_final = $processo_nro;
                $mensagem = "Manifestação registrada com sucesso!";
            } else {
                $mensagem = "Erro ao executar a inserção: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $mensagem = "Erro ao preparar a consulta SQL: " . $conn->error;
        }

        $conn->close();
    }
}

// 5. REDIRECIONAMENTO DE VOLTA PARA O FORMULÁRIO COM O RESULTADO
$status = $sucesso ? 'sucesso' : 'erro';
$redirect_url = "baform.php?status=" . $status . 
                "&msg=" . urlencode($mensagem) . 
                "&nro=" . urlencode($processo_nro_final);

header("Location: " . $redirect_url);
exit();