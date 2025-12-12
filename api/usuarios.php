<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();

require_once __DIR__ . '/../config/database.php';

try {
    $database = new Database();
    $pdo = $database->pdo();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'msg' => 'Erro de conexão']);
    exit;
}

$action = $_GET['action'] ?? 'profile';
$userId = $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? null;

function formatUser($u, $endereco) {
    return [
        'id' => $u['id'],
        'nome' => $u['nome'] ?? null,
        'telefone' => $u['telefone'] ?? null,
        'email' => $u['email'] ?? null,
        'tipo' => $u['tipo'] ?? null,
        'endereco' => $endereco ? [
            'id' => $endereco['id'],
            'apelido' => $endereco['apelido'],
            'logradouro' => $endereco['logradouro'],
            'numero' => $endereco['numero'],
            'complemento' => $endereco['complemento'],
            'bairro' => $endereco['bairro'],
            'cidade' => $endereco['cidade'],
            'uf' => $endereco['estado'],
            'cep' => $endereco['cep'],
            'padrao' => (bool)$endereco['padrao']
        ] : null
    ];
}

try {
    switch ($action) {
        case 'profile':
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'msg' => 'Não autenticado']);
                exit;
            }
            $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            if (!$user) {
                echo json_encode(['success' => false, 'msg' => 'Usuário não encontrado']);
                exit;
            }
            $stmtEnd = $pdo->prepare('SELECT * FROM enderecos WHERE usuario_id = ? ORDER BY padrao DESC, id DESC LIMIT 1');
            $stmtEnd->execute([$user['id']]);
            $endereco = $stmtEnd->fetch();
            echo json_encode(['success' => true, 'data' => formatUser($user, $endereco)]);
            break;

        case 'get':
            $id = $_GET['id'] ?? null;
            $telefone = $_GET['telefone'] ?? null;
            $telefone = $telefone ? preg_replace('/\D/', '', $telefone) : null;
            if ($id) {
                $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ? LIMIT 1');
                $stmt->execute([$id]);
            } elseif ($telefone) {
                $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE telefone = ? LIMIT 1');
                $stmt->execute([$telefone]);
            } else {
                echo json_encode(['success' => false, 'msg' => 'Parâmetros inválidos']);
                exit;
            }
            $user = $stmt->fetch();
            if (!$user) {
                echo json_encode(['success' => false, 'msg' => 'Usuário não encontrado']);
                exit;
            }
            $stmtEnd = $pdo->prepare('SELECT * FROM enderecos WHERE usuario_id = ? ORDER BY padrao DESC, id DESC LIMIT 1');
            $stmtEnd->execute([$user['id']]);
            $endereco = $stmtEnd->fetch();
            echo json_encode(['success' => true, 'data' => formatUser($user, $endereco)]);
            break;

        default:
            echo json_encode(['success' => false, 'msg' => 'Ação inválida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'msg' => 'Erro interno']);
}
?>
