<?php
require_once __DIR__ . '/config.php';

$user = auth_user();

$rows = db_fetch_all(
    'SELECT ucr.collection_id AS all_collection_id, ac.*, ucr.unique_no AS id FROM all_collections ac
    INNER JOIN user_collection_relations ucr ON ac.id = ucr.collection_id
    WHERE ucr.user_id = ? AND ac.status = 1
    ORDER BY ac.sort_order, ac.id',
    [$user['id']]
);

foreach ($rows as &$row) {
    $status = get_user_collection_status($user['id'], $row['name'], $row['all_collection_id'] ?? null);
    $row = array_merge($row, $status);
}
unset($row);

json_response(200, 'success', $rows);
