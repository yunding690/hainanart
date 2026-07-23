<?php
require_once __DIR__ . '/config.php';

$user = auth_user();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $u = db_fetch('SELECT balance FROM users WHERE id = ?', [$user['id']]);
    json_response(200, 'success', ['balance' => floatval($u['balance'] ?? 0)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, '请求方式错误');
}

$input = get_json_input();
$action = $input['action'] ?? '';

if ($action !== 'withdraw') {
    json_response(400, '未知操作');
}

$amount = floatval($input['amount'] ?? 0);
$realName = trim($input['realName'] ?? '');
$bankName = trim($input['bankName'] ?? '');
$bankAccount = trim($input['bankAccount'] ?? '');

if ($amount <= 0) {
    json_response(400, '请输入正确的提现金额');
}
if ($realName === '' || $bankName === '' || $bankAccount === '') {
    json_response(400, '请完善提现账户信息');
}

try {
    $pdo->beginTransaction();
    $u = db_fetch('SELECT balance FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
    $balance = floatval($u['balance'] ?? 0);
    if ($balance < $amount) {
        $pdo->rollBack();
        json_response(400, '钱包余额不足');
    }

    db_update('users', ['balance' => $balance - $amount], 'id = :uid', [':uid' => $user['id']]);
    db_insert('withdrawals', [
        'user_id' => $user['id'],
        'amount' => $amount,
        'real_name' => $realName,
        'bank_name' => $bankName,
        'bank_account' => $bankAccount,
        'status' => 'pending'
    ]);
    $pdo->commit();
    json_response(200, '提现申请已提交，等待后台审核');
} catch (Exception $e) {
    $pdo->rollBack();
    json_response(500, '提现申请失败：' . $e->getMessage());
}
