<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'users';
$pageTitle = '用户详情';

$userId = intval($_GET['id'] ?? 0);
if (!$userId) {
    header('Location: crud.php?table=users');
    exit;
}

$user = db_fetch('SELECT id, mobile, name, avatar, balance, status, created_at FROM users WHERE id = ?', [$userId]);
if (!$user) {
    header('Location: crud.php?table=users');
    exit;
}

$applicationTypes = [
    ['key' => 'appraisal', 'table' => 'appraisal_applications', 'label' => '鉴定申请'],
    ['key' => 'auction', 'table' => 'auction_applications', 'label' => '上拍申请'],
    ['key' => 'exhibition', 'table' => 'exhibition_applications', 'label' => '参展申请'],
];

$applications = [];
foreach ($applicationTypes as $t) {
    $rows = db_fetch_all("SELECT * FROM `{$t['table']}` WHERE user_id = ? ORDER BY id DESC", [$userId]);
    foreach ($rows as $row) {
        $row['type'] = $t['key'];
        $row['type_label'] = $t['label'];
        $row['images'] = $row['images'] ? explode(',', $row['images']) : [];
        $applications[] = $row;
    }
}
usort($applications, function ($a, $b) {
    return strtotime($b['created_at']) <=> strtotime($a['created_at']);
});

$collections = db_fetch_all(
    'SELECT ac.*, ucr.unique_no, ucr.collection_id AS all_collection_id FROM all_collections ac
     INNER JOIN user_collection_relations ucr ON ac.id = ucr.collection_id
     WHERE ucr.user_id = ? AND ac.status = 1
     ORDER BY ac.sort_order, ac.id',
    [$userId]
);

foreach ($collections as &$c) {
    $status = get_user_collection_status($userId, $c['name'], $c['all_collection_id'] ?? null);
    $c = array_merge($c, $status);
}
unset($c);

function statusBadge($val) {
    $map = [
        'pending_review' => ['待平台初审', 'pending'],
        'first_rejected' => ['初审驳回', 'rejected'],
        'first_approved' => ['初审通过', 'passed'],
        'expert_pending' => ['待专家接单', 'pending'],
        'expert_appraising' => ['专家鉴定中', 'pending'],
        'appraisal_paused' => ['鉴定暂缓', 'pending'],
        'appraisal_passed' => ['鉴定通过', 'passed'],
        'appraisal_reviewing' => ['鉴定复核中', 'pending'],
        'review_rejected' => ['复核不通过', 'rejected'],
        'cert_pending' => ['证书待生成', 'pending'],
        'cert_issued' => ['证书已发放', 'passed'],
        'rejected' => ['审核驳回', 'rejected'],
        'approved' => ['审核通过', 'passed'],
        'scheduling' => ['待排期', 'pending'],
        'preparing' => ['筹备中', 'pending'],
        'ready_auction' => ['待开拍', 'pending'],
        'auctioning' => ['进行中', 'passed'],
        'unsold_retry' => ['流拍待重拍', 'rejected'],
        'pending_settlement' => ['待结算', 'pending'],
        'completed' => ['拍卖完成', 'passed'],
        'pending_setup' => ['待布展', 'pending'],
        'setting_up' => ['布展中', 'pending'],
        'ready_open' => ['布展完成待开展', 'passed'],
        'ongoing' => ['展会进行中', 'passed'],
        'ended' => ['展会结束', 'passed'],
        'pending_return' => ['待展品退回', 'pending'],
        'settling' => ['参展结算中', 'pending'],
        'pending' => ['待平台初审', 'pending'],
        'passed' => ['已通过', 'passed'],
        'none' => ['未鉴定', 'rejected'],
        'stored' => ['库藏中', 'pending'],
        'displayed' => ['展览中', 'passed'],
        'applying' => ['申请中', 'pending'],
        'not' => ['未上拍', 'rejected'],
        'auctioned' => ['已上拍', 'passed'],
        'not_applied' => ['未申请', 'rejected'],
    ];
    [$label, $cls] = $map[$val] ?? [$val, 'pending'];
    return '<span class="status-tag status-' . $cls . '">' . htmlspecialchars($label) . '</span>';
}

