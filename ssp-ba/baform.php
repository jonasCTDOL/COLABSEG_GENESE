<?php
/**
 * ARQUIVO: baform.php
 * Interface do Formulário. Exibe o formulário e a mensagem de retorno
 * após o processamento em processa_form.php.
 */

$titulo = "FORMULÁRIO DE MANIFESTAÇÃO - OUVIDORIA";
$mensagem_usuario = '';

// Lógica para ler o status e a mensagem após o redirecionamento
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $status = $_GET['status'];
    $mensagem = htmlspecialchars($_GET['msg']);
    $nro = isset($_GET['nro']) ? htmlspecialchars($_GET['nro']) : '';

    if ($status === 'sucesso') {
        $mensagem_usuario = "<p style='color: green; font-weight: bold;'>$mensagem Processo: $nro</p>";
    } else {
        $mensagem_usuario = "<p style='color: red; font-weight: bold;'>$mensagem</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; background-color: #f4f7f6; }
        h1 { color: #333; }
        .campo { margin-bottom: 20px; border: 1px solid #ddd; padding: 15px; border-radius: 5px; background-color: #fff; }
        .campo label { font-weight: bold; display: block; margin-bottom: 8px; color: #004080; }
        .opcoes div { margin: 8px 0; }
        input[type="text"], input[type="email"], textarea { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button[type="submit"] { padding: 12px 25px; background-color: #004080; color: white; border: none; cursor: pointer; border-radius: 4px; font-size: 16px; }
        button[type="submit"]:hover { background-color: #0059b3; }
    </style>
</head>
<body>

    <h1><?php echo $titulo; ?></h1>
    
    <?php if (!empty($mensagem_usuario)) echo $mensagem_usuario; ?>

    <form method="POST" action="processa_form.php">

        <div class="campo">
            <label for="processo_nro">Nº do Processo (Obrigatório):</label>
            <input type="text" id="processo_nro" name="processo_nro" placeholder="Ex: 020.16174.2025.0016082-44" required>
        </div>
        
        <div class="campo">
            <label>1. CANAL DE RECEBIMENTO:</label>
            <div class="opcoes">
                <?php
                $canais = ['Telefone', 'E-mail', 'Presencial', 'Site SSP', 'TAG – Para Providências', 'TAG – Para conhecer/ encaminhado para:', 'INSTAGRAM', 'OUVIDORIA ITINERANTE'];
                foreach ($canais as $canal) {
                    echo '<div><input type="checkbox" name="canal_recebimento[]" value="' . $canal . '"> ' . $canal . '</div>';
                }
                ?>
            </div>
        </div>

        <div class="campo">
            <label>2. DADOS DO SOLICITANTE (Preencha se não for Anônimo):</label>
            <input type="text" name="solicitante_nome" placeholder="Nome do Solicitante" style="width: 100%; margin-bottom: 10px;">
            <textarea name="solicitante_endereco" rows="2" placeholder="Endereço Completo" style="width: 100%; margin-bottom: 10px;"></textarea>
            <input type="text" name="solicitante_contato" placeholder="Telefone e/ou Email" style="width: 100%;">
        </div>

        <div class="campo">
            <label for="local_fato">3. LOCAL DO FATO:</label>
            <textarea id="local_fato" name="local_fato" rows="3" style="width: 100%;"></textarea>
        </div>

        <div class="campo">
            <label>4. ESPÉCIE (Classificação da Manifestação):</label>
            <div class="opcoes">
                <?php
                $especies = ['Sugestão', 'Elogio', 'Solicitação', 'Denúncia', 'Reclamação', 'Pedido de Acesso à Informação'];
                foreach ($especies as $especie) {
                    echo '<div><input type="radio" name="especie" value="' . $especie . '" required> ' . $especie . '</div>';
                }
                ?>
            </div>
        </div>

        <div class="campo">
            <label>6. TIPO DE MANIFESTANTE:</label>
            <div class="opcoes">
                <?php
                $manifestantes = ['Anônimo', 'Popular', 'Pessoa Jurídica', 'Policial Militar', 'Bombeiro Militar', 'Policial Civil', 'Servidor do DPT', 'Sigiloso', 'Servidor Público de outras Secretarias', 'Polícia Federal', 'OUTROS'];
                foreach ($manifestantes as $tipo) {
                    $checked = ($tipo == 'Anônimo') ? 'checked' : '';
                    echo '<div><input type="radio" name="tipo_manifestante" value="' . $tipo . '" ' . $checked . ' required> ' . $tipo . '</div>';
                }
                ?>
                <label for="tipo_manifestante_outros">Se OUTROS, especificar:</label>
                <input type="text" id="tipo_manifestante_outros" name="tipo_manifestante_outros" style="width: 100%;">
            </div>
        </div>

        <div class="campo">
            <label>7. ENCAMINHE-SE PARA:</label>
            <div class="opcoes">
                <?php
                $encaminhamentos = ['CIENTE dos encaminhamentos firmados pela OGE', 'PMBA', 'PCBA', 'CBMBA', 'DPT', 'SSP - COGER (para conhecimento)', 'SSP - COGER (para providências)', 'SSP - SGTO', 'SSP – SI (para conhecimento)', 'SSP - SIAP', 'SSP - DG', 'SSP – SPREV', 'SSP – STELECOM', 'SSP – GAB. SECRETÁRIO', 'OUTROS. (Especificar)'];
                foreach ($encaminhamentos as $destino) {
                    echo '<div><input type="checkbox" name="encaminhamento[]" value="' . $destino . '"> ' . $destino . '</div>';
                }
                ?>
            </div>
        </div>

        <div class="campo">
            <label>8. RETORNAR PARA:</label>
            <div class="opcoes">
                <div><input type="radio" name="retornar_para" value="OGE (Não trata de matéria da segurança pública)"> OGE (Por não tratar de matéria da segurança pública)</div>
                <div><input type="radio" name="retornar_para" value="OUTRAS_SITUACOES"> OUTRAS SITUAÇÕES (Especificar o motivo abaixo)</div>
                <textarea name="retornar_motivo" rows="2" placeholder="Motivo para retorno" style="width: 100%; margin-top: 10px;"></textarea>
            </div>
        </div>

        <div class="campo">
            <label for="observacoes">9. OBSERVAÇÕES/COMPLEMENTAÇÃO:</label>
            <textarea id="observacoes" name="observacoes" rows="5" style="width: 100%;"></textarea>
        </div>

        <button type="submit">Registrar Manifestação</button>
    </form>

</body>
</html>