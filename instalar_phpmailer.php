<?php
/**
 * Script para instalar PHPMailer automaticamente
 * Execute este arquivo uma vez para baixar e configurar o PHPMailer
 */

$phpmailer_dir = __DIR__ . '/PHPMailer';

// Verificar se PHPMailer já existe
if (file_exists($phpmailer_dir . '/src/PHPMailer.php')) {
    echo "✅ PHPMailer já está instalado!\n";
    exit;
}

echo "📥 Baixando PHPMailer...\n";

// URL do PHPMailer no GitHub (versão estável)
$zip_url = 'https://github.com/PHPMailer/PHPMailer/archive/refs/tags/v6.9.1.zip';
$zip_file = __DIR__ . '/phpmailer.zip';

// Baixar o arquivo ZIP
$zip_content = @file_get_contents($zip_url);

if ($zip_content === false) {
    die("❌ Erro ao baixar PHPMailer. Por favor, baixe manualmente:\n" .
        "1. Acesse: https://github.com/PHPMailer/PHPMailer/releases\n" .
        "2. Baixe a versão mais recente\n" .
        "3. Extraia na pasta do projeto como 'PHPMailer'\n");
}

// Salvar o ZIP
file_put_contents($zip_file, $zip_content);

// Extrair o ZIP
$zip = new ZipArchive;
if ($zip->open($zip_file) === TRUE) {
    $zip->extractTo(__DIR__);
    $zip->close();
    
    // Renomear a pasta extraída
    $extracted_dir = __DIR__ . '/PHPMailer-6.9.1';
    if (file_exists($extracted_dir)) {
        rename($extracted_dir, $phpmailer_dir);
    }
    
    // Remover o arquivo ZIP
    unlink($zip_file);
    
    echo "✅ PHPMailer instalado com sucesso!\n";
    echo "📁 Localização: " . $phpmailer_dir . "\n";
} else {
    die("❌ Erro ao extrair PHPMailer\n");
}
?>

