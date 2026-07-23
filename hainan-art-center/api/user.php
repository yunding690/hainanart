<?php
require_once __DIR__ . '/config.php';

$user = auth_user();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $u = db_fetch('SELECT id, mobile, name, avatar, balance FROM users WHERE id = ?', [$user['id']]);
    json_response(200, 'success', [
        'id' => $u['id'],
        'mobile' => $u['mobile'],
        'name' => $u['name'],
        'avatar' => $u['avatar'] ?? '',
        'balance' => floatval($u['balance'] ?? 0)
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, '请求方式错误');
}

$input = get_json_input();
$action = $input['action'] ?? '';

if ($action === 'update') {
    $name = trim($input['name'] ?? '');
    $avatar = trim($input['avatar'] ?? '');
    $data = [];
    if ($name !== '') {
        $data['name'] = $name;
    }
    if ($avatar !== '') {
        $data['avatar'] = $avatar;
    }
    if (empty($data)) {
        json_response(400, '没有要修改的信息');
    }
    db_update('users', $data, 'id = :uid', [':uid' => $user['id']]);
    json_response(200, '资料更新成功');
}

if ($action === 'change_password') {
    $current = $input['currentPassword'] ?? '';
    $new = $input['newPassword'] ?? '';
    if ($current === '' || $new === '') {
        json_response(400, '请填写当前密码和新密码');
    }
    if (strlen($new) < 6) {
        json_response(400, '新密码长度不能少于6位');
    }
    $u = db_fetch('SELECT password FROM users WHERE id = ?', [$user['id']]);
    if (!password_verify($current, $u['password'])) {
        json_response(400, '当前密码不正确');
    }
    db_update('users', ['password' => password_hash($new, PASSWORD_DEFAULT)], 'id = :uid', [':uid' => $user['id']]);
    json_response(200, '密码修改成功，请重新登录');
}

json_response(400, '未知操作');
