<?php
require_once __DIR__ . '/../config.php';

/**
 * 全局 PDO 连接
 */
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    if (headers_sent() || (defined('API_MODE') && API_MODE)) {
        json_response(500, '数据库连接失败：' . $e->getMessage());
    }
    exit('数据库连接失败，请检查 config.php 配置。');
}

/**
 * 通用查询辅助函数
 */
function db_query($sql, $params = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_fetch($sql, $params = []) {
    return db_query($sql, $params)->fetch();
}

function db_fetch_all($sql, $params = []) {
    return db_query($sql, $params)->fetchAll();
}

function db_insert($table, $data) {
    global $pdo;
    $fields = array_keys($data);
    $placeholders = array_map(function($f) { return ':' . $f; }, $fields);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $fields) . '`) VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);
    return $pdo->lastInsertId();
}

function db_update($table, $data, $where, $whereParams) {
    global $pdo;
    $set = [];
    foreach ($data as $k => $v) {
        $set[] = '`' . $k . '` = :' . $k;
    }
    $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $set) . ' WHERE ' . $where;
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($data, $whereParams));
    return $stmt->rowCount();
}

function db_delete($table, $where, $whereParams) {
    global $pdo;
    $sql = 'DELETE FROM `' . $table . '` WHERE ' . $where;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($whereParams);
    return $stmt->rowCount();
}

function db_exists($table, $where, $whereParams) {
    $row = db_fetch("SELECT 1 FROM `{$table}` WHERE {$where} LIMIT 1", $whereParams);
    return !empty($row);
}

/**
 * 生成总藏品持有关系的唯一随机编号
 * 格式：HN + 5-8 位随机数字，保证数据库唯一
 */
function generate_unique_collection_no() {
    do {
        $length = mt_rand(5, 8);
        $number = '';
        for ($i = 0; $i < $length; $i++) {
            $number .= mt_rand(0, 9);
        }
        $no = 'HN' . $number;
    } while (db_exists('user_collection_relations', 'unique_no = ?', [$no]));
    return $no;
}

/**
 * 状态标签映射
 */
function get_collection_status_labels() {
    return [
        'appraisal' => [
            'pending_review' => '待平台初审',
            'first_rejected' => '初审驳回',
            'first_approved' => '初审通过',
            'expert_pending' => '待专家接单',
            'expert_appraising' => '专家鉴定中',
            'appraisal_paused' => '鉴定暂缓',
            'appraisal_passed' => '鉴定通过',
            'appraisal_reviewing' => '鉴定复核中',
            'review_rejected' => '复核不通过',
            'cert_pending' => '证书待生成',
            'cert_issued' => '证书已发放',
        ],
        'auction' => [
            'pending_review' => '待平台初审',
            'rejected' => '审核驳回',
            'approved' => '审核通过',
            'scheduling' => '待排期',
            'preparing' => '筹备中',
            'ready_auction' => '待开拍',
            'auctioning' => '进行中',
            'unsold_retry' => '流拍待重拍',
            'pending_settlement' => '待结算',
            'completed' => '拍卖完成',
        ],
        'exhibition' => [
            'pending_review' => '待平台初审',
            'rejected' => '审核驳回',
            'approved' => '审核通过',
            'pending_setup' => '待布展',
            'setting_up' => '布展中',
            'ready_open' => '布展完成待开展',
            'ongoing' => '展会进行中',
            'ended' => '展会结束',
            'pending_return' => '待展品退回',
            'settling' => '参展结算中',
            'completed' => '参展完成',
        ],
    ];
}

/**
 * 根据用户申请记录计算某个藏品对该用户的状态
 * 若管理员在 user_collection_relations 中设置了持有状态，优先使用该状态
 * 未申请时返回状态为 not_applied，标签为「未申请」
 */
function get_user_collection_status($userId, $collectionName, $collectionId = null) {
    $labels = get_collection_status_labels();

    $tables = [
        'appraisal' => 'appraisal_applications',
        'auction' => 'auction_applications',
        'exhibition' => 'exhibition_applications',
    ];

    $result = [
        'appraisal_status' => 'not_applied',
        'appraisal_status_label' => '未申请',
        'auction_status' => 'not_applied',
        'auction_status_label' => '未申请',
        'exhibition_status' => 'not_applied',
        'exhibition_status_label' => '未申请',
        'exhibition_id' => null,
        'exhibition_title' => '',
    ];

    // 优先读取管理员在持有关系中设置的状态
    if ($collectionId) {
        $relation = db_fetch(
            'SELECT appraisal_status, auction_status, exhibition_status FROM user_collection_relations WHERE user_id = ? AND collection_id = ?',
            [$userId, $collectionId]
        );
        if ($relation) {
            foreach (['appraisal', 'auction', 'exhibition'] as $type) {
                $status = $relation[$type . '_status'];
                if (!empty($status)) {
                    $result[$type . '_status'] = $status;
                    $result[$type . '_status_label'] = $labels[$type][$status] ?? $status;
                }
            }
        }
    }

    foreach ($tables as $type => $table) {
        // 若管理员已设置该类型状态，则不再覆盖，但仍补充展览关联信息
        if ($collectionId && !empty($result[$type . '_status']) && $result[$type . '_status'] !== 'not_applied') {
            if ($type === 'exhibition') {
                $row = db_fetch(
                    "SELECT exhibition_id, exhibition_title FROM `{$table}` WHERE user_id = ? AND item_name = ? ORDER BY id DESC LIMIT 1",
                    [$userId, $collectionName]
                );
                if ($row) {
                    $result['exhibition_id'] = $row['exhibition_id'] ?? null;
                    $result['exhibition_title'] = $row['exhibition_title'] ?? '';
                }
            }
            continue;
        }

        $row = db_fetch(
            "SELECT * FROM `{$table}` WHERE user_id = ? AND item_name = ? ORDER BY id DESC LIMIT 1",
            [$userId, $collectionName]
        );
        if ($row) {
            $status = $row['status'];
            $result[$type . '_status'] = $status;
            $result[$type . '_status_label'] = $labels[$type][$status] ?? $status;
            if ($type === 'exhibition') {
                $result['exhibition_id'] = $row['exhibition_id'] ?? null;
                $result['exhibition_title'] = $row['exhibition_title'] ?? '';
            }
        }
    }

    return $result;
}
