<?php
require_once __DIR__ . '/includes/db.php';

/**
 * 一键安装脚本
 * 访问地址：https://你的域名/install.php
 * 安装完成后建议删除此文件
 */

// 读取 SQL 文件并执行（按分号拆分）
$sqlFile = __DIR__ . '/database.sql';
if (!file_exists($sqlFile)) {
    exit('database.sql 文件不存在');
}

$sql = file_get_contents($sqlFile);

// 注意：简单按 ; 拆分，如果 SQL 中某处含 ; 导致拆分异常，请手动导入
$statements = array_filter(array_map('trim', explode(';', $sql)));

    try {
        foreach ($statements as $stmt) {
            if ($stmt === '') continue;
            $pdo->exec($stmt);
        }

        // 迁移：为 chat_sessions 增加 pinned 字段（已存在则忽略，避免重复安装报错）
        try {
            $pdo->exec('ALTER TABLE chat_sessions ADD COLUMN pinned TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT "是否置顶" AFTER category_id');
        } catch (PDOException $e) {
            // 字段已存在，忽略
        }

        // 设置管理员初始密码为 admin123
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO admin (username, password) VALUES ('admin', :pwd) ON DUPLICATE KEY UPDATE password = :pwd2");
    $stmt->execute([':pwd' => $hash, ':pwd2' => $hash]);

    echo '<h1>安装成功</h1>';
    echo '<p>数据库初始化完成，默认管理员账号：<strong>admin</strong>，密码：<strong>admin123</strong></p>';
    echo '<p>请登录后台后尽快修改默认密码，并删除本 install.php 文件。</p>';
    echo '<p><a href="admin/login.php">进入后台登录</a></p>';
} catch (PDOException $e) {
    echo '<h1>安装失败</h1>';
    echo '<p>错误：' . htmlspecialchars($e->getMessage()) . '</p>';
}
