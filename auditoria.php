<?php
// API para retornar o checklist do Plano de Riscos em JSON

header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

try {
    $db = conectarBanco();
    
    // Buscar todos os itens do checklist ordenados por categoria e ordem
    $stmt = $db->query("SELECT id, categoria, descricao, ordem 
                        FROM checklist_riscos 
                        ORDER BY categoria, ordem");
    
    $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Organizar por categoria
    $checklist_organizado = [];
    foreach ($itens as $item) {
        $categoria = $item['categoria'];
        if (!isset($checklist_organizado[$categoria])) {
            $checklist_organizado[$categoria] = [];
        }
        $checklist_organizado[$categoria][] = [
            'id' => $item['id'],
            'descricao' => $item['descricao'],
            'ordem' => $item['ordem']
        ];
    }
    
    echo json_encode($checklist_organizado, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

