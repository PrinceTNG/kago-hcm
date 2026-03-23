<?php
/**
 * Kago HC - Database Configuration
 * Uses the same HumanCapital database as build12/employer (humancapital2).
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'humancapital2');

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->connection->connect_error) {
            die("Database connection failed: " . $this->connection->connect_error);
        }
        
        $this->connection->set_charset("utf8mb4");
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    public function query($sql) {
        return $this->connection->query($sql);
    }

    public function prepare($sql) {
        return $this->connection->prepare($sql);
    }

    public function escape($string) {
        return $this->connection->real_escape_string($string);
    }

    public function lastInsertId() {
        return $this->connection->insert_id;
    }

    public function error() {
        return $this->connection->error;
    }
}

// Helper functions
function redirect($url) {
    header("Location: $url");
    exit;
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

function getInitials($firstName, $lastName) {
    return strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
}

function calculateProgress($current, $target) {
    if ($target == 0) return 0;
    return min(100, round(($current / $target) * 100, 1));
}

function getRatingColor($rating) {
    if ($rating >= 4.5) return 'success';
    if ($rating >= 3.5) return 'brand';
    if ($rating >= 2.5) return 'warning';
    return 'error';
}

function getStatusBadgeClass($status) {
    $classes = [
        'active' => 'bg-success-100 text-success-700',
        'completed' => 'bg-brand-100 text-brand-700',
        'in_progress' => 'bg-blue-light-100 text-blue-light-700',
        'pending' => 'bg-warning-100 text-warning-700',
        'pending_approval' => 'bg-warning-100 text-warning-700',
        'draft' => 'bg-gray-100 text-gray-700',
        'cancelled' => 'bg-error-100 text-error-700',
        'on_track' => 'bg-success-100 text-success-700',
        'at_risk' => 'bg-warning-100 text-warning-700',
        'behind' => 'bg-error-100 text-error-700'
    ];
    return $classes[$status] ?? 'bg-gray-100 text-gray-700';
}
?>