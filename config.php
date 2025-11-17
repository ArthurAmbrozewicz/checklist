<?php

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'checklist');
define('DB_USER', 'root');
define('DB_PASS', 'master100');
define('DB_PORT', '3306');
define('DB_CHARSET', 'utf8mb4');

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'arthuim@gmail.com');
define('SMTP_PASS', 'eqgr ucyz hllx ciqt');
define('SMTP_FROM_EMAIL', 'arthuim@gmail.com');
define('SMTP_FROM_NAME', 'Sistema de Auditoria');
define('SMTP_SECURE', 'tls');
define('SMTP_AUTH', true);

function conectarBanco() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $db = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        return $db;
    } catch (PDOException $e) {
        die("Erro ao conectar ao banco de dados: " . $e->getMessage());
    }
}

$phpmailer_path = __DIR__ . '/PHPMailer/src';
$phpmailer_disponivel = false;

if (file_exists($phpmailer_path . '/PHPMailer.php')) {
    require_once $phpmailer_path . '/PHPMailer.php';
    require_once $phpmailer_path . '/SMTP.php';
    require_once $phpmailer_path . '/Exception.php';
    $phpmailer_disponivel = true;
}

function enviarEmailNC($destinatario, $assunto, $corpo) {
    global $phpmailer_path, $phpmailer_disponivel;
    
    if (!$phpmailer_disponivel || !file_exists($phpmailer_path . '/PHPMailer.php')) {
        throw new Exception("PHPMailer não está instalado. Execute instalar_phpmailer.php");
    }
    
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = SMTP_AUTH;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        
        $mail->addAddress($destinatario);
        
        $mail->isHTML(true);
        $mail->Subject = $assunto;
        $mail->Body    = $corpo;
        $mail->AltBody = strip_tags($corpo);
        
        $mail->send();
        return true;
        
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        throw new Exception("Erro ao enviar email: {$mail->ErrorInfo}");
    }
}
?>

