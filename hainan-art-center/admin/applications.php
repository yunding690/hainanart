<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'applications';
$pageTitle = '申请管理';

$type = $_GET['type'] ?? 'appraisal';
$allowedTypes = ['appraisal' => '鉴定申请', 'auction' => '上拍申请', 'exhibition' => '参展申请'];
if (!isset($allowedTypes[$type])) {
    $type = 'appraisal';
}
$table = $type . '_applications';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update' && $id) {
    $status = $_POST['status'] ?? 'pending';
    $adminNote = $_POST['admin_note'] ?? '';
    db_update($table, ['status' => $status, 'admin_note' => $adminNote], 'id = :id', [':id' => $id]);
    $_SESSION['flash_success'] = '状态更新成功';
    header('Location: applications.php?type=' . $type);
    exit;
}

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$where = '1=1';
$params = [];
if ($search) {
    $where = '(applicant_name LIKE :search1 OR phone LIKE :search2 OR item_name LIKE :search3)';
    $params[':search1'] = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
    $params[':search3'] = '%' . $search . '%';
}
$total = db_fetch("SELECT COUNT(*) AS c FROM `{$table}` WHERE {$where}", $params)['c'] ?? 0;
$totalPages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$dataParams = array_merge($params, [':limit' => $perPage, ':offset' => $offset]);
$rows = db_fetch_all("SELECT * FROM `{$table}` WHERE {$where} ORDER BY id DESC LIMIT :limit OFFSET :offset", $dataParams);

$detail = null;
if ($action === 'view' && $id) {
    $detail = db_fetch("SELECT * FROM `{$table}` WHERE id = ?", [$id]);
}

