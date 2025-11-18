<?php
// Script para enviar não conformidades por email

require_once 'config.php';

$sucesso = false;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_email'])) {
    try {
        $db = conectarBanco();
        
        $id_nc = intval($_POST['id_nc']);
        $email_destinatario = filter_var(trim($_POST['email_destinatario']), FILTER_VALIDATE_EMAIL);
        
        if (!$email_destinatario) {
            throw new Exception("Email inválido");
        }
        
        // Buscar dados da NC
        $stmt = $db->prepare("SELECT nc.*, cr.categoria 
                             FROM nao_conformidades nc
                             JOIN checklist_riscos cr ON nc.id_item = cr.id
                             WHERE nc.id = ?");
        $stmt->execute([$id_nc]);
        $nc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$nc) {
            throw new Exception("Não conformidade não encontrada");
        }
        
        // Montar corpo do email
        $corpo = "<!DOCTYPE html>
<html lang='pt-BR'>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #e74c3c; color: white; padding: 20px; text-align: center; }
        .content { background-color: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
        .info-box { background-color: white; padding: 15px; margin: 10px 0; border-left: 4px solid #3498db; }
        .label { font-weight: bold; color: #2c3e50; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-alta { background-color: #fee; color: #c33; border: 1px solid #e74c3c; }
        .badge-media { background-color: #fff3cd; color: #856404; border: 1px solid #f39c12; }
        .badge-baixa { background-color: #d4edda; color: #155724; border: 1px solid #27ae60; }
        .footer { text-align: center; margin-top: 20px; color: #7f8c8d; font-size: 12px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>⚠️ Não Conformidade Identificada</h1>
        </div>
        <div class='content'>
            <h2>Detalhes da Não Conformidade</h2>
            
            <div class='info-box'>
                <span class='label'>ID:</span> #" . htmlspecialchars($nc['id']) . "<br>
                <span class='label'>Categoria:</span> " . htmlspecialchars($nc['categoria']) . "<br>
                <span class='label'>Status:</span> " . htmlspecialchars($nc['status']) . "<br>
                <span class='label'>Data de Abertura:</span> " . date('d/m/Y H:i', strtotime($nc['data_abertura'])) . "
            </div>
            
            <div class='info-box'>
                <span class='label'>Descrição:</span><br>
                " . nl2br(htmlspecialchars($nc['descricao'])) . "
            </div>";
        
        if (!empty($nc['evidencia'])) {
            $corpo .= "
            <div class='info-box'>
                <span class='label'>Evidência:</span><br>
                " . nl2br(htmlspecialchars($nc['evidencia'])) . "
            </div>";
        }
        
        if (!empty($nc['criticidade'])) {
            $criticidade_class = strtolower(str_replace('é', 'e', $nc['criticidade']));
            $corpo .= "
            <div class='info-box'>
                <span class='label'>Criticidade:</span>
                <span class='badge badge-" . $criticidade_class . "'>" . htmlspecialchars($nc['criticidade']) . "</span>
            </div>";
        }
        
        if (!empty($nc['evidencia_arquivo'])) {
            $corpo .= "
            <div class='info-box'>
                <span class='label'>Arquivo Anexado:</span> " . htmlspecialchars($nc['evidencia_arquivo']) . "
            </div>";
        }
        
        if (!empty($nc['responsavel'])) {
            $corpo .= "
            <div class='info-box'>
                <span class='label'>Responsável:</span> " . htmlspecialchars($nc['responsavel']) . "
            </div>";
        }
        
        if (!empty($nc['acao_contingencia'])) {
            $corpo .= "
            <div class='info-box'>
                <span class='label'>Ação de Contingência:</span><br>
                " . nl2br(htmlspecialchars($nc['acao_contingencia'])) . "
            </div>";
        }
        
        $corpo .= "
            
        </div>
        <div class='footer'>
            <p>Este é um email automático do Sistema de Auditoria - Plano de Riscos</p>
            <p>Por favor, não responda este email.</p>
        </div>
    </div>
</body>
</html>";
        
        // Assunto do email
        $assunto = "Não Conformidade #" . $nc['id'] . " - " . htmlspecialchars($nc['categoria']);
        
        // Enviar email
        $enviado = enviarEmailNC($email_destinatario, $assunto, $corpo);
        
        if ($enviado) {
            $sucesso = true;
        } else {
            throw new Exception("Erro ao enviar email. Verifique as configurações do servidor.");
        }
        
    } catch (Exception $e) {
        $erro = $e->getMessage();
    }
}

// Redirecionar de volta
if ($sucesso) {
    header('Location: acompanhar_nc.php?email_enviado=1');
} else {
    header('Location: acompanhar_nc.php?erro_email=' . urlencode($erro));
}
exit;
?>

