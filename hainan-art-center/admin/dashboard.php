<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'dashboard';
$pageTitle = '控制台';

$statsCount = [
    'collections' => db_fetch('SELECT COUNT(*) AS c FROM collections')['c'] ?? 0,
    'exhibitions' => db_fetch('SELECT COUNT(*) AS c FROM exhibitions')['c'] ?? 0,
    'auction_houses' => db_fetch('SELECT COUNT(*) AS c FROM auction_houses')['c'] ?? 0,
    'partners' => db_fetch('SELECT COUNT(*) AS c FROM partners')['c'] ?? 0,
];

$pendingApps = db_fetch_all('
    SELECT "appraisal" AS type, id, applicant_name, item_name, created_at FROM appraisal_applications WHERE status = "pending"
    UNION ALL
    SELECT "auction" AS type, id, applicant_name, item_name, created_at FROM auction_applications WHERE status = "pending"
    UNION ALL
    SELECT "exhibition" AS type, id, applicant_name, item_name, created_at FROM exhibition_applications WHERE status = "pending"
    ORDER BY created_at DESC
    LIMIT 10
');

$recentMessages = db_fetch_all('SELECT id, name, content, status, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 5');

require __DIR__ . '/includes/header.php';
?>

<div class="dashboard-stats">
    <div class="stat-card">
        <h3>馆藏品总数</h3>
        <div class="value"><?php echo number_format($statsCount['collections']); ?></div>
    </div>
    <div class="stat-card">
        <h3>展览总数</h3>
        <div class="value"><?php echo number_format($statsCount['exhibitions']); ?></div>
    </div>
    <div class="stat-card">
        <h3>合作拍卖行</h3>
        <div class="value"><?php echo number_format($statsCount['auction_houses']); ?></div>
    </div>
    <div class="stat-card">
        <h3>合作伙伴</h3>
        <div class="value"><?php echo number_format($statsCount['partners']); ?></div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="dashboard-card">
        <h3>待处理申请</h3>
        <?php if (empty($pendingApps)): ?>
            <div class="empty">暂无待处理申请</div>
        <?php else: ?>
            <ul class="dashboard-list">
                <?php foreach ($pendingApps as $app): ?>
                <li>
                    <div>
                        <strong><?php echo htmlspecialchars($app['applicant_name']); ?></strong>
                        <span class="meta"><?php echo htmlspecialchars($app['item_name']); ?> · <?php echo htmlspecialchars($app['type']); ?></span>
                    </div>
                    <span class="meta"><?php echo date('m-d H:i', strtotime($app['created_at'])); ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="dashboard-card">
        <h3>最新留言</h3>
        <?php if (empty($recentMessages)): ?>
            <div class="empty">暂无留言</div>
        <?php else: ?>
            <ul class="dashboard-list">
                <?php foreach ($recentMessages as $msg): ?>
                <li>
                    <div>
                        <strong><?php echo htmlspecialchars($msg['name']); ?></strong>
                        <span class="meta"><?php echo mb_substr(htmlspecialchars($msg['content']), 0, 30); ?>...</span>
                    </div>
                    <span class="meta"><?php echo date('m-d H:i', strtotime($msg['created_at'])); ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
