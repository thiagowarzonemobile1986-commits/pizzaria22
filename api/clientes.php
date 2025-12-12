<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-cache, no-store, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();

require_once __DIR__ . '/../config/database.php';

$adminId = $_SESSION['usuario_id'] ?? $_SESSION['user_id'] ?? null;

try {
    $database = new Database();
    $pdo = $database->pdo();
} catch (Exception $e) {
    error_log('Erro de conexão em clientes: ' . $e->getMessage());
    echo json_encode(['success' => false, 'msg' => 'Erro de conexão']);
    exit;
}

$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            $stmt = $pdo->query("
                SELECT 
                    u.id,
                    u.nome,
                    u.telefone,
                    u.email,
                    u.tipo,
                    u.ativo,
                    u.criado_em,
                    COUNT(e.id) as total_enderecos,
                    COUNT(p.id) as total_pedidos
                FROM usuarios u
                LEFT JOIN enderecos e ON e.usuario_id = u.id
                LEFT JOIN pedidos p ON p.usuario_id = u.id
                WHERE u.tipo = 'cliente'
                GROUP BY u.id
                ORDER BY u.criado_em DESC
            ");
            $clientes = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $clientes]);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'msg' => 'ID não informado']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
            $stmt->execute([$id]);
            $cliente = $stmt->fetch();
            
            if (!$cliente) {
                echo json_encode(['success' => false, 'msg' => 'Cliente não encontrado']);
                exit;
            }
            
            $stmtEnd = $pdo->prepare("SELECT * FROM enderecos WHERE usuario_id = ? ORDER BY padrao DESC, id DESC");
            $stmtEnd->execute([$id]);
            $enderecos = $stmtEnd->fetchAll();
            
            $stmtPed = $pdo->prepare("
                SELECT p.*, s.nome as status_nome, s.cor as status_cor
                FROM pedidos p
                JOIN status_pedido s ON s.id = p.status_id
                WHERE p.usuario_id = ?
                ORDER BY p.criado_em DESC
                LIMIT 10
            ");
            $stmtPed->execute([$id]);
            $pedidos = $stmtPed->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'cliente' => $cliente,
                    'enderecos' => $enderecos,
                    'pedidos' => $pedidos
                ]
            ]);
            break;
            
        case 'enderecos':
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
            
            echo json_encode(['success' => true, 'data' => $enderecos]);
            break;
            
        case 'stats':
            $stats = [];
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'cliente'");
            $stats['total_clientes'] = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM enderecos");
            $stats['total_enderecos'] = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM pedidos");
            $stats['total_pedidos'] = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'cliente' AND DATE(criado_em) = CURDATE()");
            $stats['novos_hoje'] = $stmt->fetch()['total'];
            
            echo json_encode(['success' => true, 'data' => $stats]);
            break;
            
        default:
            echo json_encode(['success' => false, 'msg' => 'Ação inválida']);
    }
    
} catch (Exception $e) {
    error_log('Erro em clientes: ' . $e->getMessage());
    echo json_encode(['success' => false, 'msg' => 'Erro interno: ' . $e->getMessage()]);
}
