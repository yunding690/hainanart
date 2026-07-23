<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$user = auth_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(405, '请求方式错误');
}

if (empty($_FILES['file']['tmp_name'])) {
    json_response(400, '请选择要上传的文件');
}

$file = $_FILES['file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
if (!in_array($ext, $allowed)) {
    json_response(400, '仅支持 JPG、PNG、GIF、WEBP 图片格式');
}
if ($file['size'] > 5 * 1024 * 1024) {
    json_response(400, '单张图片不能超过 5MB');
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$subdir = date('Y-m-d') . '/';
$dir = UPLOAD_DIR . $subdir;
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$filename = uniqid() . '.' . $ext;
$path = $dir . $filename;
if (!move_uploaded_file($file['tmp_name'], $path)) {
    json_response(500, '文件保存失败');
}

$url = UPLOAD_URL . $subdir . $filename;
json_response(200, '上传成功', ['url' => $url]);
