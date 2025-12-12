<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');
header('Cache-Control: no-cache, no-store, must-revalidate');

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
    error_log('Erro de conexão em enderecos: ' . $e->getMessage());
    echo json_encode(['success' => false, 'msg' => 'Erro de conexão: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$userId = $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? null;
$telefone = $_GET['telefone'] ?? $_POST['telefone'] ?? null;

if ($telefone) {
    $telefone = preg_replace('/\D/', '', $telefone);
}

error_log("Enderecos API - Action: $action, UserID: $userId, Telefone: $telefone");

try {
    switch ($action) {
        case 'list':
            if (!$userId && $telefone) {
                $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE telefone = ? LIMIT 1");
                $stmt->execute([$telefone]);
                $user = $stmt->fetch();
                if ($user) {
                    $userId = $user['id'];
                    error_log("Usuario encontrado por telefone: $userId");
                }
            }
            
            if (!$userId) {
                error_log("Nenhum usuario identificado para buscar enderecos");
                echo json_encode(['success' => true, 'data' => []]);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT id, usuario_id, apelido, logradouro, numero, complemento, bairro, cidade, estado, cep, padrao FROM enderecos WHERE usuario_id = ? ORDER BY padrao DESC, id DESC");
            $stmt->execute([$userId]);
            $enderecos = $stmt->fetchAll();
            
            error_log("Enderecos encontrados: " . count($enderecos));
            
            $formatted = array_map(function($e) {
                return [
                    'id' => (int)$e['id'],
                    'usuario_id' => (int)$e['usuario_id'],
                    'apelido' => $e['apelido'] ?? 'Casa',
                    'logradouro' => $e['logradouro'],
                    'numero' => $e['numero'],
                    'complemento' => $e['complemento'] ?? '',
                    'bairro' => $e['bairro'],
                    'cidade' => $e['cidade'] ?? 'Guarapari',
                    'uf' => $e['estado'] ?? 'ES',
                    'cep' => $e['cep'],
                    'padrao' => (bool)$e['padrao']
                ];
            }, $enderecos);
            
            echo json_encode(['success' => true, 'data' => $formatted]);
            break;
            
        case 'get':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'msg' => 'ID não informado']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM enderecos WHERE id = ?");
            $stmt->execute([$id]);
            $endereco = $stmt->fetch();
            
            if (!$endereco) {
                echo json_encode(['success' => false, 'msg' => 'Endereço não encontrado']);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'id' => (int)$endereco['id'],
                    'apelido' => $endereco['apelido'],
                    'logradouro' => $endereco['logradouro'],
                    'numero' => $endereco['numero'],
                    'complemento' => $endereco['complemento'],
                    'bairro' => $endereco['bairro'],
                    'cidade' => $endereco['cidade'],
                    'uf' => $endereco['estado'],
                    'cep' => $endereco['cep'],
                    'padrao' => (bool)$endereco['padrao']
                ]
            ]);
            break;
            
        case 'add':
            $inputData = json_decode(file_get_contents('php://input'), true);
            if (!$inputData) {
                $inputData = $_POST;
            }
            
            $telefoneAdd = $inputData['telefone'] ?? $telefone ?? null;
            if ($telefoneAdd) {
                $telefoneAdd = preg_replace('/\D/', '', $telefoneAdd);
            }
            
            if (!$userId && $telefoneAdd) {
                $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE telefone = ? LIMIT 1");
                $stmt->execute([$telefoneAdd]);
                $user = $stmt->fetch();
                if ($user) {
                    $userId = $user['id'];
                }
            }
            
            if (!$userId) {
                echo json_encode(['success' => false, 'msg' => 'Usuário não identificado. Faça login primeiro.']);
                exit;
            }
            
            $apelido = trim($inputData['apelido'] ?? 'Casa');
            $logradouro = trim($inputData['logradouro'] ?? '');
            $numero = trim($inputData['numero'] ?? '');
            $complemento = trim($inputData['complemento'] ?? '');
            $bairro = trim($inputData['bairro'] ?? '');
            $cidade = trim($inputData['cidade'] ?? 'Guarapari');
            $uf = trim($inputData['uf'] ?? 'ES');
            $cep = preg_replace('/\D/', '', $inputData['cep'] ?? '');
            $padrao = $inputData['padrao'] ?? 0;
            
            if (empty($logradouro) || empty($numero) || empty($bairro)) {
                echo json_encode(['success' => false, 'msg' => 'Campos obrigatórios: logradouro, número, bairro']);
                exit;
            }
            
            $cepFormatted = strlen($cep) === 8 ? substr($cep, 0, 5) . '-' . substr($cep, 5) : $cep;
            
            if ($padrao) {
                $pdo->prepare("UPDATE enderecos SET padrao = 0 WHERE usuario_id = ?")->execute([$userId]);
            }
            
            $stmt = $pdo->prepare("INSERT INTO enderecos (usuario_id, apelido, logradouro, numero, complemento, bairro, cidade, estado, cep, padrao) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $apelido, $logradouro, $numero, $complemento, $bairro, $cidade, $uf, $cepFormatted, $padrao ? 1 : 0]);
            
            $newId = $pdo->lastInsertId();
            
            error_log("Endereço adicionado com ID: $newId para usuário: $userId");
            
            echo json_encode(['success' => true, 'msg' => 'Endereço cadastrado', 'id' => (int)$newId]);
            break;
            
        case 'update':
            $inputData = json_decode(file_get_contents('php://input'), true);
            if (!$inputData) {
                $inputData = $_POST;
            }
            
            $id = $inputData['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'msg' => 'ID não informado']);
                exit;
            }
            
            $apelido = trim($inputData['apelido'] ?? '');
            $logradouro = trim($inputData['logradouro'] ?? '');
            $numero = trim($inputData['numero'] ?? '');
            $complemento = trim($inputData['complemento'] ?? '');
            $bairro = trim($inputData['bairro'] ?? '');
            $cep = preg_replace('/\D/', '', $inputData['cep'] ?? '');
            $padrao = $inputData['padrao'] ?? 0;
            
            $cepFormatted = strlen($cep) === 8 ? substr($cep, 0, 5) . '-' . substr($cep, 5) : $cep;
            
            $stmt = $pdo->prepare("UPDATE enderecos SET apelido = ?, logradouro = ?, numero = ?, complemento = ?, bairro = ?, cep = ?, padrao = ? WHERE id = ?");
            $stmt->execute([$apelido, $logradouro, $numero, $complemento, $bairro, $cepFormatted, $padrao ? 1 : 0, $id]);
            
            echo json_encode(['success' => true, 'msg' => 'Endereço atualizado']);
            break;
            
        case 'delete':
            $id = $_GET['id'] ?? $_POST['id'] ?? null;
            if (!$id) {
                echo json_encode(['success' => false, 'msg' => 'ID não informado']);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM enderecos WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'msg' => 'Endereço removido']);
            break;
        
        case 'taxa':
            $bairro = $_GET['bairro'] ?? '';
            if (!$bairro) {
                echo json_encode(['taxa' => 0]);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT taxa_entrega FROM bairros WHERE LOWER(nome) LIKE LOWER(?)");
            $stmt->execute(['%' . $bairro . '%']);
            $result = $stmt->fetch();
            
            if ($result && isset($result['taxa_entrega'])) {
                echo json_encode(['taxa' => (float)$result['taxa_entrega']]);
            } else {
                echo json_encode(['taxa' => 5.00]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'msg' => 'Ação inválida']);
    }
    
} catch (Exception $e) {
    error_log('Erro em enderecos: ' . $e->getMessage());
    echo json_encode(['success' => false, 'msg' => 'Erro interno: ' . $e->getMessage()]);
}
