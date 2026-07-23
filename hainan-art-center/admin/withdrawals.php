<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'withdrawals';
$pageTitle = '钱包提现管理';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update' && $id) {
    $status = $_POST['status'] ?? 'pending';
    $adminNote = $_POST['admin_note'] ?? '';
    $allowed = ['pending', 'approved', 'rejected'];
    if (!in_array($status, $allowed)) {
        $status = 'pending';
    }

    $record = db_fetch('SELECT * FROM withdrawals WHERE id = ?', [$id]);
    if ($record) {
        if ($status === 'rejected' && $record['status'] !== 'rejected') {
            // 驳回时退回余额
            $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$record['amount'], $record['user_id']]);
        } elseif ($status === 'approved' && $record['status'] === 'rejected') {
            // 重新通过时再次扣款
            $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')->execute([$record['amount'], $record['user_id']]);
        }
    }

    db_update('withdrawals', ['status' => $status, 'admin_note' => $adminNote], 'id = :id', [':id' => $id]);
    $_SESSION['flash_success'] = '提现状态更新成功';
    header('Location: withdrawals.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;

$where = '1=1';
$params = [];
if ($statusFilter && in_array($statusFilter, ['pending', 'approved', 'rejected'])) {
    $where .= ' AND w.status = :status';
    $params[':status'] = $statusFilter;
}
if ($search) {
    $where .= ' AND (u.mobile LIKE :search1 OR u.name LIKE :search2 OR w.real_name LIKE :search3)';
    $params[':search1'] = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
    $params[':search3'] = '%' . $search . '%';
}

$total = db_fetch("SELECT COUNT(*) AS c FROM withdrawals w LEFT JOIN users u ON w.user_id = u.id WHERE {$where}", $params)['c'] ?? 0;
$totalPages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$dataParams = array_merge($params, [':limit' => $perPage, ':offset' => $offset]);
$rows = db_fetch_all("SELECT w.*, u.mobile, u.name FROM withdrawals w LEFT JOIN users u ON w.user_id = u.id WHERE {$where} ORDER BY w.id DESC LIMIT :limit OFFSET :offset", $dataParams);

$detail = null;
if ($action === 'view' && $id) {
    $detail = db_fetch("SELECT w.*, u.mobile, u.name FROM withdrawals w LEFT JOIN users u ON w.user_id = u.id WHERE w.id = ?", [$id]);
}

function withdrawStatusBadge($status) {
    if ($status === 'pending') return '<span class="status-tag status-pending">待审核</span>';
    if ($status === 'approved') return '<span class="status-tag status-passed">已通过</span>';
    if ($status === 'rejected') return '<span class="status-tag status-rejected">已驳回</span>';
    return '<span class="status-tag">' . htmlspecialchars($status) . '</span>';
}

require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <h2>钱包提现管理</h2>
    <div class="search">
        <form method="GET" action="withdrawals.php">
            <input type="text" name="search" placeholder="搜索手机号/姓名/收款人..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="status" style="margin-left:8px;padding:6px 10px;border-radius:4px;border:1px solid var(--admin-border);">
                <option value="">全部状态</option>
                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>待审核</option>
                <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>已通过</option>
                <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>已驳回</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">搜索</button>
        </form>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php elseif ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($detail): ?>
<div class="admin-form">
    <h3 style="margin-bottom:20px;">提现详情</h3>
    <div class="form-row">
        <div class="form-group"><label>用户</label><p><?php echo htmlspecialchars(($detail['name'] ?: $detail['mobile']) . ' (' . $detail['mobile'] . ')'); ?></p></div>
        <div class="form-group"><label>提现金额</label><p style="font-size:18px;font-weight:700;color:var(--color-primary);">¥ <?php echo number_format($detail['amount'], 2); ?></p></div>
        <div class="form-group"><label>收款人</label><p><?php echo htmlspecialchars($detail['real_name']); ?></p></div>
        <div class="form-group"><label>开户银行</label><p><?php echo htmlspecialchars($detail['bank_name']); ?></p></div>
        <div class="form-group" style="grid-column:1/-1;"><label>银行卡号</label><p><?php echo htmlspecialchars($detail['bank_account']); ?></p></div>
        <div class="form-group"><label>申请时间</label><p><?php echo date('Y-m-d H:i', strtotime($detail['created_at'])); ?></p></div>
        <div class="form-group"><label>当前状态</label><p><?php echo withdrawStatusBadge($detail['status']); ?></p></div>
    </div>

    <form method="POST" action="withdrawals.php?action=update&id=<?php echo $id; ?>" style="margin-top:24px;padding-top:20px;border-top:1px solid var(--admin-border);">
        <div class="form-row">
            <div class="form-group">
                <label>审核状态</label>
                <select name="status">
                    <option value="pending" <?php echo $detail['status'] === 'pending' ? 'selected' : ''; ?>>待审核</option>
                    <option value="approved" <?php echo $detail['status'] === 'approved' ? 'selected' : ''; ?>>已通过</option>
                    <option value="rejected" <?php echo $detail['status'] === 'rejected' ? 'selected' : ''; ?>>已驳回</option>
                </select>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label>备注/驳回原因</label>
                <textarea name="admin_note"><?php echo htmlspecialchars($detail['admin_note'] ?? ''); ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">保存</button>
            <a href="withdrawals.php" class="btn">返回</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>用户</th>
                <th>提现金额</th>
                <th>收款人</th>
                <th>状态</th>
                <th>申请时间</th>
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
                    <td><?php echo htmlspecialchars($row['name'] ?: $row['mobile']); ?><br><small><?php echo htmlspecialchars($row['mobile']); ?></small></td>
                    <td>¥ <?php echo number_format($row['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($row['real_name']); ?></td>
                    <td><?php echo withdrawStatusBadge($row['status']); ?></td>
                    <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                    <td class="actions">
                        <a href="withdrawals.php?action=view&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info">审核</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <?php if ($i == $page): ?>
            <span class="current"><?php echo $i; ?></span>
        <?php else: ?>
            <a href="withdrawals.php?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
