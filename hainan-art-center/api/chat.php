<?php
require_once __DIR__ . '/config.php';

function require_admin_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['admin_id'])) {
        json_response(401, '请先登录后台');
    }
}

$action = $_GET['action'] ?? '';

// 部分服务器环境（如 Nginx + PHP-FPM 特定配置）可能在 POST JSON 请求中
// 丢失 query string。这里预先读取 JSON body 并提取 _action 做回退。
// 缓存原始 body，后续 get_json_input() 通过共享变量复用，避免 php://input 只读一次的问题。
$GLOBALS['_cached_input'] = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = file_get_contents('php://input');
    if ($rawBody) {
        $jsonBody = json_decode($rawBody, true);
        $GLOBALS['_cached_input'] = $rawBody;
        // 回退：如果 $_GET 没有 action，从 body 读取
        if (empty($action) && !empty($jsonBody['_action'])) {
            $action = $jsonBody['_action'];
            $_GET['action'] = $action;
        }
    }
}

// 用户发送消息
if ($action === 'send') {
    require_post();
    $input = get_json_input();
    $user = auth_user();
    $collectionId = trim($input['collectionId'] ?? '');
    $message = trim($input['message'] ?? '');
    $msgType = in_array($input['msgType'] ?? '', ['text', 'image', 'card']) ? $input['msgType'] : 'text';
    $extra = $input['extra'] ?? null;

    if ($msgType === 'text' && !$message) {
        json_response(400, '消息不能为空');
    }
    if ($msgType === 'image' && (empty($extra) || empty($extra['url']))) {
        json_response(400, '图片地址不能为空');
    }
    if ($msgType === 'card' && (empty($extra) || empty($extra['collectionId']))) {
        json_response(400, '藏品卡片信息不完整');
    }

    // 查找或创建会话
    $session = db_fetch('SELECT id FROM chat_sessions WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 1', [$user['id'], 'open']);
    if (!$session) {
        $sessionId = db_insert('chat_sessions', [
            'user_id' => $user['id'],
            'collection_id' => $collectionId,
            'status' => 'open'
        ]);
    } else {
        $sessionId = $session['id'];
    }

    db_insert('chat_messages', [
        'session_id' => $sessionId,
        'sender_type' => 'user',
        'msg_type' => $msgType,
        'message' => $message,
        'extra' => $extra ? json_encode($extra, JSON_UNESCAPED_UNICODE) : null,
        'is_read' => 0
    ]);

    $pdo->prepare('UPDATE chat_sessions SET last_message_at = NOW() WHERE id = ?')->execute([$sessionId]);
    json_response(200, '发送成功');
}

// 用户获取消息
if ($action === 'messages') {
    $user = auth_user();
    $session = db_fetch('SELECT id FROM chat_sessions WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 1', [$user['id'], 'open']);
    if (!$session) {
        json_response(200, 'success', []);
    }
    $messages = db_fetch_all('SELECT id, sender_type, msg_type, message, extra, is_recalled, created_at FROM chat_messages WHERE session_id = ? ORDER BY id ASC', [$session['id']]);
    foreach ($messages as &$m) {
        if (!empty($m['extra'])) {
            $m['extra'] = json_decode($m['extra'], true);
        }
    }
    unset($m);
    json_response(200, 'success', $messages);
}

// 管理员获取会话列表
if ($action === 'admin_sessions') {
    require_admin_session();
    $sessions = db_fetch_all('
        SELECT s.id, s.user_id, s.collection_id, s.category_id, s.status, s.pinned, s.last_message_at, s.remark, u.mobile, u.name,
               (SELECT COUNT(*) FROM chat_messages m WHERE m.session_id = s.id AND m.sender_type = "user" AND m.is_read = 0) AS unread,
               (SELECT msg_type FROM chat_messages m WHERE m.session_id = s.id ORDER BY m.id DESC LIMIT 1) AS last_msg_type,
               (SELECT message FROM chat_messages m WHERE m.session_id = s.id ORDER BY m.id DESC LIMIT 1) AS last_message
        FROM chat_sessions s
        LEFT JOIN users u ON s.user_id = u.id
        WHERE s.status = "open"
        ORDER BY s.pinned DESC, s.last_message_at DESC
    ');
    // 同时获取分类列表
    $categories = db_fetch_all('SELECT id, name, sort_order FROM chat_categories ORDER BY sort_order ASC, id ASC');
    json_response(200, 'success', ['sessions' => $sessions, 'categories' => $categories]);
}

// 管理员保存备注
if ($action === 'save_remark') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $sessionId = intval($input['sessionId'] ?? 0);
    $remark = trim($input['remark'] ?? '');
    if (!$sessionId) {
        json_response(400, '参数错误');
    }
    $pdo->prepare('UPDATE chat_sessions SET remark = ? WHERE id = ?')->execute([$remark, $sessionId]);
    json_response(200, '备注已保存');
}

