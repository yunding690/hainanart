<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'all_collections';
$pageTitle = '总藏品管理';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? '';
$message = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function handleUpload($field) {
    if (!empty($_FILES[$field]['tmp_name'])) {
        $file = $_FILES[$field];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        if (in_array($ext, $allowed)) {
            $dir = UPLOAD_DIR . date('Y-m-d') . '/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $filename = uniqid() . '.' . $ext;
            $path = $dir . $filename;
            if (move_uploaded_file($file['tmp_name'], $path)) {
                return UPLOAD_URL . date('Y-m-d') . '/' . $filename;
            }
        }
    }
    return null;
}

function getOwners($collectionId) {
    return db_fetch_all(
        'SELECT u.id, u.name, u.mobile FROM users u INNER JOIN user_collection_relations r ON u.id = r.user_id WHERE r.collection_id = ? ORDER BY u.id',
        [$collectionId]
    );
}

function saveOwners($collectionId, $ownerIds) {
    $existing = db_fetch_all(
        'SELECT user_id, unique_no FROM user_collection_relations WHERE collection_id = ?',
        [$collectionId]
    );
    $existingMap = [];
    foreach ($existing as $row) {
        $existingMap[intval($row['user_id'])] = $row['unique_no'];
    }
    db_delete('user_collection_relations', 'collection_id = ?', [$collectionId]);
    $inserted = [];
    foreach ($ownerIds as $uid) {
        $uid = intval($uid);
        if ($uid > 0 && !in_array($uid, $inserted)) {
            $uniqueNo = $existingMap[$uid] ?? generate_unique_collection_no();
            db_insert('user_collection_relations', [
                'user_id' => $uid,
                'collection_id' => $collectionId,
                'unique_no' => $uniqueNo,
            ]);
            $inserted[] = $uid;
        }
    }
}

