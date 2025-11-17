<?php
// Acompanhamento de Não Conformidades - permite fechar NCs

require_once 'config.php';

// Processar fechamento de NC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fechar_nc'])) {
    try {
        $db = conectarBanco();
        
        $id_nc = $_POST['id_nc'];
        $data_fechamento = date('Y-m-d H:i:s');
        
        $stmt = $db->prepare("UPDATE nao_conformidades 
                              SET status = 'Fechada', data_fechamento = ? 
                              WHERE id = ?");
        $stmt->execute([$data_fechamento, $id_nc]);
        
        header('Location: acompanhar_nc.php');
        exit;
    } catch (Exception $e) {
        $erro = "Erro ao fechar NC: " . $e->getMessage();
    }
}

// Buscar todas as NCs
try {
    $db = conectarBanco();
    
    $stmt = $db->query("SELECT nc.*, cr.categoria 
                        FROM nao_conformidades nc
                        JOIN checklist_riscos cr ON nc.id_item = cr.id
                        ORDER BY nc.data_abertura DESC");
    $ncs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $ncs_abertas = array_filter($ncs, function($nc) { return $nc['status'] === 'Aberta'; });
    $ncs_fechadas = array_filter($ncs, function($nc) { return $nc['status'] === 'Fechada'; });
    
} catch (Exception $e) {
    $erro = $e->getMessage();
    $ncs_abertas = [];
    $ncs_fechadas = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acompanhamento de Não Conformidades</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Acompanhamento de Não Conformidades</h1>
        
        <div class="nav-links">
            <a href="checklist_form.html">Nova Auditoria</a>
            <a href="relatorio.php">Relatório</a>
        </div>
        
        <?php if (isset($erro)): ?>
            <div class="error"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['email_enviado']) && $_GET['email_enviado'] == '1'): ?>
            <div class="info" style="background-color: #d4edda; color: #155724; border-color: #27ae60;">
                ✅ Email enviado com sucesso!
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['erro_email'])): ?>
            <div class="error">
                ❌ Erro ao enviar email: <?php echo htmlspecialchars($_GET['erro_email']); ?>
            </div>
        <?php endif; ?>
        
        <h2>NCs Abertas (<?php echo count($ncs_abertas); ?>)</h2>
        <?php if (empty($ncs_abertas)): ?>
            <p class="info">Nenhuma não conformidade aberta.</p>
        <?php else: ?>
            <table class="tabela-nc">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Categoria</th>
                        <th>Descrição</th>
                        <th>Data Abertura</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ncs_abertas as $nc): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($nc['id']); ?></td>
                        <td><?php echo htmlspecialchars($nc['categoria']); ?></td>
                        <td><?php echo htmlspecialchars($nc['descricao']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($nc['data_abertura'])); ?></td>
                        <td>
                            <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                <button onclick="abrirModalEmail(<?php echo $nc['id']; ?>)" class="btn-email" title="Enviar por Email">
                                     Enviar Email
                                </button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="id_nc" value="<?php echo $nc['id']; ?>">
                                    <button type="submit" name="fechar_nc" class="btn-fechar">Fechar NC</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <h2>NCs Fechadas (<?php echo count($ncs_fechadas); ?>)</h2>
        <?php if (empty($ncs_fechadas)): ?>
            <p class="info">Nenhuma não conformidade fechada.</p>
        <?php else: ?>
            <table class="tabela-nc">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Categoria</th>
                        <th>Descrição</th>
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
                        <td><?php echo date('d/m/Y H:i', strtotime($nc['data_abertura'])); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($nc['data_fechamento'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <!-- Modal para envio de email -->
    <div id="modalEmail" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="fecharModalEmail()">&times;</span>
            <h2>Enviar Não Conformidade por Email</h2>
            <form method="POST" action="enviar_email_nc.php" id="formEmail">
                <input type="hidden" name="id_nc" id="email_id_nc">
                <input type="hidden" name="enviar_email" value="1">
                
                <div class="modal-campo">
                    <label for="email_destinatario"><strong>Email do Destinatário:</strong></label>
                    <input type="email" 
                           id="email_destinatario" 
                           name="email_destinatario" 
                           required 
                           placeholder="exemplo@empresa.com"
                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                
                <div style="margin-top: 20px; text-align: right;">
                    <button type="button" onclick="fecharModalEmail()" class="btn-cancelar" style="margin-right: 10px;">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-enviar-email">
                         Enviar Email
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function abrirModalEmail(idNc) {
            document.getElementById('email_id_nc').value = idNc;
            document.getElementById('modalEmail').style.display = 'block';
            document.getElementById('email_destinatario').focus();
        }
        
        function fecharModalEmail() {
            document.getElementById('modalEmail').style.display = 'none';
            document.getElementById('formEmail').reset();
        }
        
        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            const modal = document.getElementById('modalEmail');
            if (event.target == modal) {
                fecharModalEmail();
            }
        }
        
        // Fechar modal com ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                fecharModalEmail();
            }
        });
    </script>
</body>
</html>

