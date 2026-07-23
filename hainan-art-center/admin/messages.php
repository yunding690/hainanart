<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'messages';
$pageTitle = '在线留言';

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

if ($action === 'mark_read' && $id) {
    db_update('contact_messages', ['status' => 'read'], 'id = :id', [':id' => $id]);
    $_SESSION['flash_success'] = '已标记为已读';
    header('Location: messages.php');
    exit;
}

if ($action === 'delete' && $id) {
    db_delete('contact_messages', 'id = :id', [':id' => $id]);
    $_SESSION['flash_success'] = '删除成功';
    header('Location: messages.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$where = '1=1';
$params = [];
if ($search) {
    $where = '(name LIKE :search1 OR phone LIKE :search2 OR content LIKE :search3)';
    $params[':search1'] = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
    $params[':search3'] = '%' . $search . '%';
}
$total = db_fetch("SELECT COUNT(*) AS c FROM contact_messages WHERE {$where}", $params)['c'] ?? 0;
$totalPages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$dataParams = array_merge($params, [':limit' => $perPage, ':offset' => $offset]);
$rows = db_fetch_all("SELECT * FROM contact_messages WHERE {$where} ORDER BY id DESC LIMIT :limit OFFSET :offset", $dataParams);

require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <h2>在线留言</h2>
    <div class="search">
        <form method="GET" action="messages.php">
            <input type="text" name="search" placeholder="搜索姓名/手机号/内容..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-sm btn-primary">搜索</button>
        </form>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>姓名</th>
                <th>手机号</th>
                <th>留言内容</th>
                <th>状态</th>
                <th>提交时间</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" style="text-align:center;">暂无留言</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                    <td><?php echo mb_substr(htmlspecialchars($row['content']), 0, 40); ?>...</td>
                    <td><?php echo $row['status'] === 'unread' ? '<span class="status-tag status-unread">未读</span>' : '<span class="status-tag status-read">已读</span>'; ?></td>
                    <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                    <td class="actions">
                        <?php if ($row['status'] === 'unread'): ?>
                            <a href="messages.php?action=mark_read&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">标已读</a>
                        <?php endif; ?>
                        <a href="messages.php?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('确定删除？')">删除</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