require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <h2>用户详情</h2>
    <a href="crud.php?table=users" class="btn btn-sm btn-primary">返回用户列表</a>
</div>

<div class="admin-form" style="margin-bottom:20px;">
    <div class="form-row">
        <div class="form-group"><label>用户ID</label><input type="text" value="<?php echo htmlspecialchars($user['id']); ?>" readonly></div>
        <div class="form-group"><label>手机号</label><input type="text" value="<?php echo htmlspecialchars($user['mobile']); ?>" readonly></div>
        <div class="form-group"><label>姓名</label><input type="text" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" readonly></div>
        <div class="form-group"><label>余额</label><input type="text" value="<?php echo number_format($user['balance'] ?? 0, 2); ?>" readonly></div>
        <div class="form-group"><label>状态</label><input type="text" value="<?php echo ($user['status'] ?? 1) ? '正常' : '禁用'; ?>" readonly></div>
        <div class="form-group"><label>注册时间</label><input type="text" value="<?php echo htmlspecialchars($user['created_at'] ?? ''); ?>" readonly></div>
    </div>
</div>

<div class="admin-table-wrap" style="margin-bottom:20px;">
    <h3 style="margin-bottom:12px;">申请记录（<?php echo count($applications); ?>）</h3>
    <table class="admin-table">
        <thead>
            <tr>
                <th>类型</th>
                <th>藏品名称</th>
                <th>状态</th>
                <th>申请人</th>
                <th>联系电话</th>
                <th>提交时间</th>
                <th>图片</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($applications)): ?>
                <tr><td colspan="7" style="text-align:center;">暂无申请记录</td></tr>
            <?php else: ?>
                <?php foreach ($applications as $a): ?>
                <tr>
                    <td><?php echo htmlspecialchars($a['type_label']); ?></td>
                    <td><?php echo htmlspecialchars($a['item_name'] ?? '-'); ?></td>
                    <td><?php echo statusBadge($a['status']); ?></td>
                    <td><?php echo htmlspecialchars($a['applicant_name'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($a['applicant_mobile'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($a['created_at'] ?? '-'); ?></td>
                    <td>
                        <?php if (!empty($a['images'])): ?>
                            <?php foreach (array_slice($a['images'], 0, 3) as $img): ?>
                                <img src="<?php echo htmlspecialchars($img); ?>" alt="" style="width:50px;height:50px;object-fit:cover;border-radius:4px;margin-right:4px;">
                            <?php endforeach; ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="admin-table-wrap">
    <h3 style="margin-bottom:12px;">持有藏品（<?php echo count($collections); ?>）</h3>
    <table class="admin-table">
        <thead>
            <tr>
                <th>持有编号</th>
                <th>总藏品编号</th>
                <th>名称</th>
                <th>类别</th>
                <th>图片</th>
                <th>鉴定状态</th>
                <th>展览状态</th>
                <th>拍卖状态</th>
                <th>所属展览</th>
                <th>价格</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($collections)): ?>
                <tr><td colspan="10" style="text-align:center;">暂无持有藏品</td></tr>
            <?php else: ?>
                <?php foreach ($collections as $c): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c['unique_no'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($c['all_collection_id'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($c['name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($c['category'] ?? '-'); ?></td>
                    <td><?php echo $c['image'] ? '<img src="' . htmlspecialchars($c['image']) . '" alt="" style="width:60px;height:60px;object-fit:cover;border-radius:4px;">' : '-'; ?></td>
                    <td><?php echo statusBadge($c['appraisal_status'] ?? 'not_applied'); ?></td>
                    <td><?php echo statusBadge($c['exhibition_status'] ?? 'not_applied'); ?></td>
                    <td><?php echo statusBadge($c['auction_status'] ?? 'not_applied'); ?></td>
                    <td><?php echo $c['exhibition_title'] ? htmlspecialchars($c['exhibition_title']) : '-'; ?></td>
                    <td><?php echo htmlspecialchars($c['price'] ?? '-'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
