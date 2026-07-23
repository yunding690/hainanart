<?php
require_once __DIR__ . '/config.php';

$type = $_GET['type'] ?? '';

// 鉴定次数查询走 GET，其他提交必须 POST
if ($type !== 'appraisal_limits') {
    require_post();
    $input = get_json_input();
    $type = $input['type'] ?? '';
} else {
    $input = $_GET;
}
$user = null;
$token = $_SERVER['HTTP_X_TOKEN'] ?? '';
if (!empty($token)) {
    $parts = explode(':', $token);
    if (count($parts) === 2) {
        $userId = intval($parts[0]);
        $u = db_fetch('SELECT id, password, name FROM users WHERE id = ? AND status = 1', [$userId]);
        if ($u && hash_equals(hash('sha256', $u['password'] . 'hnart_salt'), $parts[1])) {
            $user = $u;
        }
    }
}

if (!$user) {
    json_response(401, '请先登录');
}

$allowed = ['appraisal', 'auction', 'exhibition', 'appraisal_limits'];
if (!in_array($type, $allowed)) {
    json_response(400, '非法申请类型');
}

// 鉴定申请频次限制检查与查询
function get_appraisal_limits($userId) {
    $dailyLimit = intval(db_fetch('SELECT cfg_value FROM settings WHERE cfg_key = ?', ['appraisal_daily_limit'])['cfg_value'] ?? 0);
    $weeklyLimit = intval(db_fetch('SELECT cfg_value FROM settings WHERE cfg_key = ?', ['appraisal_weekly_limit'])['cfg_value'] ?? 0);
    $dailyCount = intval(db_fetch('SELECT COUNT(*) AS c FROM appraisal_applications WHERE user_id = ? AND DATE(created_at) = CURDATE()', [$userId])['c'] ?? 0);
    $weeklyCount = intval(db_fetch('SELECT COUNT(*) AS c FROM appraisal_applications WHERE user_id = ? AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)', [$userId])['c'] ?? 0);
    return [
        'daily_limit' => $dailyLimit,
        'weekly_limit' => $weeklyLimit,
        'daily_count' => $dailyCount,
        'weekly_count' => $weeklyCount,
        'daily_remaining' => $dailyLimit > 0 ? max(0, $dailyLimit - $dailyCount) : null,
        'weekly_remaining' => $weeklyLimit > 0 ? max(0, $weeklyLimit - $weeklyCount) : null
    ];
}

if ($type === 'appraisal_limits') {
    json_response(200, 'success', get_appraisal_limits($user['id']));
}

$applicantName = trim($input['applicantName'] ?? '');
$phone = trim($input['phone'] ?? '');
$itemName = trim($input['itemName'] ?? '');
$category = trim($input['category'] ?? '');
$description = trim($input['description'] ?? '');
$images = $input['images'] ?? '';

if (!$applicantName || !$phone || !$itemName || !$category) {
    json_response(400, '请填写必填项');
}
if (!validate_mobile($phone)) {
    json_response(400, '请输入正确的手机号');
}

$data = [
    'user_id' => $user['id'],
    'applicant_name' => $applicantName,
    'phone' => $phone,
    'item_name' => $itemName,
    'category' => $category,
    'description' => $description,
    'images' => $images,
    'status' => 'pending_review'
];

if ($type === 'appraisal') {
    // 频次检查
    $limits = get_appraisal_limits($user['id']);
    if ($limits['daily_remaining'] === 0) {
        json_response(429, '您今日鉴定申请次数已达上限（' . $limits['daily_limit'] . '次），请明天再来');
    }
    if ($limits['weekly_remaining'] === 0) {
        json_response(429, '您本周鉴定申请次数已达上限（' . $limits['weekly_limit'] . '次），请下周再来');
    }
    $idCard = trim($input['idCard'] ?? '');
    $data['id_card'] = $idCard;
    db_insert('appraisal_applications', $data);
} elseif ($type === 'auction') {
    $data['auction_house'] = trim($input['auctionHouse'] ?? '');
    $data['reserve_price'] = trim($input['reservePrice'] ?? '');
    $data['cert_no'] = trim($input['certNo'] ?? '');
    db_insert('auction_applications', $data);
} elseif ($type === 'exhibition') {
    $exhibitionId = trim($input['exhibitionId'] ?? '');
    $exhibition = db_fetch('SELECT title FROM exhibitions WHERE id = ?', [$exhibitionId]);
    $data['exhibition_id'] = $exhibitionId;
    $data['exhibition_title'] = $exhibition['title'] ?? '';
    $data['cert_no'] = trim($input['certNo'] ?? '');
    db_insert('exhibition_applications', $data);
}

json_response(200, '申请提交成功，请耐心等待审核');
