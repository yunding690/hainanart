<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// 已登录直接跳转
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . ADMIN_URL . '/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = '请输入账号和密码';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password FROM admin WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin'] = ['id' => $admin['id'], 'username' => $admin['username']];
            header('Location: ' . ADMIN_URL . '/dashboard.php');
            exit;
        } else {
            $error = '账号或密码错误';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>后台登录 - 三亚文化艺术品交易中心</title>
<link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin-login">
<div class="login-wrap">
  <div class="login-card">
    <div class="login-brand">
      <div class="logo-icon">琼</div>
      <h1>三亚文化艺术品交易中心</h1>
      <p>企业级后台管理系统</p>
    </div>
    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="login.php" class="login-form">
      <div class="form-group">
        <label for="username">账号</label>
        <input type="text" id="username" name="username" required placeholder="请输入管理员账号" value="admin">
      </div>
      <div class="form-group">
        <label for="password">密码</label>
        <input type="password" id="password" name="password" required placeholder="请输入密码">
      </div>
      <button type="submit" class="btn btn-primary btn-block">登 录</button>
    </form>
    <div class="login-tips">初始账号：admin / admin123</div>
  </div>
</div>
</body>
</html>
