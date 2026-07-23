<?php
require_once __DIR__ . '/config.php';

$user = auth_user();

$types = [
    ['key' => 'appraisal', 'table' => 'appraisal_applications', 'label' => '鉴定申请'],
    ['key' => 'auction', 'table' => 'auction_applications', 'label' => '上拍申请'],
    ['key' => 'exhibition', 'table' => 'exhibition_applications', 'label' => '参展申请'],
];

$list = [];
foreach ($types as $t) {
    $rows = db_fetch_all("SELECT * FROM `{$t['table']}` WHERE user_id = ? ORDER BY id DESC", [$user['id']]);
    foreach ($rows as $row) {
        $row['type'] = $t['key'];
        $row['type_label'] = $t['label'];
        $row['images'] = $row['images'] ? explode(',', $row['images']) : [];
        $list[] = $row;
    }
}

usort($list, function ($a, $b) {
    return strtotime($b['created_at']) <=> strtotime($a['created_at']);
});

json_response(200, 'success', $list);
