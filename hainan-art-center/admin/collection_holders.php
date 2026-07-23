<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'all_collections';
$pageTitle = '持有管理';

$collectionId = trim($_GET['id'] ?? '');
if (!$collectionId) {
    header('Location: all_collections.php');
    exit;
}

$collection = db_fetch('SELECT * FROM all_collections WHERE id = ?', [$collectionId]);
if (!$collection) {
    $_SESSION['flash_error'] = '藏品不存在';
    header('Location: all_collections.php');
    exit;
}

$labels = get_collection_status_labels();

$statusOptions = [
    'appraisal' => [
        '' => '按申请记录',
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
        '' => '按申请记录',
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
        '' => '按申请记录',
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

$users = db_fetch_all("SELECT id, name, mobile FROM users WHERE status = 1 ORDER BY id DESC");

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$relationId = intval($_POST['relation_id'] ?? ($_GET['relation_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'delete') {
        if ($relationId > 0) {
            $deleted = db_delete('user_collection_relations', 'id = :id AND collection_id = :collection_id', [
                ':id' => $relationId,
                ':collection_id' => $collectionId,
            ]);
            if ($deleted) {
                $_SESSION['flash_success'] = '删除持有人成功';
            } else {
                $_SESSION['flash_error'] = '删除失败，记录不存在';
            }
        } else {
            $_SESSION['flash_error'] = '参数错误';
        }
        header('Location: collection_holders.php?id=' . urlencode($collectionId));
        exit;
    }

    if ($action === 'add') {
        $addUserId = intval($_POST['user_id'] ?? 0);
        $addUniqueNo = trim($_POST['unique_no'] ?? '');
        if ($addUserId <= 0) {
            $_SESSION['flash_error'] = '请选择用户';
        } else {
            $exists = db_exists('user_collection_relations', 'user_id = :user_id AND collection_id = :collection_id', [
                ':user_id' => $addUserId,
                ':collection_id' => $collectionId,
            ]);
            if ($exists) {
                $_SESSION['flash_error'] = '该用户已持有此藏品，不能重复添加';
            } else {
                if ($addUniqueNo === '') {
                    $addUniqueNo = generate_unique_collection_no();
                } else {
                    $addUniqueNo = preg_replace('/[^A-Za-z0-9]/', '', $addUniqueNo);
                    if (strlen($addUniqueNo) > 20) {
                        $addUniqueNo = substr($addUniqueNo, 0, 20);
                    }
                    if ($addUniqueNo === '') {
                        $addUniqueNo = generate_unique_collection_no();
                    } else {
                        $noExists = db_exists('user_collection_relations', 'unique_no = ?', [$addUniqueNo]);
                        if ($noExists) {
                            $_SESSION['flash_error'] = '持有编号已存在，请更换或留空自动生成';
                            header('Location: collection_holders.php?id=' . urlencode($collectionId));
                            exit;
                        }
                    }
                }
                db_insert('user_collection_relations', [
                    'user_id' => $addUserId,
                    'collection_id' => $collectionId,
                    'unique_no' => $addUniqueNo,
                ]);
                $_SESSION['flash_success'] = '添加持有人成功';
            }
        }
        header('Location: collection_holders.php?id=' . urlencode($collectionId));
        exit;
    }

    $holders = $_POST['holders'] ?? [];
    foreach ($holders as $relationId => $statuses) {
        $relationId = intval($relationId);
        if ($relationId <= 0) continue;
        $update = [
            'appraisal_status' => !empty($statuses['appraisal_status']) ? trim($statuses['appraisal_status']) : null,
            'auction_status' => !empty($statuses['auction_status']) ? trim($statuses['auction_status']) : null,
            'exhibition_status' => !empty($statuses['exhibition_status']) ? trim($statuses['exhibition_status']) : null,
        ];
        db_update('user_collection_relations', $update, 'id = :id AND collection_id = :collection_id', [
            ':id' => $relationId,
            ':collection_id' => $collectionId,
        ]);
    }
    $_SESSION['flash_success'] = '保存成功';
    header('Location: collection_holders.php?id=' . urlencode($collectionId));
    exit;
}

$holders = db_fetch_all(
    'SELECT r.id AS relation_id, r.user_id, r.unique_no, r.appraisal_status, r.auction_status, r.exhibition_status,
            u.name AS user_name, u.mobile AS user_mobile
     FROM user_collection_relations r
     INNER JOIN users u ON r.user_id = u.id
     WHERE r.collection_id = ?
     ORDER BY r.id DESC',
    [$collectionId]
);

foreach ($holders as &$h) {
    $status = get_user_collection_status($h['user_id'], $collection['name'], $collectionId);
    $h['display_status'] = $status;
}
unset($h);

$message = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function statusClass($status) {
    $passed = ['first_approved', 'appraisal_passed', 'cert_issued', 'approved', 'auctioning', 'completed', 'ready_open', 'ongoing', 'ended'];
    $rejected = ['first_rejected', 'review_rejected', 'rejected', 'unsold_retry'];
    if (in_array($status, $passed, true)) return 'passed';
    if (in_array($status, $rejected, true)) return 'rejected';
    return 'pending';
}

require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <h2>持有管理：<?php echo htmlspecialchars($collection['name']); ?>（<?php echo htmlspecialchars($collectionId); ?>）</h2>
    <a href="all_collections.php" class="btn btn-sm btn-primary">返回总藏品列表</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php elseif ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="admin-form" style="margin-bottom:20px;">
    <h3 style="margin-bottom:15px;font-size:16px;">添加持有人</h3>
    <form method="POST" action="collection_holders.php?id=<?php echo urlencode($collectionId); ?>">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group" style="flex:2;">
                <label>选择用户</label>
                <select name="user_id" required>
                    <option value="">请选择用户</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo intval($u['id']); ?>">
                            <?php echo htmlspecialchars(($u['name'] ?: '未命名') . ' (' . $u['mobile'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex:1;">
                <label>持有编号（留空自动生成）</label>
                <input type="text" name="unique_no" maxlength="20" placeholder="例如 HN12345">
            </div>
            <div class="form-group" style="flex:0;display:flex;align-items:flex-end;">
                <button type="submit" class="btn btn-primary">添加持有人</button>
            </div>
        </div>
    </form>
</div>

<div class="admin-form" style="margin-bottom:20px;">
    <div class="form-row">
        <div class="form-group"><label>总藏品编号</label><input type="text" value="<?php echo htmlspecialchars($collection['id']); ?>" readonly></div>
        <div class="form-group"><label>藏品名称</label><input type="text" value="<?php echo htmlspecialchars($collection['name']); ?>" readonly></div>
        <div class="form-group"><label>类别</label><input type="text" value="<?php echo htmlspecialchars($collection['category'] ?? '-'); ?>" readonly></div>
        <div class="form-group"><label>当前持有人数</label><input type="text" value="<?php echo count($holders); ?>" readonly></div>
    </div>
</div>

<form method="POST" action="collection_holders.php?id=<?php echo urlencode($collectionId); ?>">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>用户</th>
                    <th>持有编号</th>
                    <th>当前鉴定状态</th>
                    <th>当前上拍状态</th>
                    <th>当前参展状态</th>
                    <th>设置鉴定状态</th>
                    <th>设置上拍状态</th>
                    <th>设置参展状态</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($holders)): ?>
                    <tr><td colspan="9" style="text-align:center;">暂无持有人</td></tr>
                <?php else: ?>
                    <?php foreach ($holders as $h): ?>
                    <tr>
                        <td>
                            <a href="user_view.php?id=<?php echo intval($h['user_id']); ?>">
                                <?php echo htmlspecialchars($h['user_name'] ?: $h['user_mobile']); ?>
                            </a>
                            <br><span style="font-size:12px;color:var(--color-text-secondary);"><?php echo htmlspecialchars($h['user_mobile']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($h['unique_no'] ?? '-'); ?></td>
                        <td>
                            <span class="status-tag status-<?php echo statusClass($h['display_status']['appraisal_status']); ?>">
                                <?php echo htmlspecialchars($h['display_status']['appraisal_status_label']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-tag status-<?php echo statusClass($h['display_status']['auction_status']); ?>">
                                <?php echo htmlspecialchars($h['display_status']['auction_status_label']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-tag status-<?php echo statusClass($h['display_status']['exhibition_status']); ?>">
                                <?php echo htmlspecialchars($h['display_status']['exhibition_status_label']); ?>
                            </span>
                        </td>
                        <td>
                            <select name="holders[<?php echo intval($h['relation_id']); ?>][appraisal_status]">
                                <?php foreach ($statusOptions['appraisal'] as $k => $v): ?>
                                    <option value="<?php echo htmlspecialchars($k); ?>" <?php echo ($h['appraisal_status'] ?? '') === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($v); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="holders[<?php echo intval($h['relation_id']); ?>][auction_status]">
                                <?php foreach ($statusOptions['auction'] as $k => $v): ?>
                                    <option value="<?php echo htmlspecialchars($k); ?>" <?php echo ($h['auction_status'] ?? '') === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($v); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="holders[<?php echo intval($h['relation_id']); ?>][exhibition_status]">
                                <?php foreach ($statusOptions['exhibition'] as $k => $v): ?>
                                    <option value="<?php echo htmlspecialchars($k); ?>" <?php echo ($h['exhibition_status'] ?? '') === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($v); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <a href="collection_holders.php?id=<?php echo urlencode($collectionId); ?>&action=delete&relation_id=<?php echo intval($h['relation_id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('确定删除该持有人？此操作不可恢复。')">删除</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($holders)): ?>
    <div class="form-actions" style="margin-top:20px;">
        <button type="submit" class="btn btn-primary">保存设置</button>
        <a href="all_collections.php" class="btn">返回</a>
    </div>
    <?php endif; ?>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
