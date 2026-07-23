<?php
require_once __DIR__ . '/config.php';

$type = $_GET['type'] ?? '';
$allowed = ['banners', 'announcements', 'stats', 'exhibitions', 'exhibition', 'collections', 'collection', 'collection_search', 'auction_houses', 'partners', 'settings'];
if (!in_array($type, $allowed)) {
    json_response(400, '非法数据类型');
}

switch ($type) {
    case 'banners':
        $data = db_fetch_all('SELECT * FROM banners WHERE status = 1 ORDER BY sort_order, id');
        break;
    case 'announcements':
        $data = db_fetch_all('SELECT * FROM announcements WHERE status = 1 ORDER BY sort_order, id DESC LIMIT 10');
        break;
    case 'stats':
        $data = db_fetch_all('SELECT label, value, icon FROM stats WHERE status = 1 ORDER BY sort_order');
        break;
    case 'exhibitions':
        $status = $_GET['status'] ?? 'all';
        if (in_array($status, ['ongoing', 'upcoming', 'ended'])) {
            $data = db_fetch_all('SELECT * FROM exhibitions WHERE status = ? AND status_flag = 1 ORDER BY sort_order, id', [$status]);
        } else {
            $data = db_fetch_all('SELECT * FROM exhibitions WHERE status_flag = 1 ORDER BY sort_order, id');
        }
        break;
    case 'exhibition':
        $id = $_GET['id'] ?? '';
        $data = db_fetch('SELECT * FROM exhibitions WHERE id = ? AND status_flag = 1', [$id]);
        break;
    case 'collections':
        $exhibitionId = $_GET['exhibition_id'] ?? '';
        $keyword = $_GET['keyword'] ?? '';
        $category = $_GET['category'] ?? '';
        $where = 'status = 1';
        $params = [];
        if ($exhibitionId) {
            $where .= ' AND exhibition_id = ?';
            $params[] = $exhibitionId;
        }
        if ($category) {
            $where .= ' AND category = ?';
            $params[] = $category;
        }
        if ($keyword) {
            $where .= ' AND (id LIKE ? OR name LIKE ?)';
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
        }
        $data = db_fetch_all("SELECT * FROM collections WHERE {$where} ORDER BY sort_order, id", $params);
        break;
    case 'collection':
        $id = $_GET['id'] ?? '';
        $source = $_GET['source'] ?? 'collection';
        if ($source === 'all') {
            $no = $_GET['no'] ?? $id;
            $relation = db_fetch('SELECT * FROM user_collection_relations WHERE unique_no = ?', [$no]);
            if (!$relation) {
                $data = null;
            } else {
                $data = db_fetch('SELECT * FROM all_collections WHERE id = ? AND status = 1', [$relation['collection_id']]);
                if ($data) {
                    $status = get_user_collection_status($relation['user_id'], $data['name'], $relation['collection_id']);
                    $data = array_merge($data, $status);
                    $data['id'] = $relation['unique_no'];
                    $data['all_collection_id'] = $relation['collection_id'];
                    $data['owner_user_id'] = $relation['user_id'];
                }
            }
        } else {
            $data = db_fetch('SELECT * FROM collections WHERE id = ? AND status = 1', [$id]);
            if ($data) {
                $appraisalMap = ['none' => '未鉴定', 'pending' => '审核中', 'passed' => '已通过'];
                $exhibitionMap = ['stored' => '库藏中', 'displayed' => '展览中', 'applying' => '申请中', 'rejected' => '未通过', 'not' => '未展出'];
                $auctionMap = ['not' => '未上拍', 'auctioned' => '已上拍', 'applying' => '申请中', 'rejected' => '未通过'];
                $data['appraisal_status'] = $data['appraisal_status'] ?: 'none';
                $data['appraisal_status_label'] = $appraisalMap[$data['appraisal_status']] ?? '未鉴定';
                $data['exhibition_status'] = $data['exhibition_status'] ?: 'stored';
                $data['exhibition_status_label'] = $exhibitionMap[$data['exhibition_status']] ?? '库藏中';
                $data['auction_status'] = $data['auction_status'] ?: 'not';
                $data['auction_status_label'] = $auctionMap[$data['auction_status']] ?? '未上拍';
            } else {
                $data = db_fetch('SELECT * FROM all_collections WHERE id = ? AND status = 1', [$id]);
                if ($data) {
                    $appraisalMap = ['none' => '未鉴定', 'pending' => '审核中', 'passed' => '已通过'];
                    $exhibitionMap = ['stored' => '库藏中', 'applying' => '申请中', 'displayed' => '展览中', 'rejected' => '未通过'];
                    $auctionMap = ['not' => '未上拍', 'applying' => '申请中', 'auctioned' => '已上拍', 'rejected' => '未通过'];
                    $data['appraisal_status'] = $data['global_appraisal_status'] ?? 'none';
                    $data['appraisal_status_label'] = $appraisalMap[$data['global_appraisal_status'] ?? 'none'] ?? '未鉴定';
                    $data['exhibition_status'] = $data['global_exhibition_status'] ?? 'stored';
                    $data['exhibition_status_label'] = $exhibitionMap[$data['global_exhibition_status'] ?? 'stored'] ?? '库藏中';
                    $data['auction_status'] = $data['global_auction_status'] ?? 'not';
                    $data['auction_status_label'] = $auctionMap[$data['global_auction_status'] ?? 'not'] ?? '未上拍';
                    $data['exhibition_id'] = null;
                    $data['exhibition_title'] = '';
                    $data['is_all_collection'] = 1;
                }
            }
        }
        break;
    case 'collection_search':
        $keyword = $_GET['keyword'] ?? '';
        if (!$keyword) {
            $data = [];
        } else {
            // 优先按持有编号查询
            $relation = db_fetch('SELECT * FROM user_collection_relations WHERE unique_no = ?', [$keyword]);
            if ($relation) {
                $row = db_fetch('SELECT * FROM all_collections WHERE id = ? AND status = 1', [$relation['collection_id']]);
                if ($row) {
                    $status = get_user_collection_status($relation['user_id'], $row['name'], $relation['collection_id']);
                    $row = array_merge($row, $status);
                    $row['query_type'] = 'unique_no';
                    $row['unique_no'] = $relation['unique_no'];
                    $row['all_collection_id'] = $relation['collection_id'];
                    $row['is_all_collection'] = 1;
                    $data = [$row];
                } else {
                    $data = [];
                }
            } else {
                // 再按总藏品编号精确查询
                $row = db_fetch('SELECT * FROM all_collections WHERE id = ? AND status = 1', [$keyword]);
                if ($row) {
                    $appraisalMap = ['none' => '未鉴定', 'pending' => '审核中', 'passed' => '已通过'];
                    $exhibitionMap = ['stored' => '库藏中', 'applying' => '申请中', 'displayed' => '展览中', 'rejected' => '未通过'];
                    $auctionMap = ['not' => '未上拍', 'applying' => '申请中', 'auctioned' => '已上拍', 'rejected' => '未通过'];
                    $row['global_appraisal_status_label'] = $appraisalMap[$row['global_appraisal_status'] ?? 'none'] ?? '未鉴定';
                    $row['global_exhibition_status_label'] = $exhibitionMap[$row['global_exhibition_status'] ?? 'stored'] ?? '库藏中';
                    $row['global_auction_status_label'] = $auctionMap[$row['global_auction_status'] ?? 'not'] ?? '未上拍';
                    $row['query_type'] = 'all_collection';
                    $row['is_all_collection'] = 1;
                    $data = [$row];
                } else {
                    // 最后按名称模糊查询
                    $data = db_fetch_all(
                        "SELECT id, name, category, image, dimensions, estimated_price, price, description, sort_order, status, global_appraisal_status, global_exhibition_status, global_auction_status, 'all_collection' AS query_type, 1 AS is_all_collection FROM all_collections WHERE status = 1 AND name LIKE ? ORDER BY sort_order, id",
                        ["%$keyword%"]
                    );
                    $appraisalMap = ['none' => '未鉴定', 'pending' => '审核中', 'passed' => '已通过'];
                    $exhibitionMap = ['stored' => '库藏中', 'applying' => '申请中', 'displayed' => '展览中', 'rejected' => '未通过'];
                    $auctionMap = ['not' => '未上拍', 'applying' => '申请中', 'auctioned' => '已上拍', 'rejected' => '未通过'];
                    foreach ($data as &$row) {
                        $row['global_appraisal_status_label'] = $appraisalMap[$row['global_appraisal_status'] ?? 'none'] ?? '未鉴定';
                        $row['global_exhibition_status_label'] = $exhibitionMap[$row['global_exhibition_status'] ?? 'stored'] ?? '库藏中';
                        $row['global_auction_status_label'] = $auctionMap[$row['global_auction_status'] ?? 'not'] ?? '未上拍';
                    }
                    unset($row);
                }
            }
        }
        break;
    case 'auction_houses':
        $data = db_fetch_all('SELECT * FROM auction_houses WHERE status = 1 ORDER BY sort_order, id');
        break;
    case 'partners':
        $data = db_fetch_all('SELECT * FROM partners WHERE status = 1 ORDER BY sort_order, id');
        break;
    case 'settings':
        $settings = db_fetch_all('SELECT cfg_key, cfg_value FROM settings');
        $data = [];
        foreach ($settings as $s) {
            $data[$s['cfg_key']] = $s['cfg_value'];
        }
        break;
    default:
        $data = [];
}

json_response(200, 'success', $data);
