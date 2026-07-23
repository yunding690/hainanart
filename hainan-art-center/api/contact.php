<?php
require_once __DIR__ . '/config.php';
require_post();

$input = get_json_input();
$name = trim($input['name'] ?? '');
$phone = trim($input['phone'] ?? '');
$content = trim($input['content'] ?? '');

if (!$name || !$phone || !$content) {
    json_response(400, '请填写所有必填项');
}
if (!validate_mobile($phone)) {
    json_response(400, '请输入正确的手机号');
}

$userId = null;
$token = $_SERVER['HTTP_X_TOKEN'] ?? '';
if (!empty($token)) {
    $parts = explode(':', $token);
    if (count($parts) === 2) {
        $u = db_fetch('SELECT id, password FROM users WHERE id = ? AND status = 1', [intval($parts[0])]);
        if ($u && hash_equals(hash('sha256', $u['password'] . 'hnart_salt'), $parts[1])) {
            $userId = $u['id'];
        }
    }
}

db_insert('contact_messages', [
    'user_id' => $userId,
    'name' => $name,
    'phone' => $phone,
    'content' => $content,
    'status' => 'unread'
]);

json_response(200, '留言提交成功，我们会尽快与您联系');
