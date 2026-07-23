<?php
require_once __DIR__ . '/config.php';
require_post();

$input = get_json_input();
$mobile = trim($input['mobile'] ?? '');
$password = $input['password'] ?? '';

if (!validate_mobile($mobile)) {
    json_response(400, '请输入正确的手机号');
}
if (strlen($password) < 6) {
    json_response(400, '密码长度不能少于6位');
}

$user = db_fetch('SELECT id, password, name, status FROM users WHERE mobile = ?', [$mobile]);
if (!$user || !password_verify($password, $user['password'])) {
    json_response(401, '手机号或密码错误');
}
if ($user['status'] != 1) {
    json_response(403, '账号已被禁用');
}

// 更新最后登录时间
$pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

$token = $user['id'] . ':' . hash('sha256', $user['password'] . 'hnart_salt');
json_response(200, '登录成功', [
    'id' => $user['id'],
    'mobile' => $mobile,
    'name' => $user['name'],
    'token' => $token
]);