$statusOptions = [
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
$currentOptions = $statusOptions[$type] ?? [];

function statusBadge($val, $options = []) {
    $labels = [
        // 鉴定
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
        // 上拍
        'rejected' => '审核驳回',
        'approved' => '审核通过',
        'scheduling' => '待排期',
        'preparing' => '筹备中',
        'ready_auction' => '待开拍',
        'auctioning' => '进行中',
        'unsold_retry' => '流拍待重拍',
        'pending_settlement' => '待结算',
        'completed' => '完成',
        // 参展
        'pending_setup' => '待布展',
        'setting_up' => '布展中',
        'ready_open' => '布展完成待开展',
        'ongoing' => '展会进行中',
        'ended' => '展会结束',
        'pending_return' => '待展品退回',
        'settling' => '参展结算中',
        // 旧状态兼容
        'pending' => '待平台初审',
    ];
    $clsMap = [
        'pending_review' => 'pending',
        'first_rejected' => 'rejected',
        'review_rejected' => 'rejected',
        'rejected' => 'rejected',
        'unsold_retry' => 'rejected',
        'first_approved' => 'passed',
        'appraisal_passed' => 'passed',
        'cert_issued' => 'passed',
        'approved' => 'passed',
        'auctioning' => 'passed',
        'completed' => 'passed',
        'ongoing' => 'passed',
        'ended' => 'passed',
        'ready_open' => 'passed',
        'expert_pending' => 'pending',
        'expert_appraising' => 'pending',
        'appraisal_paused' => 'pending',
        'appraisal_reviewing' => 'pending',
        'cert_pending' => 'pending',
        'scheduling' => 'pending',
        'preparing' => 'pending',
        'ready_auction' => 'pending',
        'pending_settlement' => 'pending',
        'pending_setup' => 'pending',
        'setting_up' => 'pending',
        'pending_return' => 'pending',
        'settling' => 'pending',
        'pending' => 'pending',
    ];
    $label = $options[$val] ?? $labels[$val] ?? $val;
    $cls = $clsMap[$val] ?? '';
    return '<span class="status-tag' . ($cls ? ' status-' . $cls : '') . '">' . htmlspecialchars($label) . '</span>';
}

require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <h2>申请管理</h2>
    <div class="search">
        <form method="GET" action="applications.php">
            <input type="hidden" name="type" value="<?php echo $type; ?>">
            <input type="text" name="search" placeholder="搜索姓名/手机号/藏品..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-sm btn-primary">搜索</button>
        </form>
    </div>
</div>

<div style="margin-bottom:16px;">
    <?php foreach ($allowedTypes as $k => $label): ?>
        <a href="applications.php?type=<?php echo $k; ?>" class="btn btn-sm <?php echo $k === $type ? 'btn-primary' : ''; ?>" style="margin-right:8px;"><?php echo $label; ?></a>
    <?php endforeach; ?>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php elseif ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($detail): ?>
<div class="admin-form">
    <h3 style="margin-bottom:20px;">申请详情</h3>
    <div class="form-row">
        <div class="form-group"><label>申请人</label><p><?php echo htmlspecialchars($detail['applicant_name']); ?></p></div>
        <div class="form-group"><label>联系电话</label><p><?php echo htmlspecialchars($detail['phone']); ?></p></div>
        <?php if ($type === 'auction'): ?>
            <div class="form-group"><label>期望拍卖行</label><p><?php echo htmlspecialchars($detail['auction_house']); ?></p></div>
        <?php endif; ?>
        <?php if ($type === 'exhibition'): ?>
            <div class="form-group"><label>申请展览</label><p><?php echo htmlspecialchars($detail['exhibition_title']); ?></p></div>
        <?php endif; ?>
        <div class="form-group"><label>藏品名称</label><p><?php echo htmlspecialchars($detail['item_name']); ?></p></div>
        <div class="form-group"><label>藏品类别</label><p><?php echo htmlspecialchars($detail['category']); ?></p></div>
        <?php if (!empty($detail['reserve_price'])): ?>
            <div class="form-group"><label>期望起拍价</label><p><?php echo htmlspecialchars($detail['reserve_price']); ?></p></div>
        <?php endif; ?>
        <?php if (!empty($detail['cert_no'])): ?>
            <div class="form-group"><label>鉴定证书编号</label><p><?php echo htmlspecialchars($detail['cert_no']); ?></p></div>
        <?php endif; ?>
        <?php if (!empty($detail['id_card'])): ?>
            <div class="form-group"><label>身份证号</label><p><?php echo htmlspecialchars($detail['id_card']); ?></p></div>
        <?php endif; ?>
        <div class="form-group"><label>描述</label><p><?php echo nl2br(htmlspecialchars($detail['description'])); ?></p></div>
        <?php if (!empty($detail['images'])): ?>
            <div class="form-group" style="grid-column:1/-1;">
                <label>藏品图片</label>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <?php foreach (explode(',', $detail['images']) as $img): ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" style="max-width:200px;max-height:150px;border-radius:6px;">
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <form method="POST" action="applications.php?type=<?php echo $type; ?>&action=update&id=<?php echo $id; ?>" style="margin-top:24px;padding-top:20px;border-top:1px solid var(--admin-border);">
        <div class="form-row">
            <div class="form-group">
                <label>审核状态</label>
                <select name="status">
                    <?php foreach ($currentOptions as $k => $label): ?>
                        <option value="<?php echo $k; ?>" <?php echo (string)$detail['status'] === (string)$k ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label>备注/回复</label>
                <textarea name="admin_note"><?php echo htmlspecialchars($detail['admin_note'] ?? ''); ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">保存</button>
            <a href="applications.php?type=<?php echo $type; ?>" class="btn">返回</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>申请人</th>
                <th>联系电话</th>
                <th>藏品名称</th>
                <th>状态</th>
                <th>提交时间</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" style="text-align:center;">暂无数据</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['applicant_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                    <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                    <td><?php echo statusBadge($row['status'], $currentOptions); ?></td>
                    <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                    <td class="actions">
                        <a href="applications.php?type=<?php echo $type; ?>&action=view&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info">查看</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
