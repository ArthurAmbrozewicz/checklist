<?php
// Script para fazer download de arquivos salvos como BLOB no MySQL

require_once 'config.php';


if (!isset($_GET['id']) || !isset($_GET['tipo'])) {
    die("Parâmetros inválidos");
}

$id = intval($_GET['id']);
$tipo = $_GET['tipo'];

try {
    $db = conectarBanco();
    
    if ($tipo === 'nc') {
        $stmt = $db->prepare("SELECT evidencia_arquivo, evidencia_arquivo_blob, evidencia_arquivo_tipo 
                             FROM nao_conformidades 
                             WHERE id = ? AND evidencia_arquivo_blob IS NOT NULL");
    } else if ($tipo === 'resposta') {
        $stmt = $db->prepare("SELECT evidencia_arquivo, evidencia_arquivo_blob, evidencia_arquivo_tipo 
                             FROM respostas_checklist 
                             WHERE id = ? AND evidencia_arquivo_blob IS NOT NULL");
    } else {
        die("Tipo inválido");
    }
    
    $stmt->execute([$id]);
    $arquivo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$arquivo || empty($arquivo['evidencia_arquivo_blob'])) {
        die("Arquivo não encontrado");
    }
    
    $nome_arquivo = $arquivo['evidencia_arquivo'] ?: 'arquivo_download';
    $tipo_mime = $arquivo['evidencia_arquivo_tipo'] ?: 'application/octet-stream';
    
    header('Content-Type: ' . $tipo_mime);
    header('Content-Disposition: attachment; filename="' . $nome_arquivo . '"');
    header('Content-Length: ' . strlen($arquivo['evidencia_arquivo_blob']));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    echo $arquivo['evidencia_arquivo_blob'];
    exit;
    
} catch (Exception $e) {
    die("Erro ao buscar arquivo: " . $e->getMessage());
}
?>



