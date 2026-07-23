<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$allowedTables = ['settings', 'banners', 'announcements', 'stats', 'exhibitions', 'collections', 'auction_houses', 'partners', 'users'];
$table = $_GET['table'] ?? '';
if (!in_array($table, $allowedTables)) {
    header('Location: dashboard.php');
    exit;
}

$module = $table;
$configs = [
    'settings' => [
        'title' => '站点配置',
        'pk' => 'cfg_key',
        'pkType' => 'string',
        'orderBy' => 'cfg_key',
        'fields' => [
            'cfg_key' => ['label' => '配置键', 'type' => 'text', 'required' => true],
            'cfg_value' => ['label' => '配置值', 'type' => 'textarea', 'required' => false],
        ],
        'listFields' => ['cfg_key', 'cfg_value'],
    ],
    'banners' => [
        'title' => '轮播图管理',
        'pk' => 'id',
        'pkType' => 'int',
        'fields' => [
            'title' => ['label' => '主标题', 'type' => 'text', 'required' => true],
            'subtitle' => ['label' => '副标题', 'type' => 'text', 'required' => false],
            'image' => ['label' => '图片', 'type' => 'image', 'required' => false],
            'link' => ['label' => '跳转链接', 'type' => 'text', 'required' => false],
            'sort_order' => ['label' => '排序', 'type' => 'number', 'required' => false],
            'status' => ['label' => '状态', 'type' => 'select', 'options' => ['1' => '启用', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['title', 'subtitle', 'image', 'sort_order', 'status'],
    ],
    'announcements' => [
        'title' => '公告管理',
        'pk' => 'id',
        'pkType' => 'int',
        'fields' => [
            'title' => ['label' => '标题', 'type' => 'text', 'required' => true],
            'type' => ['label' => '类型标识', 'type' => 'text', 'required' => false],
            'type_label' => ['label' => '类型标签', 'type' => 'text', 'required' => false],
            'date' => ['label' => '展示日期', 'type' => 'text', 'required' => false],
            'summary' => ['label' => '摘要', 'type' => 'textarea', 'required' => false],
            'cover' => ['label' => '封面图', 'type' => 'image', 'required' => false],
            'detail_image' => ['label' => '详情大图', 'type' => 'image', 'required' => false],
            'link' => ['label' => '链接', 'type' => 'text', 'required' => false],
            'sort_order' => ['label' => '排序', 'type' => 'number', 'required' => false],
            'status' => ['label' => '状态', 'type' => 'select', 'options' => ['1' => '启用', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['title', 'type_label', 'date', 'cover', 'status'],
    ],
    'stats' => [
        'title' => 'Stats 数据',
        'pk' => 'id',
        'pkType' => 'int',
        'fields' => [
            'label' => ['label' => '统计项名称', 'type' => 'text', 'required' => true],
            'value' => ['label' => '数值', 'type' => 'text', 'required' => true],
            'icon' => ['label' => '图标标识', 'type' => 'text', 'required' => false],
            'sort_order' => ['label' => '排序', 'type' => 'number', 'required' => false],
            'status' => ['label' => '状态', 'type' => 'select', 'options' => ['1' => '启用', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['label', 'value', 'icon', 'sort_order', 'status'],
    ],
    'exhibitions' => [
        'title' => '展览馆管理',
        'pk' => 'id',
        'pkType' => 'string',
        'fields' => [
            'id' => ['label' => '展览ID', 'type' => 'text', 'required' => true],
            'title' => ['label' => '展览名称', 'type' => 'text', 'required' => true],
            'cover' => ['label' => '封面图', 'type' => 'image', 'required' => false],
            'start_date' => ['label' => '开始日期', 'type' => 'date', 'required' => false],
            'end_date' => ['label' => '结束日期', 'type' => 'date', 'required' => false],
            'location' => ['label' => '展览地点', 'type' => 'text', 'required' => false],
            'status' => ['label' => '状态', 'type' => 'select', 'options' => ['ongoing' => '正在展览', 'upcoming' => '火热筹备中', 'ended' => '已结束'], 'required' => false],
            'status_label' => ['label' => '状态标签', 'type' => 'text', 'required' => false],
            'description' => ['label' => '简介', 'type' => 'textarea', 'required' => false],
            'estimated_revenue' => ['label' => '预估收益', 'type' => 'text', 'required' => false],
            'sort_order' => ['label' => '排序', 'type' => 'number', 'required' => false],
            'status_flag' => ['label' => '启用状态', 'type' => 'select', 'options' => ['1' => '启用', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['id', 'title', 'status', 'status_label', 'start_date', 'end_date', 'status_flag'],
    ],
    'collections' => [
        'title' => '馆藏品管理',
        'pk' => 'id',
        'pkType' => 'string',
        'fields' => [
            'id' => ['label' => '藏品编号', 'type' => 'text', 'required' => true],
            'name' => ['label' => '藏品名称', 'type' => 'text', 'required' => true],
            'category' => ['label' => '藏品类别', 'type' => 'select', 'options' => ['瓷器' => '瓷器', '书画' => '书画', '玉器' => '玉器', '油画' => '油画', '沉香' => '沉香', '杂项' => '杂项', '织绣' => '织绣', '钱币' => '钱币'], 'required' => false],
            'image' => ['label' => '藏品图片', 'type' => 'image', 'required' => false],
            'dimensions' => ['label' => '尺寸', 'type' => 'text', 'required' => false],
            'entry_time' => ['label' => '录入时间', 'type' => 'date', 'required' => false],
            'entry_hash' => ['label' => '录入时间哈希', 'type' => 'text', 'required' => false, 'suffix' => '<button type="button" class="btn btn-sm btn-secondary" onclick="generateEntryHash()">随机生成</button>'],
            'estimated_price' => ['label' => '征集预估', 'type' => 'text', 'required' => false],
            'price' => ['label' => '价格', 'type' => 'text', 'required' => false],
            'appraisal_status' => ['label' => '鉴定状态', 'type' => 'select', 'options' => ['none' => '未鉴定', 'pending' => '审核中', 'passed' => '已通过'], 'required' => false, 'class' => 'field-appraisal-status'],
            'exhibition_status' => ['label' => '展览状态', 'type' => 'select', 'options' => ['stored' => '库藏中', 'displayed' => '展览中', 'applying' => '申请中', 'rejected' => '未通过'], 'required' => false, 'class' => 'field-appraisal-dependent'],
            'auction_status' => ['label' => '拍卖状态', 'type' => 'select', 'options' => ['not' => '未上拍', 'auctioned' => '已上拍', 'applying' => '申请中', 'rejected' => '未通过'], 'required' => false, 'class' => 'field-appraisal-dependent'],
            'exhibition_id' => ['label' => '所属展览', 'type' => 'select', 'optionsFrom' => 'exhibitions', 'required' => false, 'class' => 'field-exhibition-dependent'],
            'description' => ['label' => '藏品介绍', 'type' => 'textarea', 'required' => false],
            'sort_order' => ['label' => '排序', 'type' => 'number', 'required' => false],
            'status' => ['label' => '启用状态', 'type' => 'select', 'options' => ['1' => '启用', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['id', 'name', 'category', 'estimated_price', 'price', 'appraisal_status', 'exhibition_status', 'auction_status', 'status'],
    ],
    'auction_houses' => [
        'title' => '合作拍卖行',
        'pk' => 'id',
        'pkType' => 'string',
        'fields' => [
            'id' => ['label' => 'ID', 'type' => 'text', 'required' => true],
            'name' => ['label' => '名称', 'type' => 'text', 'required' => true],
            'logo' => ['label' => 'Logo', 'type' => 'image', 'required' => false],
            'description' => ['label' => '简介', 'type' => 'textarea', 'required' => false],
            'specialty' => ['label' => '专长', 'type' => 'text', 'required' => false],
            'sort_order' => ['label' => '排序', 'type' => 'number', 'required' => false],
            'status' => ['label' => '状态', 'type' => 'select', 'options' => ['1' => '启用', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['id', 'name', 'logo', 'specialty', 'status'],
    ],
    'partners' => [
        'title' => '合作伙伴',
        'pk' => 'id',
        'pkType' => 'string',
        'fields' => [
            'id' => ['label' => 'ID', 'type' => 'text', 'required' => true],
            'name' => ['label' => '名称', 'type' => 'text', 'required' => true],
            'logo' => ['label' => 'Logo', 'type' => 'image', 'required' => false],
            'type' => ['label' => '机构类型', 'type' => 'text', 'required' => false],
            'sort_order' => ['label' => '排序', 'type' => 'number', 'required' => false],
            'status' => ['label' => '状态', 'type' => 'select', 'options' => ['1' => '启用', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['id', 'name', 'logo', 'type', 'status'],
    ],
    'users' => [
        'title' => '用户管理',
        'pk' => 'id',
        'pkType' => 'int',
        'fields' => [
            'mobile' => ['label' => '手机号', 'type' => 'text', 'required' => true],
            'name' => ['label' => '姓名', 'type' => 'text', 'required' => false],
            'status' => ['label' => '状态', 'type' => 'select', 'options' => ['1' => '正常', '0' => '禁用'], 'required' => false],
        ],
        'listFields' => ['id', 'mobile', 'name', 'balance', 'status', 'created_at'],
        'actions' => ['view' => '查看', 'wallet' => '钱包', 'edit' => '编辑', 'delete' => '删除'],
    ],
];

$config = $configs[$table];
$pageTitle = $config['title'];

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

function getOptions($field) {
    if (!empty($field['optionsFrom'])) {
        global $pdo;
        $table = $field['optionsFrom'];
        $nameField = $table === 'users' ? 'name' : 'title';
        $where = $table === 'exhibitions' ? 'status_flag = 1' : 'status = 1';
        $rows = db_fetch_all("SELECT id, {$nameField} as name FROM `{$table}` WHERE {$where} ORDER BY sort_order, id");
        $opts = ['' => '请选择'];
        foreach ($rows as $r) {
            $opts[$r['id']] = $r['name'];
        }
        return $opts;
    }
    return $field['options'] ?? [];
}

$action = $_GET['action'] ?? 'list';
$pk = $config['pk'];
$pkValue = $_GET[$pk] ?? null;
$message = $_SESSION['flash_success'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach ($config['fields'] as $field => $meta) {
        if ($field === $pk && $action === 'add' && $config['pkType'] === 'int') {
            continue;
        }
        if ($meta['type'] === 'image') {
            $uploaded = handleUpload($field);
            if ($uploaded) {
                $data[$field] = $uploaded;
            }
            continue;
        }
        $value = $_POST[$field] ?? '';
        if ($meta['type'] === 'select' && $value === '') {
            $value = null;
        }
        if ($meta['type'] === 'number' && $value === '') {
            $value = 0;
        }
        $data[$field] = $value;
    }

    // 用户登录密码处理（新增必填，编辑留空则不修改，且至少 6 位）
    if ($table === 'users') {
        $pw = trim($_POST['password'] ?? '');
        $pwConfirm = trim($_POST['password_confirm'] ?? '');
        if ($action === 'add') {
            if ($pw === '') {
                $error = '请输入登录密码';
            } elseif (mb_strlen($pw) < 6) {
                $error = '登录密码至少需 6 位';
            } elseif ($pw !== $pwConfirm) {
                $error = '两次输入的密码不一致';
            } else {
                $data['password'] = password_hash($pw, PASSWORD_DEFAULT);
            }
        } else {
            // edit：密码为空时不修改
            if ($pw !== '') {
                if (mb_strlen($pw) < 6) {
                    $error = '登录密码至少需 6 位';
                } elseif ($pw !== $pwConfirm) {
                    $error = '两次输入的密码不一致';
                } else {
                    $data['password'] = password_hash($pw, PASSWORD_DEFAULT);
                }
            }
        }
    }

    if (empty($error)) {
        if ($action === 'add') {
            try {
                db_insert($table, $data);
                $_SESSION['flash_success'] = '添加成功';
                header('Location: crud.php?table=' . $table);
                exit;
            } catch (Exception $e) {
                $error = '添加失败：' . $e->getMessage();
            }
        } elseif ($action === 'edit') {
            try {
                if ($config['pkType'] === 'int') {
                    db_update($table, $data, "`{$pk}` = :pk", [':pk' => (int)$pkValue]);
                } else {
                    db_update($table, $data, "`{$pk}` = :pk", [':pk' => $pkValue]);
                }
                $_SESSION['flash_success'] = '保存成功';
                header('Location: crud.php?table=' . $table);
                exit;
            } catch (Exception $e) {
                $error = '保存失败：' . $e->getMessage();
            }
        }
    }
}

if ($table === 'users' && $action === 'wallet' && $_SERVER['REQUEST_METHOD'] === 'POST' && $pkValue) {
    $balance = floatval($_POST['balance'] ?? 0);
    try {
        db_update('users', ['balance' => $balance], 'id = :uid', [':uid' => (int)$pkValue]);
        $_SESSION['flash_success'] = '余额已更新';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = '余额更新失败：' . $e->getMessage();
    }
    header('Location: crud.php?table=users');
    exit;
}

if ($action === 'delete' && $pkValue) {
    try {
        if ($config['pkType'] === 'int') {
            db_delete($table, "`{$pk}` = :pk", [':pk' => (int)$pkValue]);
        } else {
            db_delete($table, "`{$pk}` = :pk", [':pk' => $pkValue]);
        }
        $_SESSION['flash_success'] = '删除成功';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = '删除失败：' . $e->getMessage();
    }
    header('Location: crud.php?table=' . $table);
    exit;
}

$record = null;
if ($action === 'edit' && $pkValue) {
    if ($config['pkType'] === 'int') {
        $record = db_fetch("SELECT * FROM `{$table}` WHERE `{$pk}` = ?", [(int)$pkValue]);
    } else {
        $record = db_fetch("SELECT * FROM `{$table}` WHERE `{$pk}` = ?", [$pkValue]);
    }
}

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$where = '1=1';
$params = [];
$searchable = $config['listFields'];
if ($search && $searchable) {
    $likes = [];
    $i = 1;
    foreach ($searchable as $f) {
        $likes[] = "`{$f}` LIKE :search{$i}";
        $params[":search{$i}"] = '%' . $search . '%';
        $i++;
    }
    $where = '(' . implode(' OR ', $likes) . ')';
}
$countSql = "SELECT COUNT(*) AS c FROM `{$table}` WHERE {$where}";
$total = db_fetch($countSql, $params)['c'] ?? 0;
$totalPages = max(1, ceil($total / $perPage));
    $offset = ($page - 1) * $perPage;
    $dataParams = array_merge($params, [':limit' => $perPage, ':offset' => $offset]);
    $orderBy = $config['orderBy'] ?? ($config['pkType'] === 'int' ? 'id DESC' : 'sort_order, id');
    $rows = db_fetch_all("SELECT * FROM `{$table}` WHERE {$where} ORDER BY {$orderBy} LIMIT :limit OFFSET :offset", $dataParams);

require __DIR__ . '/includes/header.php';

function renderField($field, $meta, $record = null) {
    $value = $record[$field] ?? '';
    $name = $field;
    $label = htmlspecialchars($meta['label']);
    $required = !empty($meta['required']) ? ' required' : '';
    $reqMark = !empty($meta['required']) ? '<span class="required">*</span>' : '';
    $class = !empty($meta['class']) ? ' ' . htmlspecialchars($meta['class']) : '';
    echo '<div class="form-group' . $class . '">';
    echo '<label>' . $label . $reqMark . '</label>';
    if ($meta['type'] === 'textarea') {
        echo '<textarea name="' . $name . '"' . $required . '>' . htmlspecialchars($value) . '</textarea>';
    } elseif ($meta['type'] === 'textarea') {
        echo '<textarea name="' . $name . '"' . $required . '>' . htmlspecialchars($value) . '</textarea>';
    } elseif ($meta['type'] === 'select') {
        $options = getOptions($meta);
        echo '<select name="' . $name . '">';
        foreach ($options as $k => $v) {
            echo '<option value="' . htmlspecialchars($k) . '"' . ((string)$value === (string)$k ? ' selected' : '') . '>' . htmlspecialchars($v) . '</option>';
        }
        echo '</select>';
    } elseif ($meta['type'] === 'image') {
        echo '<input type="file" name="' . $name . '" accept="image/*">';
        if ($value) {
            echo '<img class="preview" src="' . htmlspecialchars($value) . '" alt="">';
        }
    } elseif ($meta['type'] === 'number') {
        echo '<input type="number" name="' . $name . '" value="' . htmlspecialchars($value) . '"' . $required . '>';
    } elseif ($meta['type'] === 'date') {
        echo '<input type="date" name="' . $name . '" value="' . htmlspecialchars($value) . '"' . $required . '>';
    } else {
        echo '<input type="text" name="' . $name . '" value="' . htmlspecialchars($value) . '"' . $required . '>';
    }
    if (!empty($meta['suffix'])) {
        echo $meta['suffix'];
    }
    echo '</div>';
}

function statusBadge($val) {
    if ($val === '1' || $val === 1) return '<span class="status-tag status-passed">启用</span>';
    if ($val === '0' || $val === 0) return '<span class="status-tag status-rejected">禁用</span>';
    if ($val === 'ongoing') return '<span class="status-tag status-passed">正在展览</span>';
    if ($val === 'upcoming') return '<span class="status-tag status-pending">火热筹备中</span>';
    if ($val === 'ended') return '<span class="status-tag status-rejected">已结束</span>';
    if ($val === 'passed') return '<span class="status-tag status-passed">已通过</span>';
    if ($val === 'pending') return '<span class="status-tag status-pending">审核中</span>';
    if ($val === 'none') return '<span class="status-tag status-rejected">未鉴定</span>';
    if ($val === 'not') return '<span class="status-tag status-rejected">未上拍</span>';
    if ($val === 'auctioned') return '<span class="status-tag status-passed">已上拍</span>';
    if ($val === 'displayed') return '<span class="status-tag status-passed">展览中</span>';
    if ($val === 'stored') return '<span class="status-tag status-pending">库藏中</span>';
    if ($val === 'applying') return '<span class="status-tag status-pending">申请中</span>';
    return '<span class="status-tag">' . htmlspecialchars($val) . '</span>';
}

function cellValue($row, $field) {
    if ($field === 'image' || $field === 'cover' || $field === 'logo' || $field === 'detail_image') {
        return $row[$field] ? '<img src="' . htmlspecialchars($row[$field]) . '" alt="">' : '-';
    }
    if ($field === 'status' || $field === 'status_flag') {
        return statusBadge($row[$field]);
    }
    if ($field === 'appraisal_status' || $field === 'exhibition_status' || $field === 'auction_status') {
        return statusBadge($row[$field]);
    }
    if ($field === 'created_at') {
        return $row[$field] ? date('Y-m-d H:i', strtotime($row[$field])) : '-';
    }
    if ($field === 'balance') {
        return '¥' . number_format(floatval($row[$field] ?? 0), 2);
    }
    return htmlspecialchars($row[$field] ?? '-');
}
?>

<div class="admin-toolbar">
    <h2><?php echo htmlspecialchars($config['title']); ?></h2>
    <div class="search">
        <form method="GET" action="crud.php">
            <input type="hidden" name="table" value="<?php echo $table; ?>">
            <input type="text" name="search" placeholder="搜索..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-sm btn-primary">搜索</button>
            <a href="crud.php?table=<?php echo $table; ?>&action=add" class="btn btn-sm btn-success">+ 新增</a>
        </form>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php elseif ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($table === 'users' && $action === 'wallet' && $pkValue): ?>
<?php
$walletUser = db_fetch('SELECT id, mobile, name, balance FROM users WHERE id = ?', [(int)$pkValue]);
if (!$walletUser) {
    header('Location: crud.php?table=users');
    exit;
}
?>
<form method="POST" class="admin-form" action="crud.php?table=users&action=wallet&id=<?php echo (int)$pkValue; ?>">
    <div class="form-row">
        <div class="form-group">
            <label>用户</label>
            <input type="text" value="<?php echo htmlspecialchars(($walletUser['name'] ?: $walletUser['mobile']) . ' (' . $walletUser['mobile'] . ')'); ?>" readonly>
        </div>
        <div class="form-group">
            <label>当前余额</label>
            <input type="text" value="<?php echo number_format($walletUser['balance'], 2); ?>" readonly>
        </div>
        <div class="form-group">
            <label>新余额 <span class="required">*</span></label>
            <input type="number" step="0.01" name="balance" value="<?php echo number_format($walletUser['balance'], 2, '.', ''); ?>" required>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">保存</button>
        <a href="crud.php?table=users" class="btn">返回</a>
    </div>
</form>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<form method="POST" enctype="multipart/form-data" class="admin-form" id="crudForm" action="crud.php?table=<?php echo $table; ?>&action=<?php echo $action; ?><?php echo $pkValue ? '&' . $pk . '=' . urlencode($pkValue) : ''; ?>">
    <div class="form-row">
        <?php foreach ($config['fields'] as $field => $meta): ?>
            <?php renderField($field, $meta, $record); ?>
        <?php endforeach; ?>
        <?php if ($table === 'users'): ?>
            <?php if ($action === 'edit'): ?>
            <div class="form-group">
                <label>登录密码</label>
                <input type="password" name="password" placeholder="留空则不修改" minlength="6" autocomplete="new-password">
                <small class="form-hint">编辑时留空表示不修改密码；修改时密码至少需 6 位</small>
            </div>
            <div class="form-group">
                <label>确认密码</label>
                <input type="password" name="password_confirm" placeholder="留空则不修改" minlength="6" autocomplete="new-password">
            </div>
            <?php else: ?>
            <div class="form-group">
                <label>登录密码 <span class="required">*</span></label>
                <input type="password" name="password" required minlength="6" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label>确认密码 <span class="required">*</span></label>
                <input type="password" name="password_confirm" required minlength="6" autocomplete="new-password">
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">保存</button>
        <a href="crud.php?table=<?php echo $table; ?>" class="btn">返回</a>
    </div>
</form>
<?php if ($table === 'collections'): ?>
<script>
(function() {
    const form = document.getElementById('crudForm');
    const appraisalSelect = form.querySelector('[name="appraisal_status"]');
    const exhibitionSelect = form.querySelector('[name="exhibition_status"]');
    const dependent = form.querySelectorAll('.field-appraisal-dependent');
    const exhibitionGroup = form.querySelector('.field-exhibition-dependent');

    function toggle() {
        const isPassed = appraisalSelect && appraisalSelect.value === 'passed';
        dependent.forEach(function(el) { el.style.display = isPassed ? '' : 'none'; });
        if (exhibitionGroup) {
            exhibitionGroup.style.display = (isPassed && exhibitionSelect && exhibitionSelect.value !== 'rejected') ? '' : 'none';
        }
    }
    if (appraisalSelect) appraisalSelect.addEventListener('change', toggle);
    if (exhibitionSelect) exhibitionSelect.addEventListener('change', toggle);
    toggle();
})();
</script>
<?php endif; ?>

<?php else: ?>
<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <?php foreach ($config['listFields'] as $f): ?>
                    <th><?php echo htmlspecialchars($config['fields'][$f]['label'] ?? $f); ?></th>
                <?php endforeach; ?>
                <th style="width:120px;">操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="<?php echo count($config['listFields']) + 1; ?>" style="text-align:center;">暂无数据</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($config['listFields'] as $f): ?>
                        <td><?php echo cellValue($row, $f); ?></td>
                    <?php endforeach; ?>
                    <td class="actions">
                        <?php
                        $actions = $config['actions'] ?? ['edit' => '编辑', 'delete' => '删除'];
                        foreach ($actions as $act => $actLabel):
                            if ($act === 'delete'): ?>
                                <a href="crud.php?table=<?php echo $table; ?>&action=delete&<?php echo $pk; ?>=<?php echo urlencode($row[$pk]); ?>" class="btn btn-sm btn-danger" onclick="return confirm('确定删除？')"><?php echo htmlspecialchars($actLabel); ?></a>
                            <?php elseif ($act === 'view'): ?>
                                <a href="user_view.php?id=<?php echo urlencode($row[$pk]); ?>" class="btn btn-sm btn-info"><?php echo htmlspecialchars($actLabel); ?></a>
                            <?php elseif ($act === 'wallet'): ?>
                                <a href="crud.php?table=<?php echo $table; ?>&action=wallet&<?php echo $pk; ?>=<?php echo urlencode($row[$pk]); ?>" class="btn btn-sm btn-success"><?php echo htmlspecialchars($actLabel); ?></a>
                            <?php else: ?>
                                <a href="crud.php?table=<?php echo $table; ?>&action=<?php echo $act; ?>&<?php echo $pk; ?>=<?php echo urlencode($row[$pk]); ?>" class="btn btn-sm btn-info"><?php echo htmlspecialchars($actLabel); ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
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
            <a href="crud.php?table=<?php echo $table; ?>&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
