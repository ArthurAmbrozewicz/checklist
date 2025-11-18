<?php
// Relatório completo da auditoria

require_once 'config.php';

try {
    $db = conectarBanco();
    
    // Buscar a data da última auditoria
    $stmt = $db->query("SELECT MAX(data_resposta) as ultima_auditoria FROM respostas_checklist");
    $ultima_auditoria = $stmt->fetch(PDO::FETCH_ASSOC)['ultima_auditoria'];
    
    if ($ultima_auditoria) {
        // Total de itens avaliados (apenas SIM e NÃO, excluindo N/A)
        $stmt = $db->prepare("SELECT COUNT(*) as total 
                             FROM respostas_checklist 
                             WHERE data_resposta = ? 
                             AND resposta IN ('SIM', 'NÃO')");
        $stmt->execute([$ultima_auditoria]);
        $total_itens = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Itens conformes (apenas respostas SIM)
        $stmt = $db->prepare("SELECT COUNT(*) as total 
                             FROM respostas_checklist 
                             WHERE data_resposta = ? 
                             AND resposta = 'SIM'");
        $stmt->execute([$ultima_auditoria]);
        $itens_conformes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Total de NCs da última auditoria (contar respostas NÃO, que é mais confiável)
        $stmt = $db->prepare("SELECT COUNT(*) as total 
                             FROM respostas_checklist 
                             WHERE data_resposta = ? 
                             AND resposta = 'NÃO'");
        $stmt->execute([$ultima_auditoria]);
        $total_ncs = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Percentual de aderência (baseado apenas em SIM e NÃO)
        $aderencia = $total_itens > 0 ? (($itens_conformes / $total_itens) * 100) : 0;
    } else {
        // Se não houver auditoria ainda
        $total_itens = 0;
        $itens_conformes = 0;
        $total_ncs = 0;
        $aderencia = 0;
    }
    
    // NCs abertas (não buscamos o BLOB completo, apenas verificamos se existe)
    $stmt = $db->query("SELECT nc.id, nc.id_item, nc.descricao, nc.status, nc.data_abertura, nc.data_fechamento,
                               nc.evidencia, nc.evidencia_arquivo, 
                               nc.evidencia_arquivo_blob IS NOT NULL as tem_arquivo_blob,
                               nc.criticidade, nc.responsavel, nc.acao_contingencia, cr.categoria 
                        FROM nao_conformidades nc
                        JOIN checklist_riscos cr ON nc.id_item = cr.id
                        WHERE nc.status = 'Aberta'
                        ORDER BY nc.data_abertura DESC");
    $ncs_abertas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // NCs fechadas (não buscamos o BLOB completo, apenas verificamos se existe)
    $stmt = $db->query("SELECT nc.id, nc.id_item, nc.descricao, nc.status, nc.data_abertura, nc.data_fechamento,
                               nc.evidencia, nc.evidencia_arquivo,
                               nc.evidencia_arquivo_blob IS NOT NULL as tem_arquivo_blob,
                               nc.criticidade, nc.responsavel, nc.acao_contingencia, cr.categoria 
                        FROM nao_conformidades nc
                        JOIN checklist_riscos cr ON nc.id_item = cr.id
                        WHERE nc.status = 'Fechada'
                        ORDER BY nc.data_fechamento DESC");
    $ncs_fechadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Buscar todas as respostas do checklist (última auditoria)
    // Nota: Não buscamos o BLOB completo, apenas verificamos se existe
    // Filtramos apenas respostas SIM e NÃO para exibição (N/A não aparece)
    if ($ultima_auditoria) {
        $stmt = $db->prepare("SELECT rc.id, rc.id_item, rc.resposta, rc.evidencia, rc.evidencia_arquivo, 
                                   rc.evidencia_arquivo_blob IS NOT NULL as tem_arquivo_blob,
                                   rc.criticidade, rc.data_resposta,
                                   cr.categoria, cr.descricao as item_descricao
                            FROM respostas_checklist rc
                            JOIN checklist_riscos cr ON rc.id_item = cr.id
                            WHERE rc.data_resposta = ?
                            AND rc.resposta IN ('SIM', 'NÃO')
                            ORDER BY cr.categoria, cr.ordem");
        $stmt->execute([$ultima_auditoria]);
        $todas_respostas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $todas_respostas = [];
    }
    
    // Organizar respostas por categoria
    $respostas_por_categoria = [];
    foreach ($todas_respostas as $resposta) {
        $categoria = $resposta['categoria'];
        if (!isset($respostas_por_categoria[$categoria])) {
            $respostas_por_categoria[$categoria] = [];
        }
        $respostas_por_categoria[$categoria][] = $resposta;
    }
    
} catch (Exception $e) {
    $erro = $e->getMessage();
    $ultima_auditoria = null;
    $total_itens = 0;
    $itens_conformes = 0;
    $total_ncs = 0;
    $aderencia = 0;
    $ncs_abertas = [];
    $ncs_fechadas = [];
    $respostas_por_categoria = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Auditoria - Plano de Riscos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Relatório de Auditoria - Plano de Riscos</h1>
        
        <div class="nav-links">
            <a href="checklist_form.html">Nova Auditoria</a>
            <a href="acompanhar_nc.php">Acompanhar NCs</a>
        </div>
        
        <?php if (isset($erro)): ?>
            <div class="error"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        
        <div class="resumo">
            <h2>Resumo da Auditoria</h2>
            <div class="cards">
                <div class="card">
                    <div class="card-label">Total de Itens Avaliados</div>
                    <div class="card-value"><?php echo $total_itens; ?></div>
                </div>
                <div class="card">
                    <div class="card-label">Itens Conformes</div>
                    <div class="card-value verde"><?php echo $itens_conformes; ?></div>
                </div>
                
                <div class="card">
                    <div class="card-label">% de Aderência</div>
                    <div class="card-value <?php echo $aderencia >= 80 ? 'verde' : ($aderencia >= 60 ? 'amarelo' : 'vermelho'); ?>">
                        <?php echo number_format($aderencia, 2); ?>%
                    </div>
                </div>
            </div>
        </div>
        
        <h2>Não Conformidades Abertas (<?php echo count($ncs_abertas); ?>)</h2>
        <?php if (empty($ncs_abertas)): ?>
            <p class="info">Nenhuma não conformidade aberta.</p>
        <?php else: ?>
            <table class="tabela-nc">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Categoria</th>
                        <th>Descrição</th>
                        <th>Detalhes</th>
                        <th>Criticidade</th>
                        <th>Data Abertura</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ncs_abertas as $nc): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($nc['id']); ?></td>
                        <td><?php echo htmlspecialchars($nc['categoria']); ?></td>
                        <td><?php echo htmlspecialchars($nc['descricao']); ?></td>
                        <td>
                            <?php if (!empty($nc['evidencia']) || !empty($nc['evidencia_arquivo']) || !empty($nc['tem_arquivo_blob']) || !empty($nc['responsavel']) || !empty($nc['acao_contingencia'])): ?>
                                <button class="btn-detalhes" 
                                        data-id="<?php echo htmlspecialchars($nc['id']); ?>"
                                        data-descricao="<?php echo htmlspecialchars($nc['descricao']); ?>"
                                        data-evidencia="<?php echo htmlspecialchars($nc['evidencia'] ?? ''); ?>"
                                        data-arquivo="<?php echo htmlspecialchars($nc['evidencia_arquivo'] ?? ''); ?>"
                                        data-categoria="<?php echo htmlspecialchars($nc['categoria']); ?>"
                                        data-responsavel="<?php echo htmlspecialchars($nc['responsavel'] ?? ''); ?>"
                                        data-acao-contingencia="<?php echo htmlspecialchars($nc['acao_contingencia'] ?? ''); ?>"
                                        data-tipo="nc"
                                        onclick="abrirModalComData(this)">
                                    Ver Detalhes
                                </button>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($nc['criticidade'])): ?>
                                <?php 
                                $criticidade_class = strtolower($nc['criticidade']);
                                $criticidade_class = str_replace('é', 'e', $criticidade_class); // Remove acento
                                ?>
                                <span class="badge-criticidade badge-<?php echo $criticidade_class; ?>">
                                    <?php echo htmlspecialchars($nc['criticidade']); ?>
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($nc['data_abertura'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <h2>Não Conformidades Fechadas (<?php echo count($ncs_fechadas); ?>)</h2>
        <?php if (empty($ncs_fechadas)): ?>
            <p class="info">Nenhuma não conformidade fechada.</p>
        <?php else: ?>
            <table class="tabela-nc">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Categoria</th>
                        <th>Descrição</th>
                        <th>Detalhes</th>
                        <th>Criticidade</th>
                        <th>Data Abertura</th>
                        <th>Data Fechamento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ncs_fechadas as $nc): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($nc['id']); ?></td>
                        <td><?php echo htmlspecialchars($nc['categoria']); ?></td>
                        <td><?php echo htmlspecialchars($nc['descricao']); ?></td>
                        <td>
                            <?php if (!empty($nc['evidencia']) || !empty($nc['evidencia_arquivo']) || !empty($nc['tem_arquivo_blob']) || !empty($nc['responsavel']) || !empty($nc['acao_contingencia'])): ?>
                                <button class="btn-detalhes" 
                                        data-id="<?php echo htmlspecialchars($nc['id']); ?>"
                                        data-descricao="<?php echo htmlspecialchars($nc['descricao']); ?>"
                                        data-evidencia="<?php echo htmlspecialchars($nc['evidencia'] ?? ''); ?>"
                                        data-arquivo="<?php echo htmlspecialchars($nc['evidencia_arquivo'] ?? ''); ?>"
                                        data-categoria="<?php echo htmlspecialchars($nc['categoria']); ?>"
                                        data-responsavel="<?php echo htmlspecialchars($nc['responsavel'] ?? ''); ?>"
                                        data-acao-contingencia="<?php echo htmlspecialchars($nc['acao_contingencia'] ?? ''); ?>"
                                        data-tipo="nc"
                                        onclick="abrirModalComData(this)">
                                    Ver Detalhes
                                </button>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($nc['criticidade'])): ?>
                                <?php 
                                $criticidade_class = strtolower($nc['criticidade']);
                                $criticidade_class = str_replace('é', 'e', $criticidade_class); // Remove acento
                                ?>
                                <span class="badge-criticidade badge-<?php echo $criticidade_class; ?>">
                                    <?php echo htmlspecialchars($nc['criticidade']); ?>
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($nc['data_abertura'])); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($nc['data_fechamento'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <h2>Respostas Completas do Checklist</h2>
        <?php if (empty($respostas_por_categoria)): ?>
            <p class="info">Nenhuma resposta registrada ainda.</p>
        <?php else: ?>
            <?php 
            $ordem_categorias = ['Identificação', 'Análise', 'Tratamento', 'Monitoramento', 'Comunicação'];
            foreach ($ordem_categorias as $categoria): 
                if (isset($respostas_por_categoria[$categoria])):
            ?>
                <h3><?php echo htmlspecialchars($categoria); ?></h3>
                <table class="tabela-nc">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Resposta</th>
                            <th>Detalhes</th>
                            <th>Criticidade</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($respostas_por_categoria[$categoria] as $resposta): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($resposta['item_descricao']); ?></td>
                            <td>
                                <?php 
                                $resposta_class = strtolower($resposta['resposta']);
                                $resposta_class = str_replace('ã', 'a', $resposta_class); // Remove acento
                                $resposta_class = str_replace('/', '', $resposta_class);
                                ?>
                                <span class="badge-resposta badge-<?php echo $resposta_class; ?>">
                                    <?php echo htmlspecialchars($resposta['resposta']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($resposta['evidencia']) || !empty($resposta['evidencia_arquivo']) || !empty($resposta['tem_arquivo_blob'])): ?>
                                    <button class="btn-detalhes" 
                                            data-id="<?php echo htmlspecialchars($resposta['id']); ?>"
                                            data-descricao="<?php echo htmlspecialchars($resposta['item_descricao']); ?>"
                                            data-evidencia="<?php echo htmlspecialchars($resposta['evidencia'] ?? ''); ?>"
                                            data-arquivo="<?php echo htmlspecialchars($resposta['evidencia_arquivo'] ?? ''); ?>"
                                            data-categoria="<?php echo htmlspecialchars($resposta['categoria']); ?>"
                                            data-tipo="resposta"
                                            onclick="abrirModalComData(this)">
                                        Ver Detalhes
                                    </button>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($resposta['criticidade'])): ?>
                                    <?php 
                                    $criticidade_class = strtolower($resposta['criticidade']);
                                    $criticidade_class = str_replace('é', 'e', $criticidade_class);
                                    ?>
                                    <span class="badge-criticidade badge-<?php echo $criticidade_class; ?>">
                                        <?php echo htmlspecialchars($resposta['criticidade']); ?>
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($resposta['data_resposta'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php 
                endif;
            endforeach; 
            ?>
        <?php endif; ?>
    </div>
    
    <!-- Modal de Detalhes -->
    <div id="modalDetalhes" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="fecharModal()">&times;</span>
            <h2 id="modalTitulo">Detalhes</h2>
            <div class="modal-body">
                <div class="modal-campo">
                    <strong>Categoria:</strong>
                    <span id="modalCategoria"></span>
                </div>
                <div class="modal-campo">
                    <strong>Descrição:</strong>
                    <p id="modalDescricao"></p>
                </div>
                <div class="modal-campo">
                    <strong>Evidência:</strong>
                    <div id="modalEvidencia" class="modal-evidencia"></div>
                </div>
                <div class="modal-campo" id="modalArquivoContainer" style="display: none;">
                    <strong>Arquivo Anexado:</strong>
                    <div class="modal-arquivo-actions">
                        <a id="modalArquivoLink" href="#" class="btn-download" download>
                            <span class="download-icon">📥</span>
                            <span class="download-text">Baixar Arquivo</span>
                        </a>
                        <span id="modalArquivoNome" class="arquivo-nome"></span>
                    </div>
                </div>
                <div class="modal-campo" id="modalResponsavelContainer" style="display: none;">
                    <strong>Responsável:</strong>
                    <span id="modalResponsavel"></span>
                </div>
                <div class="modal-campo" id="modalAcaoContainer" style="display: none;">
                    <strong>Ação de Contingência:</strong>
                    <div id="modalAcao" class="modal-evidencia"></div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function abrirModalComData(button) {
            const dados = {
                id: button.getAttribute('data-id'),
                descricao: button.getAttribute('data-descricao'),
                evidencia: button.getAttribute('data-evidencia'),
                arquivo: button.getAttribute('data-arquivo'),
                categoria: button.getAttribute('data-categoria'),
                responsavel: button.getAttribute('data-responsavel'),
                acaoContingencia: button.getAttribute('data-acao-contingencia'),
                tipo: button.getAttribute('data-tipo')
            };
            abrirModal(dados);
        }
        
        function abrirModal(dados) {
            const modal = document.getElementById('modalDetalhes');
            document.getElementById('modalTitulo').textContent = 'Detalhes do Item';
            document.getElementById('modalCategoria').textContent = dados.categoria || '-';
            document.getElementById('modalDescricao').textContent = dados.descricao || '-';
            
            const evidenciaDiv = document.getElementById('modalEvidencia');
            if (dados.evidencia && dados.evidencia.trim() !== '') {
                evidenciaDiv.innerHTML = dados.evidencia.replace(/\n/g, '<br>');
                evidenciaDiv.style.display = 'block';
            } else {
                evidenciaDiv.innerHTML = '-';
                evidenciaDiv.style.display = 'block';
            }
            
            const arquivoContainer = document.getElementById('modalArquivoContainer');
            const arquivoLink = document.getElementById('modalArquivoLink');
            const arquivoNome = document.getElementById('modalArquivoNome');
            if (dados.arquivo && dados.arquivo.trim() !== '') {
                arquivoLink.href = 'download_arquivo.php?id=' + dados.id + '&tipo=' + dados.tipo;
                arquivoLink.download = dados.arquivo;
                arquivoNome.textContent = dados.arquivo;
                arquivoContainer.style.display = 'block';
            } else {
                arquivoContainer.style.display = 'none';
            }
            
            const responsavelContainer = document.getElementById('modalResponsavelContainer');
            const responsavelSpan = document.getElementById('modalResponsavel');
            if (dados.responsavel && dados.responsavel.trim() !== '') {
                responsavelSpan.textContent = dados.responsavel;
                responsavelContainer.style.display = 'block';
            } else {
                responsavelContainer.style.display = 'none';
            }
            
            const acaoContainer = document.getElementById('modalAcaoContainer');
            const acaoDiv = document.getElementById('modalAcao');
            if (dados.acaoContingencia && dados.acaoContingencia.trim() !== '') {
                acaoDiv.innerHTML = dados.acaoContingencia.replace(/\n/g, '<br>');
                acaoContainer.style.display = 'block';
            } else {
                acaoContainer.style.display = 'none';
            }
            
            modal.style.display = 'block';
        }
        
        function fecharModal() {
            document.getElementById('modalDetalhes').style.display = 'none';
        }
        
        // Fechar modal ao clicar fora dele
        window.onclick = function(event) {
            const modal = document.getElementById('modalDetalhes');
            if (event.target == modal) {
                fecharModal();
            }
        }
        
        // Fechar modal com tecla ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                fecharModal();
            }
        });
    </script>
</body>
</html>

