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
    error_log('Erro de conexão no cadastro: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Erro de conexão com o banco de dados: ' . $e->getMessage()]);
    exit;
}

$name = trim($_POST['name'] ?? '');
$phone = $_POST['phone'] ?? '';
$street = trim($_POST['street'] ?? '');
$number = trim($_POST['number'] ?? '');
$neighborhood = trim($_POST['neighborhood'] ?? '');
$cep = $_POST['cep'] ?? '';
$reference = trim($_POST['reference'] ?? '');
$password = $_POST['password'] ?? '';

$phone = preg_replace('/\D/', '', $phone);
$cep = preg_replace('/\D/', '', $cep);

if (empty($name) || empty($phone) || empty($street) || empty($number) || empty($neighborhood) || empty($cep) || empty($password)) {
    echo json_encode(['ok' => false, 'msg' => 'Todos os campos obrigatórios devem ser preenchidos']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['ok' => false, 'msg' => 'A senha deve ter pelo menos 6 caracteres']);
    exit;
}

if (strlen($phone) < 10 || strlen($phone) > 11) {
    echo json_encode(['ok' => false, 'msg' => 'Telefone inválido']);
    exit;
}

if (strlen($cep) !== 8) {
    echo json_encode(['ok' => false, 'msg' => 'CEP inválido']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE telefone = ?");
    $stmt->execute([$phone]);
    
    if ($stmt->fetch()) {
        echo json_encode(['ok' => false, 'msg' => 'Este telefone já está cadastrado']);
        exit;
    }
    
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, telefone, senha, tipo, ativo, data_cadastro) VALUES (?, ?, ?, 'cliente', 1, NOW())");
    $result = $stmt->execute([$name, $phone, $hashedPassword]);
    
    if (!$result) {
        throw new Exception('Falha ao inserir usuário');
    }
    
    $userId = $pdo->lastInsertId();
    
    if (!$userId) {
        throw new Exception('Não foi possível obter o ID do usuário');
    }
    
    error_log("Usuário cadastrado com ID: $userId");
    
    $cepFormatted = substr($cep, 0, 5) . '-' . substr($cep, 5);
    
    $stmt = $pdo->prepare("INSERT INTO enderecos (usuario_id, apelido, logradouro, numero, complemento, bairro, cidade, estado, cep, padrao) VALUES (?, 'Casa', ?, ?, ?, ?, 'Guarapari', 'ES', ?, 1)");
    $result = $stmt->execute([$userId, $street, $number, $reference, $neighborhood, $cepFormatted]);
    
    if (!$result) {
        throw new Exception('Falha ao inserir endereço');
    }
    
    $enderecoId = $pdo->lastInsertId();
    error_log("Endereço cadastrado com ID: $enderecoId para usuário: $userId");
    
    $pdo->commit();
    
    $_SESSION['user_id'] = $userId;
    $_SESSION['usuario_id'] = $userId;
    $_SESSION['user_nome'] = $name;
    $_SESSION['user_tipo'] = 'cliente';
    $_SESSION['user_telefone'] = $phone;
    
    $userData = [
        'id' => (int)$userId,
        'nome' => $name,
        'telefone' => $phone,
        'phone' => $phone,
        'tipo' => 'cliente',
        'rua' => $street,
        'numero' => $number,
        'bairro' => $neighborhood,
        'cep' => $cepFormatted,
        'referencia' => $reference,
        'endereco_id' => (int)$enderecoId,
        'enderecos' => [[
            'id' => (int)$enderecoId,
            'apelido' => 'Casa',
            'logradouro' => $street,
            'numero' => $number,
            'bairro' => $neighborhood,
            'cep' => $cepFormatted,
            'complemento' => $reference,
            'padrao' => true
        ]]
    ];
    
    echo json_encode([
        'ok' => true,
        'msg' => 'Cadastro realizado com sucesso',
        'user' => $userData,
        'user_id' => $userId,
        'endereco_id' => $enderecoId,
        'redirect' => '/cardapio/'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro no cadastro: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Erro ao realizar cadastro: ' . $e->getMessage()]);
}
