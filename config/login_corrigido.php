<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();

require_once __DIR__ . '/database.php';

try {
    $database = new Database();
    $pdo = $database->pdo();
} catch (Exception $e) {
    error_log('Erro de conexão no login: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Erro de conexão com o banco de dados: ' . $e->getMessage()]);
    exit;
}

$phone = $_POST['phone'] ?? '';
$password = $_POST['password'] ?? '';

$phone = preg_replace('/\D/', '', $phone);

if (empty($phone) || empty($password)) {
    echo json_encode(['ok' => false, 'msg' => 'Telefone e senha são obrigatórios']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE telefone = ?");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['ok' => false, 'msg' => 'Usuário não encontrado']);
        exit;
    }
    
    if (!password_verify($password, $user['senha'])) {
        echo json_encode(['ok' => false, 'msg' => 'Senha incorreta']);
        exit;
    }
    
    if (!$user['ativo']) {
        echo json_encode(['ok' => false, 'msg' => 'Conta desativada']);
        exit;
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['usuario_id'] = $user['id'];
    $_SESSION['user_nome'] = $user['nome'];
    $_SESSION['user_tipo'] = $user['tipo'];
    $_SESSION['user_telefone'] = $user['telefone'];
    
    $stmtEnd = $pdo->prepare("SELECT * FROM enderecos WHERE usuario_id = ? ORDER BY padrao DESC, id DESC");
    $stmtEnd->execute([$user['id']]);
    $enderecos = $stmtEnd->fetchAll();
    
    $enderecoPrincipal = null;
    if (!empty($enderecos)) {
        $enderecoPrincipal = $enderecos[0];
    }
    
    $userData = [
        'id' => (int)$user['id'],
        'nome' => $user['nome'],
        'telefone' => $user['telefone'],
        'phone' => $user['telefone'],
        'email' => $user['email'] ?? '',
        'tipo' => $user['tipo'],
        'rua' => $enderecoPrincipal['logradouro'] ?? '',
        'numero' => $enderecoPrincipal['numero'] ?? '',
        'bairro' => $enderecoPrincipal['bairro'] ?? '',
        'cep' => $enderecoPrincipal['cep'] ?? '',
        'referencia' => $enderecoPrincipal['complemento'] ?? '',
        'endereco_id' => $enderecoPrincipal ? (int)$enderecoPrincipal['id'] : null,
        'enderecos' => array_map(function($e) {
            return [
                'id' => (int)$e['id'],
                'apelido' => $e['apelido'],
                'logradouro' => $e['logradouro'],
                'numero' => $e['numero'],
                'bairro' => $e['bairro'],
                'cep' => $e['cep'],
                'complemento' => $e['complemento'],
                'padrao' => (bool)$e['padrao']
            ];
        }, $enderecos)
    ];
    
    $redirect = $user['tipo'] === 'admin' ? '/admin/' : '/cardapio/';
    
    error_log("Login bem-sucedido para usuário ID: " . $user['id'] . " com " . count($enderecos) . " endereços");
    
    echo json_encode([
        'ok' => true,
        'msg' => 'Login realizado com sucesso',
        'user' => $userData,
        'redirect' => $redirect
    ]);
    
} catch (Exception $e) {
    error_log('Erro no login: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Erro interno: ' . $e->getMessage()]);
}
