<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'chat';
$pageTitle = '客服系统';

$sessionId = intval($_GET['session_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sessionId) {
    $action = $_POST['action'] ?? 'reply';
    if ($action === 'clear_session') {
        $pdo->prepare('DELETE FROM chat_messages WHERE session_id = ?')->execute([$sessionId]);
        $pdo->prepare('DELETE FROM chat_sessions WHERE id = ?')->execute([$sessionId]);
        header('Location: chat.php');
        exit;
    }
    $message = trim($_POST['message'] ?? '');
    if ($message) {
        db_insert('chat_messages', [
            'session_id' => $sessionId,
            'sender_type' => 'admin',
            'message' => $message,
            'is_read' => 0
        ]);
        $pdo->prepare('UPDATE chat_sessions SET last_message_at = NOW() WHERE id = ?')->execute([$sessionId]);
    }
    header('Location: chat.php?session_id=' . $sessionId);
    exit;
}

// 获取分类列表
$categories = db_fetch_all('SELECT id, name, sort_order FROM chat_categories ORDER BY sort_order ASC, id ASC');

// 获取会话列表
$sessions = db_fetch_all('
    SELECT s.id, s.user_id, s.collection_id, s.category_id, s.pinned, s.remark, s.last_message_at, u.mobile, u.name,
           (SELECT COUNT(*) FROM chat_messages m WHERE m.session_id = s.id AND m.sender_type = "user" AND m.is_read = 0) AS unread,
           (SELECT msg_type FROM chat_messages m WHERE m.session_id = s.id ORDER BY m.id DESC LIMIT 1) AS last_msg_type,
           (SELECT message FROM chat_messages m WHERE m.session_id = s.id ORDER BY m.id DESC LIMIT 1) AS last_message
    FROM chat_sessions s
    LEFT JOIN users u ON s.user_id = u.id
    WHERE s.status = "open"
    ORDER BY s.last_message_at DESC
');

$messages = [];
$userInfo = [];
if ($sessionId) {
    $messages = db_fetch_all('SELECT id, sender_type, msg_type, message, extra, is_read, is_recalled, created_at FROM chat_messages WHERE session_id = ? ORDER BY id ASC', [$sessionId]);
    $userInfo = db_fetch('SELECT u.mobile, u.name, s.remark FROM chat_sessions s LEFT JOIN users u ON s.user_id = u.id WHERE s.id = ?', [$sessionId]);
    $pdo->prepare('UPDATE chat_messages SET is_read = 1 WHERE session_id = ? AND sender_type = "user" AND is_read = 0')->execute([$sessionId]);
}

require __DIR__ . '/includes/header.php';
?>

<div class="chat-layout" data-session-id="<?php echo $sessionId; ?>">
    <div class="chat-sidebar" id="chatSidebar">
        <div class="chat-sidebar-hd">
            <div class="chat-search-box">
                <input type="text" id="chatSearchInput" placeholder="搜索用户/备注..." autocomplete="off">
                <button type="button" class="chat-category-add-btn" id="addCategoryBtn" title="新建分组">+分组</button>
            </div>
        </div>
        <div class="chat-session-wrap" id="chatSessionWrap">
            <?php
            // 把会话按分类分组
            $grouped = [];
            $uncategorized = [];
            foreach ($sessions as $s) {
                $cid = $s['category_id'] ? intval($s['category_id']) : 0;
                if ($cid) {
                    $grouped[$cid][] = $s;
                } else {
                    $uncategorized[] = $s;
                }
            }
            // 渲染分类
            foreach ($categories as $cat):
                $catSessions = $grouped[$cat['id']] ?? [];
                usort($catSessions, function($a, $b) {
                    $pa = !empty($a['pinned']) ? 1 : 0;
                    $pb = !empty($b['pinned']) ? 1 : 0;
                    if ($pa !== $pb) return $pb - $pa;
                    return strcmp($b['last_message_at'] ?? '', $a['last_message_at'] ?? '');
                });
            ?>
            <div class="chat-category-group" data-category-id="<?php echo $cat['id']; ?>">
                <div class="category-header">
                    <span class="category-toggle">▾</span>
                    <span class="category-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                    <span class="category-count"><?php echo count($catSessions); ?></span>
                    <button class="category-edit-btn" data-cat-id="<?php echo $cat['id']; ?>" data-cat-name="<?php echo htmlspecialchars($cat['name']); ?>" title="编辑分组">✎</button>
                    <button class="category-del-btn" data-cat-id="<?php echo $cat['id']; ?>" title="删除分组">✕</button>
                </div>
                <ul class="chat-session-list category-sessions" id="catSessions_<?php echo $cat['id']; ?>">
                    <?php foreach ($catSessions as $s): ?>
                    <li class="session-item<?php echo !empty($s['pinned']) ? ' pinned' : ''; ?><?php echo $s['id'] == $sessionId ? ' active' : ''; ?>" data-session-id="<?php echo $s['id']; ?>" data-category-id="<?php echo $cat['id']; ?>">
                        <div class="user-row">
                            <span class="user-name"><?php
                                $displayName = $s['name'] ?: $s['mobile'];
                                echo htmlspecialchars($displayName);
                                if (!empty($s['remark'])) { echo '<span class="remark-suffix">（' . htmlspecialchars($s['remark']) . '）</span>'; }
                            ?></span>
                            <span class="session-pin-btn<?php echo !empty($s['pinned']) ? ' pinned' : ''; ?>" data-session-id="<?php echo $s['id']; ?>" title="置顶/取消置顶">📌</span>
                            <span class="remark-edit-btn" data-session-id="<?php echo $s['id']; ?>" data-remark="<?php echo htmlspecialchars($s['remark'] ?? ''); ?>" title="编辑备注">✎</span>
                            <span class="session-move-btn" data-session-id="<?php echo $s['id']; ?>" title="移动到分组">▾</span>
                        </div>
                        <div class="last"><?php
                            $lastType = $s['last_msg_type'] ?? '';
                            $lastMsg = $s['last_message'] ?? '';
                            if ($lastType === 'image') { echo '📷 [图片]'; }
                            elseif ($lastType === 'card') { echo '🃏 [藏品卡片]'; }
                            else { echo htmlspecialchars(mb_substr($lastMsg ?: ($s['collection_id'] ? '藏品：' . $s['collection_id'] : '在线咨询'), 0, 20)); }
                        ?></div>
                        <span class="badge" style="display: <?php echo $s['unread'] > 0 ? 'inline-block' : 'none'; ?>"><?php echo $s['unread']; ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endforeach; ?>
            <!-- 未分类会话 -->
            <div class="chat-category-group" data-category-id="0">
                <div class="category-header">
                    <span class="category-toggle">▾</span>
                    <span class="category-name">未分类</span>
                    <span class="category-count"><?php echo count($uncategorized); ?></span>
                </div>
                <ul class="chat-session-list category-sessions" id="catSessions_0">
                    <?php
                    usort($uncategorized, function($a, $b) {
                        $pa = !empty($a['pinned']) ? 1 : 0;
                        $pb = !empty($b['pinned']) ? 1 : 0;
                        if ($pa !== $pb) return $pb - $pa;
                        return strcmp($b['last_message_at'] ?? '', $a['last_message_at'] ?? '');
                    });
                    foreach ($uncategorized as $s): ?>
                    <li class="session-item<?php echo !empty($s['pinned']) ? ' pinned' : ''; ?><?php echo $s['id'] == $sessionId ? ' active' : ''; ?>" data-session-id="<?php echo $s['id']; ?>" data-category-id="0">
                        <div class="user-row">
                            <span class="user-name"><?php
                                $displayName = $s['name'] ?: $s['mobile'];
                                echo htmlspecialchars($displayName);
                                if (!empty($s['remark'])) { echo '<span class="remark-suffix">（' . htmlspecialchars($s['remark']) . '）</span>'; }
                            ?></span>
                            <span class="session-pin-btn<?php echo !empty($s['pinned']) ? ' pinned' : ''; ?>" data-session-id="<?php echo $s['id']; ?>" title="置顶/取消置顶">📌</span>
                            <span class="remark-edit-btn" data-session-id="<?php echo $s['id']; ?>" data-remark="<?php echo htmlspecialchars($s['remark'] ?? ''); ?>" title="编辑备注">✎</span>
                            <span class="session-move-btn" data-session-id="<?php echo $s['id']; ?>" title="移动到分组">▾</span>
                        </div>
                        <div class="last"><?php
                            $lastType = $s['last_msg_type'] ?? '';
                            $lastMsg = $s['last_message'] ?? '';
                            if ($lastType === 'image') { echo '📷 [图片]'; }
                            elseif ($lastType === 'card') { echo '🃏 [藏品卡片]'; }
                            else { echo htmlspecialchars(mb_substr($lastMsg ?: ($s['collection_id'] ? '藏品：' . $s['collection_id'] : '在线咨询'), 0, 20)); }
                        ?></div>
                        <span class="badge" style="display: <?php echo $s['unread'] > 0 ? 'inline-block' : 'none'; ?>"><?php echo $s['unread']; ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="chat-main">
        <?php if ($sessionId): ?>
            <div class="chat-header" id="chatHeader">
                <span id="chatHeaderName"><span class="header-user-name"><?php echo htmlspecialchars($userInfo['name'] ?: $userInfo['mobile']); ?></span><?php if (!empty($userInfo['remark'])): ?><span class="header-user-remark">（<?php echo htmlspecialchars($userInfo['remark']); ?>）</span><?php endif; ?> 的咨询</span>
                <button type="button" class="btn btn-danger btn-sm" id="clearSessionBtn">清空删除</button>
            </div>
            <div class="chat-messages" id="chatMessages">
                <?php foreach ($messages as $msg):
                    $msgType = $msg['msg_type'] ?? 'text';
                    $extra = null;
                    if (!empty($msg['extra'])) {
                        $extra = json_decode($msg['extra'], true);
                    }
                    $isRecalled = !empty($msg['is_recalled']);
                ?>
                    <div class="chat-message <?php echo $msg['sender_type']; ?><?php echo $isRecalled ? ' recalled' : ''; ?>" data-id="<?php echo $msg['id']; ?>" data-type="<?php echo $msgType; ?>" data-sender="<?php echo $msg['sender_type']; ?>"<?php echo $isRecalled ? ' data-recalled="1"' : ''; ?><?php echo ($msgType === 'image' && !empty($extra['url'])) ? ' data-img-url="' . htmlspecialchars($extra['url']) . '"' : ''; ?>>
                        <?php if ($isRecalled): ?>
                            <div class="bubble bubble-recalled">消息已撤回</div>
                        <?php elseif ($msgType === 'image'): ?>
                            <div class="bubble bubble-image"><img src="<?php echo htmlspecialchars(($extra['url'] ?? $msg['message'])); ?>" alt="图片" onerror="this.parentElement.innerHTML='<em>图片加载失败</em>'"></div>
                        <?php elseif ($msgType === 'card'): ?>
                            <div class="bubble bubble-card">
                                <a href="../pages/collection-detail-all.html?no=<?php echo urlencode($extra['collectionId'] ?? ''); ?>" target="_blank" class="card-link">
                                    <img src="<?php echo htmlspecialchars($extra['image'] ?? '../images/mrtx.png'); ?>" alt="<?php echo htmlspecialchars($extra['name'] ?? ''); ?>" onerror="this.src='../images/mrtx.png'">
                                    <div class="card-body">
                                        <span class="card-tag"><?php echo htmlspecialchars($extra['category'] ?? '藏品'); ?></span>
                                        <span class="card-title"><?php echo htmlspecialchars($extra['name'] ?? '藏品卡片'); ?></span>
                                        <span class="card-id">编号：<?php echo htmlspecialchars($extra['collectionId'] ?? '-'); ?></span>
                                    </div>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="bubble"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                        <?php endif; ?>
                        <div class="time"><?php echo date('Y-m-d H:i', strtotime($msg['created_at'])); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="chat-input-area" id="chatInputArea">
                <form method="POST" class="chat-input" id="replyForm" action="chat.php?session_id=<?php echo $sessionId; ?>" enctype="multipart/form-data">
                    <input type="file" id="adminImageInput" accept="image/*" style="display:none;" multiple>
                    <button type="button" class="btn btn-outline btn-sm" id="adminImageBtn" title="发送图片">📷</button>
                    <textarea name="message" id="replyInput" placeholder="输入回复... 支持粘贴/拖入图片" autofocus autocomplete="off" rows="1"></textarea>
                    <button type="submit" class="btn btn-primary" id="replyBtn">发送</button>
                </form>
            </div>
        <?php else: ?>
            <div class="chat-empty-main" style="display:flex;align-items:center;justify-content:center;height:100%;color:#999;">
                请从左侧选择一个会话
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- 右键菜单 -->
<div class="chat-context-menu" id="chatContextMenu" style="display:none;">
    <div class="context-item" data-action="forward">↗ 转发</div>
    <div class="context-item" data-action="copy">📋 复制</div>
    <div class="context-item" data-action="recall">↩ 撤回</div>
</div>

<!-- 转发弹窗 -->
<div class="chat-forward-modal" id="chatForwardModal" style="display:none;">
    <div class="forward-backdrop"></div>
    <div class="forward-dialog">
        <div class="forward-hd">
            <span>转发消息</span>
            <span class="forward-tip">勾选会话后点「发送」</span>
            <button class="forward-selectall-btn" id="forwardSelectAllBtn">全选</button>
            <button class="forward-close-btn" id="forwardCloseBtn">✕</button>
        </div>
        <div class="forward-search">
            <input type="text" id="forwardSearchInput" placeholder="搜索会话..." autocomplete="off">
        </div>
        <div class="forward-list" id="forwardList"></div>
        <div class="forward-ft">
            <span id="forwardSelectedCount" style="display:none;">已选 <b>0</b> 个会话</span>
            <button class="btn btn-primary" id="forwardConfirmBtn" disabled>发送</button>
            <button class="btn btn-default" id="forwardCancelBtn">取消</button>
        </div>
    </div>
</div>

<script src="chat.js"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
