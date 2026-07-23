<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$module = 'account';
$pageTitle = '修改密码';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $error = '请填写所有字段';
    } elseif ($newPassword !== $confirmPassword) {
        $error = '两次输入的新密码不一致';
    } elseif (strlen($newPassword) < 6) {
        $error = '新密码长度不能少于 6 位';
    } else {
        $stmt = $pdo->prepare('SELECT password FROM admin WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($oldPassword, $admin['password'])) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE admin SET password = ? WHERE id = ?');
            $stmt->execute([$hash, $_SESSION['admin_id']]);
            $message = '密码修改成功，请重新登录';
            admin_logout();
        } else {
            $error = '原密码不正确';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="admin-toolbar">
    <h2>修改管理员密码</h2>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php elseif ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<form method="POST" class="admin-form" style="max-width: 600px;">
    <div class="form-group">
        <label>原密码</label>
        <input type="password" name="old_password" required>
    </div>
    <div class="form-group">
        <label>新密码</label>
        <input type="password" name="new_password" required minlength="6">
    </div>
    <div class="form-group">
        <label>确认新密码</label>
        <input type="password" name="confirm_password" required>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">保存修改</button>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
