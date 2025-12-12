<?php
require_once __DIR__ . '/env.php';

class Database {
    private $pdo;
    
    public function __construct() {
        try {
            $this->connectMySQL();
            
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log('Erro de conexão MySQL: ' . $e->getMessage());
            throw new Exception('Erro de conexão com o banco de dados MySQL: ' . $e->getMessage());
        }
    }
    
    private function connectMySQL() {
        $host = Env::get('DB_MYSQL_HOST');
        $port = Env::get('DB_MYSQL_PORT', '3306');
        $database = Env::get('DB_MYSQL_DATABASE');
        $username = Env::get('DB_MYSQL_USERNAME');
        $password = Env::get('DB_MYSQL_PASSWORD');
        
        if (empty($host) || empty($database) || empty($username)) {
            throw new PDOException('Credenciais MySQL não configuradas. Configure DB_MYSQL_HOST, DB_MYSQL_DATABASE, DB_MYSQL_USERNAME e DB_MYSQL_PASSWORD nos Secrets do Replit.');
        }
        
        $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";
        
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];
        
        $this->pdo = new PDO($dsn, $username, $password, $options);
        
        error_log('MySQL Hostgator conectado: ' . $host . '/' . $database);
    }
    
    public function pdo() {
        return $this->pdo;
    }
    
    public function getDriver() {
        return 'mysql';
    }
}
