<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';

define('API_MODE', true);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Token, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

function json_response($code, $msg, $data = null) {
    http_response_code($code);
    echo json_encode(['code' => $code, 'msg' => $msg, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function require_post() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(405, '请求方式错误');
    }
}

function get_json_input() {
    // 优先使用 chat.php 中预读取的缓存（php://input 只能读一次）
    if (isset($GLOBALS['_cached_input'])) {
        return json_decode($GLOBALS['_cached_input'], true) ?: [];
    }
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?: [];
}

function validate_mobile($mobile) {
    return preg_match('/^1[3-9]\d{9}$/', $mobile);
}

function auth_user_optional() {
    $headers = getallheaders();
    $token = $_SERVER['HTTP_X_TOKEN'] ?? $headers['X-Token'] ?? '';
    if (empty($token)) return null;
    $parts = explode(':', $token);
    if (count($parts) !== 2) return null;
    $userId = intval($parts[0]);
    $hash = $parts[1];
    $user = db_fetch('SELECT id, mobile, name, password FROM users WHERE id = ? AND status = 1', [$userId]);
    if (!$user) return null;
    $expected = hash('sha256', $user['password'] . 'hnart_salt');
    if (!hash_equals($expected, $hash)) return null;
    return $user;
}

function auth_user() {
    $user = auth_user_optional();
    if (!$user) {
        json_response(401, '请先登录');
    }
    return $user;
}
