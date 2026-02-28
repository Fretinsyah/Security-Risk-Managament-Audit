<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'srm-audit');

// Base path untuk Laragon subfolder
define('BASE_PATH', '/srm-audit');

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset('utf8mb4');
        if ($conn->connect_error) {
            die('Database connection failed: ' . $conn->connect_error);
        }
    }
    return $conn;
}

function sanitize($data) {
    $db = getDB();
    return $db->real_escape_string(trim($data));
}

function fetchAll($sql) {
    $db = getDB();
    $result = $db->query($sql);
    if (!$result) return [];
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function fetchOne($sql) {
    $db = getDB();
    $result = $db->query($sql);
    if (!$result) return null;
    return $result->fetch_assoc();
}

function execute($sql) {
    $db = getDB();
    $db->query($sql);
    return $db->insert_id;
}

function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y, H:i', strtotime($date));
}

function redirect($path) {
    header('Location: ' . BASE_PATH . $path);
    exit;
}
?>