// 管理员置顶/取消置顶会话
if ($action === 'toggle_pin') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $sessionId = intval($input['sessionId'] ?? 0);
    $pinned = intval($input['pinned'] ?? 0) ? 1 : 0;
    if (!$sessionId) {
        json_response(400, '参数错误');
    }
    $pdo->prepare('UPDATE chat_sessions SET pinned = ? WHERE id = ?')->execute([$pinned, $sessionId]);
    json_response(200, $pinned ? '已置顶' : '已取消置顶');
}

// 管理员上传图片（用于客服发送）
if ($action === 'admin_upload') {
    require_admin_session();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file']['tmp_name'])) {
        json_response(400, '请选择文件');
    }
    $file = $_FILES['file'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        json_response(400, '仅支持 JPG、PNG、GIF、WEBP 格式');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        json_response(400, '单张图片不能超过 5MB');
    }
    $subdir = date('Y-m-d') . '/';
    $dir = UPLOAD_DIR . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $filename = uniqid() . '.' . $ext;
    move_uploaded_file($file['tmp_name'], $dir . $filename);
    $url = UPLOAD_URL . $subdir . $filename;
    json_response(200, '上传成功', ['url' => $url]);
}

// 管理员获取某会话消息
if ($action === 'admin_messages') {
    require_admin_session();
    $sessionId = intval($_GET['session_id'] ?? 0);
    if (!$sessionId) {
        json_response(400, '参数错误');
    }
    $messages = db_fetch_all('SELECT id, sender_type, msg_type, message, extra, is_read, is_recalled, created_at FROM chat_messages WHERE session_id = ? ORDER BY id ASC', [$sessionId]);
    foreach ($messages as &$m) {
        if (!empty($m['extra'])) {
            $m['extra'] = json_decode($m['extra'], true);
        }
    }
    unset($m);
    $pdo->prepare('UPDATE chat_messages SET is_read = 1 WHERE session_id = ? AND sender_type = "user" AND is_read = 0')->execute([$sessionId]);
    json_response(200, 'success', $messages);
}

// 管理员回复
if ($action === 'admin_reply') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $sessionId = intval($input['sessionId'] ?? 0);
    $message = trim($input['message'] ?? '');
    $msgType = in_array($input['msgType'] ?? '', ['text', 'image']) ? $input['msgType'] : 'text';
    $extra = $input['extra'] ?? null;

    if (!$sessionId) {
        json_response(400, '参数错误');
    }
    if ($msgType === 'text' && !$message) {
        json_response(400, '消息不能为空');
    }
    if ($msgType === 'image' && (empty($extra) || empty($extra['url']))) {
        json_response(400, '图片地址不能为空');
    }

    db_insert('chat_messages', [
        'session_id' => $sessionId,
        'sender_type' => 'admin',
        'msg_type' => $msgType,
        'message' => $message,
        'extra' => $extra ? json_encode($extra, JSON_UNESCAPED_UNICODE) : null,
        'is_read' => 0
    ]);
    $pdo->prepare('UPDATE chat_sessions SET last_message_at = NOW() WHERE id = ?')->execute([$sessionId]);
    json_response(200, '回复成功');
}

// 用户获取未读管理员消息数
if ($action === 'unread') {
    $user = auth_user();
    $session = db_fetch('SELECT id FROM chat_sessions WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 1', [$user['id'], 'open']);
    if (!$session) {
        json_response(200, 'success', ['count' => 0]);
    }
    $row = db_fetch('SELECT COUNT(*) AS cnt FROM chat_messages WHERE session_id = ? AND sender_type = "admin" AND is_read = 0', [$session['id']]);
    json_response(200, 'success', ['count' => intval($row ? $row['cnt'] : 0)]);
}

// 用户标记管理员消息为已读
if ($action === 'mark_read') {
    require_post();
    $user = auth_user();
    $session = db_fetch('SELECT id FROM chat_sessions WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 1', [$user['id'], 'open']);
    if ($session) {
        $pdo->prepare('UPDATE chat_messages SET is_read = 1 WHERE session_id = ? AND sender_type = "admin" AND is_read = 0')->execute([$session['id']]);
    }
    json_response(200, '已标记已读');
}

