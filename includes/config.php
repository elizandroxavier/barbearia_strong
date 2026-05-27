<?php
// ============================================================
//  CONFIGURAÇÕES DO SISTEMA
// ============================================================

define('DB_HOST',     'localhost');
define('DB_NAME',     'barbearia_noir');
define('DB_USER',     'root');       // ← Altere para seu usuário MySQL
define('DB_PASS',     '');           // ← Altere para sua senha MySQL
define('DB_CHARSET',  'utf8mb4');

define('SITE_NAME',   'Barbearia Noir');
// Ajuste para o caminho local do projeto em WAMP (pasta Projectos)
define('SITE_URL',    'http://localhost/Projectos/barbearia');

// Horários de funcionamento
define('HORA_INICIO', 8);   // 08:00
define('HORA_FIM',    19);  // 19:00 (último agendamento às 18:00 p/ serviços)
define('INTERVALO',   30);  // Slot de 30 minutos

// Quantos dias à frente pode agendar
define('DIAS_ANTECEDENCIA', 30);

session_start();

// ============================================================
//  CONEXÃO PDO
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['erro' => 'Falha na conexão com o banco de dados: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ============================================================
//  HELPERS DE AUTENTICAÇÃO
// ============================================================
function usuarioLogado(): bool {
    return isset($_SESSION['usuario_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'admin';
}

function requireLogin(): void {
    if (!usuarioLogado()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

// ============================================================
//  HELPER: Resposta JSON
// ============================================================
function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================
//  HELPER: Sanitização
// ============================================================
function sanitize(string $str): string {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}
