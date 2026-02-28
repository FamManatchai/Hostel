<?php
// =====================================================
// Hostel Booking System - Config & DB Connection
// =====================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hostel_db');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// Database Connection (PDO)
// =====================================================
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// =====================================================
// Auth Helpers
// =====================================================
function requireLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: /hostel/login.php');
        exit;
    }
}

function getSetting($key, $default = '') {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function getHostelName() {
    return getSetting('hostel_name', 'หอพัก');
}

function getPromptPayNumber() {
    return getSetting('promptpay_number', '');
}

// =====================================================
// JSON Response Helper (for API)
// =====================================================
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================
// Date Helpers (Buddhist calendar)
// =====================================================
function toBuddhistYear($date) {
    if (!$date || $date === '0000-00-00') return '-';
    $ts = strtotime($date);
    $year = (int)date('Y', $ts) + 543;
    $month = date('n', $ts);
    $day = date('j', $ts);
    $months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    return $day . ' ' . $months[$month-1] . ' ' . $year;
}