// ===== 分类管理 API =====

// 获取分类列表
if ($action === 'category_list') {
    require_admin_session();
    $categories = db_fetch_all('SELECT id, name, sort_order FROM chat_categories ORDER BY sort_order ASC, id ASC');
    json_response(200, 'success', $categories);
}

// 新增分类
if ($action === 'category_create') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $name = trim($input['name'] ?? '');
    if (!$name) json_response(400, '分类名不能为空');
    $maxOrder = db_fetch('SELECT MAX(sort_order) AS m FROM chat_categories');
    $sort = intval($maxOrder ? $maxOrder['m'] : 0) + 1;
    $id = db_insert('chat_categories', ['name' => $name, 'sort_order' => $sort]);
    json_response(200, '创建成功', ['id' => $id, 'name' => $name, 'sort_order' => $sort]);
}

// 编辑分类
if ($action === 'category_update') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $id = intval($input['id'] ?? 0);
    $name = trim($input['name'] ?? '');
    if (!$id || !$name) json_response(400, '参数错误');
    $pdo->prepare('UPDATE chat_categories SET name = ? WHERE id = ?')->execute([$name, $id]);
    json_response(200, '更新成功');
}

// 删除分类（会话回归未分类）
if ($action === 'category_delete') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $id = intval($input['id'] ?? 0);
    if (!$id) json_response(400, '参数错误');
    $pdo->prepare('UPDATE chat_sessions SET category_id = NULL WHERE category_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM chat_categories WHERE id = ?')->execute([$id]);
    json_response(200, '删除成功');
}

// 分配会话到分类
if ($action === 'category_assign') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $sessionId = intval($input['session_id'] ?? 0);
    $categoryId = $input['category_id'] === null ? null : intval($input['category_id']);
    if (!$sessionId) json_response(400, '参数错误');
    $pdo->prepare('UPDATE chat_sessions SET category_id = ? WHERE id = ?')->execute([$categoryId, $sessionId]);
    json_response(200, '操作成功');
}

// ===== 消息操作 API =====

// 撤回消息（管理员只能在2分钟内撤回自己发的消息）
if ($action === 'recall_message') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $messageId = intval($input['message_id'] ?? 0);
    if (!$messageId) json_response(400, '参数错误');
    $msg = db_fetch('SELECT id, sender_type, created_at, is_recalled FROM chat_messages WHERE id = ?', [$messageId]);
    if (!$msg) json_response(400, '消息不存在');
    if ($msg['sender_type'] !== 'admin') json_response(400, '只能撤回自己发送的消息');
    if ($msg['is_recalled']) json_response(400, '消息已撤回');
    $elapsed = time() - strtotime($msg['created_at']);
    if ($elapsed > 120) json_response(400, '超过2分钟无法撤回');
    $pdo->prepare('UPDATE chat_messages SET is_recalled = 1 WHERE id = ?')->execute([$messageId]);
    json_response(200, '已撤回');
}

// 转发消息到其他会话
if ($action === 'forward_message') {
    require_admin_session();
    require_post();
    $input = get_json_input();
    $messageId = intval($input['message_id'] ?? 0);
    $targetSessionIds = $input['session_ids'] ?? [];
    if (!$messageId || empty($targetSessionIds) || !is_array($targetSessionIds)) {
        json_response(400, '参数错误');
    }
    $msg = db_fetch('SELECT sender_type, msg_type, message, extra FROM chat_messages WHERE id = ? AND is_recalled = 0', [$messageId]);
    if (!$msg) json_response(400, '消息不存在或已撤回');
    $count = 0;
    foreach ($targetSessionIds as $tsid) {
        $tsid = intval($tsid);
        if (!$tsid) continue;
        db_insert('chat_messages', [
            'session_id' => $tsid,
            'sender_type' => 'admin',
            'msg_type' => $msg['msg_type'],
            'message' => $msg['message'],
            'extra' => $msg['extra'],
            'is_read' => 0
        ]);
        $pdo->prepare('UPDATE chat_sessions SET last_message_at = NOW() WHERE id = ?')->execute([$tsid]);
        $count++;
    }
    json_response(200, '转发成功', ['count' => $count]);
}

json_response(400, '非法操作');
