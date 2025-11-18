<?php
// Registrar todas as respostas do checklist com evidência e criticidade

require_once 'config.php';

try {
    $db = conectarBanco();
    
    // Coletar TODAS as respostas e seus dados adicionais
    $todas_respostas = [];
    $naoConformidades = [];
    
    foreach ($_POST as $chave => $valor) {
        if (strpos($chave, 'item_') === 0 && in_array($valor, ['SIM', 'NÃO', 'N/A'])) {
            $id_item = str_replace('item_', '', $chave);
            $resposta = $valor;
            
            // Coletar evidência, criticidade e arquivo para TODAS as respostas
            $evidencia = isset($_POST['evidencia_' . $id_item]) ? trim($_POST['evidencia_' . $id_item]) : '';
            $criticidade = isset($_POST['criticidade_' . $id_item]) ? trim($_POST['criticidade_' . $id_item]) : '';
            
            // Processar upload de arquivo se existir - salvar como BLOB
            $arquivo_nome = null;
            $arquivo_blob = null;
            $arquivo_tipo = null;
            $arquivo_tamanho = null;
            
            if (isset($_FILES['arquivo_' . $id_item]) && $_FILES['arquivo_' . $id_item]['error'] === UPLOAD_ERR_OK) {
                $arquivo = $_FILES['arquivo_' . $id_item];
                $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
                $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
                
                if (in_array($extensao, $extensoes_permitidas)) {
                    // Ler conteúdo do arquivo
                    $conteudo_arquivo = file_get_contents($arquivo['tmp_name']);
                    
                    if ($conteudo_arquivo !== false) {
                        $arquivo_nome = $arquivo['name']; // Nome original do arquivo
                        $arquivo_blob = $conteudo_arquivo;
                        $arquivo_tipo = $arquivo['type'];
                        $arquivo_tamanho = $arquivo['size'];
                    }
                }
            }
            
            // Armazenar todas as respostas
            $todas_respostas[] = [
                'id_item' => $id_item,
                'resposta' => $resposta,
                'evidencia' => $evidencia,
                'criticidade' => $criticidade,
                'arquivo_nome' => $arquivo_nome,
                'arquivo_blob' => $arquivo_blob,
                'arquivo_tipo' => $arquivo_tipo,
                'arquivo_tamanho' => $arquivo_tamanho
            ];
            
            // Separar não conformidades para registro na tabela específica
            if ($resposta === 'NÃO') {
                // Coletar campos específicos de não conformidade
                $responsavel = isset($_POST['responsavel_' . $id_item]) ? trim($_POST['responsavel_' . $id_item]) : '';
                $acao_contingencia = isset($_POST['acao_contingencia_' . $id_item]) ? trim($_POST['acao_contingencia_' . $id_item]) : '';
                
                $naoConformidades[] = [
                    'id_item' => $id_item,
                    'evidencia' => $evidencia,
                    'criticidade' => $criticidade,
                    'arquivo_nome' => $arquivo_nome,
                    'arquivo_blob' => $arquivo_blob,
                    'arquivo_tipo' => $arquivo_tipo,
                    'arquivo_tamanho' => $arquivo_tamanho,
                    'responsavel' => $responsavel,
                    'acao_contingencia' => $acao_contingencia
                ];
            }
        }
    }
    
    $data_atual = date('Y-m-d H:i:s');
    
    // Salvar TODAS as respostas na tabela respostas_checklist
    if (!empty($todas_respostas)) {
        $stmt_resposta = $db->prepare("INSERT INTO respostas_checklist 
                                      (id_item, resposta, evidencia, evidencia_arquivo, evidencia_arquivo_blob, 
                                       evidencia_arquivo_tipo, evidencia_arquivo_tamanho, criticidade, data_resposta) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($todas_respostas as $resposta) {
            $stmt_resposta->execute([
                $resposta['id_item'],
                $resposta['resposta'],
                $resposta['evidencia'] ?: null,
                $resposta['arquivo_nome'] ?: null,
                $resposta['arquivo_blob'] ?: null,
                $resposta['arquivo_tipo'] ?: null,
                $resposta['arquivo_tamanho'] ?: null,
                $resposta['criticidade'] ?: null,
                $data_atual
            ]);
        }
    }
    
    // Registrar não conformidades na tabela específica
    if (!empty($naoConformidades)) {
        $ids_itens = array_column($naoConformidades, 'id_item');
        $placeholders = implode(',', array_fill(0, count($ids_itens), '?'));
        $stmt = $db->prepare("SELECT id, descricao FROM checklist_riscos WHERE id IN ($placeholders)");
        $stmt->execute($ids_itens);
        $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Criar mapa de itens para acesso rápido
        $mapa_itens = [];
        foreach ($itens as $item) {
            $mapa_itens[$item['id']] = $item['descricao'];
        }
        
        // Registrar cada não conformidade
        $stmt_insert = $db->prepare("INSERT INTO nao_conformidades 
                                     (id_item, descricao, status, data_abertura, evidencia, evidencia_arquivo, 
                                      evidencia_arquivo_blob, evidencia_arquivo_tipo, evidencia_arquivo_tamanho, 
                                      criticidade, responsavel, acao_contingencia) 
                                     VALUES (?, ?, 'Aberta', ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($naoConformidades as $nc) {
            $descricao = isset($mapa_itens[$nc['id_item']]) ? $mapa_itens[$nc['id_item']] : '';
            
            $stmt_insert->execute([
                $nc['id_item'],
                $descricao,
                $data_atual,
                $nc['evidencia'] ?: null,
                $nc['arquivo_nome'] ?: null,
                $nc['arquivo_blob'] ?: null,
                $nc['arquivo_tipo'] ?: null,
                $nc['arquivo_tamanho'] ?: null,
                $nc['criticidade'] ?: null,
                $nc['responsavel'] ?: null,
                $nc['acao_contingencia'] ?: null
            ]);
        }
    }
    
    // Redirecionar para relatório
    header('Location: relatorio.php');
    exit;
    
} catch (Exception $e) {
    die("Erro ao registrar respostas: " . $e->getMessage());
}
?>

