<?php
require_once __DIR__ . '/config.php';
require_post();

$input = get_json_input();
$mobile = trim($input['mobile'] ?? '');
$password = $input['password'] ?? '';
$name = trim($input['name'] ?? '');

if (!validate_mobile($mobile)) {
    json_response(400, '请输入正确的手机号');
}
if (strlen($password) < 6) {
    json_response(400, '密码长度不能少于6位');
}

if (db_exists('users', 'mobile = ?', [$mobile])) {
    json_response(400, '该手机号已注册');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$userId = db_insert('users', [
    'mobile' => $mobile,
    'password' => $hash,
    'name' => $name
]);

$token = $userId . ':' . hash('sha256', $hash . 'hnart_salt');
json_response(200, '注册成功', [
    'id' => $userId,
    'mobile' => $mobile,
    'name' => $name,
    'token' => $token
]);
