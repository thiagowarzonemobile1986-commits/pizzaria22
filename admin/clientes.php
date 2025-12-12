<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location: /admin/login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $database = new Database();
    $pdo = $database->pdo();
} catch (Exception $e) {
    $erro = 'Erro de conexão: ' . $e->getMessage();
}

$clientes = [];
$enderecos = [];
$stats = ['total_clientes' => 0, 'total_enderecos' => 0, 'total_pedidos' => 0, 'novos_hoje' => 0];

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("
            SELECT 
                u.id,
                u.nome,
                u.telefone,
                u.email,
                u.tipo,
                u.ativo,
                u.criado_em,
                COUNT(DISTINCT e.id) as total_enderecos,
                COUNT(DISTINCT p.id) as total_pedidos
            FROM usuarios u
            LEFT JOIN enderecos e ON e.usuario_id = u.id
            LEFT JOIN pedidos p ON p.usuario_id = u.id
            WHERE u.tipo = 'cliente'
            GROUP BY u.id
            ORDER BY u.criado_em DESC
        ");
        $clientes = $stmt->fetchAll();
        
        $stmt = $pdo->query("
            SELECT 
                e.*,
                u.nome as cliente_nome,
                u.telefone as cliente_telefone
            FROM enderecos e
            JOIN usuarios u ON u.id = e.usuario_id
            ORDER BY e.criado_em DESC
        ");
        $enderecos = $stmt->fetchAll();
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'cliente'");
        $stats['total_clientes'] = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM enderecos");
        $stats['total_enderecos'] = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM pedidos");
        $stats['total_pedidos'] = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'cliente' AND DATE(criado_em) = CURDATE()");
        $stats['novos_hoje'] = $stmt->fetch()['total'];
        
    } catch (Exception $e) {
        $erro = 'Erro ao carregar dados: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clientes - Pizzaria São Paulo</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/pages/admin.css" rel="stylesheet">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: center;
        }
        .stat-card .icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        .stat-card .value {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
        }
        .stat-card .label {
            color: #666;
            font-size: 0.9rem;
        }
        .tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 0.5rem;
        }
        .tab-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 1rem;
            color: #666;
            border-bottom: 3px solid transparent;
            margin-bottom: -0.6rem;
            transition: all 0.2s;
        }
        .tab-btn.active {
            color: #dc2626;
            border-bottom-color: #dc2626;
            font-weight: 600;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .data-table th, .data-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .data-table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        .data-table tr:hover {
            background: #f9fafb;
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-success {
            background: #dcfce7;
            color: #16a34a;
        }
        .badge-warning {
            background: #fef3c7;
            color: #d97706;
        }
        .badge-info {
            background: #dbeafe;
            color: #2563eb;
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .admin-header h1 {
            margin: 0;
            color: #333;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #f3f4f6;
            color: #374151;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
        }
        .btn-back:hover {
            background: #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-users"></i> Clientes e Endereços</h1>
            <a href="/admin/dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
            </a>
        </div>
        
        <?php if (isset($erro)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon" style="color: #3b82f6;"><i class="fas fa-users"></i></div>
                <div class="value"><?php echo $stats['total_clientes']; ?></div>
                <div class="label">Total de Clientes</div>
            </div>
            <div class="stat-card">
                <div class="icon" style="color: #10b981;"><i class="fas fa-map-marker-alt"></i></div>
                <div class="value"><?php echo $stats['total_enderecos']; ?></div>
                <div class="label">Total de Endereços</div>
            </div>
            <div class="stat-card">
                <div class="icon" style="color: #f59e0b;"><i class="fas fa-shopping-bag"></i></div>
                <div class="value"><?php echo $stats['total_pedidos']; ?></div>
                <div class="label">Total de Pedidos</div>
            </div>
            <div class="stat-card">
                <div class="icon" style="color: #8b5cf6;"><i class="fas fa-user-plus"></i></div>
                <div class="value"><?php echo $stats['novos_hoje']; ?></div>
                <div class="label">Novos Hoje</div>
            </div>
        </div>
        
        <div class="tabs">
            <button class="tab-btn active" data-tab="clientes">
                <i class="fas fa-users"></i> Clientes (<?php echo count($clientes); ?>)
            </button>
            <button class="tab-btn" data-tab="enderecos">
                <i class="fas fa-map-marker-alt"></i> Endereços (<?php echo count($enderecos); ?>)
            </button>
        </div>
        
        <div id="tab-clientes" class="tab-content active">
            <?php if (empty($clientes)): ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <p>Nenhum cliente cadastrado ainda.</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Telefone</th>
                            <th>Email</th>
                            <th>Endereços</th>
                            <th>Pedidos</th>
                            <th>Status</th>
                            <th>Cadastrado em</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $cliente): ?>
                            <tr>
                                <td>#<?php echo $cliente['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($cliente['nome']); ?></strong></td>
                                <td><?php echo htmlspecialchars($cliente['telefone']); ?></td>
                                <td><?php echo htmlspecialchars($cliente['email'] ?? '-'); ?></td>
                                <td><span class="badge badge-info"><?php echo $cliente['total_enderecos']; ?></span></td>
                                <td><span class="badge badge-warning"><?php echo $cliente['total_pedidos']; ?></span></td>
                                <td>
                                    <?php if ($cliente['ativo']): ?>
                                        <span class="badge badge-success">Ativo</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Inativo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($cliente['criado_em'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <div id="tab-enderecos" class="tab-content">
            <?php if (empty($enderecos)): ?>
                <div class="empty-state">
                    <i class="fas fa-map-marker-alt"></i>
                    <p>Nenhum endereço cadastrado ainda.</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Telefone</th>
                            <th>Apelido</th>
                            <th>Endereço</th>
                            <th>Bairro</th>
                            <th>CEP</th>
                            <th>Padrão</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enderecos as $endereco): ?>
                            <tr>
                                <td>#<?php echo $endereco['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($endereco['cliente_nome']); ?></strong></td>
                                <td><?php echo htmlspecialchars($endereco['cliente_telefone']); ?></td>
                                <td><?php echo htmlspecialchars($endereco['apelido']); ?></td>
                                <td><?php echo htmlspecialchars($endereco['logradouro'] . ', ' . $endereco['numero']); ?></td>
                                <td><?php echo htmlspecialchars($endereco['bairro']); ?></td>
                                <td><?php echo htmlspecialchars($endereco['cep']); ?></td>
                                <td>
                                    <?php if ($endereco['padrao']): ?>
                                        <span class="badge badge-success">Sim</span>
                                    <?php else: ?>
                                        <span class="badge badge-info">Não</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
            });
        });
    </script>
</body>
</html>
