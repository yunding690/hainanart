<?php
// ============================================================
// 站点配置文件
// 数据库连接、基础 URL、上传目录等
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'hnart');
define('DB_USER', 'hnart');
define('DB_PASS', 'xHj4fRPhpsr84dBJ');
define('DB_CHARSET', 'utf8mb4');

// 站点根目录（相对于网站域名，如 '' 或 '/项目目录'）
define('BASE_URL', '');

// 上传目录
$baseDir = __DIR__;
define('ROOT_DIR', $baseDir);
define('UPLOAD_DIR', $baseDir . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

// 会话名称
session_name('hnart_session');