$record = null;
$ownerIds = [];
if ($action === 'edit' && $id) {
    $record = db_fetch('SELECT * FROM all_collections WHERE id = ?', [$id]);
    if ($record) {
        foreach (getOwners($id) as $o) {
            $ownerIds[] = $o['id'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id' => trim($_POST['id'] ?? ''),
        'name' => trim($_POST['name'] ?? ''),
        'category' => trim($_POST['category'] ?? ''),
        'dimensions' => trim($_POST['dimensions'] ?? ''),
        'entry_time' => trim($_POST['entry_time'] ?? '') ?: null,
        'entry_hash' => trim($_POST['entry_hash'] ?? ''),
        'estimated_price' => trim($_POST['estimated_price'] ?? ''),
        'price' => trim($_POST['price'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'sort_order' => intval($_POST['sort_order'] ?? 0),
        'status' => isset($_POST['status']) ? 1 : 0,
        'global_appraisal_status' => trim($_POST['global_appraisal_status'] ?? 'none'),
        'global_exhibition_status' => trim($_POST['global_exhibition_status'] ?? 'stored'),
        'global_auction_status' => trim($_POST['global_auction_status'] ?? 'not'),
    ];
    if (empty($data['id']) || empty($data['name'])) {
        $error = '藏品编号和名称不能为空';
    } else {
        $uploaded = handleUpload('image');
        if ($uploaded) {
            $data['image'] = $uploaded;
        }
        $ownerIds = $_POST['owner_ids'] ?? [];
        if (!is_array($ownerIds)) $ownerIds = [$ownerIds];

        if ($action === 'add') {
            if (db_exists('all_collections', 'id = ?', [$data['id']])) {
                $error = '藏品编号已存在';
            } else {
                try {
                    db_insert('all_collections', $data);
                    saveOwners($data['id'], $ownerIds);
                    $_SESSION['flash_success'] = '添加成功';
                    header('Location: all_collections.php');
                    exit;
                } catch (Exception $e) {
                    $error = '添加失败：' . $e->getMessage();
                }
            }
        } elseif ($action === 'edit') {
            try {
                $pkId = $data['id'];
                unset($data['id']);
                db_update('all_collections', $data, 'id = :pk', [':pk' => $id]);
                saveOwners($id, $ownerIds);
                $_SESSION['flash_success'] = '保存成功';
                header('Location: all_collections.php');
                exit;
            } catch (Exception $e) {
                $error = '保存失败：' . $e->getMessage();
            }
        }
    }
}

if ($action === 'delete' && $id) {
    try {
        db_delete('all_collections', 'id = ?', [$id]);
        db_delete('user_collection_relations', 'collection_id = ?', [$id]);
        $_SESSION['flash_success'] = '删除成功';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = '删除失败：' . $e->getMessage();
    }
    header('Location: all_collections.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$where = '1=1';
$params = [];
$searchRelation = null;

if ($search) {
    // 优先按持有编号精确查询
    $searchRelation = db_fetch('SELECT * FROM user_collection_relations WHERE unique_no = ?', [$search]);
    if ($searchRelation) {
        $where = 'id = :id';
        $params = [':id' => $searchRelation['collection_id']];
    } else {
        $where = '(id LIKE :search1 OR name LIKE :search2 OR category LIKE :search3)';
        $params[':search1'] = '%' . $search . '%';
        $params[':search2'] = '%' . $search . '%';
        $params[':search3'] = '%' . $search . '%';
    }
}
$total = db_fetch("SELECT COUNT(*) AS c FROM all_collections WHERE {$where}", $params)['c'] ?? 0;
$totalPages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$dataParams = array_merge($params, [':limit' => $perPage, ':offset' => $offset]);
$rows = db_fetch_all("SELECT * FROM all_collections WHERE {$where} ORDER BY sort_order, id LIMIT :limit OFFSET :offset", $dataParams);

$users = db_fetch_all("SELECT id, name, mobile FROM users WHERE status = 1 ORDER BY id DESC");

require __DIR__ . '/includes/header.php';

function statusBadge($val) {
    if ($val === '1' || $val === 1) return '<span class="status-tag status-passed">启用</span>';
    if ($val === '0' || $val === 0) return '<span class="status-tag status-rejected">禁用</span>';
    return '<span class="status-tag">' . htmlspecialchars($val) . '</span>';
}

function cellValue($row, $field) {
    if ($field === 'image') {
        return $row[$field] ? '<img src="' . htmlspecialchars($row[$field]) . '" alt="" style="max-width:80px;max-height:60px;border-radius:6px;">' : '-';
    }
    if ($field === 'status') {
        return statusBadge($row[$field]);
    }
    return htmlspecialchars($row[$field] ?? '-');
}

function userStatusClass($status) {
    $passed = ['first_approved', 'appraisal_passed', 'cert_issued', 'approved', 'auctioning', 'completed', 'ready_open', 'ongoing', 'ended', 'completed'];
    $rejected = ['first_rejected', 'review_rejected', 'rejected', 'unsold_retry'];
    if (in_array($status, $passed, true)) return 'passed';
    if (in_array($status, $rejected, true)) return 'rejected';
    return 'pending';
}

function collectionStatusBadges($row, $searchRelation) {
    $globalLabels = [
        'appraisal' => ['none' => '未鉴定', 'pending' => '审核中', 'passed' => '已通过'],
        'auction' => ['not' => '未上拍', 'applying' => '申请中', 'auctioned' => '已上拍', 'rejected' => '未通过'],
        'exhibition' => ['stored' => '库藏中', 'applying' => '申请中', 'displayed' => '展览中', 'rejected' => '未通过'],
    ];
    if ($searchRelation) {
        $status = get_user_collection_status($searchRelation['user_id'], $row['name'], $row['id']);
        return sprintf(
            '<span class="status-tag status-%s">%s</span> <span class="status-tag status-%s">%s</span> <span class="status-tag status-%s">%s</span>',
            userStatusClass($status['appraisal_status']), htmlspecialchars($status['appraisal_status_label']),
            userStatusClass($status['auction_status']), htmlspecialchars($status['auction_status_label']),
            userStatusClass($status['exhibition_status']), htmlspecialchars($status['exhibition_status_label'])
        );
    }
    $a = htmlspecialchars($globalLabels['appraisal'][$row['global_appraisal_status'] ?? 'none'] ?? '未鉴定');
    $b = htmlspecialchars($globalLabels['auction'][$row['global_auction_status'] ?? 'not'] ?? '未上拍');
    $c = htmlspecialchars($globalLabels['exhibition'][$row['global_exhibition_status'] ?? 'stored'] ?? '库藏中');
    return "<span class=\"status-tag\">{$a}</span> <span class=\"status-tag\">{$b}</span> <span class=\"status-tag\">{$c}</span>";
}
?>

<div class="admin-toolbar">
    <h2>总藏品管理</h2>
    <div class="search">
        <form method="GET" action="all_collections.php">
            <input type="text" name="search" placeholder="搜索总编号/持有编号/名称/类别..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-sm btn-primary">搜索</button>
            <a href="all_collections.php?action=add" class="btn btn-sm btn-success">+ 新增总藏品</a>
        </form>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php elseif ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<form method="POST" enctype="multipart/form-data" class="admin-form" action="all_collections.php?action=<?php echo $action; ?><?php echo $id ? '&id=' . urlencode($id) : ''; ?>">
    <div class="form-row">
        <div class="form-group">
            <label>藏品编号 <span class="required">*</span></label>
            <input type="text" name="id" value="<?php echo htmlspecialchars($record['id'] ?? ''); ?>" <?php echo $action === 'edit' ? 'readonly' : ''; ?> required>
        </div>
        <div class="form-group">
            <label>藏品名称 <span class="required">*</span></label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($record['name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>藏品类别</label>
            <select name="category">
                <?php foreach (['瓷器'=>'瓷器','书画'=>'书画','玉器'=>'玉器','油画'=>'油画','沉香'=>'沉香','杂项'=>'杂项','织绣'=>'织绣','钱币'=>'钱币'] as $k => $v): ?>
                    <option value="<?php echo $k; ?>" <?php echo ($record['category'] ?? '') === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>藏品图片</label>
            <input type="file" name="image" accept="image/*">
            <?php if (!empty($record['image'])): ?>
                <img class="preview" src="<?php echo htmlspecialchars($record['image']); ?>" alt="">
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label>尺寸</label>
            <input type="text" name="dimensions" value="<?php echo htmlspecialchars($record['dimensions'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>录入时间</label>
            <input type="date" name="entry_time" value="<?php echo htmlspecialchars($record['entry_time'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>录入时间哈希</label>
            <div style="display:flex;gap:8px;">
                <input type="text" name="entry_hash" id="entryHashInput" value="<?php echo htmlspecialchars($record['entry_hash'] ?? ''); ?>" style="flex:1;">
                <button type="button" class="btn btn-sm btn-secondary" onclick="generateEntryHashForAllCollections()">随机生成</button>
            </div>
        </div>
        <div class="form-group">
            <label>征集预估</label>
            <input type="text" name="estimated_price" value="<?php echo htmlspecialchars($record['estimated_price'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>价格</label>
            <input type="text" name="price" value="<?php echo htmlspecialchars($record['price'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>全局鉴定状态</label>
            <select name="global_appraisal_status">
                <?php foreach (['none'=>'未鉴定','pending'=>'审核中','passed'=>'已通过'] as $k => $v): ?>
                    <option value="<?php echo $k; ?>" <?php echo ($record['global_appraisal_status'] ?? 'none') === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>全局参展状态</label>
            <select name="global_exhibition_status">
                <?php foreach (['stored'=>'库藏中','applying'=>'申请中','displayed'=>'展览中','rejected'=>'未通过'] as $k => $v): ?>
                    <option value="<?php echo $k; ?>" <?php echo ($record['global_exhibition_status'] ?? 'stored') === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>全局上拍状态</label>
            <select name="global_auction_status">
                <?php foreach (['not'=>'未上拍','applying'=>'申请中','auctioned'=>'已上拍','rejected'=>'未通过'] as $k => $v): ?>
                    <option value="<?php echo $k; ?>" <?php echo ($record['global_auction_status'] ?? 'not') === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label>藏品介绍</label>
            <textarea name="description" rows="4"><?php echo htmlspecialchars($record['description'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label>排序</label>
            <input type="number" name="sort_order" value="<?php echo htmlspecialchars($record['sort_order'] ?? '0'); ?>">
        </div>
        <div class="form-group" style="grid-column:1/-1;">
            <label>所属用户（可多选）</label>
            <select name="owner_ids[]" multiple size="8" style="min-height:160px;">
                <?php foreach ($users as $u): ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo in_array($u['id'], $ownerIds) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(($u['name'] ?: $u['mobile']) . ' (' . $u['mobile'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p style="font-size:12px;color:var(--color-text-secondary);margin-top:4px;">按住 Ctrl/Command 可多选，选中的用户将在个人中心「我的藏品」中看见该藏品。</p>
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="status" value="1" <?php echo !isset($record) || ($record['status'] ?? 1) ? 'checked' : ''; ?>> 启用</label>
        </div>
    </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">保存</button>
        <a href="all_collections.php" class="btn">返回</a>
    </div>
</form>
<script>
(function() {
    function generateEntryHashForAllCollections() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let hash = '';
        for (let i = 0; i < 32; i++) {
            hash += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('entryHashInput').value = hash;
    }
    window.generateEntryHashForAllCollections = generateEntryHashForAllCollections;
})();
</script>

<?php else: ?>
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>编号</th>
                <th>名称</th>
                <th>类别</th>
                <th>图片</th>
                <th>价格</th>
                <th>持有人</th>
                <th colspan="3">鉴定 / 上拍 / 参展状态</th>
                <th>启用</th>
                <th style="width:120px;">操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="11" style="text-align:center;">暂无数据</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <?php $owners = getOwners($row['id']); ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($row['id']); ?>
                        <?php if ($searchRelation && $searchRelation['collection_id'] === $row['id']): ?>
                            <br><span style="font-size:12px;color:var(--color-text-secondary);">持有编号：<?php echo htmlspecialchars($searchRelation['unique_no']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                    <td><?php echo cellValue($row, 'image'); ?></td>
                    <td><?php echo htmlspecialchars($row['price'] ?? '-'); ?></td>
                    <td>
                        <?php if (empty($owners)): ?>
                            -
                        <?php else: ?>
                            <?php foreach ($owners as $o): ?>
                                <span class="status-tag status-passed" style="margin-bottom:2px;"><?php echo htmlspecialchars($o['name'] ?: $o['mobile']); ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td colspan="3"><?php echo collectionStatusBadges($row, $searchRelation); ?></td>
                    <td><?php echo statusBadge($row['status']); ?></td>
                    <td class="actions">
                        <a href="collection_holders.php?id=<?php echo urlencode($row['id']); ?>" class="btn btn-sm btn-success">持有</a>
                        <a href="all_collections.php?action=edit&id=<?php echo urlencode($row['id']); ?>" class="btn btn-sm btn-info">编辑</a>
                        <a href="all_collections.php?action=delete&id=<?php echo urlencode($row['id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('确定删除？')">删除</a>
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
            <a href="all_collections.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
